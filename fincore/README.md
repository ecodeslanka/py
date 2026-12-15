# FINCORE – Microfinance & Loan Management Platform

FINCORE is a multi-tenant (SaaS) loan management system for Sri Lankan microfinance and lending companies. It is written in plain PHP 8 and MySQL/MariaDB. It does not need Composer or a framework.

Everyone uses **one central login**. Usernames are unique across the whole platform, and the server works out each user's company itself. The browser never chooses the company.

## Modules

| Area | What it covers |
|---|---|
| **Dashboard** | Customer, loan, approval, disbursement, collection, arrears, income and expense figures; collection, disbursement and portfolio-quality charts; branch and officer performance |
| **Customers (CRM)** | Sri Lankan NIC validation (old and new format, with date of birth and gender read from the number), duplicate checks, documents stored outside the web root, notes, guarantor history, SMS history |
| **Loan products** | Product builder with flat, reducing-balance and bullet interest; daily, weekly, fortnightly and monthly repayments; fees (upfront, financed or separate); penalties; settlement rules; allocation order; approval levels. Each change creates a new product version |
| **Centers & groups** | Center-based microfinance: centers (kendras) with a meeting day, time and officer; customer groups inside each center with group leaders; members registered straight into a center and group. **Center collection** loads a whole center with every member's installment pre-filled and posts all payments in one submit as a batch (safe against double submits), with printable meeting sheets and batch summaries |
| **Applications** | Eligibility checks, guarantors and collateral, a live schedule preview, multi-level approvals with approval limits, maker-checker, and return or request-info actions. **Custom loans**: choose *Custom loan – enter terms* instead of a product to set the interest method, rate, fees, penalty and guarantors for one customer |
| **Loans** | Disbursement that can't be posted twice; versioned repayment schedules; repayments that can't be posted twice, allocated in the product's order; receipts in English, Sinhala and Tamil; early settlement with future interest waived; rescheduling; write-off; reversals that need a second person to approve (nothing is ever deleted) ; **top-up loans** (a new loan settles the running loan on payout and only the balance is paid out, with product rules for instalments paid, % repaid and no arrears) |
| **Collections** | Due and collection sheet, the **FINCORE Field** phone app (see below), routes, end-of-day cash reconciliation, sync log |
| **Field app** | Installable phone app for field officers: offline sign-in, offline customer search, payments, visits and promises, whole-center collection, customer registration with GPS home location and photos, directions, call and WhatsApp, a map of nearby customers, Bluetooth receipt printing (80/58/48 mm), automatic once-only sync |
| **Recovery** | Arrears ageing bands and portfolio at risk, recovery cases, follow-ups, promises to pay (kept or broken detected automatically) |
| **Accounting** | Double-entry ledger. Every loan event posts journals automatically. Also expenses, transfers, manual journals, month closing, cashbook/ledger, trial balance, P&L, balance sheet, bank reconciliation, and a check that the loan sub-ledger matches the ledger |
| **Credit score & risk** | Every customer gets an internal credit score (0-100, grade A to E) from their repayment history: on-time instalments, late instalments, days overdue, loans repaid, write-offs and broken promises. Shown on the customer profile and on each application (with the factors behind it), and in three reports: *Customer credit score*, *Credit risk by band* and *High-risk watch list* |
| **Savings** | Customer savings accounts (turned on per company by the platform admin): automatic account on registration, numbering by company prefix, deposits, withdrawals and reversals with receipts in three languages, compulsory savings held back from loans (% or fixed, credited to the customer's account; Customer Savings Deposits liability), savings deposits with Bluetooth receipts in the Field app, two savings reports |
| **Reports** | 21 operational reports (including center portfolio, center collection batches, credit risk, top-up loans and savings). Each can be filtered by branch, officer and date, and exported to CSV (exports are permission-controlled and audited) |
| **Administration** | Branches, users (per-user permission overrides, branch access), roles and permissions, company settings, audit log, subscription, support |
| **SMS** | Dialog eSMS API v1.7 integration: login token cached for 12 hours, transaction IDs, campaign status checks, retries. Templates in English, Sinhala and Tamil; automatic messages; bulk sends |
| **Platform (super admin)** | Companies, plans with prices (setup fee, monthly fee, branches included, extra-branch fees), automatic monthly invoices emailed with bank details, setup invoice and sign-in details emailed to new companies, invoices (marking one paid extends the subscription), announcements, support tickets, approved read-only support access, platform audit, system health, **system updates by ZIP upload** with release notes ("What's new") shown to every user, **email (SMTP)** configuration, the **product website** |
| **Website** | Public product website at `/site` in English, Sinhala and Tamil with an account request form, managed from Platform → Website: requests, contact details, links, notices and screenshots |

Subscription states are enforced: **trial**, **active**, **payment_pending** (grace period), **expired** (read-only), **suspended** and **closed** (blocked).

## Requirements

* PHP 8.1+ with `pdo_mysql`, `mbstring`, `fileinfo`, `curl`, `zip` (system updates), `openssl` (SMTP over TLS)
* MySQL 8 or MariaDB 10.6+
* Apache (`public/.htaccess` included) or Nginx

## Install

Pick whichever way is easiest for you. All three give the same result.

### Option 1 — Setup wizard in the browser (easiest, no command line)

1. Upload the `fincore` folder to your server (for example with cPanel File Manager: upload `fincore.zip` and extract it).
2. Create an empty MySQL database and a database user in your hosting panel (cPanel → MySQL Databases), and give the user all privileges on it.
3. Point the website at the `fincore/public` folder. If your host can't do that, upload `fincore` into `public_html` as it is: the included `.htaccess` serves everything from `public/` and keeps the other folders hidden.
4. Open the site in your browser. It opens the **setup wizard** (`install.php`) automatically:
   * **Step 1:** server check, then enter the database host (usually `localhost`), name, user and password and press *Test connection*.
   * **Step 2:** choose the super admin username and password, tick **Install demo data** if you want three sample companies to try, and press *Install*.
   * **Step 3:** done. The wizard saves `config/config.local.php` for you. If the server can't write that file, it shows the text to paste into it. The wizard then locks itself.

![Setup wizard](docs/screenshots/setup-wizard.png)

### Option 2 — Import a ready-made database and edit the config file

1. Create the database in your hosting panel and open phpMyAdmin → **Import**, then choose one of:
   * `database/fincore_demo.sql`: everything plus three demo companies with customers, centers, loans and SMS history.
   * `database/fincore_empty.sql`: everything, no sample data.

   Both create the login **`superadmin` / `Admin@12345`**, and FINCORE makes you change that password at the first login.
2. Copy `config/config.local.example.php` to `config/config.local.php` and enter your database name, user and password.
3. Open the site and log in. Demo data dates are from the day the file was made; log in as `superadmin` and use **Demo data → Refresh all** to move them to today.

### Option 3 — Command line

```bash
mysql -u root -e "CREATE DATABASE fincore CHARACTER SET utf8mb4 COLLATE utf8mb4_unicode_ci;
  CREATE USER 'fincore'@'localhost' IDENTIFIED BY 'change-me';
  GRANT ALL ON fincore.* TO 'fincore'@'localhost';"
cp config/config.local.example.php config/config.local.php    # then edit the db settings
#   (or use environment variables: DB_HOST DB_NAME DB_USER DB_PASS FINCORE_ENV FINCORE_FORCE_HTTPS)
php database/install.php --super-user=superadmin --super-pass='Choose-A-Strong-Pass1'   # add --demo for sample data
```

### After installing

* `storage/` must be writable by the web server and must **not** be reachable from the web.
* Run the daily job once a day (penalties, arrears, reminders, overdue notices, subscription states, SMS retries). In cPanel → Cron Jobs:
  `30 5 * * * php /home/USER/fincore/cron/daily.php >> /home/USER/fincore/storage/logs/cron.log 2>&1`
* Set up SMS under **Platform settings & SMS** and email under **Email (SMTP)**.
* To reinstall, delete `storage/installed.lock` and use an empty database.

Local development:

```bash
php database/install.php --demo --super-pass=Super@12345
FINCORE_ENV=development php -S 127.0.0.1:8080 -t public
php tests/calculator_test.php      # calculation engine and NIC tests
```

### Demo companies and logins

The demo data has three companies, each with its own branches, staff, customers (valid NIC numbers and mobile numbers), loans with good, late, bad and settled payers, pending applications, recovery cases, expenses and sample SMS history:

| Company | What it shows | Logins |
|---|---|---|
| **Demo Micro Credit** (`DEMO`) | Mixed lender: 4 centers with groups plus personal, business and daily loans; Kurunegala and Kuliyapitiya | `demo.admin`, `demo.manager`, `demo.officer`, `demo.officer2`, `demo.credit`, `demo.collector`, `demo.recovery` (field app → pick a center → **Collect center**), `demo.cashier`, `demo.accountant`, `demo.auditor` (read only) |
| **Ruhunu Women's Microfinance** (`RUHUNU`) | Pure center-based weekly group lending to women; Matara and Galle; Sinhala interface | `ruhunu.admin`, `ruhunu.manager`, `ruhunu.officer`, `ruhunu.officer2`, `ruhunu.recovery`, `ruhunu.cashier` |
| **Lanka Business Credit** (`LANKA`) | Individual business, vehicle, gold and personal loans; Colombo, Gampaha and Jaffna; collection route | `lanka.admin`, `lanka.manager`, `lanka.officer`, `lanka.credit`, `lanka.collector`, `lanka.cashier`, `lanka.accountant` |

All demo users have the password `Demo@1234`. The platform admin is `superadmin` with the password given to the installer.

**Create, refresh or remove demo data** as super admin under **Platform → Demo data**, or from the command line:

```bash
php database/demo.php --list                    # companies, counts and logins
php database/demo.php                           # create any demo company that is missing
php database/demo.php --reset                   # rebuild all demo companies with dates relative to today
php database/demo.php --reset --company=RUHUNU  # just one
php database/demo.php --remove                  # delete the demo companies (real companies are never touched)
```

Each meeting's center payments are grouped into center collection batches, and today's instalments are left open so the cashier and field collection screens have work to show.

## FINCORE Field phone app

The phone app for field officers lives in **`/app`** (for example `https://yourdomain.lk/app/`, or its own subdomain, see *Domains* below). Staff open it in Chrome on the phone, sign in with their normal FINCORE username and password and press **Install app** to get a home-screen icon. Users need the *Field collection* or *Create customers* permission; platform admins cannot sign in to it.

- **Works without internet**: after the first sign-in on a phone, the officer can sign in offline (the password is checked against a protected copy kept on that phone). The customer list, loans, centers and today's collections are kept on the phone; search, payments, visits, promises, new customers, locations and photos are saved there and **sync automatically** when the signal comes back. Every entry carries its own id, so it is posted **once only**, even after a dropped connection or a second press of *Sync*. Failed entries show the reason with *Retry* or *Fix*.
- **Customer registration** at the customer's home: NIC check with date of birth and gender filled in and a duplicate warning, address, work, income, center and group, **GPS home location** (with accuracy), and **photos** (customer, NIC front and back) taken with the camera and shrunk on the phone.
- **Find the customer**: call, WhatsApp, **directions in Google Maps**, set or move the home pin, a **map** of the officer's customers with *Nearest* sorting.
- **Receipt printing**: with *Print receipt automatically* on (Sync → Receipt printer), a receipt prints as soon as a payment is saved, also offline, and one per member for a center collection. Text is printed in the printer's own font (ESC/POS) on **80 mm, 58 mm or 48 mm** thermal printers, in three text sizes. Printers: **Bluetooth** straight from the app (Bluetooth LE printers, Chrome on Android), the free **RawBT** app for classic-Bluetooth printers, or the phone's print screen (used by itself in Safari on iPhone/iPad and other browsers without Bluetooth: the print preview opens after each payment). *Print receipt* on a payment prints it again, with the official receipt number once synced. Company → Settings can switch automatic printing on for all phones; the receipt heading uses the company name, address, phone and receipt footer.
- **Updates itself**: after a new version is installed on the server, phones load it automatically (no update button).
- English, Sinhala and Tamil; Font Awesome icons; maps from OpenStreetMap (Leaflet, cached on the phone).
- The app talks to `index.php?r=mapi/...` with a device token (30 days, renewed while used; changing the password signs out all phones). Offline sign-in, GPS and the camera need **https**.
- In the office, a customer's profile shows the home location with *Directions*, and **Customers → Customer map** shows every customer with a location by branch or officer. A location can also be set by pasting a Google Maps link.

## Domains (website, system and app on their own subdomains)

Everything works on one address (website at `/site/`, phone app at `/app/`). To give each part its own name:

1. In cPanel (Domains / Subdomains) add for example `www.yourdomain.lk`, `system.yourdomain.lk` and `app.yourdomain.lk` and point the **document root of every one to the same `public` folder**.
2. Point the names to the server in DNS and turn on SSL for each.
3. As platform admin open **Platform → Domains**, type the three addresses and save.

FINCORE then shows the website on the website address, the phone app on the app address and the loan system on the system address; system pages opened on another address are sent to the system address, and the website's *Log in* buttons go there too.

## Custom loans (no product)

On **New loan application**, pick **★ Custom loan – enter terms (no product)** in the product list. A *Custom loan terms* card opens for the interest method (flat, reducing or bullet), rate per year or month, processing, document, service and insurance fees, how fees are collected, the late penalty, grace days, early settlement charge, guarantors required, and the reason for the custom terms. The repayment preview updates as you type.

The application is approved and disbursed like any other. The approver can lower the amount or term but not raise them. The terms are stored with the application (inside a hidden *Custom loan* product that does not appear on the products page), so schedules, receipts, penalties, reports and accounting all work as usual. Only roles with the permission **Create loans with custom terms** see the option: company admin, branch manager and loan officer by default (Roles & permissions).

## Product website

FINCORE comes with its own product website at **`/site`** (for example `https://app.example.lk/site/`). It is in English by default, with Sinhala and Tamil buttons at the top; `site/?lang=si` or `site/?lang=ta` opens it straight in that language. It is written for the lending companies you sell FINCORE accounts to: every feature in plain words with real screenshots, loan options, reports, security, the field app, a FAQ, and a **Get started** section with an account request form. Its **Log in** buttons go to the FINCORE login.

The super admin manages it under **Platform → Website**:

* **Requests**: account requests sent from the website form, with status and a private note; **Create company** opens the new-company form filled in from the request. New requests also appear on the platform dashboard and are emailed to the website email when SMTP is set up.
* **Settings & contact**: website on or off; *Show the website as the home page* (visitors who open the FINCORE address see the website first, staff press *Log in*); show or hide release notes (off by default); phone, WhatsApp, email, address and open hours (the Contact section appears when one is filled).
* **Notices**: news, updates, offers or important messages in English, Sinhala and Tamil (English is used where a translation is empty), with *show from / until* dates, an optional link and an optional bar at the top of the site.
* **Screenshots**: replace any built-in picture (the screen tour uses them), change captions, add new computer or phone screenshots (JPG, PNG or WEBP up to 5 MB), hide them, or put the original back.
* **Links**: extra links in the top menu, as a button on the first screen, or in the footer (Facebook, YouTube, price list, brochure ...).

The website text itself is in `public/site/assets/site.js`; the styles are in `public/site/assets/site.css`.

## User manual (Help)

Every user has a **User manual** in the menu, and a **?** button at the top of each page opens the chapter for that page (on a report it opens that report). The manual is in English, Sinhala and Tamil (it opens in the user's language; buttons at the top switch it) and explains each job step by step with screenshots: getting started, customers, centers and groups, loan products, applications and approval, custom loans, loans, payments and reversals, the field app and offline sync, recovery, accounting, **every report** (what it shows, the filters and how to read it), SMS and company administration. Staff only see chapters for the parts of the system their role can use. The platform admin also sees chapters on companies and plans, the website, updates and Cloudflare. There is a search box and a print button.

* Text: `app/Help/en.php`, `si.php`, `ta.php` (same keys; anything not translated falls back to English). Chapter layout and which page opens which section: `app/Help/chapters.php`.
* Screenshots: `public/assets/help/<lang>/<name>.webp`. Re-take them all from a running copy with the demo companies: `node tools/capture_help.js http://127.0.0.1:8080/` (needs Node with Playwright and PHP GD; `HELP_ONLY=pay,receipt` takes only some, `HELP_LANGS=si` one language).

## Cloudflare CDN and R2 storage

**Platform → Cloudflare CDN & R2** (super admin) connects FINCORE to Cloudflare R2:

1. In Cloudflare create two R2 buckets: a **public** one (connect a custom domain such as `cdn.example.lk`, or allow its r2.dev address) and a **private** one (no public access). Create an R2 API token with *Object Read & Write* and note the account ID, access key ID and secret.
2. Enter them on the page, **Save** and **Test connection** (writes, reads and deletes a small file in each bucket and checks the public address).
3. **Publish files** copies styles, scripts, icons, logos, website pictures and manual screenshots to the public bucket under a folder named after the version (`1.5.0/assets/...`), sets the bucket CORS rule so icon fonts load, then **Serve from Cloudflare** makes every page load them from there. After a FINCORE update pages automatically use the local files again until you publish the new version (the platform dashboard reminds you). **Use this server again** switches it off.
4. **Save new uploads in R2** sends new customer/loan documents to the private bucket and new website pictures to the public one. **Move to R2** / **Move back** move existing files in batches with a progress bar; each file is checked in R2 before the local copy is removed.
5. Documents in R2 stay private: after the usual permission check, staff are redirected to a signed link that works for 5 minutes, and every download is still recorded in the audit log.
6. Optional: a zone ID and an API token with *Cache Purge* enable **Clear Cloudflare cache**.

The secret key and API token are stored encrypted with a key kept in `storage/keys/secret.key` (created automatically): keep the `storage/` folder in your backups. Another S3-compatible storage can be used by filling in *Other S3 endpoint*.

## Centers and group collection

1. **Centers & groups → Centers → New center**: name, village, branch, field officer, meeting day and time. A first group (G1) is created automatically; add more groups on the center page.
2. Put customers into a center: choose the center and group on the customer form, or use **Add member** on the center page (search by customer number, NIC or mobile).
3. **Cashier**: Centers & groups → **Center collection** → pick the center (centers meeting today are highlighted). Every member's installment is pre-filled (arrears + this week's installment). Change any amount, untick absent members, and press **Post center collection**. Each member gets a normal receipt; all of them are grouped in one batch (CC-000001) with a printable summary for signatures.
4. **Field / recovery officer (FINCORE Field app)**: tap the center under today's meetings (or **Center**) → **Fill all due** → **Save all**. Enter the amounts at the meeting (works offline); they sync automatically and arrive as one center batch.
5. **Center meetings** lists today's meetings with expected vs collected amounts and a printable meeting sheet for each center.

## System updates (ZIP upload, super admin)

**Platform → System updates** installs a new FINCORE version from a ZIP package:

1. Upload the package. It is checked first: it must be newer than the installed version, may only contain application folders (`app/`, `public/`, `lang/`, `database/`, `cron/`, `config/`, `tools/`, `docs/`), never `storage/` or `config/config.local.php`, and no links or `../` paths.
2. Review the file list and release notes, then **Install**. FINCORE backs up every file it will replace, switches to maintenance mode (users see a short "being updated" page), copies the files, runs the database migrations with the new code and records the new version.
3. Every user sees a **What's new** banner with the release notes until they open or dismiss it. Company admins can also be emailed.
4. **Roll back files** restores the backed-up files if needed (database changes are kept, so take a database backup before installing).

Build a package from the source tree:

```bash
php tools/make_update.php --version=1.1.1 --title="Bug fixes" --notes="- Fixed X\n- Added Y" app/Controllers/LoanController.php lang/
php tools/make_update.php --version=1.2.0 --title="New features" --notes-file=notes.txt --since=v1.1.0   # files changed since a git tag
```

Options come before file paths. Database changes go in `database/migrations/NNN_name.sql` or `.php` (each runs once). Command-line alternatives: `php database/update.php package.zip`, `php database/update.php --rollback=<id>` and `php database/migrate.php`.

The web server needs write access to the application folders for web updates, and `upload_max_filesize` / `post_max_size` large enough for the package (`public/.htaccess` and `public/.user.ini` raise them to 64 MB). If the host ignores those files, copy the ZIP into `storage/updates/inbox/` (File Manager or FTP) and click **Check** next to it on the Updates page.

**Upgrading an existing 1.0.0 installation** (which has no updater yet): copy the new files over the old ones (keep `config/config.local.php` and `storage/`), then run `php database/migrate.php`. From 1.1.0 on, updates can be uploaded as ZIP files.

## Email (SMTP)

**Platform → Email (SMTP)**: host, port, security (STARTTLS 587 / SSL 465), username, password, sender address and name, plus a test send and a log of sent emails. Used for password-reset links, update notices and company notifications. Each company can set its own sender name and reply-to, or its own SMTP server, under **Administration → Email (SMTP)**. No external mail library is needed.

## SMS (Dialog eSMS)

**Each company has its own eSMS account.** New companies use their own account by default:

* The company admin enters the eSMS username, password and sender mask under **SMS & notifications → Gateway settings**, or
* the super admin sets it for them under **Tenants → (company) → SMS account**, with a *Send test* button. The tenants list shows which account each company uses and how many messages it sent this month.

The platform account (**Platform settings & SMS**, or `ESMS_USERNAME`, `ESMS_PASSWORD`, `ESMS_MASK`) can be shared with companies that choose *Use the platform account*. Switch off **Allow companies to send through this platform account** to make every company use its own account; companies without one then send nothing and their SMS log says why. Companies that existed before 1.2.0 keep using the platform account until you change them. Each company's login token is cached separately. FINCORE calls `/api/v1/login` only when it has no token or the token has expired, and logs in again automatically on error code 100.

## Security notes

* Passwords are hashed with `password_hash`. Logins are throttled per IP and username, and accounts lock after 5 failures. Optional TOTP two-factor authentication. The session ID is regenerated at login, and sessions time out after inactivity.
* All forms (and AJAX/JSON calls) carry CSRF tokens. All SQL uses prepared statements. All output is escaped.
* Every query is scoped to the user's company, and to their branches where relevant. A record from another company returns 404.
* Uploads are checked by MIME type and size against a whitelist, stored outside `public/` under random names (or in a private R2 bucket), and served only after a permission check.
* Cloudflare keys are encrypted at rest (libsodium) with a key file outside the database.
* Money is stored as `DECIMAL(15,2)` and calculated in integer cents, rounding half up.
* The audit trail can only be added to. Financial records are corrected by reversal, never edited or deleted.

## Structure

```
fincore/
  app/Core         framework pieces (DB, Auth, CSRF, Money, NIC, TOTP, Settings, ...)
  app/Services     LoanCalculator, LoanService, AccountingService, SmsService, TenantService, CenterService, DemoService, ...
  app/Controllers  one controller per module
  app/Views        PHP templates (Bootstrap 5, served locally from public/assets/vendor)
  database         schema.sql, install.php, migrate.php, demo.php (demo companies), migrations/, ready-made .sql files
  cron/daily.php   daily maintenance job
  lang/            en, si, ta
  public/          web root (index.php front controller, assets incl. assets/help manual screenshots, PWA manifest and service worker)
  public/site/     product website (index.php, assets/, img/ built-in screenshots, shot.php for uploaded ones, request.php for the account form)
  app/Help         user manual text (en, si, ta) and chapter layout
  storage/         documents, logs, cache, site (uploaded website pictures), keys (encryption key); not web-accessible
```

## Screenshots

![Center collection](docs/screenshots/center-collection.png)

![Dashboard](docs/screenshots/dashboard.png)
![Loan account](docs/screenshots/loan.png)
![FINCORE Field phone app](docs/screenshots/field-mobile.png)
