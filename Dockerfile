FROM php:8.1-apache

# PHP extensions required by OpenCart 4 (mysqli, gd, zip).
RUN apt-get update \
    && apt-get install -y --no-install-recommends \
        libpng-dev libjpeg62-turbo-dev libfreetype6-dev libzip-dev \
    && docker-php-ext-configure gd --with-freetype --with-jpeg \
    && docker-php-ext-install -j"$(nproc)" mysqli gd zip \
    && a2enmod rewrite headers \
    && rm -rf /var/lib/apt/lists/*

# Point Apache's document root at the OpenCart store directory.
RUN sed -ri -e 's!/var/www/html!/var/www/html/store!g' \
        /etc/apache2/sites-available/*.conf \
        /etc/apache2/conf-available/*.conf

# Trust Railway's reverse proxy for HTTPS detection.
COPY docker/ssl-proxy.conf /etc/apache2/conf-available/ssl-proxy.conf
RUN a2enconf ssl-proxy

WORKDIR /var/www/html

COPY store/ /var/www/html/store/
COPY storage/ /var/www/storage/
COPY deploy/ /var/www/deploy/
COPY docker/entrypoint.sh /usr/local/bin/entrypoint.sh
RUN chmod +x /usr/local/bin/entrypoint.sh

RUN { \
        echo 'upload_max_filesize = 64M'; \
        echo 'post_max_size = 64M'; \
        echo 'memory_limit = 256M'; \
    } > /usr/local/etc/php/conf.d/rasmati.ini

ENV PORT=8080
EXPOSE 8080

ENTRYPOINT ["/usr/local/bin/entrypoint.sh"]
CMD ["apache2-foreground"]
