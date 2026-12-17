#!/bin/sh
# Ziurtagiri autosinatua sortzen du (garapenerako edo ikastetxeko CA bat izan arte).
# Erabilera: scripts/sortu-ziurtagiria.sh [ostalari-izena]   (lehenetsia: eskariak.local)
set -eu
# Windows-eko Git Bash-ek (MSYS) "/CN=..." Windows bide bihurtzen du; hori saihestu.
export MSYS_NO_PATHCONV=1
export MSYS2_ARG_CONV_EXCL='*'
IZENA="${1:-eskariak.local}"
DIR="$(cd "$(dirname "$0")/.." && pwd)/docker/nginx/certs"
mkdir -p "$DIR"
openssl req -x509 -nodes -newkey rsa:2048 -days 825 \
    -keyout "$DIR/eskariak.key" -out "$DIR/eskariak.crt" \
    -subj "/CN=$IZENA" \
    -addext "subjectAltName=DNS:$IZENA,DNS:localhost,IP:127.0.0.1"
chmod 600 "$DIR/eskariak.key"
echo "Ziurtagiria sortu da: $DIR/eskariak.crt ($IZENA)"
