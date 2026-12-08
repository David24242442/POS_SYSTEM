# Zyra POS — Angular 19 + Laravel 11 + Dual-DB Sync (MySQL Client ⇄ PostgreSQL Central)

A full-stack, offline-resilient Point of Sale & ERP platform inspired by **Zyra POS**, engineered with **Angular 19** (Standalone + Signals) on the frontend, **Laravel 11** (PHP 8.3) on the backend, **MySQL 8** as the fast local branch/client database, and **PostgreSQL 16** as the consolidated central HQ database.

---

## Architecture Overview

```mermaid
flowchart LR
    UI["Angular 19 Web & Touch POS<br/>(Light & Warm-Black Dark Theme)"] -->|REST API /api/v1| API["Laravel 11 API<br/>(PHP 8.3 + Sanctum)"]
    API -->|Fast Local Writes<br/>+ Transactional Outbox| MYSQL[("MySQL 8<br/>Client / Branch DB<br/>(mysql_client)")]
    MYSQL -->|Scheduled Push Batch<br/>SHA-256 Checksums + UUIDs| WORKER["Laravel Sync Engine<br/>pos:sync (every minute)"]
    WORKER -->|Idempotent Upsert<br/>+ Conflict Resolver| PG[("PostgreSQL 16<br/>Central HQ DB<br/>(pgsql_central)")]
    PG -->|Incremental Delta Pull<br/>via sync_checkpoints| WORKER
    WORKER --> MYSQL
```

### Dual-Database Design
1. **Client / Branch Edge Database (`mysql_client` — MySQL 8.0)**
   - Handles all real-time POS billing, stock deduction, atomic refund reversal, shift cash drawer reconciliation, floor units, customers/Khata ledger, and hash-chained audit logs.
   - Every write atomically enqueues an event into `sync_outbox` with a `UUID` (`event_uuid`), canonical payload, and `SHA-256` `payload_hash`.
   - Keeps selling smoothly even if the central PostgreSQL server is temporarily unreachable, with exponential backoff retries (`30s, 120s, 300s, 900s, 3600s`).

2. **Central / HQ Consolidated Database (`pgsql_central` — PostgreSQL 16)**
   - Stores multi-branch consolidated tables (`central_branches`, `central_products`, `central_customers`, `central_sales`, `central_stock_movements`, `central_expenses`, `central_audit_logs`) using native `UUID`, `JSONB`, and `TIMESTAMPTZ`.
   - Tracks every push/pull batch in `central_sync_batches` and logs deterministic conflict resolutions in `central_sync_conflicts` (`append_only_merge` for sales/stock/audit, version/timestamp LWW for master catalog).

---

## Core Modules

- **Owner's Control Room (`/dashboard`)**: Today's sales, expected cash drawer, Khata receivables, 7-day revenue bar chart, low-stock & batch expiry alerts, and live MySQL ⇄ PostgreSQL sync summary.
- **POS Terminal (`/pos`)**: Barcode/SKU scanning, category pills, variant picker, touch-friendly cart, discounts & tax, customer loyalty/wallet/Khata checkout, multi-tender methods, and dual-format **80mm Thermal / A4 Receipt** modal.
- **Adaptive Floor Terminal (`/floor`)**: Live floor plan with per-unit timers and status pills that automatically adapts to your vertical (Tables for Restaurant, Chairs for Salon, Counters for Pharmacy, Lanes for Retail).
- **Inventory & Variant Matrix (`/inventory`)**: Barcode, batch & expiry tracking, atomic stock movement ledger (zero count drift on refunds), and a **Cartesian Variant Matrix Builder** (Colour × Size auto-generating SKUs).
- **Customers & Khata Ledger (`/customers`)**: Store wallets, loyalty points, membership tiers, and Khata credit receivables with payment recording.
- **Sync Hub (`/sync`)**: Live connection health for `mysql_client` and `pgsql_central`, Outbox Queue viewer, PostgreSQL Sync Batch log with checksums, and manual Push / Pull / Bidirectional triggers.
- **Reports & Audit Chain (`/reports`)**: Gross/Net Profit & Margin analytics, payment breakdown, top products, and a **SHA-256 hash-chained tamper-evident audit trail** with one-click integrity verification.
- **Zyra Command (`Ctrl+K`)**: Built-in local deterministic AI operator running directly on your MySQL data with **$0 API cost**, supporting **English and Roman Urdu** (e.g., `aaj ki sales dikhao`, `business health`, `low stock`, `khata balances`, `sync status`, `add expense 25 Packaging`).
- **Theme & Colors (`/settings`)**: Preserves the Zyra/Zyrax warm-minimalist light (`#f5f5f7` / `#ffffff`) and warm-black dark (`#0f0f0d` / `#1a1917` / `#f0ede8`) design system with 4 dynamic brand presets (`emerald-market`, `classic-blue`, `gold-ledger`, `ruby-retail`).

---

## Quick Start on Windows (One-Click — No Docker Required)

Just run **`deploy-windows.bat`** (double-click it or run it in Command Prompt) on any Windows machine with PHP 8.3+ (XAMPP/Laragon), Composer, Node.js 20+, MySQL 8, and PostgreSQL 16:

```bat
deploy-windows.bat
```

Or fully unattended with XAMPP defaults (`root`/blank MySQL + `postgres`/`postgres` PostgreSQL):
```bat
deploy-windows.bat -y
```

**What `deploy-windows.bat` automates automatically:**
1. **System inspection & fallback profile** — detects Windows version/build, 64-bit (`x64`) vs 32-bit (`x86`), and RAM; automatically picks latest versions (`Node 22`, `PHP 8.3`, `MySQL 8`, `PostgreSQL 16`) on modern 64-bit Windows and switches to compatible fallback builds (`Node 20 x86/x64`, `PHP 8.2`, `MariaDB`, `PostgreSQL 14`, lower memory & smaller sync batches) on older or low-RAM PCs.
2. **Internet detection & app auto-update** — checks live internet connectivity; when online, pulls the latest release from GitHub automatically (`git pull --ff-only`) and falls back gracefully to offline mode when disconnected.
3. **Auto-downloads missing runtimes & databases** — automatically installs missing Node.js, PHP, Composer, MySQL/MariaDB, and PostgreSQL via `winget` (with direct MSI / `composer.phar` / XAMPP fallbacks) and refreshes `PATH` in place.
4. **Auto-enables PHP extensions** — automatically uncomments `pdo_mysql`, `pdo_pgsql`, `pgsql`, `mbstring`, `openssl`, `zip`, `fileinfo`, `intl`, `gd`, `curl` in your active `php.ini`.
5. **Starts databases & creates schemas** — starts MySQL and PostgreSQL services (or XAMPP `mysqld`), creates `zyra_pos_client` (MySQL) and `zyra_pos_central` (PostgreSQL), writes `backend\.env`, and runs `pos:migrate --seed` (falling back to local MySQL-only mode with outbox queuing if central PostgreSQL is offline).
6. **Launches everything** — starts the Laravel 11 API (port `8000`), MySQL ⇄ PostgreSQL Sync Worker, and Angular 19 Frontend (port `4200`), and opens your browser automatically.

---

## Quick Start (Docker — Optional)

```bash
docker compose up --build
```

This starts:
- **Angular 19 Frontend**: `http://localhost:4200`
- **Laravel 11 API**: `http://localhost:8000/api/v1`
- **MySQL 8 (Client DB)**: `localhost:3306` (`zyra_pos_client`)
- **PostgreSQL 16 (Central DB)**: `localhost:5432` (`zyra_pos_central`)
- **Laravel Sync Worker**: automatically runs `php artisan pos:sync --direction=both` every minute.

Default demo credentials:
- **Owner**: `owner@zyrapos.local` / `password123` (Manager PIN: `1234`)
- **Cashier**: `cashier@zyrapos.local` / `password123`

---

## Manual Local Setup

### 1. Backend (Laravel 11)
```bash
cd backend
cp .env.example .env
composer install
php artisan key:generate
php artisan pos:migrate --seed
php artisan serve --port=8000
```

Run manual sync anytime:
```bash
php artisan pos:sync --direction=both
```

### 2. Frontend (Angular 19)
```bash
cd frontend
npm install
npm start
```
Open `http://localhost:4200`.
