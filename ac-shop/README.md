# AC Shop Cloud — AC Shop Management System as a SaaS (PHP + MySQL)

Many shops on one installation. Each shop signs up on its own, gets a free trial, and has its own
data, users, settings, logo and SMS gateway. A **Super Admin** (the platform owner) manages every shop:
trial days, expiry dates, paid/suspended status, and can open any shop to help its owner.
Works like a mobile app on phones (installable PWA, bottom tab bar, bottom-sheet popups, pull to refresh).

Clean URLs — no `.php` in the address bar (`/invoices/view/5`, `/items`, `/reports/profit` …).

## Install (XAMPP / WAMP / cPanel)
1. Copy the `ac-shop` folder into `htdocs` (or `public_html`).
2. Open `config.php` and set your MySQL details (XAMPP default: user `root`, empty password).
3. Open `http://localhost/ac-shop/` — the database and all tables are created automatically.
   4. Sign in as the super admin: **superadmin / super123** — change the password under *My Account*.
5. Set the default trial days and your support mobile / e-mail under *Platform Settings*.
6. Share the sign-up link `https://your-domain/ac-shop/register` with shops.

### Demo data (try every feature)
Load a complete fictional AC shop — AC units, spare parts with low-stock alerts, GRNs, suppliers,
customers, invoices, quotations, jobs, AC services, a warranty claim, expenses and petty cash:

- **Super admin → Overview → Demo shop → Load demo data** (Reset / Delete / show a *Try the demo* button on the sign-in page), or
- on the server: `php tools/demo.php` (add `--login` to show the demo button on the sign-in page).

| Login | Username | Password |
|---|---|---|
| Demo shop admin | `demo` | `demo123` |
| Demo shop staff (Cashier role) | `kasun` | `kasun123` |
| Super admin | `superadmin` | `super123` |

Resetting deletes the demo shop and creates it again from scratch.

### Upgrading from the single-shop version
Copy the new files over the old ones (keep your `config.php` and `uploads/`) and open the site.
The existing data becomes **shop #1** (status *Active*, no expiry) — nothing is lost, its users keep
their logins and old bill links (`/b/<code>`) keep working. A super admin account
**superadmin / super123** is created; sign in with it and change the password.

Requirements: PHP 8.0+, MySQL 5.7+/MariaDB 10.3+, Apache with `mod_rewrite` and `AllowOverride All`
(XAMPP has this on by default). The `uploads/` folder must be writable.

Nginx: add `location / { try_files $uri $uri/ /index.php?$query_string; }` and deny `/app`, `/pages`, `/tools`, `/backups`, `config.php`.
The MySQL user needs permission to create tables (shops are created on sign-up).
Quick test without Apache: `php -S localhost:8000 index.php`.

## SaaS features
- **Sign up** (`/register`): shop name, mobile, e-mail, owner name, username, password → the shop is created
  with its own tables and starts a free trial (length set in *Platform Settings*). Can be switched off.
- **Super Admin** (`/super`): overview (shops, on trial, paid, expired, expiring in 7 days), shop list with
  search and filters, and per shop:
  - change **trial days** (expiry = registration date + days), or set any **expiry date** / *never expires*
  - quick **+7 / +14 / +30 / +90 days / +1 year**, or add / remove any number of days (optionally mark as paid)
  - status **Trial / Active (paid) / Suspended**, plan name, max users, private notes
  - **Open shop** — work inside a shop as its admin, then *Back to Super Admin*
  - reset a shop user's password, enable/disable users, delete a shop with all its data
  - history of every change (also in *Activity Log*)
- When a trial or subscription ends (or the shop is suspended) its users see a renewal page with your
  WhatsApp / phone / e-mail buttons; all other pages are locked until you extend it. Data is kept.
- Shops see a "Free trial · N days left" strip and a *Subscription* page.
- User names are unique across the whole platform; sign in with user name or the owner's e-mail.

### How shop data is separated
Platform tables: `tenants`, `users` (with `tenant_id`), `platform_settings`, `tenant_log`.
Every shop has its own copy of the shop tables named `t<shopId>_…` (e.g. `t7_invoices`), created
automatically. All queries go through `TenantPDO` (app/bootstrap.php), which points the shop tables to the
signed-in shop's copy, so one shop can never see another shop's data. Uploads go to `uploads/t<shopId>/`.
Works on normal shared hosting (one database, no extra privileges beyond creating tables).

## Mobile app
- Add to home screen / *Install app* (menu) — runs full-screen with its own icon (PWA: `manifest.webmanifest`, `sw.js`).
  Service worker needs HTTPS (or localhost). Only CSS/JS/icons are cached; shop data never is.
- Bottom tab bar with a centre + button, slide-out menu (swipe from the left edge), sticky top bar,
  bottom-sheet popups, tables that turn into cards, loading bar, pull-to-refresh in the installed app,
  offline page, safe-area support for notched phones.

## User manual (Sinhala / English)
`/manual` (menu → *User Manual / උපදෙස්*, and a link on the sign-in page). Opens in **Sinhala by default**;
tap *English* to switch — the choice is remembered on the device. Has a table of contents and search.
Staff see only the parts they can use; the super admin also sees the Super Admin guide.
Every section has screenshots from the demo shop (`assets/manual/*.webp`).

The text lives in one place, `app/manual_data.php`, and is used by both the in-app manual and the printed
**PDF manual** `docs/AC-Shop-User-Manual.pdf` (A4, Sinhala and English side by side, with screenshots). The in-app
manual shows a *PDF manual* download button when that file is on the server.

Powered by **ECODES IT SOLUTIONS** — https://ecodes.lk

## Modules
- Shop settings: name, address, email, landline, mobile 1/2, WhatsApp, website, tagline, logo, invoice footer (bold/underline) or footer image
- Users: admin / staff, add / edit / delete
- Warranty types: name, description, count + days/weeks/months/years
- Items: code, name, description, cost, selling price, multiple warranties, AC service plan (auto “every N months × count” or manual), opening stock with serial numbers, stock in/out, inventory log
- Invoices & quotations (popup editor): pick items in a popup — the item's warranties (several) and service plan are added automatically and can be changed per line (edit period, remove, add another type or a custom warranty; generate or edit services); add/select customers and add payments in popups; added items are listed on the invoice with Edit / Remove, item-wise and invoice discount (amount or %), multiple payments (cash, card, bank transfer, cheque + remarks), create/select customer inside the invoice, print with logo, convert quotation → invoice, SMS
- Installation date on each invoice (same day / another date / not installed yet) — AC services are counted from it; change it on the invoice page or from AC Services → Waiting for installation, and upcoming services are recalculated (completed ones kept)
- AC services: today / overdue / upcoming, bulk SMS reminders, mark done, manual service setup
- Warranty claims and warranty check by serial no / invoice no / mobile
- Reports: invoice, profit (by invoice or item), payments, outstanding, stock value — CSV export
- Item types (Air Conditioner, Spare Parts, Service + custom) and units (pcs, m + custom, decimals per unit); one item list filtered by type; **service items** sell on invoices without stock
- **GRN / purchases**: receive stock from suppliers (create a supplier inside the GRN), serial numbers, unit cost (updates item cost), discount, pay now or later; delete reverses stock
- **Suppliers**: maintenance, balance payable, ledger (opening, GRNs, payments, running balance), payments against a GRN or on account
- **Inventory log** with source document (GRN + supplier / invoice + customer), unit cost, units, item-type and movement filters, per-item history
- **Jobs**: customer + third-party company, technician, location, due date, job items (stock + service); create invoice / quotation from a job in the same editor ("From job" button too); billed jobs leave the active list; status chips and filters; job expenses and profit
- **Service / maintenance agreements**: customer + AC units (model, serial, location, qty, regular and chemical visits per year with rates), live annual total, automatic visit schedule (editable), printable agreement (schedule of equipment, visit plan, terms, customer declaration, signatures), visits marked done with technician, move / cancel, one-click invoice for the annual total, renew for the next period, auto-expire; due visits on the dashboard, bell, notifications and calendar; texts and default rates in *Shop Settings → Maintenance agreements*
- **Smart calendar**: jobs, AC services and installations (incl. planned installation dates) by month with day agenda, technician filter, awaiting-installation list
- **Accounts**: profit & loss (sales, COGS, expenses by category, net profit), cash flow, receivables / payables, cash book; **expenses** with categories (link to job / third party); **petty cash** top-ups, spending and running balance
- **FIFO stock batches**: every GRN / stock in / opening stock is a batch with its own unit cost (and optional new selling price); invoices, stock out and count decreases consume the oldest batch first (serial numbers from their own batch); invoice line cost = real cost of the batches used, so profit and COGS are exact; editing / deleting an invoice returns stock to the same batches; old stock keeps its old selling price until it is sold out (setting); batch list on each item, **Reports → Stock batches (FIFO)** with age and CSV, FIFO stock value in reports, Accounts and Spare Parts; existing stock is converted to batches from the newest GRNs when upgrading; item cost / selling price are synced automatically to the oldest batch in stock; items list shows batch rows; stock out previews and logs the batches used
- **Spare Parts section**: its own menu and list (stock value, low / out-of-stock counts, alert qty, sold in 30 days, last GRN), *New spare part*, bulk *Set alert qty* — the same items, stock, GRN and inventory log as *Items & Stock*; choose which item types appear there in *Item Types*
- **Low-stock alerts**: *Alert qty* per item (or a shop default in Shop Settings); dashboard bar + list, bell count and Notifications, warning on the item page, **Reports → Low stock / Re-order** with suggested order qty, last supplier and CSV export
- **Invoice & quotation types**: invoices — Unit + Service (NEW AIR CONDITION INVOICE), Unit Only (AIR CONDITION SUPPLY INVOICE), Service Only (SERVICE INVOICE), Repair (REPAIR INVOICE); quotations — New AC, Supply Only, Repair, Cleaning / Service with *valid for N days*. Each type has its own printed title and terms (filled from your warranty years, editable per bill and in *Shop Settings → Invoice & quotation types*); type filters on the lists; quotations convert to the matching invoice type
- **Warranty quick options** in the item window: *Compressor*, *Unit*, *PCB / Inverter* (one tap on/off, periods from your Warranty types) + *Custom*
- **Dashboard**: greeting banner with today's sales and quick actions, *Needs attention* tiles, 8 key figures with trends (sales vs yesterday / last month, received, owed, FIFO gross profit and net, expenses, FIFO stock value, supplier payables — staff see services and jobs instead), 7/14/30-day sales vs received chart with tooltips, today's agenda (services + agreement visits), top items / customers, month at a glance (payment status donut, methods), jobs by status, low stock, claims
- **Printing (v7.4)**: every document prints in **A4** or on an **80 / 58 mm thermal** printer; *Settings → Printing* picks the default size, one button or both (A4 + 80mm), and the A4 style per document — **Modern** (estimate layout, bundled Inter font), **Classic** or **Compact**; brand colour, signature label, receipt footer; print pages have a **← Back** button; job cards, GRNs and third-party receipts print too
- **Third-party outstanding (v7.4)**: companies with billed / outstanding / oldest unpaid; receive one payment for many invoices (select all or some) with a **% or fixed deduction** (WHT / commission) shared by balance, oldest invoice paid first, live preview, part payments, receipts (A4 / 80mm), delete puts balances back; deductions are kept out of "received" totals
- **User roles (v7.4)**: *Users → Roles & permissions* — per page View / Add / Edit / Delete and special buttons (payments, convert, SMS, stock adjust, profit); ready-made Manager, Cashier, Technician, Store keeper roles; menu items and buttons hidden and URLs blocked on the server; staff without a role keep classic rights
- Notifications bell, dashboard
- SMS: Dialog eSMS (both methods from Dialog SMS API v1.7), plus Notify.lk / Text.lk / custom HTTP gateways, editable templates, log
- Bill / quotation links: every invoice and quotation gets a private link (`/b/<code>`) the customer opens without logging in; `{link}` in SMS templates

## System update (Super Admin → System Update)
Upload the new version's `.zip` (the full `ac-shop-saas.zip` or the smaller `ac-shop-update.zip`) and tap **Install update**.
The current files and the whole database are backed up to `backups/` first, the zip is checked (must be an AC Shop package, not older than
the installed `APP_VERSION` unless *Allow installing an older version* is ticked), files are copied and every shop database is migrated.
`config.php`, `uploads/` and `backups/` are never touched. Backups can be downloaded or deleted on the same page.
The package includes `.user.ini` / `.htaccess` settings for 64 MB uploads; if your host ignores them, raise `upload_max_filesize` and `post_max_size`.
When releasing, bump `APP_VERSION` in `app/bootstrap.php`.

## Dialog eSMS setup (SMS Settings)
**Option A — URL message key (simplest):** log in to https://e-sms.dialog.lk → *URL Message Key* → generate key → paste it, choose your mask, enable SMS.
If you can't see the URL Message Key section, ask Dialog eSMS admin to enable "Send SMS via GET".
**Option B — API:** enter your eSMS username and password. The system logs in, keeps the 12-hour token and logs in again automatically when it expires. Use *Test login & balance* to check. (5 wrong passwords lock the account.)

Set **Public web address** (e.g. `https://www.yourshop.lk/ac-shop`) so the links in SMS open for customers. Links built from `localhost` only work inside your network.

Shop staff users cannot open settings, users, SMS settings, profit/stock reports, or delete records.

### Font licence
`assets/fonts/inter-*.woff2` is the Inter typeface (c) The Inter Project Authors, SIL Open Font License 1.1.
