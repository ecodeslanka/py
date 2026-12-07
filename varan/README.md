# Varan.lk — Find Your Life Partner

A mobile-responsive matrimonial classifieds platform (PHP + MySQL):
members **register a free account**, publish a matrimonial ad through a
detailed application form, and each ad is given a **unique Ad No**. Every ad
is reviewed by an admin before it goes live, after which other members can
reach the advertiser directly by **phone call** or **WhatsApp** — no photos,
no public messaging inbox, just a clean classifieds-style workflow. Clean
URLs via `.htaccess` (no `.php` shown in the address bar), Select2 on every
dropdown, and CSS animations throughout.

## What's new — extended application form (v3)

- The ad form (member **Post Ad** and **Admin → Add / Edit Ad**) now follows the
  full Varan.lk application: Looking for (large Bride / Groom cards), Marital
  Status (Single, Divorced, Widowed, Widower/தபுதாரன், Single Mother, Single
  Father), Personal & Background (names, birth time & place, star + paatham,
  native district, community, addresses, languages), Education & Career
  (school, university, qualifications, workplace), Physical & Lifestyle
  (weight, blood group, diet, habits, health / hereditary / chronic disease),
  Partner Expectations, Parent & Family (father, mother and all four
  grandparents), **Brothers & Sisters with an "Add" button for each one**,
  Additional details, Horoscope chart + Panchangam tick boxes (Vakkiya /
  Thirukkanitha), Sevvai Dosham, Kiraha Pavam and a **Profile Photo**.
- Every field is defined once in `includes/profile-fields.php`; both forms,
  validation and both ad pages are built from that list. New answers are
  stored as JSON in `ads.profile_details`; the photo in `ads.profile_photo`
  (`uploads/photos/`). Both columns are added automatically on first load.
- Privacy: each field has `'show' => 'public' | 'members' | 'admin'`.
  Names, addresses, workplace, parents' / grandparents' / siblings' names are
  admin-only; photo, birth time & place, habits, health and income are for
  logged-in members. Admin review marks hidden fields with a lock icon.
- `config.php` is not in git (it holds the database password) — copy
  `config.example.php` to `config.php` and fill in your DB details.

## What's new in the Varan.lk edition

- **Rebranded** to Varan.lk with the red & gold logo (header, footer, admin,
  emails, favicon, Facebook creative). Ad numbers now look like `VRN-000123`
  (the prefix is `AD_NO_PREFIX` in `config.php`).
- **New "Mangalam" theme** — red & gold, fully mobile responsive, with
  Tamil-art animations: swaying mango-leaf thoranam, self-drawing kolam,
  flickering kuthuvilakku lamps, rotating lotus mandala, falling jasmine /
  marigold petals, floating Tamil words, an animated 5-step timeline,
  animated counters, FAQ accordion, safety tips and a contact section.
  All animation respects the visitor's "reduce motion" setting.
- **English / தமிழ் switch** (top bar & mobile menu). Translations live in
  `lang/ta.php` — add or edit any line; missing ones fall back to English.
- **Contact 075 532 5335** everywhere (top bar, footer, contact cards,
  bottom "Call" button, WhatsApp). Editable in **Admin → Site & Contact**.
- **Email address on registration** (required, unique) + login with NIC,
  mobile *or* email.
- **Email (SMTP) settings** — **Admin → Email (SMTP) Settings**: SMTP host /
  port / TLS-SSL / username / password, From & Reply-To, Gmail / Hostinger /
  Zoho / cPanel presets, a **Send Test Email** button, and automatic emails
  (welcome, ad approved / rejected, new ad & new member alerts to admin).
  Uses the bundled PHPMailer in `includes/lib/PHPMailer` — no Composer needed.
- **OTP & Verification** — **Admin → OTP & Verification**: switch on
  **SMS OTP** and/or **Email OTP** for registration (either, both or none),
  SMS OTP after posting an ad, code validity minutes and resend wait time.
- **Forgot password** (code by email, or SMS if email isn't available) and
  **Verify email** page for existing members.

### SMS (Dialog eSMS) — fixed to match "Dialog SMS API v1.7"
The old code called the wrong addresses (`esms.dialog.lk/api/v2/user/login`
and `/api/v2/sms`) and sent a `payment_method` field that isn't in the API,
so SMS/OTP could never work. It is now rewritten in `includes/sms.php`:
- Login `POST https://e-sms.dialog.lk/api/v1/login`, send `POST /api/v1/sms`
  with `Authorization: Bearer <token>`, status `POST /api/v1/sms/check-transaction`.
- Token cached for 12h and renewed automatically when it expires.
- Unique `transaction_id` for every SMS; numbers accepted as 07…, 7…, 94… or +94.
- After a wrong password, automatic logins pause 15 minutes (Dialog locks an
  account after 5 wrong passwords).
- Optional **URL Message Key (esmsqk)** method (section 7 of the PDF).
- Admin → SMS Gateway: **Test Connection** (shows wallet balance & masks),
  **Send Test SMS**, **Check by Transaction ID**, and an SMS log (OTP codes hidden).

### Database files
- `database/schema.sql` — complete structure (all tables & columns) + default
  settings. Works for a fresh install **and** upgrades an old Vivaham.lk database.
- `database/sample-data.sql` — optional demo content: 10 members, 16 ads
  (12 approved, 3 pending, 1 rejected), 6 success stories and ad views.
  Import it after `schema.sql`. All sample members log in with password
  **Sample@123** (e.g. `sivakumar.family@example.com`). The removal SQL is at
  the bottom of the file — run it before going live.

### Setting up email (2 minutes)
1. Admin → Email (SMTP) Settings → pick a preset (or type your host).
2. Enter the mailbox username + password (Gmail needs an *App Password*).
3. Fill "From Email" (e.g. `no-reply@varan.lk`), tick **Enable email sending**, Save.
4. Use **Send Test** to confirm, then Admin → OTP & Verification → turn on **Email OTP**.

### Upgrading an existing database
Nothing to run by hand — the new `users.email` columns, the wider OTP
column and the `site_settings` table are created automatically on the first
page load. (The same statements are at the bottom of `database/schema.sql`.)

## Requirements
- PHP 7.4+ (8.x recommended), with the `mysqli`, `fileinfo` and `gd`-free
  standard extensions (no special extensions needed beyond mysqli/fileinfo)
- MySQL / MariaDB
- Apache with `mod_rewrite` enabled and `AllowOverride All` set for the folder

## 1. Install
1. Copy the whole `varan` folder into your web root (e.g. `htdocs/varan`
   for XAMPP, or your domain's public folder for live hosting).
2. Create the database by importing `database/schema.sql`
   - phpMyAdmin: go to **Import** and select the file (it creates the
     `varan_matrimonial` database and the `users` / `ads` / `admin_users`
     tables for you), **or**
   - CLI: `mysql -u root -p < database/schema.sql`
3. Open `config.php` and update `DB_USER` / `DB_PASS` if your MySQL user/password
   differ from the defaults (`root` / empty password). `SITE_URL` is
   auto-detected — you shouldn't need to touch it (see Troubleshooting below).
4. Make sure your Apache vhost/`.htaccess` allows overrides:
   ```apache
   <Directory /var/www/html/varan>
       AllowOverride All
   </Directory>
   ```
   Then enable rewrite: `a2enmod rewrite && systemctl restart apache2`

## 2. Create your admin account
Visit **`/admin/setup`** once in your browser (e.g. `http://localhost/varan/admin/setup`).
Choose a username and password there — nothing is pre-set in the database, so this
is safe to leave in place (it automatically locks itself once one admin exists).
Afterwards, log in at **`/admin/login`**.

This admin account is completely separate from public member accounts —
admins manage/approve ads; members register through `/register`.

## 3. How it works (member side)
1. **Register** (`/register`) — On Behalf Of, First Name, Last Name, NIC
   (validated against Sri Lanka's old 9-digit+V/X and new 12-digit formats),
   Phone Number, Password. On success the member is **automatically logged
   in** and redirected to their **Ad Panel**.
2. **Ad Panel** (`/dashboard`) — lists the member's own ads with status
   (pending/approved/rejected) and a **Publish New Ad** button.
3. **Post an Ad** (`/post-ad`) — the full Ad Application Form: Looking
   For (Bride/Groom), Marital Status, Gender, Date of Birth, Caste,
   Ancestral Origin / Vamsavali, Zodiac Sign (Rasi) and Star (Nakshatram)
   — both with Tamil labels — Education, Career Designation, Height,
   Current Living Country/Place, Birth & Navamsam Horoscope uploads, a free
   Note field, and the Contact section (Receive Call / Receive WhatsApp,
   each with its own country-code selector and a "Same as above" shortcut
   for WhatsApp). Submitting creates the ad as `pending` and assigns it a
   unique **Ad No** (e.g. `VRN-000123`).
4. **Ad Submitted** (`/ad-submitted?id=`) — confirms the Ad No and shows an
   approval-progress tracker (Submitted → Under Review → Published).
5. Once an admin approves it, the ad appears on **`/ads`** (browse/filter)
   and at **`/view-ad?id=`**, where visitors can tap **Call Now** or
   **Connect on WhatsApp** — built from the exact contact method(s) the
   member enabled.

## 4. Folder structure
```
varan/
├── .htaccess                  Clean-URL rewriting + security rules
├── config.php                 DB connection, SITE_URL, contact info (edit this)
├── functions.php              NIC validation, auth, ad helpers, option lists
├── diagnostics.php            One-time setup self-check (delete after use)
├── index.php                  Home page
├── register.php                Member account registration (auto-login)
├── login.php / logout.php      Member login/logout
├── dashboard.php                Ad Panel — "My Ads" + Publish New Ad
├── post-ad.php                  The full Ad Application Form
├── ad-submitted.php             Post-submit confirmation + Ad No
├── ads.php                      Browse / filter approved ads
├── view-ad.php                  Single ad + Call/WhatsApp connect
├── includes/
│   ├── header.php               Shared header (auth-aware nav, Select2 CSS)
│   └── footer.php               Shared footer (jQuery + Select2 JS, contact info)
├── assets/
│   ├── css/style.css            Main stylesheet (Select2 theme, animations)
│   ├── js/main.js                Mobile menu, Select2 init, contact-field logic
│   └── vendor/                   Self-hosted jQuery, Select2, Font Awesome (no CDN)
├── uploads/
│   └── horoscopes/               Uploaded birth/navamsam horoscope files
├── database/schema.sql          users / ads / admin_users schema
└── admin/
    ├── setup.php                 One-time admin account creation
    ├── login.php / logout.php    Admin authentication
    ├── dashboard.php             Ad stats overview
    ├── ads.php                   List + approve/reject/delete ads
    ├── view-ad.php               Full ad + applicant (NIC) review
    ├── includes/                 Admin header/footer
    └── assets/                   Admin CSS/JS
```

## 5. Database schema
- **`users`** — member accounts: `on_behalf`, `first_name`, `last_name`,
  `nic` (unique), `phone`, `password` (bcrypt hash).
- **`ads`** — one row per published ad, linked to `users.id`, with every
  field from the Ad Application Form plus `ad_no`, `status`
  (pending/approved/rejected), and the call/WhatsApp contact columns.
- **`admin_users`** — separate staff accounts for the admin panel.

## 6. Customizing
- Support contact number/email: edit `SUPPORT_PHONE_DISPLAY`,
  `SUPPORT_PHONE_LOCAL`, `SUPPORT_PHONE_E164` and `SUPPORT_EMAIL` in
  `config.php` (currently `071 536 9888` / `Varan.lk@gmail.com`).
- Site name/tagline: `SITE_NAME` and `SITE_TAGLINE` in `config.php` — the
  tagline is appended to the `<title>` tag and meta description on every page.
- Option lists (marital status, ancestral origin, zodiac, star, education,
  career, countries) live as PHP functions in `functions.php` — edit them
  there and both the form and its server-side validation update together.
- Colors/branding: CSS variables at the top of `assets/css/style.css`.

## 7. Self-hosted assets (no CDN dependency)
jQuery, Select2 and Font Awesome are bundled directly in
`assets/vendor/` — nothing is loaded from an external CDN. This means the
site's styling and Select2 dropdowns work even if a visitor's network
blocks or slows down third-party CDN domains, and it removes one more
thing that can silently break after deployment.

`style.css` and `main.js` are also automatically **cache-busted**
(`?v=...` based on the file's last-modified time in `config.php`), so if
you edit those files later, visitors' browsers will always fetch the new
version instead of a stale cached copy.

## 8. Troubleshooting: site loads unstyled / links 404
If the site loads as plain unstyled text and clicking menu items gives a
404, it's almost always one of these two things:

1. **Wrong base URL for your install location.** `SITE_URL` is auto-detected
   in `config.php` by comparing the project folder to your server's
   `DOCUMENT_ROOT`, so it works whether installed at your domain root or in
   a sub-folder. Visit `/diagnostics.php` right after installing to see
   exactly what `SITE_URL` was detected as, and to test the CSS file and a
   clean URL directly.
2. **`mod_rewrite` isn't enabled, or `AllowOverride` is `None`.** Without
   both, `.htaccess` is ignored, so clean URLs like `/register` or `/ads`
   will 404 (only `/index.php` works). Enable it:
   ```bash
   a2enmod rewrite
   ```
   and make sure your Apache config has, for this folder:
   ```apache
   <Directory /path/to/varan>
       AllowOverride All
   </Directory>
   ```
   then restart Apache. On shared hosting this is normally on by default —
   if it still doesn't work, ask your host to confirm.

**`diagnostics.php`** checks all of this in one page — DB connection,
detected `SITE_URL`, whether `style.css`/`main.js` exist, whether
`uploads/` is writable, and direct test links. Delete it once everything
checks out.

## Security notes
- Both member and admin passwords are hashed with PHP's `password_hash()`
  (bcrypt); member and admin sessions are completely separate (`user_id` vs
  `admin_id`), so one can never be mistaken for the other.
- NIC numbers are validated (format + day-of-year range) but not their
  checksum digit — good enough to catch typos and junk input, not a
  substitute for real ID verification if you need that.
- `config.php` and `functions.php` are blocked from direct browser access
  via `.htaccess`.
- The `uploads/` folder (and its `horoscopes/` subfolder) blocks execution
  of any script files, and directory listing is disabled everywhere.
- All database queries use prepared statements.
