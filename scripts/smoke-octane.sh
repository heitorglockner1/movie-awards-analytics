#!/usr/bin/env bash
# Prova, contra o container real, que o banco em memória continua populado entre requisições no Octane.
set -euo pipefail

cd "$(dirname "$0")/.."

export APP_PORT="${APP_PORT:-8000}"
unset MOVIES_CSV_PATH

compose() { docker compose -p award-intervals-smoke "$@"; }

cleanup() {
    status=$?
    [ "$status" -eq 0 ] || compose logs --tail=50
    compose down --volumes >/dev/null 2>&1
    exit "$status"
}
trap cleanup EXIT

compose up --detach --build

url="http://127.0.0.1:${APP_PORT}"

for attempt in $(seq 1 60); do
    curl -fsS --max-time 5 -o /dev/null "$url/up" 2>/dev/null && break
    [ -n "$(compose ps --status running --quiet)" ] || { echo 'o container encerrou na partida' >&2; exit 1; }
    [ "$attempt" -lt 60 ] || { echo 'o /up não respondeu' >&2; exit 1; }
    sleep 1
done

expected='{"min":[{"producer":"Joel Silver","interval":1,"previousWin":1990,"followingWin":1991}],"max":[{"producer":"Matthew Vaughn","interval":13,"previousWin":2002,"followingWin":2015}]}'

for call in 1 2 3 4 5; do
    body="$(curl -fsS --max-time 10 "$url/api/v1/producers/award-intervals")"
    [ "$body" = "$expected" ] || { echo "chamada $call: resposta inesperada: $body" >&2; exit 1; }
    echo "chamada $call: ok"
done
