# Tuition Class Manager (PHP + MySQL)

A tuition class management web app. It uses a desktop layout with a sidebar on large screens, and on phones it looks and works like a mobile app, with a bottom navigation bar. You can install it on Android and iPhone (PWA).
URLs never show `.php` (`/students`, `/classes`, `/reports`, ...).

## Features
- **Grades, Subjects, Teachers**: name only, with add / edit / delete.
- **Classes**: name, teacher, grade and subject. You can pick one with a Select2 box, or type a new name to create it on the spot. Each class has a monthly fee and three commissions (**teacher**, **institute**, **coordinator**), each set as a **% rate or a fixed amount**. A class can have **many optional schedules** (day, start, end, description).
- **Students**: name and mobile are required. You can also add address, WhatsApp (with a "same as mobile" option), birthday, parent name/mobile and an optional **custom ID**. Assign **many classes**, each with a **Full / Half / Free card / Custom** fee and a join month.
  Student IDs are numbers that start from **1** (no `001`).
- **Admission fee** (turn it on in Settings): you can edit it per student. Mark it "paid now", or it shows as **pending**.
- **ID card**: a public card page with the institute logo, the student ID and a QR code. You can save it as an image or print it. The SMS includes a link to it.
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
- **Institute settings**: name, address, email, mobile, landline, admin mobile, website, logo and ID card colour.

## Install
1. Create a MySQL database (e.g. `tuition_db`).
2. Put your database details in `config.php`, or set the `DB_HOST`, `DB_NAME`, `DB_USER` and `DB_PASS` environment variables.
3. Upload the `tuition/` folder to your host. It works at the domain root or in a sub folder. Apache needs `mod_rewrite` turned on so that `.htaccess` hides `.php`.
4. Open the site. The app creates the tables automatically (`schema.sql`) and a first login:
   **username `admin`, password `admin123`**. Change these under *My account*.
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
