# Changelog

## 1.1.0

- **Centers & customer groups**: centers (kendras) with meeting day/time, officer and leader; groups inside centers with group leaders; customers assigned to a center and group from the customer form or the center page.
- **Center collection (cashier)**: load a whole center, each member's installment pre-filled, post every payment in one submit as a collection batch; resubmitting the same form never posts twice. Printable batch summary and center meeting sheet.
- **Field app center mode**: field and recovery officers choose a center and collect the whole center at the meeting, online or offline; synced receipts are grouped into a center batch.
- **Center meetings** page and two new reports: center portfolio and center collection batches.
- **System updates by ZIP upload** (super admin) with validation, automatic file backup, maintenance mode, database migrations, rollback, and a command-line installer and package builder.
- **What's new**: release notes banner and page for all users; release notes can be published and emailed to company admins.
- **Email (SMTP)** for the platform and per company, used for password-reset emails and update notices, with test send and email log.
- **Easy install**: browser setup wizard (`install.php`) that checks the server, tests the database connection, writes `config/config.local.php` and installs with or without demo data; ready-made `fincore_demo.sql` / `fincore_empty.sql` for phpMyAdmin import; `config/config.local.example.php`; top-level `.htaccess` for shared hosting.
- Database migrations (`database/migrations`, `php database/migrate.php`) and an application version shown in the sidebar.

## 1.0.0

- First release: multi-tenant loan management (customers, products, applications, loans, collections, recovery, accounting, reports, SMS, platform administration).
