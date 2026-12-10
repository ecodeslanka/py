# FINCORE – Microfinance & Loan Management Platform

FINCORE is a multi-tenant (SaaS) loan management system for Sri Lankan microfinance and lending companies. It is written in plain PHP 8 and MySQL/MariaDB. It does not need Composer or a framework.

Everyone uses **one central login**. Usernames are unique across the whole platform, and the server works out each user's company itself. The browser never chooses the company.

## Modules

| Area | What it covers |
|---|---|
| **Dashboard** | Customer, loan, approval, disbursement, collection, arrears, income and expense figures; collection, disbursement and portfolio-quality charts; branch and officer performance |
| **Customers (CRM)** | Sri Lankan NIC validation (old and new format, with date of birth and gender read from the number), duplicate checks, documents stored outside the web root, notes, guarantor history, SMS history |
| **Loan products** | Product builder with flat, reducing-balance and bullet interest; daily, weekly, fortnightly and monthly repayments; fees (upfront, financed or separate); penalties; settlement rules; allocation order; approval levels. Each change creates a new product version |
| **Applications** | Eligibility checks, guarantors and collateral, a live schedule preview, multi-level approvals with approval limits, maker-checker, and return or request-info actions |
| **Loans** | Disbursement that can't be posted twice; versioned repayment schedules; repayments that can't be posted twice, allocated in the product's order; receipts in English, Sinhala and Tamil; early settlement with future interest waived; rescheduling; write-off; reversals that need a second person to approve (nothing is ever deleted) |
| **Collections** | Due and collection sheet, mobile field-collection app that works offline (PWA) and syncs safely, routes, end-of-day cash reconciliation, offline sync queue |
| **Recovery** | Arrears ageing bands and portfolio at risk, recovery cases, follow-ups, promises to pay (kept or broken detected automatically) |
| **Accounting** | Double-entry ledger. Every loan event posts journals automatically. Also expenses, transfers, manual journals, month closing, cashbook/ledger, trial balance, P&L, balance sheet, bank reconciliation, and a check that the loan sub-ledger matches the ledger |
| **Reports** | 13 operational reports. Each can be filtered by branch, officer and date, and exported to CSV (exports are permission-controlled and audited) |
| **Administration** | Branches, users (per-user permission overrides, branch access), roles and permissions, company settings, audit log, subscription, support |
| **SMS** | Dialog eSMS API v1.7 integration: login token cached for 12 hours, transaction IDs, campaign status checks, retries. Templates in English, Sinhala and Tamil; automatic messages; bulk sends |
| **Platform (super admin)** | Companies, plans, invoices (marking one paid extends the subscription), announcements, support tickets, approved read-only support access, platform audit, system health |

Subscription states are enforced: **trial**, **active**, **payment_pending** (grace period), **expired** (read-only), **suspended** and **closed** (blocked).

## Requirements

* PHP 8.1+ with `pdo_mysql`, `mbstring`, `fileinfo`, `curl`
* MySQL 8 or MariaDB 10.6+
* Apache (`public/.htaccess` included) or Nginx

## Install

```bash
# 1. Database
mysql -u root -e "CREATE DATABASE fincore CHARACTER SET utf8mb4 COLLATE utf8mb4_unicode_ci;
  CREATE USER 'fincore'@'localhost' IDENTIFIED BY 'change-me';
  GRANT ALL ON fincore.* TO 'fincore'@'localhost';"

# 2. Configuration: environment variables (preferred) or config/config.local.php
export DB_HOST=127.0.0.1 DB_NAME=fincore DB_USER=fincore DB_PASS=change-me
export FINCORE_ENV=production FINCORE_FORCE_HTTPS=1

# 3. Create tables, permissions, plans and the super admin (add --demo for sample data)
php database/install.php --super-user=superadmin --super-pass='Choose-A-Strong-Pass1'

# 4. Web server document root -> fincore/public
#    storage/ must be writable by the web server and must NOT be web-accessible.

# 5. Daily job (penalties, arrears, reminders, overdue notices, subscription states, SMS retries)
30 5 * * * php /var/www/fincore/cron/daily.php >> /var/www/fincore/storage/logs/cron.log 2>&1
```

Local development:

```bash
php database/install.php --demo --super-pass=Super@12345
FINCORE_ENV=development php -S 127.0.0.1:8080 -t public
php tests/calculator_test.php      # calculation engine and NIC tests
```

### Demo logins (`--demo`)

| User | Role |
|---|---|
| `superadmin` / password given to the installer | Platform super admin |
| `demo.admin` | Company admin |
| `demo.manager` | Branch manager |
| `demo.officer` | Loan officer |
| `demo.credit` | Credit / approval officer |
| `demo.collector` | Collection officer (try **Field collection** on a phone) |
| `demo.cashier` | Cashier |
| `demo.accountant` | Accountant |
| `demo.auditor` | Auditor (read only) |

All demo company users have the password `Demo@1234`.

## SMS (Dialog eSMS)

Enter the platform account under **Platform settings & SMS**, or set `ESMS_USERNAME`, `ESMS_PASSWORD` and `ESMS_MASK`. A company can use its own eSMS account under **SMS & notifications → Gateway settings**. FINCORE calls `/api/v1/login` only when it has no token or the token has expired, and logs in again automatically on error code 100.

## Security notes

* Passwords are hashed with `password_hash`. Logins are throttled per IP and username, and accounts lock after 5 failures. Optional TOTP two-factor authentication. The session ID is regenerated at login, and sessions time out after inactivity.
* All forms (and AJAX/JSON calls) carry CSRF tokens. All SQL uses prepared statements. All output is escaped.
* Every query is scoped to the user's company, and to their branches where relevant. A record from another company returns 404.
* Uploads are checked by MIME type and size against a whitelist, stored outside `public/` under random names, and streamed only after a permission check.
* Money is stored as `DECIMAL(15,2)` and calculated in integer cents, rounding half up.
* The audit trail can only be added to. Financial records are corrected by reversal, never edited or deleted.

## Structure

```
fincore/
  app/Core         framework pieces (DB, Auth, CSRF, Money, NIC, TOTP, Settings, ...)
  app/Services     LoanCalculator, LoanService, AccountingService, SmsService, TenantService
  app/Controllers  one controller per module
  app/Views        PHP templates (Bootstrap 5, served locally from public/assets/vendor)
  database         schema.sql, install.php, demo_seed.php
  cron/daily.php   daily maintenance job
  lang/            en, si, ta
  public/          web root (index.php front controller, assets, PWA manifest and service worker)
  storage/         documents, logs, cache (not web-accessible)
```

## Screenshots

![Dashboard](docs/screenshots/dashboard.png)
![Loan account](docs/screenshots/loan.png)
![Field collection (mobile)](docs/screenshots/field-mobile.png)
