FROM php:8.2-cli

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

# Cache Laravel config/routes/views for performance
RUN php artisan config:cache \
    && php artisan route:cache \
    && php artisan view:cache

# Make storage writable
RUN chmod -R 775 storage bootstrap/cache

# Expose the port Railway assigns
EXPOSE 8000

# Start Laravel server on the dynamic PORT Railway provides
CMD php artisan serve --host=0.0.0.0 --port=${PORT:-8000}
