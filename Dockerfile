FROM php:8.4-apache

# Pasang driver PostgreSQL (Supabase) dan MySQL/MariaDB
RUN apt-get update \
    && apt-get install -y --no-install-recommends libpq-dev \
    && docker-php-ext-install -j"$(nproc)" pdo_pgsql pgsql pdo_mysql \
    && a2enmod rewrite headers \
    && rm -rf /var/lib/apt/lists/*

# Arahkan DocumentRoot ke folder public/
ENV APACHE_DOCUMENT_ROOT=/var/www/html/public
RUN sed -ri -e 's!/var/www/html!${APACHE_DOCUMENT_ROOT}!g' /etc/apache2/sites-available/*.conf \
    && sed -ri -e 's!/var/www/!${APACHE_DOCUMENT_ROOT}!g' /etc/apache2/apache2.conf /etc/apache2/conf-available/*.conf

# Konfigurasi PHP produksi
RUN { \
        echo 'expose_php = Off'; \
        echo 'date.timezone = Asia/Jakarta'; \
        echo 'upload_max_filesize = 10M'; \
        echo 'post_max_size = 12M'; \
    } > /usr/local/etc/php/conf.d/soslink.ini

WORKDIR /var/www/html
COPY . /var/www/html

# Pastikan file .env lokal tidak ikut terbawa ke dalam image
RUN rm -f /var/www/html/.env \
    && chown -R www-data:www-data /var/www/html

EXPOSE 8080

# Mendukung variabel PORT dinamis dari Render, Railway, Koyeb, atau Fly.io
CMD ["sh", "-c", "PORT=${PORT:-8080}; sed -i -E \"s/^Listen [0-9]+/Listen ${PORT}/\" /etc/apache2/ports.conf && sed -i -E \"s/<VirtualHost \\*:[0-9]+>/<VirtualHost *:${PORT}>/\" /etc/apache2/sites-available/000-default.conf && exec apache2-foreground"]
