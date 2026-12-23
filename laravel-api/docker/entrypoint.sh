#!/bin/sh
# Démarrage du conteneur Laravel : clé, migrations, seed, documentation OpenAPI, puis php-fpm + nginx.
set -e
cd /var/www/html

# Sans APP_KEY fournie, une clé est générée pour la durée du conteneur (les tokens Sanctum n'en dépendent pas)
if [ -z "$APP_KEY" ]; then
    export APP_KEY="$(php artisan key:generate --show)"
fi

# Base de données : migrations puis données de démonstration (seeders ré-exécutables)
if [ "${RUN_MIGRATIONS:-true}" = "true" ]; then
    php artisan migrate --force
fi
if [ "${SEED_DATABASE:-true}" = "true" ]; then
    php artisan db:seed --force
fi

# Spécification OpenAPI générée avec l'URL publique du conteneur (L5_SWAGGER_CONST_HOST)
php artisan l5-swagger:generate

# Caches de configuration et de routes : lus une fois, plus rapides en production
php artisan config:cache
php artisan route:cache

# php-fpm en arrière-plan, nginx au premier plan (PID 1 : reçoit l'arrêt de docker stop)
php-fpm -D
exec nginx -g 'daemon off;'
