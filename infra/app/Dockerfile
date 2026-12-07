FROM php:8.2-fpm

LABEL org.opencontainers.image.source="https://github.com/masmbull/CENTRALIZED-CAM"

# System dependencies
RUN apt-get update && apt-get install -y \
    git \
    curl \
    libpng-dev \
    libonig-dev \
    libxml2-dev \
    libzip-dev \
    libpq-dev \
    unzip \
    ffmpeg \
    && docker-php-ext-install pdo pdo_pgsql pgsql mbstring exif pcntl bcmath gd zip xml dom simplexml xmlreader xmlwriter \
    && rm -rf /var/lib/apt/lists/*

# Install Composer
COPY --from=composer:2 /usr/bin/composer /usr/bin/composer

WORKDIR /var/www/html

COPY --chown=www-data:www-data . /var/www/html

RUN mkdir -p \
    storage/app/private \
    storage/app/public \
    storage/framework/cache/data \
    storage/framework/sessions \
    storage/framework/testing \
    storage/framework/views \
    storage/logs \
    bootstrap/cache \
    && chown -R www-data:www-data storage bootstrap/cache

USER www-data
ENV COMPOSER_HOME=/tmp/composer
RUN composer install --no-dev --no-interaction --no-progress --prefer-dist --optimize-autoloader

EXPOSE 9000
CMD ["php-fpm"]
