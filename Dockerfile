# --- PHP base image
FROM php:8.5-apache AS base
# GD with FreeType draws the app icon from ICON_LETTER.
RUN apt-get update && apt-get install -y --no-install-recommends unzip libpng-dev libfreetype-dev \
    && rm -rf /var/lib/apt/lists/* \
    && docker-php-ext-configure gd --with-freetype \
    && docker-php-ext-install pdo_mysql gd \
    && a2enmod rewrite headers \
    && a2dismod -f status autoindex
COPY docker/apache.conf /etc/apache2/sites-available/000-default.conf
COPY docker/php.ini /usr/local/etc/php/conf.d/crossflow.ini
WORKDIR /var/www/html

# --- CSS / JS
FROM node:24-alpine AS assets
WORKDIR /app
COPY package.json package-lock.json ./
RUN npm ci
COPY vite.config.js ./
COPY resources ./resources
RUN npm run build

# --- Production dependencies
FROM base AS vendor
COPY --from=composer:2 /usr/bin/composer /usr/bin/composer
COPY composer.json composer.lock ./
RUN composer install --no-dev --no-scripts --no-autoloader --no-interaction
COPY . .
RUN composer dump-autoload --no-dev --optimize

# --- Test image: includes dev dependencies, never connects to a database
FROM vendor AS test
RUN composer install --no-interaction
COPY --from=assets /app/public/build ./public/build
# Empty .env: Laravel looks for the file; settings come from phpunit.xml
RUN touch .env
CMD ["php", "artisan", "test"]

# --- Application
FROM base AS app
COPY --from=vendor /var/www/html ./
COPY --from=assets /app/public/build ./public/build
COPY docker/entrypoint.sh /usr/local/bin/crossflow-entrypoint
RUN chmod +x /usr/local/bin/crossflow-entrypoint \
    && chown -R www-data:www-data storage bootstrap/cache
ENTRYPOINT ["crossflow-entrypoint"]
CMD ["apache2-foreground"]
