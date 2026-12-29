#!/bin/sh
# Installe dans n8n le secret des webhooks et les workflows de nocode/ (S2-12, #49).
# Usage : sh scripts/installer-n8n.sh      (pile démarrée ; peut être relancé sans risque)
#
# Le secret est lu dans .env et devient un identifiant n8n **chiffré** (N8N_ENCRYPTION_KEY) :
# il n'apparaît ni dans les workflows exportés, ni dans l'environnement de n8n, ni à l'écran.
set -eu

secret=$(sed -n 's/^WEBHOOK_SECRET=//p' .env | tr -d '\r' | tail -n 1)
if ! printf '%s' "$secret" | grep -qE '^[A-Za-z0-9_-]{32,}$'; then
    echo "WEBHOOK_SECRET doit compter au moins 32 lettres ou chiffres dans .env (openssl rand -hex 32)." >&2
    exit 1
fi

# Le secret passe par l'entrée standard, jamais par les arguments d'une commande (visibles dans ps).
printf '[{"id":"ludoWebhookSecr1","name":"Ludo : secret des webhooks","type":"crypto","data":{"hmacSecret":"%s"}}]' "$secret" |
    docker compose exec -T n8n sh -c '
        umask 077
        file=$(mktemp)
        trap "rm -f $file" EXIT
        cat > "$file"
        n8n import:credentials --input="$file"
    '

for workflow in nocode/*.json; do
    id=$(sed -n 's/^  "id": "\([A-Za-z0-9]*\)",$/\1/p' "$workflow")
    docker compose exec -T n8n sh -c '
        file=$(mktemp)
        trap "rm -f $file" EXIT
        cat > "$file"
        n8n import:workflow --input="$file" && n8n publish:workflow --id="$1"
    ' sh "$id" < "$workflow"
done
echo "n8n applique la publication en 15 s environ."
