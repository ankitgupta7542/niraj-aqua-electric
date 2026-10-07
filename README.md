# Niraj Aqua Electric — Store Inventory Management System

A production-ready, internal inventory management and price register application tailored for a retail electrical and household equipment store selling wires & cables, LED lights & bulbs, switches, MCBs, fans, water purifiers / RO systems, spare parts, plumbing items, and electrical tools.

---

## 1. Key Highlights & Business Rules

- **Price Reference for Bargaining**: Instantly view the normal counter **Selling Price** and the lowest acceptable **Minimum Price** (bargaining floor) during customer negotiations.
- **Strict Role-Based Security**:
  - **Admin / Owner**: Complete control. Manages products, categories, stock, user accounts, and views confidential financial metrics (Purchase Price, Unit Margins, Potential Profits, Total Stock Value).
  - **Storekeeper / Staff**: Restricted mode. Super-fast product lookup, image verification, selling and bargaining price checks, and live stock tracking. Purchase prices and sensitive margins are strictly hidden across all screens, network responses, and DOM elements. Restricted admin URLs are blocked at the middleware/policy level.
- **Universal Forgiving Search**: Staff don't need to navigate or memorize categories. A global search bar matches across product names, SKUs, brands, models, and partial terms (e.g., `polycab 1.5 red`, `philips 9w`, `kent ro`).
- **Audit-Logged Stock Adjustments**: Every stock increase, decrease, or manual audit adjustment requires a reason and is recorded in `stock_histories` and `activity_logs` with a timestamp and staff ID.
- **No Unnecessary Bloat**: Built cleanly without complex ERP/POS/e-commerce baggage (no shopping carts, payment gateways, online checkouts, or complex invoicing).

---

## 2. Default Demo Credentials

| Role | Email | Password | Allowed Capabilities |
| :--- | :--- | :--- | :--- |
| **Owner / Admin** | `admin@store.com` | `password` | Full CRUD, Purchase Price, Users, Settings, Activity Audit |
| **Storekeeper** | `storekeeper@store.com` | `password` | Product Search, View Price & Bargaining Floor, Stock Levels |

*(A quick credential auto-fill button is available on the login page for convenience during testing).*

---

## 3. Technology Stack

- **Framework**: Laravel 13+
- **PHP**: PHP 8.5+
- **Database**: MySQL 8.0+
- **Frontend / Styling**: Blade templates, Tailwind CSS v4, Vite
- **Storage**: Laravel Public Filesystem (`storage/app/public/products` linked to `public/storage`)
- **Testing**: PHPUnit / Laravel Test Suite (32 tests covering Auth, Authorization, Products, Stock, and Acceptance Workflows)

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

6. **Create Public Storage Symlink**:
   ```bash
   php artisan storage:link
   ```

7. **Run Database Migrations and Seeders**:
   ```bash
   php artisan migrate:fresh --seed
   ```
   *This seeds the store database with 11 electrical/RO categories, 21 realistic products with prices, stock levels, and generated product mock photos.*

8. **Start Local Development Server**:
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

All 32 tests (142 assertions) verify:
- Authentication & Session security
- Storekeeper restrictions (403 on admin routes)
- Purchase price invisibility for storekeepers
- Product CRUD & Form Request validation
- Stock adjustments & stock movement history
- Acceptance workflow end-to-end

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

### Product Photos Backup
Archive the storage public directory containing product images:
- **Folder Path**: `storage/app/public/products`
- Simply include this folder in your scheduled file backup.

---

## 7. Production Deployment Checklist

1. Set `.env` to production:
   ```env
   APP_ENV=production
   APP_DEBUG=false
   APP_URL=https://your-shop-domain.com
   ```
2. Optimize configuration, routes, and views:
   ```bash
   php artisan config:cache
   php artisan route:cache
   php artisan view:cache
   ```
3. Run database migrations:
   ```bash
   php artisan migrate --force
   ```
4. Build assets for production:
   ```bash
   npm run build
   ```
5. Ensure directory permissions:
   - `storage` and `bootstrap/cache` must be writable by the web server process (e.g. `www-data` or `IUSR`).

---

## 8. License

Internal Private Inventory System built for Niraj Aqua Electric. All rights reserved.
