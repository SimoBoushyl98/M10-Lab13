# Product API – Laravel (LAB 11)

API e-commerce des LABs 8 à 10 (catalogue, clients, commandes, authentification Sanctum), à
laquelle le LAB 11 ajoute une documentation OpenAPI générée avec **L5-Swagger** et une image
Docker **php-fpm + nginx**. Le fonctionnement de l'API (endpoints, rôles, policies, capacités
des tokens) est décrit dans le README du LAB 10 ; ce fichier ne couvre que les ajouts du LAB 11.
Vue d'ensemble des trois API : [`../README.md`](../README.md).

## Lancement

Avec Docker Compose, depuis `LAB-11/` : `docker compose up -d --build laravel-api` →
http://localhost:8083/api, Swagger UI sur http://localhost:8083/api/documentation.

En local (PHP 8.4.1+, Composer 2, MySQL) :

```bash
composer install
cp .env.example .env && php artisan key:generate   # base lab11 dans .env
php artisan migrate --seed
php artisan l5-swagger:generate
php artisan serve                                  # Swagger UI : http://127.0.0.1:8000/api/documentation
```

Comptes de test du seed : `admin@lab10.test` / `Admin1234!` (ADMIN) et
`yasmine.elamrani@example.com` / `Client1234!` (USER).

## Documentation OpenAPI (étapes 10 et 11)

```bash
composer require darkaonline/l5-swagger
php artisan vendor:publish --provider "L5Swagger\L5SwaggerServiceProvider"
php artisan l5-swagger:generate        # storage/api-docs/api-docs.json + api-docs.yaml
```

| Fichier | Contenu |
|---|---|
| `app/OpenApi/OpenApiSpec.php` | `#[OA\Info]` (titre, version, description), `#[OA\Server]`, schéma de sécurité Bearer `sanctum`, tags |
| `app/OpenApi/Schemas.php` | schémas `Product`, `ProductInput`, `Category`, `Client`, `Order`, `OrderItem`, `OrderInput`, `User`, `AuthToken`… et réponses communes 401, 403, 404, 409, 422 |
| `app/Http/Controllers/Api/*Controller.php` | un attribut `#[OA\Get]`, `#[OA\Post]`, `#[OA\Patch]` ou `#[OA\Delete]` par méthode (24 opérations) |
| `config/l5-swagger.php` | titre, URL du serveur (`L5_SWAGGER_CONST_HOST`), copie YAML générée, opérations dépliées dans Swagger UI |

| URL | Contenu |
|---|---|
| `/api/documentation` | Swagger UI (bouton **Authorize** pour coller un token Sanctum) |
| `/docs` | spécification JSON |

Le test `tests/Feature/Documentation/OpenApiSpecTest.php` régénère la spec et vérifie que chaque
route `/api` y figure avec sa méthode, que les écritures exigent le schéma `sanctum` et que
Swagger UI répond.

## Docker (étape 18)

| Fichier | Rôle |
|---|---|
| `Dockerfile` | étape 1 : `composer install --no-dev` et autoloader optimisé ; étape 2 : `php:8.4-fpm-alpine` + nginx + `pdo_mysql` + opcache, healthcheck sur `/up` |
| `docker/nginx.conf` | racine `public/`, PHP transmis à php-fpm (`127.0.0.1:9000`), fichiers cachés interdits |
| `docker/php.ini` | opcache, erreurs dans les logs uniquement |
| `docker/entrypoint.sh` | clé d'application, migrations, seeders, génération de la spec, caches, puis php-fpm + nginx |
| `.dockerignore` | exclut `.env`, `vendor`, tests, docs, Postman, caches |
| `docker/Dockerfile.single-stage` | variante naïve gardée pour l'exercice 3 (comparaison de taille) |

| Variable | Rôle |
|---|---|
| `DB_HOST`, `DB_DATABASE`, `DB_USERNAME`, `DB_PASSWORD` | connexion MySQL |
| `APP_KEY` | facultative : générée au démarrage si absente |
| `RUN_MIGRATIONS`, `SEED_DATABASE` | `true` par défaut |
| `L5_SWAGGER_CONST_HOST` | URL du serveur affichée dans Swagger UI |
| `LOG_CHANNEL=stderr` | logs Laravel visibles avec `docker compose logs` |

Taille de l'image : 136 Mo (191 Mo pour la variante mono-étape).

## Tests

```bash
php artisan test      # 138 tests, 509 assertions (SQLite en mémoire)
```

Ajouts du LAB 11 : `OpenApiSpecTest` (3 tests) et `LabElevenListProductsTest` (test de
l'étape 15, `assertJsonStructure(['data' => ['*' => ['id', 'name', 'price']]])`).
