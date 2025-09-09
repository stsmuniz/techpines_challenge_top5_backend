#!/bin/bash

# Wait for database to be ready
echo "Waiting for database..."
while ! nc -z db 3306; do
  sleep 0.1
done
echo "Database started"

# Install dependencies
composer install

# Generate application key
php artisan key:generate

# Run migrations
php artisan migrate --force

# Start PHP-FPM
php-fpm