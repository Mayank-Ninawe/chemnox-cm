#!/bin/sh
# Creates .env from .env.example with random secrets. Usage: scripts/init-env.sh you@example.com
set -eu
cd "$(dirname "$0")/.."
[ -n "${1:-}" ] || { echo "Usage: scripts/init-env.sh ADMIN_EMAIL" >&2; exit 1; }
[ ! -e .env ] || { echo ".env already exists; nothing changed." >&2; exit 1; }
umask 077
sed -e "s|^APP_KEY=.*|APP_KEY=base64:$(openssl rand -base64 32)|" \
    -e "s|^DB_PASSWORD=.*|DB_PASSWORD=$(openssl rand -hex 16)|" \
    -e "s|^DB_ROOT_PASSWORD=.*|DB_ROOT_PASSWORD=$(openssl rand -hex 16)|" \
    -e "s|^ADMIN_EMAIL=.*|ADMIN_EMAIL=$1|" \
    -e "s|^ADMIN_PASSWORD=.*|ADMIN_PASSWORD=$(openssl rand -hex 10)|" \
    .env.example > .env
echo "Created .env. The admin password is the ADMIN_PASSWORD line in that file."
