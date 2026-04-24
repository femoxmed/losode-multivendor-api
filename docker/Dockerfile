FROM php:8.3-cli

RUN apt-get update && apt-get install -y \
    git \
    unzip \
    libzip-dev \
    libpq-dev \
    libicu-dev \
    && docker-php-ext-install pdo pdo_mysql pdo_pgsql zip intl \
    && pecl install redis \
    && docker-php-ext-enable redis \
    && rm -rf /var/lib/apt/lists/*

COPY --from=composer:2 /usr/bin/composer /usr/bin/composer

WORKDIR /var/www/html

CMD sh -lc "mkdir -p bootstrap/cache storage/framework/cache storage/framework/sessions storage/framework/views storage/logs public && chmod -R 775 bootstrap/cache storage || true && php artisan serve --host=0.0.0.0 --port=8000"
