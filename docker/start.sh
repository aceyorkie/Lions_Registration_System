#!/usr/bin/env bash
set -e

PORT="${PORT:-8080}"

# Bind Apache to Railway's dynamic $PORT
sed -ri -e "s/^Listen [0-9]+/Listen ${PORT}/" /etc/apache2/ports.conf
sed -ri -e "s/<VirtualHost \*:[0-9]+>/<VirtualHost *:${PORT}>/" /etc/apache2/sites-available/000-default.conf

# Ensure writable Laravel directories
mkdir -p storage/framework/cache storage/framework/sessions storage/framework/views storage/logs bootstrap/cache
chown -R www-data:www-data storage bootstrap/cache

# Cache configuration, routes, and views for production
php artisan config:cache
php artisan route:cache
php artisan view:cache

# Run pending database migrations automatically when DB is reachable
if [ -n "${DB_HOST}" ] || [ -n "${DATABASE_URL}" ]; then
    php artisan migrate --force || echo "Warning: migration skipped or failed at startup."

    # Seed initial Admin/Council accounts once if the users table is completely empty
    USER_COUNT=$(php -r 'require "vendor/autoload.php"; $app = require "bootstrap/app.php"; $app->make(Illuminate\Contracts\Console\Kernel::class)->bootstrap(); echo App\Models\User::count();' 2>/dev/null || echo "")
    if [ "${USER_COUNT}" = "0" ]; then
        php artisan db:seed --class=UserSeeder --force || echo "Warning: UserSeeder skipped."
    fi
fi

exec apache2-foreground
