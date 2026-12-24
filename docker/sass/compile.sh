#!/bin/sh
# Compile la feuille du jeu (S1-01, #22) — options : docs/architecture/nyx-sass.md § 9.
#   docker compose run --rm sass          compilation unique, compressée, sans source map
#   docker compose run --rm sass watch    recompilation à chaque modification
set -eu

IN=apps/ludo/web/styles/main.scss
OUT=apps/ludo/web/assets/css/app.css

# Tout usage déprécié (@import, fonctions globales…) devient une erreur.
STRICT="--fatal-deprecation=1.80.0"

if [ "${1:-}" = "watch" ]; then
    # --poll : sous Windows et macOS, les modifications faites sur l'hôte ne sont pas
    # toujours signalées au conteneur ; on interroge donc les fichiers.
    exec sass --watch --poll --source-map "$STRICT" "$IN:$OUT"
fi

exec sass --no-source-map --style=compressed "$STRICT" "$IN:$OUT"
