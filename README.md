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