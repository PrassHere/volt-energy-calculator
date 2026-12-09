#!/usr/bin/env sh
set -e

PORT_NUM="${PORT:-10000}"

# Sesuaikan port Apache dengan variabel PORT dari Render
sed -ri -e "s/Listen 80/Listen ${PORT_NUM}/g" /etc/apache2/ports.conf
sed -ri -e "s/:80>/:${PORT_NUM}>/g" /etc/apache2/sites-available/000-default.conf

# Pastikan folder runtime Laravel tersedia & dapat ditulis
mkdir -p /var/www/html/storage/framework/sessions \
         /var/www/html/storage/framework/views \
         /var/www/html/storage/framework/cache/data \
         /var/www/html/storage/logs \
         /var/www/html/bootstrap/cache

chown -R www-data:www-data /var/www/html/storage /var/www/html/bootstrap/cache

# Jalankan migrasi otomatis jika RUN_MIGRATIONS=true
if [ "${RUN_MIGRATIONS}" = "true" ]; then
    php artisan migrate --force
fi

# Optimasi cache konfigurasi dan route di production
php artisan config:clear || true
php artisan route:cache || true
php artisan view:cache || true

exec apache2-foreground
