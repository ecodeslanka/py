# MyTask – Multi-Industry Booking SaaS (PHP + MySQL)

**Book • Manage • Stay on Track**

MyTask is a multi-tenant booking and business management platform built from the
*MyTask Complete SaaS Development Specification*. It ships with two industry
templates, **Salon** and **Photography**. Super Admins can add more industries
(clinics, tutors, spas…) with the built-in **Industry Template Builder**, and no code
changes.

It is written in plain **PHP 8.1+** and **MySQL 5.7+/MariaDB 10.4+** with no framework
and no Composer dependencies, so it runs on ordinary shared hosting (cPanel) as well
as on a VPS.

---

## Features

| Area | What's included |
|---|---|
| **Multi-tenancy** | Shared database with `tenant_id` on every business table. The tenant is resolved from the logged-in membership (never from the browser), or from a public slug or custom domain. Isolation is enforced in every query. |
| **Industry templates** | Versioned templates: modules, terminology, booking rules, form builder, workflow statuses and transitions, notification matrix and page defaults. Includes validation before publish, safe migration of existing tenants (customised settings are protected), rollback, preview and a "create test business" button. |
| **Booking engine** | Times stored in UTC and shown in the tenant's timezone. Staff skills, split shifts, breaks, leave and holidays, buffers, resources with capacity, lead time, booking horizon, multi-service, events and multi-day jobs, travel buffers and max events per day. Availability is re-checked at submit inside a locked transaction, so double booking can't happen. |
| **Salon** | Calendar, walk-ins and waitlist, check-in, rebooking prompt, treatment notes, offers, vouchers and promo codes, deposits, receipts and staff commission. |
| **Photography** | Enquiry pipeline, provisional date holds, quotation builder with revisions, customer accept/decline link (which turns into a booking awaiting deposit), team assignment, deliverables, milestones and staged payments. |
| **Customers** | Self-service booking. A secure manage link to reschedule or cancel within the policy window, a receipt, and messaging opt-out. Consent log, data export and anonymised deletion. |
| **Notifications** | Email (log, PHP mail or built-in SMTP), SMS (Notify.lk, Twilio, generic HTTP) and WhatsApp Cloud API. Per-tenant templates with placeholder validation, quiet hours, reminders, retries with backoff, idempotency keys, consent checks, plan quotas and delivery logs. |
| **Public pages** | `/business/{slug}` profile builder (sections, theme, SEO, social links, gallery), `/book/{slug}`, `/contact/{slug}` with configurable fields, a captcha and honeypot, `/reviews/{slug}`, and QR codes and share links. |
| **Reviews** | Booking-verified invitations (hashed single-use tokens), moderation with reasons, public replies and platform moderation. |
| **Roles** | Owner, Manager, Receptionist, Staff (own records only) and Accountant, plus per-user permission overrides. All checks are enforced on the server. |
| **SaaS billing** | Plans with limits, features and modules. Trials and monthly, annual or one-time licences. Setup fees and add-on invoices. Lifecycle runs Trial → Active → Renewal due → Grace → Past due → Read-only/Suspended. Data is never deleted. Bank-transfer reference submission and admin payment recording. |
| **Super Admin** | Platform dashboard (MRR, conversion, overdue), tenants, audited time-limited impersonation with a required reason, plans, invoices, coupons, encrypted integration credentials, default message templates, message logs, tutorials (English, Sinhala, Tamil), support tickets, platform staff roles and audit log. |
| **Reports** | Bookings, revenue, top services, staff performance and commission, sources, enquiry conversion, page analytics and notification delivery. CSV exports are protected against spreadsheet formula injection. |

## Requirements

* PHP **8.1+** with `pdo_mysql`, `mbstring`, `openssl`, `fileinfo`, `curl` (`gd` optional)
* MySQL **5.7+** or MariaDB **10.4+** (InnoDB, utf8mb4)
* Apache with `mod_rewrite` (the `.htaccess` files are included), or Nginx (see below)
* A cron job, or a web-cron service

## Installation

### Option A: web installer (shared hosting / cPanel)

1. Upload the contents of the `mytask/` folder to your hosting account.
   * **Recommended:** point the domain's document root at `mytask/public`.
   * If you can't change the document root, upload everything into `public_html/`.
     The root `.htaccess` forwards requests to `public/` and blocks the `app/`, `database/`,
     `storage/`, `cron/` and `lang/` folders.
2. Create a MySQL database and user in cPanel.
3. Open `https://your-domain/install.php`. Enter the database details, the site URL and the Super Admin
   account. Choose whether to load the demo businesses.
4. The installer writes `config.php` and `storage/installed.lock`. Delete `public/install.php` afterwards.
5. Make sure `storage/` is writable by PHP (`chmod -R 775 storage`).

### Option B: command line

```bash
cp config.example.php config.php
```

Edit `config.php`: database details, `app.url`, a long random `app.key` and `app.cron_key`. Then run:

```bash
php database/install.php --admin-email=you@example.com --admin-password='a-strong-password' --admin-name="Your Name"
```

Add `--no-demo` to skip the demo data, or `--fresh` to drop and recreate all tables (this destroys data).

### Local development

```bash
php -S localhost:8000 -t public public/router.php
```

## Scheduled jobs (required)

Run every 5 minutes:

```bash
*/5 * * * * php /path/to/mytask/cron/run.php >> /path/to/mytask/storage/logs/cron.log 2>&1
```

If your host has no cron, call `https://your-domain/cron?key=YOUR_CRON_KEY` from a web-cron service.

The job releases expired deposit holds, schedules reminders and payment-due messages, delivers
queued and retried notifications, and once a day runs the subscription lifecycle (trial
reminders, expiry → read-only, renewal invoices, grace periods) and cleanup.

## Demo accounts (when installed with demo data)

| Role | Login | Password |
|---|---|---|
| Super Admin | the email you gave the installer | the password you gave |
| Salon owner (Glow Beauty Salon) | `owner@glow.test` | `password` |
| Photography owner (Lens & Light Studio) | `owner@lens.test` | `password` |

Public demo pages are `/business/glow-salon`, `/book/glow-salon`, `/business/lens-light` and `/contact/lens-light`.
**Remove the demo businesses, or install with `--no-demo`, before going live.**

## Configuring messaging

Go to **Super Admin → Integrations**.

* All three channels start on the **log** driver: messages are written to `storage/logs/messages.log`, not sent.
* **Email:** use SMTP, for example your hosting mailbox, Amazon SES or Mailgun SMTP.
* **SMS:** Notify.lk (Sri Lanka), Twilio, or any HTTP JSON gateway.
* **WhatsApp:** Meta WhatsApp Business Cloud API (phone number ID and access token). Set the webhook
  URL shown on the page in your Meta app for delivery and read receipts. Business-initiated messages
  need an approved template name.

Secrets are encrypted at rest (AES-256-GCM) with `app.key`. **Don't change `app.key` after
setup**, or stored secrets can no longer be read.

## Nginx example

```nginx
root /var/www/mytask/public;
index index.php;
location / { try_files $uri $uri/ /index.php?$query_string; }
location ~ \.php$ { include fastcgi_params; fastcgi_pass unix:/run/php/php8.2-fpm.sock; fastcgi_param SCRIPT_FILENAME $document_root$fastcgi_script_name; }
location ~ /\. { deny all; }
```

## Project structure

```
mytask/
├── app/
│   ├── bootstrap.php        # autoload, session, security headers, error handling
│   ├── routes.php           # every URL → Controller@method
│   ├── core/                # helpers (DB, CSRF, i18n, money/time), auth & permissions, router
│   ├── services/            # booking engine, availability, pricing, notifications, subscriptions,
│   │                        # template provisioner, entitlements, reviews, quotations, media, pages
│   ├── controllers/         # public, business dashboard (/app), super admin (/admin)
│   └── views/               # layouts, public pages, app pages, admin pages
├── cron/run.php             # scheduler
├── database/schema.sql      # ~55 tables
├── database/Installer.php   # schema + seed (modules, templates, plans, message templates, tutorials, demo)
├── lang/                    # en / si / ta strings
├── public/                  # web root: index.php, assets, install.php
└── storage/                 # uploads (private, served through signed URLs), logs, cache
```

## Security notes

* CSRF tokens on every POST, prepared statements everywhere, output escaped with `e()`.
* Passwords are hashed with `password_hash`. Session cookies are HttpOnly and SameSite=Lax, and the session ID is regenerated at login.
* Rate limits on login, booking, contact forms and test messages. Captcha and honeypot on public forms.
* Uploads are checked by extension, MIME type and size, stored outside the web root, and private files are served through expiring signed URLs.
* Super Admin access to a tenant needs a reason, expires automatically, and every action is audited with the impersonator's ID.
* Subscription expiry never deletes data: the business becomes read-only, so owners can still export.

## Known limitations / next steps

* **Online card payments for customer bookings** are not wired to a gateway yet. Deposits and
  payments are recorded manually (cash, bank, card, online reference), and payment instructions and links
  appear on the booking page. The integration settings already store PayHere/Stripe credentials,
  ready for a hosted-checkout adapter.
* The SMS and WhatsApp adapters follow the providers' documented APIs but have only been tested with the
  log driver. Send a test from **Notifications → Send a test** after entering live credentials.
* Custom domains need DNS and SSL set up on your server or host. The app maps the domain to the tenant.
