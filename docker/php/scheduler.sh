#!/bin/sh
# Planificateur du jeu (S1-01, #22) — voir docs/architecture/synchronisation.md § 6 et ADR 002.
#
# PHP ne tourne pas en continu : sans ce service, une partie dont tous les joueurs ont
# fermé l'onglet resterait figée. Une simple boucle shell suffit, sans logiciel en plus :
#   - timers:tick   toutes les 15 s  (actions automatiques à l'échéance du tour)
#   - webhooks:retry toutes les minutes (nouvel essai des webhooks en échec, S2-12)
#   - rooms:expire  toutes les 5 min (salles d'attente abandonnées)
#   - purge         une fois par jour (durées de conservation du registre RGPD)
#
# Chaque commande est sûre si elle tourne en même temps qu'une requête : elle verrouille
# la partie et re-teste l'échéance avant d'agir (docs/donnees/concurrence.md § 2.4).
set -u

CONSOLE="bin/nyx"      # relatif au dossier de travail du service (apps/ludo/api)
TICK_SECONDS=15
RETRY_EVERY=4          # 4 × 15 s = 1 min
EXPIRE_EVERY=20        # 20 × 15 s = 5 min

log() {
    echo "[scheduler] $(date -u +%Y-%m-%dT%H:%M:%SZ) $*"
}

# Lance une commande de la console. Pour ne pas remplir les journaux toutes les 15 s,
# on n'écrit qu'un changement d'état (premier échec, puis retour à la normale).
run() {
    key=$(echo "$1" | tr ':-' '__')
    eval "previous=\${state_$key:-ok}"
    if output=$(php "$CONSOLE" "$1" 2>&1); then
        current=ok
        # Ce que la commande a fait (« 2 actions automatiques »…) reste visible.
        [ -n "$output" ] && log "$1 : $output"
    else
        current=failed
    fi
    if [ "$current" != "$previous" ]; then
        if [ "$current" = failed ]; then
            log "échec de « $1 », relancée à chaque tour sans nouveau message : $output"
        else
            log "« $1 » fonctionne de nouveau"
        fi
    fi
    eval "state_$key=$current"
}

trap 'log "arrêt"; exit 0' TERM INT

log "démarrage (timers:tick ${TICK_SECONDS} s, webhooks:retry 1 min, rooms:expire 5 min, purge quotidienne)"

# La console arrive avec S1-08 : d'ici là, le service attend sans rien lancer.
while [ ! -f "$CONSOLE" ]; do
    if [ -z "${waiting:-}" ]; then
        log "console $CONSOLE absente : en attente (livrée par S1-08)"
        waiting=1
    fi
    sleep "$TICK_SECONDS" & wait $!
done

count=0
last_purge=""
while :; do
    run timers:tick
    if [ $((count % RETRY_EVERY)) -eq 0 ]; then
        run webhooks:retry
    fi
    if [ $((count % EXPIRE_EVERY)) -eq 0 ]; then
        run rooms:expire
    fi
    today=$(date -u +%Y-%m-%d)
    if [ "$today" != "$last_purge" ]; then
        run purge
        last_purge=$today
    fi
    count=$((count + 1))
    # « sleep & wait » : le signal d'arrêt est traité tout de suite, pas après 15 s.
    sleep "$TICK_SECONDS" & wait $!
done
