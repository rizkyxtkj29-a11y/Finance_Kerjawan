#!/usr/bin/env bash
set -e

cd /var/www/html

# Ensure .env exists
if [ ! -f .env ] && [ -f .env.example ]; then
    cp .env.example .env
fi

# Ensure SQLite file exists if using sqlite
if [ "${DB_CONNECTION:-sqlite}" = "sqlite" ]; then
    mkdir -p database
    if [ ! -f database/database.sqlite ]; then
        touch database/database.sqlite
        NEED_SEED=1
    fi
fi

# Generate APP_KEY if not provided via environment
if [ -z "${APP_KEY:-}" ]; then
    php artisan key:generate --force
fi

# Run migrations and initial seed if needed
php artisan migrate --force
if [ "${NEED_SEED:-0}" = "1" ]; then
    php artisan db:seed --force
fi

php artisan storage:link || true
php artisan config:cache
php artisan route:cache
php artisan view:cache

chown -R www-data:www-data storage bootstrap/cache database

# Listen on dynamic $PORT (Render / Railway) or default 80
PORT="${PORT:-80}"
sed -ri "s/Listen 80/Listen ${PORT}/g" /etc/apache2/ports.conf
sed -ri "s/:80/:${PORT}/g" /etc/apache2/sites-available/000-default.conf

exec apache2-foreground
