# Image PHP-FPM de l'API et du planificateur (S1-01, #22)
# PHP 8.3 : version fixée dans docs/architecture/nyx-php.md (minimum 8.2 imposé par le sujet).
FROM php:8.3-fpm-alpine

# pdo_pgsql : seule extension à ajouter (OPcache est déjà dans l'image officielle).
# Les en-têtes de compilation sont retirés après coup pour garder l'image légère.
# `apk upgrade` d'abord : l'image PHP peut être plus ancienne que le dépôt Alpine, et `musl-dev`
# exige exactement la version de `musl` installée (construction impossible sinon, le 31/12/2026).
RUN apk upgrade --no-cache \
 && apk add --no-cache libpq \
 && apk add --no-cache --virtual .build-deps postgresql-dev \
 && docker-php-ext-install -j"$(nproc)" pdo_pgsql \
 && apk del .build-deps

# Composer : autoload PSR-4 et PHPStan uniquement (aucune bibliothèque d'exécution).
# Le conteneur tourne en root : on le dit à Composer pour qu'il ne s'en plaigne pas.
COPY --from=composer:2 /usr/bin/composer /usr/local/bin/composer
ENV COMPOSER_ALLOW_SUPERUSER=1

# Réglages de production comme base, puis nos surcharges.
RUN cp "$PHP_INI_DIR/php.ini-production" "$PHP_INI_DIR/php.ini"
COPY php.ini "$PHP_INI_DIR/conf.d/zz-ludo.ini"

WORKDIR /var/www

# Crée vendor/autoload.php au premier démarrage (S1-02), puis lance la commande.
# Définir ENTRYPOINT efface le CMD de l'image de base : on le redonne.
COPY entrypoint.sh /usr/local/bin/ludo-entrypoint
RUN chmod +x /usr/local/bin/ludo-entrypoint
ENTRYPOINT ["ludo-entrypoint"]
CMD ["php-fpm"]
