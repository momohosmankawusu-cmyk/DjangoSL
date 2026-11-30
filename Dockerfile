FROM php:8.2-apache

# Install PostgreSQL and SQLite development libraries and enable PHP extensions
RUN apt-get update \
    && apt-get install -y --no-install-recommends libpq-dev sqlite3 libsqlite3-dev \
    && docker-php-ext-install pdo pdo_pgsql pgsql pdo_sqlite \
    && a2enmod rewrite \
    && rm -rf /var/lib/apt/lists/*

WORKDIR /var/www/html
COPY . /var/www/html

# Normalize line endings on startup script and configure permissions
RUN sed -i 's/\r$//' /var/www/html/docker/start.sh \
    && chmod +x /var/www/html/docker/start.sh \
    && mkdir -p /var/www/html/uploads/avatars /var/www/html/data/sessions \
    && chown -R www-data:www-data /var/www/html/uploads /var/www/html/data

EXPOSE 80 10000
CMD ["/var/www/html/docker/start.sh"]
