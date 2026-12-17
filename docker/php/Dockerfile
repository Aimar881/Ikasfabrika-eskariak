# syntax=docker/dockerfile:1
#
# IkasFabrika Eskariak — irudi bakarreko fitxategia, bi helburu (target):
#   app : PHP-FPM + Laravel aplikazioa
#   web : nginx, fitxategi estatikoak zerbitzatu eta PHP eskaerak "app"-era bidali

########## 1. Aktiboak (CSS/JS/letra-tipoak) ##########
FROM node:22-alpine AS aktiboak
WORKDIR /app
COPY package.json package-lock.json ./
RUN npm ci --no-audit --no-fund
COPY vite.config.js ./
COPY resources ./resources
RUN npm run build

########## 2. PHP menpekotasunak ##########
FROM composer:2 AS vendor
WORKDIR /app
COPY composer.json composer.lock ./
RUN composer install --no-dev --no-scripts --no-autoloader --no-interaction --prefer-dist --ignore-platform-reqs
COPY . .
RUN composer dump-autoload --no-dev --optimize --classmap-authoritative --no-scripts

########## 3. Aplikazioa (PHP-FPM) ##########
FROM php:8.3-fpm-alpine AS app

COPY --from=mlocati/php-extension-installer:2 /usr/bin/install-php-extensions /usr/local/bin/
RUN install-php-extensions pdo_mysql intl opcache zip \
    && apk add --no-cache su-exec tzdata \
    && mv "$PHP_INI_DIR/php.ini-production" "$PHP_INI_DIR/php.ini"

COPY docker/php/php.ini $PHP_INI_DIR/conf.d/zz-eskariak.ini
COPY docker/php/fpm.conf /usr/local/etc/php-fpm.d/zz-eskariak.conf
COPY docker/php/entrypoint.sh /usr/local/bin/eskariak-entrypoint

WORKDIR /var/www/html
COPY --chown=www-data:www-data . .
COPY --chown=www-data:www-data --from=vendor /app/vendor ./vendor
COPY --chown=www-data:www-data --from=aktiboak /app/public/build ./public/build

RUN rm -rf docker tests node_modules .env \
    && chmod +x /usr/local/bin/eskariak-entrypoint \
    && php artisan package:discover --ansi

VOLUME ["/var/www/html/storage"]
EXPOSE 9000
ENTRYPOINT ["eskariak-entrypoint"]
CMD ["php-fpm"]

########## 4. Web zerbitzaria (nginx) ##########
FROM nginx:1.27-alpine AS web
COPY docker/nginx/default.conf.template /etc/nginx/templates/default.conf.template
COPY --from=app /var/www/html/public /var/www/html/public
