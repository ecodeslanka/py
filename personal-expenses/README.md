# My Expenses

A personal money manager that works like a mobile app: expenses and income with categories, plus charts.
It is built with **Node.js, Express and MySQL** and runs on **Hostinger** Node.js hosting.

## Features

- 👤 **Register with name, mobile number, password and re-entered password.** Sign in with mobile number and password. Each person sees only their own data.
- 💸 **Expenses and 💰 income.** Each record has an amount, a category, a date and a note. Tap a record to edit or delete it.
- 📅 **Records page.** Move between months with ‹ ›. The top shows Expense, Income and Balance. Records are grouped by day with day totals. You can search notes.
- 📊 **Charts page.**
  - Pick a date range: this month, last month, last 7 or 30 days, this year, last year, or a custom range; ‹ › moves to the previous or next range.
  - Expense and income donut charts show the total in the middle and the top 5 categories with their percentages.
  - Each category row shows its icon, %, amount, a coloured bar and the record count. Tap a row to see that category's records. Show more / Collapse expands or shortens the list.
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

4. Deploy, open your domain, and tap **Create account**.

## Install on the phone

- **Android:** open the site in Chrome → ⋮ → *Add to Home screen*.
- **iPhone:** open the site in Safari → Share → *Add to Home Screen*.

## Project structure

```
server.js              Express app
src/db.js              MySQL pool + automatic table creation
src/auth.js            password hashing (scrypt) + signed login cookie
src/routes/            auth, me, categories, transactions (+ /stats for charts)
public/                the app (index.html, css/app.css, js/app.js, service worker, icons)
```
