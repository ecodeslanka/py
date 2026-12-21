# QuickPOS Cloud – mobile SaaS POS (PHP + MySQL)

A cloud POS that runs as an installable mobile app (PWA) on any Android phone or iPhone.
Shops register themselves, verify their mobile number by SMS OTP (Dialog eSMS), and bill by scanning barcodes with the phone camera. Bills still work without internet and sync later.

## Features

| Area | What it does |
|---|---|
| **Register / login** | Shop name, address, mobile, password + re-password → 6-digit OTP by SMS (Dialog eSMS) → verified on first use, then normal login. Forgot password by OTP. |
| **Items** | Item code / barcode (scan with camera or auto-generate), item name, **Sinhala name**, category, unit, cost price, selling (label) price, **our price**, reorder level, **opening qty**. |
| **Batches** | Each different price set (cost / label / our price) is a batch. Sales use FIFO by batch, so profit uses the real cost. When an item has stock at two prices the cashier picks the price. |
| **Stock log** | Every movement is logged with IN / OUT, balance and description: Opening, GRN, Sale, Void, Return, Adjust +/-, Damage, Expired, Own use. Stock log report by item, type and date. |
| **GRN** | Scan items to receive stock; new prices automatically create a new batch and update item prices. Unknown barcode → create the item right there. Suppliers + supplier invoice no. |
| **Price change** | Scan → change price; history of every price change. |
| **Billing** | Camera scanner on top (continuous, beep + vibrate, torch), also works with USB/Bluetooth keyboard scanners. +/− qty, tap qty for weights, edit price (with permission), bill discount (amount or %), hold / recall bills. |
| **Payments** | Multiple payments in one bill: Cash, Card, Bank, QR / LankaQR, Credit. Quick cash buttons, change calculation, credit to customer. |
| **Customers** | Create in the bill (even offline), credit balance, receive payments, bill history. |
| **Offline** | App opens without internet (service worker). Items and customers are stored on the phone; offline bills are queued and synced automatically (safe re-sync, no duplicates). |
| **Printing** | Receipt drawn as an image → Sinhala prints correctly on any ESC/POS thermal printer. **58 mm / 80 mm**. Modes: Bluetooth direct (Chrome Android, BLE), RawBT app (classic Bluetooth / USB), system print. Auto print, copies, cut, share receipt image. |
| **Reports** | Dashboard, sales (payment types, daily, top items, cashier), **profit** (revenue − cost − expenses = net profit, daily, by item), stock balance & valuation, low stock, stock log, bill history with reprint / void. |
| **Expenses** | Expenses tab with categories, date range, totals by category (used in the profit report). |
| **Users** | Staff users with permissions (billing, discount, void, items, price change, GRN, stock adjust, customers, expenses, reports, profit/cost, settings, users) + quick roles. Cost prices are hidden from users without profit/GRN rights. |
| **Settings** | Shop name, address, receipt header/footer, currency, bill prefix, paper size, Sinhala printing, allow negative stock. |

## Super admin panel (platform owner)

Open **`https://your-domain/admin`**.

**Default login: username `admin`, password `admin123`.** On the first login the panel forces you to set a new password (min 8 characters) before anything else is shown.

- **Dashboard:** total / active / not verified / suspended / expiring / expired shops, platform sales today and this month, new sign-ups chart, SMS sent this month.
- **Shops:** search and filter all shops, see users, items, sales and last activity per shop.
- **Per shop:** activate or suspend (suspending logs every user out), plan (trial, basic, standard, premium, lifetime), expiry date with +1 month / +1 year buttons, mark mobile as verified, private admin note, reset the owner's password (optionally sent by SMS), delete the shop and all its data (you must type the shop name).
- Suspended shops and shops past their expiry date cannot log in or use the app; they see "contact support".
- **SMS:** current Dialog eSMS mode, send a test SMS, SMS log with the gateway's reply.
- **Admins:** add more super admins (each must change their password at first login), disable admins.
- **Activity:** every admin action and failed login is logged with IP. Logins are locked for 15 minutes after 8 failures from one IP.

**Already installed an older version?** Run `database/upgrade_superadmin.sql` once in phpMyAdmin to add the panel.

URLs never show `.php` (`/api/items/list`, `/` …); requests to `x.php` are redirected.

## Install (shared hosting / cPanel / VPS with Apache)

1. Upload the `quickpos` folder contents to `public_html` (or a sub folder, e.g. `public_html/pos`).
2. Create a MySQL database and import `database/schema.sql` (phpMyAdmin → Import).
3. Copy `config.local.sample.php` to `config.local.php` and fill in the database and Dialog eSMS details.
4. Enable **HTTPS** (required for the camera, Bluetooth and installing the app).
5. Open the site on the phone → *Add to Home screen / Install app*.

Requirements: PHP 8.0+ with `pdo_mysql`, `curl`, `mbstring`; MySQL 5.7+ / MariaDB 10.3+; Apache with `mod_rewrite` (`AllowOverride All`).

### Nginx
```nginx
location ~ ^/(app|database)/ { deny all; }
location ~ ^/config(\.local)?\.php$ { deny all; }
location /api/ { rewrite ^/api/(.*)$ /api.php?_r=$1 last; }
location / { try_files $uri $uri/ $uri.php?$args; }
if ($request_uri ~ ^/(.*)\.php(\?|$)) { return 301 /$1; }   # hide .php
```
(`/api.php` itself must still be passed to PHP-FPM by your normal `location ~ \.php$` block.)

## Dialog eSMS (OTP)

Uses the Dialog 3rd Party SMS API v1.7:
- `mode => 'api'`: `POST /api/v1/login` (token cached in the DB for its 12 h lifetime, refreshed on error 100) and `POST /api/v1/sms` with a unique `transaction_id` per message.
- `mode => 'url'`: `GET /api/v1/message-via-url/create/url-campaign?esmsqk=…` (needs the URL Message Key enabled by Dialog).
- `mode => 'off'` + `debug => true`: no SMS; the OTP is shown in the app (development only).

OTPs are hashed, valid 5 minutes, max 5 tries, 60 s resend wait, max 6 per hour per number. All SMS attempts are logged in `sms_log` (OTP digits masked).

## Printing tips
- **Bluetooth (direct)** works in Chrome on Android with BLE thermal printers. Press *Printer settings → Search & connect* once.
- Many cheap printers are **classic Bluetooth** only: install the free **RawBT** app, pair the printer there, and choose *RawBT app* mode.
- Broken prints → set chunk 100 and delay 20 in printer settings.

## Project layout
```
index.php            app shell (loads the mobile app)
admin.php            super admin panel  (/admin)
api.php              single API entry  (/api/<group>/<action>)
app/core.php         DB, auth tokens, permissions, helpers
app/sms.php          Dialog eSMS client
app/stock.php        batch stock engine + stock log
app/routes/*.php     auth, items, grn, sales, customers+expenses, settings+users, sync, reports
assets/js/*.js       UI: lib, offline store, scanner, printer, app router, pages/*
sw.js, manifest.json PWA (offline + install)
database/schema.sql  MySQL schema
```

To publish to Google Play later, wrap the HTTPS site as a Trusted Web Activity (e.g. with Bubblewrap / PWABuilder) — no code changes needed.
