FROM composer:2 AS composer

FROM php:8.4-apache-bookworm

ENV APP_ENV=dev \
    APP_DEBUG=0 \
    COMPOSER_ALLOW_SUPERUSER=1

RUN apt-get update \
    && apt-get install -y --no-install-recommends \
        git \
        unzip \
        libicu-dev \
        libonig-dev \
        libsqlite3-dev \
        libzip-dev \
    && docker-php-ext-install -j"$(nproc)" intl mbstring pdo_mysql pdo_sqlite zip opcache \
    && a2enmod rewrite \
    && rm -rf /var/lib/apt/lists/*

COPY --from=composer /usr/bin/composer /usr/local/bin/composer
COPY docker/apache.conf /etc/apache2/sites-available/000-default.conf

WORKDIR /var/www/html

# Les scripts Symfony ne sont pas exécutés pendant la construction : aucune base
# de données n'est nécessaire et aucune migration ni fixture n'est lancée.
COPY composer.json composer.lock symfony.lock ./
RUN composer install --no-interaction --prefer-dist --no-progress --no-scripts --no-autoloader \
    && composer clear-cache

COPY . .

RUN composer dump-autoload --classmap-authoritative --no-interaction --no-scripts \
    && composer check-platform-reqs \
    && test -f vendor/autoload_runtime.php \
    && mkdir -p var/cache var/log \
    && chown -R www-data:www-data var \
    && apache2ctl -t

EXPOSE 80

CMD ["apache2-foreground"]
