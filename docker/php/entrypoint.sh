#!/bin/sh
# =============================================================================
#  DormPay - everything that has to happen before php-fpm starts
# =============================================================================
#  One image is used for the web application, the queue worker and any one-off
#  "docker compose run app ..." shell, so every step below can be switched off
#  from the environment:
#
#     RUN_MIGRATIONS=false   do not touch the schema (queue workers, shells)
#     RUN_OPTIMIZE=false     do not cache config/routes/views
#     SEED_DEMO=true         migrate:fresh --seed first  -- WIPES THE DATABASE
#
#  Nothing here is destructive by default: it creates what is missing, waits for
#  MySQL, and runs the not-yet-run migrations.
# =============================================================================
set -e

cd /var/www/html

log() {
    echo "[dormpay] $*"
}

# -----------------------------------------------------------------------------
# 1. an .env to boot from, and an APP_KEY
# -----------------------------------------------------------------------------
# With Compose the real settings arrive as environment variables (the file
# backend/.env is loaded by docker-compose.yml) and beat whatever is written
# here. The file still has to exist, because artisan writes to it - the
# generated APP_KEY goes there, for instance.
if [ ! -f .env ]; then
    log "no .env yet - starting from .env.example"
    cp .env.example .env
fi

if [ -z "${APP_KEY}" ]; then
    log "APP_KEY is empty - generating one"
    php artisan key:generate --force --ansi
fi

# -----------------------------------------------------------------------------
# 2. storage/ and bootstrap/cache
# -----------------------------------------------------------------------------
# Both are volumes, so on a fresh machine they are empty - while this script
# runs as root and PHP runs as www-data, which makes this the moment to create
# the directories and hand them over.
mkdir -p \
    storage/app/public \
    storage/app/private \
    storage/framework/cache/data \
    storage/framework/sessions \
    storage/framework/views \
    storage/logs \
    bootstrap/cache

chown -R www-data:www-data storage bootstrap/cache 2>/dev/null || true

# public/storage -> storage/app/public, so uploads are reachable at /storage/...
# --relative makes the same link valid inside the nginx container, which has its
# own copy of public/. An existing link is left alone: in the development setup
# public/ is your checkout, and nothing here should rewrite files on your disk.
if [ ! -e public/storage ] && [ ! -L public/storage ]; then
    log "creating the public/storage link"
    php artisan storage:link --relative >/dev/null 2>&1 || true
fi

# -----------------------------------------------------------------------------
# 3. wait for MySQL
# -----------------------------------------------------------------------------
if [ "${DB_CONNECTION:-mysql}" = "mysql" ]; then
    log "waiting for MySQL on ${DB_HOST:-db}:${DB_PORT:-3306} ..."

    tries=0

    # "compose up" starts both containers at once; MySQL is only ready a few
    # seconds later, and "migrate" would otherwise fail on the first start.
    until php -r '
        $dsn = sprintf(
            "mysql:host=%s;port=%s;dbname=%s",
            getenv("DB_HOST") ?: "db",
            getenv("DB_PORT") ?: "3306",
            getenv("DB_DATABASE") ?: "globaldormdb1"
        );

        try {
            new PDO($dsn, getenv("DB_USERNAME") ?: "root", (string) getenv("DB_PASSWORD"), [PDO::ATTR_TIMEOUT => 3]);
        } catch (Throwable $e) {
            exit(1);
        }
    ' 2>/dev/null; do
        tries=$((tries + 1))

        if [ "$tries" -ge 45 ]; then
            log "still no database after ${tries} tries - starting anyway"
            break
        fi

        sleep 2
    done
fi

# -----------------------------------------------------------------------------
# 4. schema
# -----------------------------------------------------------------------------
if [ "${SEED_DEMO:-false}" = "true" ]; then
    log "SEED_DEMO=true - rebuilding the database from the seeders"
    php artisan migrate:fresh --seed --force --ansi
elif [ "${RUN_MIGRATIONS:-true}" != "false" ]; then
    log "running the migrations"
    php artisan migrate --force --ansi
fi

# -----------------------------------------------------------------------------
# 5. caches
# -----------------------------------------------------------------------------
# Cached config is fast but frozen - right for a demo box, wrong while working on
# the code, so "auto" simply follows APP_ENV.
optimize="${RUN_OPTIMIZE:-auto}"

if [ "$optimize" = "true" ] || { [ "$optimize" = "auto" ] && [ -n "${APP_ENV}" ] && [ "${APP_ENV}" != "local" ]; }; then
    log "caching config, routes, views and events (APP_ENV=${APP_ENV})"
    php artisan optimize --ansi
else
    # In development the code may be the checkout on your machine, and it may
    # still carry a config/routes cache from the last "php artisan optimize" you
    # ran there. That cache would win over the environment variables above, so
    # it is removed rather than trusted.
    if [ -f bootstrap/cache/config.php ] || [ -f bootstrap/cache/routes-v7.php ] || [ -f bootstrap/cache/events.php ]; then
        log "clearing a cached config/routes from a previous run"
        php artisan optimize:clear --ansi || true
    fi
fi

log "ready - starting: $*"

exec "$@"
