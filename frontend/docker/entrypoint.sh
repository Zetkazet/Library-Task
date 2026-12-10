#!/bin/sh
set -e

cd /app

# .env from example if missing
if [ ! -f .env ]; then
    cp .env.example .env
fi

# App key (first run only)
grep -q '^APP_KEY=.\+' .env || php artisan key:generate --force

exec "$@"
