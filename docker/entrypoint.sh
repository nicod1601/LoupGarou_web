#!/bin/sh
set -eu

if [ ! -f .env ]; then
    echo "Missing .env file. Copy .env.example to .env before starting the containers." >&2
    exit 1
fi

if ! grep -q '^APP_KEY=.' .env; then
    php artisan key:generate --force --no-interaction
fi

database_file="${DB_DATABASE:-/var/lib/laravel/database.sqlite}"
mkdir -p "$(dirname "$database_file")"
touch "$database_file"
chown -R www-data:www-data /var/lib/laravel storage bootstrap/cache
chmod 664 "$database_file"

php artisan migrate --force --no-interaction

exec "$@"
