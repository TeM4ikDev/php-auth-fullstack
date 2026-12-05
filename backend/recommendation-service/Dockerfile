FROM php:8.5-fpm
LABEL authors="Artem"

RUN apt-get update \
    && apt-get install -y curl git libpq-dev libzip-dev libonig-dev unzip \
    && rm -rf /var/lib/apt/lists/*

RUN docker-php-ext-install pdo pdo_pgsql sockets mbstring bcmath zip pcntl

RUN printf '[www]\npm.max_children = 20\n' > /usr/local/etc/php-fpm.d/zz-pool.conf

COPY --from=composer:2 /usr/bin/composer /usr/bin/composer

WORKDIR /var/www

COPY composer.json composer.lock ./
RUN composer install --no-dev --no-interaction --no-autoloader

COPY . .

RUN mkdir -p storage/framework/cache/data storage/framework/sessions storage/framework/views storage/logs bootstrap/cache \
    && chown -R www-data:www-data storage bootstrap/cache \
    && chmod -R 775 storage bootstrap/cache

RUN composer dump-autoload --no-dev --optimize

WORKDIR /var/www/public

CMD ["php-fpm"]
