# DormPay 🏠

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
| 👑 **Admin dashboard** | Stats (students, occupied/available beds, unpaid, revenue), Dorm/Students/Leaders/Rooms/Billing/Payments/Maintenance/Announcements/Settings management |
| 👨‍💼 **Leader dashboard** | Scoped to their floors only: students, paid/unpaid, bills, rooms/beds, maintenance |
| 👨‍🎓 **Student dashboard** | Mobile-first: greeting, room info, current balance, Pay Now, payment history, maintenance, documents, notifications, profile |

## 🗄️ Tech stack

- **Backend:** Laravel 13, PHP 8.4, MySQL (`globaldormdb1`), Sanctum (token auth), Eloquent
- **Frontend:** Vue 3, Vue Router, Pinia, Axios, Vite, Tailwind CSS v4

## 🚀 Quick start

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

## 🔑 Demo accounts (seeded)

| Role | Email | Password |
|---|---|---|
| 👑 Admin | `admin@dormpay.com` | `password` |
| 👨‍💼 Leader | `leader1@dormpay.com` | `password` |
| 👨‍🎓 Student | `dara@dormpay.com` | `password` |

The seeder creates: 1 dorm, 1 building, 4 floors (Boys X2, Girls X2), 20 rooms, 40 beds, 14 students, 2 leaders, ~84 monthly bills, payments, maintenance requests, announcements, notifications, settings and demo documents.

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

The sign-up form also collects:

| Field | Where it is stored |
|---|---|
| **Profile picture** | `users.photo` — on the `public` disk under `avatars/` |
| **Date of birth** | `students.date_of_birth` — the form shows the **age live**, and the API exposes a computed `age` attribute |
| **Vehicle** | `students.vehicle_type` = `none` / `motorcycle` / `bicycle` |
| ↳ motorcycle | license plate + model + **2 photos** (all required) |
| ↳ bicycle | model + **2 photos** (no plate — bicycles have none) |

Vehicle columns: `vehicle_plate`, `vehicle_model`, `vehicle_photo_1`,
`vehicle_photo_2`; the photos live under `vehicles/` on the `public` disk.
Everything is validated server-side and mirrored in the form, and the admin
sees the profile picture, the age and the vehicle photos in **Approvals**.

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
plus `upload_max_filesize = 8M` and `post_max_size = 24M` (PHP's default 2M is
too small for phone photos) — and points PHP at it through the **user-scoped**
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

Switches live in the **sidebar footer** (and at the **top-right of the auth
pages**). Both choices are stored in `localStorage` and applied before the
first paint, so there is no flash.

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

## ✅ Admin approval for new students

A self-registered student **cannot sign in until an admin confirms them**.

### How it works

| Step | What happens |
|---|---|
| 1 | A student registers (form **or** Google) → `users.approval_status = 'pending'` |
| 2 | No token is issued — the SPA shows a **"Waiting for approval"** screen |
| 3 | Signing in is refused with **HTTP 403** and a clear explanation |
| 4 | The admin opens **Approvals** and presses **Approve** (or **Reject**) |
| 5 | The student signs in normally |

### Rules

- `users.approval_status` is `pending` / `approved` / `rejected`.
- The column default is **`approved`**, so accounts created by an admin, by
  the seeder, or through `LeaderController` work immediately — only
  *self-registration* starts as `pending`.
- Rejecting blocks sign-in but keeps the record; an admin can still approve
  later from **Approvals**.
- `approved_at` + `approved_by` record who confirmed the account.

### Admin UI

**Sidebar → Approvals** (`/admin/approvals`) shows the review queue with the
student's details, a **Google** badge when they signed up with Google, and
**Approve** / **Reject** buttons.

### API

```text
GET /api/students/pending            → { data: [...], count: n }   (admin)
PUT /api/students/{student}/approve  → confirm a registration       (admin)
PUT /api/students/{student}/reject   → reject a registration        (admin)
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