# Director Expenses

A mobile-app style expense tracker for directors managing several companies.
**Node.js + Express + MySQL**, receipts stored on **Cloudflare R2**, Excel & PDF reports.
Built to run on **Hostinger** Node.js hosting (Business / Cloud plans).

## Features

- 📱 Full mobile app feel: animated loading screen, bottom tab bar, bottom sheets, swipe-to-delete, installable (PWA "Add to Home Screen")
- 🎨 Blue gradient theme with **light mode (default)** and **dark mode**
- 🏢 Companies: add / edit / delete (name only). Tap a company on Home to open its expenses
- 🏷️ Expense categories: add / edit / delete, emoji icon + colour, set the ⭐ default category (pre-selected for new expenses)
- 🧾 Expenses: amount, category, date (Today / Yesterday shortcuts), description, multiple photos (camera) or PDFs; edit, delete, "Save & new" for fast entry
- 📄 Document scanner: photos are auto-detected, cropped, straightened and cleaned into a scan-style copy (Colour / Black & white / Original). The adjust screen opens right after each photo so you can drag the corners or rotate; both auto scan and the adjust screen can be turned on/off in Settings → Photo scanning
- ⚡ Fast uploads: photos are resized/compressed in the phone before upload, with a progress bar
- ☁️ Cloudflare R2 settings inside the app (Settings → Cloud storage) with a **Test** button; view receipts, share / copy file links
- 📊 Reports by company, category and date range: on-screen summary, **Excel** (Expenses, By Category, Files sheets with links) and **PDF** with all receipt images embedded
- 🔐 Login (username + password, change it in Settings)

## Run locally

```bash
cp .env.example .env      # fill in DB details
npm install
npm start                 # http://localhost:3000
```

Tables are created automatically on first start (no SQL import needed).

## Deploy on Hostinger

1. **Create the database** — hPanel → *Databases → MySQL Databases*. Note the DB name, user and password (they look like `u123456789_xxx`).
2. **Create the Node.js app** — hPanel → *Websites → Add website → Node.js Apps*.
   - Upload a ZIP of this `director-expenses` folder (without `node_modules`), or import from GitHub and set the root directory to `director-expenses`.
   - Entry file: `server.js` · Node version: 18, 20 or 22 · Build command: none · Start: `npm start`.
3. **Environment variables** (in the Node.js app settings):

   | Name | Value |
   |---|---|
   | `DB_HOST` | `localhost` (or the host hPanel shows) |
   | `DB_USER` / `DB_PASSWORD` / `DB_NAME` | from step 1 |
   | `ADMIN_USERNAME` / `ADMIN_PASSWORD` | your first login |
   | `SESSION_SECRET` | any long random text (optional) |

4. Deploy, open your domain, sign in.
5. **Set up R2** — in the app: *Settings → Cloud storage (R2)*:
   - Cloudflare dashboard → R2 → create a bucket.
   - *R2 → Manage API tokens → Create API token* with **Object Read & Write** for that bucket.
   - Paste **Account ID**, **Access Key ID**, **Secret Access Key**, **Bucket**, tap **Test**, then **Save**.
   - Optional: enable the bucket's public `r2.dev` URL or a custom domain and paste it as **Public URL** → share links and Excel links become permanent (otherwise they are signed links valid 7 days).

   R2 values can also be given as env vars (`R2_ACCOUNT_ID`, `R2_ACCESS_KEY_ID`, `R2_SECRET_ACCESS_KEY`, `R2_BUCKET`, `R2_PUBLIC_URL`); values saved in the app take priority.

## Install on the phone

Open the site in Chrome (Android) → ⋮ → *Add to Home screen*, or Safari (iPhone) → Share → *Add to Home Screen*. It opens full screen like a native app.

## Project structure

```
server.js              Express app, static files, error handling
src/db.js              MySQL pool + auto-migration + default categories
src/auth.js            Signed-cookie login, password hashing (scrypt)
src/r2.js              Cloudflare R2 (S3 API) upload / download / links
src/routes/*.js        companies, categories, expenses + attachments, settings, reports (Excel/PDF)
public/                Mobile SPA (index.html, css/app.css, js/app.js, PWA manifest + service worker)
```

## Notes

- Max 25 MB per file, 15 files per save. Images and PDFs only.
- PDF reports use the standard Helvetica font, so text in Sinhala/Tamil scripts won't print in the PDF (Excel shows it fine).
- Deleting a company or expense also deletes its files from R2.
