#!/bin/sh
set -e

cd /var/www/html

if [ -z "$DB_HOST" ] && [ -n "$MYSQLHOST" ]; then
  export DB_CONNECTION=mysql
  export DB_HOST="$MYSQLHOST"
  export DB_PORT="${MYSQLPORT:-3306}"
  export DB_DATABASE="${MYSQLDATABASE:-anime_vibe}"
  export DB_USERNAME="${MYSQLUSER:-root}"
  export DB_PASSWORD="${MYSQLPASSWORD:-}"
fi

if [ -z "$APP_KEY" ]; then
  export APP_KEY="$(php artisan key:generate --show)"
fi

PORT="${PORT:-8080}"
sed -ri "s/^Listen 80$/Listen ${PORT}/" /etc/apache2/ports.conf
sed -ri "s/:80>/:${PORT}>/" /etc/apache2/sites-available/000-default.conf

tries=0
until php artisan migrate --force; do
  tries=$((tries + 1))
  if [ "$tries" -ge 10 ]; then
    echo "Database belum siap setelah 10 percobaan" >&2
    exit 1
  fi
  sleep 2
done

if [ "$SEED_DEMO" = "true" ]; then
  php artisan db:seed --force
fi

php artisan anime:import-katalog

php artisan storage:link --force >/dev/null 2>&1 || true
php artisan config:cache
php artisan route:cache
php artisan view:cache

chown -R www-data:www-data storage bootstrap/cache

echo "MPM modules before fix:" >&2
ls -l /etc/apache2/mods-enabled/ 2>&1 | grep -i mpm >&2 || true
a2dismod -q mpm_event 2>&1 >&2 || true
a2dismod -q mpm_worker 2>&1 >&2 || true
a2enmod mpm_prefork 2>&1 >&2 || true
echo "MPM modules after fix:" >&2
ls -l /etc/apache2/mods-enabled/ 2>&1 | grep -i mpm >&2 || true
apache2ctl configtest >&2 2>&1 || true

exec "$@"
