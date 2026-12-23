#!/usr/bin/env bash
# Déploie une API du lab dans l'environnement de démonstration : MySQL 8 + l'image publiée sur GHCR, sur un réseau Docker dédié.
# Usage : deploy-demo.sh <spring-api|express-api|laravel-api> <image> [port_hote]
# Variable facultative : API_KEY (clé exigée par Spring/Express pour les écritures).
set -euo pipefail

SERVICE="$1"
IMAGE="$2"
HOST_PORT="${3:-8000}"
NETWORK=demo-net
DB_NAME=demo_db
DB_PASSWORD=demo-root

# ── Réseau et base de données ─────────────────────────────────────────
docker network create "$NETWORK" >/dev/null 2>&1 || true
docker rm -f demo-mysql "$SERVICE" >/dev/null 2>&1 || true
docker run -d --name demo-mysql --network "$NETWORK" \
  -e MYSQL_ROOT_PASSWORD="$DB_PASSWORD" -e MYSQL_DATABASE="$DB_NAME" \
  --health-cmd="mysqladmin ping -h 127.0.0.1 -uroot -p$DB_PASSWORD --silent" \
  --health-interval=5s --health-retries=30 mysql:8.0 >/dev/null

# MySQL met ~20 s à initialiser son répertoire de données : on attend l'état « healthy »
echo "Attente de MySQL…"
until [ "$(docker inspect -f '{{.State.Health.Status}}' demo-mysql)" = "healthy" ]; do sleep 2; done

# ── Variables propres à chaque API (même contrat HTTP, configuration différente) ──
case "$SERVICE" in
  spring-api)
    CONTAINER_PORT=8080
    ENV_ARGS=(-e "SPRING_DATASOURCE_URL=jdbc:mysql://demo-mysql:3306/$DB_NAME?useSSL=false&allowPublicKeyRetrieval=true"
              -e SPRING_DATASOURCE_USERNAME=root -e "SPRING_DATASOURCE_PASSWORD=$DB_PASSWORD" -e "API_KEY=${API_KEY:-}") ;;
  express-api)
    CONTAINER_PORT=3000
    ENV_ARGS=(-e DB_HOST=demo-mysql -e DB_USER=root -e "DB_PASSWORD=$DB_PASSWORD" -e "DB_NAME=$DB_NAME" -e "API_KEY=${API_KEY:-}") ;;
  laravel-api)
    CONTAINER_PORT=80
    ENV_ARGS=(-e APP_ENV=demo -e APP_DEBUG=false -e LOG_CHANNEL=stderr -e DB_CONNECTION=mysql -e DB_HOST=demo-mysql
              -e DB_PORT=3306 -e "DB_DATABASE=$DB_NAME" -e DB_USERNAME=root -e "DB_PASSWORD=$DB_PASSWORD"
              -e "L5_SWAGGER_CONST_HOST=http://localhost:$HOST_PORT") ;;
  *)
    echo "Service inconnu : $SERVICE" >&2
    exit 1 ;;
esac

# ── Démarrage de l'API depuis l'image publiée ─────────────────────────
# En CI l'image vient de GHCR ; en local, une image déjà construite est réutilisée telle quelle
docker image inspect "$IMAGE" >/dev/null 2>&1 || docker pull "$IMAGE"
docker run -d --name "$SERVICE" --network "$NETWORK" -p "$HOST_PORT:$CONTAINER_PORT" "${ENV_ARGS[@]}" "$IMAGE" >/dev/null

# Les images déclarent un HEALTHCHECK : le déploiement n'est validé qu'une fois le conteneur « healthy » (3 min max)
echo "Attente du conteneur $SERVICE…"
for _ in $(seq 1 90); do
  status="$(docker inspect -f '{{.State.Health.Status}}' "$SERVICE")"
  if [ "$status" = "healthy" ]; then
    echo "$SERVICE déployé ($IMAGE) sur le port $HOST_PORT"
    exit 0
  fi
  sleep 2
done

echo "$SERVICE n'est pas devenu healthy (dernier état : $status)" >&2
docker logs --tail 80 "$SERVICE" >&2
exit 1
