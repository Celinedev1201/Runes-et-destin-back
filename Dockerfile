FROM php:8.5.13-apache-bookworm

RUN apt-get update \
    && apt-get install -y --no-install-recommends \
        unzip \
        libzip-dev \
        libpng-dev \
        libjpeg62-turbo-dev \
        libfreetype6-dev \
    && docker-php-ext-configure gd --with-freetype --with-jpeg \
    && docker-php-ext-install -j"$(nproc)" pdo_mysql gd zip \
    && rm -rf /var/lib/apt/lists/*

COPY --from=composer:2.11.3 /usr/bin/composer /usr/local/bin/composer

WORKDIR /var/www/html

RUN a2enmod rewrite \
    && sed -i \
        's!/var/www/html!/var/www/html/public!g' \
        /etc/apache2/sites-available/000-default.conf \
    && cp "$PHP_INI_DIR/php.ini-development" "$PHP_INI_DIR/php.ini"

COPY composer.json composer.lock ./

RUN composer install --no-interaction --prefer-dist --no-progress

COPY public/ ./public/
COPY src/ ./src/
COPY tests/ ./tests/
COPY phpunit.xml ./

EXPOSE 80

CMD ["apache2-foreground"]