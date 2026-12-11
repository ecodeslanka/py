# TailorMate — Tailor Shop Management SaaS

Multi-shop, multi-branch tailor shop management platform (PHP + MySQL).
Powered by **ECODES IT SOLUTIONS** — https://ecodes.lk · 0769778608

## Features

- **SaaS platform (Superadmin):** shops (tenants), trial / active-until / unlimited access, subscription payment records, support login into any shop, login slides, client logos, training videos, backups, audit log, **zip system updates with rollback**.
- **Shops:** branches, staff (with or without login), roles and fine-grained permissions, designations (tailor / cutter).
- **Invoices (6 types):** SO Sales Order, SUB Sub Order, FF First Fit-on, RO Rentout, RM Ready Made, MAT Material. Measurements, linked materials, discounts, advances, payments and reversals, cancellations, printing / PDF, optional SMS.
- **Production:** per-item status flow with full history, tailor / cutter assignment and rates.
- **Inventory:** branch stock for materials and ready-made items, a movement ledger, receipts, adjustments and transfers. Overselling is blocked.
- **Rentals:** calendar and overlap checks (reserved bookings may overlap; stitched or delivered bookings block the dates), plus deposit and NIC custody tracking.
- **Accounts:** staff work settlements, expenses.
- **Reports:** daily summary (from payments), invoice search and rentout search, each exportable to Excel (.xlsx).
- **SMS:** Dialog eSMS integration. The password is stored encrypted.
- **Interface:** fully responsive for mobile, tablet and desktop. Tables turn into cards on phones. Compact, readable typography.

## Requirements

- PHP 8.1 or newer, with these extensions: pdo_mysql, zip, sodium, mbstring, fileinfo. curl (for SMS) and gd are recommended.
- MySQL 5.7+ or MariaDB 10.3+.
- Apache or LiteSpeed (Hostinger shared hosting works). No Composer, SSH or cron is required.

## Install (Hostinger or any cPanel / hPanel host)

1. In hPanel, open **Databases → MySQL Databases** and create a database and a user. Note the name, user and password.
2. Upload the contents of the `tailormate` folder (or the full zip) to `public_html` or to a subdomain folder, then extract it.
3. Open `https://your-domain/install/` in a browser.
4. The installer checks the server. Enter the database details, the site URL and the superadmin account. You can also create the first shop, with or without sample data.
5. Sign in. You may delete the `install/` folder afterwards; it locks itself either way.

The installer writes `config/config.php`, which holds the database credentials and the encryption key. Back this file up and keep it private.

Private folders (`app`, `config`, `storage`, `database`, `tools`) are blocked from the web by `.htaccess` files.

## Updating the system (zip updates)

### For the developer: build an update package

```bash
php tools/build_update.php 1.1.0 --min=1.0.0 --notes="Added X; Fixed Y"
```

This sets `version.json` to 1.1.0 and creates `dist/tailormate-update-1.1.0.zip`, which contains `update.json` and `files/...`.

- `--since=<git tag or commit>`: package only the files changed since that point. Deleted files go into `delete.txt`.
- `--full`: build a complete package for new installs.

Database changes go into a new file in `database/migrations/` (for example `002_add_something.sql`). Each migration runs exactly once.

### For the platform owner: install an update

1. Sign in as superadmin and open **Platform → System Updates**.
2. **Upload & check** the zip. It is validated: version, minimum version, PHP version and every file path. `config/` and `storage/` can never be overwritten.
3. Review the version, notes and file count, then click **Install update**.
4. Changed files and the database are backed up automatically (see **Backups**). Shops see a short maintenance notice while files are copied and migrations run.
5. If anything fails, the files are restored automatically.
6. **Roll back** restores the files of the latest update. Database changes are kept; to undo them too, import the `db-before-…sql` backup in phpMyAdmin.

## Technical notes

- The specification mentions Laravel. TailorMate uses a lightweight custom PHP MVC (no framework, no Composer) for three reasons: it runs on basic shared hosting, it installs with a web installer, and it can update itself safely from a zip file through the browser. The spec's business rules are implemented in full: tenant isolation, permissions, idempotent saves, transactions with row locks, and a no-oversell stock ledger.
- Timezone: Asia/Colombo by default (set in `config/config.php`).
- Routing: `index.php?r=controller/action`, so no URL rewriting is needed.
- Code layout: `app/core` holds the framework, `app/services` the business logic, `app/controllers` and `app/views` the pages, `database/migrations` the schema.
