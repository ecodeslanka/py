# Laksiri Rajapaksha Korean – UBT Exam App

Modern, mobile-app style student portal + admin panel (PHP / MySQL).

## What's new
- **Branding & Theme** (Admin → Settings → Branding & Theme, `branding_settings.php`):
  academy name, app title, teacher name/photo, logo, contact number, WhatsApp, email,
  social links, theme colours (with presets + live phone preview), registration on/off,
  papers link and footer text. Stored in the `site_branding` table (created automatically).
- **Student login** (`exams.php`): split-screen on desktop, app layout on mobile.
- **Student registration** (`student_register.php`, old `stdreg2026.php` link redirects here).
- **Student home** (`exam_dashboard.php`): sidebar on desktop, bottom tab bar on mobile.
- All student pages now take name / contact / colours from the branding settings.
- Shared theme: `assets/ubt-theme.css`, helpers in `branding.php`.

## Database
Fresh install: import `database.sql` in phpMyAdmin. It creates all 32 tables plus sample data:
- Admin: **admin / Admin@123** (change it after first login)
- Student: test number **LR1001**, birthday **20000115**

## Install / upgrade
1. Upload all files to your hosting (replace the old ones).
2. Copy `config.local.example.php` to `config.local.php` and enter your database details
   (kept out of git on purpose).
3. Make sure `uploads/` is writable (logo / photo uploads go to `uploads/branding/`).
4. Log in to the admin panel → **Settings → Branding & Theme** and set the contact number etc.
