# GSCDorm 🏠

Full-stack **student housing / dormitory management system** built with **Laravel 13 (PHP 8.4) + Vue 3 (Vite)** for Cambodia (support for both USD & KHR).

## ✨ Features

| Feature | Description |
|---|---|
| 👨‍🎓 **Students** | Student ID, full name, gender, university, faculty/major, year, study/work type, workplace, phone, email, emergency contact, photo |
| 🏠 **Dorm hierarchy** | Dorm → Building → Gender Floor → Room → Bed → Student (bed-level occupancy tracking) |
| 💰 **Billing** | Monthly rent, electricity, water, internet, cleaning, other charges, discounts, late fees, previous balance, amount paid, remaining balance, status automation (unpaid/partial/paid/overdue) |
| 💳 **Payments** | Total Due → Pay → Payment Confirmation → Receipt → Payment History. Supports **USD + KHR** with exchange rate conversion (ABA, Wing, Piay, cash, bank transfer, credit card) |
| 🔧 **Maintenance** | Students submit with photo & priority; Leader handles; Admin sees everything. Status: Submitted → In Progress → Fixed |
| 🔔 **Notifications** | Rent due, payment success, payment overdue, maintenance update, announcements, room change, general info |
| 📄 **Documents** | Dorm agreement, receipts, monthly statements, dorm rules, important docs (downloadable) |
| 👑 **Admin dashboard** | Four figures (students, occupancy, collected this month, still owed) and five charts (billed vs collected, beds, invoices, repairs, payment methods) over Dorm/Students/Leaders/Rooms/Billing/Payments/Maintenance/Announcements/Settings management |
| 👨‍💼 **Leader dashboard** | Scoped to their floors only: students, paid/unpaid, bills, rooms/beds, maintenance |
| 👨‍🎓 **Student dashboard** | Mobile-first: greeting, room info, current balance, Pay Now, payment history, maintenance, documents, notifications, profile |
| 👑 **Super admin console** | Every account and role, one-click **Save All Data** (a complete `.sql` copy of the database), cache clearing, feature kill-switches, audit trail and firewall |

## 🗄️ Tech stack

- **Backend:** Laravel 13, PHP 8.4, MySQL (`globaldormdb1`), Sanctum (token auth), Eloquent
- **Frontend:** Vue 3, Vue Router, Pinia, Axios, Vite, Tailwind CSS v4
- **Docker:** nginx + PHP-FPM 8.4 + MySQL 8.4, images built from `docker/Dockerfile` (see 🐳 Docker below)

## 🚀 Quick start

> **Prefer containers?** The whole stack - nginx, PHP-FPM and MySQL - comes up
> with `docker compose up -d --build` and nothing installed locally; see the
> 🐳 Docker section below.

### 1. Database
Make sure MySQL is running; the app uses database **`globaldormdb1`** (connection settings in `backend/.env`).

### 2. Install backend
```bash
cd backend
composer install
cp .env.example .env   # already configured for globaldormdb1
php artisan migrate:fresh --seed
php artisan storage:link
```

### 3. Install & build frontend
```bash
cd backend
npm install
npm run build          # production build → public/build
```

### 4. Run
```bash
cd backend
php artisan serve
```
Open **http://127.0.0.1:8000**

During development you can instead run `npm run dev` for hot-reload of the Vue app.

## 🐳 Docker

Everything in containers - **nginx + PHP-FPM 8.4 + MySQL 8.4** - so that a machine
only needs Docker Desktop: PHP, Composer, Node and MySQL do not have to be
installed at all.

```bash
# 1. the application's own settings (Google, Cloudinary, Bakong, APP_KEY)
cp backend/.env.example backend/.env

# 2. build the images and start the stack
docker compose up -d --build

# 3. the demo data: 1 dorm, 4 floors, 20 rooms, 40 beds, 14 students, ...
docker compose exec app php artisan migrate --seed
```

Open **http://localhost:8000** - the same address the local setup uses, so
`APP_URL`, the Google redirect URI and the payment links keep working unchanged.

### What runs

| Service | Built from | Port | What it is |
|---|---|---|---|
| `web` | `docker/Dockerfile` → `web` (nginx 1.27) | **8000** → 80 | serves `public/`, hands every `.php` to `app` |
| `app` | `docker/Dockerfile` → `runtime` (PHP 8.4-FPM) | – | Laravel, Composer, the compiled Vue SPA, `php artisan` |
| `db` | `mysql:8.4` | **3307** → 3306 | `globaldormdb1`, pinned to InnoDB like `config/database.php` |

Long-running work and the database UI are profiles, so a plain `docker compose up`
stays small:

| Service | Start it with | What it is |
|---|---|---|
| `queue` | `docker compose --profile worker up -d queue` | `php artisan queue:work` |
| `adminer` | `docker compose --profile tools up -d adminer` | database UI on **:8080** (server `db`, user `dormpay`) |

### Everyday commands

| | |
|---|---|
| start / rebuild | `docker compose up -d --build` |
| stop (data is kept) | `docker compose down` |
| stop **and delete** the data | `docker compose down -v` |
| what is running | `docker compose ps` |
| logs | `docker compose logs -f app` |
| a shell in the app | `docker compose exec app sh` |
| artisan | `docker compose exec app php artisan migrate:fresh --seed` |
| one seeder | `docker compose exec app php artisan db:seed --class=RoomResidentsSeeder` |
| tests | `docker compose exec app php artisan test` |
| MySQL client | `docker compose exec db mysql -u dormpay -pdormpay globaldormdb1` |

On Windows, [`scripts/docker.ps1`](scripts/docker.ps1) wraps all of it:

```powershell
powershell -ExecutionPolicy Bypass -File scripts/docker.ps1 up
powershell -ExecutionPolicy Bypass -File scripts/docker.ps1 artisan "migrate:fresh --seed"
powershell -ExecutionPolicy Bypass -File scripts/docker.ps1 logs app
powershell -ExecutionPolicy Bypass -File scripts/docker.ps1 down -Volumes
```

Anything handed to `artisan` / `composer` is quoted, because PowerShell would
otherwise read `--seed` as one of the script's own parameters.

### Settings

`backend/.env` is loaded into the containers as real environment variables - and
is **never** baked into an image - so the Google, Cloudinary and Bakong keys keep
working. The few values that have to differ inside Docker are set in
`docker-compose.yml` and win over the file:

| Variable | Docker value | Why |
|---|---|---|
| `DB_HOST` / `DB_PORT` | `db` / `3306` | the database is its own container, not `127.0.0.1` |
| `DB_DATABASE` / `DB_USERNAME` / `DB_PASSWORD` | `globaldormdb1` / `dormpay` / `dormpay` | created by the `db` container from these very values |
| `APP_URL` | `http://localhost:8000` | keep in step with the published port |

A `.env` file next to `docker-compose.yml` moves ports and mode without editing
anything:

```dotenv
APP_PORT=8080            # the web UI (default 8000)
DB_FORWARD_PORT=3308     # MySQL on the host (default 3307 - 3306 is taken)
APP_ENV=production       # + APP_DEBUG=false -> config/routes/views get cached
SEED_DEMO=true           # migrate:fresh --seed on the next start (WIPES data)
```

> Moving `APP_PORT` means `APP_URL`, `GOOGLE_REDIRECT_URI` and
> `GOOGLE_FRONTEND_URL` have to follow.

### What happens on start

`docker/php/entrypoint.sh` runs before php-fpm and nothing in it is destructive:

1. copies `.env.example` to `.env` if there is none, and generates an `APP_KEY`
   when the environment does not carry one;
2. creates `storage/...` and `bootstrap/cache`, hands both to `www-data`, and
   links `public/storage`;
3. waits for MySQL when `DB_CONNECTION=mysql` - it is a separate container and
   needs a few seconds - or, when `DB_CONNECTION=sqlite`, creates
   `database/database.sqlite` and hands the file *and* its directory to
   `www-data` (SQLite writes a journal beside the database, so both have to be
   writable; step 6 repeats it after the `php artisan` commands, which run as
   root, and logs whether it worked);
4. runs `php artisan migrate --force` (switch it off with `RUN_MIGRATIONS=false`),
   and on SQLite loads the demo data when that file turned out to be empty;
5. caches config/routes/views when `APP_ENV` is not `local`
   (`RUN_OPTIMIZE=false` to keep it off; a cached config left over from your own
   machine is cleared automatically).

`SEED_DEMO=true` turns step 4 into `migrate:fresh --seed`.

### Where the data lives

| Volume | Holds |
|---|---|
| `dormpay_db-data` | MySQL's data directory |
| `dormpay_storage` | `storage/`: uploads (when Cloudinary is off), logs, sessions, compiled Blade views |

`docker compose down` keeps both, `docker compose down -v` deletes them.

### Development with hot reload

```bash
docker compose -f docker-compose.yml -f docker-compose.dev.yml up -d
```

| | |
|---|---|
| the checkout is mounted over the code | `./backend` → `/var/www/html`, so a PHP edit is live immediately |
| a `vite` container runs the Vue dev server | **http://localhost:5173**, with hot module replacement |
| one-time requirement | `cd backend; composer install` - the container uses that `vendor/` |
| `npm install` on the host | not needed: the container keeps its own `node_modules` in a volume, so the Windows binaries are never overwritten |

`vite.config.js` reads two variables that only the Docker setup sets
(`VITE_HMR_HOST`, `VITE_USE_POLLING`), so a plain `npm run dev` behaves exactly as
before. Back to the built image afterwards:

```bash
docker compose up -d --build
```

### Working on the images

```bash
docker compose build                                    # both images
docker build --target runtime -t dormpay/app:local .    # just one of them
docker compose up -d                                    # use the new images
```

`docker/Dockerfile` holds all three targets/`stages` (Vite assets, `runtime`,
`web`); `docker/php/` has the PHP limits and the entrypoint, `docker/nginx/` the
server config. `scripts/docker.ps1` is the Windows shortcut for the day-to-day
commands, and the manual setup in 🚀 Quick start still works exactly as before.

## ☁️ Deploying to Render

[Render](https://render.com) runs **one container per web service**, so the
two-container Compose arrangement does not fit as it is. `docker/Dockerfile` has
a third target for exactly that case, and it is the one Render builds:

```bash
docker build -f docker/Dockerfile --target render -t dormpay/render:local .
docker run --rm -p 8090:10000 --env-file backend/.env dormpay/render:local
```

Inside `render` there is no "app" container to hand the `.php` files to, so
**nginx and PHP-FPM share the image**: `dormpay-entrypoint` still does APP_KEY,
`storage/`, the wait for MySQL and the migrations, then
`docker/php/render-start.sh` starts php-fpm in the background and `exec`s nginx
as PID 1 - on the port Render passes in `$PORT` (10000), not the fixed 80.
`docker/php/render-fpm.conf` sizes the pool for a small instance, and
`bootstrap/app.php` now trusts the proxy headers Render adds, so the app builds
`https://` URLs instead of `http://` ones behind the load balancer.

Compose keeps asking for `runtime` and `web` by name, so the local stack is
unaffected.

### 1. The service

**New + → Web Service**, pick the repository, then:

| Field | Value |
|---|---|
| Language | **Docker** |
| Branch | `main` |
| Region | **Singapore** (closest to Cambodia) |
| Root Directory | *(leave empty)* |
| Dockerfile Path | `docker/Dockerfile` |
| Build Context Dir *(Advanced)* | `.` |
| Health Check Path *(Advanced)* | `/up` |
| Docker Command *(a.k.a. Start Command)* | *(leave empty)* |
| Instance Type | **Free** |

The three easy-to-miss ones:

- **Language must be Docker.** Left to itself, Render finds
  `backend/package.json` and sets the service up as a *Node* app: the form then
  shows a **required** Build Command and Start Command (prefilled with
  `yarn start`, a script `backend/package.json` does not have), and the deploy
  fails before the Dockerfile is ever read. Choosing **Docker** replaces those
  two fields with **Dockerfile Path** and an optional **Docker Command** - both
  of which the table above already covers. If the service was created as Node,
  delete it and create it again: the language is a creation-time choice.
- **Root Directory must stay empty.** Putting `backend` there moves every path
  *and* stops Render from redeploying when anything outside that directory
  changes. The Dockerfile needs `backend/` and `docker/` next to each other, so
  the build context is the repository root.
- **Build Context Dir must be `.`.** Otherwise Render uses the Dockerfile's own
  directory (`docker/`) as the context and every `COPY backend/...` fails with
  "not found". That is the same trap as forgetting the trailing `.` in
  `docker build -f docker/Dockerfile .`. It is **not** the **Build Command**
  box either: Docker mode has no such field, and a `.` typed there is executed
  as a shell command, which fails with
  `bash: line 1: .: filename argument required`.

If a deploy already failed, the log names which of the three went wrong:

```text
==> Using Node.js version 24.21.0 (default)     <- Language is Node, not Docker
==> Running build command '.'...                <- a '.' typed into Build Command
bash: line 1: .: filename argument required
==> Build failed
```

`Using Node.js version ...` means Render never opened `docker/Dockerfile`: the
service is a *Node* one, and `backend/package.json` is what it found instead. An
existing service has no Language field under **Settings**, so there is nothing to
switch - **delete it** (Settings → Delete Web Service) and create it again with
Language **Docker**. Deleting also hands back the `<name>.onrender.com` subdomain,
which matters if the name was chosen because it was free.

`Running build command '.'` is the second trap, readable on its own: a `.` in
**Build Command** is executed as a shell script, and sourcing a directory fails
with exit code 2. The `.` belongs in **Build Context Dir**, under Advanced -
Docker mode has no Build Command box at all.

Once the language is right, the next failure is the path. With **Dockerfile Path**
left at its default, Docker looks for `Dockerfile` at the top of the build
context, and this repository has never had one there:

```text
==> Checking out commit e3afbde8 in branch main
#1 [internal] load build definition from Dockerfile
error: failed to solve: failed to read dockerfile: open Dockerfile: no such file or directory
```

Unlike the language, this one is editable - no need to recreate anything:
**Settings → Dockerfile Path** = `docker/Dockerfile`, **Docker Build Context
Directory** *(Advanced)* = `.`, then **Save changes**. The path is relative to the
context, so it resolves to `docker/Dockerfile` while the context stays the
repository root. A leading `./` is accepted either way.

A third attempt at the same field goes wrong differently: `docker` is the *folder*
the Dockerfile lives in, which is the natural thing to type where a file is
wanted.

```text
#1 [internal] load build definition from docker
error: failed to solve: failed to read dockerfile: open docker: no such file or directory
```

The first line is the one to read, but it is shorter than it looks: BuildKit prints
the **file name** - the last segment of the path - whether or not it finds the
file. Everything before the final `/` is dropped, so the folder can never be
confirmed from the message, and `docker/php/Dockerfile` is reported as plain
`open Dockerfile: no such file or directory`, exactly like an empty field. The
table below therefore shows the name that reaches the log, not the value typed:

| Dockerfile Path | What the log says |
|---|---|
| *(empty, so `Dockerfile`)* | `open Dockerfile: no such file or directory` |
| `docker` (or `docker/`) | `open docker: no such file or directory` |
| `docker/php/Dockerfile` | `open Dockerfile: no such file or directory` - as if empty |
| `.DockerFile` | `open .DockerFile: no such file or directory` |
| `docker/DockerFile` | `open DockerFile: no such file or directory` |
| `docker/Dockerfile` | `transferring dockerfile: 9.80kB done` |

A folder can also come back as `docker is not a regular file`, depending on the
BuildKit version; both wordings mean the field holds a directory.

The path is read literally and **case-sensitively**, because Render's builder is
Linux: `DockerFile` and `.DockerFile` are different names from `Dockerfile`, and
the difference shows up in the log rather than in the field - a wrong case is
never corrected for you, only reported back. Windows treats those spellings as the
same file, which is why a wrong-case path can build on your machine and still die
on Render. Nothing here is dot-prefixed either, so the only place a leading `.`
belongs is the `./` of `./docker/Dockerfile`.

That last line of the table is the only one worth trusting, and it is worth
reading twice. `load build definition from Dockerfile` is *not* a success signal:
it is printed for the empty field and for `docker/php/Dockerfile` too, because the
name is all BuildKit ever shows. The number on the next line is what separates
them - 9.8 kB for the real file, against the 2 B stub that precedes every failure.

Use forward slashes. `docker\Dockerfile` is a relative path to a Windows shell,
but to the Linux builder Render runs it is a filename with a backslash inside,
which no repository contains.

### 2. Environment variables

Render reads the image's environment at run time, so the variables below are all
it takes - the image itself is built without any of them. The ones marked
**secret** carry a real credential, which is why no `.env` is committed.

| Key | Value | Notes |
|---|---|---|
| `APP_NAME` | `GSCDorm` | |
| `APP_ENV` | `production` | **not** `local` - `local` turns on debug output and skips caching |
| `APP_DEBUG` | `false` | |
| `APP_KEY` | *secret* | the same key as `backend/.env`; changing it logs everyone out |
| `APP_URL` | `https://gscdorm.com` | what the app builds URLs with; the onrender subdomain keeps working |
| `LOG_CHANNEL` | `stderr` | see "Free plan" below - a log *file* in the container is invisible on Render |
| `LOG_LEVEL` | `debug` | lower it to `warning` once things settle |
| `DB_CONNECTION` | `sqlite` | the default: a file inside the container, see below |
| `DB_DATABASE` | `/var/www/html/database/database.sqlite` | with MySQL instead, this is the database *name* and `DB_HOST` / `DB_PORT` / `DB_USERNAME` / `DB_PASSWORD` come back as secrets |
| `SEED_DEMO` | `false` | `true` runs `migrate:fresh --seed` on every boot - **it wipes the database first** |
| `MYSQL_ATTR_SSL_CA` | `/etc/ssl/certs/ca-certificates.crt` | MySQL only, and only for a provider that insists on TLS with its own CA (Aiven, for instance) |
| `SESSION_DRIVER` | `database` | |
| `CACHE_STORE` | `database` | |
| `QUEUE_CONNECTION` | `database` | |
| `FILESYSTEM_DISK` | `local` | uploads go to Cloudinary anyway; this is only the fallback |
| `CLOUDINARY_CLOUD_NAME` / `CLOUDINARY_API_KEY` / `CLOUDINARY_API_SECRET` | *secret* | without these, photos die with the next deploy |
| `CLOUDINARY_FOLDER` | `dormpay` | |
| `GOOGLE_CLIENT_ID` / `GOOGLE_CLIENT_SECRET` | *secret* | |
| `GOOGLE_REDIRECT_URI` | `https://gscdorm.com/api/auth/google/callback` | must be added to the OAuth client in the Google console as well |
| `GOOGLE_FRONTEND_URL` | `https://gscdorm.com` | |
| `BAKONG_API_URL` | `https://api-bakong.nbc.gov.kh` | |
| `BAKONG_TOKEN` | *secret* | expires; renew with `php artisan bakong:renew-token` |
| `BAKONG_ACCOUNT_ID` / `BAKONG_ACCOUNT_NAME` | *secret* | |
| `BAKONG_MERCHANT_CITY` | `Phnom Penh` | |
| `BAKONG_QR_EXPIRE_MINUTES` | `15` | |
| `MAIL_MAILER` | `log` | plus `MAIL_FROM_ADDRESS` / `MAIL_FROM_NAME` if wanted |

Worth knowing when copying a `.env` across:

- `VITE_APP_NAME=${APP_NAME}` does **not** interpolate in a hosting dashboard -
  `${APP_NAME}` is a Compose/.env feature. Nothing breaks (`APP_NAME` is what the
  UI shows), and the frontend bundle is compiled at build time anyway, when those
  variables are not there yet.
- `AWS_*` is unused by this project (Cloudinary does the file storage) - delete
  it rather than pasting placeholder values.
- `APP_LOCALE`, `BCRYPT_ROUNDS`, `SESSION_LIFETIME` and friends have sane
  defaults in `backend/config/`; only set them to deviate.

### 3. The database

The image already carries `pdo_sqlite`, and the default is **SQLite**: the
database is a file at `database/database.sqlite`, created on the first boot and
written to by the container that serves the site. Nothing to sign up for - which
is the point, because **Render has no managed MySQL** (its managed database is
PostgreSQL) and a Free service is a single container, with no second one to put a
database in.

The trade-off is the disk: Render throws the container's disk away on every
deploy, so each deploy begins with an empty database. The entrypoint notices (no
rows in `users`), loads the demo data once, and the site is usable straight after
the deploy. Rows written during a session survive the idle spin-down, because
that only stops the container. `SEED_DEMO=true` replaces that with
`migrate:fresh --seed` on **every** boot, which **wipes the database first**.

Two details make or break that file, and both are about **who may write it**: the
requests are answered by `www-data`, while the entrypoint - including
`php artisan migrate` - runs as root, so a database file root creates is root's,
`0644`, and writable by nobody else. The directory is root's too, and SQLite
writes a rollback journal *beside* the database rather than only into it: without
a writable `database/`, that journal cannot be created either. That is the whole
failure - the first request that saves anything (the session behind the login page
itself, an upload, a form) answers 500 with *attempt to write a readonly
database*, while the reads before it succeeded.

The entrypoint therefore `chown`s *and* `chmod`s the file, its directory and any
`-journal` / `-wal` / `-shm` beside it - once before the migrations and once after
every `php artisan` step - and then says which way it went:

```text
[dormpay] the SQLite database and its directory are writable by www-data
```

A `WARNING` line in its place is when to go and look at `database/`.

A shipped copy of the database is the same trap from the other side.
`backend/database/.gitignore` already keeps `*.sqlite*` out of git, and
`.dockerignore` keeps it out of the build context too, so an image built on your
own machine cannot bake in a root-owned file full of your own rows either: a
deploy always starts from the empty file the entrypoint creates, which is what the
demo-data rule above expects.

**MySQL is still the other option**, unchanged: point `DB_CONNECTION` at `mysql`
and fill in `DB_HOST`, `DB_PORT`, `DB_DATABASE`, `DB_USERNAME` and `DB_PASSWORD`
for a server outside Render - Aiven for MySQL (free tier), TiDB Cloud
Serverless, a company server, or your own machine while testing. The four
credentials belong in the dashboard (`sync: false` in `render.yaml`). The
entrypoint waits for that server and then runs `php artisan migrate --force` on
every start, so the schema creates itself on the first boot; with MySQL the demo
data comes from `SEED_DEMO=true`, as described above.

### 4. What the Free plan means in practice

| | |
|---|---|
| **Spins down after ~15 min idle** | the first request then waits ~50 s for the boot (nginx check, php-fpm, the migration check); Render's health check covers it, so the instance is up before traffic arrives |
| **No shell, no one-off jobs** | `php artisan ...` cannot be typed into a dashboard: the entrypoint runs it (`RUN_MIGRATIONS`, `SEED_DEMO`), and a paid instance or a local run against the same database covers the rest |
| **Ephemeral disk** | everything outside the image - `storage/logs`, `storage/app` - is gone after a deploy. Cloudinary is what makes uploads survive, which is why the `CLOUDINARY_*` values matter |
| **Caching is pinned on** | `production` means the entrypoint runs `optimize`/`config:cache`; a changed variable therefore needs a redeploy (or `CACHE_STORE` pointed elsewhere), not just a restart |
| **No queue worker** | background workers are a separate paid service type, so queued jobs wait in the `jobs` table until one exists |

Logs: with `LOG_CHANNEL=stderr`, `storage/logs/laravel.log` is not where to look -
Laravel writes into the container output, which is the **Logs** tab. The same
goes for nginx (`access_log /dev/stdout`, `error_log /dev/stderr` and the
`[dormpay]` lines `render-start.sh` prints).

### 5. The same thing as a file (optional)

[`render.yaml`](render.yaml) is that form written down: **New + → Blueprint**
instead of a web service, and Render reads it from the repository root. Every
secret is declared `sync: false`, so Render asks for it in the dashboard and
nothing sensitive is committed. Do one or the other - a Blueprint creates a
service of its own, so both at once would give two instances (and on a free
account, two cold starts).

If the Blueprint editor complains about `dockerContext`, set **Build Context** to
`.` by hand instead; the field has been called both things.

A second `services:` key is not a way to add a service. YAML forbids duplicate
keys, so a block appended under a fresh `services:` at the end of the file is
either rejected outright or read as the whole list - which silently drops the
service above it. Add the service inside the existing list, and give it the same
`dockerfilePath` unless it really does use another Dockerfile.

### 6. After the first deploy

- `https://<name>.onrender.com/up` answers 200 with Laravel's "Application up"
  page - the health check.
- The sign-in page loads and a login works (seeded accounts are in
  "Demo accounts" below).
- A photo upload ends up on Cloudinary rather than in the container, and its
  address ends in `.webp`: every photo is re-encoded on the way in, whichever
  page it came from (`App\Services\WebpImage`) — the longest side capped at
  1600 px, so a 10 MB phone photo lands as a few hundred kilobytes. An
  iPhone's `.heic` becomes a WebP in the browser first
  (`resources/js/utils/heic.js`: about 3 MB of libheif, fetched only once
  somebody actually picks one) — nothing on Windows or Android can draw a
  HEIC in an `<img>`, so without that step the preview is a broken picture
  even though the upload works. A HEIC that reaches the API anyway (an old
  browser, a failed download) is still accepted, stored as it arrived, and its
  URL carries Cloudinary's `f_webp,q_auto` transcode as the safety net. If a
  JPEG is still a `.jpg`, the PHP image is missing `libwebp` - see the `gd`
  block in `docker/Dockerfile`.
- Google sign-in: add the Render callback URI to the OAuth client, otherwise
  Google answers `redirect_uri_mismatch`.
- Bakong: the QR is generated against `BAKONG_TOKEN`; an expired one shows up as
  a payment error, not as a broken page.
- One cold request after the instance has been idle for 15 minutes - the ~50 s
  boot is normal, not a crash.
- To answer on a domain of its own instead of the onrender subdomain, continue
  with "A domain of your own" below.

### 7. A domain of your own (`gscdorm.com`)

`https://<name>.onrender.com` is the address to test with from the first deploy;
the address to hand out is the one bought at Namecheap. Nothing in the image is
built around a hostname - nginx answers `server_name _`, the SPA calls `/api`
on whatever host served it (`backend/resources/js/services/api.js`), and only
Google has to be told the address - so putting the domain in front of the
service is DNS plus three variables, not another build. Render's Hobby plan
includes **two** custom domains, which is exactly what `gscdorm.com` and
`www.gscdorm.com` take, and Render issues and renews the TLS certificate
itself: there is no certbot step here.

**1. Add the hostnames to the service.** Render Dashboard, the service,
**Settings → Custom Domains → + Add Custom Domain** - once for `gscdorm.com`
and once for `www.gscdorm.com`. Each entry then lists the DNS records it wants,
and that panel is the authority if the values below ever change:

| Type | Name (Namecheap) | Value |
|---|---|---|
| `A` | `@` | `216.24.57.1` |
| `CNAME` | `www` | `<name>.onrender.com` |

`216.24.57.1` is Render's load balancer, and the CNAME is the service's own
onrender subdomain - the same one `APP_URL` used to hold.

**2. Replace the parking records at Namecheap.**
*Domain List → Manage → Advanced DNS*:

- delete the two defaults that hold the domain for Namecheap: the
  `CNAME www → parkingpage.namecheap.com` and the
  `URL Redirect @ → http://www.gscdorm.com/` record. A redirect left in place
  is what makes Render report extra values in the DNS answer and never verify;
- add the `A` and `CNAME` rows above, TTL **Automatic**;
- delete any `AAAA` record for `@`: it maps to IPv6, Render answers on IPv4, and
  that mismatch shows up as a verification that quietly never turns green.

The apex has to be a real `A` record rather than a Namecheap *URL Redirect*,
because the certificate is issued against whatever the name resolves to. If the
domain's Name Servers point at a Namecheap *hosting* package rather than
**Namecheap BasicDNS**, the editor is cPanel's **Zone Editor** instead of
Advanced DNS - same record types, same values.

**3. Point the app at the new address.** Three variables name the domain, and
all three want the URL the *browser* sees:

| Key | Value |
|---|---|
| `APP_URL` | `https://gscdorm.com` |
| `GOOGLE_REDIRECT_URI` | `https://gscdorm.com/api/auth/google/callback` |
| `GOOGLE_FRONTEND_URL` | `https://gscdorm.com` |

Set them on the service's **Environment** page: that is what a running service
reads, while `render.yaml` carries them only for a service created from the
Blueprint (keep the two in step, or the file becomes a lie at its next apply).
Saving a variable restarts the service, which is what makes the new `APP_URL`
take effect - `production` caches the configuration, so without the restart the
app keeps building `http://` links and `/storage` image URLs on the old host. In
the Google console, add the new callback to the OAuth client
(**Authorized redirect URIs**) and leave the onrender one there until the domain
verifies; that list is where `redirect_uri_mismatch` comes from.

**4. Verify.** The Custom Domains entry has a **Verify** button and turns into a
green check once the records are live - minutes for the propagation, up to an
hour if the TTL is slow. `http://www.gscdorm.com/` then answers with the app, and
Render redirects plain HTTP to HTTPS on its own. Verification that keeps failing
is almost always a record that is still there: `nslookup gscdorm.com` and
compare the answer with the panel.

The onrender subdomain keeps answering afterwards. **Settings → Render
Subdomain → Disabled** (or `renderSubdomainPolicy: disabled` in a Blueprint)
turns it into a 404, which is worth doing once the real domain works.

**Neither hostname redirects to the other.** `gscdorm.com` and
`www.gscdorm.com` are both in the certificate and both serve the app; a 301
between them would be a Cloudflare rule or a few lines in the app, not a switch
here. Both work, so there is nothing to fix - `APP_URL` is simply the address
the app builds its own links with.

**A free instance is still a free instance.** The domain does not shorten the
~50 s boot after 15 idle minutes, and it does not stop the SQLite file from
being rebuilt by the next deploy - see "What the Free plan means in practice".

## ⚡ Deploying to Laravel Cloud

[Laravel Cloud](https://cloud.laravel.com) runs the same application on a managed
runtime: no Dockerfile, no nginx, no SQLite file. Cloud builds `backend/` with
PHP 8.4, provisions a MySQL database beside it, and runs the migrations itself on
every deploy. The Render section above still describes the Docker path and keeps
working - this is the other way to put GSCDorm online, not a replacement for it.

Nothing in the code changes; what moves is who does the work:

| | Render (this repo's image) | Laravel Cloud |
|---|---|---|
| Web server | nginx + php-fpm from `docker/php/Dockerfile` | managed, no Dockerfile |
| Build | `composer install` + `vite build` inside the image | **build commands** in the dashboard |
| Database | SQLite in the container, or an outside MySQL | **Laravel MySQL**, attached and injected |
| Migrations | `docker/php/entrypoint.sh`, on every boot | the environment's **deploy command** |
| Demo data | `SEED_DEMO=true` on the entrypoint | a seeder run once from the **Commands** tab |
| Disk | ephemeral container disk | ephemeral too - Cloudinary still owns uploads |

### 1. The application: root directory `backend`

Create the application from the GitHub repository, branch `main`. Cloud reads the
tree, sees more than one candidate folder (`backend`, `docker`, `scripts`) and asks
which one is the application: **`backend`**. Every build step, command and process
then runs from inside it, which is what this layout needs:

- `composer install` finds `backend/composer.json` - PHP `^8.3`, Laravel 13;
- `npm run build` finds `backend/package.json`, and Vite writes
  `backend/public/build`; the SPA lives in `backend/resources/js`, so there is no
  second application to deploy;
- `php artisan` finds `backend/artisan`.

`docker/` and `render.yaml` are never read - they describe the Render deployment.
Pick PHP 8.4, the version this repo is developed and tested on, and the region
nearest the users: **the database has to be created in that same region**, so the
two choices are made together.

### 2. Build and deploy commands

**Settings → Deployments**, build commands:

```sh
composer install --no-dev --no-interaction --prefer-dist --optimize-autoloader
npm ci --audit false
npm run build
```

The npm lines are not decoration: `public/build` is gitignored, so a build without
`vite build` serves the API and an HTML page whose JavaScript 404s - the login form
looks broken long before the build does.

`php artisan optimize` is **not** on that list, and the SPA is the reason: the last
route in `routes/web.php` is a closure, `Route::get('/{any}', ...)`, and Laravel
cannot serialize a closure - `route:cache` stops with *Unable to prepare route
[/{any}] for serialization. Uses Closure.*, and the build fails with it. Config and
view caching on their own would be safe (the app reads its environment through
`config/`, never `env()`), so the caching worth having is a command typed into the
**Commands** tab, not a build step.

Deploy command, run just before the new deployment takes over:

```sh
php artisan migrate --force
```

That command is the whole of `docker/php/entrypoint.sh` as far as Cloud is
concerned. The entrypoint also waits for MySQL, chowns a SQLite file, seeds an
empty database and caches config - none of which applies here: there is no SQLite,
no shared disk, and the cache was built a minute earlier. `php artisan storage:link`
stays out of it as well: uploads go to Cloudinary, and Cloud's own docs advise
against `storage:link` in a deploy command.

### 3. The database

On the environment canvas, **Add database → Laravel MySQL**: cluster name,
instance size, storage (5 GB is the floor) and the region from §1, then the
database *inside* that cluster - `production` here. An environment attaches to a
database, not to a cluster, and the one attached becomes `DB_DATABASE`.

Attaching injects the connection details - `DB_HOST`, `DB_PORT`, `DB_DATABASE`,
`DB_USERNAME`, `DB_PASSWORD` and the rest - into the environment, and the
deployment has to be redeployed before it reads them. **Leave them out of the
variables typed by hand.** If they are set there anyway, keep `DB_URL` empty:
`config/database.php` passes `env('DB_URL')` as `'url'` on every connection, and a
URL *replaces* host, port, database, user and password in one go - so a stale
`DB_URL` beside fresh `DB_*` values connects to yesterday's database without
complaining.

SQLite is not an option on Cloud: the filesystem is reset on every deploy, and the
file - schema and all - goes with it.

### 4. Environment variables

The values are the ones in the Render table above, minus what the platform
supplies:

| Key | Value | Notes |
|---|---|---|
| `APP_NAME` | `GSCDorm` | |
| `APP_ENV` | `production` | **not** `local` |
| `APP_DEBUG` | `false` | |
| `APP_KEY` | *secret* | `php artisan key:generate --show` prints one; the local key works too |
| `APP_URL` | `https://<cloud-domain>` | what the app builds links and image URLs with |
| `LOG_CHANNEL` | `stderr` | optional: Cloud already points this at its own `laravel-cloud-socket` channel, which the **Logs** tab reads; `stderr` is for raw stdout. A file in the container is invisible either way |
| `LOG_LEVEL` | `warning` | `debug` while something is being diagnosed |
| `ADMIN_PATH` | `x7k2mq9` | the app's only address - see "No page lives where its name says" below. Leaving it out is not a broken link (`config/app.php` falls back to the same segment), but then moving the app means editing that file and rebuilding; a value set here needs a redeploy, like every other variable - and it moves every QR code with it |
| `SESSION_DRIVER` | `database` | not `file`: the disk is per-replica and reset on deploy |
| `CACHE_STORE` | `database` | same reason |
| `QUEUE_CONNECTION` | `database` | jobs wait in the table until a worker exists |
| `BROADCAST_CONNECTION` | `log` | |
| `FILESYSTEM_DISK` | `local` | uploads still leave for Cloudinary |
| `CLOUDINARY_CLOUD_NAME` | *secret* | photos, documents, voice notes |
| `CLOUDINARY_API_KEY` | *secret* | |
| `CLOUDINARY_API_SECRET` | *secret* | |
| `CLOUDINARY_FOLDER` | `dormpay` | |
| `GOOGLE_CLIENT_ID` | *secret* | |
| `GOOGLE_CLIENT_SECRET` | *secret* | |
| `GOOGLE_REDIRECT_URI` | `https://<cloud-domain>/api/auth/google/callback` | must also be listed in the OAuth client |
| `GOOGLE_FRONTEND_URL` | `https://<cloud-domain>` | |
| `BAKONG_API_URL` | `https://api-bakong.nbc.gov.kh` | |
| `BAKONG_TOKEN` | *secret* | lasts 90 days; `php artisan bakong:renew-token` |
| `BAKONG_ACCOUNT_ID` | *secret* | |
| `BAKONG_ACCOUNT_NAME` | the account holder | |
| `BAKONG_MERCHANT_CITY` | `Phnom Penh` | |

Two rows from the Render table are deliberately absent. `SEED_DEMO` and
`RUN_MIGRATIONS` are read by `docker/php/entrypoint.sh`, which Cloud never runs, so
setting them here changes nothing - the demo-data question is answered by the
seeder in §5 instead. The `DB_*` values are absent for the reason in §3.

The secrets belong in organization **Secrets**, linked into the environment rather
than typed into it: stored once, rotated once, and shared with staging or a
preview without copying the value around. A changed variable also needs a
**redeploy**: the value is injected into the deployment, and a restart keeps the one
the instance booted with.

### 5. The first deploy, and the only account

The first deployment builds and then migrates: a schema with no rows in it, which
is a sign-in page nobody can get past. The account is therefore created once, from
the **Commands** tab:

```sh
php artisan db:seed --class='Database\Seeders\SuperAdminOnlySeeder' --force
```

```text
One super admin account is in place, no other data.
Super admin login: superadmin@dormpay.com / password
```

Or, if the database should be emptied first - the same command the local reset
uses, and the reason it exists:

```sh
php artisan dormpay:reset-data --force --super-admin-only
```

Both leave `settings` (the billing defaults a dorm without settings cannot price a
room with) and one `super_admin`. Neither leaves an office admin, a dorm or a
student. **Bare `php artisan db:seed` is the other seeder**: `DatabaseSeeder`, the
demo - 1 dorm, 20 rooms, 40 beds, 14 students, ~84 bills - and
`migrate:fresh --seed` drops the tables first, on a database that outlives the
deployment. Without `--super-admin-only`, `dormpay:reset-data` keeps the
`super_admin` **and** `admin` accounts instead, the 2-account reset described in
the command's own help.

Then, in the same tab:

```sh
php artisan migrate:status
php artisan db:show
```

and from the browser, the three things a deploy can still get wrong:

- `https://<cloud-domain>/up` answers 200 with Laravel's "Application up" page -
  the route `bootstrap/app.php` registers as `health: '/up'`;
- the sign-in page renders and `superadmin@dormpay.com` / `password` signs in -
  change that password before the address is handed to anybody;
- a photo upload lands on Cloudinary, not on the disk the next deploy will reset -
  and it lands as a `.webp`. If the address still ends in `.jpg`, that host's PHP
  has no WebP encoder and `App\Services\WebpImage` kept the original; run
  `npm run check:webp` (in `backend/`) to see the same answer before deploying.

### 6. Preview environments

**Settings → Preview environments → New automation** builds a throwaway
environment per pull request, on its own `*.laravel.cloud` domain, which Cloud
posts as a comment on the pull request and destroys when it is merged or closed.
The Starter plan includes one automation, so the first one is the only one.

Two of its settings decide whether a preview can damage production data:

**Variables are not inherited.** Each automation carries its own complete set,
prefilled with a freshly generated `APP_KEY`; production's values - the Cloudinary
keys, the Bakong token, the Google client, the MySQL password - do not reach it.
That is deliberate. The catch is that a preview without `CLOUDINARY_*` keeps its
uploads on the ephemeral disk, and one without the Google pair answers
`redirect_uri_mismatch`: link the secrets it genuinely needs into the automation,
and give it its own URL in `GOOGLE_REDIRECT_URI`.

**Replication decides what it is attached to.** The automation's **Replication**
settings offer a new, isolated database - the default, and it scales to zero, so a
preview nobody opens costs nothing - or the existing one. Sharing production's
database hands the preview's own deploy command (`php artisan migrate --force`)
the production schema, and the **Commands** tab the production rows: a preview of a
reset would empty the real dorm. The object storage and cache defaults are safe to
leave alone. **Password protection** (Growth and up) puts HTTP basic auth in front
of every preview, which the links in the pull request deserve.

### 7. Connecting from your own machine

The app does not need this - it reaches MySQL over the private network - but a
local `php artisan migrate` or a database client does. Each database has two
addresses:

| | |
|---|---|
| private | whatever Cloud injects as `DB_HOST` - Laravel Cloud only |
| public | `db-<id>.<region>.public.db.laravel.cloud:3306` - reachable from a laptop |

The public one answers only while public access is on, and only for the addresses
in its allowlist. Both live on the database's own page, which is the authority if
these notes drift. `backend/.env` then holds:

```ini
DB_CONNECTION=mysql
DB_HOST=db-<id>.<region>.public.db.laravel.cloud
DB_PORT=3306
DB_DATABASE=production
DB_USERNAME=...
DB_PASSWORD=...
DB_URL=
```

`DB_URL=` is the line that saves an afternoon (see §3), and the file is
gitignored - `backend/.env.backup` keeps the previous local block beside it. With
those credentials in place:

```powershell
cd backend
php artisan config:clear
php artisan migrate --force
php artisan dormpay:reset-data --force --super-admin-only
```

None of that is required to get the app running, and it is worth saying plainly:
the same commands sit in the environment's **Commands** tab, where the connection
is private and no allowlist applies. This section is for the work that is easier
from a laptop - a migration checked twice, a client open beside the code - not for
the deploy itself.

**The same commands from a terminal.** `laravel/cloud-cli` reaches the environment
without the public address at all: `cloud auth` links the account once, then
`cloud command:run <environment> --cmd='php artisan migrate:status'` is the
**Commands** tab from a shell, and `cloud deploy` starts a deployment without a
push. Commands run inside Cloud's network, so the allowlist and the IPv6 roundabout
below never apply. On Windows the phar under `vendor/laravel/cloud-cli/builds/cloud`
needed two things arranged once: it refuses to start on PHP 8.4.0 (the build asks
for 8.4.1), and the PHP install ships no CA bundle, so `curl.cainfo` has to be
pointed at one - a two-line wrapper,
`php -d curl.cainfo=... -d openssl.cafile=... builds/cloud %*`, covers both.

**`[1045] Access denied` from here is the allowlist, not the password.** The
message names the address the server actually saw -
`'vf3lqlkjfqalwo0b'@'2406:da18:d24:8900:...'` - and that is the egress address of
the network the laptop sits behind, not the laptop itself. It is IPv6, and a
connection that leaves over IPv6 is invisible to an IPv4-only allowlist. Worse, it
moves: the next attempt says `...:8901:...`, the one after it `...:8902:...`, so a
single entry is stale by the time it is saved and the same login succeeds and fails
without anything changing. An entry has to cover the range - `2406:da18:d24::/48`
for the examples above - or public access has to stay open for the session. Cloud's
ProxySQL answers before MySQL does, so this `1045` appears for a wrong password
*and* for an unlisted address: if the password came from the dashboard and the
error stays, it is the list.

TLS is not the problem either. Unlike Aiven, Laravel Cloud's endpoint needs no
`MYSQL_ATTR_SSL_CA`; a CA bundle pinned to a provider's own certificate is what
turns a working connection into an SSL failure.

### 8. What Laravel Cloud means in practice

| | |
|---|---|
| **Every deploy resets the disk** | `storage/logs`, `storage/app` and anything else written at run time is gone; Cloudinary is what makes uploads survive |
| **No shell** | `php artisan ...` is the **Commands** tab - non-interactive, 30-minute cap - or the deploy command |
| **Logs are in the dashboard** | **Logs** and **Requests** on the environment, fed by Cloud's own `laravel-cloud-socket` channel; `storage/logs/laravel.log` is never where to look |
| **The database outlives the deployment** | a `Flex` database that scales to zero wakes in a few hundred milliseconds, and the rows are still there |
| **Variables are boot-time** | an instance keeps the environment it started with, so a changed variable needs a redeploy, not a restart |
| **Domains** | the `*.laravel.cloud` domain works from the first deploy; a custom domain is **Domains** in the environment plus DNS at the registrar, and Cloud issues the certificate |


## 🔑 Demo accounts (seeded)

| Role | Email | Password |
|---|---|---|
| 👑 Admin | `admin@dormpay.com` | `password` |
| 👨‍💼 Leader | `leader1@dormpay.com` | `password` |
| 👨‍🎓 Student | `dara@dormpay.com` | `password` |

The seeder creates: 1 dorm, 1 building, 4 floors (Boys X2, Girls X2), 20 rooms, 40 beds, 14 students, 2 leaders, ~84 monthly bills, payments, maintenance requests, announcements, notifications, settings and demo documents.

That is `DatabaseSeeder`. The two reset seeders are not the demo: `AdminOnlySeeder`
writes the settings and one office admin, while `SuperAdminOnlySeeder` writes the
settings and `superadmin@dormpay.com` / `password` alone - what
`dormpay:reset-data --super-admin-only` restores, and what a database that must
start with no dorm data is seeded with (see "Deploying to Laravel Cloud", §5).

## 🗺️ API structure

Authenticated via `Authorization: Bearer <token>` (obtain from `POST /api/login`).

```text
POST   /api/login            POST   /api/register          GET  /api/me
POST   /api/logout

# Dashboards (role-scoped)
GET    /api/dashboard/admin | /api/dashboard/leader | /api/dashboard/student

# Hierarchy (admin writes; reads authenticated)
GET/POST/PUT/DELETE  /api/dorms, /api/buildings, /api/floors, /api/rooms, /api/beds

# People
GET/POST/PUT/DELETE  /api/students   (admin)
GET/POST/PUT/DELETE  /api/leaders    (admin)

# Billing & payments
GET/POST        /api/bills      GET/PUT/DELETE /api/bills/{bill}     (writes admin-only)
GET             /api/payments   POST /api/payments                  (students pay own bills)
PUT/DELETE      /api/payments/{payment}                             (admin)

# Maintenance
GET/POST /api/maintenance   PUT /api/maintenance/{id}   (students create; leaders/admin handle)

# Announcements / Documents / Notifications / Settings (role-aware)
GET/POST/PUT/DELETE /api/announcements|/api/documents|/api/settings
GET  /api/notifications  PUT /api/notifications/{id}/read  POST /api/notifications/read-all

# Super admin (role:super_admin)
GET/POST/PUT/DELETE  /api/super-admin/users ...
GET  /api/super-admin/system-info      GET /api/super-admin/database/backup
```

## 🔌 What a page asks for, and when

Every request goes through one door, `resources/js/composables/useApi.js`, and
that door is where a request is saved:

- **A question already in flight is not asked twice.** Two components that mount
  together (a page and the top bar both wanting the dorm's settings) share one
  answer, and a page remounted by a route change joins the request it already
  started.
- **`cacheFor` remembers an answer for a moment.** Only a server-wide switch asks
  for it - `/auth/google/status` (5 min) - so moving between the two pages its
  button is on does not re-read it. Anything that writes forgets everything, and
  the bearer token is part of the key, so one person can never be shown another
  person's answer.
- **A tab loads when it is opened.** On **System & Users** the users table and the
  threat count are read up front (the count is a security number worth having at
  a glance); Diagnostics, the kill-switch, Audit and Firewall ask for their own
  data the first time they are clicked (`openTab()`). **Reports** reads the
  overview only - the occupancy tab is fetched when it is opened.
- **Timers stop when nobody is looking.** The notification bell (2 min) and the
  chat poll (4 s) skip their beat while `document.visibilityState` is `hidden`,
  and catch up once when the tab comes back.

So a cold start costs `/app-settings`, `/notifications/unread-count` and the
page's own data; opening **System & Users** costs two requests, not five.

`npm run check:api` (in `backend`) proves those rules against `useApi.js` itself -
see [`backend/scripts/check-api-cache.mjs`](backend/scripts/check-api-cache.mjs).

## 💾 Saving all of the data (super admin)

**Sidebar → System & Users** (super admin) has a **Save All Data** button in the
page header, and a second one beside **Database Entities Breakdown**. One click,
and the browser saves `dormpay-backup-YYYY-MM-DD-HHMMSS.sql`: every table in the
schema and every row, nothing summarised away - the tables with a model
(`students`, `bills`, `payments`, ...) as well as the ones that only have a
migration behind them (`migrations`, `personal_access_tokens`, `sessions`).

The file is SQL for the engine it was taken from. Each table is emptied with
`DELETE FROM` and its rows written back as `INSERT` statements, with foreign key
checks switched off in between (`SET FOREIGN_KEY_CHECKS` on MySQL,
`PRAGMA foreign_keys` on SQLite, `session_replication_role` on Postgres) because
the tables are written in name order and a child row arrives before its parent.
So it replaces a database rather than patching one - restore it into an **empty**
database of the same engine:

```bash
mysql -h HOST -u USER -p DATABASE < dormpay-backup-2026-10-27-021044.sql
```

Values are quoted by the server's own PDO, so a name with an apostrophe comes
back as `O''Brien` and still parses; photos and other bytes are written as hex
literals instead of text. The first lines of the file repeat the engine, the
database name, the row counts and the command to restore it.

The file is as sensitive as the database itself: password hashes, phone numbers,
and the live API tokens in `personal_access_tokens`. Treat it the way you treat
the database - keep it off shared drives, and sign every session out if it ever
circulates.

Every download is recorded in the audit trail as `database_backup` at severity
`warning` - a full copy of the database is worth noticing. The route is behind
`role:super_admin`, so an office admin, a leader and a student all get **403**.
From a script, the same file is:

```bash
curl -H "Authorization: Bearer $TOKEN" \
     https://gscdorm.com/api/super-admin/database/backup -o dormpay.sql
```

## 📝 Notes

- **Currency:** payments can be recorded in USD or KHR; KHR amounts are converted to USD via an exchange rate (stored per payment).
- **Timezone:** Asia/Bangkok (UTC+7).
- **Security:** role middleware (`auth:sanctum` + `role:admin|leader|student`), students can only view/pay their own bills and only submit maintenance for their own room.
- **Database engine:** the app expects **InnoDB**. Some Windows MySQL installs ship with `default_storage_engine=MyISAM`, which **silently ignores foreign keys and has no transaction support** — `config/database.php` therefore pins `'engine' => 'InnoDB'`. If your existing tables were created as MyISAM (check with `php artisan db:table users`), rebuild them with:

  ```bash
  php artisan migrate:fresh --seed
  ```

  That restores the missing `ON DELETE CASCADE` constraints. **Note:** it drops all data.

## 🕵️ The app's address, the pages in front of it, and the sign-in limit

Two small things the URL bar and the sign-in form now do.

### No page lives where its name says

Every page - not just the dashboard - is served from one random segment, and
each answers on seven characters instead of its own name. Both are set by
`ADMIN_PATH` (`backend/.env`, `render.yaml`, `docker-compose.yml`, the Laravel
Cloud environment, read into `config('app.admin_path')`):

| What you type | What happens |
| --- | --- |
| `https://gscdorm.com/dashboard` | **404** (`routes/web.php`), so guessing buys nothing |
| `https://gscdorm.com/x7k2mq9` | the office overview |
| `https://gscdorm.com/x7k2mq9/students` | the shell loads, then the router sends it home - the word a stranger would try gets no page |
| `https://gscdorm.com/x7k2mq9/1whbbf8` | Students |
| `https://gscdorm.com/x7k2mq9/0noosku/12` | invoice `12` - a refresh works, the shell is served for it |
| `https://gscdorm.com/login` | **404** - the sign-in page is online, but its address is not `/login` |
| `https://gscdorm.com/x7k2mq9/136x4bp` | the sign-in page |
| `https://gscdorm.com/x7k2mq9/10tt95i/0mhcsut/0zgur4x` | where Google hands the browser back |
| `https://gscdorm.com/checkin/<token>` | **404** - a QR code's token is never on a readable address |
| `https://gscdorm.com/x7k2mq9/0gvbn8d/<token>` | the check-in page a meeting's QR code opens |
| `https://gscdorm.com/x7k2mq9/1l48a0b/<token>` | the student's own card, once scanned |

Nobody has to type any of these: the home page's **Sign in** button already knows
the address, and every link inside the app is written in readable terms
(`to="/login"`) and translated on the way out.

The twenty-four words are the dashboard's seventeen pages plus the seven in
front of them (`login`, `register`, `auth`, `google`, `callback`, `checkin`,
`scan`), and the seven characters are the FNV-1a sum of `ADMIN_PATH:word`
written in base 36 (`backend/resources/js/utils/route-codes.js`), which buys
three things:

- **a bookmark survives** a reload and a deploy - the same sum every time;
- **a link gives nothing away**: a screenshot, a shared screen or a browser
  history never spells the page's name, and one page's characters say nothing
  about another's - which matters most for `/checkin/<token>`, a link that
  otherwise says "this is a check-in, and here is the token";
- **changing `ADMIN_PATH` moves every page at once**, to addresses nobody has
  seen, without touching a single page.

There is a second implementation of that sum in PHP -
`backend/app/Support/RouteCodes.php` - because the server builds two links the
browser never sees: the URL inside a meeting's QR code (`Meeting::checkInUrl()`)
and inside a student's card (`User::checkInUrl()`), and the 302 that lands
Google's answer on the callback page (`GoogleAuthController::backToApp()`). All
three go through `RouteCodes::path()`, and `npm run check:routes` runs `php` and
compares its answers with the browser's, word by word - a QR code minted from a
different sum points at a 404 that nobody notices until a student is standing at
a meeting.

The pages themselves still *read* like Nuxt - a link is written
`to="/dashboard/students"` or `to="/login"` - and the address is translated
once, on the way out, so no page has to know where it really lives:

- `backend/resources/js/utils/constants.js` - `ADMIN_BASE`, `adminPath()` (out:
  the dashboard's pages hang off `/dashboard`, the ones in front hang off the
  root, and `/api/...` is handed back untouched), `appPath()` / `dashboardPath()`
  / `isAtPath()` (back, so a menu item can ask "is this me?" in `/dashboard`
  terms instead of comparing characters) and `isAppPath()` / `isAdminPath()`
  (which of the two a URL is); the segment arrives from `app.blade.php` as
  `window.__GSCDORM__.adminPath`, so **moving the app is an env change, not a
  rebuild** (run `php artisan config:clear` if the server caches its config).
- `backend/resources/js/nuxt-compat.js` - `NuxtLink` translates `to`.
- `backend/resources/js/composables/useNuxtCompat.js` - `navigateTo()` translates too.
- `backend/resources/js/router/index.js` - the route table is built with
  `adminPath()`; anything else it is asked for - `/x7k2mq9/students`, `/login`,
  the old `/dashboard/...` spelling - goes home, so a wrong guess is never told
  which word would have been right.
- `backend/routes/web.php` - `/dashboard`, `/login`, `/register`, `/auth`,
  `/checkin` and `/scan` answer **404** at the web server, so the shell is never
  even handed over for a readable guess.

`npm run check:routes` holds all of it before a deploy: thirty checks over the
map (format, collisions, determinism, rotation), over the tree (every
`/dashboard/...` a page writes is a word the map knows), over the wiring (the
route table registers scrambled addresses, `vue-router` resolves them and
answers the words with nothing, no `RouterLink` / `router.push` skips
`adminPath()`), over the server (all twenty-four words and ten addresses agree
with `php`, the QR code and the Google landing are built through `RouteCodes`,
every readable word is a 404).

Change `ADMIN_PATH` and every link moves with it - including every QR code
already printed, which is the one thing to remember: rotate it after a meeting
season, not during one, and reprint the cards. Keep it one segment, no slashes,
and keep `backend/.env` and the server in step. A value of `dashboard` turns the
hiding off. This is **obscurity, not security** - the door is still
`auth:sanctum` plus roles, and anyone who reads the bundle can work the sum
backwards; the random segments only keep the door from being found.

### Signing in and out is rate limited

`AppServiceProvider::defineRateLimits()` defines the limits, `routes/api.php`
attaches them with `throttle:login` / `throttle:logout`:

| Endpoint | Limit |
| --- | --- |
| `POST /api/login` | **5 per minute** for one email + IP, and **20 per minute** for one IP whatever email it names |
| `POST /api/logout` | **10 per minute** per account |

The sixth wrong password in a minute answers `429`:

```json
{
  "message": "ព្យាយាមច្រើនដងពេក។ សូមរង់ចាំ 42 វិនាទី ហើយព្យាយាមម្ដងទៀត។ (Too many attempts. Please wait 42 seconds and try again.)",
  "code": "too_many_attempts",
  "retry_after": 42
}
```

with the same number in the `Retry-After` header. The sign-in page shows that
message as it is (`apiErrorMessage`), and the count clears with the minute - no
account is locked. Two tests in `tests/Feature/AuthThrottleTest.php` hold this
to its word.

## 🔐 Sign in / sign up with Google

Students can create an account (and sign in) with a Google account. No extra
Composer package is needed — the flow uses Google's public OAuth 2.0 endpoints
through Laravel's HTTP client.

### 1. Create the OAuth client

1. Open <https://console.cloud.google.com/apis/credentials>
2. **Create credentials → OAuth client ID → Web application**
3. Add this **Authorised redirect URI**:

   ```text
   http://localhost:8000/api/auth/google/callback
   ```

4. Copy the **Client ID** and **Client secret**

### 2. Configure

```dotenv
GOOGLE_CLIENT_ID=xxxxxxxx.apps.googleusercontent.com
GOOGLE_CLIENT_SECRET=xxxxxxxx
GOOGLE_REDIRECT_URI=http://localhost:8000/api/auth/google/callback
GOOGLE_FRONTEND_URL=http://localhost:8000
```

Then run `php artisan config:clear`.

> While the keys are empty the button still shows, and clicking it explains
> what is missing instead of failing silently
> (`GET /api/auth/google/status` returns `{"enabled":false,...}`).

### 3. How the flow works

```text
Login / Register page
  └─ "Continue with Google"  →  GET /api/auth/google/redirect
        └─ Google consent screen
              └─ GET /api/auth/google/callback   exchanges the code,
                                                 creates the student,
                                                 issues a Sanctum token
                    └─ 302 → /auth/google/callback?token=…&new=1
                          └─ SPA stores the token and opens the dashboard
```

### What gets created

| | |
|---|---|
| `users.google_id` | links the Google identity. An existing account with the same e-mail is **linked**, never duplicated |
| `users.password` | `NULL` — password login then answers *"This account was created with Google. Please continue with Google."* |
| `users.photo` | Google profile picture |
| `students` row | created with the Google name and a temporary `student_id` (`GGL-…`) |

Brand-new students land on **Student → My Profile** so they can fill in the
study / emergency details Google does not provide.

### API endpoints

```text
GET /api/auth/google/status     → { "enabled": true|false, "message": "..." }
GET /api/auth/google/redirect   → 302 to Google's consent screen
GET /api/auth/google/callback   → 302 back to the SPA with ?token= or ?error=
```

## 🎓 Student registration extras

The sign-up form collects the whole record in three steps: the account (with the
phone number and the date of birth); the studies, the vehicle and the person to
call; then the identity card, the Facebook account and the password — last. The
phone, the date of birth, the person to call with their phone and the Facebook
account are **required**: the office cannot run the dorm without them. The
studies and the workplace may be left blank and filled in from **My profile**
afterwards.

| Field | Where it is stored |
|---|---|
| **Profile picture** (optional) | `users.photo` — through `MediaStorage`, under `avatars/` |
| **Phone** | `users.phone` — the number the office calls first |
| **Date of birth** | `students.date_of_birth` — the form shows the **age live**, and the API exposes a computed `age` attribute |
| **Identity card number** | `students.identity_card_number` — unique across the register |
| **Identity card photos** | `students.identity_card_front` / `students.identity_card_back` — under `identity/` |
| **Person to call + their phone** | `students.emergency_contact_name` / `students.emergency_contact_phone` |
| **Facebook account** | `students.facebook` — where the office writes when the phone does not answer |

**My profile** edits the rest of the record:

| Field | Where it is stored |
|---|---|
| **Studies and work** | `students.university`, `faculty`, `major`, `year_of_study`, `study_type`, `workplace`, `position` |
| **Emergency contact** | `students.emergency_contact_name`, `students.emergency_contact_phone` |
| **Vehicle** | `students.vehicle_type` = `none` / `motorcycle` / `bicycle` |
| ↳ motorcycle | license plate + model + **2 photos** |
| ↳ bicycle | model + **2 photos** (no plate — bicycles have none) |

Vehicle columns: `vehicle_plate`, `vehicle_model`, `vehicle_photo_1`,
`vehicle_photo_2`; the photos live under `vehicles/`. Everything is validated
server-side and mirrored in the form, and the admin sees the profile picture,
the identity card and the vehicle photos in **Approvals**.

### ⚠️ PHP upload settings on Windows (required for photos)

WAMP/XAMPP usually point `upload_tmp_dir` at a folder the current Windows user
**cannot write to** (e.g. `E:\wamp64\tmp`). PHP then falls back to the system
temp directory and prints a startup notice **into the response body**, which
corrupts every JSON response containing an upload:

```html
<br /><b>Notice</b>: PHP Request Startup: file created in ...{"message": ...
```

Fix it once:

```powershell
powershell -ExecutionPolicy Bypass -File scripts/fix-php-uploads.ps1
```

That writes `backend/.php-ini/zz-dormpay.ini` — a writable `upload_tmp_dir`
plus `upload_max_filesize = 12M` and `post_max_size = 64M` (PHP's default 2M is
too small for the 10 MB photo the API accepts, and one registration can carry
five of them) — and points PHP at it through the **user-scoped**
`PHP_INI_SCAN_DIR` variable. No admin rights needed.

**Then restart the terminal and `php artisan serve`.**

Undo:

```powershell
[Environment]::SetEnvironmentVariable('PHP_INI_SCAN_DIR', $null, 'User')
```

## 👤 My Profile (every role)

**Sidebar → Profile** — admins, leaders and students all get an editable page
at `/admin/profile`, `/leader/profile` and `/student/profile`, all rendered by
one shared component (`resources/js/pages/profile/Profile.vue`).

| Section | Who sees it |
|---|---|
| Profile picture, name, email, phone | everyone |
| Student details — date of birth + **live age**, gender, university, faculty, major, year, study type, workplace, position | students |
| Emergency contact | students |
| Vehicle — type, plate, model, 2 replaceable photos | students |
| Room / bed / check-in (read-only) | students |
| Assigned floors (read-only) | leaders |
| Change password | everyone |

```text
POST | PUT /api/profile            multipart (name, email, phone, photo, student + vehicle fields)
PUT        /api/profile/password   current_password, password, password_confirmation
```

The SPA uses **POST** because PHP does not parse multipart bodies for `PUT`.
Google-only accounts can use the password form to set a local password (no
current password is required the first time). Replaced photos are deleted from
disk automatically.

## 📊 Student details on the dashboards

The **Admin** and **Leader** dashboards both end with a searchable
**Student Details** table (`components/dashboard/StudentDetailsTable.vue`):

```text
avatar · name + email · student ID · age · gender · room / bed · unpaid bills · status
```

Data comes from `GET /api/dashboard/admin|leader` under the `students` key;
each row includes `bed.room.floor.building.dorm` plus an `unpaid_bills_count`.
Leader data stays scoped to the floors they are assigned to.

## 📈 The office overview

The **Admin** dashboard opens with four figures — students, occupancy,
collected this month, still owed — and then *draws* the rest instead of listing
it:

```text
billed vs collected, six months     AppBarChart   charts.revenue
beds: in use / free / out of order  AppDonut      charts.beds
invoices by status                  AppDonut      charts.invoices
repair reports by status            AppDonut      charts.maintenance
payments by method                  AppDonut      charts.methods
```

Both charts are hand-written — `components/AppBarChart.vue` (columns over a
grid, sized in plain CSS so they stay sharp at any width) and
`components/AppDonut.vue` (SVG arcs painted through `currentColor`, so one
Tailwind text token colours the arc, its key and dark mode) — because no
charting library is installed. `GET /api/dashboard/admin` answers with the
series under `charts`, grouped in PHP so the same code runs on MySQL and
SQLite. The ten latest payments and repairs are still in the payload, but the
overview no longer lists them: they have pages of their own.

## 💱 Currency (USD / KHR)

Every amount is **stored in USD**; the currency is only a *display* choice.

Pick it in **Sidebar → Currency** (`$` / `៛`) or set the dorm-wide default in
**Settings → Default Currency**. Switching re-renders every amount in the app
instantly — tables, cards, invoices, receipts, dashboards, student pages.

| | |
|---|---|
| `resources/js/composables/useCurrency.js` | reactive display currency + KHR rate, persisted in `localStorage`, loaded from the server on sign-in |
| `resources/js/utils/format.js` | `formatMoney()` now renders in the current display currency |
| `GET /api/app-settings` | currency + exchange rate + dorm name + language for **every** role (the `/api/settings` list stays admin-only) |
| `AppCurrencySwitch.vue` | the `$ / ៛` switcher in the sidebar |

```js
formatMoney(80)              // "$80.00"  or  "328,000 ៛"  depending on the setting
formatMoney(x, 'USD')        // x is already USD - never converted
formatMoney(x, 'KHR')        // x is already KHR - never converted
formatIn(80, 'KHR')          // convert from USD and format
```

`displayCurrencyRef` and `khrRateRef` are **Vue refs** on purpose: `formatMoney()`
is called straight from templates, so the dependency is tracked and the whole UI
updates the moment the currency changes.

The exchange rate is editable at **Settings → KHR Exchange Rate** (default 4100),
with a live preview, and the **Language** setting there also switches the app
between English and Khmer.

## 🌗 Theme & 🇰🇭 Language

Switches live in the **top bar from xl up** and in the **user menu below that**
(on the auth pages: top-right of the card; on the public site: the header). Both
choices are stored in `localStorage` and applied before the first paint, so
there is no flash.

Both are **dropdown selects** (`AppSelect.vue` — the same field the filters and
the register form use, so they answer the same keys as everything else):

| Control | Field shows | List |
|---|---|---|
| `AppThemeSelect.vue` | the mode in force (`Dark`) | `Light` / `Dark` / `System` |
| `common/AppLocaleSwitch.vue` | the language in force (`English`) | `English` / `Khmer`, named in the language currently on screen (`អង់គ្លេស` / `ខ្មែរ` in Khmer) |

Each is an `<AppSelect>` wearing the ordinary `input` / `select` / `input-sm`
classes, so it is 36px tall, has the app's own chevron and focus ring, and on a
phone gets the 16px field size (no iOS zoom). The list itself is
`AppSelect`'s: teleported to `<body>`, 44px rows, the chosen row ticked, arrows
/ Home / End / type-ahead / Escape, and it opens above a dialog rather than
behind it.

Two fields are wider than the icon buttons they replaced, which is why they
start at `xl`: at 1024px the bar still has a page title to show. Below that both
live in the user menu alongside the currency toggle.

### Dark / light / system

| | |
|---|---|
| `resources/js/composables/useTheme.js` | `light` / `dark` / `system` (`system` follows `prefers-color-scheme`) |
| `app.css` | `@custom-variant dark (&:where(.dark, .dark *));` — **class based** dark mode on `<html>` |
| Shared classes | `.card`, `.input`, `.btn-*`, `.table`, `.nav-link` carry `dark:` variants |
| Page markup | the pages use light-theme utilities, so `app.css` ends with a **dark-mode remap** that re-colours the common ones (`text-slate-800`, `bg-white`, `border-slate-200`, …) |

When adding new pages prefer the `.card` / `.input` classes, or add a `dark:`
variant directly.

### English / ខ្មែរ

| | |
|---|---|
| `resources/js/i18n/index.js` | tiny dependency-free engine, registered as `app.use(i18n)` |
| `resources/js/i18n/en.js` / `km.js` | dictionaries |
| Templates | `{{ $t('nav.students') }}` — `$t` is a global property |
| Scripts | `import { t } from '../../i18n'` |

Missing keys fall back to **English**, then to the literal key, so nothing
ever renders blank.

Translated today: navigation menus, page headers, all auth pages
(login / register / forgot / Google callback / waiting-for-approval), the
Approvals page and the shared list components (search, actions, cancel, save,
delete dialogs).

**Adding a language:** copy `en.js` to e.g. `fr.js`, translate it, then add it
to `messages` and `LOCALES` in `resources/js/i18n/index.js`.

## ✅ Student self-registration and admin approval

A student registers **themselves**, and a self-registered account **cannot sign
in until an admin confirms it**.

### How it works

| Step | What happens |
|---|---|
| 1 | The student opens the **register page** (the link at the foot of the sign-in page - it answers on a scrambled address like every page, `adminPath('/register')`) and answers three short steps: **Account** (name, email, phone, gender, date of birth, photo), **Studies** (study/work, university, faculty, major, year, workplace, position, vehicle and its photos, emergency contact) and **Finish** (identity card number and both sides, Facebook, then the password — last) |
| 2 | `POST /api/register` creates the `users` row with `approval_status = 'pending'` plus the matching `students` row (studies, vehicle, contact and identity card included, register number generated), and notifies every admin |
| 3 | No token is issued — the page turns into an **"Application sent"** screen that explains what happens next |
| 4 | Signing in is refused with **HTTP 403** and a clear explanation |
| 5 | The office opens **Sidebar → Approvals** (`/dashboard/approvals`), reads the application — both sides of the identity card included — and presses **Approve** (or **Reject**) |
| 6 | The student signs in and fills in anything they left blank (the studies, the workplace, the emergency contact) from **My profile** |

### Rules

- `users.approval_status` is `pending` / `approved` / `rejected`.
- The column default is **`approved`**, so accounts created by an admin, by
  the seeder, or through `LeaderController` work immediately — only
  *self-registration* starts as `pending`.
- Rejecting blocks sign-in but keeps the record; an admin can still approve
  later from **Approvals**.
- `approved_at` + `approved_by` record who confirmed the account.
- The form's rules live in `resources/js/utils/registration.js` and mirror
  `AuthController::register`: the account, the identity card number with a
  photograph of each side, and the password are required; a declared vehicle
  needs a model and two photographs (and a motorcycle its plate); the studies,
  the workplace and the emergency contact may be left blank.
  `password_confirmation` is checked in the browser and never sent.
- `students.identity_card_number` is unique — two accounts cannot claim the
  same card — and the two photos go through `MediaStorage` into `identity/`
  (Cloudinary, or the public disk when it is not configured).
- The register number (`students.student_id`) is **generated** by the API
  (`ST-2026-001`); an admin may still correct it from **Students**.

### What the form asks for

| Step | Answers | Stored in |
|---|---|---|
| **1. Account** | Full name, email, phone, gender, date of birth — **all required** — and a profile photo (optional) | `users.name/email/phone/photo`, `students.full_name/gender/date_of_birth` |
| **2. Studies** | Study / work / both, university, faculty, major, year, workplace, position (optional, answered later if need be) | `students.study_type`, `university`, `faculty`, `major`, `year_of_study`, `workplace`, `position` |
| ↳ vehicle | None / motorcycle / bicycle — plate (motorcycle only), model and **2 photos** | `students.vehicle_*` (photos under `vehicles/`) |
| ↳ emergency | Person to call and their phone — **required** | `students.emergency_contact_name/phone` |
| **3. Finish** | Identity card number and a photo of each side, Facebook account (**required**), then **password** (last) | `students.identity_card_*`, `students.facebook`, `users.password` |

The studies and the workplace are optional at registration and can be answered
later from **My profile**, which edits the same fields — the phone, the date of
birth, the person to call and the Facebook account are **required** on the form
and by the API. Every student payload carries `profile_completion` —
`{ percent, complete, missing: [{ key, label }] }` — computed by
`Student::profileChecklist()`. The dashboard shows a banner while it is
incomplete, and the profile page lists what is missing, with a button that
jumps to the first field that answers it.

### Admin UI

**Sidebar → Approvals** (`/dashboard/approvals`, admin + super admin) lists the
queue oldest-first with the whole application — the register number, the
identity card number with both sides photographed, the phone, the age, the
studies, the vehicle and its photos, the emergency contact and the Facebook
account — a search box (name, email, identity card or phone), and **Approve** /
**Reject** (rejecting asks first). The **Students** page carries the same queue
as a short inline block for the office that is already there.

### API

```text
GET /api/students/pending            → { data: [...], count: n }   (admin)
PUT /api/students/{student}/approve  → confirm a registration       (admin)
PUT /api/students/{student}/reject   → reject a registration        (admin)
```

### Checks

```bash
npm run check:register   # the form's rules, the payload, and the wiring of both pages
npm run check:routes     # every page's scrambled address, the PHP copy of it, and nothing skips the translation
```

## 🔁 Git automation

Work is never left uncommitted or unpushed.

**Auto-push** — a `post-commit` hook pushes every commit to `origin/main`,
so `git push` is never needed:

```powershell
powershell -ExecutionPolicy Bypass -File scripts/install-hooks.ps1   # (re)install
Remove-Item .git/hooks/post-commit                                   # uninstall
```

**Auto-commit** — a watcher commits changes once they go quiet; the hook then pushes:

```powershell
powershell -ExecutionPolicy Bypass -File scripts/autocommit.ps1          # watch (Ctrl+C to stop)
powershell -ExecutionPolicy Bypass -File scripts/autocommit.ps1 -Once    # one pass, then exit
```

See [`scripts/README.md`](scripts/README.md) for every option.

## 📚 Documentation

| Document | What it covers |
| --- | --- |
| [`backend/docs/BAKONG_KHQR.md`](backend/docs/BAKONG_KHQR.md) | Bakong KHQR end to end: the NBC Open API calls we make, the EMVCo payload with every tag, the five `/api/bakong/*` endpoints (request/response/errors), what gets written when a payment is booked, the payment sheet flow step by step, and the rules that keep that sheet usable on a 320px phone |
