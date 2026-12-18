# Niraj Aqua Electric — Store Inventory Management System

A production-ready, internal inventory management and price register application tailored for a retail electrical and household equipment store selling wires & cables, LED lights & bulbs, switches, MCBs, fans, water purifiers / RO systems, spare parts, plumbing items, and electrical tools.

---

## 1. Key Highlights & Business Rules

- **Price Reference for Bargaining**: Instantly view the normal counter **Selling Price** and the lowest acceptable **Minimum Price** (bargaining floor) during customer negotiations.
- **Strict Role-Based Security**:
  - **Admin / Owner**: Complete control. Manages products, categories, stock, user accounts, and views confidential financial metrics (Purchase Price, Unit Margins, Potential Profits, Total Stock Value).
  - **Storekeeper / Staff**: Restricted mode. Super-fast product lookup, selling and bargaining price checks, and live stock tracking. Purchase prices and sensitive margins are strictly hidden across all screens, network responses, and DOM elements. Restricted admin URLs are blocked at the middleware/policy level.
- **Universal Forgiving Search**: Staff don't need to navigate or memorize categories. A global search bar matches across product names, SKUs, brands, models, and partial terms (e.g., `polycab 1.5 red`, `philips 9w`, `kent ro`).
- **Audit-Logged Stock Adjustments**: Every stock increase, decrease, or manual audit adjustment requires a reason and is recorded in `stock_histories` and `activity_logs` with a timestamp and staff ID.
- **No Unnecessary Bloat**: Built cleanly without complex ERP/POS/e-commerce baggage (no shopping carts, payment gateways, online checkouts, or complex invoicing).

---

## 2. Default Demo Credentials

| Role | Email | Password | Allowed Capabilities |
| :--- | :--- | :--- | :--- |
| **Owner / Admin** | `admin@store.com` | `password` | Full CRUD, Purchase Price, Users, Settings, Activity Audit |
| **Storekeeper** | `storekeeper@store.com` | `password` | Product Search, View Price & Bargaining Floor, Stock Levels |

> **Important:** these demo accounts are created only by `php artisan db:seed` for local testing. Never seed them on a live server, or change both passwords immediately if you did.

---

## 3. Technology Stack

- **Framework**: Laravel 13+
- **PHP**: PHP 8.5+
- **Database**: MySQL 8.0+
- **Frontend / Styling**: Blade templates, Tailwind CSS v4, Vite
- **Product Photos**: Not stored. Products are text-only (no image uploads), so no file storage is needed.
- **Testing**: PHPUnit / Laravel Test Suite (55 tests covering Auth, Authorization, Security, Products, Stock, and Acceptance Workflows)

---

## 4. Installation & Local Setup

### Prerequisites
- PHP 8.5+ with `pdo_mysql`, `mbstring`, `openssl`, `tokenizer`, `xml`, `ctype`, `json`, `fileinfo` extensions enabled.
- Composer 2.x
- Node.js 20+ & npm
- MySQL Service running locally

### Steps

1. **Clone or navigate to the project directory**:
   ```bash
   cd d:\Ankit-projects\niraj-aqua-electric
   ```

2. **Install PHP dependencies**:
   ```bash
   composer install
   ```

3. **Install and build frontend assets**:
   ```bash
   npm install
   npm run build
   ```

4. **Environment Configuration**:
   Copy `.env.example` to `.env` if not already created, then set your MySQL database credentials:
   ```env
   DB_CONNECTION=mysql
   DB_HOST=127.0.0.1
   DB_PORT=3306
   DB_DATABASE=niraj_aqua_electric
   DB_USERNAME=root
   DB_PASSWORD=
   ```

5. **Generate Application Key**:
   ```bash
   php artisan key:generate
   ```

6. **Run Database Migrations and Seeders**:
   ```bash
   php artisan migrate:fresh --seed
   ```
   *This seeds the store database with 11 electrical/RO categories and 21 realistic products with prices and stock levels.*

7. **Start Local Development Server**:
   ```bash
   php artisan serve
   ```
   Open `http://localhost:8000` in your web browser.

---

## 5. Automated Tests

Run the complete test suite:
```bash
php artisan test
```

All 55 tests (323 assertions) verify:
- Authentication & Session security
- Storekeeper restrictions (403 on admin routes)
- Purchase price invisibility for storekeepers
- Product CRUD & Form Request validation
- Stock adjustments & stock movement history
- Acceptance workflow end-to-end
- Security: every admin route blocked for staff and guests, HTML escaping, login throttling, session regeneration, security headers

---

## 6. Backup & Recovery Guide

Because inventory data and pricing are business-critical, follow these simple backup routines.

### Database Backup (MySQL Dump)
To create a timestamped database backup:
```bash
mysqldump -u root -p niraj_aqua_electric > backup_niraj_aqua_$(date +%Y%m%d_%H%M%S).sql
```
*(On Windows PowerShell)*:
```powershell
mysqldump.exe -u root niraj_aqua_electric > "backup_niraj_aqua_$(Get-Date -Format 'yyyyMMdd_HHmmss').sql"
```

### Database Restore
```bash
mysql -u root -p niraj_aqua_electric < backup_niraj_aqua_20261008.sql
```

---

## 7. Production Deployment Checklist

### Docker (Render or any Docker host)

The `Dockerfile` builds everything itself: production Composer packages, the Vite/Tailwind assets and an Apache + PHP 8.5 image. On every start the container runs `php artisan migrate --force` and `php artisan optimize`, then starts Apache on port 80. `.env` files are never copied into the image (`.dockerignore`), so set these environment variables on the host instead:

| Variable | Value |
| :--- | :--- |
| `APP_ENV` | `production` |
| `APP_DEBUG` | `false` (never `true` on a live site: it shows secrets in error pages) |
| `APP_KEY` | output of `php artisan key:generate --show` (keep it the same across deploys) |
| `APP_URL` | `https://your-app.onrender.com` (your real address) |
| `DB_CONNECTION`, `DB_HOST`, `DB_PORT`, `DB_DATABASE`, `DB_USERNAME`, `DB_PASSWORD` | your MySQL details |
| `MYSQL_ATTR_SSL_CA` | path to the CA certificate if your MySQL provider requires SSL (e.g. Aiven) |
| `SESSION_SECURE_COOKIE` | `true` |
| `LOG_CHANNEL` | `stderr` (so logs appear in the host's log viewer) |

Do **not** run `php artisan db:seed` on the live database: it creates the demo accounts with the password `password`. Create the first admin with `php artisan tinker` or change both demo passwords immediately.

### Manual server (no Docker)

1. Set `.env` to production (`APP_ENV=production`, `APP_DEBUG=false`, `APP_URL=https://your-shop-domain.com`, `SESSION_SECURE_COOKIE=true`).
2. Install and build:
   ```bash
   composer install --no-dev --optimize-autoloader
   npm ci && npm run build
   ```
3. Run database migrations and cache everything:
   ```bash
   php artisan migrate --force
   php artisan optimize
   ```
4. Ensure directory permissions:
   - `storage` and `bootstrap/cache` must be writable by the web server process (e.g. `www-data` or `IUSR`).

---

## 8. License

Internal Private Inventory System built for Niraj Aqua Electric. All rights reserved.
