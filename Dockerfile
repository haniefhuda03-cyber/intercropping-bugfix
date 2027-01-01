FROM composer:2@sha256:e9b7acaf51666397cca0df2e570b7e1bf01a3bb8154737244025b6e215baaa0e AS composer
FROM node:22-bookworm-slim@sha256:c88745c2d38bc82ba20d2bdfdb18423b1d2b8968dbcfc6dbae140044ed14b31e AS ui
WORKDIR /src
COPY package.json package-lock.json ./
RUN npm ci --include=optional --no-fund --no-audit \
    && node -e "import('rolldown'); import('lightningcss')"
COPY resources resources
COPY vite.config.js postcss.config.js tailwind.config.js ./
RUN npm run build

FROM php:8.3-apache-bookworm@sha256:3ffa42fa962c85f68e8d2f9f9cef71cd17f899ccd19262b54ac034141f9ecb74 AS php
RUN apt-get update && apt-get install -y --no-install-recommends \
        libzip-dev libpng-dev libicu-dev libjpeg-dev libfreetype-dev \
    && docker-php-ext-configure gd --with-freetype --with-jpeg \
    && docker-php-ext-install -j3 gd zip pdo_mysql intl pcntl bcmath opcache \
    && rm -rf /var/lib/apt/lists/* \
    && cp "$PHP_INI_DIR/php.ini-production" "$PHP_INI_DIR/php.ini" \
    && printf 'expose_php=Off\nmemory_limit=256M\nopcache.validate_timestamps=0\n' > "$PHP_INI_DIR/conf.d/production.ini"
WORKDIR /srv/app

FROM php AS deps
COPY --from=composer /usr/bin/composer /usr/bin/composer
COPY composer.json composer.lock ./
ENV COMPOSER_ALLOW_SUPERUSER=1
RUN composer install --no-dev --no-scripts --prefer-dist --no-interaction --no-progress \
    && composer check-platform-reqs --no-dev
COPY app app
COPY database database
RUN composer dump-autoload --no-dev --classmap-authoritative --no-scripts

FROM php AS runtime
RUN a2enmod ssl headers rewrite && a2dissite 000-default && echo 'Listen 8443' > /etc/apache2/ports.conf \
    && printf 'StartServers 2\nMinSpareServers 2\nMaxSpareServers 4\nMaxRequestWorkers 12\nMaxConnectionsPerChild 1000\n' \
        > /etc/apache2/mods-available/mpm_prefork.conf
COPY --from=deps /srv/app /srv/app
COPY artisan ./
COPY bootstrap bootstrap
COPY config config
COPY routes routes
COPY resources/views resources/views
COPY public public
COPY --from=ui /src/public/build public/build
COPY docker/site.conf /etc/apache2/sites-enabled/site.conf
COPY docker/check.php docker/start.sh /opt/
RUN mkdir -p storage/framework/cache/data storage/framework/views storage/framework/sessions storage/app storage/logs bootstrap/cache \
    && chown -R www-data:www-data storage bootstrap/cache \
    && test -s public/build/manifest.json && test ! -e .env && test ! -e public/hot
USER www-data
EXPOSE 8443
ENTRYPOINT ["sh", "/opt/start.sh"]
CMD ["web"]
