FROM php:8.3-fpm AS app
WORKDIR /var/www/html

RUN apt-get update && apt-get install -y --no-install-recommends \
    git unzip libzip-dev libonig-dev \
    libpng-dev libjpeg-dev libfreetype6-dev \
    && docker-php-ext-configure gd --with-freetype --with-jpeg \
    && docker-php-ext-install pdo_mysql mbstring zip gd \
    && rm -rf /var/lib/apt/lists/*

COPY --from=composer:2 /usr/bin/composer /usr/local/bin/composer

# "--no-dev" for deployments; compose.demo.yaml clears it to get the seeders' Faker.
ARG COMPOSER_FLAGS=--no-dev
ENV COMPOSER_ALLOW_SUPERUSER=1

# Dependencies first, so source-only changes reuse this layer.
COPY composer.json composer.lock ./
RUN composer install $COMPOSER_FLAGS --no-interaction --prefer-dist --no-scripts --no-autoloader

COPY . .

RUN composer dump-autoload $COMPOSER_FLAGS --optimize \
    && rm -rf public/storage && ln -s ../storage/app/public public/storage \
    && chown -R www-data:www-data storage bootstrap/cache

EXPOSE 9000

CMD ["php-fpm"]

# Built only on request: docker build --target test .
FROM app AS test
RUN composer install --no-interaction --prefer-dist \
    && APP_KEY=base64:$(head -c 32 /dev/urandom | base64) php vendor/bin/phpunit

FROM nginx:alpine AS web

COPY nginx.conf /etc/nginx/conf.d/default.conf
COPY --from=app /var/www/html/public /var/www/html/public
# Target of the public/storage symlink; compose mounts the uploads volume here.
COPY --from=app /var/www/html/storage/app/public /var/www/html/storage/app/public
