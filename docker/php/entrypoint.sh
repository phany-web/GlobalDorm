#!/bin/sh
# =============================================================================
#  GSCDorm - everything that has to happen before php-fpm starts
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
#
#  DB_CONNECTION=sqlite (the shape render.yaml uses - Render has no managed MySQL
#  and a Free service is a single container) moves the database into the image as
#  a file: it is created below, handed to www-data, and given the one admin
#  account the first time it comes up empty. SEED_DEMO=true loads the full demo
#  data instead.
# =============================================================================
set -e

cd /var/www/html

log() {
    echo "[dormpay] $*"
}

# -----------------------------------------------------------------------------
# 0b. who is allowed to write the SQLite file
# -----------------------------------------------------------------------------
# PHP answers the requests as www-data; this script runs as root, and so do the
# "php artisan" commands below - and a database file root creates is root's 0644,
# which is a file www-data can read but not write. The directory has to be
# www-data's as well, because SQLite writes its rollback journal beside the
# database rather than into it. A database.sqlite arriving from an image (root,
# 0644) or from a checkout is the same trap from the other side; .dockerignore
# keeps that one out now. chmod is the belt to chown's braces, because it does not
# depend on the ownership change sticking; only root and www-data exist in this
# container, so 0777 exposes nothing.
secure_sqlite() {
    db="${1:-${DB_DATABASE:-/var/www/html/database/database.sqlite}}"
    dir="$(dirname "$db")"

    mkdir -p "$dir"

    # "$db"-* is the journal, plus -wal and -shm when a database was left in that
    # mode: they are www-data's to write too. With none of them present the glob
    # stays literal, which is what the -e test below filters out.
    for target in "$dir" "$db" "$db"-*; do
        [ -e "$target" ] || continue

        chown www-data:www-data "$target" 2>/dev/null || true
        chmod 0777 "$target" 2>/dev/null || true
    done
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
# 3b. the SQLite file, when there is no MySQL to wait for
# -----------------------------------------------------------------------------
# Nothing to reach: the database is a file next to the migrations. PHP has to
# own it, and SQLite writes its journal beside it, so the directory has to belong
# to www-data as well - this script runs as root, which makes it the moment to
# set both up (see secure_sqlite above). No DB_DATABASE means Laravel's own
# default, database/database.sqlite.
if [ "${DB_CONNECTION:-mysql}" = "sqlite" ]; then
    sqlite_db="${DB_DATABASE:-/var/www/html/database/database.sqlite}"

    if [ ! -f "$sqlite_db" ]; then
        log "creating the SQLite database at $sqlite_db"
        touch "$sqlite_db"
    fi

    secure_sqlite "$sqlite_db"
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

    # Step 3b creates the SQLite file - empty, because a deploy never ships one -
    # and a schema without rows is a login page nobody can get past, since no
    # users means no account at all. The one admin account is therefore created
    # once, while that file is still empty; a later start finds its users and
    # leaves the data alone. MySQL keeps the rule above (SEED_DEMO), because a
    # MySQL database usually outlives the container and must not be reseeded.
    if [ "${DB_CONNECTION:-mysql}" = "sqlite" ]; then
        users=$(php -r '
            try {
                $dsn = "sqlite:" . (getenv("DB_DATABASE") ?: "/var/www/html/database/database.sqlite");
                echo (int) (new PDO($dsn))->query("select count(*) from users")->fetchColumn();
            } catch (Throwable $e) {
                echo 0;
            }
        ' 2>/dev/null || echo 0)

        case "$users" in
            0 | "")
                log "empty SQLite database - creating the admin account"
                php artisan db:seed --class='Database\Seeders\AdminOnlySeeder' --force --ansi
                ;;
        esac
    fi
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

# -----------------------------------------------------------------------------
# 6. the SQLite file, one last time
# -----------------------------------------------------------------------------
# Every "php artisan" above ran as root, and root can have created the journal -
# or the database file itself - along the way. www-data is the writer from here
# on, so step 3b is repeated at the last moment before the servers start.
if [ "${DB_CONNECTION:-mysql}" = "sqlite" ]; then
    secure_sqlite "$sqlite_db"

    # A database its writer cannot write is a site that answers 500 the moment
    # anything is saved - a login, a form, the session itself - with "attempt to
    # write a readonly database". Better a line in the log now than that. su is
    # how the check is made as www-data rather than as root (options before the
    # user, which is the spelling every su understands); when the image does not
    # have su, the call is simply skipped.
    if command -v su >/dev/null 2>&1; then
        if su -s /bin/sh -c "test -w '$sqlite_db' && test -w '$(dirname "$sqlite_db")'" www-data; then
            log "the SQLite database and its directory are writable by www-data"
        else
            log "WARNING: www-data cannot write $sqlite_db - requests that save anything will fail"
        fi
    fi
fi

log "ready - starting: $*"

exec "$@"
