FROM node:22-bookworm-slim AS frontend

WORKDIR /app

COPY package.json package-lock.json ./
RUN npm ci

COPY resources ./resources
COPY vite.config.js ./
RUN npm run build

FROM php:8.5-apache-bookworm AS application

ENV APP_ENV=production \
    APP_DEBUG=false \
    SESSION_SECURE_COOKIE=true

RUN apt-get update \
    && apt-get install --no-install-recommends --yes \
        libfreetype6-dev \
        libicu-dev \
        libjpeg62-turbo-dev \
        libonig-dev \
        libpng-dev \
        libwebp-dev \
        libzip-dev \
        unzip \
        util-linux \
    && docker-php-ext-configure gd --with-freetype --with-jpeg --with-webp \
    && docker-php-ext-install -j"$(nproc)" bcmath gd intl mbstring pdo_mysql zip \
    && a2enmod expires headers rewrite \
    && rm -rf /var/lib/apt/lists/*

COPY --from=composer:2 /usr/bin/composer /usr/local/bin/composer

WORKDIR /var/www/html

COPY composer.json composer.lock ./
RUN composer install \
        --no-dev \
        --no-interaction \
        --no-progress \
        --no-scripts \
        --prefer-dist

COPY . .
COPY --from=frontend /app/public/build ./public/build
COPY docker/apache.conf /etc/apache2/sites-available/000-default.conf
COPY docker/production.ini /usr/local/etc/php/conf.d/production.ini
COPY --chmod=0755 docker/entrypoint.sh /usr/local/bin/falola-entrypoint

RUN composer dump-autoload --classmap-authoritative --no-dev --no-interaction --no-scripts \
    && composer check-platform-reqs --no-dev \
    && install -d -o www-data -g www-data \
        storage/app/private storage/framework/cache/data storage/framework/sessions \
        storage/framework/views storage/logs bootstrap/cache \
    && chown -R www-data:www-data storage bootstrap/cache \
    && chmod -R ug+rwX storage bootstrap/cache \
    && php -r 'exit(function_exists("imagejpeg") && function_exists("imagepng") && function_exists("imagewebp") ? 0 : 1);' \
    && apache2ctl configtest

EXPOSE 80

HEALTHCHECK --interval=15s --timeout=5s --start-period=180s --retries=4 \
    CMD ["php", "-r", "exit(@file_get_contents('http://127.0.0.1/up') === false ? 1 : 0);"]

ENTRYPOINT ["falola-entrypoint"]
CMD ["apache2-foreground"]
