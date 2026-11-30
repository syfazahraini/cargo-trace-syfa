#!/bin/sh
set -e
cd /var/www/html

[ -f .env ] || cp .env.example .env

# Generate APP_KEY once (kept in the container's .env)
if ! grep -q '^APP_KEY=base64' .env; then
    php artisan key:generate --force --no-interaction
fi

# Wait for MySQL, then migrate
until php artisan migrate --force --no-interaction; do
    echo "Waiting for the database..."
    sleep 3
done

# Demo data only when SEED_ON_START=true (default: start clean; create an admin with cargotrace:make-admin)
if [ "${SEED_ON_START:-false}" = "true" ] && [ "$(php artisan tinker --execute='echo App\Models\User::count();' 2>/dev/null | tail -n1)" = "0" ]; then
    php artisan db:seed --force --no-interaction
fi

# Laravel scheduler (runs the hourly shipments:refresh-delays command)
( while true; do php artisan schedule:run --no-interaction >> storage/logs/scheduler.log 2>&1; sleep 60; done ) &

chown -R www-data:www-data storage bootstrap/cache
exec docker-php-entrypoint "$@"
