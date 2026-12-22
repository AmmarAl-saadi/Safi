# Safi (صافي) — Merchant Profit, Inventory & Treasury Suite

Bilingual (**Arabic RTL / English**) financial and inventory tracking system built with **Laravel** for merchants to track per-piece purchases, sales, net profit, expenses, treasury cashflow, and employee ledgers with **3-decimal JOD precision**.

**Live Interactive Demo (No Login Required):** https://ammaral-saadi.github.io/Portfolio/demos/safi  
**All Live Demos:** https://ammaral-saadi.github.io/Portfolio/demos

---

## Key Features
- **Per-Piece Profit Accounting:** Accurate cost-to-sale matching with settled-only P&L logic and loss/date safeguards.
- **3-Decimal Currency Precision:** Built specifically for Jordanian Dinar (`JOD`) accounting.
- **Treasury & Ledgers:** Tracks purchases, sales, pending balances, operating expenses, other income, and employee accounts.
- **Analytics & Reports:** Daily, monthly, and yearly reports with Chart.js visualizations and printable PDF exports.
- **Consistent Design System:** **Burgundy (`#66001F`) & Cream (`#FEFCEF`)** theme with `Plus Jakarta Sans` + `Cairo`.

## Tech Stack
- **Backend:** PHP 8.2+, Laravel, SQLite / MySQL
- **Frontend:** Blade, Tailwind CSS, Alpine.js, Chart.js, Vite
- **PDFs:** Chromium / DomPDF Arabic RTL report generation

## How to Run Locally

### Option 1 — Windows (1-Click, Silent)
1. Double-click **`START.bat`** — starts the server silently at `http://127.0.0.1:8000`.
2. Double-click **`STOP.bat`** to shut down cleanly.

### Option 2 — Manual CLI
```bash
composer install
npm install && npm run build
cp .env.example .env
php artisan key:generate
php artisan migrate --seed
php artisan serve --host=127.0.0.1 --port=8000
```

## Security Notes
- Set `APP_ENV=production`, `APP_DEBUG=false`, and strong `ADMIN_EMAIL` / `ADMIN_PASSWORD` values on live deployments.
- `.env` and SQLite databases are strictly excluded via `.gitignore`.

## Copyright
© **Ammar Al-Saadi**. All rights reserved.
