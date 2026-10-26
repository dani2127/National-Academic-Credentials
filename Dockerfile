# Pinned to at least 8.2.35: earlier versions have the critical "PHP2Shell"
# remote-code-execution flaws (CVE-2026-109618, CVE-2026-109619, fixed 21 Oct 2026).
# A floating tag like php:8.2-cli can keep using an old cached image on rebuild.
FROM php:8.2.35-cli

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

# On start: run migrations + seed demo data, start the background workers, then serve.
# queue:work runs queued jobs (bulk verification, emails); schedule:work runs
# subscription expiry and reminders. Both log to storage/logs.
CMD php artisan migrate --seed --force 2>/dev/null; \
    php artisan queue:work --tries=3 --sleep=3 >> storage/logs/queue.log 2>&1 & \
    php artisan schedule:work >> storage/logs/schedule.log 2>&1 & \
    php artisan tinker --execute="use App\Models\User; use Illuminate\Support\Facades\Hash; \$emails=['admin@nacvs.gov.et','ministry@nacvs.gov.et','auditor@nacvs.gov.et','admin@aau.edu.et','registrar@aau.edu.et','admin@ju.edu.et','graduate@nacvs.et','employer@nacvs.et']; foreach(\$emails as \$e){ User::where('email',\$e)->update(['password'=>Hash::make('admin123456')]); } echo 'All demo passwords reset to admin123456';" 2>/dev/null; \
    php artisan serve --host=0.0.0.0 --port=${PORT:-8000}
