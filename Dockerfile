# Laravel 13, match the PHP 8.4 runtime currently tested in WSL.
FROM composer:2 AS composer
FROM php:8.4-apache-bookworm

ENV COMPOSER_ALLOW_SUPERUSER=1
WORKDIR /var/www/html

RUN apt-get update \
    && apt-get install -y --no-install-recommends ca-certificates libpq-dev libzip-dev libpng-dev libjpeg62-turbo-dev libfreetype6-dev libwebp-dev unzip \
    && docker-php-ext-configure gd --with-freetype --with-jpeg --with-webp \
    && docker-php-ext-install -j2 pdo_pgsql zip gd pcntl opcache \
    && a2enmod rewrite headers \
    && rm -rf /var/lib/apt/lists/*

COPY --from=composer /usr/bin/composer /usr/local/bin/composer
COPY composer.json composer.lock ./
COPY artisan ./
COPY app/ app/
COPY bootstrap/ bootstrap/
COPY config/ config/
COPY database/migrations/ database/migrations/
COPY database/seeders/ database/seeders/
COPY public/ public/
COPY resources/ resources/
COPY routes/ routes/

# Build only from the lockfile; do not access runtime secrets, seed or migrate.
RUN mkdir -p storage/app/private storage/app/public storage/framework/cache/data storage/framework/sessions storage/framework/views storage/logs bootstrap/cache \
    && composer install --no-dev --prefer-dist --no-interaction --no-progress --no-scripts --optimize-autoloader \
    && composer check-platform-reqs --no-dev \
    && chown -R www-data:www-data storage bootstrap/cache \
    && mkdir -p /var/run/apache2 /var/lock/apache2 \
    && chown -R www-data:www-data /var/run/apache2 /var/lock/apache2

COPY deploy/render/apache.conf /etc/apache2/sites-available/000-default.conf
COPY deploy/render/php.ini /usr/local/etc/php/conf.d/portfolio.ini
COPY deploy/render/mpm-prefork.conf /etc/apache2/mods-available/mpm_prefork.conf
COPY deploy/render/supabase-root-2021.crt /etc/ssl/certs/portfolio-supabase-root-2021.crt
COPY deploy/render/deploy.sh /usr/local/bin/portfolio-deploy
RUN printf 'Listen 10000\n' > /etc/apache2/ports.conf \
    && chmod 0755 /usr/local/bin/portfolio-deploy

USER www-data
EXPOSE 10000
CMD ["/usr/local/bin/portfolio-deploy"]
