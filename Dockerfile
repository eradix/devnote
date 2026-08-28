# syntax=docker/dockerfile:1

# ---- front-end assets ----------------------------------------------------
# Tailwind v4's Vite plugin scans Blade files for class names (see CLAUDE.md),
# so this stage needs resources/views too, not just css/js.
FROM node:20-alpine AS assets
WORKDIR /app
COPY package.json package-lock.json ./
RUN npm ci
COPY vite.config.js ./
COPY resources ./resources
RUN npm run build

# ---- PHP application -------------------------------------------------------
FROM php:8.4-cli-alpine AS app
WORKDIR /app

# Extensions required by the app: pdo_mysql (DB), gd (dompdf images),
# zip (export-all, .md import parsing), mbstring + fileinfo (uploads).
ADD https://github.com/mlocati/docker-php-extension-installer/releases/latest/download/install-php-extensions /usr/local/bin/
RUN chmod +x /usr/local/bin/install-php-extensions \
    && install-php-extensions pdo_mysql gd zip mbstring fileinfo

COPY --from=composer:2 /usr/bin/composer /usr/bin/composer

# Dependencies first so this layer only rebuilds when they change.
COPY composer.json composer.lock ./
RUN composer install --no-dev --no-interaction --no-progress --no-scripts --prefer-dist

COPY . .
COPY --from=assets /app/public/build ./public/build

RUN composer dump-autoload --optimize \
    && php artisan package:discover --ansi

RUN mkdir -p storage/framework/cache storage/framework/sessions storage/framework/views \
        storage/logs bootstrap/cache \
    && chown -R www-data:www-data storage bootstrap/cache

COPY docker/entrypoint.sh /usr/local/bin/entrypoint.sh
RUN chmod +x /usr/local/bin/entrypoint.sh

USER www-data
EXPOSE 8000
ENTRYPOINT ["entrypoint.sh"]
CMD ["php", "artisan", "serve", "--host=0.0.0.0", "--port=8000"]
