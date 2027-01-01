FROM php:8.3-apache

RUN apt-get update && apt-get install -y --no-install-recommends \
    libpq-dev libicu-dev libpng-dev libjpeg62-turbo-dev libfreetype6-dev libzip-dev unzip \
    && docker-php-ext-configure gd --with-freetype --with-jpeg \
    && docker-php-ext-install -j2 pdo_pgsql intl gd zip bcmath opcache \
    && rm -rf /var/lib/apt/lists/* \
    && a2enmod rewrite \
    && sed -i 's/Listen 80$/Listen 10000/' /etc/apache2/ports.conf \
    && sed -i 's/:80>/:10000>/;s|DocumentRoot /var/www/html|DocumentRoot /var/www/html/public|' /etc/apache2/sites-available/000-default.conf \
    && printf '%s\n' '<Directory /var/www/html/public>' 'AllowOverride All' 'Options -Indexes +FollowSymLinks' '</Directory>' 'SetEnvIf X-Forwarded-Proto "^https$" HTTPS=on' > /etc/apache2/conf-enabled/ecocycle.conf \
    && printf '%s\n' 'display_errors=Off' 'upload_max_filesize=12M' 'post_max_size=32M' > /usr/local/etc/php/conf.d/ecocycle.ini

COPY --from=composer:2 /usr/bin/composer /usr/local/bin/composer
WORKDIR /var/www/html
ENV APP_ENV=production APP_DEBUG=false LOG_CHANNEL=stderr
COPY composer.json composer.lock ./
RUN composer install --no-dev --no-interaction --prefer-dist --no-scripts --no-autoloader
COPY . .
RUN mkdir -p bootstrap/cache storage/app/private storage/app/public storage/framework/cache/data storage/framework/sessions storage/framework/views storage/logs \
    && composer dump-autoload --no-dev --optimize --no-scripts \
    && ln -s ../storage/app/public public/storage \
    && chown -R www-data:www-data bootstrap/cache storage

EXPOSE 10000
CMD ["sh", "-ec", "export APP_URL=${RENDER_EXTERNAL_URL:?} && : ${APP_KEY:?} ${SUPABASE_DB_PASSWORD:?} && exec apache2-foreground"]
