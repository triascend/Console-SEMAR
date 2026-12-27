# ==============================================================================
# Stage 1: Install PHP Dependencies (Composer)
# ==============================================================================
FROM composer:2 AS vendor

WORKDIR /app
COPY composer.json composer.lock ./
RUN composer install \
    --no-dev \
    --no-interaction \
    --no-plugins \
    --no-scripts \
    --prefer-dist \
    --optimize-autoloader \
    --ignore-platform-reqs

# ==============================================================================
# Stage 2: Build Frontend Assets (Node 22 + Vite 8 + Vue 3)
# ==============================================================================
FROM node:22-alpine AS frontend

WORKDIR /app
COPY package.json package-lock.json* ./
RUN npm install --no-audit --no-fund

COPY resources ./resources
COPY public ./public
COPY vite.config.js postcss.config.js* tailwind.config.js* jsconfig.json* ./
# Ziggy & Pagination views dibutuhkan saat Vite + Tailwind build
COPY --from=vendor /app/vendor/tightenco/ziggy ./vendor/tightenco/ziggy
COPY --from=vendor /app/vendor/laravel/framework/src/Illuminate/Pagination/resources/views ./vendor/laravel/framework/src/Illuminate/Pagination/resources/views

RUN rm -f public/hot && npm run build

# ==============================================================================
# Stage 3: Production Runtime (PHP 8.3 + Apache Non-Root UID 1000 on Port 7860)
# Kompatibel dengan Hugging Face Spaces (Free 16GB RAM) & platform Docker lainnya
# ==============================================================================
FROM php:8.3-apache

# Install system libraries & PHP extensions (PostgreSQL/Supabase, GD/WebP, Intl, Zip, OPcache)
RUN apt-get update && apt-get install -y --no-install-recommends \
    libpq-dev \
    libpng-dev \
    libjpeg62-turbo-dev \
    libwebp-dev \
    libfreetype6-dev \
    libzip-dev \
    libicu-dev \
    unzip \
    && docker-php-ext-configure gd --with-freetype --with-jpeg --with-webp \
    && docker-php-ext-install -j$(nproc) \
        pdo_pgsql \
        pgsql \
        gd \
        intl \
        zip \
        bcmath \
        exif \
        opcache \
    && a2enmod rewrite headers \
    && apt-get clean \
    && rm -rf /var/lib/apt/lists/*

# Buat non-root user UID 1000 (standar wajib Hugging Face Spaces)
RUN useradd -m -u 1000 user \
    && sed -i 's/www-data/user/g' /etc/apache2/envvars

# Arahkan DocumentRoot Apache ke folder /public Laravel & ubah default port ke 7860
ENV APACHE_DOCUMENT_ROOT=/var/www/html/public
RUN sed -ri -e 's!/var/www/html!${APACHE_DOCUMENT_ROOT}!g' /etc/apache2/sites-available/*.conf \
    && sed -ri -e 's!/var/www/!${APACHE_DOCUMENT_ROOT}!g' /etc/apache2/apache2.conf /etc/apache2/conf-available/*.conf \
    && sed -i 's/Listen 80/Listen 7860/g' /etc/apache2/ports.conf \
    && sed -i 's/<VirtualHost \*:80>/<VirtualHost *:7860>/g' /etc/apache2/sites-available/000-default.conf \
    && echo "ServerName localhost" >> /etc/apache2/apache2.conf

# Konfigurasi PHP produksi (batas upload KTP/KK/Pengaduan hingga 10MB + OPcache)
RUN { \
    echo "upload_max_filesize = 10M"; \
    echo "post_max_size = 12M"; \
    echo "memory_limit = 512M"; \
    echo "max_execution_time = 60"; \
    echo "opcache.enable = 1"; \
    echo "opcache.memory_consumption = 128"; \
    echo "opcache.interned_strings_buffer = 16"; \
    echo "opcache.max_accelerated_files = 10000"; \
    echo "opcache.validate_timestamps = 0"; \
} > /usr/local/etc/php/conf.d/99-production.ini

WORKDIR /var/www/html

# Salin kode aplikasi, vendor Composer, dan hasil build Vite dengan kepemilikan UID 1000
COPY --chown=user:user . .
COPY --chown=user:user --from=vendor /app/vendor ./vendor
COPY --chown=user:user --from=frontend /app/public/build ./public/build

# Siapkan folder runtime Laravel & Apache agar dapat dijalankan oleh non-root UID 1000
RUN rm -f bootstrap/cache/*.php public/hot \
    && mkdir -p \
        storage/app/public \
        storage/app/private \
        storage/app/documents/ktp \
        storage/app/documents/kk \
        storage/framework/cache/data \
        storage/framework/sessions \
        storage/framework/views \
        storage/logs \
        bootstrap/cache \
        /var/run/apache2 \
        /var/lock/apache2 \
        /var/log/apache2 \
    && php artisan package:discover --ansi \
    && chown -R user:user \
        /var/www/html/storage \
        /var/www/html/bootstrap/cache \
        /var/www/html/public \
        /var/run/apache2 \
        /var/lock/apache2 \
        /var/log/apache2 \
        /etc/apache2/ports.conf \
        /etc/apache2/sites-available/000-default.conf \
    && chmod -R 775 /var/www/html/storage /var/www/html/bootstrap/cache

# Siapkan entrypoint script (pastikan format LF bersih meskipun dibuat di Windows)
COPY docker/entrypoint.sh /usr/local/bin/docker-entrypoint.sh
RUN sed -i 's/\r$//' /usr/local/bin/docker-entrypoint.sh \
    && chmod +x /usr/local/bin/docker-entrypoint.sh

USER 1000
EXPOSE 7860

ENTRYPOINT ["/usr/local/bin/docker-entrypoint.sh"]
