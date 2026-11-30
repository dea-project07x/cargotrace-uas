#!/usr/bin/env bash
set -euo pipefail

PORT="${PORT:-8080}"

# Bind Apache to the platform-assigned PORT (Railway, Render, Fly.io, etc.)
sed -ri "s/Listen 80/Listen ${PORT}/" /etc/apache2/ports.conf
sed -ri "s/<VirtualHost \*:80>/<VirtualHost *:${PORT}>/" /etc/apache2/sites-available/000-default.conf

php artisan config:clear >/dev/null 2>&1 || true

# Wait briefly for external MySQL if it is starting alongside the web service
for i in $(seq 1 15); do
    if php artisan migrate --force; then
        break
    fi
    echo "Waiting for database... (${i}/15)"
    sleep 2
done

# Seed demo data once on an empty database
if [ "$(php -r "require 'vendor/autoload.php'; \$app = require 'bootstrap/app.php'; \$app->make(Illuminate\Contracts\Console\Kernel::class)->bootstrap(); echo App\Models\User::count();")" = "0" ]; then
    php artisan db:seed --force
fi

php artisan config:cache
php artisan route:cache
php artisan view:cache

exec apache2-foreground
