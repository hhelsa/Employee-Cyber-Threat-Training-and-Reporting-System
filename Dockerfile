# Employee Cyber Threat Training and Reporting System (ECTRTS)
# PHP 8.2 + Apache image. Used by docker-compose.yml for local development and,
# unchanged, by Render (or any container host) for a hosted demo.
FROM php:8.2-apache

# System libraries for pdo_pgsql, gd (mPDF images), zip and intl.
RUN apt-get update \
 && apt-get install -y --no-install-recommends \
      libpq-dev libpng-dev libjpeg62-turbo-dev libfreetype6-dev libzip-dev libicu-dev unzip git \
 && docker-php-ext-configure gd --with-freetype --with-jpeg \
 && docker-php-ext-install -j"$(nproc)" pdo_pgsql pgsql gd zip intl bcmath \
 && a2enmod rewrite headers \
 && rm -rf /var/lib/apt/lists/*

COPY --from=composer:2 /usr/bin/composer /usr/bin/composer
ENV COMPOSER_ALLOW_SUPERUSER=1

# Serve the Yii web/ directory and allow its .htaccess (pretty URLs).
ENV APACHE_DOCUMENT_ROOT=/var/www/html/web
RUN sed -ri 's!/var/www/html!${APACHE_DOCUMENT_ROOT}!g' /etc/apache2/sites-available/*.conf \
 && sed -ri 's!/var/www/!${APACHE_DOCUMENT_ROOT}/!g' /etc/apache2/apache2.conf /etc/apache2/conf-available/*.conf \
 && printf '<Directory ${APACHE_DOCUMENT_ROOT}>\n    AllowOverride All\n    Require all granted\n</Directory>\n' \
      > /etc/apache2/conf-available/ectrts.conf \
 && echo "ServerName localhost" > /etc/apache2/conf-available/servername.conf \
 && a2enconf ectrts servername \
 && { echo 'upload_max_filesize=20M'; echo 'post_max_size=25M'; echo 'memory_limit=256M'; } > /usr/local/etc/php/conf.d/ectrts.ini

WORKDIR /var/www/html

# Install PHP dependencies first so they are cached between code changes.
COPY composer.json composer.lock ./
RUN composer install --no-dev --no-interaction --no-progress --prefer-dist --no-scripts --no-autoloader

COPY . .
RUN composer dump-autoload --no-dev --optimize \
 && cp composer.lock vendor/.installed-composer.lock \
 && mkdir -p runtime web/assets \
 && chown -R www-data:www-data runtime web/assets

COPY docker/entrypoint.sh /usr/local/bin/ectrts-entrypoint
RUN sed -i 's/\r$//' /usr/local/bin/ectrts-entrypoint && chmod +x /usr/local/bin/ectrts-entrypoint

EXPOSE 80
ENTRYPOINT ["ectrts-entrypoint"]
CMD ["apache2-foreground"]
