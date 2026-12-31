FROM composer:2 AS vendor

WORKDIR /app

COPY composer.json composer.lock* ./
RUN composer install --no-dev --no-scripts --no-autoloader --no-interaction --prefer-dist

COPY . .
RUN composer dump-autoload --no-dev --optimize


FROM php:8.3-apache

RUN docker-php-ext-install pdo_mysql \
 && a2enmod rewrite headers remoteip \
 && cp "$PHP_INI_DIR/php.ini-production" "$PHP_INI_DIR/php.ini"

COPY docker/php-custom.ini $PHP_INI_DIR/conf.d/
COPY docker/apache-site.conf /etc/apache2/sites-available/000-default.conf

WORKDIR /var/www/app

COPY --from=vendor /app /var/www/app

RUN mkdir -p /var/www/uploads \
 && chown www-data:www-data /var/www/uploads