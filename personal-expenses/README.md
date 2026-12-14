# My Expenses

A personal money manager that works like a mobile app: expenses and income with categories, plus charts.
It is built with **Node.js, Express and MySQL** and runs on **Hostinger** Node.js hosting.

## Features

- 👤 **Register with name, mobile number, password and re-entered password.** Sign in with mobile number and password. Each person sees only their own data.
- 💸 **Expenses and 💰 income.** Each record has an amount, a category (searchable Select2-style dropdown with icons, plus "Add category" right in the list), a date and a note. Tap a record to edit or delete it.
- 📅 **Records page.** Move between months with ‹ ›. The top shows Expense, Income and Balance. Records are grouped by day with day totals. You can search notes.
- 📊 **Charts page.**
  - Pick a date range: this month, last month, last 7 or 30 days, this year, last year, or a custom range; ‹ › moves to the previous or next range.
  - Expense and income donut charts show the total in the middle and the top 5 categories with their percentages.
  - Each category row shows its icon, %, amount, a coloured bar and the record count. Tap a row to see that category's records. Show more / Collapse expands or shortens the list.
- 📎 **Receipts and documents** on both expenses and income: **Scan / Photo** (camera) or **Gallery / PDF**, several files per record. Files are stored in **Cloudflare R2**. Tap a file to view it, share its link or open the original. A paperclip on the record shows it has files.
- 📄 **Document scanner** (like Director Expenses):
  - Finds the paper automatically, then crops, straightens and cleans it into a scanned-copy look, and removes shadows.
  - The adjust screen opens after each photo: drag the corners or sides (with a magnifier), use auto detect or the full photo, pick a style (Colour / Black & white / Original) and rotate.
  - Turn the scanner on or off in Me → Document scanning.
- 🏷️ **Categories** (Me → Categories) for expense and income: add, edit and delete them, with 36 icons and 15 colours. New accounts start with common categories such as Food, Bills, Transport and Salary. Deleting a category keeps its records; they become "Uncategorized".
- ⚙️ **Me page.** Profile (name and currency label), change password (signs out your other devices), dark mode, and sign out.
- 📱 Loading screen, bottom tabs, bottom sheets, light mode by default with a dark mode, and installable on the home screen (PWA).

## Run locally

```bash
cp .env.example .env      # fill in DB details
npm install
npm start                 # http://localhost:3000
```

Tables are created automatically on first start, so there is no SQL to import. All table names start with `pm_`, so this app can share a database with another app.

## Deploy on Hostinger

1. **Create the database:** hPanel → *Databases → MySQL Databases*. Note the database name, user and password.
2. **Create the Node.js app:** hPanel → *Websites → Add website → Node.js Apps*.
   - Upload `personal-expenses.zip`, or import from GitHub with the root directory set to `personal-expenses`.
   - Entry file: `server.js`. Node version: 18, 20 or 22. Start command: `npm start`.
3. **Environment variables:**

   | Name | Value |
   |---|---|
   | `DB_HOST` | `localhost` (or the host hPanel shows) |
   | `DB_USER` / `DB_PASSWORD` / `DB_NAME` | from step 1 |
   | `SESSION_SECRET` | any long random text (optional; one is generated if empty) |

   | `OWNER_MOBILE` | optional: the mobile number allowed to change cloud storage (default: the first account registered) |

4. Deploy, open your domain, and tap **Create account**. The **first account** is the owner.
5. **Set up Cloudflare R2** (needed for photos and PDFs): in the app, go to *Me → Cloud storage (R2)*. Only the owner sees this option.
   - Cloudflare dashboard → R2 → create a bucket.
   - *R2 → Manage API tokens → Create API token* with **Object Read & Write** for that bucket.
   - Paste the **Account ID**, **Access Key ID**, **Secret Access Key** and **Bucket**, tap **Test**, then **Save**.
   - Optional: turn on the bucket's public `r2.dev` URL or add a custom domain, and paste it as the **Public URL**. Share links then never expire; otherwise they are signed links valid for 7 days.
   - You can also set R2 with environment variables (`R2_ACCOUNT_ID`, `R2_ACCESS_KEY_ID`, `R2_SECRET_ACCESS_KEY`, `R2_BUCKET`, `R2_PUBLIC_URL`).

## Install on the phone

- **Android:** open the site in Chrome → ⋮ → *Add to Home screen*.
- **iPhone:** open the site in Safari → Share → *Add to Home Screen*.

## Project structure

```
server.js              Express app
src/db.js              MySQL pool + automatic table creation
src/auth.js            password hashing (scrypt) + signed login cookie
src/r2.js              Cloudflare R2 upload / links / delete
src/routes/            auth, me, categories, transactions (+ /stats, file uploads), attachments, storage
public/                the app (index.html, css/app.css, js/app.js, js/scanner.js, service worker, icons)
```
