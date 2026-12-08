#!/bin/sh
set -eu

if [ ! -f .env ]; then
    echo "Missing .env file. Copy .env.example to .env before starting the containers." >&2
    exit 1
fi

if ! grep -q '^APP_KEY=.' .env; then
    php artisan key:generate --force --no-interaction
fi

php artisan migrate --force --no-interaction

# Réduit les photos envoyées avant la conversion automatique (sans effet ensuite).
php artisan avatars:optimize --no-interaction || echo "Photo optimisation failed, continuing." >&2

chown -R www-data:www-data storage bootstrap/cache

exec "$@"
