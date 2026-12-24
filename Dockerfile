FROM dunglas/frankenphp:1-php8.4

RUN install-php-extensions pcntl pdo_mysql redis opcache zip \
    && cp "$PHP_INI_DIR/php.ini-production" "$PHP_INI_DIR/php.ini"

COPY --from=composer:2 /usr/bin/composer /usr/bin/composer

WORKDIR /app

COPY composer.json composer.lock ./
RUN composer install --no-dev --no-scripts --no-autoloader --no-interaction

COPY . .
RUN composer dump-autoload --optimize --no-dev

EXPOSE 8000

CMD ["sh", "-c", "php artisan optimize && exec php artisan octane:start --server=frankenphp --host=0.0.0.0 --port=8000"]