# Image PHP-FPM de l'API et du planificateur (S1-01, #22)
# PHP 8.3 : version fixée dans docs/architecture/nyx-php.md (minimum 8.2 imposé par le sujet).
FROM php:8.3-fpm-alpine

# pdo_pgsql : seule extension à ajouter (OPcache est déjà dans l'image officielle).
# Les en-têtes de compilation sont retirés après coup pour garder l'image légère.
RUN apk add --no-cache libpq \
 && apk add --no-cache --virtual .build-deps postgresql-dev \
 && docker-php-ext-install -j"$(nproc)" pdo_pgsql \
 && apk del .build-deps

# Composer : autoload PSR-4 et PHPStan uniquement (aucune bibliothèque d'exécution).
COPY --from=composer:2 /usr/bin/composer /usr/local/bin/composer

# Réglages de production comme base, puis nos surcharges.
RUN cp "$PHP_INI_DIR/php.ini-production" "$PHP_INI_DIR/php.ini"
COPY php.ini "$PHP_INI_DIR/conf.d/zz-ludo.ini"

WORKDIR /var/www
