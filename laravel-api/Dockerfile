# Image Docker de l'API Laravel (LAB 11 – étape 18) : php-fpm + nginx dans un seul conteneur, build multi-étapes.

# ── Étape 1 : dépendances PHP de production (sans les paquets de développement) ──
FROM php:8.4-fpm-alpine AS vendor
WORKDIR /var/www/html
COPY --from=composer:2 /usr/bin/composer /usr/bin/composer
# Copier d'abord composer.json/lock : la couche « vendor » reste en cache tant qu'ils ne changent pas
COPY composer.json composer.lock ./
RUN composer install --no-dev --no-scripts --no-autoloader --no-interaction --prefer-dist
# Puis le code, l'autoloader optimisé (classmap) et la découverte des packages Laravel
COPY . .
RUN composer dump-autoload --optimize --no-dev \
    && php artisan package:discover --ansi

# ── Étape 2 : image d'exécution (sans Composer ni sources inutiles) ──
FROM php:8.4-fpm-alpine
WORKDIR /var/www/html

# nginx sert les requêtes HTTP ; pdo_mysql pour MySQL ; opcache garde le bytecode PHP en mémoire
RUN apk add --no-cache nginx \
    && docker-php-ext-install pdo_mysql opcache \
    && rm -rf /usr/src/php*

# Configuration nginx (racine public/, PHP transmis à php-fpm sur 127.0.0.1:9000) et réglages PHP de production
COPY docker/nginx.conf /etc/nginx/http.d/default.conf
COPY docker/php.ini /usr/local/etc/php/conf.d/zz-lab11.ini
COPY docker/entrypoint.sh /usr/local/bin/entrypoint
COPY --from=vendor --chown=www-data:www-data /var/www/html /var/www/html

# php-fpm (utilisateur www-data) doit pouvoir écrire les logs, caches et la spécification OpenAPI générée
RUN chmod +x /usr/local/bin/entrypoint \
    && mkdir -p storage/api-docs storage/framework/cache/data storage/framework/sessions storage/framework/views storage/logs \
    && chown -R www-data:www-data storage bootstrap/cache

EXPOSE 80

# /up est la route de santé intégrée à Laravel (déclarée dans bootstrap/app.php)
HEALTHCHECK --interval=15s --timeout=5s --start-period=40s --retries=5 \
    CMD wget -qO- http://127.0.0.1/up >/dev/null || exit 1

ENTRYPOINT ["entrypoint"]
