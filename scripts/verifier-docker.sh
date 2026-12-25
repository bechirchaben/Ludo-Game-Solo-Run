#!/bin/sh
# Vérifie l'environnement Docker après `docker compose up -d --build` (S1-01, #22).
# Usage : sh scripts/verifier-docker.sh      (code de sortie 1 au premier échec compté)
# Repris par la CI au ticket S1-16.
set -u

# Ports publiés : variable d'environnement, sinon valeur de .env (comme Compose), sinon défaut.
env_value() { [ -f .env ] && sed -n "s/^$1=//p" .env | tr -d "\r" | tail -n 1; }
APP_PORT="${APP_PORT:-$(env_value APP_PORT)}"
N8N_PORT="${N8N_PORT:-$(env_value N8N_PORT)}"
APP="http://localhost:${APP_PORT:-8080}"
N8N="http://localhost:${N8N_PORT:-5678}"
failures=0

ok()   { echo "  OK    $1"; }
fail() { echo "  ÉCHEC $1"; failures=$((failures + 1)); }

# check <libellé> <commande…> : OK si la commande réussit.
check() {
    label=$1; shift
    if "$@" >/dev/null 2>&1; then ok "$label"; else fail "$label"; fi
}

status_of() { curl -s -o /dev/null -w '%{http_code}' "$1"; }

echo "1. Services"
for service in nginx php db n8n; do
    health=$(docker compose ps --format '{{.Health}}' "$service" 2>/dev/null)
    if [ "$health" = "healthy" ]; then ok "$service en bonne santé"; else fail "$service : « $health » au lieu de healthy"; fi
done
check "scheduler démarré" sh -c "docker compose ps --format '{{.State}}' scheduler | grep -q running"
check "sass : compilation terminée sans erreur" sh -c "docker compose ps -a --format '{{.State}} {{.ExitCode}}' sass | grep -q 'exited 0'"

echo "2. Front (nginx)"
check "page d'accueil : 200" test "$(status_of "$APP/")" = 200
check "adresse profonde renvoyée au routeur client : 200" test "$(status_of "$APP/games/42")" = 200
check "feuille compilée servie : 200" test "$(status_of "$APP/assets/css/app.css")" = 200
check "fichier statique absent : 404" test "$(status_of "$APP/assets/absent.js")" = 404
check "fichier caché refusé (.env)" test "$(status_of "$APP/.env")" = 403
check "en-tête Content-Security-Policy" sh -c "curl -sI '$APP/' | grep -qi '^content-security-policy: default-src'"
check "en-tête X-Content-Type-Options: nosniff" sh -c "curl -sI '$APP/' | grep -qi '^x-content-type-options: nosniff'"
check "version de nginx non annoncée" sh -c "! curl -sI '$APP/' | grep -qi '^server: nginx/'"

echo "3. API (nginx → PHP-FPM → PostgreSQL)"
check "GET /api/health : 200 {status, database}" sh -c "curl -sf '$APP/api/health' | grep -q '\"status\":\"ok\",\"database\":\"ok\"'"
check "route inconnue : 404 ROUTE_NOT_FOUND en JSON" sh -c "curl -s '$APP/api/absent' | grep -q '\"code\":\"ROUTE_NOT_FOUND\"'"
check "méthode non prévue : 405" test "$(curl -s -o /dev/null -w '%{http_code}' -X POST "$APP/api/health")" = 405
check "extension pdo_pgsql chargée" sh -c "docker compose exec -T php php -m | grep -qx pdo_pgsql"
check "version de PHP non annoncée (X-Powered-By absent)" sh -c "! curl -sI '$APP/api/health' | grep -qi '^x-powered-by'"

echo "4. Base de données"
# Les variables entre apostrophes sont lues DANS le conteneur db.
check "base de tests créée" docker compose exec -T db sh -c 'psql -U "$POSTGRES_USER" -d "$POSTGRES_DB" -Atc "SELECT datname FROM pg_database" | grep -qx "$DB_TEST_NAME"'

echo "5. n8n"
check "n8n répond : /healthz 200" test "$(status_of "$N8N/healthz")" = 200
check "n8n ne peut pas joindre la base (réseaux séparés)" docker compose exec -T n8n node -e "require('dns').lookup('db', e => process.exit(e ? 0 : 1))"
check "n8n ne reçoit pas le mot de passe de la base" sh -c "! docker compose exec -T n8n printenv DB_PASSWORD"
check "n8n joint l'API par nginx" docker compose exec -T n8n wget -q -O /dev/null http://nginx/api/health

echo "6. Secrets"
check "aucun .env versionné" sh -c "! git ls-files | grep -qE '(^|/)\.env$'"

echo
if [ "$failures" -eq 0 ]; then
    echo "Tout est en ordre."
else
    echo "$failures vérification(s) en échec."
    exit 1
fi
