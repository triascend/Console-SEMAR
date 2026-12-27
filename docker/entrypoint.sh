#!/usr/bin/env bash
set -e

PORT="${PORT:-7860}"

# Sesuaikan port Apache jika berbeda dari default 7860
if [ "${PORT}" != "7860" ]; then
    sed -i "s/Listen 7860/Listen ${PORT}/g" /etc/apache2/ports.conf
    sed -i "s/<VirtualHost \*:7860>/<VirtualHost *:${PORT}>/g" /etc/apache2/sites-available/000-default.conf
fi

# Pastikan direktori storage & cache tersedia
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

# Hanya jalankan chown jika dieksekusi sebagai root (skip pada Hugging Face non-root UID 1000)
if [ "$(id -u)" = "0" ]; then
    chown -R user:user storage bootstrap/cache
fi
chmod -R 775 storage bootstrap/cache 2>/dev/null || true

# Buat symlink public/storage & jalankan migrasi database Supabase secara otomatis
php artisan storage:link || true
php artisan migrate --force

# Optimasi cache produksi Laravel
php artisan config:cache
php artisan route:cache
php artisan view:cache

echo "Starting Apache on port ${PORT}..."
exec apache2-foreground
