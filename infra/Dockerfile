# From backend/: docker build -f infra/Dockerfile .
FROM php:8.4-fpm-alpine AS base
ADD --chmod=0755 https://github.com/mlocati/docker-php-extension-installer/releases/latest/download/install-php-extensions /usr/local/bin/
RUN install-php-extensions pdo_mysql intl gd opcache pcntl zip
WORKDIR /var/www

FROM base AS dev
COPY --from=composer:2 /usr/bin/composer /usr/local/bin/composer

FROM base AS build
COPY --from=composer:2 /usr/bin/composer /usr/local/bin/composer
COPY . .
RUN composer install --no-dev --prefer-dist --no-interaction --optimize-autoloader

FROM base
COPY --from=build --chown=www-data:www-data /var/www .
RUN ln -s ../storage/app/public public/storage
USER www-data
# The same image runs the queue (php artisan horizon), the scheduler
# (php artisan schedule:work) and real time (php artisan reverb:start).
CMD ["php-fpm"]
