#!/bin/sh
# Runs before every PHP service (app, worker, scheduler, setup).
set -e

if [ -z "$APP_KEY" ]; then
    echo "APP_KEY is empty. Run scripts/init-env first (see README.md)." >&2
    exit 1
fi

# The app treats a missing .env file as "not installed".
[ -f .env ] || touch .env

# In development, dependencies may not be installed yet and config must stay live.
if [ "$APP_ENV" = "production" ]; then
    php artisan config:cache --no-interaction
fi

exec "$@"
