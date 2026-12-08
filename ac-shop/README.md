# AC Shop Management System (PHP + MySQL)

Clean URLs — no `.php` in the address bar (`/invoices/view/5`, `/items`, `/reports/profit` …).

## Install (XAMPP / WAMP / cPanel)
1. Copy the `ac-shop` folder into `htdocs` (or `public_html`).
2. Open `config.php` and set your MySQL details (XAMPP default: user `root`, empty password).
3. Open `http://localhost/ac-shop/` — the database and all tables are created automatically.
   (Or import `database.sql` in phpMyAdmin first if you prefer.)
4. Sign in with **admin / admin123** and change the password under *My Account*.

Requirements: PHP 8.0+, MySQL 5.7+/MariaDB 10.3+, Apache with `mod_rewrite` and `AllowOverride All`
(XAMPP has this on by default). The `uploads/` folder must be writable.

Nginx: add `location / { try_files $uri $uri/ /index.php?$query_string; }` and deny `/app`, `/pages`, `config.php`.
Quick test without Apache: `php -S localhost:8000 index.php`.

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
- Notifications bell, dashboard
- SMS: Dialog eSMS (both methods from Dialog SMS API v1.7), plus Notify.lk / Text.lk / custom HTTP gateways, editable templates, log
- Bill / quotation links: every invoice and quotation gets a private link (`/b/<code>`) the customer opens without logging in; `{link}` in SMS templates

## Dialog eSMS setup (SMS Settings)
**Option A — URL message key (simplest):** log in to https://e-sms.dialog.lk → *URL Message Key* → generate key → paste it, choose your mask, enable SMS.
If you can't see the URL Message Key section, ask Dialog eSMS admin to enable "Send SMS via GET".
**Option B — API:** enter your eSMS username and password. The system logs in, keeps the 12-hour token and logs in again automatically when it expires. Use *Test login & balance* to check. (5 wrong passwords lock the account.)

Set **Public web address** (e.g. `https://www.yourshop.lk/ac-shop`) so the links in SMS open for customers. Links built from `localhost` only work inside your network.

Staff users cannot open settings, users, SMS settings, profit/stock reports, or delete records.
