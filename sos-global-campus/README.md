# SOS Global Campus — Student, Class, Payment & Notification System

Node.js (Express) + MySQL web app styled with the SOS Global Campus brand
(teal / ivory / clay, Fraunces + Plus Jakarta Sans). Desktop shows a full admin
dashboard; phones get a mobile-app layout (app bar, bottom tabs, sheets) and the
portal installs as an app (PWA) with real push notifications.

## What's inside

| Area | Features |
|---|---|
| **Login** | One login page for admin, staff, teachers and students. Students use Student ID + 6-digit PIN. Forgot PIN by SMS code. |
| **Student registration** | Name, mobile (SMS), WhatsApp (Sri Lanka, "Same" button), Physical/Online, branch (physical only), 6-digit PIN + retype, optional email, parent name + mobile ("Same" button). ID is generated from the branch code (AV → AV001…, online → ON001). Shows the ID with QR and SMSes the ID card link. |
| **Branches** | Name, code (required), mobile, address, Google Maps link (optional). |
| **Classes** | Name, type, branch, monthly fee, due day (default from Settings, "apply to all"), one-time course fee, teacher, schedule, cover. Assign students, add / edit / delete. |
| **Online class content** | Per month: one common Zoom link (paste or create via Zoom API), sessions (paste link or auto-create Zoom meeting), documents (upload or link), recordings (YouTube / Zoom / link). Students are notified. |
| **Student portal** | Choose class (branch classes for physical, online classes for online), months from join date, pay online (PayHere) or upload slip, cash at desk. Months stay locked until paid. Join button auto-marks attendance. Recordings player, documents, payment history with receipts, ID card, notifications inbox with banners. |
| **Payment rules** | Oldest due must be paid first (course fee → each month in order). Admin can **clear** (waive) a month. Approval sends SMS / WhatsApp / email + push + in-app notification with receipt link. |
| **Cashier** | Camera QR scan → student card with photo, dues, today's attendance; mark attendance automatically; collect cash for the oldest due; print receipt. |
| **Notifications** | To all / online / physical / branch / class / one student / staff, with image banner and link, optional SMS + WhatsApp. Live pop-ups in the portal + Web Push like a mobile app. |
| **Reports** | Payments (date range, branch, class, method) · Pending payments by month · Attendance matrix by class & month · SMS/WhatsApp/email log. CSV export (opens in Excel). |
| **Users & roles** | Default roles: Super Admin, Branch Manager, Cashier, Accountant, Teacher. Create your own roles with permission checkboxes; restrict users to one branch. |
| **Settings** | Logo upload, mobile, support no, address, email, website · Dialog e-SMS (API or URL mode, per API doc v1.7) · WhatsApp (Meta Cloud API or any local HTTP gateway) · SMTP email · Zoom Server-to-Server OAuth · PayHere · message templates & which events send SMS/WhatsApp/email. |

## What's new in v9 — pictures

- **Picture tasks** (Starters, Movers, Flyers, A2 Key and B1 Preliminary picture parts) now use real pictures: one picture for a part (e.g. "Who is who?" scene, picture story), a picture for each question (e.g. "Look and read", "Spell the word"), or **A/B/C picture options** (e.g. Listening Part 1 "choose the right picture").
- The AI test writer also writes a description for every picture.
- **Create with AI**: tick *Draw pictures with AI* — pictures are drawn while the test is written.
- **All at once**: in a test, press the 🖼 *images* button (shows how many are missing) — AI draws every missing picture in the background.
- **One by one**: click any picture box in a test (part, question, or option A/B/C) → edit the description → *Create with AI*, or *Upload image*, or *Remove*. Works for any test, not only AI ones.
- Students tap picture cards to answer; after submitting the correct picture is outlined green. Pictures also appear on the printed paper. If a picture is missing, its description is shown as text.
- Settings → AI (Gemini): *Draw pictures with AI*, image model (e.g. gemini-3.1-flash-image, or the cheaper gemini-3.1-flash-lite-image), optional picture style, *Test a picture*. Each picture is a paid Gemini request; a young-learner test can need 20–40 pictures.

## What's new in v8 — AI practice tests (Google Gemini)

**Set up**: *Settings → AI (Gemini)* → paste your API key from aistudio.google.com/apikey, tick *Turn on AI features*, Save.
Press **Test text model**, **Load models from my key** (pick the text and speech models from the list) and **Test voices**.

**Create**: *Practice tests → Create with AI*
- Pick a level: Pre A1 Starters, A1 Movers, A2 Flyers, A2 Key, B1 Preliminary, B2 First, C1 Advanced, C2 Proficiency, IELTS Academic, IELTS General Training.
- Pick papers (Reading / Use of English, Writing, Listening) and untick parts to practise only some of them. One test per paper (like the real exam) or one combined test; 1–3 different versions.
- Optional topic, difficulty (a little easier / exam / a little harder) and extra instructions; official time limits; assign to classes or everyone.
- Gemini writes every part separately in the official format (part types, number of questions, instructions), with an answer key and explanations. Each answer is checked (right number of questions, options, gaps, answer letters); if something is wrong the AI is asked again.
- **Listening**: Gemini writes the script and records it with different voices (MP3). If audio is off or fails, the test page reads the script with the device's voice. Students can play each recording twice and cannot rewind; the script is shown after submitting.
- **Writing**: tasks with model answers and marking notes. When a student submits, Gemini marks the writing with the exam criteria (Cambridge: Content, Communicative Achievement, Organisation, Language; IELTS: band scores) and gives feedback and corrections. Teachers can change any mark, or press *Mark writing with AI* again.
- Tests are saved as **drafts**: check them, edit anything, *Write again with AI* or *Record audio again* for a single part, then **Publish**.
- **Print**: question paper and answer key with listening scripts and model answers (Print / Save as PDF).
- Progress page shows each part being written; you can leave it. Unfinished jobs continue after a restart; *Retry* repeats failed parts.

Notes: young-learner and A2 Key picture tasks are described in words. C1/C2 Listening Part 4 has one matching task (the real exam has two). Speaking is not included. Gemini use is charged by Google on paid plans.

## What's new in v7

**Practice tests (online, timed, auto-marked)** — menu *Practice tests* (permission "Create exams & enter marks")
- **Create a test**: name, level (B2 First, C1 Advanced, IELTS…), instructions, time limit, attempts allowed, pass mark, when correct answers are shown (right away / after closing / never), open and close date-time.
- **Assign** to selected classes, all students, all online or all physical students. Option: only students whose current month fee is paid / open.
- **Parts**: title, instructions, reading text (mark gaps as `(1) ____`, `**bold**`), listening audio (upload mp3 or link), picture, and a shared list for matching (headings A–H…). Move parts and questions up / down.
- **Question types**: multiple choice · True / False / Not given (or Yes / No / Not given) · fill the gap / word formation (typed, several accepted answers, not case-sensitive) · matching from the part's list · writing (word count, teacher marks).
- **Paste many** questions at once in a simple text format (shown in the dialog). **Add sample test** shows every type. **Duplicate** a test to make Test 2, 3….
- **Preview** as a student. **Publish** (optionally notify the students).
- **Students**: *Portal → Practice tests* (and a card on Home). Full-screen test with timer, part tabs, question numbers, answers saved automatically (safe if the phone disconnects); submits itself when time is up. Instant score, pass / fail, and the correct answers with explanations.
- **Results**: every attempt, average, pass count, CSV, **question analysis** (% correct per question), mark writing with feedback (the student is notified), delete an attempt to allow a retake.

**Class upgrade (e.g. Grade 3 → Grade 4)**
- *Classes → a class → Upgrade class*: choose the new class and the start date, tick the students. Or one student: *Student profile → Upgrade*.
- From the start month the student is in the new class and pays **the new class fee**. Months before stay with the old class in the fee history (*Class history* on the profile, *Former students* on the class page).
- Unpaid old fees: **keep** (shown as "Old class · November 2026", collected first at the cashier / online) or **clear**.
- Fees already paid for the new period count for the new class. The new class's admission / course fee is charged only if you tick it.
- A future start date is **scheduled** and applied automatically that day (cancel any time). The pending-fees report uses the class the student was in that month.
- The old "change class" box is now **Fix class** — for correcting a wrong class only (no history).

## What's new in v6

**Shareable income**
- *Students → Add / Edit*: tick **Shareable income** to tag a student. The badge shows in the list, profile, payments and reports.
- *Students → Registration links*: make a link (e.g. "Partner school – Jan"), tick **Mark as shareable income**, optionally fix the branch, class type or class, a max number of registrations and an end date. Share the `/r/…` link (Copy / WhatsApp buttons). Everyone who registers through it is tagged automatically. The normal `/register` page never tags students as shareable.
- *Students list*: new filters — shareable, fee paid / not paid for any month, admission pending / paid, registered via link, registered date range, no class, no photo, all statuses — and **CSV / Excel** export of the filtered list.
- *Payments*: filter by shareable, fee type (monthly / admission / course), and paid month + year.
- *Reports → Payments*: Month + Year selects (or a date range), fee type, "fee for" month, shareable filter. Choosing only a year shows a **month-by-month** table.
- *Reports → Shareable income* (new): total from shareable students for any month / year / range, optional **Share %** (shows the share and what the institute keeps), month-by-month, by class, by fee type, top students, CSV.
- *Reports → Pending by month*: shareable filter.

**Admission fee (per class)**
- *Classes → Edit*: tick **Enable admission fee** and enter the amount. Students already in the class when you switch it on are **not** charged unless you tick "Also charge students already in this class" (they then get 7 days to pay). Anyone added later pays it.
- The admission fee is the first item in the student's fee list: the **cashier QR scan** shows "Admission fee pending" and collects it first; students see it on their portal home and **pay online, by slip or at the desk**. Until it is paid (after the due date) the class stays locked, the same as monthly fees.
- *Student profile → Admission fee*: record an admission fee by hand (any amount, cash / bank slip / clear, paid-on date, note) — also for students the class does not charge.
- *Delete payments*: a bin button on every payment (Payments page and student profile). Pending / rejected payments: staff who approve payments. **Approved receipts**: the new permission **"Delete payments"** (Super Admin has it; add it to other roles in Users & Roles).

**Exams**
- *Exams* menu (permission **"Create exams & enter marks"** — Super Admin, Branch Manager and Teacher on new installs; tick it for existing roles in Users & Roles).
- Create an exam: name, class, date, maximum marks, pass marks, details.
- Marks sheet: type marks (Enter jumps to the next student), tick AB for absent, add a remark. Shows %, grade (A 75+ · B 65+ · C 55+ · S 35+ · F), rank, average, highest / lowest, passed. Sort by rank, CSV export.
- **Publish results** (optionally notify the class). Students see marks, grade, rank, class average and the teacher's remark in **Portal → Exam results**, and their latest result on the home page. Exam marks also show on the admin student profile.

Upgrading from v5: just deploy — new columns and tables are added automatically on the first request.

## Install on Hostinger (Business or Cloud plan)

1. **Create the database** — hPanel → Websites → *your site* → Databases → MySQL Databases.
   Note the database name, user and password (host is usually `localhost`).
2. **Create the Node.js app** — hPanel → Websites → Add website → **Node.js Web App** →
   upload `sos-global-campus.zip` (or push this folder to GitHub and connect it).
   - Framework: **Express** (or Other) · Node version **20 or 22**
   - Entry file: **`app.js`** · Build command: `npm install` (default)
3. **Environment variables** (recommended) — at the deploy step choose *Import .env* and
   upload a file based on `.env.example`, or add `DB_HOST`, `DB_NAME`, `DB_USER`,
   `DB_PASSWORD`, `SESSION_SECRET`, `APP_URL` one by one.
   If you skip this, the installer will ask for the database details instead.
4. **Deploy**, then open `https://your-domain/install`. Enter the admin name, username and
   password (and tick *sample branches & classes* if you want demo data). Click **Install**.
5. Sign in at `/login` with the admin account and open **Settings**:
   - *General*: logo, phone numbers, address, public URL
   - *SMS (Dialog)*: username, password, mask → **Test**
   - *WhatsApp*, *Email*, *Zoom API*, *Fees & PayHere* as needed
6. Create **Branches** (the code becomes the Student ID prefix), then **Classes**.
7. Share `https://your-domain/register` with students (or a link from *Students → Registration links*).

> **Uploads**: photos, slips, banners and documents are saved in `uploads/`. To keep them
> safe across redeploys, set `UPLOAD_DIR` to a folder outside the app folder.

> **Push notifications** need HTTPS (Hostinger provides free SSL). On iPhone (iOS 16.4+)
> students must first tap *Share → Add to Home Screen*, open the app from the home screen,
> then tap **Enable**. Android/desktop work directly in the browser.

## PayHere

Settings → Fees & PayHere: enable, merchant ID, merchant secret, sandbox on/off.
In the PayHere portal add your domain. Payments are confirmed through
`/payhere/notify` (signature and amount are verified) and approved automatically.

## Zoom

Create a **Server-to-Server OAuth** app in the Zoom Marketplace, add the meeting write
scope, activate it, and paste Account ID / Client ID / Client secret in Settings → Zoom.
Then use "Create Zoom meeting automatically" on class sessions or the monthly link.

## Run locally

```bash
npm install
cp .env.example .env   # fill in your local MySQL details
npm start              # http://localhost:3000 → /install on first run
```

## Tech

Express 5 · EJS views · mysql2 · express-mysql-session · bcryptjs · multer · qrcode ·
web-push · nodemailer · lucide icons · html5-qrcode. No native modules, so it runs on
shared hosting without compilers.

## Troubleshooting "503 Service Unavailable"

503 means Hostinger could not start the Node app. This version shows the real error in the browser instead.

1. **Node version** — hPanel → your app → Settings: choose **Node.js 20 or 22**, redeploy.
2. **Entry file** must be `app.js` (in the root of the zip, not inside a sub-folder).
3. **Build** — the build log must show `npm install` finished. Do not upload `node_modules`.
4. **Database** — if the page says *Database connection failed*, fix `DB_HOST` / `DB_NAME` /
   `DB_USER` / `DB_PASSWORD` in Environment variables (replace the `u123456789…` examples
   with your real values) and redeploy. Hostinger's DB host is usually `localhost`.
5. Still 503? Open hPanel → your app → **Runtime logs** and send the last lines.

## Fee months & class locking

- Months start from the date the student **joined the class** and stop at the **current month** (future months are not shown or charged in advance).
- Before a month's due date the class stays **open** even if unpaid ("Pay by 10 Dec").
- After the due date an unpaid month is **locked** (Zoom join, recordings and documents).
- If a student joins after the due day, they get 7 days from the join date to pay that first month.
- A slip waiting for approval keeps the month open. Admins can **Clear** a month to unlock it without payment.

## WhatsApp (ECODES WA API)

Settings → WhatsApp → Provider **ECODES WA API**, paste your API key, Save, then **Test** and
**Check ECODES connection & usage**. Messages are queued and sent one at a time with a gap
(default 10 s) and a daily limit (default 50 — raise it slowly). Receipts and registration
messages are sent before announcements. Announcements start with "Hi <first name>".

## Install app & notifications

After each login a guide appears: Android/Chrome shows an **Install app** button (adds the
home-screen icon, long-press it for Pay / Class / Alerts shortcuts); iPhone shows the
*Share → Add to Home Screen* steps. Then it asks to **Allow notifications**, or explains how
to turn them on if they were blocked. Students can open it again from Profile → App & notifications.

## "403" or blank pages in the installed app

- Since v5 every page is sent with `Cache-Control: no-store`, so Hostinger's CDN and phones never keep old pages.
- The app's service worker (v4) caches only good responses and deletes old caches on update.
- Students who open a staff link are sent to their portal instead of getting an error.
- Every error page made by this app shows a code like **SOS-403 / SOS-404 / SOS-500**.
  A "403 Forbidden" page **without** an SOS code comes from Hostinger (firewall / CDN), not from the app —
  send a screenshot to Hostinger support or check hPanel → Security, and hPanel → Performance → CDN.
