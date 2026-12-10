#!/bin/sh
set -e

cd /app

# .env from example if missing
if [ ! -f .env ]; then
    cp .env.example .env
fi

# App key + JWT secret (first run only)
grep -q '^APP_KEY=.\+' .env || php artisan key:generate --force
grep -q '^JWT_SECRET=.\+' .env || php artisan jwt:secret --force

# Wait for the database, then migrate + seed
for i in $(seq 1 30); do
    if php artisan migrate --force --no-interaction; then
        php artisan db:seed --force --no-interaction || true
        break
    fi
    echo "entrypoint: waiting for database... ($i/30)"
    sleep 2
done

exec "$@"
