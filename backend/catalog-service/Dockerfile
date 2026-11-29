FROM php:8.5-fpm
LABEL authors="Artem"

RUN apt-get update \
    && apt-get install -y curl git libpq-dev libzip-dev libonig-dev unzip \
    && rm -rf /var/lib/apt/lists/*

RUN docker-php-ext-install pdo pdo_pgsql sockets mbstring bcmath zip pcntl

COPY --from=composer:2 /usr/bin/composer /usr/bin/composer

RUN printf 'upload_max_filesize=6M\npost_max_size=10M\n' > /usr/local/etc/php/conf.d/uploads.ini

WORKDIR /var/www

COPY composer.json composer.lock ./
RUN composer install --no-dev --no-interaction --no-autoloader

COPY . .

# .dockerignore исключает storage/logs и кэш-папки (не тащим локальные файлы в образ) —
# поэтому сами директории нужно создать здесь, иначе Laravel не сможет писать логи/кэш.
RUN mkdir -p storage/framework/cache/data storage/framework/sessions storage/framework/views storage/logs bootstrap/cache \
    && chown -R www-data:www-data storage bootstrap/cache \
    && chmod -R 775 storage bootstrap/cache

RUN composer dump-autoload --no-dev --optimize

WORKDIR /var/www/public

CMD ["php-fpm"]
