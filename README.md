# Safi (صافي) — Executive Merchant Profit, Inventory & Treasury Platform

[![Zero-Login Interactive Demo](https://img.shields.io/badge/Interactive%20Demo-Try%20Without%20Login-10B981?style=for-the-badge)](https://ammaral-saadi.github.io/Portfolio/demos/safi)
[![Portfolio Case Study](https://img.shields.io/badge/Architecture-Case%20Study-0F172A?style=for-the-badge)](https://ammaral-saadi.github.io/Portfolio/projects/safi-merchant-profit-treasury)
[![Laravel](https://img.shields.io/badge/Laravel-13.x-FF2D20?style=for-the-badge&logo=laravel&logoColor=white)](https://laravel.com)
[![PHP](https://img.shields.io/badge/PHP-8.3+-777BB4?style=for-the-badge&logo=php&logoColor=white)](https://php.net)
[![PHPUnit](https://img.shields.io/badge/Tests-PHPUnit%20Suite-0EA5E9?style=for-the-badge)](https://phpunit.de)

> **Try Online Instantly (No Sign-In Required):** [https://ammaral-saadi.github.io/Portfolio/demos/safi](https://ammaral-saadi.github.io/Portfolio/demos/safi)  
> **Architecture Case Study:** [https://ammaral-saadi.github.io/Portfolio/projects/safi-merchant-profit-treasury](https://ammaral-saadi.github.io/Portfolio/projects/safi-merchant-profit-treasury)

> **Track what you buy, what you sell, and what you actually keep.**  
> **تتبّع ما تشتري، ما تبيع، وما تبقيه في جيبك حقاً.**

**Safi** is an Arabic-first RTL financial operations platform engineered for merchants and entrepreneurs to track per-piece inventory lifecycles, counterparties (suppliers & customers), treasury cashflow, employee accounts, operating expenses, and precise daily/monthly/yearly net profit reports in **Jordanian Dinars (`JOD`, 3-decimal fils accuracy)**.

---

## Core Accounting Invariants

- **Per-Piece Lifecycle (`1:1`):** Every purchased unit links to at most one sale (`sales.purchase_id` unique constraint). Reversing a sale cleanly returns the piece to stock.
- **Settled-Only P&L Accuracy:** Only transactions marked `done` flow into Gross Profit and Net Profit (`Gross Profit + Other Income - Total Expenses`); unsettled `pending` orders are tracked separately.
- **Referential & Chronological Guards:** Prevents deleting purchases with active sales or counterparties with linked transactions, blocks sales dated before purchase dates, and flags below-cost loss transactions clearly in the UI.
- **Zero-CDN Analytics & Arabic PDFs:** Local npm-bundled Chart.js dashboards + DomPDF/Ar-PHP print-ready Arabic reports.

## Quick Start

```bash
git clone https://github.com/AmmarAl-saadi/Safi.git
cd Safi
composer install
npm install
cp .env.example .env
php artisan key:generate
php artisan migrate:fresh --seed
npm run build
php artisan serve
```

Open `http://127.0.0.1:8000/login` (local seeded demo credentials: `admin@safi.test` / `password`).

### Run Automated Test Suite & Code Style Checks
```bash
php artisan test
./vendor/bin/pint --test
```

---

## License & Copyright

**Copyright © 2026 Ammar Al-Saadi.** All rights reserved. See [LICENSE](./LICENSE).  
[Portfolio & Live Demos](https://ammaral-saadi.github.io/Portfolio) · [LinkedIn](https://www.linkedin.com/in/ammar-al-saadi) · [GitHub](https://github.com/AmmarAl-saadi) · ammar.bzns@outlook.com
