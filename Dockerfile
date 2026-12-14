FROM php:8.3-apache

# Install system dependencies & PHP extensions required by webERP + O!Save
RUN apt-get update && apt-get install -y --no-install-recommends \
        libpng-dev \
        libjpeg62-turbo-dev \
        libfreetype6-dev \
        libxml2-dev \
        libonig-dev \
        default-mysql-client \
        locales \
    && docker-php-ext-configure gd --with-freetype --with-jpeg \
    && docker-php-ext-install -j$(nproc) mysqli pdo_mysql gd mbstring gettext xml \
    && a2enmod rewrite \
    && rm -rf /var/lib/apt/lists/*

# PHP production tuning for webERP & O!Save
RUN { \
      echo "display_errors = Off"; \
      echo "log_errors = On"; \
      echo "max_execution_time = 300"; \
      echo "memory_limit = 256M"; \
      echo "date.timezone = Asia/Jakarta"; \
    } > /usr/local/etc/php/conf.d/osave.ini

WORKDIR /var/www/html
COPY . /var/www/html

RUN chmod +x /var/www/html/docker/entrypoint.sh \
    && chown -R www-data:www-data /var/www/html/weberp-core/companies /var/www/html/custom-osave/storage

EXPOSE 8080
ENTRYPOINT ["/var/www/html/docker/entrypoint.sh"]
