#!/bin/sh
set -eu

PORT="${PORT:-8080}"

# Make Apache listen on the port Railway expects.
sed -ri "s/^Listen 80$/Listen ${PORT}/" /etc/apache2/ports.conf
sed -ri "s/:80>/:${PORT}>/" /etc/apache2/sites-available/000-default.conf

# Generate runtime config.php files (DB credentials + public URL).
php /var/www/deploy/gen_config.php

# Import the seed database on first boot.
php /var/www/deploy/db_import.php

# Ensure writable runtime directories.
mkdir -p /var/www/storage/cache /var/www/storage/logs /var/www/storage/session /var/www/storage/download /var/www/storage/upload
mkdir -p /var/www/html/store/image/cache
chown -R www-data:www-data /var/www/storage || true
chown -R www-data:www-data /var/www/html/store/image || true

exec apache2-foreground
