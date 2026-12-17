#!/bin/sh
# Ziurtagiri autosinatua sortzen du (garapenerako edo ikastetxeko CA bat izan arte).
# Erabilera: scripts/sortu-ziurtagiria.sh [ostalari-izena]   (lehenetsia: eskariak.local)
set -eu
IZENA="${1:-eskariak.local}"
DIR="$(cd "$(dirname "$0")/.." && pwd)/docker/nginx/certs"
mkdir -p "$DIR"
openssl req -x509 -nodes -newkey rsa:2048 -days 825 \
    -keyout "$DIR/eskariak.key" -out "$DIR/eskariak.crt" \
    -subj "/CN=$IZENA" \
    -addext "subjectAltName=DNS:$IZENA,DNS:localhost,IP:127.0.0.1"
chmod 600 "$DIR/eskariak.key"
echo "Ziurtagiria sortu da: $DIR/eskariak.crt ($IZENA)"
