FROM php:8.5.13-cli-alpine3.24

RUN set -eux; \
    apk upgrade --no-cache; \
    apk add --no-cache \
        unzip \
        freetype \
        libjpeg-turbo \
        libpng \
        libzip; \
    apk add --no-cache --virtual .build-deps \
        $PHPIZE_DEPS \
        freetype-dev \
        libjpeg-turbo-dev \
        libpng-dev \
        libzip-dev; \
    docker-php-ext-configure gd --with-freetype --with-jpeg; \
    docker-php-ext-install -j"$(nproc)" pdo_mysql gd zip; \
    apk del .build-deps; \
    php -r 'foreach (["curl", "dom", "mbstring", "pdo_mysql", "gd", "zip", "xmlwriter"] as $extension) { if (!extension_loaded($extension)) { fwrite(STDERR, "Extension manquante : " . $extension . PHP_EOL); exit(1); } }'

COPY --from=composer:2.11.3 /usr/bin/composer /usr/local/bin/composer

WORKDIR /var/www/html

RUN cp "$PHP_INI_DIR/php.ini-development" "$PHP_INI_DIR/php.ini"

COPY composer.json composer.lock ./

RUN composer install --no-interaction --prefer-dist --no-progress

COPY public/ ./public/
COPY src/ ./src/
COPY tests/ ./tests/
COPY phpunit.xml ./

RUN mkdir -p .phpunit.cache \
    && chown www-data:www-data .phpunit.cache \
    && chown root:root /var/www/html \
    && chmod 0755 /var/www/html

USER www-data

EXPOSE 8000

# Serveur reserve au developpement local et aux tests.
CMD ["php", "-S", "0.0.0.0:8000", "-t", "public", "public/index.php"]
