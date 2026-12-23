# Niraj Aqua Electric — Store Inventory Management System

A production-ready, internal inventory management and price register application tailored for a retail electrical and household equipment store selling wires & cables, LED lights & bulbs, switches, MCBs, fans, water purifiers / RO systems, spare parts, plumbing items, and electrical tools.

---

## 1. Key Highlights & Business Rules

- **Price Reference for Bargaining**: Instantly view the normal counter **Selling Price** and the lowest acceptable **Minimum Price** (bargaining floor) during customer negotiations.
- **Strict Role-Based Security**:
  - **Admin / Owner**: Complete control. Manages products, categories, stock, user accounts, and views confidential financial metrics (Purchase Price, Unit Margins, Potential Profits, Total Stock Value).
  - **Storekeeper / Staff**: Restricted mode. Super-fast product lookup, selling and bargaining price checks, and live stock tracking. Purchase prices and sensitive margins are strictly hidden across all screens, network responses, and DOM elements. Restricted admin URLs are blocked by middleware and Form Request checks.
- **Universal Forgiving Search**: Staff don't need to navigate or memorize categories. A global search bar matches across product names, SKUs, brands, models, and partial terms (e.g., `polycab 1.5 red`, `philips 9w`, `kent ro`).
- **Audit-Logged Stock Adjustments**: Every stock increase, decrease, or manual audit adjustment requires a reason and is recorded in `stock_histories` and `activity_logs` with a timestamp and staff ID.
- **Billing with GST (PDF & Print)**: Staff and admin can make bills from the **New Bill** page: search products, adjust quantity and price, add extra items such as fitting charges, and save. Each bill can be printed or downloaded as a PDF (generated on the server for free with `dompdf`, no outside service). Saving a bill reduces stock and records it in Stock History; the admin can cancel a bill, which puts the stock back. Staff cannot bill below a product's minimum price; the admin can.
- **Bill Settings (admin)**: Shop GSTIN and state, bill number prefix, GST rate and whether prices include GST, bill headings, terms, thank-you line, up to 5 extra fields (e.g. Payment mode, Warranty) and which sections are ticked by default. A **See sample bill** button shows the result before billing. Each bill keeps a copy of the shop details used at the time, so later changes never alter old bills.
- **Staff Category Browsing**: Staff can open a read-only list of active categories and jump to each category's products.
- **Password Management**: Admin can set a new password for any user (they are signed out of other devices); every password field has a show/hide button.
- **No Unnecessary Bloat**: Built cleanly without complex ERP/POS/e-commerce baggage (no shopping carts, payment gateways or online checkouts).

---

## 2. Default Demo Credentials

| Role | Email | Password | Allowed Capabilities |
| :--- | :--- | :--- | :--- |
| **Owner / Admin** | `admin@store.com` | `password` | Full CRUD, Purchase Price, Users, Settings, Bill Settings, Cancel Bills, Activity Audit |
| **Storekeeper** | `storekeeper@store.com` | `password` | Product Search, View Price & Bargaining Floor, Categories, Stock Levels, Make Bills |

> **Important:** these demo accounts are created only by `php artisan db:seed` for local testing. Never seed them on a live server, or change both passwords immediately if you did.

---

## 3. Technology Stack

- **Framework**: Laravel 13+
- **PHP**: PHP 8.5+
- **Database**: MySQL 8.0+
- **Frontend / Styling**: Blade templates, Tailwind CSS v4, Vite
- **PDF Bills**: `dompdf/dompdf` (free, open source, runs inside the app)
- **Product Photos**: Not stored. Products are text-only (no image uploads), so no file storage is needed.
- **Testing**: PHPUnit / Laravel Test Suite (97 tests covering Auth, Authorization, Security, Products, Stock, Billing, Go-live setup, and a full end-to-end workflow)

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

All 97 tests (655 assertions) verify:
- Authentication & Session security
- Storekeeper restrictions (403 on admin routes)
- Purchase price invisibility for storekeepers
- Product CRUD & Form Request validation
- Stock adjustments & stock movement history
- Acceptance workflow end-to-end
- Security: every admin route blocked for staff and guests, HTML escaping, login throttling, session regeneration, security headers
- Billing: GST maths (included / added on top / IGST), stock reduction and return on cancel, minimum price rule, PDF download, printed sections, Bill Settings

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

The `Dockerfile` builds everything itself: production Composer packages, the Vite/Tailwind assets and an Apache + PHP 8.5 image. On every start the container (`docker-start.sh`) runs `php artisan migrate --force`, creates the first admin if `ADMIN_EMAIL` and `ADMIN_PASSWORD` are set and no admin exists yet, loads the sample products once if `SEED_DEMO_DATA=true`, runs `php artisan optimize`, then starts Apache on `$PORT` (80 if not set). `.env` files are never copied into the image (`.dockerignore`), so set these environment variables on the host instead:

| Variable | Value |
| :--- | :--- |
| `APP_ENV` | `production` |
| `APP_DEBUG` | `false` (never `true` on a live site: it shows secrets in error pages) |
| `APP_KEY` | output of `php artisan key:generate --show` (keep it the same across deploys) |
| `APP_URL` | `https://your-app.onrender.com` (your real address) |
| `APP_TIMEZONE` | `Asia/Kolkata` (already the default; sets bill dates and times to Indian time) |
| `DB_CONNECTION`, `DB_HOST`, `DB_PORT`, `DB_DATABASE`, `DB_USERNAME`, `DB_PASSWORD` | your MySQL details |
| `MYSQL_ATTR_SSL_CA` | path to the CA certificate if your MySQL provider requires SSL (e.g. Aiven) |
| `SESSION_SECURE_COOKIE` | `true` |
| `LOG_CHANNEL` | `stderr` (so logs appear in the host's log viewer) |
| `ADMIN_NAME`, `ADMIN_EMAIL`, `ADMIN_PASSWORD` | the owner's first login (password at least 8 characters). Used only while no admin exists; delete `ADMIN_PASSWORD` from the host after the first successful login |
| `SEED_DEMO_DATA` | `true` to load the sample categories and products once on the first deploy (no demo users, no fake shop details). It never comes back after it is removed |

Do **not** run `php artisan db:seed` on the live database: it creates the demo accounts with the password `password`.

#### Going live, step by step

1. Create a MySQL database and set all the variables above on the host, including `ADMIN_*` and `SEED_DEMO_DATA=true`.
2. Deploy. Open the site and log in with `ADMIN_EMAIL` / `ADMIN_PASSWORD`, then remove `ADMIN_PASSWORD` from the host.
3. Fill in **Settings** (shop name, address, phone) and **Bill Settings** (GSTIN, state, bill prefix, GST rate).
4. Create the staff logins under **Users**.
5. When the owner has tried everything, open **Settings → Remove Demo Data**, enter the admin password and type `DELETE`. All products, categories, bills and stock history are removed (users and settings stay) and bill numbers start again from 1.
6. Add the real categories and products.

With shell access the same can be done by hand: `php artisan app:create-admin` (asks for name, email, password) and `php artisan app:load-demo-data`.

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
