#!/bin/sh
# Copia o CSV na partida, para fora do volume: os workers que o Octane recicla releem os mesmos dados.
set -eu

source="${MOVIES_CSV_PATH:-storage/app/Movielist.csv}"
snapshot=/tmp/movies.csv

# Sem o arquivo, o caminho original segue adiante e a aplicação reporta o erro de sempre.
if [ -f "$source" ]; then
    cp "$source" "$snapshot"
    export MOVIES_CSV_PATH="$snapshot"
fi

exec "$@"
