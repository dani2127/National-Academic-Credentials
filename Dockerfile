# PHP 8.4 (8.2's security support ends December 2026), pinned to an exact patch
# release: 8.4.27 is the first with the fix for the critical "PHP2Shell" flaws
# (CVE-2026-109618, CVE-2026-109619, 21 Oct 2026). A floating tag like php:8.4-cli
# can keep using an old cached image on rebuild. Bump this for future PHP security
# releases; rollback example: --build-arg PHP_VERSION=8.2.35
ARG PHP_VERSION=8.4.27
FROM php:${PHP_VERSION}-cli

# Security settings (PHP2Shell mitigation, request size limits)
COPY docker/php/security.ini /usr/local/etc/php/conf.d/zz-security.ini

# Install system dependencies (includes GD libs)
RUN apt-get update && apt-get install -y \
    git \
    curl \
    zip \
    unzip \
    libpng-dev \
    libjpeg-dev \
    libfreetype6-dev \
    libzip-dev \
    libxml2-dev \
    libonig-dev \
    nodejs \
    npm \
    && apt-get clean \
    && rm -rf /var/lib/apt/lists/*

# Configure & install PHP extensions (including gd, zip, pdo_mysql, etc.)
RUN docker-php-ext-configure gd --with-freetype --with-jpeg \
    && docker-php-ext-install -j$(nproc) \
        gd \
        pdo \
        pdo_mysql \
        mbstring \
        xml \
        zip \
        bcmath \
        opcache \
        pcntl

# Install Composer
COPY --from=composer:2 /usr/bin/composer /usr/bin/composer

# Set working directory
WORKDIR /var/www

# Copy project files
COPY . .

# Install PHP dependencies (production, no dev)
RUN composer install --optimize-autoloader --no-dev --no-interaction

# Install Node dependencies and build Vite assets (login/register pages need this)
RUN npm install && npm run build

# Clear any stale cached config so Railway's live variables are used
RUN rm -rf bootstrap/cache/*.php

# Make storage & cache writable
RUN chmod -R 775 storage bootstrap/cache \
    && chown -R www-data:www-data storage bootstrap/cache 2>/dev/null || true

# Create storage symlink for public assets
RUN php artisan storage:link 2>/dev/null || true

# Expose the port Railway assigns
EXPOSE 8000

# `artisan serve` is PHP's built-in server: one request at a time unless told
# otherwise, so a slow PDF or Chapa call would block every other visitor.
# Run several workers. `artisan serve` ignores this unless started with --no-reload
# (see CMD below). (A dedicated server such as FrankenPHP is the next step.)
ENV PHP_CLI_SERVER_WORKERS=4

# On start: run migrations + seed data, start the background workers, then serve.
# A failed migration stops the container instead of starting the app on a broken schema.
# queue:work runs queued jobs (bulk verification, emails); schedule:work runs
# subscription expiry, quota resets and reminders. Both log to storage/logs.
# Demo password reset only happens when NACVS_DEMO_MODE=true.
# Certificates, QR codes and payment proofs live in storage/app. Attach a Railway
# volume at /var/www/storage/app so they survive redeploys; the mkdir recreates the
# folder layout on a fresh (empty) volume.
CMD mkdir -p storage/app/private storage/app/public storage/logs && php artisan storage:link 2>/dev/null; \
    php artisan migrate --seed --force || exit 1; \
    php artisan nacvs:reset-demo-passwords; \
    php artisan queue:work --tries=3 --sleep=3 >> storage/logs/queue.log 2>&1 & \
    php artisan schedule:work >> storage/logs/schedule.log 2>&1 & \
    php artisan serve --host=0.0.0.0 --port=${PORT:-8000} --no-reload
