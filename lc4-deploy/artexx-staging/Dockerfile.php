FROM php:8.3-fpm-alpine
RUN apk add --no-cache libzip-dev freetype-dev libjpeg-turbo-dev libpng-dev \
    && docker-php-ext-configure gd --with-freetype --with-jpeg \
    && docker-php-ext-install -j"$(nproc)" mysqli pdo_mysql zip gd exif opcache
WORKDIR /var/www/html