/* FINCORE website text (English, Sinhala, Tamil) and page script. Data from the system arrives in window.SITE. */
{
const T = {
en: {
 facts: [["3", "languages: English, Sinhala, Tamil"], ["Offline", "field collection that syncs later"], ["1 click", "post a whole center's collection"], ["Many", "companies and branches on one install"]],
 feats: [
  ["people", "Customers", "Register customers with NIC checks (old and new NIC), mobile, address, income and documents. Duplicates are caught by NIC, mobile and name."],
  ["box-seam", "Loan products", "Build your own products: flat, reducing or bullet interest, daily to monthly repayments, fees, penalties and approval levels."],
  ["sliders", "Custom loans", "Need special terms for one customer? Choose “Custom loan” and type the rate, fees and penalty. No new product needed.", 1],
  ["clipboard-check", "Applications and approval", "Officers apply, credit officers check eligibility and affordability, managers approve. Guarantors, collateral and documents are attached."],
  ["cash-coin", "Disbursement and receipts", "Pay out by cash, bank or cheque, print the agreement and voucher, take payments and print receipts with the balance."],
  ["diagram-3", "Centers and groups", "Organise women's groups into centers with a meeting day. Members' loans are collected together at the meeting."],
  ["people-fill", "Center collection", "The cashier opens a center and every member's instalment is already filled in. One click posts everyone's payment."],
  ["phone", "Offline field app", "Officers collect on their phone with no signal. Payments are saved and sent automatically when the phone is back online."],
  ["exclamation-triangle", "Arrears and recovery", "See overdue loans by days late, open recovery cases, record visits and calls, and follow promises to pay."],
  ["journal-text", "Accounting", "Every payment posts to the books automatically. Cash book, ledger, trial balance, profit and loss and balance sheet are ready."],
  ["bar-chart", "Reports", "Portfolio at risk, disbursements, collections, officer performance, center reports and more. Print or download as CSV."],
  ["chat-dots", "SMS to customers", "Payment receipts, due reminders and overdue notices by SMS through Dialog eSMS, in each customer's language. Each company uses its own account."],
  ["envelope", "Email", "Password resets and update notices by email through your own mail server."],
  ["shield-lock", "Security and audit", "Roles and permissions, branch limits, two-step login, approval limits and a full audit log that cannot be edited."],
  ["buildings", "Many companies", "Host many lending companies on one installation, each with its own staff, data, subscription and SMS account."],
  ["cloud-arrow-down", "Easy updates", "The platform admin uploads an update ZIP. FINCORE backs up files, updates the database and can roll back."]
 ],
 tours: [
  ["dashboard", "Dashboard", "Today's business at a glance", ["Customers, active loans, money due today and collected today", "Charts of collections, disbursements and portfolio quality", "Branch and officer performance tables"]],
  ["customer", "Customers", "One page for each customer", ["NIC is checked and the date of birth and gender are read from it", "All loans, applications, repayments, notes and documents", "Start a new loan application from here"]],
  ["custom-loan", "New loan", "Apply with a product or with custom terms", ["Pick a product, or “Custom loan” to type your own rate, fees and penalty", "The repayment schedule is shown live as you type", "Save as draft or send for approval"]],
  ["center-collect", "Center collection", "Collect a whole center in one go", ["Members are grouped and each instalment is already filled in", "Tick absent members, change any amount", "One button posts all payments as one batch with a printable sheet"]],
  ["loan", "Loan account", "Everything about a loan", ["Principal, outstanding, arrears and next due date", "Full schedule with paid and pending instalments", "Receive payment, early settlement, reschedule and documents"]],
  ["recovery", "Recovery", "Know who is late and act", ["Overdue loans grouped 1-7, 8-30, 31-60, 61-90 and 91+ days", "Recovery cases, visits, calls and promises to pay", "Download the list for the recovery team"]],
  ["sinhala", "Your language", "Sinhala and Tamil screens", ["Each user picks English, Sinhala or Tamil", "SMS templates in all three languages", "Receipts and reports follow the company's language"]],
  ["platform", "Platform admin", "Run many companies", ["Create companies, set plans and subscriptions", "Set each company's SMS account and see monthly SMS use", "Upload updates, manage demo data and check system health"]]
 ],
 steps: [
  ["Set up your company", "Add branches, staff and their roles, loan products, and your SMS sender name."],
  ["Register the customer", "Enter NIC, mobile and address. Add the customer to a center and group if you lend to groups."],
  ["Apply for the loan", "The officer picks a product or custom terms, sees the schedule and adds guarantors and documents."],
  ["Check and approve", "FINCORE shows eligibility and affordability checks. The approver can change the amount, term or rate before approving."],
  ["Disburse", "The cashier pays out. Fees are taken, the schedule is fixed, the books are posted and the customer gets an SMS."],
  ["Collect and recover", "Collect at the counter, at the center meeting or in the field app. Late loans move to recovery automatically."]
 ],
 phones: [["m-field", "Today's list of customers"], ["m-field-center", "Choose a center"], ["m-center-modal", "Collect the whole center"]],
 setup: ["Open your FINCORE address in Chrome (Android) or Safari (iPhone) and log in.", "Go to Collections → Field collection.", "Android: menu ⋮ → Install app. iPhone: Share → Add to Home Screen.", "Open the new FINCORE icon once with signal and tap Refresh list."],
 day: ["Before leaving the office, tap Refresh list to load today's dues.", "Collect from a customer or tap Collect center at the meeting. It works with no signal.", "Entries sync by themselves when signal returns, every minute, or when you tap Sync.", "Each entry gets its receipt number. The office sees it under Collections."],
 roles: [["Company admin", "Sets up the company, branches, staff, products and settings"], ["Branch manager", "Approves loans within their limit, watches branch arrears and collections"], ["Loan officer", "Registers customers, makes applications, runs centers and collects in the field"], ["Credit officer", "Checks applications and approves or returns them"], ["Cashier", "Disburses loans, takes payments and posts center collections"], ["Collection and recovery officers", "Collect with the mobile app, visit late customers and record promises to pay"], ["Accountant", "Records expenses, checks the cash book and prints financial reports"], ["Auditor", "Can see everything, but cannot change anything"]],
 gal: [["dashboard", "Dashboard"], ["customer", "Customer profile"], ["custom-loan", "New loan with custom terms"], ["application", "Application with checks"], ["loan", "Loan account and schedule"], ["center", "Center with groups"], ["center-collect", "Center collection"], ["recovery", "Arrears and recovery"], ["accounting", "Profit and loss"], ["reports", "Portfolio at risk report"], ["sms", "SMS log"], ["sinhala", "Sinhala dashboard"], ["platform", "Companies (platform admin)"], ["updates", "System updates"], ["demo-data", "Demo data"], ["setup-wizard", "Setup wizard"], ["m-field", "Field app"], ["m-center-modal", "Center collection on the phone"], ["m-dashboard", "Dashboard on the phone"], ["m-customers", "Customers on the phone"]],
 opts: [["Easiest", "Setup wizard in the browser", ["Upload the fincore folder to your hosting.", "Create an empty database in cPanel.", "Open your website. The wizard checks the server and asks for the database details.", "Choose the admin password, tick Install demo data if you like, press Install."]], ["No command line", "Import a ready database", ["Create a database and open phpMyAdmin → Import.", "Import fincore_demo.sql (with demo data) or fincore_empty.sql.", "Copy config.local.example.php to config.local.php and type your database details.", "Log in as superadmin / Admin@12345 and set a new password."]], ["For IT staff", "Command line", ["Set the database details in config/config.local.php.", "Run php database/install.php --demo", "Add the daily job: php cron/daily.php", "Later updates: upload the update ZIP as platform admin."]]],
 faqs: [["Do field officers need internet all the time?", "No. They need signal only to load the day's list in the morning and to send entries later. In between, they can collect with no signal at all. Payments wait safely on the phone and are sent once."], ["Can I make a loan without creating a loan product?", "Yes. On a new application choose “Custom loan – enter terms” and type the interest method, rate, fees, penalty and guarantors for that one customer. It still goes through approval."], ["Which languages does it support?", "English, Sinhala and Tamil. Each user chooses their own language, and SMS messages are sent in the customer's language."], ["Can more than one company use one installation?", "Yes. The platform admin creates companies. Each company has its own staff, branches, customers, settings and SMS account, and cannot see other companies' data."], ["How are SMS messages sent?", "Through the Dialog eSMS service. Each company enters its own eSMS username, password and sender mask, or uses the platform's shared account if the platform admin allows it."], ["Is my data safe?", "Every user has a role and branch limits, two-step login is available, important actions need approval, and every change is written to an audit log that cannot be edited. Documents are stored outside the public web folder."], ["How do I get new versions?", "The platform admin uploads the update ZIP under System updates. FINCORE checks it, backs up the old files, updates the database and shows the release notes to users. It can be rolled back."], ["Does it calculate interest correctly?", "Interest, fees and penalties are calculated in exact cents with flat, reducing-balance or bullet methods, and the calculator is covered by automatic tests."]],
 t: {nav_features: "Features", nav_tour: "Tour", nav_how: "How it works", nav_field: "Mobile app", nav_screens: "Screenshots", nav_install: "Install", nav_faq: "FAQ"}
},
si: {
 facts: [["භාෂා 3", "ඉංග්‍රීසි, සිංහල, දෙමළ"], ["Offline", "සංඥා නැතිව එකතු කර පසුව යවයි"], ["එක් ක්ලික් එකයි", "මුළු මධ්‍යස්ථානයේම එකතුව ඇතුළත් කිරීමට"], ["බොහෝ", "සමාගම් සහ ශාඛා එකම පද්ධතියක"]],
 feats: [
  ["people", "පාරිභෝගිකයින්", "ජා.හැ.අ. (පැරණි සහ නව) පරීක්ෂාව සමඟ පාරිභෝගිකයින් ලියාපදිංචි කරන්න. ජංගම, ලිපිනය, ආදායම සහ ලේඛන. ජා.හැ.අ., දුරකථන සහ නම අනුව අනුපිටපත් හඳුනා ගනී."],
  ["box-seam", "ණය නිෂ්පාදන", "ඔබේම ණය නිෂ්පාදන සාදන්න: ස්ථාවර, හීන වන ශේෂ හෝ අවසානයේ ගෙවන පොලිය, දිනපතා සිට මාසික වාරික, ගාස්තු, දඩ සහ අනුමත මට්ටම්."],
  ["sliders", "විශේෂ (Custom) ණය", "එක් පාරිභෝගිකයෙකුට විශේෂ කොන්දේසි අවශ්‍යද? “Custom loan” තෝරා පොලිය, ගාස්තු සහ දඩය ඇතුළත් කරන්න. නව නිෂ්පාදනයක් අවශ්‍ය නැත.", 1],
  ["clipboard-check", "අයදුම්පත් සහ අනුමැතිය", "නිලධාරියා අයදුම් කරයි, ණය නිලධාරියා සුදුසුකම් සහ ගෙවීමේ හැකියාව පරීක්ෂා කරයි, කළමනාකරු අනුමත කරයි. ඇපකරුවන්, ඇප සහ ලේඛන එක් කළ හැක."],
  ["cash-coin", "ණය නිකුතුව සහ රිසිට්පත්", "මුදල්, බැංකු හෝ චෙක්පත් මගින් ණය ලබා දී ගිවිසුම මුද්‍රණය කරන්න. ගෙවීම් ලබාගෙන ශේෂය සහිත රිසිට්පත් මුද්‍රණය කරන්න."],
  ["diagram-3", "මධ්‍යස්ථාන සහ කණ්ඩායම්", "කාන්තා කණ්ඩායම් රැස්වීම් දිනයක් සහිත මධ්‍යස්ථාන යටතේ සංවිධානය කරන්න. සාමාජිකයින්ගේ ණය රැස්වීමේදී එකවර එකතු කෙරේ."],
  ["people-fill", "මධ්‍යස්ථාන එකතුව", "අයකැමි මධ්‍යස්ථානයක් විවෘත කළ විට සෑම සාමාජිකයෙකුගේම වාරිකය දැනටමත් පුරවා ඇත. එක් බොත්තමකින් සියල්ලන්ගේම ගෙවීම් ඇතුළත් වේ."],
  ["phone", "Offline ක්ෂේත්‍ර යෙදුම", "සංඥා නැතිව වුවද නිලධාරීන්ට දුරකථනයෙන් මුදල් එකතු කළ හැක. සංඥා ලැබුණු විට ගෙවීම් ස්වයංක්‍රීයව යවයි."],
  ["exclamation-triangle", "හිඟ සහ අයකර ගැනීම", "දින ගණන අනුව ප්‍රමාද ණය බලන්න, අයකර ගැනීමේ ගොනු විවෘත කරන්න, ගෘහ සංචාර හා ඇමතුම් සටහන් කර ගෙවීමේ පොරොන්දු අනුගමනය කරන්න."],
  ["journal-text", "ගිණුම්කරණය", "සෑම ගෙවීමක්ම ස්වයංක්‍රීයව ගිණුම් පොත්වලට යයි. මුදල් පොත, ලෙජරය, ශේෂ පිරික්සුම, ලාභ අලාභ සහ ශේෂ පත්‍රය සූදානම්."],
  ["bar-chart", "වාර්තා", "අවදානම් ණය කළඹ, නිකුතු, එකතු කිරීම්, නිලධාරී කාර්ය සාධනය, මධ්‍යස්ථාන වාර්තා සහ තවත්. මුද්‍රණය හෝ CSV ලෙස බාගන්න."],
  ["chat-dots", "පාරිභෝගිකයින්ට SMS", "Dialog eSMS හරහා ගෙවීම් රිසිට්, වාරික මතක් කිරීම් සහ හිඟ දැනුම්දීම් පාරිභෝගිකයාගේ භාෂාවෙන්. සෑම සමාගමකටම තමන්ගේම ගිණුමක්."],
  ["envelope", "ඊමේල්", "මුරපද යළි සැකසීම් සහ යාවත්කාලීන දැනුම්දීම් ඔබේම තැපැල් සේවාදායකය හරහා."],
  ["shield-lock", "ආරක්ෂාව සහ විගණනය", "භූමිකා සහ අවසර, ශාඛා සීමා, පියවර දෙකේ පිවිසුම, අනුමත සීමා සහ වෙනස් කළ නොහැකි සම්පූර්ණ විගණන ලොගය."],
  ["buildings", "සමාගම් බොහොමයක්", "එකම ස්ථාපනයක ණය සමාගම් බොහොමයක්. සෑම එකකටම තමන්ගේම කාර්ය මණ්ඩලය, දත්ත, දායකත්වය සහ SMS ගිණුම."],
  ["cloud-arrow-down", "පහසු යාවත්කාලීන කිරීම්", "පරිපාලක update ZIP ගොනුව උඩුගත කරයි. FINCORE ගොනු උපස්ථ කර, දත්ත ගබඩාව යාවත්කාලීන කරයි; අවශ්‍ය නම් ආපසු හැරවිය හැක."]
 ],
 tours: [
  ["dashboard", "උපකරණ පුවරුව", "අද ව්‍යාපාරය එක බැල්මෙන්", ["පාරිභෝගිකයින්, ක්‍රියාකාරී ණය, අද ගෙවිය යුතු සහ අද එකතු කළ මුදල", "එකතු කිරීම්, නිකුතු සහ ණය කළඹේ ගුණාත්මකභාවය පිළිබඳ ප්‍රස්ථාර", "ශාඛා සහ නිලධාරී කාර්ය සාධන වගු"]],
  ["customer", "පාරිභෝගිකයින්", "සෑම පාරිභෝගිකයෙකුටම එක් පිටුවක්", ["ජා.හැ.අ. පරීක්ෂා කර උපන් දිනය සහ ස්ත්‍රී/පුරුෂ භාවය කියවා ගනී", "සියලු ණය, අයදුම්පත්, ගෙවීම්, සටහන් සහ ලේඛන", "මෙතැනින්ම නව ණය අයදුම්පතක් අරඹන්න"]],
  ["custom-loan", "නව ණය", "නිෂ්පාදනයක් හෝ විශේෂ කොන්දේසි සමඟ අයදුම් කරන්න", ["නිෂ්පාදනයක් හෝ “Custom loan” තෝරා ඔබේම පොලිය, ගාස්තු සහ දඩය ඇතුළත් කරන්න", "ඇතුළත් කරන විටම ආපසු ගෙවීමේ සැලැස්ම පෙන්වයි", "කෙටුම්පතක් ලෙස සුරකින්න හෝ අනුමැතියට යවන්න"]],
  ["center-collect", "මධ්‍යස්ථාන එකතුව", "මුළු මධ්‍යස්ථානයම එකවර", ["සාමාජිකයින් කණ්ඩායම් අනුව, සෑම වාරිකයක්ම දැනටමත් පුරවා ඇත", "නොපැමිණි අය සලකුණු කරන්න, ඕනෑම මුදලක් වෙනස් කරන්න", "එක් බොත්තමකින් සියලු ගෙවීම් එක් කාණ්ඩයක් ලෙස, මුද්‍රණය කළ හැකි පත්‍රයක් සමඟ"]],
  ["loan", "ණය ගිණුම", "ණයක් පිළිබඳ සියල්ල", ["මුල් මුදල, ඉතිරි ශේෂය, හිඟ සහ ඊළඟ ගෙවීමේ දිනය", "ගෙවූ සහ ගෙවීමට ඇති වාරික සහිත සම්පූර්ණ සැලැස්ම", "ගෙවීම් ලබාගැනීම, කලින් පියවීම, නැවත සැලසුම් කිරීම සහ ලේඛන"]],
  ["recovery", "අයකර ගැනීම", "ප්‍රමාද වූ අය දැන ක්‍රියා කරන්න", ["ප්‍රමාද ණය දින 1-7, 8-30, 31-60, 61-90 සහ 91+ ලෙස", "අයකර ගැනීමේ ගොනු, සංචාර, ඇමතුම් සහ ගෙවීමේ පොරොන්දු", "අයකර ගැනීමේ කණ්ඩායමට ලැයිස්තුව බාගන්න"]],
  ["sinhala", "ඔබේ භාෂාව", "සිංහල සහ දෙමළ තිර", ["සෑම පරිශීලකයෙකුටම ඉංග්‍රීසි, සිංහල හෝ දෙමළ තෝරා ගත හැක", "භාෂා තුනෙන්ම SMS ආකෘති", "රිසිට්පත් සහ වාර්තා සමාගමේ භාෂාවට"]],
  ["platform", "වේදිකා පරිපාලනය", "සමාගම් බොහොමයක් පවත්වන්න", ["සමාගම් සාදා සැලසුම් සහ දායකත්ව සකසන්න", "එක් එක් සමාගමේ SMS ගිණුම සකසා මාසික SMS භාවිතය බලන්න", "යාවත්කාලීන උඩුගත කරන්න, demo දත්ත සහ පද්ධති සෞඛ්‍යය පාලනය කරන්න"]]
 ],
 steps: [
  ["සමාගම සකසන්න", "ශාඛා, කාර්ය මණ්ඩලය සහ ඔවුන්ගේ භූමිකා, ණය නිෂ්පාදන සහ SMS යවන්නාගේ නම එක් කරන්න."],
  ["පාරිභෝගිකයා ලියාපදිංචි කරන්න", "ජා.හැ.අ., ජංගම අංකය සහ ලිපිනය ඇතුළත් කරන්න. කණ්ඩායම් ණය නම් මධ්‍යස්ථානයට සහ කණ්ඩායමට එක් කරන්න."],
  ["ණය සඳහා අයදුම් කරන්න", "නිලධාරියා නිෂ්පාදනයක් හෝ විශේෂ කොන්දේසි තෝරා, සැලැස්ම බලා ඇපකරුවන් සහ ලේඛන එක් කරයි."],
  ["පරීක්ෂා කර අනුමත කරන්න", "FINCORE සුදුසුකම් සහ ගෙවීමේ හැකියාව පෙන්වයි. අනුමත කරන්නාට මුදල, කාලය හෝ පොලිය වෙනස් කළ හැක."],
  ["ණය නිකුත් කරන්න", "අයකැමි මුදල් ලබා දෙයි. ගාස්තු අඩු කර, සැලැස්ම ස්ථිර කර, ගිණුම් ඇතුළත් කර පාරිභෝගිකයාට SMS යයි."],
  ["එකතු කර අයකර ගන්න", "කවුන්ටරයේදී, මධ්‍යස්ථාන රැස්වීමේදී හෝ ක්ෂේත්‍ර යෙදුමෙන් එකතු කරන්න. ප්‍රමාද ණය ස්වයංක්‍රීයව අයකර ගැනීමට යයි."]
 ],
 phones: [["m-field", "අද පාරිභෝගික ලැයිස්තුව"], ["m-field-center", "මධ්‍යස්ථානය තෝරන්න"], ["m-center-modal", "මුළු මධ්‍යස්ථානයම එකතු කරන්න"]],
 setup: ["Chrome (Android) හෝ Safari (iPhone) හි ඔබේ FINCORE ලිපිනය විවෘත කර පිවිසෙන්න.", "එකතු කිරීම් → ක්ෂේත්‍ර එකතු කිරීම වෙත යන්න.", "Android: මෙනුව ⋮ → Install app. iPhone: Share → Add to Home Screen.", "සංඥා ඇති විට නව FINCORE අයිකනය විවෘත කර Refresh list ඔබන්න."],
 day: ["කාර්යාලයෙන් පිටවීමට පෙර අද ගෙවිය යුතු දේ ලබා ගැනීමට Refresh list ඔබන්න.", "පාරිභෝගිකයාගෙන් එකතු කරන්න, නැත්නම් රැස්වීමේදී Collect center ඔබන්න. සංඥා නැතිව ක්‍රියා කරයි.", "සංඥා ලැබුණු විට, සෑම මිනිත්තුවකටම, හෝ Sync එබූ විට ඇතුළත් කිරීම් යැවේ.", "සෑම ගෙවීමකටම රිසිට් අංකයක් ලැබේ. කාර්යාලයට එය එකතු කිරීම් යටතේ පෙනේ."],
 roles: [["සමාගම් පරිපාලක", "සමාගම, ශාඛා, කාර්ය මණ්ඩලය, නිෂ්පාදන සහ සැකසුම් සකසයි"], ["ශාඛා කළමනාකරු", "තම සීමාව තුළ ණය අනුමත කරයි, ශාඛාවේ හිඟ සහ එකතු කිරීම් අධීක්ෂණය කරයි"], ["ණය නිලධාරී", "පාරිභෝගිකයින් ලියාපදිංචි කරයි, අයදුම්පත් සාදයි, මධ්‍යස්ථාන පවත්වයි, ක්ෂේත්‍රයේ එකතු කරයි"], ["ණය පරීක්ෂණ නිලධාරී", "අයදුම්පත් පරීක්ෂා කර අනුමත කරයි හෝ ආපසු යවයි"], ["අයකැමි", "ණය නිකුත් කරයි, ගෙවීම් ලබා ගනී, මධ්‍යස්ථාන එකතු කිරීම් ඇතුළත් කරයි"], ["එකතු කිරීමේ සහ අයකර ගැනීමේ නිලධාරීන්", "ජංගම යෙදුමෙන් එකතු කරයි, ප්‍රමාද පාරිභෝගිකයින් හමු වී ගෙවීමේ පොරොන්දු සටහන් කරයි"], ["ගණකාධිකාරී", "වියදම් ඇතුළත් කරයි, මුදල් පොත පරීක්ෂා කරයි, මූල්‍ය වාර්තා මුද්‍රණය කරයි"], ["විගණක", "සියල්ල බැලිය හැක, නමුත් කිසිවක් වෙනස් කළ නොහැක"]],
 gal: [["dashboard", "උපකරණ පුවරුව"], ["customer", "පාරිභෝගික පැතිකඩ"], ["custom-loan", "විශේෂ කොන්දේසි සහිත නව ණය"], ["application", "පරීක්ෂා සහිත අයදුම්පත"], ["loan", "ණය ගිණුම සහ සැලැස්ම"], ["center", "කණ්ඩායම් සහිත මධ්‍යස්ථානය"], ["center-collect", "මධ්‍යස්ථාන එකතුව"], ["recovery", "හිඟ සහ අයකර ගැනීම"], ["accounting", "ලාභ අලාභ"], ["reports", "අවදානම් ණය කළඹ වාර්තාව"], ["sms", "SMS ලොගය"], ["sinhala", "සිංහල උපකරණ පුවරුව"], ["platform", "සමාගම් (වේදිකා පරිපාලනය)"], ["updates", "පද්ධති යාවත්කාලීන"], ["demo-data", "Demo දත්ත"], ["setup-wizard", "ස්ථාපන විශාරදයා"], ["m-field", "ක්ෂේත්‍ර යෙදුම"], ["m-center-modal", "දුරකථනයෙන් මධ්‍යස්ථාන එකතුව"], ["m-dashboard", "දුරකථනයේ උපකරණ පුවරුව"], ["m-customers", "දුරකථනයේ පාරිභෝගිකයින්"]],
 opts: [["පහසුම", "බ්‍රව්සරයේ ස්ථාපන විශාරදයා", ["fincore ෆෝල්ඩරය ඔබේ hosting වෙත උඩුගත කරන්න.", "cPanel තුළ හිස් දත්ත ගබඩාවක් සාදන්න.", "ඔබේ වෙබ් අඩවිය විවෘත කරන්න. විශාරදයා සේවාදායකය පරීක්ෂා කර දත්ත ගබඩා විස්තර අසයි.", "පරිපාලක මුරපදය තෝරා, අවශ්‍ය නම් Install demo data ලකුණු කර Install ඔබන්න."]], ["විධාන පේළිය නැතිව", "සූදානම් දත්ත ගබඩාවක් ආයාත කරන්න", ["දත්ත ගබඩාවක් සාදා phpMyAdmin → Import විවෘත කරන්න.", "fincore_demo.sql (demo දත්ත සමඟ) හෝ fincore_empty.sql ආයාත කරන්න.", "config.local.example.php පිටපත් කර config.local.php ලෙස නම් කර දත්ත ගබඩා විස්තර ඇතුළත් කරන්න.", "superadmin / Admin@12345 ලෙස පිවිස නව මුරපදයක් දමන්න."]], ["IT කාර්ය මණ්ඩලයට", "විධාන පේළිය", ["config/config.local.php හි දත්ත ගබඩා විස්තර දමන්න.", "php database/install.php --demo ධාවනය කරන්න", "දිනපතා කාර්යය එක් කරන්න: php cron/daily.php", "පසු යාවත්කාලීන: පරිපාලක ලෙස update ZIP උඩුගත කරන්න."]]],
 faqs: [["ක්ෂේත්‍ර නිලධාරීන්ට සෑම විටම අන්තර්ජාලය අවශ්‍යද?", "නැත. උදේ දවසේ ලැයිස්තුව ලබා ගැනීමට සහ පසුව ඇතුළත් කිරීම් යැවීමට පමණක් සංඥා අවශ්‍යයි. ඒ අතර සංඥා නැතිව එකතු කළ හැක. ගෙවීම් දුරකථනයේ ආරක්ෂිතව රැඳී එක් වරක් පමණක් යැවේ."], ["ණය නිෂ්පාදනයක් නොසාදා ණයක් දිය හැකිද?", "ඔව්. නව අයදුම්පතේ “Custom loan – enter terms” තෝරා එම පාරිභෝගිකයාට පොලී ක්‍රමය, අනුපාතය, ගාස්තු, දඩය සහ ඇපකරුවන් ඇතුළත් කරන්න. එයද අනුමැතිය හරහා යයි."], ["සහාය දක්වන භාෂා මොනවාද?", "ඉංග්‍රීසි, සිංහල සහ දෙමළ. සෑම පරිශීලකයෙකුම තම භාෂාව තෝරයි, SMS පාරිභෝගිකයාගේ භාෂාවෙන් යැවේ."], ["එක් ස්ථාපනයක් සමාගම් කිහිපයකට භාවිත කළ හැකිද?", "ඔව්. වේදිකා පරිපාලක සමාගම් සාදයි. සෑම සමාගමකටම තමන්ගේම කාර්ය මණ්ඩලය, ශාඛා, පාරිභෝගිකයින්, සැකසුම් සහ SMS ගිණුම ඇත; වෙනත් සමාගම්වල දත්ත නොපෙනේ."], ["SMS යවන්නේ කෙසේද?", "Dialog eSMS සේවාව හරහා. සෑම සමාගමක්ම තම eSMS පරිශීලක නාමය, මුරපදය සහ යවන්නාගේ නම ඇතුළත් කරයි; නැත්නම් පරිපාලක ඉඩ දෙන්නේ නම් පොදු ගිණුම භාවිත කරයි."], ["මගේ දත්ත ආරක්ෂිතද?", "සෑම පරිශීලකයෙකුටම භූමිකාවක් සහ ශාඛා සීමා ඇත, පියවර දෙකේ පිවිසුම ඇත, වැදගත් ක්‍රියා අනුමැතිය අවශ්‍ය වේ, සෑම වෙනසක්ම වෙනස් කළ නොහැකි විගණන ලොගයේ සටහන් වේ. ලේඛන පොදු වෙබ් ෆෝල්ඩරයෙන් පිටත ගබඩා වේ."], ["නව සංස්කරණ ලබා ගන්නේ කෙසේද?", "වේදිකා පරිපාලක පද්ධති යාවත්කාලීන යටතේ update ZIP උඩුගත කරයි. FINCORE එය පරීක්ෂා කර, පැරණි ගොනු උපස්ථ කර, දත්ත ගබඩාව යාවත්කාලීන කර පරිශීලකයින්ට නව දේ පෙන්වයි. ආපසු හැරවිය හැක."], ["පොලිය නිවැරදිව ගණනය කරයිද?", "පොලිය, ගාස්තු සහ දඩ ශත දක්වා නිවැරදිව ස්ථාවර, හීන වන ශේෂ හෝ අවසාන ගෙවීම් ක්‍රම මගින් ගණනය කෙරේ; ගණකය ස්වයංක්‍රීය පරීක්ෂණ මගින් තහවුරු කර ඇත."]],
 t: {nav_features: "විශේෂාංග", nav_tour: "චාරිකාව", nav_how: "ක්‍රියා කරන ආකාරය", nav_field: "ජංගම යෙදුම", nav_screens: "තිර රූප", nav_install: "ස්ථාපනය", nav_faq: "ප්‍රශ්න",
  hero_t: "ශ්‍රී ලංකාවේ ක්ෂුද්‍ර මූල්‍ය ආයතන සඳහා සරල ණය කළමනාකරණය", hero_p: "FINCORE ඔබේ සම්පූර්ණ ණය ව්‍යාපාරයම එක තැනකින් පවත්වයි: පාරිභෝගිකයින්, ණය, මධ්‍යස්ථාන කණ්ඩායම් එකතු කිරීම්, ක්ෂේත්‍ර නිලධාරීන් සඳහා offline ජංගම යෙදුම, අයකර ගැනීම, ගිණුම්, වාර්තා සහ SMS. ඔබේ කාර්ය මණ්ඩලයට ඉංග්‍රීසි, සිංහල හෝ දෙමළ භාෂාවෙන් භාවිත කළ හැක.",
  cta_try: "Demo එක උත්සාහ කරන්න", cta_tour: "ක්‍රියා කරන ආකාරය බලන්න", chip1: "English · සිංහල · தமிழ்", chip2: "ක්ෂේත්‍රයේ offline ක්‍රියා කරයි", chip3: "සමාගම් බොහොමයක්, එක් පද්ධතියක්", chip4: "Dialog eSMS ඇතුළත්",
  hero_badge: "මධ්‍යස්ථාන රැස්වීමේදී offline එකතු කර, සංඥා ලැබුණු විට <b>යවයි</b>",
  feat_t: "ණය සමාගමකට අවශ්‍ය සියල්ල", feat_p: "පළමු පාරිභෝගික ලියාපදිංචියේ සිට අවසාන රිසිට්පත දක්වා සෑම පියවරක්ම FINCORE තුළ ඇත. එය කරන දේ සරල වචනවලින්.",
  tour_t: "ප්‍රධාන තිර හරහා චාරිකාවක්", tour_p: "මේවා නියැදි දත්ත සහිත සැබෑ තිර වේ. විශාලව බැලීමට ඕනෑම පින්තූරයක් ක්ලික් කරන්න.",
  how_t: "පියවරෙන් පියවර ක්‍රියා කරන ආකාරය", how_p: "FINCORE තුළ ණයක සාමාන්‍ය ගමන මෙයයි. සෑම පියවරක්ම නිවැරදි පුද්ගලයා විසින් ඔවුන්ගේ නම සහ වේලාව සමඟ සටහන් වේ.",
  fa_t: "සංඥා නැතිව වුවද ක්ෂේත්‍ර නිලධාරීන් සඳහා ජංගම යෙදුම", fa_p: "නිලධාරීන් පාරිභෝගිකයාගේ නිවසේදී හෝ මධ්‍යස්ථාන රැස්වීමේදී දුරකථනයෙන් එකතු කරයි. App store එකෙන් බාගත කිරීමට අවශ්‍ය නැත: දුරකථන බ්‍රව්සරයේ FINCORE විවෘත කර මුල් තිරයට එක් කරන්න.",
  fa_s_t: "දුරකථනය සකසන්න (එක් වරක්)", fa_d_t: "සෑම දිනකම", fa_note: "සෑම ඇතුළත් කිරීමකටම තමන්ගේම හැඳුනුම්පතක් ඇති බැවින්, යවන අතරතුර සංඥා බිඳුණත් එය එක් වරක් පමණක් ඇතුළත් වේ. යවන තුරු ඇතුළත් කිරීම් දුරකථනයේ ආරක්ෂිතව රැඳේ.",
  roles_t: "FINCORE භාවිත කරන්නේ කවුද", roles_p: "සෑම කාර්ය මණ්ඩල සාමාජිකයෙකුම තමන්ගේම පරිශීලක නාමයෙන් පිවිසෙන අතර, තම භූමිකාවට සහ ශාඛාවලට අවසර ඇති දේ පමණක් දකී.", th_role: "භූමිකාව", th_does: "ඔවුන් කරන දේ",
  gal_t: "තිර රූප", gal_p: "ඇඟිල්ලෙන් අදින්න හෝ ඊතල භාවිත කරන්න. සම්පූර්ණ ප්‍රමාණයෙන් විවෘත කිරීමට පින්තූරය ක්ලික් කරන්න.",
  in_t: "ඔබට කැමති ආකාරයට ස්ථාපනය කරන්න", in_p: "FINCORE සඳහා සාමාන්‍ය වෙබ් hosting ප්‍රමාණවත්: PHP 8.1 හෝ ඉහළ සහ MySQL 5.7+ හෝ MariaDB 10.4+, බොහෝ cPanel hosting සේවා ලබා දෙන දේ. ජංගම යෙදුම offline ක්‍රියා කිරීමට HTTPS භාවිත කරන්න.",
  demo_t: "Demo සමාගම් උත්සාහ කරන්න", demo_p: "Demo දත්ත සමඟ ස්ථාපනය කර මෙම ඕනෑම පරිශීලකයෙකු ලෙස පිවිසෙන්න. සෑම demo මුරපදයක්ම Demo@1234.", demo1: "කණ්ඩායම් සහිත මධ්‍යස්ථාන සහ පුද්ගලික, ව්‍යාපාරික සහ දෛනික ණය", demo2: "සතිපතා මධ්‍යස්ථාන කණ්ඩායම් ණය, සිංහල තිර", demo3: "ව්‍යාපාරික, වාහන, රන් සහ පුද්ගලික ණය",
  faq_t: "නිතර අසන ප්‍රශ්න", end_t: "ඔබේ ණය FINCORE මත පවත්වන්න සූදානම්ද?", end_p: "මිනිත්තු කිහිපයකින් ඔබේම hosting මත ස්ථාපනය කර, demo සමාගම් තුන උත්සාහ කර, පසුව ඔබේ සමාගම එක් කරන්න.", end_b: "අරඹන්න",
  foot: "FINCORE 1.3.0 · ක්ෂුද්‍ර මූල්‍ය සඳහා ණය කළමනාකරණ මෘදුකාංගය · ඉංග්‍රීසි, සිංහල සහ දෙමළ"}
},
ta: {
 facts: [["3 மொழிகள்", "ஆங்கிலம், சிங்களம், தமிழ்"], ["Offline", "சிக்னல் இல்லாமல் வசூலித்து பின்னர் அனுப்பும்"], ["ஒரே கிளிக்", "முழு மையத்தின் வசூலையும் பதிவு செய்ய"], ["பல", "நிறுவனங்களும் கிளைகளும் ஒரே அமைப்பில்"]],
 feats: [
  ["people", "வாடிக்கையாளர்கள்", "தேசிய அடையாள அட்டை (பழைய, புதிய) சரிபார்ப்புடன் வாடிக்கையாளர்களைப் பதிவு செய்யுங்கள். கைபேசி, முகவரி, வருமானம், ஆவணங்கள். அடையாள அட்டை, கைபேசி, பெயர் மூலம் இரட்டைப் பதிவுகள் கண்டறியப்படும்."],
  ["box-seam", "கடன் திட்டங்கள்", "உங்கள் சொந்த கடன் திட்டங்களை உருவாக்குங்கள்: நிலையான, குறையும் நிலுவை அல்லது இறுதியில் செலுத்தும் வட்டி, தினசரி முதல் மாதாந்த தவணைகள், கட்டணங்கள், அபராதங்கள், அனுமதி நிலைகள்."],
  ["sliders", "சிறப்பு (Custom) கடன்கள்", "ஒரு வாடிக்கையாளருக்கு சிறப்பு நிபந்தனைகள் வேண்டுமா? “Custom loan” தேர்ந்தெடுத்து வட்டி, கட்டணம், அபராதத்தை உள்ளிடுங்கள். புதிய திட்டம் தேவையில்லை.", 1],
  ["clipboard-check", "விண்ணப்பங்களும் அனுமதியும்", "அலுவலர் விண்ணப்பிக்கிறார், கடன் அலுவலர் தகுதியும் செலுத்தும் திறனும் சரிபார்க்கிறார், மேலாளர் அனுமதிக்கிறார். பிணையாளர்கள், அடமானம், ஆவணங்கள் இணைக்கலாம்."],
  ["cash-coin", "கடன் வழங்கலும் ரசீதுகளும்", "பணம், வங்கி அல்லது காசோலை மூலம் வழங்கி ஒப்பந்தத்தை அச்சிடுங்கள். கொடுப்பனவுகளைப் பெற்று நிலுவையுடன் ரசீது அச்சிடுங்கள்."],
  ["diagram-3", "மையங்களும் குழுக்களும்", "பெண்கள் குழுக்களை கூட்ட நாளுடன் கூடிய மையங்களாக ஒழுங்கமையுங்கள். உறுப்பினர்களின் கடன்கள் கூட்டத்தில் ஒன்றாக வசூலிக்கப்படும்."],
  ["people-fill", "மைய வசூல்", "காசாளர் ஒரு மையத்தைத் திறந்ததும் ஒவ்வொரு உறுப்பினரின் தவணையும் ஏற்கனவே நிரப்பப்பட்டிருக்கும். ஒரே பொத்தானில் அனைவரின் கொடுப்பனவும் பதிவாகும்."],
  ["phone", "Offline களப் பயன்பாடு", "சிக்னல் இல்லாவிட்டாலும் அலுவலர்கள் கைபேசியில் வசூலிக்கலாம். சிக்னல் கிடைத்ததும் கொடுப்பனவுகள் தானாக அனுப்பப்படும்."],
  ["exclamation-triangle", "நிலுவையும் மீட்பும்", "தாமத நாட்களின்படி நிலுவைக் கடன்களைப் பாருங்கள், மீட்புக் கோப்புகளைத் திறந்து, வருகைகள், அழைப்புகள், செலுத்தும் வாக்குறுதிகளைப் பின்தொடருங்கள்."],
  ["journal-text", "கணக்கியல்", "ஒவ்வொரு கொடுப்பனவும் தானாகக் கணக்குகளில் பதிவாகும். காசுப் புத்தகம், பேரேடு, சோதனை நிலுவை, இலாப நட்டம், ஐந்தொகை தயார்."],
  ["bar-chart", "அறிக்கைகள்", "ஆபத்தில் உள்ள கடன் தொகுப்பு, வழங்கல்கள், வசூல்கள், அலுவலர் செயல்திறன், மைய அறிக்கைகள் மற்றும் பல. அச்சிடலாம் அல்லது CSV ஆக பதிவிறக்கலாம்."],
  ["chat-dots", "வாடிக்கையாளருக்கு SMS", "Dialog eSMS மூலம் கொடுப்பனவு ரசீது, தவணை நினைவூட்டல், நிலுவை அறிவிப்புகள் வாடிக்கையாளரின் மொழியில். ஒவ்வொரு நிறுவனத்துக்கும் சொந்த கணக்கு."],
  ["envelope", "மின்னஞ்சல்", "கடவுச்சொல் மீட்டமைப்பும் புதுப்பிப்பு அறிவிப்புகளும் உங்கள் சொந்த அஞ்சல் சேவையகம் மூலம்."],
  ["shield-lock", "பாதுகாப்பும் தணிக்கையும்", "பங்குகளும் அனுமதிகளும், கிளை வரம்புகள், இரு-படி உள்நுழைவு, அனுமதி வரம்புகள், மாற்ற முடியாத முழு தணிக்கைப் பதிவு."],
  ["buildings", "பல நிறுவனங்கள்", "ஒரே நிறுவலில் பல கடன் நிறுவனங்கள். ஒவ்வொன்றுக்கும் சொந்த ஊழியர்கள், தரவு, சந்தா, SMS கணக்கு."],
  ["cloud-arrow-down", "எளிதான புதுப்பிப்புகள்", "நிர்வாகி update ZIP கோப்பைப் பதிவேற்றுகிறார். FINCORE கோப்புகளைக் காப்புப் பிரதி எடுத்து, தரவுத்தளத்தைப் புதுப்பிக்கும்; தேவைப்பட்டால் திரும்பப் பெறலாம்."]
 ],
 tours: [
  ["dashboard", "முகப்புப் பலகை", "இன்றைய வணிகம் ஒரே பார்வையில்", ["வாடிக்கையாளர்கள், செயலில் உள்ள கடன்கள், இன்று செலுத்த வேண்டியதும் வசூலானதும்", "வசூல், வழங்கல், கடன் தொகுப்பின் தரம் பற்றிய வரைபடங்கள்", "கிளை மற்றும் அலுவலர் செயல்திறன் அட்டவணைகள்"]],
  ["customer", "வாடிக்கையாளர்கள்", "ஒவ்வொரு வாடிக்கையாளருக்கும் ஒரு பக்கம்", ["அடையாள அட்டை சரிபார்க்கப்பட்டு பிறந்த தேதியும் பாலினமும் அதிலிருந்து எடுக்கப்படும்", "அனைத்து கடன்கள், விண்ணப்பங்கள், கொடுப்பனவுகள், குறிப்புகள், ஆவணங்கள்", "இங்கிருந்தே புதிய கடன் விண்ணப்பத்தைத் தொடங்கலாம்"]],
  ["custom-loan", "புதிய கடன்", "திட்டத்துடன் அல்லது சிறப்பு நிபந்தனைகளுடன் விண்ணப்பிக்கவும்", ["ஒரு திட்டத்தை அல்லது “Custom loan” தேர்ந்தெடுத்து சொந்த வட்டி, கட்டணம், அபராதம் உள்ளிடுங்கள்", "தட்டச்சு செய்யும்போதே திருப்பிச் செலுத்தும் அட்டவணை காட்டப்படும்", "வரைவாகச் சேமிக்கவும் அல்லது அனுமதிக்கு அனுப்பவும்"]],
  ["center-collect", "மைய வசூல்", "முழு மையத்தையும் ஒரே முறையில்", ["உறுப்பினர்கள் குழுவாக, ஒவ்வொரு தவணையும் ஏற்கனவே நிரப்பப்பட்டுள்ளது", "வராதவர்களைக் குறியிடுங்கள், எந்தத் தொகையையும் மாற்றுங்கள்", "ஒரே பொத்தானில் அனைத்து கொடுப்பனவுகளும் ஒரு தொகுதியாக, அச்சிடக்கூடிய தாளுடன்"]],
  ["loan", "கடன் கணக்கு", "ஒரு கடன் பற்றிய அனைத்தும்", ["மூலத்தொகை, மீதி, நிலுவை, அடுத்த செலுத்தும் தேதி", "செலுத்திய மற்றும் நிலுவையில் உள்ள தவணைகளுடன் முழு அட்டவணை", "கொடுப்பனவு பெறல், முன்கூட்டியே தீர்த்தல், மறு அட்டவணை, ஆவணங்கள்"]],
  ["recovery", "மீட்பு", "தாமதமானவர்களை அறிந்து செயல்படுங்கள்", ["நிலுவைக் கடன்கள் 1-7, 8-30, 31-60, 61-90, 91+ நாட்களாக", "மீட்புக் கோப்புகள், வருகைகள், அழைப்புகள், செலுத்தும் வாக்குறுதிகள்", "மீட்புக் குழுவுக்குப் பட்டியலைப் பதிவிறக்குங்கள்"]],
  ["sinhala", "உங்கள் மொழி", "சிங்கள, தமிழ் திரைகள்", ["ஒவ்வொரு பயனரும் ஆங்கிலம், சிங்களம் அல்லது தமிழைத் தேர்ந்தெடுக்கலாம்", "மூன்று மொழிகளிலும் SMS வார்ப்புருக்கள்", "ரசீதுகளும் அறிக்கைகளும் நிறுவனத்தின் மொழியில்"]],
  ["platform", "தள நிர்வாகம்", "பல நிறுவனங்களை நடத்துங்கள்", ["நிறுவனங்களை உருவாக்கி, திட்டங்களையும் சந்தாக்களையும் அமையுங்கள்", "ஒவ்வொரு நிறுவனத்தின் SMS கணக்கை அமைத்து மாதாந்த SMS பயன்பாட்டைப் பாருங்கள்", "புதுப்பிப்புகள் பதிவேற்றம், demo தரவு, அமைப்பு நிலை"]]
 ],
 steps: [
  ["நிறுவனத்தை அமையுங்கள்", "கிளைகள், ஊழியர்களும் அவர்களின் பங்குகளும், கடன் திட்டங்கள், SMS அனுப்புநர் பெயரைச் சேர்க்கவும்."],
  ["வாடிக்கையாளரைப் பதிவு செய்யுங்கள்", "அடையாள அட்டை, கைபேசி, முகவரியை உள்ளிடுங்கள். குழுக் கடன் என்றால் மையத்திலும் குழுவிலும் சேர்க்கவும்."],
  ["கடனுக்கு விண்ணப்பியுங்கள்", "அலுவலர் திட்டம் அல்லது சிறப்பு நிபந்தனைகளைத் தேர்ந்து, அட்டவணையைப் பார்த்து, பிணையாளர்களையும் ஆவணங்களையும் சேர்க்கிறார்."],
  ["சரிபார்த்து அனுமதியுங்கள்", "FINCORE தகுதி மற்றும் செலுத்தும் திறன் சோதனைகளைக் காட்டும். அனுமதிப்பவர் தொகை, காலம் அல்லது வட்டியை மாற்றலாம்."],
  ["கடன் வழங்குங்கள்", "காசாளர் பணம் வழங்குகிறார். கட்டணங்கள் கழிக்கப்பட்டு, அட்டவணை உறுதியாகி, கணக்குகள் பதிவாகி, வாடிக்கையாளருக்கு SMS செல்லும்."],
  ["வசூலித்து மீட்டெடுங்கள்", "கவுண்டரில், மையக் கூட்டத்தில் அல்லது களப் பயன்பாட்டில் வசூலியுங்கள். தாமதக் கடன்கள் தானாக மீட்புக்குச் செல்லும்."]
 ],
 phones: [["m-field", "இன்றைய வாடிக்கையாளர் பட்டியல்"], ["m-field-center", "மையத்தைத் தேர்ந்தெடுங்கள்"], ["m-center-modal", "முழு மையத்தையும் வசூலியுங்கள்"]],
 setup: ["Chrome (Android) அல்லது Safari (iPhone) இல் உங்கள் FINCORE முகவரியைத் திறந்து உள்நுழையுங்கள்.", "வசூல் → களப் வசூல் பகுதிக்குச் செல்லுங்கள்.", "Android: மெனு ⋮ → Install app. iPhone: Share → Add to Home Screen.", "சிக்னல் உள்ளபோது புதிய FINCORE ஐகானைத் திறந்து Refresh list அழுத்துங்கள்."],
 day: ["அலுவலகத்திலிருந்து புறப்படும் முன் இன்றைய நிலுவைகளைப் பெற Refresh list அழுத்துங்கள்.", "வாடிக்கையாளரிடம் வசூலியுங்கள் அல்லது கூட்டத்தில் Collect center அழுத்துங்கள். சிக்னல் இல்லாமலும் வேலை செய்யும்.", "சிக்னல் வந்ததும், ஒவ்வொரு நிமிடமும், அல்லது Sync அழுத்தும்போது பதிவுகள் அனுப்பப்படும்.", "ஒவ்வொரு பதிவுக்கும் ரசீது எண் கிடைக்கும். அலுவலகம் அதை வசூல் பகுதியில் காணும்."],
 roles: [["நிறுவன நிர்வாகி", "நிறுவனம், கிளைகள், ஊழியர்கள், திட்டங்கள், அமைப்புகளை அமைக்கிறார்"], ["கிளை மேலாளர்", "தன் வரம்புக்குள் கடன்களை அனுமதிக்கிறார், கிளையின் நிலுவையையும் வசூலையும் கண்காணிக்கிறார்"], ["கடன் அலுவலர்", "வாடிக்கையாளர்களைப் பதிவு செய்கிறார், விண்ணப்பங்கள் செய்கிறார், மையங்களை நடத்துகிறார், களத்தில் வசூலிக்கிறார்"], ["கடன் மதிப்பீட்டு அலுவலர்", "விண்ணப்பங்களைச் சரிபார்த்து அனுமதிக்கிறார் அல்லது திருப்பி அனுப்புகிறார்"], ["காசாளர்", "கடன் வழங்குகிறார், கொடுப்பனவுகளைப் பெறுகிறார், மைய வசூலைப் பதிவு செய்கிறார்"], ["வசூல் மற்றும் மீட்பு அலுவலர்கள்", "கைபேசிப் பயன்பாட்டில் வசூலிக்கிறார்கள், தாமத வாடிக்கையாளர்களைச் சந்தித்து வாக்குறுதிகளைப் பதிவு செய்கிறார்கள்"], ["கணக்காளர்", "செலவுகளைப் பதிவு செய்கிறார், காசுப் புத்தகத்தைச் சரிபார்க்கிறார், நிதி அறிக்கைகளை அச்சிடுகிறார்"], ["தணிக்கையாளர்", "அனைத்தையும் பார்க்கலாம், ஆனால் எதையும் மாற்ற முடியாது"]],
 gal: [["dashboard", "முகப்புப் பலகை"], ["customer", "வாடிக்கையாளர் விவரம்"], ["custom-loan", "சிறப்பு நிபந்தனைகளுடன் புதிய கடன்"], ["application", "சோதனைகளுடன் விண்ணப்பம்"], ["loan", "கடன் கணக்கும் அட்டவணையும்"], ["center", "குழுக்களுடன் மையம்"], ["center-collect", "மைய வசூல்"], ["recovery", "நிலுவையும் மீட்பும்"], ["accounting", "இலாப நட்டம்"], ["reports", "ஆபத்துக் கடன் தொகுப்பு அறிக்கை"], ["sms", "SMS பதிவு"], ["sinhala", "சிங்கள முகப்புப் பலகை"], ["platform", "நிறுவனங்கள் (தள நிர்வாகம்)"], ["updates", "அமைப்புப் புதுப்பிப்புகள்"], ["demo-data", "Demo தரவு"], ["setup-wizard", "நிறுவல் வழிகாட்டி"], ["m-field", "களப் பயன்பாடு"], ["m-center-modal", "கைபேசியில் மைய வசூல்"], ["m-dashboard", "கைபேசியில் முகப்புப் பலகை"], ["m-customers", "கைபேசியில் வாடிக்கையாளர்கள்"]],
 opts: [["மிக எளிது", "உலாவியில் நிறுவல் வழிகாட்டி", ["fincore கோப்புறையை உங்கள் hosting இல் பதிவேற்றுங்கள்.", "cPanel இல் வெற்றுத் தரவுத்தளம் ஒன்றை உருவாக்குங்கள்.", "உங்கள் இணையதளத்தைத் திறங்கள். வழிகாட்டி சேவையகத்தைச் சரிபார்த்து தரவுத்தள விவரங்களைக் கேட்கும்.", "நிர்வாகி கடவுச்சொல்லைத் தேர்ந்து, விரும்பினால் Install demo data குறியிட்டு Install அழுத்துங்கள்."]], ["கட்டளை வரி இல்லாமல்", "தயாரான தரவுத்தளத்தை இறக்குமதி செய்யுங்கள்", ["தரவுத்தளம் உருவாக்கி phpMyAdmin → Import திறங்கள்.", "fincore_demo.sql (demo தரவுடன்) அல்லது fincore_empty.sql இறக்குமதி செய்யுங்கள்.", "config.local.example.php ஐ config.local.php ஆக நகலெடுத்து தரவுத்தள விவரங்களை உள்ளிடுங்கள்.", "superadmin / Admin@12345 என உள்நுழைந்து புதிய கடவுச்சொல் அமையுங்கள்."]], ["IT ஊழியர்களுக்கு", "கட்டளை வரி", ["config/config.local.php இல் தரவுத்தள விவரங்களை அமையுங்கள்.", "php database/install.php --demo இயக்குங்கள்", "தினசரி பணியைச் சேர்க்கவும்: php cron/daily.php", "பின்னைய புதுப்பிப்புகள்: நிர்வாகியாக update ZIP பதிவேற்றுங்கள்."]]],
 faqs: [["கள அலுவலர்களுக்கு எப்போதும் இணையம் தேவையா?", "இல்லை. காலையில் அன்றைய பட்டியலைப் பெறவும் பின்னர் பதிவுகளை அனுப்பவும் மட்டுமே சிக்னல் தேவை. இடையில் சிக்னல் இல்லாமலே வசூலிக்கலாம். கொடுப்பனவுகள் கைபேசியில் பாதுகாப்பாகக் காத்திருந்து ஒரே முறை அனுப்பப்படும்."], ["கடன் திட்டம் உருவாக்காமல் கடன் வழங்கலாமா?", "ஆம். புதிய விண்ணப்பத்தில் “Custom loan – enter terms” தேர்ந்தெடுத்து அந்த வாடிக்கையாளருக்கான வட்டி முறை, வீதம், கட்டணம், அபராதம், பிணையாளர்களை உள்ளிடுங்கள். அதுவும் அனுமதி வழியாகச் செல்லும்."], ["எந்த மொழிகள் ஆதரிக்கப்படுகின்றன?", "ஆங்கிலம், சிங்களம், தமிழ். ஒவ்வொரு பயனரும் தன் மொழியைத் தேர்ந்தெடுக்கிறார்; SMS வாடிக்கையாளரின் மொழியில் அனுப்பப்படும்."], ["ஒரே நிறுவலைப் பல நிறுவனங்கள் பயன்படுத்தலாமா?", "ஆம். தள நிர்வாகி நிறுவனங்களை உருவாக்குகிறார். ஒவ்வொன்றுக்கும் சொந்த ஊழியர்கள், கிளைகள், வாடிக்கையாளர்கள், அமைப்புகள், SMS கணக்கு உண்டு; பிற நிறுவனங்களின் தரவைப் பார்க்க முடியாது."], ["SMS எப்படி அனுப்பப்படுகிறது?", "Dialog eSMS சேவை மூலம். ஒவ்வொரு நிறுவனமும் தன் eSMS பயனர்பெயர், கடவுச்சொல், அனுப்புநர் பெயரை உள்ளிடுகிறது; அல்லது நிர்வாகி அனுமதித்தால் பொதுக் கணக்கைப் பயன்படுத்தலாம்."], ["என் தரவு பாதுகாப்பானதா?", "ஒவ்வொரு பயனருக்கும் பங்கும் கிளை வரம்புகளும் உண்டு, இரு-படி உள்நுழைவு உண்டு, முக்கிய செயல்களுக்கு அனுமதி தேவை, ஒவ்வொரு மாற்றமும் மாற்ற முடியாத தணிக்கைப் பதிவில் எழுதப்படும். ஆவணங்கள் பொது இணையக் கோப்புறைக்கு வெளியே சேமிக்கப்படும்."], ["புதிய பதிப்புகளை எப்படிப் பெறுவது?", "தள நிர்வாகி அமைப்புப் புதுப்பிப்புகள் பகுதியில் update ZIP பதிவேற்றுகிறார். FINCORE அதைச் சரிபார்த்து, பழைய கோப்புகளைக் காப்புப் பிரதி எடுத்து, தரவுத்தளத்தைப் புதுப்பித்து, பயனர்களுக்குப் புதியவற்றைக் காட்டும். திரும்பப் பெறலாம்."], ["வட்டி சரியாகக் கணக்கிடப்படுகிறதா?", "வட்டி, கட்டணம், அபராதம் சதம் வரை துல்லியமாக நிலையான, குறையும் நிலுவை அல்லது இறுதிச் செலுத்தல் முறைகளில் கணக்கிடப்படுகிறது; கணிப்பான் தானியங்கிச் சோதனைகளால் உறுதிப்படுத்தப்பட்டுள்ளது."]],
 t: {nav_features: "அம்சங்கள்", nav_tour: "சுற்றுப்பார்வை", nav_how: "எப்படி வேலை செய்கிறது", nav_field: "கைபேசிப் பயன்பாடு", nav_screens: "திரைப்படங்கள்", nav_install: "நிறுவல்", nav_faq: "கேள்விகள்",
  hero_t: "இலங்கை நுண்நிதி நிறுவனங்களுக்கான எளிய கடன் முகாமைத்துவம்", hero_p: "FINCORE உங்கள் முழு கடன் வணிகத்தையும் ஒரே இடத்தில் நடத்துகிறது: வாடிக்கையாளர்கள், கடன்கள், மையக் குழு வசூல், கள அலுவலர்களுக்கான offline கைபேசிப் பயன்பாடு, மீட்பு, கணக்குகள், அறிக்கைகள், SMS. உங்கள் ஊழியர்கள் ஆங்கிலம், சிங்களம் அல்லது தமிழில் பயன்படுத்தலாம்.",
  cta_try: "Demo முயற்சிக்கவும்", cta_tour: "எப்படி வேலை செய்கிறது பாருங்கள்", chip1: "English · සිංහල · தமிழ்", chip2: "களத்தில் offline வேலை செய்யும்", chip3: "பல நிறுவனங்கள், ஒரே அமைப்பு", chip4: "Dialog eSMS உள்ளடக்கம்",
  hero_badge: "மையக் கூட்டத்தில் offline வசூலித்து, சிக்னல் வந்ததும் <b>அனுப்பப்பட்டது</b>",
  feat_t: "கடன் நிறுவனத்துக்குத் தேவையான அனைத்தும்", feat_p: "முதல் வாடிக்கையாளர் பதிவிலிருந்து கடைசி ரசீது வரை ஒவ்வொரு படியும் FINCORE இல் உள்ளது. அது செய்வதை எளிய சொற்களில் இங்கே காணலாம்.",
  tour_t: "முக்கிய திரைகளின் சுற்றுப்பார்வை", tour_p: "இவை மாதிரித் தரவுடன் கூடிய உண்மையான திரைகள். பெரிதாகப் பார்க்க எந்தப் படத்தையும் கிளிக் செய்யுங்கள்.",
  how_t: "படிப்படியாக எப்படி வேலை செய்கிறது", how_p: "FINCORE இல் ஒரு கடனின் வழக்கமான பயணம் இதுவே. ஒவ்வொரு படியும் சரியான நபரால் அவரின் பெயரும் நேரமும் பதிவுடன் செய்யப்படும்.",
  fa_t: "சிக்னல் இல்லாவிட்டாலும் கள அலுவலர்களுக்கான கைபேசிப் பயன்பாடு", fa_p: "அலுவலர்கள் வாடிக்கையாளரின் வீட்டில் அல்லது மையக் கூட்டத்தில் கைபேசியில் வசூலிக்கிறார்கள். App store இலிருந்து பதிவிறக்கத் தேவையில்லை: கைபேசி உலாவியில் FINCORE ஐத் திறந்து முகப்புத் திரையில் சேர்க்கவும்.",
  fa_s_t: "கைபேசியை அமையுங்கள் (ஒரு முறை)", fa_d_t: "ஒவ்வொரு நாளும்", fa_note: "ஒவ்வொரு பதிவுக்கும் தனி அடையாளம் உள்ளதால், அனுப்பும்போது சிக்னல் துண்டிக்கப்பட்டாலும் அது ஒரே முறை மட்டுமே பதிவாகும். அனுப்பப்படும் வரை பதிவுகள் கைபேசியில் பாதுகாப்பாக இருக்கும்.",
  roles_t: "FINCORE ஐப் பயன்படுத்துபவர்கள்", roles_p: "ஒவ்வொரு ஊழியரும் தன் சொந்த பயனர்பெயரில் உள்நுழைந்து, தன் பங்குக்கும் கிளைகளுக்கும் அனுமதிக்கப்பட்டதை மட்டுமே பார்க்கிறார்.", th_role: "பங்கு", th_does: "அவர்கள் செய்வது",
  gal_t: "திரைப்படங்கள்", gal_p: "விரலால் இழுக்கவும் அல்லது அம்புகளைப் பயன்படுத்தவும். முழு அளவில் திறக்கப் படத்தைக் கிளிக் செய்யுங்கள்.",
  in_t: "உங்கள் விருப்பப்படி நிறுவுங்கள்", in_p: "FINCORE க்கு சாதாரண இணைய hosting போதும்: PHP 8.1 அல்லது புதியது, MySQL 5.7+ அல்லது MariaDB 10.4+, பெரும்பாலான cPanel hosting வழங்குவது. கைபேசிப் பயன்பாடு offline வேலை செய்ய HTTPS பயன்படுத்துங்கள்.",
  demo_t: "Demo நிறுவனங்களை முயற்சியுங்கள்", demo_p: "Demo தரவுடன் நிறுவி இவர்களில் எவராகவும் உள்நுழையுங்கள். அனைத்து demo கடவுச்சொல்லும் Demo@1234.", demo1: "குழுக்களுடன் மையங்களும் தனிநபர், வணிக, தினசரி கடன்களும்", demo2: "வாராந்த மையக் குழுக் கடன்கள், சிங்களத் திரைகள்", demo3: "வணிக, வாகன, தங்க, தனிநபர் கடன்கள்",
  faq_t: "அடிக்கடி கேட்கப்படும் கேள்விகள்", end_t: "உங்கள் கடன்களை FINCORE இல் நடத்தத் தயாரா?", end_p: "சில நிமிடங்களில் உங்கள் சொந்த hosting இல் நிறுவி, மூன்று demo நிறுவனங்களை முயற்சித்து, பின்னர் உங்கள் நிறுவனத்தைச் சேர்க்கவும்.", end_b: "தொடங்குங்கள்",
  foot: "FINCORE 1.3.0 · நுண்நிதிக்கான கடன் முகாமைத்துவ மென்பொருள் · ஆங்கிலம், சிங்களம், தமிழ்"}
}
};
const X = {
en: {
 t: {nav_loans: "Loan options", nav_reports: "Reports", nav_news: "News", nav_contact: "Contact", login: "Log in",
  loans_t: "Loan options in detail", loans_p: "Each loan product sets these rules once. Officers then only pick the product, the amount and the term. For one special customer you can type the terms on the application instead.",
  rep_t: "Reports included", rep_p: "Every report can be filtered by branch, officer or dates, printed, or downloaded as a CSV file for Excel.",
  sec_t: "Safe and under control", sec_p: "Money needs checks. FINCORE keeps a record of who did what and stops mistakes before they reach the books.",
  news_t: "News and updates", news_p: "Notices from the FINCORE team and what changed in the latest versions.", not_t: "Notices", rel_t: "What's new in FINCORE",
  contact_t: "Talk to us", contact_p: "Ask for a demonstration, prices or help with installing FINCORE.",
  foot: "Loan management software for microfinance · English, Sinhala and Tamil"},
 kinds: {news: "News", update: "Update", offer: "Offer", important: "Important"}, more: "Read more", ver: "Version",
 c: {phone: "Phone", wa: "WhatsApp", email: "Email", addr: "Address", hours: "Open hours"},
 loans: [
  ["percent", "Interest methods", ["Flat rate: interest on the full amount for the whole term", "Reducing balance: interest only on what is still owed", "Bullet: interest each period, the capital at the end", "Rate per year or per month"]],
  ["calendar3", "Repayment plans", ["Daily, weekly, every two weeks or monthly instalments", "First instalment one period after payout, or on a fixed day of the month", "Lowest and highest amount and term for each product", "Ages allowed for the borrower"]],
  ["receipt", "Fees", ["Processing fee as a fixed amount or a percentage", "Service, documentation and insurance fees", "Take fees from the payout, add them to the loan, or collect them separately"]],
  ["hourglass-split", "Late payment penalties", ["Penalty as a percentage per month or a fixed amount per day", "Grace days before a penalty starts", "Payments clear penalty, fees, interest, then capital, in the order you choose"]],
  ["person-check", "Approval and security", ["One or more approval levels, with an amount limit for each approver", "Number of guarantors and documents each product needs", "Collateral records with their value"]],
  ["arrow-left-right", "After the payout", ["Part payments and payments in advance", "Early settlement, with an extra charge if you want one", "Reschedule a loan and keep its history", "Write-offs and receipt reversals with approval"]]
 ],
 reps: [
  ["Customers", "Customer register", "All customers with status, branch and number of active loans"],
  ["Lending", "Application pipeline", "Applications by status, product and officer"],
  ["Lending", "Disbursements", "Loans paid out in a period"],
  ["Lending", "Loan portfolio", "Active loans with capital, interest and total still owed"],
  ["Lending", "Portfolio quality (PAR)", "Portfolio at risk by branch and product"],
  ["Collections", "Collections", "Receipts in a period, split into capital, interest, fees and penalty"],
  ["Collections", "Daily collection summary", "Collections per day and per collector"],
  ["Collections", "Expected vs collected", "What fell due in the period and how much came in"],
  ["Recovery", "Arrears", "Overdue loans with days late and amount"],
  ["Recovery", "Recovery activity", "Follow-ups, promises to pay and what happened"],
  ["Control", "Reversals and write-offs", "Reversed receipts and written-off loans"],
  ["Finance", "Income", "Interest, fee, penalty and other income by month"],
  ["Centers", "Center portfolio", "Members, loans, amount owed, arrears and collections per center"],
  ["Centers", "Center collection batches", "Center collections posted by cashiers and the field app"],
  ["Control", "Officer performance", "Payouts, collections and arrears by officer"],
  ["Finance", "Trial balance, profit and loss, balance sheet", "From the accounts, for any period"]
 ],
 sec: [
  ["person-badge", "Roles and permissions", "Each user gets a role with exact permissions. You can make your own roles."],
  ["diagram-2", "Branch limits", "Staff see only the customers and loans of their own branches."],
  ["key", "Two-step login", "Users can turn on a code from an authenticator app as a second step."],
  ["check2-all", "Approvals", "Loans need approval, and receipt reversals need a second person to approve them."],
  ["journal-check", "Audit log", "Every change is written with the user, the time and the old and new values. Nobody can edit it."],
  ["clock-history", "Automatic sign-out", "Sessions end after two hours without use. Passwords are never stored as plain text."],
  ["file-earmark-lock", "Private documents", "Customer documents are kept outside the public web folder."],
  ["headset", "Support with permission", "The platform admin can open a company only after that company approves it, and every page they open is logged."]
 ],
 req: ["PHP 8.1 or newer", "MySQL 5.7+ or MariaDB 10.4+", "HTTPS (free SSL is fine)", "Chrome, Edge, Safari and Firefox", "Phones, tablets and computers"],
 faqs2: [
  ["Can I use it on a phone or tablet?", "Yes. Every screen fits phones and tablets, and field officers can add FINCORE to the home screen like an app."],
  ["Does it print receipts and agreements?", "Yes: payment receipts, loan agreements, payout vouchers, customer statements and center collection sheets, ready for an ordinary printer."],
  ["Where is our data kept?", "On your own hosting, in your own database. You can back it up whenever you like. Each company's data is kept apart from the others."]
 ]
},
si: {
 t: {nav_loans: "ණය විකල්ප", nav_reports: "වාර්තා", nav_news: "පුවත්", nav_contact: "සම්බන්ධ වන්න", login: "ඇතුල් වන්න",
  loans_t: "ණය විකල්ප විස්තරාත්මකව", loans_p: "සෑම ණය නිෂ්පාදනයක්ම මෙම නීති එක් වරක් සකසයි. ඉන්පසු නිලධාරීන් නිෂ්පාදනය, මුදල සහ කාලය පමණක් තෝරයි. එක් විශේෂ පාරිභෝගිකයෙකු සඳහා අයදුම්පතේම කොන්දේසි ටයිප් කළ හැක.",
  rep_t: "ඇතුළත් වාර්තා", rep_p: "සෑම වාර්තාවක්ම ශාඛාව, නිලධාරියා හෝ දින අනුව පෙරහන් කර, මුද්‍රණය කර, හෝ Excel සඳහා CSV ගොනුවක් ලෙස බාගත කළ හැක.",
  sec_t: "ආරක්ෂිතයි, පාලනය යටතේයි", sec_p: "මුදල් සඳහා පරීක්ෂා අවශ්‍යයි. කවුරුන් කුමක් කළාද යන්න FINCORE සටහන් කර තබන අතර වැරදි ගිණුම් පොත්වලට යාමට පෙර නවත්වයි.",
  news_t: "පුවත් සහ යාවත්කාලීන", news_p: "FINCORE කණ්ඩායමේ දැන්වීම් සහ නවතම අනුවාදවල වෙනස් වූ දේ.", not_t: "දැන්වීම්", rel_t: "FINCORE හි අලුත් දේ",
  contact_t: "අප හා කතා කරන්න", contact_p: "ප්‍රදර්ශනයක්, මිල ගණන් හෝ FINCORE ස්ථාපනය සඳහා උදව් ඉල්ලන්න.",
  foot: "ක්ෂුද්‍ර මූල්‍ය සඳහා ණය කළමනාකරණ මෘදුකාංගය · ඉංග්‍රීසි, සිංහල සහ දෙමළ"},
 kinds: {news: "පුවත්", update: "යාවත්කාලීන", offer: "දීමනාව", important: "වැදගත්"}, more: "තව කියවන්න", ver: "අනුවාදය",
 c: {phone: "දුරකථනය", wa: "WhatsApp", email: "විද්‍යුත් තැපෑල", addr: "ලිපිනය", hours: "විවෘත වේලාවන්"},
 loans: [
  ["percent", "පොලී ක්‍රම", ["ස්ථාවර (flat) අනුපාතය: සම්පූර්ණ කාලය පුරා මුළු මුදලටම පොලිය", "හීන වන ශේෂය: තවමත් ගෙවිය යුතු මුදලට පමණක් පොලිය", "Bullet: සෑම වාරයකම පොලිය, අවසානයේ මුල් මුදල", "වාර්ෂික හෝ මාසික අනුපාතය"]],
  ["calendar3", "ආපසු ගෙවීමේ සැලසුම්", ["දෛනික, සතිපතා, සති දෙකකට වරක් හෝ මාසික වාරික", "පළමු වාරිකය ණය දීමෙන් එක් වාරයකට පසු, හෝ මාසයේ නියමිත දිනයක", "එක් එක් නිෂ්පාදනයට අවම සහ උපරිම මුදල සහ කාලය", "ණය ගැනුම්කරුට අවසර ඇති වයස"]],
  ["receipt", "ගාස්තු", ["සැකසුම් ගාස්තුව ස්ථාවර මුදලක් හෝ ප්‍රතිශතයක් ලෙස", "සේවා, ලේඛන සහ රක්ෂණ ගාස්තු", "ගාස්තු ණය මුදලින් අඩු කිරීම, ණයට එකතු කිරීම හෝ වෙනම අය කිරීම"]],
  ["hourglass-split", "ප්‍රමාද ගෙවීම් දඩ", ["මාසිකව ප්‍රතිශතයක් හෝ දිනකට ස්ථාවර මුදලක් ලෙස දඩය", "දඩය ආරම්භ වීමට පෙර සහන දින", "ගෙවීම් දඩය, ගාස්තු, පොලිය, ඉන්පසු මුල් මුදල ලෙස ඔබ තෝරන පිළිවෙලට"]],
  ["person-check", "අනුමැතිය සහ ඇපකරය", ["අනුමත කිරීමේ මට්ටම් එකක් හෝ කිහිපයක්, එක් එක් අනුමත කරන්නාට මුදල් සීමාවක්", "නිෂ්පාදනයකට අවශ්‍ය ඇපකරුවන් සහ ලේඛන ගණන", "වටිනාකම සමඟ ඇපකර (collateral) සටහන්"]],
  ["arrow-left-right", "ණය දීමෙන් පසු", ["කොටස් ගෙවීම් සහ කල්තියා ගෙවීම්", "අවශ්‍ය නම් අමතර ගාස්තුවක් සමඟ කල්තියා පියවීම", "ඉතිහාසය රැකගෙන ණය නැවත සැලසුම් කිරීම", "අනුමැතිය සහිතව කපා හැරීම් සහ රිසිට්පත් ආපසු හැරවීම්"]]
 ],
 reps: [
  ["පාරිභෝගිකයින්", "පාරිභෝගික ලේඛනය", "තත්ත්වය, ශාඛාව සහ සක්‍රිය ණය ගණන සමඟ සියලු පාරිභෝගිකයින්"],
  ["ණය දීම", "අයදුම්පත් ප්‍රගතිය", "තත්ත්වය, නිෂ්පාදනය සහ නිලධාරියා අනුව අයදුම්පත්"],
  ["ණය දීම", "ණය ලබාදීම්", "කාල සීමාවක් තුළ ලබා දුන් ණය"],
  ["ණය දීම", "ණය කළඹ", "මුල් මුදල, පොලිය සහ තවමත් ගෙවිය යුතු මුළු මුදල සමඟ සක්‍රිය ණය"],
  ["ණය දීම", "කළඹේ ගුණාත්මකභාවය (PAR)", "ශාඛාව සහ නිෂ්පාදනය අනුව අවදානම් ණය කළඹ"],
  ["එකතු කිරීම්", "එකතු කිරීම්", "කාල සීමාවක රිසිට්පත්, මුල් මුදල, පොලිය, ගාස්තු සහ දඩ ලෙස බෙදා"],
  ["එකතු කිරීම්", "දෛනික එකතු කිරීම් සාරාංශය", "දිනකට සහ එකතු කරන්නෙකුට එකතු කිරීම්"],
  ["එකතු කිරීම්", "අපේක්ෂිත සහ එකතු කළ", "කාල සීමාවේ ගෙවිය යුතු වූ දේ සහ ලැබුණු මුදල"],
  ["අයකර ගැනීම", "හිඟ", "ප්‍රමාද දින සහ මුදල සමඟ කල් ඉකුත් වූ ණය"],
  ["අයකර ගැනීම", "අයකර ගැනීමේ ක්‍රියාකාරකම්", "පසු විපරම්, ගෙවීමේ පොරොන්දු සහ ප්‍රතිඵල"],
  ["පාලනය", "ආපසු හැරවීම් සහ කපා හැරීම්", "ආපසු හැරවූ රිසිට්පත් සහ කපා හැරි ණය"],
  ["මූල්‍ය", "ආදායම", "මාසය අනුව පොලී, ගාස්තු, දඩ සහ වෙනත් ආදායම"],
  ["මධ්‍යස්ථාන", "මධ්‍යස්ථාන කළඹ", "එක් එක් මධ්‍යස්ථානයේ සාමාජිකයින්, ණය, ගෙවිය යුතු මුදල, හිඟ සහ එකතු කිරීම්"],
  ["මධ්‍යස්ථාන", "මධ්‍යස්ථාන එකතු කිරීම් කාණ්ඩ", "අයකැමියන් සහ ක්ෂේත්‍ර යෙදුම මගින් පළ කළ මධ්‍යස්ථාන එකතු කිරීම්"],
  ["පාලනය", "නිලධාරී කාර්ය සාධනය", "නිලධාරියා අනුව ණය ලබාදීම්, එකතු කිරීම් සහ හිඟ"],
  ["මූල්‍ය", "පරීක්ෂණ ශේෂය, ලාභ අලාභ, ශේෂ පත්‍රය", "ගිණුම්වලින්, ඕනෑම කාල සීමාවක් සඳහා"]
 ],
 sec: [
  ["person-badge", "භූමිකා සහ අවසර", "සෑම පරිශීලකයෙකුටම නිශ්චිත අවසර සහිත භූමිකාවක් ලැබේ. ඔබට ඔබේම භූමිකා සෑදිය හැක."],
  ["diagram-2", "ශාඛා සීමා", "කාර්ය මණ්ඩලයට පෙනෙන්නේ ඔවුන්ගේම ශාඛාවල පාරිභෝගිකයින් සහ ණය පමණි."],
  ["key", "පියවර දෙකේ පිවිසුම", "පරිශීලකයින්ට දෙවන පියවරක් ලෙස authenticator යෙදුමක කේතයක් සක්‍රිය කළ හැක."],
  ["check2-all", "අනුමැතිය", "ණය සඳහා අනුමැතිය අවශ්‍යයි. රිසිට්පත් ආපසු හැරවීම දෙවන පුද්ගලයෙකු අනුමත කළ යුතුයි."],
  ["journal-check", "විගණන ලොගය", "සෑම වෙනසක්ම පරිශීලකයා, වේලාව සහ පැරණි හා නව අගයන් සමඟ ලියැවේ. කිසිවෙකුට එය වෙනස් කළ නොහැක."],
  ["clock-history", "ස්වයංක්‍රීය පිටවීම", "භාවිතයක් නොමැතිව පැය දෙකකට පසු සැසිය අවසන් වේ. මුරපද කිසිවිටෙක සරල පෙළ ලෙස ගබඩා නොවේ."],
  ["file-earmark-lock", "පෞද්ගලික ලේඛන", "පාරිභෝගික ලේඛන පොදු වෙබ් ෆෝල්ඩරයෙන් පිටත තබා ඇත."],
  ["headset", "අවසරය සහිත සහාය", "වේදිකා පරිපාලකට සමාගමක් විවෘත කළ හැක්කේ එම සමාගම අනුමත කළ පසුව පමණි. ඔවුන් විවෘත කරන සෑම පිටුවක්ම සටහන් වේ."]
 ],
 req: ["PHP 8.1 හෝ ඊට නව", "MySQL 5.7+ හෝ MariaDB 10.4+", "HTTPS (නොමිලේ SSL ප්‍රමාණවත්)", "Chrome, Edge, Safari සහ Firefox", "දුරකථන, ටැබ්ලට් සහ පරිගණක"],
 faqs2: [
  ["දුරකථනයක හෝ ටැබ්ලට් එකක භාවිත කළ හැකිද?", "ඔව්. සෑම තිරයක්ම දුරකථන සහ ටැබ්ලට් වලට ගැළපේ. ක්ෂේත්‍ර නිලධාරීන්ට FINCORE යෙදුමක් ලෙස මුල් තිරයට එක් කළ හැක."],
  ["රිසිට්පත් සහ ගිවිසුම් මුද්‍රණය කරයිද?", "ඔව්: ගෙවීම් රිසිට්පත්, ණය ගිවිසුම්, ණය දීමේ වවුචර්, පාරිභෝගික ප්‍රකාශන සහ මධ්‍යස්ථාන එකතු කිරීම් පත්‍රිකා, සාමාන්‍ය මුද්‍රණ යන්ත්‍රයකට සූදානම්."],
  ["අපගේ දත්ත තබා ඇත්තේ කොහේද?", "ඔබේම hosting හි, ඔබේම දත්ත සමුදායේ. ඕනෑම වේලාවක backup කළ හැක. එක් එක් සමාගමේ දත්ත අනෙක් ඒවායින් වෙන් කර තබයි."]
 ]
},
ta: {
 t: {nav_loans: "கடன் வகைகள்", nav_reports: "அறிக்கைகள்", nav_news: "செய்திகள்", nav_contact: "தொடர்பு", login: "உள்நுழைக",
  loans_t: "கடன் விருப்பங்கள் விரிவாக", loans_p: "ஒவ்வொரு கடன் தயாரிப்பும் இந்த விதிகளை ஒருமுறை அமைக்கிறது. பின்னர் அலுவலர்கள் தயாரிப்பு, தொகை, காலம் ஆகியவற்றை மட்டும் தேர்வு செய்வர். ஒரு சிறப்பு வாடிக்கையாளருக்கு விண்ணப்பத்திலேயே நிபந்தனைகளைத் தட்டச்சு செய்யலாம்.",
  rep_t: "உள்ளடங்கிய அறிக்கைகள்", rep_p: "ஒவ்வொரு அறிக்கையையும் கிளை, அலுவலர் அல்லது திகதிகள் மூலம் வடிகட்டலாம், அச்சிடலாம், அல்லது Excel க்கான CSV கோப்பாகப் பதிவிறக்கலாம்.",
  sec_t: "பாதுகாப்பானது, கட்டுப்பாட்டில் உள்ளது", sec_p: "பணத்துக்குச் சோதனைகள் தேவை. யார் என்ன செய்தார்கள் என்பதை FINCORE பதிவு செய்து, தவறுகள் கணக்குப் புத்தகங்களை அடையும் முன் தடுக்கிறது.",
  news_t: "செய்திகளும் புதுப்பிப்புகளும்", news_p: "FINCORE குழுவின் அறிவிப்புகளும் சமீபத்திய பதிப்புகளில் மாறியவையும்.", not_t: "அறிவிப்புகள்", rel_t: "FINCORE இல் புதியவை",
  contact_t: "எங்களுடன் பேசுங்கள்", contact_p: "செயல்விளக்கம், விலைகள் அல்லது FINCORE நிறுவுவதற்கான உதவியைக் கேளுங்கள்.",
  foot: "நுண்நிதிக்கான கடன் முகாமைத்துவ மென்பொருள் · ஆங்கிலம், சிங்களம், தமிழ்"},
 kinds: {news: "செய்தி", update: "புதுப்பிப்பு", offer: "சலுகை", important: "முக்கியம்"}, more: "மேலும் படிக்க", ver: "பதிப்பு",
 c: {phone: "தொலைபேசி", wa: "WhatsApp", email: "மின்னஞ்சல்", addr: "முகவரி", hours: "திறந்திருக்கும் நேரம்"},
 loans: [
  ["percent", "வட்டி முறைகள்", ["நிலையான (flat) வீதம்: முழுக் காலத்துக்கும் முழுத் தொகைக்கு வட்டி", "குறையும் மீதி: இன்னும் செலுத்த வேண்டிய தொகைக்கு மட்டும் வட்டி", "Bullet: ஒவ்வொரு தவணையிலும் வட்டி, இறுதியில் முதல்", "ஆண்டு அல்லது மாத வீதம்"]],
  ["calendar3", "திருப்பிச் செலுத்தும் திட்டங்கள்", ["தினசரி, வாராந்த, இரு வாரத்துக்கு ஒருமுறை அல்லது மாதாந்த தவணைகள்", "முதல் தவணை வழங்கலுக்கு ஒரு தவணைக் காலத்தின் பின், அல்லது மாதத்தின் நிலையான நாளில்", "ஒவ்வொரு தயாரிப்புக்கும் குறைந்த மற்றும் அதிகபட்சத் தொகையும் காலமும்", "கடன் பெறுபவருக்கு அனுமதிக்கப்பட்ட வயது"]],
  ["receipt", "கட்டணங்கள்", ["செயலாக்கக் கட்டணம் நிலையான தொகையாக அல்லது சதவீதமாக", "சேவை, ஆவண மற்றும் காப்புறுதிக் கட்டணங்கள்", "கட்டணங்களை வழங்கும் தொகையிலிருந்து கழித்தல், கடனுடன் சேர்த்தல் அல்லது தனியாக அறவிடல்"]],
  ["hourglass-split", "தாமத அபராதங்கள்", ["மாதத்துக்கு சதவீதமாக அல்லது நாளுக்கு நிலையான தொகையாக அபராதம்", "அபராதம் தொடங்குமுன் சலுகை நாட்கள்", "செலுத்தல்கள் அபராதம், கட்டணம், வட்டி, பின்னர் முதல் என நீங்கள் தேர்ந்தெடுக்கும் வரிசையில்"]],
  ["person-check", "அனுமதியும் பிணையும்", ["ஒன்று அல்லது பல அனுமதி நிலைகள், ஒவ்வொரு அனுமதியாளருக்கும் தொகை வரம்பு", "ஒரு தயாரிப்புக்குத் தேவையான பிணையாளர்கள் மற்றும் ஆவணங்களின் எண்ணிக்கை", "மதிப்புடன் பிணைப்பொருள் பதிவுகள்"]],
  ["arrow-left-right", "கடன் வழங்கிய பின்", ["பகுதிச் செலுத்தல்களும் முற்கூட்டிய செலுத்தல்களும்", "விரும்பினால் கூடுதல் கட்டணத்துடன் முன்கூட்டியே தீர்த்தல்", "வரலாற்றை வைத்துக்கொண்டு கடனை மறுஅட்டவணைப்படுத்தல்", "அனுமதியுடன் தள்ளுபடிகளும் பற்றுச்சீட்டு மீளப்பெறல்களும்"]]
 ],
 reps: [
  ["வாடிக்கையாளர்கள்", "வாடிக்கையாளர் பதிவேடு", "நிலை, கிளை மற்றும் செயலில் உள்ள கடன்களின் எண்ணிக்கையுடன் அனைத்து வாடிக்கையாளர்களும்"],
  ["கடன் வழங்கல்", "விண்ணப்ப நிலைமை", "நிலை, தயாரிப்பு மற்றும் அலுவலர் வாரியாக விண்ணப்பங்கள்"],
  ["கடன் வழங்கல்", "கடன் வழங்கல்கள்", "ஒரு காலப்பகுதியில் வழங்கப்பட்ட கடன்கள்"],
  ["கடன் வழங்கல்", "கடன் தொகுப்பு", "முதல், வட்டி மற்றும் இன்னும் செலுத்த வேண்டிய மொத்தத்துடன் செயலில் உள்ள கடன்கள்"],
  ["கடன் வழங்கல்", "தொகுப்புத் தரம் (PAR)", "கிளை மற்றும் தயாரிப்பு வாரியாக ஆபத்திலுள்ள கடன் தொகுப்பு"],
  ["வசூல்", "வசூல்கள்", "ஒரு காலப்பகுதியின் பற்றுச்சீட்டுகள், முதல், வட்டி, கட்டணம், அபராதம் எனப் பிரித்து"],
  ["வசூல்", "தினசரி வசூல் சுருக்கம்", "நாள் மற்றும் வசூலிப்பவர் வாரியாக வசூல்"],
  ["வசூல்", "எதிர்பார்த்தது vs வசூலித்தது", "காலப்பகுதியில் செலுத்த வேண்டியதும் வந்து சேர்ந்ததும்"],
  ["மீட்பு", "நிலுவைகள்", "தாமத நாட்கள் மற்றும் தொகையுடன் தவணை தவறிய கடன்கள்"],
  ["மீட்பு", "மீட்புச் செயற்பாடுகள்", "பின்தொடர்வுகள், செலுத்தும் வாக்குறுதிகள் மற்றும் முடிவுகள்"],
  ["கட்டுப்பாடு", "மீளப்பெறல்களும் தள்ளுபடிகளும்", "மீளப்பெறப்பட்ட பற்றுச்சீட்டுகளும் தள்ளுபடி செய்யப்பட்ட கடன்களும்"],
  ["நிதி", "வருமானம்", "மாத வாரியாக வட்டி, கட்டண, அபராத மற்றும் பிற வருமானம்"],
  ["மையங்கள்", "மையத் தொகுப்பு", "ஒவ்வொரு மையத்தின் உறுப்பினர்கள், கடன்கள், நிலுவைத் தொகை மற்றும் வசூல்"],
  ["மையங்கள்", "மைய வசூல் தொகுதிகள்", "காசாளர்களும் களப் பயன்பாடும் பதிவு செய்த மைய வசூல்கள்"],
  ["கட்டுப்பாடு", "அலுவலர் செயல்திறன்", "அலுவலர் வாரியாக வழங்கல்கள், வசூல்கள் மற்றும் நிலுவைகள்"],
  ["நிதி", "சோதனை மீதி, இலாப நட்டம், ஐந்தொகை", "கணக்குகளிலிருந்து, எந்தக் காலப்பகுதிக்கும்"]
 ],
 sec: [
  ["person-badge", "பாத்திரங்களும் அனுமதிகளும்", "ஒவ்வொரு பயனருக்கும் துல்லியமான அனுமதிகளுடன் ஒரு பாத்திரம். உங்கள் சொந்தப் பாத்திரங்களையும் உருவாக்கலாம்."],
  ["diagram-2", "கிளை வரம்புகள்", "ஊழியர்கள் தங்கள் கிளைகளின் வாடிக்கையாளர்களையும் கடன்களையும் மட்டுமே பார்ப்பர்."],
  ["key", "இரு-படி உள்நுழைவு", "பயனர்கள் இரண்டாவது படியாக authenticator பயன்பாட்டின் குறியீட்டை இயக்கலாம்."],
  ["check2-all", "அனுமதிகள்", "கடன்களுக்கு அனுமதி தேவை. பற்றுச்சீட்டு மீளப்பெறலை இரண்டாவது நபர் அனுமதிக்க வேண்டும்."],
  ["journal-check", "தணிக்கைப் பதிவு", "ஒவ்வொரு மாற்றமும் பயனர், நேரம், பழைய மற்றும் புதிய மதிப்புகளுடன் பதியப்படும். யாரும் அதைத் திருத்த முடியாது."],
  ["clock-history", "தானியங்கி வெளியேற்றம்", "பயன்பாடின்றி இரண்டு மணி நேரத்தில் அமர்வு முடியும். கடவுச்சொற்கள் ஒருபோதும் வெற்று உரையாகச் சேமிக்கப்படுவதில்லை."],
  ["file-earmark-lock", "தனிப்பட்ட ஆவணங்கள்", "வாடிக்கையாளர் ஆவணங்கள் பொது இணையக் கோப்புறைக்கு வெளியே வைக்கப்படுகின்றன."],
  ["headset", "அனுமதியுடன் உதவி", "நிறுவனம் அனுமதித்த பின்னரே தள நிர்வாகி அதைத் திறக்க முடியும். திறக்கும் ஒவ்வொரு பக்கமும் பதியப்படும்."]
 ],
 req: ["PHP 8.1 அல்லது புதியது", "MySQL 5.7+ அல்லது MariaDB 10.4+", "HTTPS (இலவச SSL போதும்)", "Chrome, Edge, Safari, Firefox", "கைபேசிகள், டேப்லெட்டுகள், கணினிகள்"],
 faqs2: [
  ["கைபேசி அல்லது டேப்லெட்டில் பயன்படுத்தலாமா?", "ஆம். ஒவ்வொரு திரையும் கைபேசிகளுக்கும் டேப்லெட்டுகளுக்கும் பொருந்தும். கள அலுவலர்கள் FINCORE ஐ ஒரு பயன்பாடு போல முகப்புத் திரையில் சேர்க்கலாம்."],
  ["பற்றுச்சீட்டுகளையும் ஒப்பந்தங்களையும் அச்சிடுமா?", "ஆம்: செலுத்தல் பற்றுச்சீட்டுகள், கடன் ஒப்பந்தங்கள், வழங்கல் வவுச்சர்கள், வாடிக்கையாளர் கூற்றுகள் மற்றும் மைய வசூல் தாள்கள், சாதாரண அச்சுப்பொறிக்குத் தயார்."],
  ["எங்கள் தரவு எங்கே வைக்கப்படுகிறது?", "உங்கள் சொந்த hosting இல், உங்கள் சொந்த தரவுத்தளத்தில். எப்போது வேண்டுமானாலும் backup எடுக்கலாம். ஒவ்வொரு நிறுவனத்தின் தரவும் மற்றவற்றிலிருந்து தனியாக வைக்கப்படுகிறது."]
 ]
}
};
for (const l of Object.keys(X)) { Object.assign(T[l].t, X[l].t); const { t, ...rest } = X[l]; Object.assign(T[l], rest); }
// Customer-facing wording: FINCORE is rented as an account the platform owner creates; nothing to install.
const X2 = {
en: {
 t: {cta_try: "Ask for a free demo", chip3: "Nothing to install", end_p: "Tell us about your company. We will show you FINCORE and set up your account.", end_b: "Request an account", nav_start: "Get started",
  contact_p: "Ask us about a demonstration, prices or an account.",
  start_t: "Get started in three steps", start_p: "You don't need to install anything. We create your company's account, and your staff log in from any computer or phone.",
  need: "All you need: a computer, tablet or phone with internet, and a web browser.",
  form_t: "Ask for an account or a free demo", f_company: "Company name", f_person: "Your name", f_phone: "Phone", f_email: "Email (optional)", f_city: "Town or district", f_branches: "Number of branches", f_msg: "Message (optional)", f_send: "Send request"},
 msg: {ok: "Thank you. We received your request and will contact you soon.", missing: "Please fill in the company name, your name and a phone number.", invalid_email: "Please check the email address.", busy: "We already received several requests from here. Please call us instead.", err: "Could not send. Please try again or call us."},
 start: [["chat-dots", "Tell us about your company", "Fill in the form below, or call, WhatsApp or email us. We will show you FINCORE with sample data."], ["person-plus", "We create your account", "We set up your company, branches, staff logins and loan products."], ["box-arrow-in-right", "Log in and start lending", "Your staff log in with their own username, in the office or in the field. If you need help, contact us or use Support inside FINCORE."]],
 fact3: ["0", "software to install: it runs in the web browser"],
 feat: {buildings: ["buildings", "Your own company account", "We create your company's account with your name, branches and staff logins. Only your staff can see your data."], "cloud-arrow-down": ["cloud-check", "Nothing to install", "FINCORE opens in the web browser. New features and fixes arrive without any installing, and staff see what changed on the What's new page."]},
 tour: ["reports", "Reports", "See how your business is doing", ["Portfolio at risk, collections, disbursements and income", "Filter by branch, officer or dates", "Print or download for Excel"]],
 faq: {3: ["Can we have many branches?", "Yes. Your account can have several branches, each with its own staff and cash. Managers can see every branch; other staff see only their own. The number of branches and users depends on your plan."], 4: ["How are SMS messages sent?", "Through Dialog eSMS. Your company can use its own eSMS account and sender name; ask us about using ours."], 6: ["Do we need to install or update anything?", "No. FINCORE runs on our server and opens in a web browser. We add new features and fixes for you, and your staff see what changed on the What's new page after they log in."]},
 faq2: ["Where is our data kept?", "On the FINCORE server, not on your computers. Your company's data is kept apart from other companies, and only your own staff can see it. Our support team can open it only after your company admin approves."]
},
si: {
 t: {cta_try: "නොමිලේ demo එකක් ඉල්ලන්න", chip3: "ස්ථාපනය කිරීමට කිසිවක් නැත", end_p: "ඔබේ සමාගම ගැන අපට කියන්න. අපි FINCORE පෙන්වා ඔබේ ගිණුම සකසා දෙන්නෙමු.", end_b: "ගිණුමක් ඉල්ලන්න", nav_start: "අරඹන්න",
  contact_p: "ප්‍රදර්ශනයක්, මිල ගණන් හෝ ගිණුමක් ගැන අපෙන් අසන්න.",
  start_t: "පියවර තුනකින් අරඹන්න", start_p: "කිසිවක් ස්ථාපනය කිරීමට අවශ්‍ය නැත. අපි ඔබේ සමාගමේ ගිණුම සාදන අතර, ඔබේ කාර්ය මණ්ඩලය ඕනෑම පරිගණකයකින් හෝ දුරකථනයකින් පිවිසේ.",
  need: "ඔබට අවශ්‍ය වන්නේ: අන්තර්ජාලය සහිත පරිගණකයක්, ටැබ්ලට් එකක් හෝ දුරකථනයක් සහ වෙබ් බ්‍රව්සරයක් පමණි.",
  form_t: "ගිණුමක් හෝ නොමිලේ demo එකක් ඉල්ලන්න", f_company: "සමාගමේ නම", f_person: "ඔබේ නම", f_phone: "දුරකථනය", f_email: "Email (අවශ්‍ය නම්)", f_city: "නගරය හෝ දිස්ත්‍රික්කය", f_branches: "ශාඛා ගණන", f_msg: "පණිවිඩය (අවශ්‍ය නම්)", f_send: "ඉල්ලීම යවන්න"},
 msg: {ok: "ස්තූතියි. ඔබේ ඉල්ලීම අපට ලැබුණි, ඉක්මනින් අපි ඔබව සම්බන්ධ කර ගන්නෙමු.", missing: "සමාගමේ නම, ඔබේ නම සහ දුරකථන අංකයක් පුරවන්න.", invalid_email: "Email ලිපිනය පරීක්ෂා කරන්න.", busy: "මෙතැනින් ඉල්ලීම් කිහිපයක් දැනටමත් ලැබී ඇත. කරුණාකර අපට කතා කරන්න.", err: "යැවීමට නොහැකි විය. නැවත උත්සාහ කරන්න හෝ අපට කතා කරන්න."},
 start: [["chat-dots", "ඔබේ සමාගම ගැන අපට කියන්න", "පහත පෝරමය පුරවන්න, නැත්නම් අපට කතා කරන්න, WhatsApp හෝ email කරන්න. සාම්පල දත්ත සමඟ අපි FINCORE පෙන්වන්නෙමු."], ["person-plus", "අපි ඔබේ ගිණුම සාදමු", "ඔබේ සමාගම, ශාඛා, කාර්ය මණ්ඩල පිවිසුම් සහ ණය නිෂ්පාදන අපි සකසන්නෙමු."], ["box-arrow-in-right", "පිවිසී ණය දීම අරඹන්න", "ඔබේ කාර්ය මණ්ඩලය කාර්යාලයේ හෝ ක්ෂේත්‍රයේ සිට තමන්ගේම පරිශීලක නාමයෙන් පිවිසේ. උදව් අවශ්‍ය නම් අපව සම්බන්ධ කර ගන්න, නැත්නම් FINCORE තුළ Support භාවිත කරන්න."]],
 fact3: ["0", "ස්ථාපනය කළ යුතු මෘදුකාංග: වෙබ් බ්‍රව්සරයේ ක්‍රියා කරයි"],
 feat: {buildings: ["buildings", "ඔබේම සමාගම් ගිණුම", "ඔබේ නම, ශාඛා සහ කාර්ය මණ්ඩල පිවිසුම් සමඟ අපි ඔබේ සමාගමේ ගිණුම සාදමු. ඔබේ දත්ත දැකිය හැක්කේ ඔබේ කාර්ය මණ්ඩලයට පමණි."], "cloud-arrow-down": ["cloud-check", "ස්ථාපනය කිරීමට කිසිවක් නැත", "FINCORE වෙබ් බ්‍රව්සරයේ විවෘත වේ. නව විශේෂාංග සහ නිවැරදි කිරීම් කිසිවක් ස්ථාපනය නොකර ලැබෙන අතර, වෙනස් වූ දේ කාර්ය මණ්ඩලයට 'අලුත් දේ' පිටුවේ පෙනේ."]},
 tour: ["reports", "වාර්තා", "ඔබේ ව්‍යාපාරය කෙසේ දැයි බලන්න", ["අවදානම් ණය කළඹ, එකතු කිරීම්, ණය ලබාදීම් සහ ආදායම", "ශාඛාව, නිලධාරියා හෝ දින අනුව පෙරහන් කරන්න", "මුද්‍රණය කරන්න හෝ Excel සඳහා බාගත කරන්න"]],
 faq: {3: ["ශාඛා කිහිපයක් තිබිය හැකිද?", "ඔව්. ඔබේ ගිණුමට ශාඛා කිහිපයක් තිබිය හැකි අතර, එක් එක් ශාඛාවට තමන්ගේම කාර්ය මණ්ඩලය සහ මුදල් ඇත. කළමනාකරුවන්ට සියලු ශාඛා පෙනේ; අනෙක් අයට තමන්ගේ ශාඛාව පමණි. ශාඛා සහ පරිශීලක ගණන ඔබේ සැලැස්ම අනුව වේ."], 4: ["SMS යවන්නේ කෙසේද?", "Dialog eSMS හරහා. ඔබේ සමාගමට තමන්ගේම eSMS ගිණුම සහ යවන්නාගේ නම භාවිත කළ හැක; අපගේ ගිණුම භාවිත කිරීම ගැන අපෙන් අසන්න."], 6: ["අපට කිසිවක් ස්ථාපනය හෝ යාවත්කාලීන කිරීමට අවශ්‍යද?", "නැත. FINCORE අපගේ සේවාදායකයේ ක්‍රියා කරන අතර වෙබ් බ්‍රව්සරයේ විවෘත වේ. නව විශේෂාංග සහ නිවැරදි කිරීම් අපි එක් කරන අතර, වෙනස් වූ දේ පිවිසීමෙන් පසු 'අලුත් දේ' පිටුවේ ඔබේ කාර්ය මණ්ඩලයට පෙනේ."]},
 faq2: ["අපගේ දත්ත තබා ඇත්තේ කොහේද?", "ඔබේ පරිගණකවල නොව FINCORE සේවාදායකයේ. ඔබේ සමාගමේ දත්ත අනෙක් සමාගම්වලින් වෙන් කර ඇති අතර, දැකිය හැක්කේ ඔබේම කාර්ය මණ්ඩලයට පමණි. අපගේ සහාය කණ්ඩායමට එය විවෘත කළ හැක්කේ ඔබේ සමාගම් පරිපාලක අනුමත කළ පසුව පමණි."]
},
ta: {
 t: {cta_try: "இலவச demo கேளுங்கள்", chip3: "நிறுவ எதுவும் இல்லை", end_p: "உங்கள் நிறுவனம் பற்றிச் சொல்லுங்கள். FINCORE ஐக் காட்டி உங்கள் கணக்கை அமைத்துத் தருவோம்.", end_b: "கணக்கைக் கோருங்கள்", nav_start: "தொடங்குக",
  contact_p: "செயல்விளக்கம், விலைகள் அல்லது கணக்கு பற்றி எங்களிடம் கேளுங்கள்.",
  start_t: "மூன்று படிகளில் தொடங்குங்கள்", start_p: "எதையும் நிறுவத் தேவையில்லை. உங்கள் நிறுவனக் கணக்கை நாங்கள் உருவாக்குவோம்; உங்கள் ஊழியர்கள் எந்தக் கணினி அல்லது கைபேசியிலிருந்தும் உள்நுழையலாம்.",
  need: "உங்களுக்குத் தேவையானது: இணைய இணைப்புள்ள கணினி, டேப்லெட் அல்லது கைபேசியும் ஒரு இணைய உலாவியும் மட்டுமே.",
  form_t: "கணக்கு அல்லது இலவச demo கோருங்கள்", f_company: "நிறுவனப் பெயர்", f_person: "உங்கள் பெயர்", f_phone: "தொலைபேசி", f_email: "மின்னஞ்சல் (விருப்பம்)", f_city: "நகரம் அல்லது மாவட்டம்", f_branches: "கிளைகளின் எண்ணிக்கை", f_msg: "செய்தி (விருப்பம்)", f_send: "கோரிக்கையை அனுப்புக"},
 msg: {ok: "நன்றி. உங்கள் கோரிக்கை கிடைத்தது; விரைவில் உங்களைத் தொடர்புகொள்வோம்.", missing: "நிறுவனப் பெயர், உங்கள் பெயர், தொலைபேசி எண்ணை நிரப்புங்கள்.", invalid_email: "மின்னஞ்சல் முகவரியைச் சரிபாருங்கள்.", busy: "இங்கிருந்து ஏற்கனவே பல கோரிக்கைகள் வந்துள்ளன. தயவுசெய்து எங்களை அழையுங்கள்.", err: "அனுப்ப முடியவில்லை. மீண்டும் முயற்சிக்கவும் அல்லது எங்களை அழையுங்கள்."},
 start: [["chat-dots", "உங்கள் நிறுவனம் பற்றிச் சொல்லுங்கள்", "கீழே உள்ள படிவத்தை நிரப்புங்கள், அல்லது அழையுங்கள், WhatsApp அல்லது மின்னஞ்சல் அனுப்புங்கள். மாதிரித் தரவுடன் FINCORE ஐக் காட்டுவோம்."], ["person-plus", "உங்கள் கணக்கை நாங்கள் உருவாக்குவோம்", "உங்கள் நிறுவனம், கிளைகள், ஊழியர் உள்நுழைவுகள், கடன் தயாரிப்புகளை நாங்கள் அமைப்போம்."], ["box-arrow-in-right", "உள்நுழைந்து கடன் வழங்கத் தொடங்குங்கள்", "உங்கள் ஊழியர்கள் அலுவலகத்திலோ களத்திலோ தங்கள் சொந்தப் பயனர்பெயருடன் உள்நுழைவர். உதவி தேவைப்பட்டால் எங்களைத் தொடர்புகொள்ளுங்கள் அல்லது FINCORE இல் உள்ள Support ஐப் பயன்படுத்துங்கள்."]],
 fact3: ["0", "நிறுவ வேண்டிய மென்பொருள்: இணைய உலாவியில் இயங்கும்"],
 feat: {buildings: ["buildings", "உங்கள் சொந்த நிறுவனக் கணக்கு", "உங்கள் பெயர், கிளைகள், ஊழியர் உள்நுழைவுகளுடன் உங்கள் நிறுவனக் கணக்கை நாங்கள் உருவாக்குவோம். உங்கள் தரவை உங்கள் ஊழியர்கள் மட்டுமே பார்க்க முடியும்."], "cloud-arrow-down": ["cloud-check", "நிறுவ எதுவும் இல்லை", "FINCORE இணைய உலாவியில் திறக்கும். புதிய அம்சங்களும் திருத்தங்களும் எதையும் நிறுவாமலே வரும்; மாறியவற்றை ஊழியர்கள் 'புதியவை' பக்கத்தில் பார்க்கலாம்."]},
 tour: ["reports", "அறிக்கைகள்", "உங்கள் வணிகம் எப்படி உள்ளது என்று பாருங்கள்", ["ஆபத்திலுள்ள கடன் தொகுப்பு, வசூல், வழங்கல்கள், வருமானம்", "கிளை, அலுவலர் அல்லது திகதிகள் மூலம் வடிகட்டுங்கள்", "அச்சிடுங்கள் அல்லது Excel க்குப் பதிவிறக்குங்கள்"]],
 faq: {3: ["பல கிளைகள் இருக்கலாமா?", "ஆம். உங்கள் கணக்கில் பல கிளைகள் இருக்கலாம்; ஒவ்வொன்றுக்கும் தனி ஊழியர்களும் பணமும் உண்டு. முகாமையாளர்கள் எல்லாக் கிளைகளையும் பார்ப்பர்; மற்றவர்கள் தங்கள் கிளையை மட்டும். கிளைகள், பயனர்களின் எண்ணிக்கை உங்கள் திட்டத்தைப் பொறுத்தது."], 4: ["SMS எப்படி அனுப்பப்படுகிறது?", "Dialog eSMS மூலம். உங்கள் நிறுவனம் தன் சொந்த eSMS கணக்கையும் அனுப்புநர் பெயரையும் பயன்படுத்தலாம்; எங்கள் கணக்கைப் பயன்படுத்துவது பற்றி எங்களிடம் கேளுங்கள்."], 6: ["நாங்கள் எதையாவது நிறுவ அல்லது புதுப்பிக்க வேண்டுமா?", "இல்லை. FINCORE எங்கள் சேவையகத்தில் இயங்கி இணைய உலாவியில் திறக்கும். புதிய அம்சங்களையும் திருத்தங்களையும் நாங்கள் சேர்க்கிறோம்; உள்நுழைந்த பின் 'புதியவை' பக்கத்தில் மாறியவற்றை ஊழியர்கள் பார்க்கலாம்."]},
 faq2: ["எங்கள் தரவு எங்கே வைக்கப்படுகிறது?", "உங்கள் கணினிகளில் அல்ல, FINCORE சேவையகத்தில். உங்கள் நிறுவனத்தின் தரவு மற்ற நிறுவனங்களிலிருந்து தனியாக வைக்கப்படுகிறது; உங்கள் ஊழியர்கள் மட்டுமே அதைப் பார்க்க முடியும். உங்கள் நிறுவன நிர்வாகி அனுமதித்த பின்னரே எங்கள் உதவிக் குழு அதைத் திறக்க முடியும்."]
}
};
for (const l of Object.keys(X2)) {
  const d = T[l], x = X2[l];
  Object.assign(d.t, x.t); d.msg = x.msg; d.start = x.start;
  d.facts = d.facts.slice(); d.facts[3] = x.fact3;
  d.feats = d.feats.map((f) => x.feat[f[0]] || f);
  d.tours = d.tours.map((r) => (r[0] === 'platform' ? x.tour : r));
  d.faqs = d.faqs.map((f, i) => x.faq[i] || f);
  d.faqs2 = d.faqs2.slice(0, 2).concat([x.faq2]);
}
const S = window.SITE || {};
const $ = (id) => document.getElementById(id);
const esc = (s) => String(s == null ? '' : s).replace(/[&<>"']/g, (c) => ({ '&': '&amp;', '<': '&lt;', '>': '&gt;', '"': '&quot;', "'": '&#39;' }[c]));
const EN = {};
document.querySelectorAll('[data-i]').forEach((el) => { EN[el.dataset.i] = el.innerHTML; });
const NEW = { en: 'New', si: 'නව', ta: 'புதியது' };
const shot = (code) => (S.shots && S.shots[code]) || ((S.img || 'img/') + code + '.webp');
const pick = (o, l) => (o && (o[l] || o.en)) || '';
const safeUrl = (u) => (/^(https?:|mailto:|tel:|#|\/|\.\.\/index\.php)/i.test(String(u || '')) ? String(u) : '');
const ext = (u) => /^https?:/i.test(u);
const linkA = (k, l, cls) => { const u = safeUrl(k.url); return u ? `<a${cls ? ` class="${cls}"` : ''} href="${esc(u)}"${k.tab && ext(u) ? ' target="_blank" rel="noopener"' : ''}>${esc(pick(k.label, l))}</a>` : ''; };
const shotBtn = (src, cap, cls) => `<button class="shot${cls || ''}" data-src="${esc(src)}" data-cap="${esc(cap)}"><img src="${esc(src)}" alt="${esc(cap)}" loading="lazy"${cls ? ' width="585" height="1266"' : ' width="1440" height="900"'}></button>`;
const links = S.links || [];
const notices = S.notices || [];
const rels = S.releases || [];
const ct = S.contact || {};

function render(l) {
  const d = T[l];
  document.documentElement.lang = l;
  document.querySelectorAll('[data-i]').forEach((el) => { const k = el.dataset.i; el.innerHTML = (d.t && d.t[k]) || T.en.t[k] || EN[k]; });
  $('facts').innerHTML = d.facts.map(([a, b]) => `<div><b>${esc(a)}</b><span>${esc(b)}</span></div>`).join('');
  $('feats').innerHTML = d.feats.map(([ic, t, p, n]) => `<div class="f"><i class="ic bi bi-${ic}"></i><h3>${esc(t)}${n ? `<span class="new">${NEW[l]}</span>` : ''}</h3><p>${esc(p)}</p></div>`).join('');
  $('tours').innerHTML = d.tours.map(([img, tag, t, pts]) => `<div class="row"><div class="txt"><span class="tag">${esc(tag)}</span><h2 style="font-size:clamp(24px,2.6vw,32px)">${esc(t)}</h2><ul class="ticks">${pts.map((x) => `<li>${esc(x)}</li>`).join('')}</ul></div>${shotBtn(shot(img), t)}</div>`).join('');
  $('loanCards').innerHTML = d.loans.map(([ic, t, pts]) => `<div class="card"><h3><i class="ic bi bi-${ic}"></i>${esc(t)}</h3><ul class="ticks">${pts.map((x) => `<li>${esc(x)}</li>`).join('')}</ul></div>`).join('');
  $('steps').innerHTML = d.steps.map(([t, p]) => `<div class="step"><h3>${esc(t)}</h3><p>${esc(p)}</p></div>`).join('');
  $('phones').innerHTML = d.phones.map(([img, c]) => `<figure style="margin:0">${shotBtn(shot(img), c, ' ph')}<figcaption>${esc(c)}</figcaption></figure>`).join('');
  $('fa_setup').innerHTML = d.setup.map((x) => `<li>${esc(x)}</li>`).join('');
  $('fa_day').innerHTML = d.day.map((x) => `<li>${esc(x)}</li>`).join('');
  const th = [(d.t && d.t.th_role) || 'Role', (d.t && d.t.th_does) || 'What they do'];
  $('roleRows').innerHTML = d.roles.map(([r, w]) => `<tr><td data-l="${esc(th[0])}">${esc(r)}</td><td data-l="${esc(th[1])}">${esc(w)}</td></tr>`).join('');
  $('reps').innerHTML = d.reps.map(([g, n, p]) => `<div class="rep"><span class="tag">${esc(g)}</span><b>${esc(n)}</b><p>${esc(p)}</p></div>`).join('');
  $('sec').innerHTML = d.sec.map(([ic, t, p]) => `<div><i class="ic bi bi-${ic}"></i><p><b>${esc(t)}</b>${esc(p)}</p></div>`).join('');
  const gal = S.gallery && S.gallery.length ? S.gallery : d.gal.map(([img, c]) => ({ url: (S.img || 'img/') + img + '.webp', phone: img.startsWith('m-'), cap: { [l]: c } }));
  $('gal').innerHTML = gal.map((g) => { const c = pick(g.cap, l); return `<figure class="${g.phone ? 'm' : ''}">${shotBtn(g.url, c, g.phone ? ' ph' : '')}<figcaption>${esc(c)}</figcaption></figure>`; }).join('');
  $('startSteps').innerHTML = d.start.map(([ic, t, p]) => `<div class="step"><h3><i class="bi bi-${ic}"></i>${esc(t)}</h3><p>${esc(p)}</p></div>`).join('');
  if ($('reqMsg').dataset.k) $('reqMsg').textContent = d.msg[$('reqMsg').dataset.k] || d.msg.err;
  $('faqs').innerHTML = d.faqs.concat(d.faqs2).map(([q, a], i) => `<details${i === 0 ? ' open' : ''}><summary>${esc(q)}</summary><p>${esc(a)}</p></details>`).join('');

  // From the system: notices, release notes, links, contact details
  $('notices').innerHTML = notices.map((n) => { const u = safeUrl(n.url); return `<div class="ncard ${esc(n.kind)}"><div class="meta"><span class="kind">${esc(d.kinds[n.kind] || n.kind)}</span><span>${esc(n.date)}</span></div><b>${esc(pick(n.title, l))}</b>${pick(n.body, l) ? `<p>${esc(pick(n.body, l))}</p>` : ''}${u ? `<a href="${esc(u)}"${ext(u) ? ' target="_blank" rel="noopener"' : ''}>${esc(d.more)} →</a>` : ''}</div>`; }).join('');
  $('rels').innerHTML = rels.map((r) => `<div class="ncard update rel"><div class="meta"><span class="kind">${esc(d.ver)} ${esc(r.v)}</span><span>${esc(r.date)}</span></div><b>${esc(r.title)}</b><ul class="ticks">${r.points.map((x) => `<li>${esc(x)}</li>`).join('')}</ul></div>`).join('');
  $('noticeCol').hidden = !notices.length; $('relCol').hidden = !rels.length;
  $('newsWrap').classList.toggle('two', notices.length > 0 && rels.length > 0);
  $('news').hidden = $('navNews').hidden = !notices.length && !rels.length;

  const nav = $('nav'); nav.querySelectorAll('.x').forEach((a) => a.remove());
  nav.insertAdjacentHTML('beforeend', links.filter((k) => k.place === 'header').map((k) => linkA(k, l, 'x')).join(''));
  const cta = $('cta'); cta.querySelectorAll('.x').forEach((a) => a.remove());
  cta.insertAdjacentHTML('beforeend', links.filter((k) => k.place === 'hero').map((k) => linkA(k, l, 'btn g x')).join(''));
  $('footLinks').innerHTML = links.filter((k) => k.place === 'footer').map((k) => linkA(k, l)).join('') + `<a href="../index.php?r=login">${esc(d.t.login)}</a>`;

  const c = d.c, items = [];
  const wa = String(ct.whatsapp || '').replace(/[^0-9]/g, '');
  if (ct.phone) items.push(`<a href="tel:${esc(String(ct.phone).replace(/[^0-9+]/g, ''))}"><i class="ic bi bi-telephone"></i><span><small>${esc(c.phone)}</small><b>${esc(ct.phone)}</b></span></a>`);
  if (wa) items.push(`<a href="https://wa.me/${esc(wa)}" target="_blank" rel="noopener"><i class="ic bi bi-whatsapp"></i><span><small>${esc(c.wa)}</small><b>${esc(ct.whatsapp)}</b></span></a>`);
  if (ct.email) items.push(`<a href="mailto:${esc(ct.email)}"><i class="ic bi bi-envelope"></i><span><small>${esc(c.email)}</small><b>${esc(ct.email)}</b></span></a>`);
  if (ct.address) items.push(`<div><i class="ic bi bi-geo-alt"></i><span><small>${esc(c.addr)}</small><b>${esc(ct.address)}</b></span></div>`);
  if (ct.hours) items.push(`<div><i class="ic bi bi-clock"></i><span><small>${esc(c.hours)}</small><b>${esc(ct.hours)}</b></span></div>`);
  $('contactBox').innerHTML = items.join('');
  if (ct.note) $('contactNote').textContent = ct.note;
  $('contact').hidden = $('navContact').hidden = !items.length;

  $('ver').textContent = S.version ? 'FINCORE ' + S.version : 'FINCORE';
  document.querySelectorAll('.lang button').forEach((b) => b.setAttribute('aria-pressed', String(b.dataset.l === l)));
  renderBar(l);
  try { localStorage.setItem('fincore_site_lang', l); } catch (e) {}
}

// Notice bar: the newest notice marked "show at the top"; closing it hides that notice on this browser.
const barNotice = notices.find((n) => n.bar);
let barClosed = false;
try { barClosed = !!barNotice && localStorage.getItem('fincore_site_bar') === String(barNotice.id); } catch (e) {}
function renderBar(l) {
  if (!barNotice || barClosed) { $('bar').hidden = true; return; }
  const u = safeUrl(barNotice.url);
  $('barText').innerHTML = `<b>${esc(pick(barNotice.title, l))}</b>` + (u ? ` <a href="${esc(u)}"${ext(u) ? ' target="_blank" rel="noopener"' : ''}>${esc(T[l].more)} →</a>` : ` <a href="#news">${esc(T[l].more)} →</a>`);
  $('bar').hidden = false;
}
$('barX').addEventListener('click', () => { barClosed = true; $('bar').hidden = true; try { localStorage.setItem('fincore_site_bar', String(barNotice.id)); } catch (e) {} });

// Account request form -> request.php (saved for the platform admin under Website > Requests)
const form = $('reqForm');
form.addEventListener('submit', async (e) => {
  e.preventDefault();
  const l = document.documentElement.lang in T ? document.documentElement.lang : 'en';
  const msg = $('reqMsg'), btn = $('reqBtn');
  const show = (k) => { msg.dataset.k = k; msg.className = k === 'ok' ? 'ok' : 'err'; msg.textContent = T[l].msg[k] || T[l].msg.err; };
  const req = ['company', 'name', 'phone'];
  let bad = false;
  req.forEach((n) => { const el = form.elements[n]; const v = el.value.trim() !== ''; el.setAttribute('aria-invalid', String(!v)); if (!v) bad = true; });
  if (bad) { show('missing'); form.querySelector('[aria-invalid=true]').focus(); return; }
  const fd = new FormData(form); fd.append('lang', l);
  btn.disabled = true;
  try {
    const r = await fetch(S.request || 'request.php', { method: 'POST', body: fd, headers: { Accept: 'application/json' } });
    const j = await r.json().catch(() => ({}));
    if (j.ok) { form.reset(); show('ok'); } else { show(j.error && T[l].msg[j.error] ? j.error : 'err'); }
  } catch (err) { show('err'); }
  btn.disabled = false;
});
form.addEventListener('input', (e) => { if (e.target.getAttribute('aria-invalid') === 'true' && e.target.value.trim()) e.target.setAttribute('aria-invalid', 'false'); });

let lang = 'en';
try { const s = localStorage.getItem('fincore_site_lang'); if (s && T[s]) lang = s; } catch (e) {}
const q = new URLSearchParams(location.search).get('lang'); if (q && T[q]) lang = q;
render(lang);
document.querySelectorAll('.lang button').forEach((b) => b.addEventListener('click', () => render(b.dataset.l)));

const lb = $('lb');
document.addEventListener('click', (e) => {
  const s = e.target.closest('.shot'); if (!s) return;
  $('lbI').src = s.dataset.src; $('lbI').alt = s.dataset.cap; $('lbC').textContent = s.dataset.cap;
  if (lb.showModal) lb.showModal(); else lb.setAttribute('open', '');
});
$('lbX').addEventListener('click', () => lb.close());
lb.addEventListener('click', (e) => { if (e.target === lb) lb.close(); });
const galEl = $('gal');
const step = (dir) => galEl.scrollBy({ left: dir * Math.max(240, galEl.clientWidth * 0.8), behavior: 'smooth' });
$('gPrev').addEventListener('click', () => step(-1)); $('gNext').addEventListener('click', () => step(1));
galEl.addEventListener('keydown', (e) => { if (e.key === 'ArrowRight') step(1); if (e.key === 'ArrowLeft') step(-1); });
}
