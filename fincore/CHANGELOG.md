# Changelog

## 1.9.1

- **Schedule balance setting** on loan products (*Repayment schedule* → *Schedule balance shows*) and custom loans: *Total payable remaining* starts the Balance column at the total payable (loan + interest + financed fees) and reduces it by each rental to zero; *Principal outstanding* keeps the previous behaviour. New products use total payable; existing products keep principal until they are edited. The calculator, application preview, loan page and loan agreement label the column *Balance payable* or *Principal balance*.
- **Rental rounding** (*Round rental up to*: none, Rs. 1, 5, 10, 50, 100) on products and custom loans. Every rental is rounded up and the last instalment takes the difference; totals and the principal still reconcile exactly.
- **Level flat-rate rentals**: with the flat method every instalment is now the same amount (interest is spread evenly and principal is the rental less interest); only the last instalment absorbs the cents.
- Upfront fees and compulsory savings still reduce only the amount paid out (net disbursed); the rental and total payable are worked out on the full loan.

## 1.9.0

- **Customer savings accounts**, turned on for each company by the platform admin (company page → *Modules* → *Customer savings accounts*). The company then sees *Savings* in the menu.
- **Automatic accounts**: in Settings the company can tick *Open a savings account automatically when a customer is registered* (also for customers registered in the Field app). Account numbers use the company's own prefix and the next number in order (SAV-000001, SAV-000002 …), never used twice in the company. *Open for all* opens accounts for existing customers; any customer can also get one from their page.
- **Deposits and withdrawals** on the account page, with date, method and cash/bank account, overdraw protection, reversals with a reason, and closing at zero balance. Every transaction has a numbered **savings receipt** (printable in English, Sinhala or Tamil).
- **Compulsory savings from loans**: loan products (new version) and custom loans can hold back savings as a **% of the loan or a fixed amount**. The amount is deducted from the money paid out (net = loan − upfront fees − savings) and credited to the customer's savings account (opened if needed). The loan amount, interest, fees and instalments stay on the full loan; the effective rate is worked out on the loan less upfront fees. Disbursement journal: Dr Loan Portfolio, Cr Cash (net), Cr Fee Income, Cr **Customer Savings Deposits** (new liability account 2300). The schedule preview, application, loan page, disbursement voucher and loan agreement show the deduction. Rescheduling does not take savings again.
- **FINCORE Field app**: the customer screen shows the savings account and balance; *Deposit* works offline, prints a **savings deposit receipt** on the Bluetooth / phone printer (58, 80 or 48 mm) and gets its receipt number when the phone syncs. The sync log shows savings entries.
- **New permissions**: *View savings accounts*, *Open savings accounts & take deposits*, *Savings withdrawals & reversals* (given to the usual roles).
- **New reports**: *Savings balances* (balance on any date, equals the ledger) and *Savings transactions*.
- Demo company: savings turned on with sample accounts and deposits.
- User manual: new *Savings accounts* chapter and the platform *Modules* section in English, Sinhala and Tamil.

## 1.8.1

- **Name with initials and preferred name** fill in by themselves as the customer's full name is typed (*Herath Mudiyanselage Nimal Kumara Perera* gives *H.M.N.K. Perera* and *Nimal*; titles such as Mr. are skipped; Sinhala and Tamil names keep their vowel signs). They can still be changed; once someone types their own value it is left alone. Customers registered from the phone app or saved with the boxes empty get them filled in too.
- **Update emails to companies**: when the platform admin installs an update (or presses *Email* on any update in the history), the admin of every company gets a designed email in their own language (English, Sinhala or Tamil): version and title, what is new as a clear list, what they need to do (nothing; staff refresh; the phone app updates itself), buttons to *What's new* and the user manual, and the platform's contact details. Companies with no admin email get it at the company email. *Preview* (in each language) and *Send test* come first; the page shows when it was last sent and to how many.
- User manual: tips for both in three languages.

## 1.8.0

- **Top-up loans**: on a running loan press *Top up*. FINCORE checks the product rules (no arrears, minimum instalments paid, minimum % of the principal repaid, no other top-up open) and opens a loan application with the customer and product filled in and the settlement amount of the old loan shown. After approval, *Disburse loan* shows the net amount, the settlement of the old loan and the cash to the customer. On payout the old loan is settled from the new loan in the same step (settlement worked out on the payout date, normal settlement journal), and only the balance is paid out. The new loan, the old loan, the application and the disbursement voucher all show the link. A top-up settlement cannot be reversed on its own.
- **Loan products**: *Allow top-up loans*, *Top-up: minimum instalments paid* and *Top-up: minimum % of principal repaid* (new product version when changed).
- **Customer credit score**: a score from 0 to 100 and a grade (A very low risk, B low, C medium, D high, E very high) for every customer, from their history with the company: instalments paid on time, instalments more than 30 days late, days overdue today, loans fully repaid, written-off loans, broken promises to pay and blacklisting. Shown on the customer profile with *How is this worked out?*, and on each application (top of the page and in the eligibility checks).
- **New reports**: *Customer credit score*, *Credit risk by band* (customers, outstanding, share of portfolio, arrears and % at risk per grade), *High-risk watch list* (grade D and E borrowers with running loans and a suggested action) and *Top-up loans*.
- User manual: *Credit score*, *Top-up loan* and the four new reports in English, Sinhala and Tamil.

## 1.7.0

- **Company billing (Platform admin)**: every plan now has its prices — a one-time **setup fee**, a **monthly fee**, the **branches included**, and for each extra branch a **one-time branch fee** and a **monthly branch fee**. A ready-made plan *FINCORE Standard* is added: setup LKR 25,000, LKR 1,500 a month, 1 branch included, each extra branch LKR 10,000 once and LKR 1,500 a month.
- **New companies**: the admin username (company code + `.admin`) and a temporary password are filled in for you. On creation FINCORE makes the **setup invoice** (it covers the first month) and **emails it** to the company with the **bank details for the money transfer** and the **sign-in details** (address, username, temporary password, phone app link).
- **Automatic monthly invoices**: from one month after setup, the daily job creates each month's invoice (monthly fee plus extra branches) and emails it. Never twice for the same month.
- **New branches**: when a company adds a branch beyond its plan, a one-time branch invoice is created and emailed, and later monthly invoices include the branch. The company's Branches page tells them the price before they add one.
- **Existing companies**: Subscription plans → *Existing companies* moves companies to a plan and turns on automatic invoices from the end of their current period; branches they already have are not charged a branch fee. Each company page has a *Billing* box (automatic on/off, next invoice date, branches charged, the next invoice amount, *Setup invoice*, *Next cycle invoice now*) and *Email* / *Email + new sign-in* on each invoice.
- **Printable invoices** with your company details, line items and bank details, for the platform admin and for each company (Subscription page, which also shows the bank details while an invoice is unpaid).
- Platform settings → *Billing*: your company name, address, phone, email, website, bank, branch, account name and number, SWIFT, days to pay, a note, and the system address used in emails.
- User manual: *Prices, plans and invoices* rewritten in three languages.

## 1.6.2

- **Receipt printing in Safari (iPhone, iPad) and any browser**: when the browser cannot reach Bluetooth printers, the app uses *Phone print* by itself — after each payment the print preview opens with the receipt sized for 80, 58 or 48 mm paper, ready to print (AirPrint or a printer app). Options the phone cannot use are hidden, so the "cannot use Bluetooth" message no longer appears.
- **The app updates itself**: when a new version is installed on the server, the phone app loads it automatically at a quiet moment (not while a form is open). No *Update* button; entries waiting to sync stay on the phone.
- Receipt: shows *Still due* when a payment does not cover the amount due, and the next due date only when it is still ahead.
- Includes everything in 1.6.1.

## 1.6.1

- **Receipt printing in the FINCORE Field app** (Sync → *Receipt printer*): turn on *Print receipt automatically* and a receipt prints for the customer as soon as a payment is saved — also without internet — and one receipt per member for a whole-center collection.
  - Paper **80 mm, 58 mm or 48 mm**; text size small, normal or large; 1 or 2 copies (the second marked COPY); *Test print*.
  - Printed as text in the printer's own font (ESC/POS), so receipts are sharp and fast on cheap thermal printers.
  - Printers: **Bluetooth** directly from the app (Bluetooth LE receipt printers, Chrome on Android; the printer is remembered), the free **RawBT** app for classic-Bluetooth printers, or the phone's own print screen (which also prints Sinhala and Tamil names).
  - The receipt shows the company name, address and phone, a reference (or the official receipt number once synced), customer, loan, amount paid, balance, arrears, next due date, the officer and the receipt footer. *Print receipt* on any payment in Sync prints it again.
- Company → Settings: new option to switch automatic receipt printing on for all phones (each phone can still change it).
- User manual: new section *Printing receipts (Bluetooth printer)* in the field chapter, in three languages.

## 1.6.0

- **FINCORE Field phone app** (`/app`, replaces the old field collection page): a separate, modern phone app for field officers with Font Awesome icons in English, Sinhala and Tamil, installable to the home screen.
  - **Offline sign-in** on a phone that has signed in before, **offline customer search**, payments, visits, promises to pay and **whole-center collection**.
  - **Customer registration** at the customer's home with an instant NIC check (date of birth, gender, duplicate warning), **GPS home location** and **photos** (customer, NIC front and back). Everything is saved on the phone offline and sent with the customer when it syncs.
  - **Customer tracking**: call, WhatsApp, **directions in Google Maps**, set or move the home pin, a map of nearby customers and *Nearest* sorting.
  - **Sync rebuilt**: automatic when the signal comes back, each entry posted once only, new customers first and then their payments, location and photos; failed entries show the reason with *Retry* or *Fix*. The officer's own list refreshes by itself.
  - Secure device tokens (30 days, renewed while used, cancelled when the password changes). The old field page address and home-screen icon now open the new app; phones with entries still waiting on the old page can still sync them.
- **Customer location in the office**: a *Home location* box on the customer profile with map, *Directions* and *Google Maps*, set or change it by pasting a Google Maps link; new **Customers → Customer map** with branch and officer filters.
- **Domains** (Platform admin): put the website, the loan system and the phone app on their own (sub)domains, e.g. `www.`, `system.` and `app.yourdomain.lk`, all pointing to the same `public` folder. Visitors are sent to the right place, and the website's *Log in* buttons go to the system address.
- **Website**: smaller, more professional typography (Inter, lighter headings and compact text in all three languages).
- User manual: the field chapter is rewritten for the new app with new screenshots in three languages, plus a section on customer locations and the map.

## 1.5.0

- **User manual inside FINCORE** (menu → *User manual*, and a **?** button on every page that opens the right chapter): step-by-step instructions with screenshots in **English, Sinhala and Tamil** for every part of the system — getting started, customers, centers and groups, products, applications and approvals, custom loans, loans, payments and reversals, the field app and offline sync, recovery, accounting, SMS, company administration — and a section for **each of the 15 reports** (what it shows, filters, how to read it). Search, print, language switch, and chapters matched to each user's permissions. The platform admin also gets chapters on companies, plans, the website, updates and Cloudflare. About 210 screenshots, taken in each language (`tools/capture_help.js` re-takes them).
- **Cloudflare CDN & R2** (Platform admin): connect R2 buckets, test the connection, publish styles, icons, logos, website pictures and manual screenshots to Cloudflare and serve every page from there (versioned folders, automatic fallback to local files after an update), save new uploads in R2, **move existing documents and website pictures to R2 and back** with a progress bar, and clear the Cloudflare cache. Customer documents stay in a private bucket and open through 5-minute signed links after the permission check; downloads are still audited. Keys are stored encrypted.
- Fixed: four Sinhala menu names (centers) showed a raw `\u200d` code; the repayment preview boxes on the application form no longer squeeze into six narrow columns.

## 1.4.1

- **Website for your customers**: the *Install it your way* section, demo logins and hosting details are gone. In their place a **Get started** section explains that there is nothing to install (we create the company's account, staff log in from any browser) with an **account request form** (company, name, phone, email, town, branches, message) in English, Sinhala and Tamil.
- **Platform → Website → Requests**: every request from the form, with status (new, contacted, account created, closed) and a private note. **Create company** opens the new-company form already filled in from the request. New requests also show on the platform dashboard and are emailed to the website email address when SMTP is set up. The form is protected against robots (hidden field, same-site check, at most 5 requests an hour from one address).
- Feature texts, FAQ and the screen tour now speak to customers (your own company account, nothing to install, many branches, where data is kept). Platform-admin screenshots and release notes are hidden from the website by default.

## 1.4.0

- **Product website inside FINCORE** at `/site` (folder `public/site`): a bright, single-page site in English (default), Sinhala and Tamil with the full FINCORE logo, every feature explained in plain words, a tour of the main screens, loan options in detail, how a loan works step by step, the offline field app, who uses FINCORE, the reports included, security, a screenshot gallery, news, install options, demo logins, FAQ and contact details. Its **Log in** buttons open the FINCORE login, and the login page links back to the website.
- **Platform → Website** (super admin): turn the site on or off; make it the home page for visitors who are not signed in; add **contact details** (phone, WhatsApp, email, address, open hours); add **links** to the top menu, the first screen or the footer (Facebook, price list, video ...); publish **notices** (news, update, offer, important) in three languages with dates and an optional bar at the top of the site; **replace or add screenshots** with captions in three languages, or hide them. The site also shows the latest release notes from System updates.
- Uploaded website pictures are kept in `storage/site` and served by `site/shot.php`, so system updates never overwrite them.
- Ready-made `fincore_demo.sql` / `fincore_empty.sql` rebuilt for 1.4.0 (also import cleanly into MySQL).

## 1.3.0

- **Custom loans without a product**: on a new application choose *Custom loan – enter terms* and set the interest method, rate, fees, penalty, grace days, early settlement charge and guarantors for that customer, with a live repayment preview. Custom loans use the normal approval, disbursement, receipts and accounting. New permission *Create loans with custom terms* (company admin, branch manager and loan officer by default).
- **Mobile and tablet layout**: filter bars fill the width on phones (search on its own row, selects two per row, buttons together); table headers no longer cover the first rows (desktop and mobile); long lists scroll inside their card on desktop with the header kept visible; page buttons, tabs, the release-note banner and the top bar fit small screens; dates and reference numbers no longer break over two lines.
- Styles and scripts are refreshed automatically after every update (the browser and offline cache use the app version).

## 1.2.0

- **Own SMS account per company**: every company has its own Dialog eSMS username, password and sender mask (new companies default to their own account). The super admin can set and test a company's account from the tenant page, sees each company's SMS account and monthly sends in the tenants list, and can stop companies from sending through the shared platform account. Existing companies keep the platform account until changed.
- **Three demo companies**: Demo Micro Credit (mixed lending), Ruhunu Women's Microfinance (center-based group loans, Sinhala) and Lanka Business Credit (individual business, vehicle and gold loans). Each has branches, staff, realistic customers, centers and groups, loans with good, late, bad and settled payers, center collection batches, pending applications, recovery cases and promises to pay, expenses and sample SMS history.
- **Demo data page** (Platform → Demo data) and `php database/demo.php` to create, refresh (dates moved to today) or remove the demo companies. Refresh runs in one transaction, so a failure leaves the old data in place.
- Ready-made `fincore_demo.sql` / `fincore_empty.sql` rebuilt for 1.2.0.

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
