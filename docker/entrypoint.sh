#!/bin/sh
set -e
cd /var/www/html
# wait for MySQL, then migrate (idempotent)
until php artisan migrate --force >/dev/null 2>&1; do echo "waiting for database..."; sleep 3; done
php artisan config:cache && php artisan route:cache && php artisan view:cache
# hourly ETA recalculation (schedule:run every minute in the background)
( while true; do php artisan schedule:run >/dev/null 2>&1; sleep 60; done ) &
exec "$@"
