<?php
/**
 * User manual text - English. si.php and ta.php have the same keys; anything missing there is shown in English.
 * Markers: {menu.key} = menu name in the reader's language, `Button` = a button or field on the screen, **bold**.
 */
return [
    '_ui' => [
        'manual' => 'User manual',
        'language' => 'Language',
        'print' => 'Print',
        'search' => 'Search the manual…',
        'contents' => 'Contents',
        'results' => 'Search results',
        'no_results' => 'Nothing found. Try another word.',
        'topics' => 'topics',
        'for_company' => 'Using FINCORE',
        'for_platform' => 'Platform admin',
        'welcome' => 'Welcome to FINCORE',
        'welcome_text' => 'This manual explains how to do each job in FINCORE, step by step, with pictures of the screens. Choose a chapter below or search for a word such as "receipt", "arrears" or "center".',
        'welcome_tip' => 'On any page, press the `?` button at the top to open the part of this manual that explains that page.',
        'steps' => 'How to do it',
        'read' => 'How to read it',
        'enlarge' => 'Open the picture in full size',
        'open' => 'Open this page',
        'top' => 'Back to top',
        'f_date' => 'date range (From and To)',
        'f_branch' => 'branch',
        'f_officer' => 'officer',
        'rep_open' => 'Open {menu.reports} and click **{report}**.',
        'rep_filter' => 'Choose the {filters}, then press `Run`.',
        'rep_more' => [
            'Press `Print` for a paper copy or `CSV` to open the figures in Excel (CSV needs the "export reports" permission).',
        ],
        'rep_tip' => 'You only see the branches you are allowed to work with. Totals are shown in the last row.',
    ],

    // ------------------------------------------------------------------ company chapters
    'start' => [
        'title' => 'Getting started',
        'intro' => 'Sign in, find your way around the screen and keep your account safe.',
        's' => [
            'login' => [
                't' => 'Sign in',
                'p' => 'Each member of staff has their own user name and password. Never share them: everything you do is recorded under your name.',
                'steps' => [
                    'Open the FINCORE address your company gave you.',
                    'Type your `Username` and `Password` and press `Sign in`.',
                    'If 2-step login is turned on for you, type the 6-digit code from your authenticator app.',
                    'The first time you sign in you must set a new password of your own.',
                ],
                'tips' => [
                    'Forgot your password? Use `Forgot password?` on the sign-in page to get a reset link by email, or ask your manager to reset it.',
                    'After 5 wrong passwords the account is locked for 15 minutes.',
                ],
            ],
            'dashboard' => [
                't' => 'The dashboard',
                'p' => 'The {menu.dashboard} shows today\'s work at a glance: collections, amounts due, arrears, applications waiting for you and recent activity. The figures cover only the branches you can work with.',
                'steps' => [
                    'Click {menu.dashboard} at the top of the menu at any time.',
                    'Click a box or a list item to open the matching page (for example the approval queue or the arrears list).',
                ],
            ],
            'menu' => [
                't' => 'Menu, search and language',
                'p' => 'The menu on the left holds every part of the system you are allowed to use. Groups such as {menu.lending} and {menu.collections} open and close when you click them.',
                'steps' => [
                    'To find a customer or a loan quickly, type a customer number, NIC, mobile number or loan number in the search box at the top and press Enter.',
                    'To change the language, click the language button (EN / SI / TA) at the top right and choose English, සිංහල or தமிழ்.',
                    'Press `?` at the top right to open the help for the page you are on.',
                    'On a phone, open the menu with the ☰ button.',
                ],
                'tips' => ['{menu.whats_new} lists the new features added in each FINCORE update.'],
            ],
            'account' => [
                't' => 'My account, password and 2-step login',
                'p' => 'Keep your password private and turn on 2-step login for extra safety.',
                'steps' => [
                    'Click your name at the top right and choose `My account`.',
                    'To change your password, type the current password and the new one twice, then save.',
                    'To turn on 2-step login, scan the QR code with an authenticator app (Google Authenticator, Microsoft Authenticator) and type the code it shows.',
                    'Choose the language you want FINCORE to open in.',
                ],
            ],
        ],
    ],

    'customers' => [
        'title' => 'Customers',
        'intro' => 'Register borrowers, find them again, keep their documents and notes.',
        's' => [
            'register' => [
                't' => 'Register a customer',
                'p' => 'Every loan belongs to a customer. Register the customer once; all their applications, loans, payments and documents are kept together.',
                'steps' => [
                    'Open {menu.crm} › {menu.new_customer}.',
                    'Fill in the name, NIC (or other ID), date of birth, mobile number and address. Fields marked * are required.',
                    'Add income, occupation and an emergency contact if you have them.',
                    'Choose the `Branch`, the `Responsible officer` and, for group lending, the `Center` and `Group`.',
                    'Press `Save`. FINCORE gives the customer a number automatically.',
                ],
                'tips' => [
                    '`Name with initials` and `Preferred name` fill in by themselves as you type the full name (Herath Mudiyanselage Nimal Perera gives H.M.N. Perera and Nimal). Change them if they are not right; once you type your own, FINCORE leaves them alone.',
                    'FINCORE checks the NIC number and warns you if a customer with the same NIC, mobile or name already exists. Check the warning before you save a second record.',
                    'Tick "Customer consents to receive SMS" only if the customer agreed to receive messages.',
                ],
            ],
            'list' => [
                't' => 'Find a customer',
                'steps' => [
                    'Open {menu.crm} › {menu.customers}.',
                    'Type a name, customer number, NIC or mobile number in the search box, or filter by branch, officer and status.',
                    'Click the customer\'s name to open the profile.',
                    'Press `Export` to download the list for Excel.',
                ],
            ],
            'profile' => [
                't' => 'The customer profile',
                'p' => 'The profile shows everything about one customer in tabs: details, loans, applications, payments, documents, guarantees, SMS sent, recovery actions and notes.',
                'steps' => [
                    'Open the customer from {menu.customers}.',
                    'Click a tab to see that part of the record.',
                    'Press `Edit` to correct details. Changes are recorded in the audit log.',
                    'In the notes tab, write a note and press `Add note`. Tick "Restricted" for notes only managers should read.',
                ],
            ],
            'score' => [
                't' => 'Credit score',
                'p' => 'Every customer has a credit score from 0 to 100, worked out from their own repayment history with your company. It is shown on the customer profile and on each loan application.',
                'steps' => [
                    'Open the customer from {menu.customers}. The score, grade and risk band are under the totals.',
                    'Click `How is this worked out?` to see each factor and its points.',
                    'On an application the score is shown at the top and in the eligibility checks, so the approver sees it before deciding.',
                ],
                'tips' => [
                    'Grades: A 80 and above very low risk, B 65-79 low, C 50-64 medium, D 35-49 high, E below 35 very high risk.',
                    'Points: instalments paid on time (+), instalments more than 30 days late (-), days overdue today, loans fully repaid (+), written-off loans (-) and broken promises to pay (-). A blacklisted customer scores 10 or less. A new customer starts at 50.',
                ],
            ],
            'location' => [
                't' => 'Home location and customer map',
                'p' => 'Field officers save a customer\'s home location in the FINCORE Field app. In the office you see it on the customer\'s profile and on the customer map.',
                'steps' => [
                    'On the customer\'s {menu.customers} profile, the Home location box shows the map, who saved the location and when.',
                    'Press `Directions` to open Google Maps with the route to the customer\'s home.',
                    'To set or correct it from the office, paste a Google Maps link (or type "7.2906, 80.6337") and press `Set location`.',
                    'Open {menu.crm} › {menu.customer_map} to see every customer with a location. Choose a branch or officer; click a dot for the customer\'s name, loans and directions.',
                ],
                'tips' => ['Blue dots have active loans, grey dots do not.'],
            ],
            'documents' => [
                't' => 'Customer documents',
                'p' => 'Keep copies of the NIC, photo, proof of address and other papers with the customer.',
                'steps' => [
                    'Open the customer and click the documents tab.',
                    'Choose the document type, choose the file (JPG, PNG, WEBP or PDF, up to 5 MB) and press `Upload`.',
                    'Click a file name to view it, or the download icon to save it.',
                    'After checking the original, press `Mark verified`.',
                ],
                'tips' => ['Documents are private: they open only for signed-in staff with the documents permission, and every download is recorded.'],
            ],
        ],
    ],

    'centers' => [
        'title' => 'Centers & groups',
        'intro' => 'Group lending: centers meet on a set day, members belong to groups, and the whole center is collected in one go.',
        's' => [
            'create' => [
                't' => 'Create a center',
                'steps' => [
                    'Open {menu.centers_group} › {menu.centers} and press `New center`.',
                    'Enter the `Code`, `Center name`, village and meeting place.',
                    'Choose the `Branch` and the `Field / recovery officer`.',
                    'Set the `Meeting day` and `Time`, and the center leader\'s name and phone.',
                    'Press `Save`.',
                ],
            ],
            'groups' => [
                't' => 'Groups and members',
                'p' => 'A center holds groups (usually 5 members each). Members are registered customers.',
                'steps' => [
                    'Open the center from {menu.centers}.',
                    'Type a group name and press `Add group`.',
                    'Search for a customer and press `Add to center`, choosing the group. A customer already in another center can be moved.',
                    'Choose the group leader and press `Save`.',
                ],
            ],
            'meetings' => [
                't' => 'Center meetings',
                'p' => '{menu.center_meetings} lists the centers meeting on a day, with the amount due at each.',
                'steps' => [
                    'Open {menu.centers_group} › {menu.center_meetings}.',
                    'Choose the date (tick `My centers` to see only yours) and press `Filter`.',
                    'Press the printer icon next to a center to print its collection sheet for the meeting.',
                    'After the meeting, press `Collect` to record the payments.',
                ],
            ],
            'collect' => [
                't' => 'Center collection',
                'p' => 'Record the payments of all members of a center at once, after the meeting.',
                'steps' => [
                    'Open {menu.centers_group} › {menu.center_collect} and choose the center.',
                    'Check the `Date` and the `Cash account` the money goes into.',
                    'Type the amount each member paid, or press `Fill all due` to fill every amount due and then change the ones that differ.',
                    'Mark who attended, then press `Post center collection`.',
                    'FINCORE posts one receipt per member and keeps the whole batch together under a batch number.',
                ],
                'tips' => ['Field officers can also collect a center on their phone with the field app; the batch then comes in when the phone syncs.'],
            ],
        ],
    ],

    'products' => [
        'title' => 'Loan products',
        'intro' => 'Products hold your lending rules: amounts, terms, interest, fees, penalties and approvals.',
        's' => [
            'list' => [
                't' => 'Loan products',
                'steps' => [
                    'Open {menu.lending} › {menu.products}.',
                    'Click a product to see its rules and its version history.',
                    'Use the status button to stop a product from being used for new applications.',
                ],
                'tips' => ['When you change a product FINCORE saves a new version. Loans already given keep the rules they were given with.'],
            ],
            'create' => [
                't' => 'Create or change a product',
                'steps' => [
                    'Press `New product` (or `Edit` on a product).',
                    'Enter the code, name and category, and the branches that may use it.',
                    'Set the minimum, maximum and default amount, and the number of instalments allowed.',
                    'Choose the repayment frequencies (daily, weekly, fortnightly, monthly) and the first repayment rule.',
                    'Choose the interest `Method` (flat, reducing balance…), `Interest rate %` and rate basis.',
                    'Set processing, service and document fees, insurance, the late penalty and grace days.',
                    'Set the guarantors, approval levels and documents required, then press `Save`.',
                ],
                'tips' => [
                    'In *Repayment schedule*, `Schedule balance shows` decides the Balance column: `Total payable remaining` starts at the total payable (loan + interest + financed fees) and goes down by each rental to zero; `Principal outstanding` shows only the principal still owed. Upfront fees and compulsory savings only reduce the amount paid out.',
                    '`Round rental up to` rounds every rental up to Rs. 1, 5, 10, 50 or 100 (for easy cash collection); the last instalment is smaller and takes the difference. Flat-rate rentals are always the same amount each instalment.',
                    'Under the repayment rules, `Allow top-up loans`, `Top-up: minimum instalments paid` and `Top-up: minimum % of principal repaid` decide when a running loan can be topped up.',
                ],
            ],
        ],
    ],

    'applications' => [
        'title' => 'Applications & approval',
        'intro' => 'From the loan request to the approved loan: application, checks, guarantors and approval.',
        's' => [
            'new' => [
                't' => 'New loan application',
                'steps' => [
                    'Open {menu.lending} › {menu.applications} and press `New application` (or start from the customer\'s profile).',
                    'Search for and choose the customer.',
                    'Choose the `Loan product`, then type the `Amount`, `Instalments` and `Frequency`. The repayment schedule is shown on the right as you type.',
                    'Enter the purpose, the customer\'s income and expenses and your assessment notes.',
                    'Press `Save draft` to finish later, or `Submit for review` to send it for approval.',
                ],
            ],
            'custom' => [
                't' => 'Custom loan (your own terms)',
                'p' => 'For a loan that does not fit any product, choose **Custom loan** as the product and type the terms yourself.',
                'steps' => [
                    'In a new application, choose `Custom loan` in the product list.',
                    'Enter the interest method, rate and period, the fees, penalty, grace days and guarantors required.',
                    'Write the `Reason for custom terms` (required).',
                    'Check the schedule and submit for review as usual.',
                ],
                'tips' => ['Only users with the custom loan permission see this option.'],
            ],
            'calculator' => [
                't' => 'Loan calculator',
                'p' => 'Show a customer the instalment and total cost before making an application.',
                'steps' => [
                    'Open {menu.lending} › {menu.calculator}.',
                    'Choose a product (or custom terms), amount, instalments, frequency and start date.',
                    'Read the instalment, total interest and the full schedule. Press `Print` to give it to the customer.',
                ],
            ],
            'review' => [
                't' => 'Checks, guarantors, collateral and documents',
                'steps' => [
                    'Open the application from {menu.applications}.',
                    'In the guarantors tab, add each guarantor and tick that consent was obtained.',
                    'In the collateral tab, record any security and its estimated value.',
                    'In the documents tab, upload the signed application and other papers.',
                    'Record the verification visit, then press `Submit for review`.',
                ],
            ],
            'approve' => [
                't' => 'Approve, return or reject',
                'p' => 'Applications waiting for a decision are in the {menu.approvals}. You can only approve up to the limit of your role.',
                'steps' => [
                    'Open {menu.lending} › {menu.approvals} and open the application.',
                    'Check the customer, the schedule, guarantors, documents and the officer\'s notes.',
                    'Change the `Approved amount`, `Instalments` or `Rate %` if needed and write the conditions.',
                    'Press `Approve`, `Return for correction`, `Request info` or `Reject`.',
                ],
                'tips' => ['Products can need more than one approval level. The application moves to the next approver until all levels have approved.'],
            ],
        ],
    ],

    'loans' => [
        'title' => 'Loans',
        'intro' => 'Pay out approved loans, follow each loan\'s schedule and print its documents.',
        's' => [
            'disburse' => [
                't' => 'Disburse (pay out) a loan',
                'steps' => [
                    'Open the approved application.',
                    'In the disbursement panel, choose the `Disbursement date` and `Method` (cash, bank transfer, cheque).',
                    'Choose the cash or bank account the money is paid from and type the reference.',
                    'Press `Confirm disbursement`. The loan becomes active, the schedule is fixed and the accounting entries are posted.',
                    'Print the disbursement voucher and the loan agreement for signing.',
                ],
                'tips' => ['Fees set to be deducted are taken from the amount paid out; the voucher shows the net amount.'],
            ],
            'list' => [
                't' => 'Find a loan',
                'steps' => [
                    'Open {menu.lending} › {menu.loans}.',
                    'Search by loan number, customer, NIC or mobile, or filter by branch, officer, product and status.',
                    'Click the loan number to open it.',
                ],
            ],
            'view' => [
                't' => 'The loan page',
                'p' => 'The loan page shows the balance outstanding, arrears and days past due, the repayment schedule, all payments and the activity log.',
                'steps' => [
                    'Open the loan.',
                    'The schedule tab shows each instalment, what was paid and what is still due.',
                    'The payments tab shows every receipt; from here you can print a receipt again or request a reversal.',
                    'Use `Receive payment` to take a payment for this loan.',
                ],
            ],
            'documents' => [
                't' => 'Statement, agreement and voucher',
                'steps' => [
                    'On the loan page, open `Documents`.',
                    'Choose `Customer statement`, `Loan agreement & schedule` or `Disbursement voucher`.',
                    'Press `Print` (or save as PDF from the print window).',
                ],
            ],
            'change' => [
                't' => 'Settle, reschedule or write off',
                'steps' => [
                    'On the loan page, open `More`.',
                    '`Settle` closes the loan early: FINCORE shows the amount to pay, including any early settlement charge.',
                    '`Reschedule / restructure` makes a new schedule for the balance (new term or frequency).',
                    '`Write off` removes a loan that will not be recovered; it needs the write-off permission and a reason.',
                ],
                'tips' => ['All of these are recorded in the audit log and posted to the accounts.'],
            ],
            'topup' => [
                't' => 'Top-up loan',
                'p' => 'A top-up gives a customer a new, bigger loan while the old loan is still running. On the day it is paid out, the new loan settles the old loan and the customer gets only the balance.',
                'steps' => [
                    'Open the running loan and press `Top up`.',
                    'FINCORE checks the product rules: no arrears, enough instalments paid and enough of the loan repaid. If a rule is not met, the reason is shown.',
                    'The application form opens with the customer and product filled in and the settlement amount of the old loan shown. Enter the new amount, instalments and frequency and press `Submit for review`.',
                    'Approve the application as usual.',
                    'Under `Disburse loan` you see the net amount, the settlement of the old loan and the cash to the customer. Press `Confirm disbursement`.',
                    'The old loan is closed as settled. The new loan shows "Top-up loan" with a link to the old loan, and the disbursement voucher shows the deduction.',
                ],
                'tips' => [
                    'The settlement amount is worked out again on the payout date.',
                    'Set the top-up rules on the loan product: `Allow top-up loans`, the minimum instalments paid and the minimum % repaid.',
                    'The `Top-up loans` report lists every top-up with the amount used to settle the old loan and the cash paid.',
                ],
            ],
        ],
    ],

    'payments' => [
        'title' => 'Payments & receipts',
        'intro' => 'Take loan payments at the office, print receipts and correct mistakes.',
        's' => [
            'pay' => [
                't' => 'Receive a payment',
                'steps' => [
                    'Open {menu.collections} › {menu.payment}.',
                    'Search for the loan by loan number, customer name, NIC or mobile and choose it.',
                    'Type the `Amount`. The buttons show the arrears, the amount due now, and due now plus the next instalment.',
                    'Choose the `Method` and the account it is `Received into`, and add the slip or cheque number.',
                    'Press `Record payment & print receipt`.',
                ],
                'tips' => ['The payment is shared out in the order set in the product (for example penalty, then interest, then principal).'],
            ],
            'receipt' => [
                't' => 'Receipts',
                'steps' => [
                    'The receipt opens after each payment. Press `Print`.',
                    'To print a receipt again, open the loan, go to the payments tab and click the receipt number.',
                ],
                'tips' => ['If SMS is turned on, the customer also gets a message with the amount and the new balance.'],
            ],
            'reverse' => [
                't' => 'Reverse a wrong payment',
                'p' => 'A posted receipt is never deleted. If it was wrong, it is reversed, and the reversal is recorded.',
                'steps' => [
                    'Open the loan and go to the payments tab.',
                    'Press `Reverse` next to the receipt, write the reason and press `Submit reversal`.',
                    'If the amount is above the limit your company set, a manager must approve it in {menu.collections} › {menu.reversals}.',
                    'Once approved, the loan balance and the accounts are corrected.',
                ],
            ],
        ],
    ],

    'savings' => [
        'title' => 'Savings accounts',
        'intro' => 'Customer savings accounts with deposits, withdrawals and receipts, and compulsory savings held back from loans. FINCORE support turns savings on for your company.',
        's' => [
            'setup' => [
                't' => 'Turn on and set up savings',
                'p' => 'Savings are turned on for your company by FINCORE support. After that, {menu.savings_group} appears in the menu and a *Savings accounts* box appears in {menu.settings}.',
                'steps' => [
                    'Open {menu.settings}. In *Savings accounts*, tick `Open a savings account automatically when a customer is registered` if every new customer should get an account.',
                    'Under *Numbering prefixes*, set the savings account prefix (for example SAV) and the savings receipt prefix (for example SVR). Numbers follow in order: SAV-000001, SAV-000002 and so on. A number is never used twice in your company.',
                    'Press `Save settings`.',
                    'Existing customers without an account: press `Open for all` in the same box.',
                ],
                'tips' => ['Automatic accounts also open for customers registered in the FINCORE Field app.', 'Savings money is shown in the chart of accounts as the liability *Customer Savings Deposits* (2300): it is money the company owes its customers.'],
            ],
            'accounts' => [
                't' => 'Savings accounts list',
                'p' => '{menu.savings_group} › {menu.savings} lists every account with the customer, branch, last transaction and balance, and the total balance at the top.',
                'steps' => [
                    'Search by account number, customer name, NIC or mobile.',
                    'To open an account by hand, open the customer and press `Open savings account` in the savings box.',
                    'Click an account number to see its transactions.',
                ],
            ],
            'deposit' => [
                't' => 'Deposits and withdrawals',
                'steps' => [
                    'Open the savings account (from the list or from the customer page: `Deposit / withdraw`).',
                    'Deposit: enter the amount, check the date, method and the cash or bank account, and press `Save deposit`.',
                    'Withdrawal: enter the amount (not more than the balance) and press `Pay withdrawal`. This needs the *Savings withdrawals & reversals* permission.',
                    'Press `Print receipt` in the green box to print the receipt.',
                    'A wrong entry: press the red arrow on the transaction, give a reason and press `Reverse`. The balance and the accounts are corrected.',
                ],
                'tips' => ['Deposit: Dr Cash / Bank, Cr Customer Savings Deposits. Withdrawal: the opposite.', 'An account can be closed when its balance is zero.'],
            ],
            'receipt' => [
                't' => 'Savings receipt',
                'p' => 'Every deposit, withdrawal and compulsory saving has a numbered receipt with the customer, account number, amount and the new savings balance. Use the buttons at the top to print it in English, Sinhala or Tamil, or save it as PDF.',
            ],
            'loan' => [
                't' => 'Compulsory savings from a loan',
                'p' => 'A loan product (or a custom loan) can hold back savings when the loan is paid out. The customer signs for the full loan amount, interest and instalments are on the full amount, and the savings part is put into the customer\'s savings account instead of being paid in cash.',
                'steps' => [
                    'Open the loan product and press `Edit`. In *Compulsory savings*, choose `% of loan amount` or `Fixed amount (Rs.)` and enter the value. Save (this makes a new product version).',
                    'For a custom loan, choose the savings type and amount in *Custom loan terms*.',
                    'The schedule preview and the application show *Compulsory savings* and the lower *Net disbursed* amount.',
                    'On disbursement FINCORE opens a savings account if the customer has none and credits the savings to it.',
                    'Example: loan 100,000, upfront fees 2,500, savings 5% = 5,000. Cash paid out = 100,000 − 2,500 − 5,000 = 92,500. Instalments are the same as without savings.',
                ],
                'tips' => ['Accounting at disbursement: Dr Loan Portfolio 100,000; Cr Cash 92,500; Cr Fee Income 2,500; Cr Customer Savings Deposits 5,000.', 'The loan page, disbursement voucher and loan agreement show the savings deduction and the savings account.', 'Rescheduling a loan does not take savings again.'],
            ],
            'field' => [
                't' => 'Savings deposits in the Field app',
                'steps' => [
                    'In FINCORE Field, open the customer. The *Savings* box shows the account and balance.',
                    'Press `Deposit`, enter the amount (or tap a quick amount) and press `Save`. It works without internet.',
                    'The receipt prints on the Bluetooth printer when automatic printing is on, or press `Print receipt` on the Sync screen.',
                    'When the phone syncs, the deposit is posted and gets its receipt number. If the customer had no account, one is opened.',
                ],
                'tips' => ['Officers need the *Open savings accounts & take deposits* permission.'],
            ],
        ],
    ],

    'field' => [
        'title' => 'FINCORE Field app (phone)',
        'intro' => 'The phone app for field officers: collect in the villages, register customers with their home location and photos, and find the way to them. Everything works without internet and syncs later.',
        's' => [
            'due' => [
                't' => 'Due list and collection sheet',
                'steps' => [
                    'Open {menu.collections} › {menu.due_today}.',
                    'Choose the date, branch, officer or route.',
                    'Press `Print sheet` to take a paper list of customers and amounts due.',
                ],
            ],
            'app' => [
                't' => 'Install and sign in',
                'p' => '{menu.field} is a separate app for phones. It opens from {menu.collections} › {menu.field} or from the app address (for example app.yourcompany.lk).',
                'steps' => [
                    'On the phone, open the app address in Chrome and sign in with your FINCORE username and password.',
                    'Press `Install app` (or browser menu › "Add to Home screen"). The app then opens from its own icon, full screen.',
                    'The first screen shows today\'s amount to collect, what you collected and the center meetings of the day.',
                    'After the first sign-in with internet you can also sign in without internet on the same phone. `Lock` keeps the data on the phone; "Sign out and clear" removes it.',
                ],
                'tips' => ['Choose English, Sinhala or Tamil on the sign-in screen or under Sync › Settings.', 'Offline sign-in, GPS and the camera need an https address.'],
            ],
            'collect' => [
                't' => 'Collect a payment or record a visit',
                'p' => 'Tap `Collect` at the bottom. Search by name, loan number, NIC or mobile, or use `Mine`, `Nearest` and the arrears filter.',
                'steps' => [
                    'Tap the customer\'s loan. The sheet shows the amount due now, arrears and outstanding.',
                    'Choose the outcome: `Paid`, part paid, `Promise` (with date and amount), `Not home`, refused or other.',
                    'Type the `Amount received (cash)` (a due-amount button fills it in) and add a note if needed.',
                    'Press `Save`. With internet the receipt is issued at once and the customer gets the SMS; without internet it waits on the phone.',
                ],
            ],
            'center' => [
                't' => 'Collect a whole center',
                'p' => 'At the meeting you collect for all members at once.',
                'steps' => [
                    'On the first screen tap the center under today\'s meetings, or tap `Center` and choose it.',
                    'Press `Fill all due`, then correct the amounts of members who paid more or less.',
                    'Tick "absent" for members who did not come, then press `Save all`.',
                    'All receipts are grouped into one center batch for the cashier.',
                ],
            ],
            'register' => [
                't' => 'Register a new customer with GPS and photos',
                'p' => 'Tap the orange + button (or `New customer`) to register a customer at their home, even offline.',
                'steps' => [
                    'Type the name, NIC and mobile. The NIC is checked at once: the date of birth and gender are filled in, and a customer already registered with that NIC is shown.',
                    'Add the address, district and the other details you know.',
                    'Stand at the customer\'s home and press `Capture` under Home location (GPS). Wait until the accuracy is good (a few metres).',
                    'Under `Photos` take the customer photo and the NIC front and back with the camera.',
                    'Press `Save customer`. The customer gets a number when the phone syncs; the location and photos are sent with it.',
                ],
                'tips' => ['A customer saved offline can be opened and collected from at once.', 'If a customer is refused when syncing (for example the NIC is already used), Sync shows the reason with a `Fix` button.'],
            ],
            'customer' => [
                't' => 'Find the customer: call, WhatsApp, directions',
                'p' => 'The customer page in the app has buttons for everything you need on the road.',
                'steps' => [
                    'Open the customer from `Customers` or from a loan.',
                    'Press `Call` or WhatsApp to contact the customer.',
                    'Press `Directions` to open Google Maps with the route to the saved home location.',
                    'No location yet? Press `Set location` at the home, check the pin and press `Save this location`. Use `Move pin` to correct it.',
                    'The `Map` tab shows your customers around you; `Nearest` lists them by distance.',
                ],
            ],
            'offline' => [
                't' => 'Working offline and syncing',
                'p' => 'The app keeps working without internet: sign-in, the customer list, search, payments, visits, new customers, locations and photos are all saved on the phone.',
                'steps' => [
                    'Before leaving the office, open the app with internet so the list is fresh (it also refreshes by itself).',
                    'Work as usual. The cloud icon at the bottom shows how many entries are waiting.',
                    'When the phone is back online the app syncs by itself. Open `Sync` and press `Sync now` to send at once.',
                    'Each entry is sent only once, even if you press sync again or the signal drops mid-way. Failed entries show the reason with `Retry` or `Fix`.',
                ],
                'tips' => ['Do not use "Sign out and clear" while entries are waiting.', 'The office sees synced entries under {menu.collections} › {menu.sync_log}.'],
            ],
            'print' => [
                't' => 'Printing receipts (Bluetooth printer)',
                'p' => 'The app can print a receipt for the customer as soon as a payment is saved - also without internet. It works with small thermal receipt printers: 80 mm, 58 mm and 48 mm paper.',
                'steps' => [
                    'Turn on the printer and the phone\'s Bluetooth. Open `Sync` and go down to *Receipt printer*.',
                    'Choose the printer type: `Bluetooth` (most Bluetooth receipt printers, Chrome on Android), `RawBT app` (printers that only use classic Bluetooth - install the free RawBT app first) or `Phone print` (the phone\'s print screen).',
                    'For Bluetooth press `Connect printer` and pick your printer from the list. The app remembers it.',
                    'Choose the paper width (80, 58 or 48 mm), the text size and the number of copies, then press `Test print`.',
                    'Turn on *Print receipt automatically*. Every payment and every member of a center collection now prints a receipt.',
                    'To print again, open `Sync` and press `Print receipt` on the payment. After the phone has synced the receipt shows the official receipt number; before that it shows a reference (FC-…).',
                ],
                'tips' => ['On iPhone (Safari) the app uses Phone print: the print preview opens after each payment. Choose an AirPrint printer, or a printer app that appears in the print screen.', 'Receipts print in the printer\'s own font with English letters, so they are sharp and fast. Use *Phone print* if names must print in Sinhala or Tamil.', 'The company can turn automatic printing on for all phones in {menu.settings} (each phone can still change it). The receipt heading uses the company name, address, phone and receipt footer from the same page.'],
            ],
            'routes' => [
                't' => 'Collection routes',
                'steps' => [
                    'Open {menu.collections} › {menu.routes}.',
                    'Type a route name, choose the branch and officer and press `Create route`.',
                    'Open the route and add customers with `Add`.',
                    'Type a number next to each customer for the order you visit them, then press `Save order`.',
                ],
            ],
            'reconcile' => [
                't' => 'Cash reconciliation',
                'p' => 'At the end of the day each collector hands in the cash. The system total and the cash counted must agree.',
                'steps' => [
                    'Open {menu.collections} › {menu.reconcile} and choose the date.',
                    'The collector checks the system total, types the cash counted and presses `Submit`.',
                    'The cashier or manager checks the cash and presses `Approve`. Any difference is recorded.',
                ],
            ],
            'sync' => [
                't' => 'Offline sync queue',
                'p' => '{menu.sync_log} shows entries sent from phones. Most are posted automatically; any that could not be posted (for example a loan that was already closed) wait here.',
                'steps' => [
                    'Open {menu.collections} › {menu.sync_log}.',
                    'Check entries marked as problems, then press `Resolve` after fixing them.',
                ],
            ],
        ],
    ],

    'recovery' => [
        'title' => 'Arrears & recovery',
        'intro' => 'Follow up overdue loans, record promises to pay and track each case.',
        's' => [
            'list' => [
                't' => 'Arrears list',
                'steps' => [
                    'Open {menu.collections} › {menu.recovery}.',
                    'Filter by branch, officer or days past due (DPD) band.',
                    'Press `Open case` on a loan to start recovery, or open an existing case.',
                ],
            ],
            'case' => [
                't' => 'Recovery case and follow-ups',
                'steps' => [
                    'Open the case.',
                    'After each call or visit, record what happened, a `Promise-to-pay date` and `Promised amount` if given, and the `Next follow-up` date. Press `Save follow-up`.',
                    'Change the `Status`, `Priority` or `Assigned to` and press `Update case`.',
                    'Payments received are matched to promises automatically.',
                ],
            ],
        ],
    ],

    'accounting' => [
        'title' => 'Accounting',
        'intro' => 'Loans, payments and fees post to the accounts automatically. Here you add expenses, transfers and journals and read the financial statements.',
        's' => [
            'coa' => [
                't' => 'Chart of accounts',
                'steps' => [
                    'Open {menu.accounting} › {menu.coa}.',
                    'To add an account, type the `Code` and `Name`, choose the `Type` and press `Save`.',
                    'Tick "Cash or bank account" for accounts that can receive payments (cash in hand, each bank account).',
                ],
            ],
            'journals' => [
                't' => 'Journals',
                'steps' => [
                    'Open {menu.accounting} › {menu.journals} to see every entry (automatic and manual).',
                    'Press `Manual journal`, choose the date and branch and write a description.',
                    'Add lines with `+ line`: account, debit or credit. Debits and credits must be equal.',
                    'Press `Post journal`. To cancel a journal later, open it and press `Reverse journal`.',
                ],
            ],
            'expenses' => [
                't' => 'Expenses',
                'steps' => [
                    'Open {menu.accounting} › {menu.expenses}.',
                    'Choose the `Expense account`, type the `Amount` and `Date`, choose `Paid from` (cash or bank) and the branch.',
                    'Add the payee and bill number and press `Save expense`.',
                ],
            ],
            'transfer' => [
                't' => 'Cash and bank transfers',
                'steps' => [
                    'Open {menu.accounting} › {menu.transfer}.',
                    'Choose `From` and `To` (for example cash in hand to the bank), the `Amount` and `Date`.',
                    'Type the deposit slip number and press `Post transfer`.',
                ],
            ],
            'books' => [
                't' => 'Cashbook, ledger and trial balance',
                'steps' => [
                    'Open {menu.accounting} › {menu.cashbook}, choose an account and dates and press `Show` to see every entry and the running balance.',
                    'Open {menu.trial_balance} to check that total debits equal total credits.',
                ],
            ],
            'statements' => [
                't' => 'Profit & loss and balance sheet',
                'steps' => [
                    'Open {menu.accounting} › {menu.pl}, choose the period and branch and press `Show`.',
                    'Open {menu.balance_sheet} for assets, liabilities and equity on a date.',
                    'Press `Print` to keep a copy.',
                ],
            ],
            'bank' => [
                't' => 'Bank reconciliation',
                'steps' => [
                    'Open {menu.accounting} › {menu.bank_recon}.',
                    'Choose the bank `Account`, the `Statement date` and type the `Statement balance` from the bank.',
                    'Note unpresented cheques or deposits and press `Reconcile`.',
                ],
            ],
            'periods' => [
                't' => 'Closing a period',
                'p' => 'Close a month when its accounts are final. Nothing can then be posted with a date in that month.',
                'steps' => [
                    'Open {menu.accounting} › {menu.periods}.',
                    'Press `Close period` on the month. A user with permission can `Reopen` it if a correction is needed.',
                ],
            ],
        ],
    ],

    'reports' => [
        'title' => 'Reports',
        'intro' => 'Ready reports for lending, collections, arrears, credit risk, centers, savings, income and staff. Each can be printed or exported.',
        's' => [
            'overview' => [
                't' => 'Using reports',
                'steps' => [
                    'Open {menu.reports} in the menu. Reports are grouped by subject.',
                    'Click a report, set the filters at the top and press `Run`.',
                    'Press `Print` for a paper copy, or `CSV` to open it in Excel.',
                ],
                'tips' => ['Money is shown in rupees with two decimals; the last row holds the totals.'],
            ],
            'customers' => ['read' => 'One row per customer: number, name, NIC, mobile, district, branch, officer, status, date registered and number of active loans. The date range filters by date registered.'],
            'pipeline' => ['read' => 'One row per application in the period with the product, requested and approved amount, term and status. Use it to see how many applications are waiting, approved or rejected.'],
            'disbursements' => ['read' => 'Each loan paid out in the period: principal, upfront fees taken, net amount paid and the contract interest. The totals show how much was lent.'],
            'outstanding' => ['read' => 'Every active loan today: principal, interest, fees and penalty still owed, the total outstanding, days past due (DPD) and arrears.'],
            'portfolio' => ['read' => 'Portfolio at risk (PAR) by branch and product. PAR>30 % is the share of the outstanding principal on loans more than 30 days late. Lower is better.'],
            'collections' => ['read' => 'Every receipt in the period and how it was shared out (principal, interest, fees, penalty). The source shows office, field app or center collection.'],
            'daily' => ['read' => 'One row per day and collector: number of receipts and cash and non-cash totals. Use it to check each day\'s cash.'],
            'expected' => ['read' => 'Instalments that fell due in the period, the amount expected, how much has been recovered against them and the shortfall. This is the collection rate.'],
            'arrears' => ['read' => 'Overdue loans today with days past due, ageing band, arrears amount and the last payment date. Call these customers first.'],
            'recovery' => ['read' => 'Follow-ups recorded in the period: action, outcome, promises to pay with their date and amount, and whether each promise was kept.'],
            'reversals' => ['read' => 'Receipts reversed and loans written off in the period, with amount, reason and who did it. Managers should check this report regularly.'],
            'income' => ['read' => 'Income by month and account: interest, fees, penalties and other income, as posted in the accounts.'],
            'centers' => ['read' => 'For each center: groups, members, active loans, principal outstanding, overdue loans, arrears and the amount collected in the period.'],
            'center_batches' => ['read' => 'Each center collection batch: date, center, who collected it, office or field app, number of receipts, any not posted, attendance and total.'],
            'officers' => ['read' => 'For each officer: loans and amount disbursed, amount collected, active and overdue loans and arrears. Use it for monthly performance reviews.'],
            'credit_score' => ['read' => 'Every borrower with their credit score (0-100), grade A to E and risk band, number of loans, running loans, outstanding, days overdue, on-time % and broken promises. Highest score first.'],
            'credit_risk' => ['read' => 'One row per grade: customers, running loans, outstanding, share of the portfolio, arrears and % at risk. In a healthy book most of the money is in grades A and B.'],
            'risk_watch' => ['read' => 'Borrowers with running loans in grade D or E, lowest score first, with arrears, days overdue, last payment and a suggested action. Use it every week to plan calls and visits.'],
            'topups' => ['read' => 'Each top-up loan paid out in the period: the new loan, the loan it settled, new principal, fees, the amount used to settle the old loan and the cash given to the customer.'],
            'savings_balances' => ['read' => 'Every savings account with deposits, compulsory savings from loans, withdrawals and the balance on the end date. The total balance equals the Customer Savings Deposits account.'],
            'savings_txns' => ['read' => 'Each savings transaction in the period with receipt number, account, customer, type (deposit, withdrawal, from loan, reversal), loan or reference, source (web or app) and who took it.'],
        ],
    ],

    'sms' => [
        'title' => 'SMS & notifications',
        'intro' => 'Automatic SMS to customers for payments, disbursements, reminders and overdue notices.',
        's' => [
            'settings' => [
                't' => 'SMS settings',
                'steps' => [
                    'Open {menu.admin} › {menu.sms} › settings.',
                    'Tick `Enable automatic customer SMS`.',
                    'Choose the platform eSMS account, or your own Dialog eSMS account and type its username, password and sender mask.',
                    'Choose which messages are sent automatically and press `Save settings`.',
                    'Press `Send test` to send a test message to your phone.',
                ],
            ],
            'templates' => [
                't' => 'Message templates',
                'steps' => [
                    'Open the SMS templates page.',
                    'Change the wording for each message in English, Sinhala and Tamil. Words in braces such as {amount} are filled in by FINCORE.',
                    'Press `Save templates`. Each customer gets the message in their preferred language.',
                ],
            ],
            'log' => [
                't' => 'SMS log and sending a message',
                'steps' => [
                    'Open {menu.sms} to see every message with its time, number, event and status.',
                    'Press `Retry` on a failed message to send it again.',
                    'To send one message by hand, open `Send SMS`, type the `Mobile number` and `Message` and send.',
                ],
            ],
        ],
    ],

    'company' => [
        'title' => 'Company administration',
        'intro' => 'Branches, staff and their permissions, company settings, email, audit log, subscription and support.',
        's' => [
            'branches' => [
                't' => 'Branches',
                'steps' => [
                    'Open {menu.admin} › {menu.branches}.',
                    'Type the `Code`, `Name`, address and phone and press `Save`.',
                ],
            ],
            'users' => [
                't' => 'Users & staff',
                'steps' => [
                    'Open {menu.admin} › {menu.users} and press `New user`.',
                    'Enter the `Username`, a `Temporary password`, full name, email and phone.',
                    'Choose the `Role`, the `Language` and the `Branches` the user can work in.',
                    'Press `Save user`. The user must change the password at first sign-in.',
                    'Use `Reset password`, `Reset MFA` or `Unlock account` when staff need help signing in. Set the status to inactive when someone leaves.',
                ],
            ],
            'roles' => [
                't' => 'Roles & permissions',
                'p' => 'A role is a set of permissions, for example Cashier, Field officer or Branch manager.',
                'steps' => [
                    'Open {menu.admin} › {menu.roles} and open a role or press `New role`.',
                    'Tick what the role may do, set the `Approval limit` (largest loan it may approve) and whether it can see all branches.',
                    'Press `Save role`.',
                ],
            ],
            'settings' => [
                't' => 'Company settings',
                'steps' => [
                    'Open {menu.admin} › {menu.settings}.',
                    'Enter the company name, legal name, registration number, address and contacts printed on receipts and letters.',
                    'Set the default language, receipt footer, NIC check, reversal limit, duplicate checks, arrears ageing bands and reminder days.',
                    'Press `Save settings`.',
                ],
            ],
            'email' => [
                't' => 'Company email',
                'steps' => [
                    'Open {menu.admin} › {menu.email}.',
                    'Choose whether to send emails, the sender name and reply-to address.',
                    'To use your own mail server, tick `Use our own SMTP server` and enter its details. Send a test email to check.',
                ],
            ],
            'audit' => [
                't' => 'Audit log',
                'p' => 'Every important action (sign-ins, changes, approvals, payments, reversals, downloads) is recorded with the user, time and details. It cannot be edited.',
                'steps' => [
                    'Open {menu.admin} › {menu.audit}.',
                    'Filter by user, action or date to find what happened.',
                ],
            ],
            'billing' => [
                't' => 'Subscription',
                'steps' => [
                    'Open {menu.admin} › {menu.billing} to see your plan, its limits and invoices.',
                    'Pay invoices before the due date. If payment is late the system becomes read-only until it is paid.',
                ],
            ],
            'support' => [
                't' => 'Getting support',
                'steps' => [
                    'Open {menu.support}, type the `Subject` and `Message` and press `Send`.',
                    'If the support team asks to look at your data, a request appears here. Press `Approve` to allow read-only access for a limited time, or `Reject`.',
                    'You can `Revoke now` at any time. Everything support sees is recorded in your audit log.',
                ],
            ],
        ],
    ],

    // ------------------------------------------------------------------ platform admin chapters
    'platform' => [
        'title' => 'Companies, plans & support',
        'intro' => 'For the platform admin: the companies that rent FINCORE, their plans and invoices, and support.',
        's' => [
            'dashboard' => [
                't' => 'Platform dashboard',
                'p' => 'Shows the number of companies, users and loans, invoices due, new website requests, support requests and system warnings.',
            ],
            'companies' => [
                't' => 'Add and manage companies',
                'steps' => [
                    'Open Tenants / companies and press `New company`.',
                    'Enter the company details, choose the `Plan` and `Start as` (trial or active).',
                    'Enter the first admin user\'s name, username, email and temporary password and save. FINCORE sets up the chart of accounts, roles and settings for the company.',
                    'Open a company to change its plan, suspend or re-activate it, or see its usage.',
                ],
            ],
            'plans' => [
                't' => 'Prices, plans and invoices',
                'p' => 'Each plan carries the prices: a one-time setup fee, a fee per cycle (monthly), the branches included, and for each extra branch a one-time fee and a monthly fee.',
                'steps' => [
                    'Open Subscription plans, pick a plan (for example *FINCORE Standard*: setup 25,000, monthly 1,500, 1 branch included, each extra branch 10,000 once and 1,500 a month) and set its prices.',
                    'Open Platform settings & SMS and fill in *Billing*: your company details, the bank account for transfers, the days to pay and a note. These print on every invoice and email.',
                    'New company: choose the plan, and keep *Create the setup invoice*, *Email it* and *Automatic monthly invoices* ticked. The username (code + .admin) and a temporary password are filled in for you. The company receives the invoice with the bank details and its sign-in details by email.',
                    'The setup invoice covers the first month. From one month later, an invoice for each month is created and emailed automatically by the daily job.',
                    'When a company adds a branch beyond its plan, a one-time branch invoice is made and emailed, and the monthly invoice includes the new branch.',
                    'Existing companies: under Subscription plans › *Existing companies*, move them to a plan and turn on automatic monthly invoices. Their first invoice starts after their current period; branches they already have are not charged a branch fee.',
                    'Invoices & payments: open, print or email any invoice, and mark it paid with the bank reference. Paying extends the subscription and reactivates the company. Overdue companies become read-only automatically.',
                ],
                'tips' => ['Invoice emails use the platform email settings (Email (SMTP)).', 'On a company page, *Email + new sign-in* on the setup invoice makes a new temporary password and emails it with the invoice.'],
            ],
            'support' => [
                't' => 'Support requests and announcements',
                'steps' => [
                    'Open Support requests to answer companies\' messages.',
                    'To look at a company\'s data, request support access; the company must approve it. Access is read-only, time-limited and recorded in their audit log.',
                    'Use Announcements to show a message to all companies or to one plan.',
                ],
            ],
            'modules' => [
                't' => 'Turn on savings for a company',
                'steps' => [
                    'Open the company under Tenants / companies.',
                    'In the *Modules* box, switch on `Customer savings accounts` and press `Save`.',
                    'The company now sees {menu.savings_group} in its menu and can set automatic accounts in its settings. Switching it off hides savings again; accounts and balances are kept.',
                ],
            ],
        ],
    ],

    'website' => [
        'title' => 'Website',
        'intro' => 'The public product website (the site/ folder) is managed from Website in the platform menu.',
        's' => [
            'requests' => [
                't' => 'Account requests',
                'steps' => [
                    'Companies that want FINCORE fill in the form on the website. New requests appear on the platform dashboard and under Website › Requests.',
                    'Call the customer, write a note and set the status (contacted, account created, closed).',
                    'Press `Create company` to open the new-company form already filled in from the request.',
                ],
            ],
            'content' => [
                't' => 'Notices, links and screenshots',
                'steps' => [
                    'Settings: turn the website on or off, choose whether visitors see it first, and enter the phone, WhatsApp and email shown on it.',
                    'Notices: add news or offers in three languages, with dates. Tick "show in top bar" for important ones.',
                    'Links: add buttons to the header, hero or footer.',
                    'Screenshots: replace any picture with your own, change captions and choose what is shown in the gallery.',
                ],
            ],
        ],
    ],

    'system' => [
        'title' => 'Updates, email & system',
        'intro' => 'Keep FINCORE up to date and running well.',
        's' => [
            'updates' => [
                't' => 'Install an update',
                'steps' => [
                    'Download the update file (fincore-update-x.y.z.zip).',
                    'Open System updates, choose the file and press `Upload & check`. FINCORE checks the package and shows what will change.',
                    'Tick the confirmation and press `Install now` (changed files are backed up automatically). Users see a short maintenance page while it installs; the database is updated automatically.',
                    'Companies see the release notes under What\'s new.',
                ],
                'tips' => ['After installing (or for any update in the history), press `Email` to send a designed email to the admin of every company, in each admin\'s own language, with what is new and what they need to do. Use the eye button to preview it and `Send test` to send one copy to yourself first. The install screen sends it automatically when "Email the update to company admins" is ticked.', 'If Cloudflare CDN is on, publish the files for the new version afterwards (see the Cloudflare chapter).', 'If the ZIP is too large to upload, copy it into `storage/updates/inbox/` with your hosting File Manager or FTP, then click `Check` next to it on the Updates page.'],
            ],
            'email' => [
                't' => 'Platform email (SMTP)',
                'steps' => [
                    'Open Email (SMTP), enter the mail server, port, security, user name and password and save.',
                    'Send a test email. The log at the bottom shows every email sent and any error.',
                ],
            ],
            'settings' => [
                't' => 'Platform settings & SMS',
                'steps' => [
                    'Open Platform settings & SMS to set the platform name, the platform eSMS account, and default values for new companies.',
                ],
            ],
            'health' => [
                't' => 'System health, audit and demo data',
                'steps' => [
                    'System health shows the PHP and database versions, storage space, folder permissions, background jobs and recent errors.',
                    'Platform audit lists every platform admin action.',
                    'Demo data creates or removes demonstration companies for training and sales demos.',
                ],
            ],
        ],
    ],

    'cdn' => [
        'title' => 'Cloudflare CDN & R2',
        'intro' => 'Serve pictures, styles and screenshots from Cloudflare for speed, and keep uploaded files in Cloudflare R2 storage.',
        's' => [
            'setup' => [
                't' => 'Prepare Cloudflare (once)',
                'steps' => [
                    'Sign in to the Cloudflare dashboard and open **R2 Object Storage**.',
                    'Create two buckets, for example **fincore-public** (pictures and styles) and **fincore-private** (customer documents).',
                    'Open fincore-public › Settings › Public access and connect a custom domain such as cdn.yourdomain.lk (or allow the r2.dev address). Leave fincore-private without public access.',
                    'In R2, open **Manage R2 API tokens**, create a token with "Object Read & Write" for both buckets and copy the Access Key ID and Secret Access Key.',
                    'Copy your **Account ID** from the R2 overview page.',
                    'Optional: for cache clearing, create an API token with "Zone › Cache Purge" and copy the Zone ID of your domain.',
                ],
            ],
            'connect' => [
                't' => 'Connect FINCORE',
                'steps' => [
                    'Open Cloudflare CDN & R2 in the platform menu.',
                    'Enter the account ID, access key ID, secret key, both bucket names and the public address of the public bucket (https://cdn.yourdomain.lk).',
                    'Press `Save`, then `Test connection`. Each bucket should show a green tick.',
                ],
                'tips' => ['Keys are stored encrypted with a key kept in storage/keys. Keep that folder in your backups.'],
            ],
            'publish' => [
                't' => 'Serve system files from the CDN',
                'steps' => [
                    'Press `Publish files` to copy styles, icons, logos, website pictures and manual screenshots to the public bucket.',
                    'When it finishes, press `Serve from Cloudflare`. Pages now load these files from Cloudflare.',
                    'After every FINCORE update, press `Publish files` again. Until you do, pages safely use the files on your server.',
                    'To stop, press `Use this server again`.',
                ],
            ],
            'move' => [
                't' => 'Move uploaded files to R2 and back',
                'steps' => [
                    'Press `Save new uploads in R2` so new documents and website pictures go straight to R2.',
                    'Press `Move to R2` next to Customer & loan documents to move existing files. Keep the page open; a progress bar shows the progress.',
                    'Each file is checked in R2 before the copy on your server is removed.',
                    '`Move back` brings files back to your server and removes them from R2.',
                    'Use `Clear Cloudflare cache` only if a file still shows an old version.',
                ],
                'tips' => ['Documents stay private: staff with permission get a link that works for 5 minutes, and every download is recorded.'],
            ],
        ],
    ],
];
