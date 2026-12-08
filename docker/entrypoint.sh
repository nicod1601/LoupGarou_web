#!/bin/sh
set -eu

if [ ! -f .env ]; then
    echo "Missing .env file. Copy .env.example to .env before starting the containers." >&2
    exit 1
fi

if ! grep -q '^APP_KEY=.' .env; then
    php artisan key:generate --force --no-interaction
fi

chown -R www-data:www-data storage bootstrap/cache

php artisan migrate --force --no-interaction

exec "$@"
