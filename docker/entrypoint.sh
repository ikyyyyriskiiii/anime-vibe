#!/bin/sh
set -e

cd /var/www/html

# Variabel service MySQL Railway -> variabel DB_* Laravel (hanya bila DB_HOST belum diset).
if [ -z "$DB_HOST" ] && [ -n "$MYSQLHOST" ]; then
  export DB_CONNECTION=mysql
  export DB_HOST="$MYSQLHOST"
  export DB_PORT="${MYSQLPORT:-3306}"
  export DB_DATABASE="${MYSQLDATABASE:-anime_vibe}"
  export DB_USERNAME="${MYSQLUSER:-root}"
  export DB_PASSWORD="${MYSQLPASSWORD:-}"
fi

# APP_KEY wajib berasal dari Railway Variables. Jangan dibuat ulang saat start:
# kunci baru tiap restart membatalkan sesi/secret terenkripsi dan beda antar replika.
if [ -z "$APP_KEY" ]; then
  echo "APP_KEY belum diset di Railway Variables. Buat di lokal: php artisan key:generate --show" >&2
  exit 1
fi

PORT="${PORT:-8080}"
sed -ri "s/^Listen 80$/Listen ${PORT}/" /etc/apache2/ports.conf
sed -ri "s/:80>/:${PORT}>/" /etc/apache2/sites-available/000-default.conf

# Migrasi non-destruktif saja (tanpa migrate:fresh/db:wipe). Seeder demo dan impor
# katalog TIDAK dijalankan otomatis saat startup; jalankan manual bila perlu.
# Risiko: beberapa replika start bersamaan bisa berebut lock migrasi; pakai 1 replika saat deploy.
tries=0
until php artisan migrate --force; do
  tries=$((tries + 1))
  if [ "$tries" -ge 10 ]; then
    echo "Database belum siap setelah 10 percobaan" >&2
    exit 1
  fi
  sleep 2
done

# Symlink public/storage -> storage/app/public agar file upload bisa diakses publik.
php artisan storage:link --force >/dev/null 2>&1 || true

php artisan config:cache
php artisan route:cache
php artisan view:cache

chown -R www-data:www-data storage bootstrap/cache

a2dismod -q mpm_event >/dev/null 2>&1 || true
a2dismod -q mpm_worker >/dev/null 2>&1 || true
a2enmod -q mpm_prefork >/dev/null 2>&1 || true

exec "$@"
