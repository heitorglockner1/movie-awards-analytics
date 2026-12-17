#!/usr/bin/env bash
# Prova, contra o container real, que o banco em memória continua populado entre requisições no Octane.
set -euo pipefail

cd "$(dirname "$0")/.."

export APP_PORT="${APP_PORT:-8000}"
# Arquivo próprio, para poder trocá-lo sem mexer no CSV incluído.
csv=storage/app/smoke-movies.csv
export MOVIES_CSV_PATH="$csv"

compose() { docker compose -p movie-awards-analytics-smoke "$@"; }

cleanup() {
    status=$?
    [ "$status" -eq 0 ] || compose logs --tail=50
    compose down --volumes >/dev/null 2>&1
    rm -f "$csv"
    exit "$status"
}
trap cleanup EXIT

cp storage/app/Movielist.csv "$csv"
compose up --detach --build

url="http://127.0.0.1:${APP_PORT}"

wait_up() {
    for attempt in $(seq 1 60); do
        curl -fsS --max-time 5 -o /dev/null "$url/up" 2>/dev/null && return
        [ -n "$(compose ps --status running --quiet)" ] || { echo 'o container encerrou na partida' >&2; exit 1; }
        sleep 1
    done
    echo 'o /up não respondeu' >&2
    exit 1
}

intervals() { curl -fsS --max-time 10 "$url/api/v1/producers/award-intervals"; }

assert_response() {
    body="$(intervals)"
    [ "$body" = "$2" ] || { echo "$1: resposta inesperada: $body" >&2; exit 1; }
    echo "$1: ok"
}

wait_up

expected='{"min":[{"producer":"Joel Silver","interval":1,"previousWin":1990,"followingWin":1991}],"max":[{"producer":"Matthew Vaughn","interval":13,"previousWin":2002,"followingWin":2015}]}'

for call in 1 2 3 4 5; do
    assert_response "chamada $call" "$expected"
done

printf 'year;title;studios;producers;winner\n2000;A;S;Ana;yes\n2004;B;S;Ana;yes\n' > "$csv"
assert_response 'arquivo trocado, antes do restart' "$expected"

compose restart
wait_up
assert_response 'após o restart' '{"min":[{"producer":"Ana","interval":4,"previousWin":2000,"followingWin":2004}],"max":[{"producer":"Ana","interval":4,"previousWin":2000,"followingWin":2004}]}'
