#!/bin/sh
# Container start-up for Render (or any Docker host). Runs on every start.
set -e

# Render tells the app which port to use through $PORT; default to 80 elsewhere.
PORT="${PORT:-80}"
sed -ri "s/^Listen [0-9]+/Listen ${PORT}/" /etc/apache2/ports.conf
sed -ri "s/<VirtualHost \*:[0-9]+>/<VirtualHost *:${PORT}>/" /etc/apache2/sites-available/000-default.conf

php artisan migrate --force

# First owner login, only when no admin exists yet. Remove ADMIN_PASSWORD from the host after the first deploy.
if [ -n "$ADMIN_EMAIL" ] && [ -n "$ADMIN_PASSWORD" ]; then
    php artisan app:create-admin --if-none --no-interaction \
        --name="${ADMIN_NAME:-Shop Owner}" --email="$ADMIN_EMAIL" --password="$ADMIN_PASSWORD"
fi

# Sample products for trying the app; loaded once into an empty shop and never again after removal.
if [ "$SEED_DEMO_DATA" = "true" ]; then
    php artisan app:load-demo-data --no-interaction
fi

php artisan optimize
chown -R www-data:www-data storage bootstrap/cache

exec apache2-foreground
