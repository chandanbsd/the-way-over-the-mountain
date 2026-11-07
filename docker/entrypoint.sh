#!/bin/sh
# Prepares /data, migrates and seeds, then hands over to the process supervisor.
set -eu

DATA=/data
cd /app

mkdir -p \
    "$DATA/storage/app/private" \
    "$DATA/storage/app/public" \
    "$DATA/storage/framework/cache" \
    "$DATA/storage/framework/sessions" \
    "$DATA/storage/framework/views" \
    "$DATA/storage/logs"
touch "$DATA/database.sqlite"

# The app key also seals the banned-email list, so it must survive. If none is given we make one
# and keep it in the data folder, which is what gets backed up.
if [ -z "${APP_KEY:-}" ]; then
    if [ ! -s "$DATA/app_key" ]; then
        php artisan key:generate --show --no-ansi > "$DATA/app_key"
        echo "================================================================"
        echo "A new app key was generated and saved to /data/app_key."
        echo "Back up your data folder. Losing this key un-bans every rejected email."
        echo "================================================================"
    fi
    APP_KEY="$(cat "$DATA/app_key")"
    export APP_KEY
fi

chown -R www-data:www-data "$DATA"
chmod 600 "$DATA/app_key" 2>/dev/null || true

runuser -u www-data -- php artisan migrate --force
runuser -u www-data -- php artisan db:seed --class=DatabaseSeeder --force
runuser -u www-data -- php artisan optimize

exec "$@"
