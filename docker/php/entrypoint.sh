#!/bin/sh
# Point d'entrée des conteneurs php et scheduler (S1-02, #23).
#
# Le code est monté depuis la machine : vendor/ (ignoré par Git) n'existe donc pas après
# un clone. Au premier démarrage, Composer génère l'autochargeur PSR-4 (classes de test
# comprises), sans rien télécharger : le projet n'a aucune dépendance d'exécution, et
# PHPStan, seul outil de développement, s'installe à la demande (S1-16) :
#   docker compose exec php composer install
# Puis on passe la main au point d'entrée officiel de l'image (php-fpm, ou la commande donnée).
set -eu

if [ ! -f /var/www/vendor/autoload.php ]; then
    echo "[entrypoint] vendor/autoload.php absent : composer dump-autoload --dev"
    # --dev : sans installation préalable, Composer supposerait --no-dev et oublierait
    # autoload-dev (classes de test) : « bin/nyx test » ne trouverait alors aucun test.
    composer dump-autoload --dev --working-dir=/var/www --no-interaction
fi

exec docker-php-entrypoint "$@"
