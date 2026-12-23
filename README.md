# LAB 13 – Pipeline CI/CD pour applications backend avec GitHub Actions

Les trois API produits des labs précédents (Spring Boot, Express.js, Laravel) sont réunies dans un
seul dépôt. GitHub Actions les teste à chaque push, construit leurs images Docker, les publie sur
GitHub Container Registry (GHCR), puis déploie chaque image dans un environnement de démonstration
où des tests de fumée vérifient qu'elle répond.

```text
push sur main
   │
   ├─► Spring Boot CI ─┐   tests JUnit (H2), rapport Surefire, jar
   ├─► Express.js CI ──┼─► Docker Build ──► ghcr.io/<owner>/<api>:latest ──► CD Demo
   └─► Laravel CI ─────┘   (si succès)       + scan Trivy                    MySQL + image GHCR
       tests PHPUnit                                                          + tests de fumée
       sur MySQL 8
```

## Sommaire

- [Arborescence](#arborescence)
- [Les cinq workflows](#les-cinq-workflows)
- [Sécurité : secrets et permissions](#sécurité--secrets-et-permissions)
- [Reproduire les vérifications en local](#reproduire-les-vérifications-en-local)
- [Captures d'écran](#captures-décran)
- [Exercices d'approfondissement](#exercices-dapprofondissement)
- [Écarts par rapport à l'énoncé](#écarts-par-rapport-à-lénoncé)

## Arborescence

```text
LAB-13/
├── .github/
│   ├── workflows/
│   │   ├── spring-ci.yml      CI Spring Boot : cache Maven, tests JUnit, rapport, jar (étapes 5, 6, 12)
│   │   ├── express-ci.yml     CI Express : cache npm, ESLint, tests Mocha (étapes 7, 8, 12)
│   │   ├── laravel-ci.yml     CI Laravel : service MySQL 8, variables DB_*, cache Composer (étapes 9 à 12)
│   │   ├── docker-build.yml   build + push GHCR + scan Trivy (étapes 17, 18, exercice 1)
│   │   └── cd-demo.yml        déploiement de démonstration + tests de fumée (étapes 19, 20)
│   ├── scripts/junit-summary.py   résumé des rapports JUnit XML dans l'onglet « Summary » du run
│   └── dependabot.yml         mises à jour Maven, npm, Composer et actions (étape 21)
├── spring-api/                API Spring Boot 3.5 (Java 21) + Dockerfile multi-étapes (étape 14)
├── express-api/               API Express 5 (Node 20) + ESLint + Dockerfile (étape 15)
├── laravel-api/               API Laravel 13 (PHP 8.4) + Dockerfile php-fpm/nginx (étape 16)
├── deploy/
│   ├── deploy-demo.sh         MySQL 8 + image de l'API sur un réseau Docker, attente de l'état « healthy »
│   └── smoke-test.sh          GET de la sonde de santé et de /api/products, échec si code HTTP >= 400
└── docs/screenshots/
```

Les trois API viennent du LAB 11 (même contrat HTTP `GET/POST/PUT/DELETE /api/products`).
Seuls ajouts : ESLint dans `express-api` et le script `test:ci` qui écrit le rapport JUnit de Mocha.

## Les cinq workflows

| Workflow | Déclencheur | Ce qu'il fait | Artefacts |
|---|---|---|---|
| **Spring Boot CI** | push / PR sur `main` touchant `spring-api/**` | `./mvnw -B test` puis `package` | `spring-test-results` (Surefire), `spring-api-jar` |
| **Express.js CI** | push / PR touchant `express-api/**` | `npm ci`, `npm run lint`, `npm run test:ci` | `express-test-results` (JUnit XML) |
| **Laravel CI** | push / PR touchant `laravel-api/**` | service `mysql:8.0`, `composer install`, `php artisan test --log-junit` | `laravel-test-results` (JUnit XML) |
| **Docker Build** | `workflow_run` : fin d'un des 3 CI, conclusion `success` | build + push `ghcr.io/<owner>/<api>:latest` et `:sha-<commit>`, scan Trivy | images GHCR |
| **CD Demo** | `workflow_run` : fin de Docker Build, conclusion `success` | déploie l'image du commit + MySQL, tests de fumée | environnement `demo` |

Points de conception :

- **Monorepo et filtres `paths`** : modifier l'API Laravel ne relance que le pipeline Laravel.
- **Une image par CI réussi** : `Docker Build` lit le nom du workflow terminé
  (`github.event.workflow_run.name`) pour savoir quelle API construire, et part du commit exact validé
  par les tests (`workflow_run.head_sha`), pas du dernier commit de `main`.
- **MySQL en CI** : `laravel-ci.yml` démarre un conteneur `mysql:8.0` comme *service*, avec un
  health-check `mysqladmin ping`. Les variables `DB_*` du job priment sur le SQLite de `phpunit.xml`
  (balises `<env>` sans `force`), donc les 138 tests tournent bien sur MySQL.
- **Cache** (étape 12) : `actions/cache` sur `~/.m2/repository` (clé = hash du `pom.xml`), cache npm de
  `setup-node` (clé = `package-lock.json`), cache Composer (clé = `composer.lock`) et cache des couches
  Docker (`type=gha`, une portée par API).
- **Rapports toujours publiés** : `if: always()` sur l'upload, et un tableau
  Tests / Échecs / Durée dans le résumé de chaque run (`junit-summary.py`).
- **Annulation** : `concurrency` annule un run devenu obsolète quand un nouveau push arrive.

## Sécurité : secrets et permissions

| Élément | Où | Rôle |
|---|---|---|
| `GITHUB_TOKEN` | fourni par GitHub | connexion à GHCR pour pousser (Docker Build) et tirer (CD Demo) les images |
| `DEMO_API_KEY` *(facultatif)* | Settings › Secrets and variables › Actions | clé API des écritures Spring/Express en démo ; à défaut, une clé aléatoire est générée et masquée (`::add-mask::`) |
| `SLACK_WEBHOOK_URL` *(facultatif)* | idem | notification d'échec (exercice 3) ; sans ce secret l'étape est ignorée |

- **Moindre privilège** (étape 21) : `contents: read` partout ; `packages: write` uniquement dans
  `docker-build.yml`, `packages: read` dans `cd-demo.yml`.
- **Aucun secret dans les logs** : les clés passent par des variables d'environnement, jamais par `echo`.
- **Pas de publication depuis une pull request** : `Docker Build` ignore les runs déclenchés par
  `pull_request` (code non encore fusionné).
- **Dependabot** surveille Maven, npm, Composer et les actions GitHub (une PR par mois au plus 3).
- **Trivy** scanne chaque image publiée (vulnérabilités `CRITICAL` et `HIGH` corrigeables).

## Reproduire les vérifications en local

Prérequis : Docker, Node 20, PHP 8.4 et Composer. Les commandes sont celles des workflows.

```bash
# Syntaxe des 5 workflows
docker run --rm -v "$PWD":/repo -w /repo rhysd/actionlint -color

# Spring Boot (JDK 21 dans un conteneur, comme setup-java)
cd spring-api && docker run --rm -v "$PWD":/app -w /app eclipse-temurin:21-jdk ./mvnw -B test

# Express
cd express-api && npm ci && npm run lint && npm run test:ci

# Laravel sur MySQL 8, avec les mêmes variables que laravel-ci.yml
docker run -d --name lab13-mysql-test -e MYSQL_ROOT_PASSWORD=root -e MYSQL_DATABASE=test_db -p 127.0.0.1:33113:3306 mysql:8.0
cd laravel-api && composer install && cp .env.example .env && php artisan key:generate
DB_CONNECTION=mysql DB_HOST=127.0.0.1 DB_PORT=33113 DB_DATABASE=test_db DB_USERNAME=root DB_PASSWORD=root php artisan test

# Images et déploiement de démonstration (ce que fait CD Demo sur le runner)
docker build -t lab13/express-api:local express-api
./deploy/deploy-demo.sh express-api lab13/express-api:local 18000
./deploy/smoke-test.sh http://localhost:18000 /health
```

## Captures d'écran

### Les cinq workflows et leur validation par actionlint

![workflows](docs/screenshots/01-workflows-actionlint.png)

### Tests JUnit de l'API Spring Boot (étape 6) : 22 tests

![spring](docs/screenshots/02-spring-tests-junit.png)

### Analyse statique ESLint puis tests Mocha de l'API Express (étapes 7 et 8) : 29 tests

![express](docs/screenshots/03-express-lint-tests.png)

### Tests PHPUnit de l'API Laravel sur MySQL 8 (étapes 9 à 11) : 138 tests

![laravel](docs/screenshots/04-laravel-tests-mysql.png)

### Images Docker des trois API (étapes 14 à 16)

![images](docs/screenshots/05-docker-images.png)

### Déploiement de démonstration et tests de fumée (étapes 19 et 20)

Les trois images sont déployées l'une après l'autre avec MySQL, puis vérifiées par `smoke-test.sh`.

![cd](docs/screenshots/06-cd-deploy-smoke.png)

### Test de fumée en échec : aucune API ne répond

Après 5 nouvelles tentatives, `curl -f` renvoie un code non nul : dans `cd-demo.yml`, le job échoue
et le déploiement est signalé en rouge.

![échec](docs/screenshots/07-smoke-test-echec.png)

## Exercices d'approfondissement

| Exercice | État |
|---|---|
| 1. Scan des images avec Trivy | fait : étape `Scan Trivy` de `docker-build.yml` (rapport dans les logs, non bloquant) |
| 2. Déploiement canary de l'API Express | non réalisé : il faut deux versions servies derrière un répartiteur pondéré, hors du périmètre d'un runner unique |
| 3. Notification Slack en cas d'échec | fait : dernière étape de chaque workflow, active dès que le secret `SLACK_WEBHOOK_URL` existe |

## Écarts par rapport à l'énoncé

| Énoncé | Ce lab | Raison |
|---|---|---|
| Dépôt `backend-cicd-lab` | dépôt `M10-Lab13` | même nommage que les autres labs du module |
| PHP 8.2 (`setup-php`, image `php:8.2-apache`) | PHP 8.4, image php-fpm + nginx | le `composer.lock` de l'API exige PHP ≥ 8.4.1 (Symfony 8) ; Dockerfile repris du LAB 11 |
| Dockerfile Spring qui copie `target/*.jar` | build Maven multi-étapes dans l'image | l'image se construit sans jar préalable, donc directement depuis `docker-build.yml` |
| Tests Jest ou Vitest | Mocha + Supertest | suite existante du LAB 11 ; le reporter `xunit` produit le même rapport JUnit XML |
| `php artisan test --working-dir=…` | `working-directory: laravel-api` | `artisan` n'a pas d'option `--working-dir` |
| Docker Build ne construit que `spring-api` | l'API dont le CI vient de réussir | les trois images sont publiées, chacune après ses propres tests |
| Tags `ghcr.io/${{ github.repository_owner }}/…` | propriétaire converti en minuscules | GHCR refuse les majuscules du nom d'utilisateur |
| Déploiement sur Fly.io, Render ou un VPS ; `curl demo.example.com` | l'image GHCR est déployée sur le runner (MySQL + conteneur), tests sur `localhost:8000` | aucun compte d'hébergement : le déploiement et les tests de fumée sont réels, mais l'environnement est éphémère |
