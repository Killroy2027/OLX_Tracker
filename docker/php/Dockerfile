FROM php:8.2-fpm-alpine

RUN apk add --no-cache libxml2-dev curl-dev autoconf g++ make linux-headers \
    && docker-php-ext-install pdo pdo_mysql \
    && pecl install pcov \
    && docker-php-ext-enable pcov

COPY --from=composer:2 /usr/bin/composer /usr/bin/composer

WORKDIR /var/www
