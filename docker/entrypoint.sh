#!/usr/bin/env bash
set -e

PORT="${PORT:-10000}"

# Sesuaikan port Apache dengan variabel PORT dari Render
sed -i "s/Listen 80/Listen ${PORT}/g" /etc/apache2/ports.conf
sed -i "s/<VirtualHost \*:80>/<VirtualHost *:${PORT}>/g" /etc/apache2/sites-available/000-default.conf

# Pastikan direktori storage & cache tersedia dan dapat ditulis
mkdir -p \
    storage/app/public \
    storage/app/private \
    storage/app/documents/ktp \
    storage/app/documents/kk \
    storage/framework/cache/data \
    storage/framework/sessions \
    storage/framework/views \
    storage/logs \
    bootstrap/cache

rm -f public/hot

chown -R www-data:www-data storage bootstrap/cache
chmod -R 775 storage bootstrap/cache

# Buat symlink public/storage & jalankan migrasi database Supabase secara otomatis
php artisan storage:link || true
php artisan migrate --force

# Optimasi cache produksi Laravel
php artisan config:cache
php artisan route:cache
php artisan view:cache

echo "Starting Apache on port ${PORT}..."
exec apache2-foreground
