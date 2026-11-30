FROM php:8.2-apache

# Install PostgreSQL client headers and enable PDO_PGSQL, PGSQL, and PDO_SQLITE
RUN apt-get update \
    && apt-get install -y --no-install-recommends libpq-dev sqlite3 libsqlite3-dev \
    && docker-php-ext-install pdo pdo_pgsql pgsql pdo_sqlite \
    && a2enmod rewrite \
    && rm -rf /var/lib/apt/lists/*

WORKDIR /var/www/html
COPY . /var/www/html

# Set appropriate permissions for uploads and sqlite runtime data
RUN mkdir -p /var/www/html/uploads/avatars /var/www/html/data \
    && chown -R www-data:www-data /var/www/html/uploads /var/www/html/data

EXPOSE 80
CMD ["apache2-foreground"]
