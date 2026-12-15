# Yelo Marketing Management System (v2)

Stock, samples, loading and purchasing for Yelo Marketing (Pvt) Ltd.
Plain **PHP 8.1+ and MySQL / MariaDB**. No Composer, no build step. It runs on normal shared hosting (Hostinger, cPanel).

## What is inside

| Area | Screens |
|---|---|
| Masters | Branches, categories, items (codes per category, markups, reorder levels), pricing tools, plans, routes, employees (SR/DR codes), customers (CSV import), suppliers |
| Purchasing | Purchase orders (also from low stock), GRN against the supplier invoice (net must equal invoice total, attachment, landed cost), supplier returns, supplier payments with invoice allocation, supplier ledger |
| Stock | Batches (one per GRN line, FIFO issue, block/unblock, labels 38×25 mm), stock balance, item in/out log, price change log with approval, opening stock, stock adjustments |
| Samples | Sample templates, assign to customer (stock check), status updates with history, reverse, bulk remove (items return to the same batch) |
| Sales & loading | Sales orders (route or customer), order sheets (single, bulk, bulk add items), loading, stock out, unloading with tally check, print A4 sheets with signatures |
| Reports | 23 reports with filters, totals and CSV export (samples, stock, loading, purchasing, users) |
| Admin | Users, roles and permissions (`module.action`), audit log, settings, month lock, **System → Updates** (Super Admin) |

### Business rules the system enforces

- `loading = order + sample`. It is always calculated on the server. Saving is blocked when loading is more than the warehouse stock.
- Stock can never go below zero. Every stock change locks the rows (`SELECT … FOR UPDATE`) inside a transaction.
- Every quantity change is written to `item_movements`. Every price change is written to `item_price_logs`, with an alert above the limit set in Settings (10% by default).
- Unloading: for every item, `Unload + Damage + Remaining − Route balance = 0`. Good stock returns to the warehouse in the same batch; damaged stock goes to warehouse damaged.
- Each GRN gets a unique supplier invoice number. In the supplier ledger a GRN is a credit, and returns and payments are debits.
- Deletes, approvals and reversals are POST requests with a CSRF token. Reversals ask for a reason, and all of them are audited.
- Login locks for 15 minutes after 5 failed tries. Sessions time out after 30 minutes idle. Passwords need 8+ characters with a letter and a number, and must be changed at first login.

## Install (Hostinger / cPanel)

1. Create a MySQL database and a database user in hPanel → Databases.
2. Upload the contents of `yelo-mms/` to `public_html/` (or a sub-folder) with File Manager or FTP.
3. Open `https://your-domain/install/` and enter the database details, the company name and the **Super Admin** login.
4. The installer creates the tables, roles and settings and writes `config/config.php`, then locks itself.
5. Sign in. Check **Settings** (company details, prefixes, price alert %), then add masters.

Requirements: PHP 8.1 or newer with `pdo_mysql`, `zip`, `mbstring` and `fileinfo`; MySQL 5.7+ or MariaDB 10.4+.

Recommended: move `config/config.php` one folder **above** the web root and name it `yelo-config.php`. The app looks there first.

## Default roles

| Role | Can do |
|---|---|
| Super Admin | Everything, including System → Updates. Cannot be deleted; the last one cannot be disabled. |
| Admin | Everything except system updates |
| Manager | Approvals, reversals, reports, prices |
| Stock Keeper | GRN, batches, stock, loading, unloading |
| Data Entry | Masters, samples, sales orders, order sheets |
| Viewer | View only |

Permissions can be changed per role in **Roles & permissions**. Buttons a user is not allowed to use are hidden, and the server also refuses the action (403).

## Moving data from the old system

Log in as **Super Admin** → **System → Import old data**.

1. Give the old database details (from the old `connect.php`), **or** upload an export of the old database
   (phpMyAdmin → Export → Quick → SQL, `.sql` or `.sql.gz`). A file bigger than the upload limit can be put in
   `storage/import` with the hPanel File Manager and picked from the list. Database details are never saved.
2. Check the counts and notes, tick what to import. Tick **Delete the data in the new system first** to replace
   test data (users, roles, settings and branches are kept), type `DELETE`, confirm with your password.
3. The page runs the work in short steps (no time-out on big data) and shows the progress. Keep it open until
   it says Finished. If a step fails, press **Try again**: it goes on from where it stopped. A database backup is made first.

What comes across, with the same ids so every link stays the same:

- categories, plans, employees, routes, customers, suppliers;
- items, linked to their category (the old system stored the category code); items whose category is gone go under "Imported (no category)";
- item reference names: the old system typed them with the **FM-Gangani** font; they are changed to Unicode Sinhala, shown with the bundled Noto Sans Sinhala font
  (text the old database saved as `Â¾` instead of `¾` is repaired first);
- samples and their items; samples with customers, with the SO / SR / SH / Reason status, the On & Hold copies (`-SO&H`) and the status history;
- sales orders; old order sheets as completed history;
- stock balances as opening stock: warehouse (good and damaged) from the old `stock` table, and the routes from the order sheets still on the road.

**Reverse an import** (list of imports at the bottom of the page):

- **Undo** deletes exactly the rows that import added (and status updates made on them later). Data that was there before stays.
- **Restore** puts back the data tables (items, customers, samples, orders, stock …) from the backup made before that import.
  Use it to get back test data deleted by "delete first". Users, roles and settings are not touched.

Item reference names that were imported before 2.0.6 (still in FM letters) are listed on the same page with a button to change them to Sinhala.
In the item form, Sinhala can be typed directly, or typed with the FM keys and changed with the **FM → Sinhala** button.

Users are not imported (create them with new passwords). Copy the old `uploads` folder next to `index.php` to keep the item pictures.
Command line, same rules: `php tools/migrate_old.php --db=OLD_DB --user=USER --pass=PASS --dry-run` (then without `--dry-run`, add `--wipe` to delete first).

The FM → Unicode rules come from the MIT-licensed "sinhala-unicode" package by Ravindu Manoj; the Sinhala font is Noto Sans Sinhala (SIL Open Font License, `assets/fonts`).

## Updating

See [UPDATING.md](UPDATING.md). In short: a Super Admin uploads a ZIP in **System → Updates**, reviews the file list, confirms with their password, and the system backs up the files and database before applying. A rollback button is available.

## Security notes

- **The old system's `connect.php` contains the database password in plain text. Change that database password in hPanel now**, and do not upload the old files to the new site.
- `config/`, `storage/`, `app/`, `database/` and `tools/` are blocked from the web by `.htaccess`.
- Keep `debug` set to `false` in the config file on the live site.
- Take a database backup (System → Updates → Backups) before month-end work.

## Folder layout

```
index.php            front controller (index.php?r=module/action)
app/core             DB, Auth, permissions, migrator, updater, helpers
app/services         stock (FIFO), prices, supplier ledger, codes
app/controllers      one controller per module
app/views            screens, layouts, print layouts
assets/              CSS, JS, logo
database/migrations  SQL migrations (run by installer and by updates)
install/             first-time installer
storage/             logs, uploads, backups, update packages (not web-accessible)
tools/               command-line tools: make_update.php, migrate_old.php
```
