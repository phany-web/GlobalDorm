#!/bin/sh
# =============================================================================
#  GSCDorm - php-fpm and nginx in one container
# =============================================================================
#  By the time this runs, docker/php/entrypoint.sh has already been through:
#  .env and APP_KEY, the storage directories, the database (the wait for MySQL,
#  or the SQLite file), the migrations and the caches ("docker/php/entrypoint.sh"
#  is the image's ENTRYPOINT and it execs this script as its CMD). All that is
#  left is to put the two servers up.
#
#  The platform decides the port and health-checks it, so nginx - not php-fpm -
#  is the process the container ends with:
#
#     $PORT          the port to listen on (10000 on Render, 8000 on Fly, ...)
#     RUN_MIGRATIONS see entrypoint.sh; nothing extra is needed here
#
#  Nothing in this script is GSCDorm-specific beyond the paths, so the only
#  thing it does "blindly" is trust that the image contains the template.
# =============================================================================
set -e

log() {
    echo "[dormpay] $*"
}

# Render always sets PORT; the fallback keeps "docker run" from asking for it.
port="${PORT:-10000}"

# -----------------------------------------------------------------------------
# 1. the nginx server block, for this port
# -----------------------------------------------------------------------------
# __PORT__ is the placeholder in docker/nginx/render.conf.template. The rendered
# file lands in conf.d/, which the Debian nginx.conf includes into http{}, so a
# server block there is exactly what nginx expects.
log "rendering the nginx server block for port ${port}"

sed "s/__PORT__/${port}/g" \
    /etc/nginx/templates/dormpay.conf.template \
    > /etc/nginx/conf.d/dormpay.conf

# A configuration mistake should stop the container with a readable message
# instead of half-starting the stack.
nginx -t

# -----------------------------------------------------------------------------
# 2. php-fpm, in the background
# -----------------------------------------------------------------------------
# -F keeps php-fpm in the foreground (the official image's zz-docker.conf says
# "daemonize = no"); the shell's "&" is what puts it in the background, which is
# more predictable than -D. The pool that answers on 127.0.0.1:9000 is the one
# the image ships, with the sizing from docker/php/render-fpm.conf.
log "starting php-fpm"

php-fpm -F &

# nginx would answer 502 to the first requests otherwise - and the first request
# is usually the platform's own health check, which must not fail.
tries=0

while ! php -r 'exit(@fsockopen("127.0.0.1", 9000) ? 0 : 1);' 2>/dev/null; do
    tries=$((tries + 1))

    if [ "$tries" -ge 30 ]; then
        log "php-fpm did not answer within ${tries}s - starting nginx anyway"
        break
    fi

    sleep 1
done

# -----------------------------------------------------------------------------
# 3. nginx, in the foreground
# -----------------------------------------------------------------------------
# exec: nginx replaces this shell, so it is PID 1 and receives the platform's
# SIGTERM itself when the instance is stopped. -e sends nginx' own startup
# messages to the container output instead of /var/log/nginx/error.log.
log "ready - starting nginx on 0.0.0.0:${port}"

exec nginx -g 'daemon off;' -e /dev/stderr
