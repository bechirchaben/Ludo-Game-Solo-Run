#!/bin/sh
# Crée la base des tests d'intégration (docs/qualite/strategie-tests.md § 6), au premier
# démarrage seulement (volume vide). Même propriétaire que la base du jeu.
# Les noms passent par des variables psql (:"nom") : aucune concaténation SQL.
set -eu

psql -v ON_ERROR_STOP=1 \
     --username "$POSTGRES_USER" --dbname "$POSTGRES_DB" \
     --set=test_db="${DB_TEST_NAME:-ludo_test}" --set=owner="$POSTGRES_USER" <<'SQL'
CREATE DATABASE :"test_db" OWNER :"owner";
SQL
