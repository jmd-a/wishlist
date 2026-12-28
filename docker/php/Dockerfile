FROM php:8.4-fpm-alpine

COPY --from=mlocati/php-extension-installer:2 /usr/bin/install-php-extensions /usr/local/bin/
COPY --from=composer:2 /usr/bin/composer /usr/local/bin/composer

RUN apk add --no-cache git unzip nano \
    && install-php-extensions \
        pdo_pgsql \
        intl \
        opcache \
        zip \
        apcu \
        bcmath \
        redis \
        xdebug

COPY conf.d/app.ini /usr/local/etc/php/conf.d/zz-app.ini
COPY fpm.conf /usr/local/etc/php-fpm.d/zz-app.conf
COPY crontab /etc/crontabs/root

ENV COMPOSER_ALLOW_SUPERUSER=1 \
    XDEBUG_MODE=off \
    EDITOR=nano \
    VISUAL=nano

WORKDIR /var/www/app
