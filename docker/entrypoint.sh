#!/bin/sh
# Container start-up: dependencies -> wait for database -> migrate -> seed (first run) -> Apache.
set -e
cd /var/www/html

# Hosts such as Render tell the container which port to listen on.
if [ -n "${PORT:-}" ] && [ "$PORT" != "80" ]; then
    sed -ri "s/^Listen 80$/Listen ${PORT}/" /etc/apache2/ports.conf
    sed -ri "s/<VirtualHost \*:80>/<VirtualHost *:${PORT}>/" /etc/apache2/sites-available/000-default.conf
fi

# Local development mounts the source code over the image, and keeps vendor/ in a volume.
# (Re)install packages when vendor/ is missing or was installed from a different composer.lock.
if [ ! -f vendor/autoload.php ] || ! cmp -s composer.lock vendor/.installed-composer.lock; then
    echo "[ectrts] Installing Composer packages..."
    if [ "${APP_ENV:-dev}" = "prod" ]; then
        flags="--no-dev --optimize-autoloader"
    else
        flags=""
    fi
    if composer install --no-interaction --no-progress --prefer-dist $flags; then
        cp composer.lock vendor/.installed-composer.lock
    elif [ -f vendor/autoload.php ]; then
        echo "[ectrts] Composer install failed; continuing with the packages already installed." >&2
    else
        echo "[ectrts] Composer install failed and no packages are installed." >&2
        exit 1
    fi
fi

mkdir -p runtime web/assets
chown -R www-data:www-data runtime web/assets 2>/dev/null || true

echo "[ectrts] Waiting for the database..."
tries=0
until php -r 'require "config/bootstrap.php"; $c = require "config/db.php"; new PDO($c["dsn"], $c["username"], $c["password"]);' 2>/dev/null; do
    tries=$((tries + 1))
    if [ "$tries" -ge 60 ]; then
        echo "[ectrts] Database not reachable after 60 attempts." >&2
        exit 1
    fi
    sleep 2
done

echo "[ectrts] Running migrations..."
php yii migrate --interactive=0

if [ "${SEED_DEMO_DATA:-true}" = "true" ]; then
    echo "[ectrts] Seeding demo data (skipped automatically if already seeded)..."
    php yii seed/ectvs
fi

# Files created by the CLI above (cache, logs) must stay writable by Apache.
chown -R www-data:www-data runtime web/assets 2>/dev/null || true

exec "$@"
