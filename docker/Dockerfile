# syntax=docker/dockerfile:1

# =============================================================================
#  DormPay - the application as an image
# =============================================================================
#  One file, three targets:
#
#    runtime   PHP-FPM 8.4 + Laravel + the Composer dependencies + the compiled
#              Vue SPA. This is where "php artisan ..." runs, and what the
#              optional queue worker reuses.
#    web       nginx, serving public/ and handing every .php file to runtime.
#              docker compose runs the stack as these two containers.
#    render    both of them in a single container, for hosts that run one
#              container per service and hand it the port to listen on -
#              Render's web services, for instance. Last stage on purpose:
#              a plain "docker build ." builds the final stage.
#
#  On their own:
#
#    docker build --target runtime -t dormpay/app:local .
#    docker build --target web     -t dormpay/web:local .
#    docker build --target render  -t dormpay/render:local .
#
#  The build context is the repository root, so the paths below start with
#  backend/. See .dockerignore for what is deliberately left out.
#
#  Nothing here reads the environment at build time (no ARG/ENV is filled from
#  the outside), so no secret can end up baked into a layer even though
#  hosting platforms hand their environment variables to the build as well.
# =============================================================================


# -----------------------------------------------------------------------------
# 1. assets - Vite compiles the Vue 3 / Tailwind front end into public/build
# -----------------------------------------------------------------------------
FROM node:22-bookworm-slim AS assets

WORKDIR /app

# Manifests first (plus .npmrc, which configures the install), so this layer is
# cached until the dependencies actually change.
COPY backend/package.json backend/package-lock.json backend/.npmrc ./

RUN npm ci --no-audit --no-fund

# node_modules/, public/build/ and .env are kept out of the context by
# .dockerignore, so this copy cannot clobber what "npm ci" just installed.
COPY backend/ ./

RUN npm run build


# -----------------------------------------------------------------------------
# 2. runtime - php-fpm 8.4 with the application inside it
# -----------------------------------------------------------------------------
FROM php:8.4-fpm AS runtime

# The extensions the application and its packages need:
#
#   pdo_mysql   everything - the database
#   mbstring    Laravel itself, and the Khmer text all over the UI
#   bcmath      money
#   intl        dates and numbers, PhpSpreadsheet
#   gd          PhpSpreadsheet, image handling - and the WebP encoder every
#               uploaded photo is rewritten with (App\Services\WebpImage), so
#               libwebp-dev and --with-webp below are not optional extras
#   exif        a photo taken sideways on a phone sits upright: WebP has no
#               orientation tag for a viewer to honour, so it has to be applied
#               before encoding, and reading the tag is this extension's job
#   zip         PhpSpreadsheet, Composer packages
#   opcache     speed
#   pdo_sqlite  "php artisan test" runs against an in-memory database
#   curl        Google sign-in, Cloudinary, Bakong
#
# The -dev headers are installed here and kept on purpose: they are the same
# packages the runtime libraries (icu, libzip, libpng, ...) belong to, and
# pruning them afterwards is a classic way to end up with an image that breaks
# on its next start.
RUN set -eux; \
    apt-get update; \
    apt-get install -y --no-install-recommends \
        ca-certificates \
        libcurl4-openssl-dev \
        libfreetype6-dev \
        libicu-dev \
        libjpeg62-turbo-dev \
        libonig-dev \
        libpng-dev \
        libsqlite3-dev \
        libwebp-dev \
        libzip-dev \
        unzip; \
    docker-php-ext-configure gd --with-freetype --with-jpeg --with-webp; \
    docker-php-ext-install -j"$(nproc)" \
        bcmath \
        exif \
        gd \
        intl \
        mbstring \
        opcache \
        pdo_mysql \
        pdo_sqlite \
        zip; \
    if ! php -m | grep -qi '^curl$'; then docker-php-ext-install curl; fi; \
    rm -rf /var/lib/apt/lists/*; \
    php -m | sort

# Composer, straight from its own official image.
COPY --from=composer:2 /usr/bin/composer /usr/bin/composer

# PHP limits - uploads, errors to stderr, opcache. See the file for why.
COPY docker/php/php.ini /usr/local/etc/php/conf.d/99-dormpay.ini

# Sane defaults for a container: no interactive prompts, no "running as root"
# warning from Composer.
ENV COMPOSER_ALLOW_SUPERUSER=1 \
    COMPOSER_HOME=/composer \
    COMPOSER_NO_INTERACTION=1

WORKDIR /var/www/html

# ---- dependencies (cached until composer.json / composer.lock change) -------
# --no-scripts, because artisan does not exist yet at this point: the package
# discovery that post-autoload-dump would run happens further down.
COPY backend/composer.json backend/composer.lock ./

RUN composer install \
        --no-dev \
        --no-interaction \
        --no-scripts \
        --prefer-dist \
        --optimize-autoloader

# ---- the application --------------------------------------------------------
COPY backend/ ./

# ---- the compiled front end (stage 1) ---------------------------------------
COPY --from=assets /app/public/build ./public/build

# ---- last touches -----------------------------------------------------------
# public/storage -> storage/app/public. The link is *relative* so that the same
# path resolves inside the nginx container, which has its own copy of public/.
# Artisan's own storage:link needs a bootable app and would happily write an
# .env; the image deliberately has neither - settings arrive from the
# environment (see docker-compose.yml).
RUN rm -rf public/storage \
    && ln -s ../storage/app/public public/storage \
    && mkdir -p \
        storage/app/public \
        storage/app/private \
        storage/framework/cache/data \
        storage/framework/sessions \
        storage/framework/views \
        storage/logs \
        bootstrap/cache \
    && php artisan package:discover --ansi \
    && chown -R www-data:www-data storage bootstrap/cache

# What has to happen before php-fpm starts: .env/APP_KEY, the storage volume,
# waiting for MySQL, the migrations. See docker/php/entrypoint.sh.
COPY docker/php/entrypoint.sh /usr/local/bin/dormpay-entrypoint
RUN chmod +x /usr/local/bin/dormpay-entrypoint

EXPOSE 9000

# php-fpm has to answer before nginx is allowed to forward anything.
HEALTHCHECK --interval=10s --timeout=3s --start-period=40s --retries=12 \
    CMD php -r 'exit(@fsockopen("127.0.0.1", 9000) ? 0 : 1);'

# Root on purpose: the entrypoint has to create the storage volume and hand it
# to www-data. php-fpm drops every worker to www-data, exactly as upstream does.
ENTRYPOINT ["dormpay-entrypoint"]
CMD ["php-fpm"]


# -----------------------------------------------------------------------------
# 3. web - nginx: public/ only, .php forwarded to the runtime container
# -----------------------------------------------------------------------------
FROM nginx:1.27-alpine AS web

COPY docker/nginx/default.conf /etc/nginx/conf.d/default.conf

# The official image runs every executable file in /docker-entrypoint.d/ right
# before nginx starts - the perfect hook for the /storage symlink.
COPY docker/nginx/entrypoint.sh /docker-entrypoint.d/40-dormpay-storage-link.sh
RUN chmod +x /docker-entrypoint.d/40-dormpay-storage-link.sh

# public/ out of the runtime target: index.php, the compiled Vite assets and the
# storage link. Nothing else - no source, no vendor/, no .env.
COPY --from=runtime /var/www/html/public /var/www/html/public

EXPOSE 80

HEALTHCHECK --interval=10s --timeout=3s --start-period=10s --retries=6 \
    CMD wget -q -O /dev/null http://127.0.0.1/up || exit 1


# -----------------------------------------------------------------------------
# 4. render - both servers in one container
# -----------------------------------------------------------------------------
# A platform that runs one container per service cannot have nginx forward every
# .php file to a container called "app", so php-fpm moves in with it:
#
#    dormpay-entrypoint (inherited from runtime)
#        |-- the migrations, APP_KEY, storage/
#        '-- dormpay-render-start
#               |-- php-fpm -F &      (background, workers as www-data)
#               '-- nginx             (pid 1, listens on $PORT)
#
# nginx comes from Debian and binds the port it is handed at run time - Render's
# $PORT, 10000 by default - instead of the fixed 80 of the web target. Render
# builds the final stage of a Dockerfile, which is why this one is last: compose
# keeps asking for "runtime" and "web" by name and is unaffected.
#
#    docker build --target render -t dormpay/render:local .
#    docker run --rm -p 8090:10000 --env-file backend/.env dormpay/render:local
#    -> http://localhost:8090   (8090 outside, because 10000 is the inner port)
FROM runtime AS render

# nginx itself, without recommends and without the default site that would
# answer on port 80. The runtime stage's -dev packages are already in place.
RUN set -eux; \
    apt-get update; \
    apt-get install -y --no-install-recommends nginx; \
    rm -rf /var/lib/apt/lists/*; \
    rm -f /etc/nginx/sites-enabled/default; \
    nginx -v

# The server block, as a template: the port is only known at run time.
COPY docker/nginx/render.conf.template /etc/nginx/templates/dormpay.conf.template

# The php-fpm pool, sized for a small instance (see the file for the numbers).
# The zzz- prefix makes php-fpm read it last, after the image's own www.conf.
COPY docker/php/render-fpm.conf /usr/local/etc/php-fpm.d/zzz-dormpay-render.conf

# Renders the template for $PORT, starts php-fpm, then execs nginx.
COPY docker/php/render-start.sh /usr/local/bin/dormpay-render-start
RUN chmod +x /usr/local/bin/dormpay-render-start

# Render's default port, and what render-start.sh falls back to.
EXPOSE 10000

CMD ["dormpay-render-start"]
