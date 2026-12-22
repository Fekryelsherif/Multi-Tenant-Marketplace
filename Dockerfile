# Multi-Tenant-Marketplace (Laravel 10 / PHP 8.2) — Render demo image
# Stage 1: install Composer dependencies only (cached until composer.lock changes)
FROM serversideup/php:8.2-fpm-nginx AS vendor
COPY --chown=www-data:www-data composer.json composer.lock ./
RUN composer install --no-dev --no-interaction --no-autoloader --no-scripts

# Stage 2: runtime image (Nginx + PHP-FPM in one container, listens on 8080)
FROM serversideup/php:8.2-fpm-nginx
ENV PHP_OPCACHE_ENABLE=1
COPY --chown=www-data:www-data --from=vendor /var/www/html/vendor ./vendor
COPY --chown=www-data:www-data . .
RUN composer dump-autoload --no-dev --optimize
EXPOSE 8080
