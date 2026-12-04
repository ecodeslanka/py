# Tuition Cloud – Tuition Class Manager SaaS (PHP + MySQL)

A tuition class management web app. It uses a desktop layout with a sidebar on large screens, and on phones it looks and works like a mobile app, with a bottom navigation bar. You can install it on Android and iPhone (PWA).
URLs never show `.php` (`/students`, `/classes`, `/reports`, ...).

## SaaS: super admin, institutes, users and roles
- **Super admin** (`/super`): creates institutes, each with its own admin login. From here you can also **open** an institute to manage it, **edit** it, **deactivate or activate** it, or **delete** it (you must type its name to confirm). Deactivating an institute signs out all of its users and turns off its public card links. Platform name and tagline are in *Platform settings*.
- Each institute's data is completely separate: students, classes, payments, settings, SMS and logs.
- **Users & roles** (inside each institute, `/users`): the default roles are **Admin, Cashier, Teacher, Coordinator and Student**. Every role has its own permissions, each one ticked separately. They cover every page, every **report tab**, and buttons such as create, edit, delete, collect payment, remove attendance, send SMS, export and print. Buttons a user is not allowed to use are hidden, and the server returns 403 if they try anyway. You can add your own roles. Users can be **deactivated**, which stops them logging in straight away.
- **Audit log** (`/audit`): a separate report of everything that happens: created, edited, deleted, payments, attendance, logins and failed logins, SMS, prints and exports. Each entry has a full description and a table of field changes (old → new). Filter by date, user, action, item or text. It shows KPIs, activity per day and the most active users, and can be exported to CSV. Institute admins see their own institute; the super admin sees everything.

## Features
- **Grades, Subjects, Teachers**: name only, with add / edit / delete.
- **Classes**: name, teacher, grade and subject. You can pick one with a Select2 box, or type a new name to create it on the spot. Each class has a monthly fee and three commissions (**teacher**, **institute**, **coordinator**), each set as a **% rate or a fixed amount**. A class can have **many optional schedules** (day, start, end, description).
- **Students**: name and mobile are required. You can also add address, WhatsApp (with a "same as mobile" option), birthday, parent name/mobile and an optional **custom ID**. Assign **many classes**, each with a **Full / Half / Free card / Custom** fee and a join month.
  Student IDs are numbers that start from **1** (no `001`).
- **Admission fee** (turn it on in Settings): you can edit it per student. Mark it "paid now", or it shows as **pending**.
- **ID cards** (single-sided, standard CR80 size 85.6 × 54 mm):
  - Templates: **Classic white** (the default), or **Custom colours** with an accent colour, a two-colour gradient background and a text colour. You can also set the title, footer, whether to show classes, mobile or contact details, and the blank-card prefix and label. The preview updates as you change them.
  - **A4 printing / PDF**: print student cards by **student ID range** (from → to, with an optional class filter). You can also print **blank numbered QR cards** for any number range with a prefix, e.g. `C1001`–`C1100`, to hand out later with *Assign QR cards*. Each A4 page holds **10 cards** (2 × 5) at their real size, with cut guides. **Download PDF** makes a 300 dpi PDF, or you can print directly. Print at 100% / actual size.
  - Each student has a public card page (the link is in the SMS) where they can save the card as an image or print it.
- **Assign QR cards**: pick a student and scan a pre-printed card. The camera opens automatically, and you can switch between the **front and back** cameras.
- **Quick attendance** (`/scan`): finds the class that is running now from its day and time. You can scan the QR or type a student ID, custom ID or QR code to mark attendance automatically. It shows **month boxes** from the join month: paid, unpaid, partial, free or advance, with the attendance count for each month. It also shows a pending admission fee. Tap a month to take a payment.
- **Attendance & payments panel** (`/attendance`): choose any class, date and month, then mark attendance and collect fees by hand. It does not check class times.
- **Reports**: filter by date range and class.
  - **Overview**: KPIs and charts.
  - **Attendance**: a sheet per class with dates against students.
  - **Payments**
  - **Not paid**: includes pending admission fees.
  - **Classes & commission**
  - Every report can be exported to CSV and printed.
- **Dialog eSMS**: connect with a username and password (API) or with a URL message key. Turn attendance, payment and ID-card SMS on or off. Each student has their own switches too (on by default), but nothing is sent while the main switch is off. You can edit the message templates, send a test SMS, and see every message in the SMS log.
- **Institute settings**: name, address, email, mobile, landline, admin mobile, website, and logo.

## Install
1. Create a MySQL database (e.g. `tuition_db`).
2. Put your database details in `config.php`, or set the `DB_HOST`, `DB_NAME`, `DB_USER` and `DB_PASS` environment variables.
3. Upload the `tuition/` folder to your host. It works at the domain root or in a sub folder. Apache needs `mod_rewrite` turned on so that `.htaccess` hides `.php`.
4. Open the site. The app creates the tables automatically (`schema.sql`) and a default super admin:
   **username `superadmin`, password `super123`**. Change these under *My account* straight away. Then create your first institute and its admin.
   *Upgrading from v1?* Your existing data is moved automatically into institute #1, and your old `admin` login becomes that institute's Admin.
5. Use **HTTPS**. The camera scanner and installing the app both need it.

Local test:
```bash
php -S localhost:8080 index.php
```

### Nginx
```nginx
location / { try_files $uri $uri/ /index.php?$query_string; }
location ~ ^/(app|views)/ { deny all; }
location ~ ^/uploads/.*\.php$ { deny all; }
```
