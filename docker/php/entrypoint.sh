#!/bin/sh
# Point d'entrée des conteneurs php et scheduler (S1-02, #23).
#
# Le code est monté depuis la machine : vendor/ (ignoré par Git) n'existe donc pas après
# un clone. Au premier démarrage, Composer le crée. Il ne télécharge rien : le projet n'a
# aucune dépendance d'exécution, Composer ne fait que générer l'autochargeur PSR-4.
# Puis on passe la main au point d'entrée officiel de l'image (php-fpm, ou la commande donnée).
set -eu

if [ ! -f /var/www/vendor/autoload.php ]; then
    echo "[entrypoint] vendor/autoload.php absent : composer install"
    composer install --working-dir=/var/www --no-interaction --no-progress
fi

exec docker-php-entrypoint "$@"
