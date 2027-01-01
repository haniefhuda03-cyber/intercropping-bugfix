#!/bin/sh
set -eu
umask 027
cd /srv/app
read_secret() {
    value=$(cat "/run/secrets/$1")
    [ -n "$value" ] || { echo "Empty secret: $1" >&2; exit 1; }
    printf '%s' "$value"
}

APP_KEY=$(read_secret app_key)
APP_URL="https://$WEB_HOST"
if [ "$WEB_PORT" != 443 ]; then APP_URL="$APP_URL:$WEB_PORT"; fi
export APP_KEY APP_URL
case "$1" in
    migrate) DB_PASSWORD=$(read_secret migration_password) ;;
    web) DB_PASSWORD=$(read_secret db_password); MAIL_PASSWORD=$(read_secret smtp_password); export MAIL_PASSWORD ;;
    worker) DB_PASSWORD=$(read_secret db_password); MQTT_PASSWORD=$(read_secret mqtt_password); export MQTT_PASSWORD ;;
    *) exit 64 ;;
esac
export DB_PASSWORD

# Caches live on per-container tmpfs. Never bake runtime values into a layer.
php artisan config:cache --quiet
unset APP_KEY DB_PASSWORD MAIL_PASSWORD MQTT_PASSWORD
php /opt/check.php "init-$1"
case "$1" in
    migrate) exec php artisan migrate --force --no-interaction ;;
    worker) exec php artisan mqtt:subscribe ;;
    web)
        php artisan route:cache --quiet
        php artisan view:cache --quiet
        export APACHE_RUN_DIR=/tmp APACHE_LOCK_DIR=/tmp APACHE_LOG_DIR=/tmp
        export APACHE_PID_FILE=/tmp/apache2.pid APACHE_RUN_USER=www-data APACHE_RUN_GROUP=www-data
        exec apache2 -DFOREGROUND
        ;;
esac
