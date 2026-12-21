FROM composer:2 AS deps
WORKDIR /app
COPY composer.json ./
RUN composer install --no-dev --prefer-dist --no-interaction --no-progress --optimize-autoloader --ignore-platform-reqs

FROM php:8.2-apache
RUN apt-get update && apt-get install -y --no-install-recommends libpq-dev libpng-dev libjpeg62-turbo-dev libwebp-dev libonig-dev zlib1g-dev \
 && docker-php-ext-configure gd --with-jpeg --with-webp \
 && docker-php-ext-install -j"$(nproc)" pdo_pgsql gd mbstring \
 && rm -rf /var/lib/apt/lists/* \
 && a2enmod rewrite \
 && cp "$PHP_INI_DIR/php.ini-production" "$PHP_INI_DIR/php.ini"
RUN printf 'memory_limit=256M\nupload_max_filesize=2M\npost_max_size=8M\nexpose_php=Off\n' > "$PHP_INI_DIR/conf.d/bsw.ini" \
 && printf 'ServerTokens Prod\nServerSignature Off\nServerName localhost\n<Directory /var/www/html/public>\n AllowOverride All\n Require all granted\n</Directory>\n' > /etc/apache2/conf-available/bsw.conf \
 && a2enconf bsw \
 && sed -i 's#/var/www/html#/var/www/html/public#' /etc/apache2/sites-available/000-default.conf \
 && sed -i 's/Listen 80$/Listen ${PORT}/' /etc/apache2/ports.conf \
 && sed -i 's/<VirtualHost \*:80>/<VirtualHost *:${PORT}>/' /etc/apache2/sites-available/000-default.conf
ENV PORT=10000
WORKDIR /var/www/html
COPY --from=deps /app/vendor ./vendor
COPY public ./public
COPY src ./src
COPY bin ./bin
EXPOSE 10000
