#!/usr/bin/env bash
set -e

PORT="${PORT:-80}"

# Configure Apache to listen on Render assigned port
sed -i "s/Listen 80/Listen ${PORT}/g" /etc/apache2/ports.conf
sed -i "s/:80/:${PORT}/g" /etc/apache2/sites-available/000-default.conf

# Ensure directories exist and have proper permissions
mkdir -p /var/www/html/uploads/avatars /var/www/html/data/sessions
chown -R www-data:www-data /var/www/html/uploads /var/www/html/data

# Run automatic database initialization
php /var/www/html/docker/init_db.php || true

# Start Apache in foreground
exec apache2-foreground
