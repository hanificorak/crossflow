#!/bin/sh
set -e

artisan() {
    setpriv --reuid=www-data --regid=www-data --init-groups php artisan "$@"
}

# The "backup" service takes a full backup before this container starts (see docker-compose.yml).
if [ "$1" = "apache2-foreground" ]; then
    artisan migrate --force
    artisan crossflow:install
    artisan optimize
fi

exec docker-php-entrypoint "$@"
