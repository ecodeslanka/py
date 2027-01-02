<?php
/**
 * User manual content — one source for the in-app manual (/manual) and the printed PDF (docs/).
 * Each section: id, icon, part, English title, Sinhala title, English HTML, Sinhala HTML, who (all|admin|super), images.
 * images: [file in assets/manual without .webp, English caption, Sinhala caption]; files ending in -m are phone screenshots.
 *
 * Sinhala wording: button and menu names are kept in English (bold) exactly as they appear on screen,
 * so the reader can find them; everything else is plain, everyday Sinhala.
 */

const MANUAL_PARTS = [
    'start' => ['Getting started', 'ආරම්භ කිරීම'],
    'setup' => ['Setting up your shop', 'ආයතනය සකස් කිරීම'],
    'stock' => ['Items, stock & purchases', 'භාණ්ඩ, තොග සහ මිලදී ගැනීම්'],
    'sales' => ['Sales, invoices & printing', 'විකුණුම්, බිල්පත් සහ මුද්‍රණය'],
    'work'  => ['Jobs, services & agreements', 'වැඩ (Jobs), සේවා සහ ගිවිසුම්'],
    'money' => ['Money & reports', 'මුදල් සහ වාර්තා'],
    'admin' => ['Administration & help', 'පරිපාලනය සහ උදව්'],
];

function manual_sections(): array
{
    return [

/* =========================================================== START */
['start', 'play', 'start', 'Getting started', 'ආරම්භ කිරීම',
'<ol>
<li>On the sign-in page tap <b>Start your free trial</b>.</li>
<li>Enter the shop name, mobile number, e-mail, your name, a <b>username</b> and a <b>password</b>. Accept the terms and tap <b>Start free trial</b>.</li>
<li>You are signed in at once and the free trial begins. The days left are shown in the strip at the top of every page.</li>
<li>Fill in <b>Shop Settings</b> — address, phone numbers and logo. They appear on every invoice.</li>
<li>Add your <b>Warranty types</b>, then your <b>Items</b>, and make the first invoice with the <b>+</b> button.</li>
</ol>
<p class="tip">Next time, sign in with your username (or e-mail) and password. Tap <b>සිංහල / English</b> in this manual to change its language.</p>',
'<ol>
<li>ඇතුල් වීමේ පිටුවේ ඇති <b>Start your free trial</b> බොත්තම ඔබන්න.</li>
<li>ආයතනයේ නම, ජංගම දුරකථන අංකය, ඊ-මේල් ලිපිනය, ඔබේ නම, <b>පරිශීලක නාමය (username)</b> සහ <b>මුරපදය (password)</b> ඇතුළත් කරන්න. කොන්දේසිවලට එකඟ වී <b>Start free trial</b> ඔබන්න.</li>
<li>ඔබ වහාම පද්ධතියට ඇතුල් වන අතර නොමිලේ අත්හදා බැලීමේ කාලය ආරම්භ වේ. ඉතිරි දින ගණන සෑම පිටුවකම ඉහළ තීරුවේ පෙන්වයි.</li>
<li><b>Shop Settings</b> හි ලිපිනය, දුරකථන අංක සහ ලාංඡනය (logo) ඇතුළත් කරන්න. මේවා සෑම බිල්පතකම මුද්‍රණය වේ.</li>
<li>මුලින්ම <b>Warranty types</b> (වගකීම් වර්ග), ඉන්පසු <b>Items</b> (භාණ්ඩ) ඇතුළත් කර, <b>+</b> බොත්තමෙන් පළමු බිල්පත සාදන්න.</li>
</ol>
<p class="tip">ඊළඟ වතාවේ ඔබේ username (හෝ ඊ-මේල්) සහ මුරපදය යොදා ඇතුල් වන්න. මෙම අත්පොතේ භාෂාව වෙනස් කිරීමට <b>සිංහල / English</b> ඔබන්න.</p>', 'all',
[['login-m', 'Sign-in page on a phone', 'දුරකථනයේ ඇතුල් වීමේ පිටුව']]],

['dashboard', 'home', 'start', 'Dashboard', 'මුල් පිටුව (Dashboard)',
'<ul>
<li><b>Greeting banner</b> — today’s sales and money received, with quick buttons: Invoice, Quotation, Job, Receive stock, Customer, Warranty, Expense and Calendar.</li>
<li><b>Needs attention</b> — coloured tiles for overdue and today’s services, ACs waiting for installation, agreement visits, late jobs, low and out-of-stock items, open claims and invoices unpaid for more than 30 days. Tap a tile to open the list.</li>
<li><b>Key figures</b> — today’s sales (against yesterday), money received, this month’s sales and what customers owe. Admins also see gross and net profit, expenses, stock value and what you owe suppliers.</li>
<li><b>Sales &amp; money received chart</b> — 7, 14 or 30 days. Touch a bar to see that day.</li>
<li><b>Today’s agenda</b> — services and agreement visits due today, with Call, SMS and Open buttons.</li>
<li>Also: recent invoices, top items and customers, the month at a glance, jobs by status, low stock and open claims.</li>
</ul>',
'<ul>
<li><b>පිළිගැනීමේ තීරුව</b> — අද විකුණුම් සහ අද ලැබුණු මුදල, සමඟ ඉක්මන් බොත්තම්: Invoice, Quotation, Job, Receive stock, Customer, Warranty, Expense සහ Calendar.</li>
<li><b>Needs attention (අවධානය යොමු කළ යුතු දේ)</b> — කල් ඉකුත් වූ සහ අද කළ යුතු සේවා, ස්ථාපනය කිරීමට ඇති AC, ගිවිසුම් අනුව යා යුතු සේවා, ප්‍රමාද වූ Jobs, අඩු වූ හා අවසන් වූ තොග, විවෘත වගකීම් ඉල්ලීම් සහ දින 30කට වඩා නොගෙවූ බිල්පත් වර්ණවත් කොටු ලෙස පෙන්වයි. ලැයිස්තුව බැලීමට කොටුව ඔබන්න.</li>
<li><b>ප්‍රධාන සංඛ්‍යා</b> — අද විකුණුම් (ඊයේට සාපේක්ෂව), ලැබුණු මුදල, මේ මාසයේ විකුණුම් සහ ගනුදෙනුකරුවන්ගෙන් ලැබිය යුතු මුදල. Admin හට දළ සහ ශුද්ධ ලාභය, වියදම්, තොගයේ වටිනාකම සහ සැපයුම්කරුවන්ට ගෙවිය යුතු මුදලද පෙනේ.</li>
<li><b>විකුණුම් සහ ලැබීම් ප්‍රස්ථාරය</b> — දින 7, 14 හෝ 30. එක් දිනක විස්තර බැලීමට එම තීරුව ස්පර්ශ කරන්න.</li>
<li><b>අද කාර්ය සටහන</b> — අද කළ යුතු සේවා සහ ගිවිසුම් සේවා, Call, SMS සහ Open බොත්තම් සමඟ.</li>
<li>තවද: මෑත බිල්පත්, වැඩිපුරම විකිණුණු භාණ්ඩ සහ ප්‍රධාන ගනුදෙනුකරුවන්, මාසයේ සාරාංශය, තත්ත්වය අනුව Jobs, අඩු තොග සහ විවෘත වගකීම් ඉල්ලීම්.</li>
</ul>', 'all',
[['dash', 'Dashboard on a computer', 'පරිගණකයේ මුල් පිටුව'], ['dash-m', 'Dashboard on a phone', 'දුරකථනයේ මුල් පිටුව']]],

['app', 'download', 'start', 'Use it as a phone app', 'දුරකථනයේ App එකක් ලෙස භාවිතය',
'<p><b>Android (Chrome):</b> open the system, tap <b>⋮</b> → <b>Install app</b> (or <b>Add to Home screen</b>). The side menu also has an <b>Install app</b> button.</p>
<p><b>iPhone (Safari):</b> tap <b>Share</b> → <b>Add to Home Screen</b>.</p>
<ul>
<li>The icon opens the system full-screen, like any other app.</li>
<li>Bottom bar: <b>Home</b>, <b>Invoices</b>, <b>+</b> (new invoice), <b>Services</b> and <b>More</b> (the full menu).</li>
<li>Swipe from the left edge to open the menu. Pull the page down to refresh.</li>
</ul>',
'<p><b>Android (Chrome):</b> පද්ධතිය විවෘත කර <b>⋮</b> → <b>Install app</b> (හෝ <b>Add to Home screen</b>) ඔබන්න. පැති මෙනුවේද <b>Install app</b> බොත්තමක් ඇත.</p>
<p><b>iPhone (Safari):</b> <b>Share</b> → <b>Add to Home Screen</b> ඔබන්න.</p>
<ul>
<li>එවිට ඕනෑම App එකක් මෙන් අයිකනයෙන් පද්ධතිය සම්පූර්ණ තිරයේ විවෘත වේ.</li>
<li>පහළ තීරුව: <b>Home</b> (මුල් පිටුව), <b>Invoices</b> (බිල්පත්), <b>+</b> (නව බිල්පත), <b>Services</b> (සේවා) සහ <b>More</b> (සම්පූර්ණ මෙනුව).</li>
<li>තිරයේ වම් කෙළවරේ සිට දකුණට ඇදීමෙන් මෙනුව විවෘත වේ. පිටුව පහළට ඇදීමෙන් අලුත් වේ (refresh).</li>
</ul>', 'all',
[['menu-m', 'The menu on a phone', 'දුරකථනයේ මෙනුව']]],

/* =========================================================== SETUP */
['settings', 'settings', 'setup', 'Shop settings', 'ආයතන සැකසුම් (Shop Settings)',
'<p><b>Menu → Shop Settings</b> (admin only).</p>
<ul>
<li>Shop name, address, mobile and landline numbers, WhatsApp, e-mail, website and tagline.</li>
<li><b>Logo</b> — printed on documents and shown in the menu. A PNG with a transparent background looks best.</li>
<li><b>Invoice footer</b> — text (B / U for bold and underline), an image, or both.</li>
<li>Number <b>prefixes</b> for invoices, quotations and claims, the currency symbol and how many days ahead services are listed.</li>
<li>The <b>Printing</b>, <b>Invoice &amp; quotation types</b> and <b>Maintenance agreements</b> cards are explained in their own sections.</li>
</ul>',
'<p><b>මෙනුව → Shop Settings</b> (Admin ට පමණි).</p>
<ul>
<li>ආයතනයේ නම, ලිපිනය, ජංගම සහ ස්ථාවර දුරකථන අංක, WhatsApp, ඊ-මේල්, වෙබ් අඩවිය සහ සටන් පාඨය (tagline).</li>
<li><b>Logo (ලාංඡනය)</b> — ලේඛනවල මුද්‍රණය වන අතර මෙනුවේද පෙන්වයි. විනිවිද පෙනෙන පසුබිමක් සහිත PNG රූපයක් වඩාත් සුදුසුය.</li>
<li><b>Invoice footer (බිල්පතේ පාදය)</b> — පෙළ (තද අකුරු සඳහා B, යටි ඉරි සඳහා U), රූපයක්, හෝ දෙකම.</li>
<li>බිල්පත්, මිල ගණන් පත්‍ර සහ වගකීම් ඉල්ලීම් අංකවල <b>මුල් අකුරු (prefix)</b>, මුදල් සංකේතය සහ ඉදිරි සේවා පෙන්විය යුතු දින ගණන.</li>
<li><b>Printing</b>, <b>Invoice &amp; quotation types</b> සහ <b>Maintenance agreements</b> කොටස් ඒවාටම අදාළ පරිච්ඡේදවල විස්තර කර ඇත.</li>
</ul>', 'admin',
[['settings', 'Shop Settings', 'ආයතන සැකසුම්']]],

['users', 'user', 'setup', 'Users, roles & permissions', 'පරිශීලකයින්, භූමිකා සහ අවසර',
'<p><b>Menu → Users → Add user</b>. Choose the user type:</p>
<ul>
<li><b>Admin</b> — can do everything: settings, users, SMS, profit figures and deleting records.</li>
<li><b>Staff</b> — what they can do comes from their <b>role</b>. Staff without a role can use all work pages but cannot delete or see profit.</li>
</ul>
<h4>Making a role</h4>
<ol>
<li><b>Users → Roles &amp; permissions → New role</b>, or start from a ready-made role: <b>Manager, Cashier, Technician, Store keeper</b>.</li>
<li>For each page tick what the role may do: <b>View, Add, Edit, Delete</b>, and the special buttons <b>Payments</b>, <b>Convert</b> (quotation → invoice), <b>SMS</b>, <b>Stock adjust</b> and <b>Profit / cost</b>. The column boxes and <b>All</b> tick many at once.</li>
<li><b>Save role</b>, then edit the staff user and choose the <b>Role</b>.</li>
</ol>
<p>The user now sees only the allowed menu items; buttons they may not use (New, Edit, Delete, Receive…) are hidden, and a blocked page shows <b>No permission</b>.</p>
<p class="tip">Usernames are unique across the whole system. Untick <b>Active</b> to stop someone signing in. Everyone can change their own password in <b>My Account</b>.</p>',
'<p><b>මෙනුව → Users → Add user</b>. පරිශීලක වර්ගය තෝරන්න:</p>
<ul>
<li><b>Admin</b> — සැකසුම්, පරිශීලකයින්, SMS, ලාභ සංඛ්‍යා සහ වාර්තා මකා දැමීම ඇතුළු සියල්ල කළ හැක.</li>
<li><b>Staff</b> — කළ හැකි දේ තීරණය වන්නේ ඔවුන්ගේ <b>භූමිකාව (role)</b> අනුවය. භූමිකාවක් නැති Staff පරිශීලකයින්ට සියලු වැඩ පිටු භාවිත කළ හැකි නමුත් මකා දැමීමට හෝ ලාභය බැලීමට නොහැක.</li>
</ul>
<h4>භූමිකාවක් සෑදීම</h4>
<ol>
<li><b>Users → Roles &amp; permissions → New role</b> ඔබන්න. නැතහොත් සූදානම් භූමිකාවකින් ආරම්භ කරන්න: <b>Manager, Cashier, Technician, Store keeper</b>.</li>
<li>සෑම පිටුවකටම එම භූමිකාවට කළ හැකි දේ සලකුණු කරන්න: <b>View</b> (බැලීම), <b>Add</b> (එකතු කිරීම), <b>Edit</b> (වෙනස් කිරීම), <b>Delete</b> (මකා දැමීම), සහ විශේෂ බොත්තම් <b>Payments</b> (ගෙවීම්), <b>Convert</b> (මිල ගණන් පත්‍රය බිල්පතක් කිරීම), <b>SMS</b>, <b>Stock adjust</b> (තොග ගැළපීම) සහ <b>Profit / cost</b> (ලාභය / පිරිවැය). තීරුවේ ඉහළ කොටුවෙන් හෝ <b>All</b> කොටුවෙන් එකවර බොහෝ දේ සලකුණු කළ හැක.</li>
<li><b>Save role</b> ඔබා, ඉන්පසු Staff පරිශීලකයා <b>Edit</b> කර <b>Role</b> තෝරන්න.</li>
</ol>
<p>එවිට එම පරිශීලකයාට පෙනෙන්නේ අවසර ඇති මෙනු පමණි. ඔහුට භාවිත කළ නොහැකි බොත්තම් (New, Edit, Delete, Receive…) සැඟවේ. අවසර නැති පිටුවක් විවෘත කළොත් <b>No permission</b> පණිවිඩය පෙන්වයි.</p>
<p class="tip">Username එකක් මුළු පද්ධතියටම එකක් පමණි. කෙනෙකුට ඇතුල් වීම නැවැත්වීමට <b>Active</b> සලකුණ ඉවත් කරන්න. සෑම කෙනෙකුටම <b>My Account</b> හි තමන්ගේ මුරපදය වෙනස් කළ හැක.</p>', 'admin',
[['users', 'Users list', 'පරිශීලක ලැයිස්තුව'], ['role-edit', 'Role editor — tick what each page allows', 'භූමිකා සංස්කරණය — එක් එක් පිටුවට ඉඩ දෙන දේ සලකුණු කරන්න'], ['deny', 'What a user sees on a page the role does not allow', 'භූමිකාවට අවසර නැති පිටුවක් විවෘත කළ විට පෙනෙන දේ']]],

['warranties', 'shield', 'setup', 'Warranty types', 'වගකීම් වර්ග (Warranty Types)',
'<p><b>Menu → Warranty Types</b>. Add each warranty you give, with a name and a period — for example <i>Compressor warranty — 5 years</i>, <i>Unit warranty — 1 year</i>, <i>PCB / Inverter warranty — 2 years</i>.</p>
<p>Attach the warranties to each item. They are added to the invoice by themselves, the expiry date is worked out, and it is printed on the bill.</p>',
'<p><b>මෙනුව → Warranty Types</b>. ඔබ ලබා දෙන සෑම වගකීමක්ම නමක් සහ කාල සීමාවක් සමඟ ඇතුළත් කරන්න — උදා: <i>Compressor warranty — අවුරුදු 5</i>, <i>Unit warranty — අවුරුදු 1</i>, <i>PCB / Inverter warranty — අවුරුදු 2</i>.</p>
<p>ඉන්පසු එක් එක් භාණ්ඩයට අදාළ වගකීම් එක් කරන්න. බිල්පතක් සාදන විට ඒවා ස්වයංක්‍රීයව එකතු වී, කල් ඉකුත් වන දිනය ගණනය කර, බිල්පතේ මුද්‍රණය වේ.</p>', 'admin',
[['warranties', 'Warranty types', 'වගකීම් වර්ග']]],

['types', 'tag', 'setup', 'Item types, units & service items', 'භාණ්ඩ වර්ග, ඒකක සහ සේවා භාණ්ඩ',
'<p>All items are in one list. The chips at the top of <b>Items &amp; Stock</b> (Air Conditioner, Spare Parts, Service…) filter it.</p>
<ul>
<li><b>Menu → Item Types &amp; Units</b>: the default types are <b>Air Conditioner</b> (with serial numbers), <b>Spare Parts</b> and <b>Service</b>. Add your own, such as “Copper &amp; Gas”.</li>
<li>Tick <b>Service type — no stock</b> for labour, installation, repair or gas filling. These are sold on invoices but never change stock.</li>
<li>Tick <b>Show in the Spare Parts section</b> to list a type under Spare Parts.</li>
<li><b>Units</b>: <b>pcs</b> and <b>m</b> (metres — decimals allowed, e.g. 4.5 m) are ready; add kg, ft, roll and so on.</li>
</ul>',
'<p>සියලුම භාණ්ඩ එකම ලැයිස්තුවක ඇත. <b>Items &amp; Stock</b> පිටුවේ ඉහළ ඇති වර්ග බොත්තම් (Air Conditioner, Spare Parts, Service…) මගින් ලැයිස්තුව පෙරා ගත හැක.</p>
<ul>
<li><b>මෙනුව → Item Types &amp; Units</b>: පෙරනිමි වර්ග වන්නේ <b>Air Conditioner</b> (serial අංක සහිත), <b>Spare Parts</b> (අමතර කොටස්) සහ <b>Service</b> (සේවා). “Copper &amp; Gas” වැනි ඔබේම වර්ග එක් කළ හැක.</li>
<li>ශ්‍රමය, ස්ථාපනය, අලුත්වැඩියාව හෝ ගෑස් පිරවීම වැනි දේ සඳහා <b>Service type — no stock</b> සලකුණු කරන්න. මේවා බිල්පතේ විකිණිය හැකි නමුත් තොගය වෙනස් නොවේ.</li>
<li>වර්ගයක් Spare Parts කොටසේ පෙන්වීමට <b>Show in the Spare Parts section</b> සලකුණු කරන්න.</li>
<li><b>ඒකක</b>: <b>pcs</b> (කෑලි) සහ <b>m</b> (මීටර් — දශම සහිතව, උදා: 4.5 m) සූදානම්ව ඇත; kg, ft, roll වැනි ඒකක එක් කළ හැක.</li>
</ul>', 'admin',
[['types', 'Item types and units', 'භාණ්ඩ වර්ග සහ ඒකක']]],

/* =========================================================== STOCK */
['items', 'box', 'stock', 'Items & stock', 'භාණ්ඩ සහ තොග (Items & Stock)',
'<p><b>Menu → Items &amp; Stock → New item</b>.</p>
<ul>
<li>Item code, name, type, unit, description and <b>selling price</b>. The <b>cost price</b> is taken from the stock batches (see FIFO).</li>
<li><b>Track serial numbers</b> for ACs — type one serial per line when stock comes in.</li>
<li><b>Warranties</b> — tick the warranty types that come with this item.</li>
<li><b>AC service plan</b> — e.g. <i>every 3 months × 4</i>. Services are scheduled from the installation date.</li>
<li><b>Alert qty</b> — you are warned when stock falls to this number.</li>
</ul>
<p>Open an item to see its stock, batches, purchases and history, and to use <b>Stock in / out</b>.</p>',
'<p><b>මෙනුව → Items &amp; Stock → New item</b>.</p>
<ul>
<li>භාණ්ඩ කේතය, නම, වර්ගය, ඒකකය, විස්තරය සහ <b>විකුණුම් මිල</b>. <b>පිරිවැය මිල</b> තොග කාණ්ඩවලින් ස්වයංක්‍රීයව ලැබේ (FIFO කොටස බලන්න).</li>
<li>AC සඳහා <b>Track serial numbers</b> සලකුණු කරන්න — තොග ලැබෙන විට පේළියකට එක serial අංකය බැගින් ඇතුළත් කරන්න.</li>
<li><b>Warranties</b> — මෙම භාණ්ඩය සමඟ ලැබෙන වගකීම් සලකුණු කරන්න.</li>
<li><b>AC service plan</b> — උදා: <i>සෑම මාස 3කට වරක් × 4</i>. ස්ථාපන දිනයේ සිට සේවා දින ස්වයංක්‍රීයව සැලසුම් වේ.</li>
<li><b>Alert qty</b> — තොගය මෙම ප්‍රමාණයට අඩු වූ විට ඔබට දැනුම් දෙයි.</li>
</ul>
<p>භාණ්ඩයක් විවෘත කළ විට එහි තොගය, කාණ්ඩ, මිලදී ගැනීම් සහ ඉතිහාසය පෙනේ; <b>Stock in / out</b> මගින් තොග එකතු කිරීම හෝ අඩු කිරීම කළ හැක.</p>', 'all',
[['items', 'Items & Stock list', 'භාණ්ඩ සහ තොග ලැයිස්තුව'], ['item-new', 'New item form', 'නව භාණ්ඩ පෝරමය']]],

['fifo', 'layers', 'stock', 'FIFO stock batches & cost price', 'FIFO තොග කාණ්ඩ සහ පිරිවැය මිල',
'<p>Each time stock comes in (GRN, Stock in, opening stock) it is kept as a <b>batch</b> with its own cost — B00001, B00002… When the price changes, the new stock is a new batch and the old stock keeps its old cost.</p>
<ul>
<li><b>First in, first out</b> — invoices and stock out take the <b>oldest batch first</b>. An AC with a serial number leaves from the batch it came in with.</li>
<li><b>Cost price is automatic</b> — it is always the cost of the oldest batch in stock and moves to the next batch when that one is sold out.</li>
<li><b>Exact profit</b> — each invoice line gets the real cost of the batches it used. Editing or deleting an invoice puts the stock back into the same batches.</li>
<li><b>New selling price</b> — enter it on the GRN line. The new price is used once the older stock is finished.</li>
<li>The item page shows <b>Stock batches (FIFO)</b>; <b>Reports → Stock batches (FIFO)</b> lists every open batch with its age and value.</li>
</ul>',
'<p>තොග ලැබෙන සෑම වාරයකම (GRN, Stock in, ආරම්භක තොගය) එය තමන්ගේම පිරිවැයක් සහිත <b>කාණ්ඩයක් (batch)</b> ලෙස සුරැකේ — B00001, B00002… මිල වෙනස් වූ විට අලුත් තොගය අලුත් කාණ්ඩයක් වන අතර පැරණි තොගය පැරණි පිරිවැයම රඳවා ගනී.</p>
<ul>
<li><b>මුලින් ආ තොගය මුලින් විකිණේ (FIFO)</b> — බිල්පත් සහ stock out සඳහා <b>පැරණිම කාණ්ඩය මුලින්</b> යොදා ගනී. Serial අංකයක් සහිත AC එකක් එය ලැබුණු කාණ්ඩයෙන්ම පිට වේ.</li>
<li><b>පිරිවැය මිල ස්වයංක්‍රීයයි</b> — එය සැමවිටම තොගයේ ඇති පැරණිම කාණ්ඩයේ පිරිවැයයි. එම කාණ්ඩය අවසන් වූ විට ඊළඟ කාණ්ඩයේ පිරිවැයට මාරු වේ.</li>
<li><b>නිවැරදි ලාභය</b> — සෑම බිල්පත් පේළියකටම එය භාවිත කළ කාණ්ඩවල සැබෑ පිරිවැය ලැබේ. බිල්පතක් වෙනස් කළ විට හෝ මකා දැමූ විට තොගය එම කාණ්ඩවලටම නැවත එකතු වේ.</li>
<li><b>අලුත් විකුණුම් මිල</b> — GRN පේළියේ ඇතුළත් කරන්න. පැරණි තොගය අවසන් වූ පසු අලුත් මිල යෙදේ.</li>
<li>භාණ්ඩ පිටුවේ <b>Stock batches (FIFO)</b> පෙන්වයි. <b>Reports → Stock batches (FIFO)</b> හි සියලු කාණ්ඩ, ඒවායේ වයස සහ වටිනාකම සමඟ දැක්වේ.</li>
</ul>', 'all',
[['item-view', 'Item page with its FIFO batches', 'FIFO කාණ්ඩ සහිත භාණ්ඩ පිටුව'], ['reports-fifo', 'Reports → Stock batches (FIFO)', 'වාර්තා → තොග කාණ්ඩ (FIFO)']]],

['grn', 'inbox', 'stock', 'GRN (goods received) & suppliers', 'GRN (භාණ්ඩ ලැබීම) සහ සැපයුම්කරුවන්',
'<ol>
<li><b>GRN / Purchases → New GRN</b>. Choose the supplier, or <b>+ Add new supplier…</b> to make one on the spot.</li>
<li>Add each item received with quantity and unit cost. For ACs type the serial numbers, one per line — the quantity is counted for you.</li>
<li>If you paid now, tick <b>Pay the supplier now</b> and enter the amount. Anything unpaid is added to the supplier’s balance.</li>
<li><b>Save GRN</b> — stock goes up as a new batch and the GRN appears in the inventory log.</li>
</ol>
<p><b>Suppliers</b> shows what you owe each supplier. Open one for the full ledger and tap <b>Pay</b> to record a payment. GRNs can be printed in A4 or 80mm.</p>',
'<ol>
<li><b>GRN / Purchases → New GRN</b> ඔබන්න. සැපයුම්කරු තෝරන්න, නැතහොත් <b>+ Add new supplier…</b> මගින් එතැනම අලුත් සැපයුම්කරුවෙකු සාදන්න.</li>
<li>ලැබුණු සෑම භාණ්ඩයක්ම ප්‍රමාණය සහ ඒකක පිරිවැය සමඟ එක් කරන්න. AC සඳහා serial අංක පේළියකට එකක් බැගින් ඇතුළත් කරන්න — ප්‍රමාණය ස්වයංක්‍රීයව ගණන් වේ.</li>
<li>දැන්ම මුදල් ගෙව්වා නම් <b>Pay the supplier now</b> සලකුණු කර ගෙවූ මුදල ඇතුළත් කරන්න. නොගෙවූ කොටස සැපයුම්කරුගේ ශේෂයට එකතු වේ.</li>
<li><b>Save GRN</b> ඔබන්න — තොගය අලුත් කාණ්ඩයක් ලෙස වැඩි වන අතර GRN එක තොග ලොගයේ සටහන් වේ.</li>
</ol>
<p><b>Suppliers</b> පිටුවේ එක් එක් සැපයුම්කරුට ගෙවිය යුතු මුදල පෙන්වයි. සැපයුම්කරු විවෘත කර සම්පූර්ණ ගිණුම් පොත (ledger) බලන්න; ගෙවීමක් සටහන් කිරීමට <b>Pay</b> ඔබන්න. GRN A4 හෝ 80mm ලෙස මුද්‍රණය කළ හැක.</p>', 'all',
[['grn-new', 'New GRN', 'නව GRN'], ['supplier', 'Supplier ledger and balance', 'සැපයුම්කරුගේ ගිණුම සහ ශේෂය']]],

['spareparts', 'tool', 'stock', 'Spare parts & low-stock alerts', 'අමතර කොටස් සහ අඩු තොග දැනුම්දීම්',
'<p><b>Menu → Spare Parts</b> lists only spare parts (and types marked for this section). They are the same items as in Items &amp; Stock, in an easy list.</p>
<ul>
<li>Cards on top: number of parts, stock value, <b>low stock</b> and <b>out of stock</b> — tap to filter.</li>
<li>Each row shows cost, price, stock, alert qty, qty sold in 30 days and the last GRN. <b>Set alert qty</b> edits many at once.</li>
<li>Low stock is also shown on the dashboard, in the bell and on the item page.</li>
<li><b>Reports → Low stock / Re-order</b> gives a suggested order qty and the last supplier; <b>Export CSV</b> to send it.</li>
</ul>',
'<p><b>මෙනුව → Spare Parts</b> හි පෙන්වන්නේ අමතර කොටස් (සහ මෙම කොටසට සලකුණු කළ වර්ග) පමණි. මේවා Items &amp; Stock හි ඇති භාණ්ඩම වන අතර පහසුවෙන් බැලීමට වෙනම ලැයිස්තුවක පෙන්වයි.</p>
<ul>
<li>ඉහළ කාඩ්පත්: කොටස් ගණන, තොගයේ වටිනාකම, <b>අඩු තොග</b> සහ <b>තොග අවසන්</b> — පෙරීමට ඔබන්න.</li>
<li>සෑම පේළියකම පිරිවැය, මිල, තොගය, alert qty, පසුගිය දින 30 තුළ විකිණුණු ප්‍රමාණය සහ අවසන් GRN පෙන්වයි. <b>Set alert qty</b> මගින් බොහෝ භාණ්ඩවල alert qty එකවර වෙනස් කළ හැක.</li>
<li>අඩු තොග මුල් පිටුවේ, සීනු අයිකනයේ සහ භාණ්ඩ පිටුවේද පෙන්වයි.</li>
<li><b>Reports → Low stock / Re-order</b> හි ඇණවුම් කළ යුතු ප්‍රමාණය සහ අවසන් සැපයුම්කරු යෝජනා කරයි; සැපයුම්කරුට යැවීමට <b>Export CSV</b> ඔබන්න.</li>
</ul>', 'all',
[['spareparts', 'Spare Parts section', 'අමතර කොටස් පිටුව'], ['reports-low', 'Low stock / Re-order report', 'අඩු තොග / නැවත ඇණවුම් වාර්තාව']]],

['stocklog', 'layers', 'stock', 'Inventory log', 'තොග ලොගය (Inventory Log)',
'<p>Every stock movement is recorded: opening stock, GRN, stock in / out, sale, sale reversal and adjustment. Each row shows the date, quantity, cost, the balance after, the document (GRN or invoice), serial numbers, batches and who did it.</p>
<p>Filter by date, movement or item type, or search by item, serial, GRN, invoice, supplier or customer.</p>',
'<p>තොගයේ සෑම වෙනසක්ම සටහන් වේ: ආරම්භක තොගය, GRN, stock in / out, විකිණීම, විකිණීම අවලංගු කිරීම සහ ගැළපීම. සෑම පේළියකම දිනය, ප්‍රමාණය, පිරිවැය, ඉතිරි තොගය, අදාළ ලේඛනය (GRN හෝ බිල්පත), serial අංක, කාණ්ඩ සහ එය කළ පුද්ගලයා පෙන්වයි.</p>
<p>දිනය, චලන වර්ගය හෝ භාණ්ඩ වර්ගය අනුව පෙරන්න; නැතහොත් භාණ්ඩය, serial අංකය, GRN, බිල්පත, සැපයුම්කරු හෝ ගනුදෙනුකරු අනුව සොයන්න.</p>', 'all',
[['stocklog', 'Inventory log', 'තොග ලොගය']]],

/* =========================================================== SALES */
['customers', 'users', 'sales', 'Customers', 'ගනුදෙනුකරුවන් (Customers)',
'<p><b>Menu → Customers</b> to add, search or edit customers (name, mobile, address). You can also add a customer inside the invoice with <b>New</b>. Open a customer to see all their invoices and what they owe.</p>',
'<p>ගනුදෙනුකරුවන් එක් කිරීමට, සෙවීමට හෝ වෙනස් කිරීමට <b>මෙනුව → Customers</b> (නම, ජංගම අංකය, ලිපිනය). බිල්පත සාදන අතරතුරම <b>New</b> මගින් අලුත් ගනුදෙනුකරුවෙකු එක් කළ හැක. ගනුදෙනුකරුවෙකු විවෘත කළ විට ඔහුගේ සියලු බිල්පත් සහ ගෙවිය යුතු මුදල පෙනේ.</p>', 'all',
[['customers', 'Customers and what they owe', 'ගනුදෙනුකරුවන් සහ ඔවුන් ගෙවිය යුතු මුදල']]],

['invoices', 'file', 'sales', 'Making an invoice', 'බිල්පතක් සෑදීම',
'<ol>
<li>Tap <b>+</b> (or <b>New Invoice</b>) and choose the <b>invoice type</b> at the top.</li>
<li><b>Customer</b> — <b>Select</b> an existing customer or <b>New</b>. Leave empty for a walk-in customer.</li>
<li><b>Add item</b> — pick the item; its warranties and service plan come with it. Choose the <b>serial numbers</b>, change qty, price or discount if needed.</li>
<li><b>Installation</b> — installed on the invoice date, another date, or not installed yet. AC services are counted from this date.</li>
<li><b>Add payment</b> — cash, card, bank transfer or cheque. Add more than one if needed, or leave a balance for credit.</li>
<li>Add a bill discount if needed and tap <b>Save</b> or <b>Save &amp; Print</b>.</li>
</ol>
<p>On the invoice page you can <b>Print</b>, <b>Edit</b>, add payments, send it by <b>SMS</b>, or share the customer’s bill link.</p>',
'<ol>
<li><b>+</b> (හෝ <b>New Invoice</b>) ඔබා ඉහළින් <b>බිල්පත් වර්ගය</b> තෝරන්න.</li>
<li><b>Customer</b> — පවතින ගනුදෙනුකරුවෙකු සඳහා <b>Select</b>, අලුත් අයෙකු සඳහා <b>New</b> ඔබන්න. සාමාන්‍ය (walk-in) ගනුදෙනුකරුවෙකු නම් හිස්ව තබන්න.</li>
<li><b>Add item</b> — භාණ්ඩය තෝරන්න; එහි වගකීම් සහ සේවා සැලැස්මද සමඟම එකතු වේ. <b>Serial අංක</b> තෝරා, අවශ්‍ය නම් ප්‍රමාණය, මිල හෝ වට්ටම වෙනස් කරන්න.</li>
<li><b>Installation</b> — බිල්පත් දිනයේම ස්ථාපනය කළා, වෙනත් දිනයක, හෝ තවම ස්ථාපනය කර නැත. AC සේවා ගණනය වන්නේ මෙම දිනයේ සිටය.</li>
<li><b>Add payment</b> — මුදල් (cash), කාඩ්පත (card), බැංකු හුවමාරුව (bank) හෝ චෙක්පත (cheque). අවශ්‍ය නම් ගෙවීම් කිහිපයක් එක් කරන්න; ණයට දෙන්නේ නම් ශේෂයක් තබන්න.</li>
<li>අවශ්‍ය නම් බිල්පත් වට්ටමක් දී <b>Save</b> හෝ <b>Save &amp; Print</b> ඔබන්න.</li>
</ol>
<p>බිල්පත් පිටුවෙන් <b>Print</b> (මුද්‍රණය), <b>Edit</b> (වෙනස් කිරීම), තවත් ගෙවීම් එක් කිරීම, <b>SMS</b> මගින් යැවීම සහ ගනුදෙනුකරුට බිල්පත් සබැඳිය (link) යැවීම කළ හැක.</p>', 'all',
[['inv-new', 'Invoice editor', 'බිල්පත් සංස්කාරකය'], ['inv-view', 'Invoice page with payments', 'ගෙවීම් සහිත බිල්පත් පිටුව'], ['inv-m', 'The same invoice on a phone', 'දුරකථනයේ එම බිල්පත']]],

['doctypes', 'file', 'sales', 'Invoice types & warranty buttons', 'බිල්පත් වර්ග සහ වගකීම් බොත්තම්',
'<ul>
<li><b>Invoice types</b>: <b>Unit + Service</b> (NEW AIR CONDITION INVOICE), <b>Unit Only</b> (AIR CONDITION SUPPLY INVOICE), <b>Service Only</b> (SERVICE INVOICE) and <b>Repair</b> (REPAIR INVOICE). The printed title and terms follow the type.</li>
<li><b>Quotation types</b>: <b>New AC</b>, <b>Supply Only</b>, <b>Repair</b>, <b>Cleaning / Service</b>, with <b>Valid for (days)</b>.</li>
<li>The <b>Terms</b> box fills itself (warranty years come from your warranty types). You may change it for one bill.</li>
<li>In <b>Add item</b>, the <b>Compressor</b>, <b>Unit</b> and <b>PCB / Inverter</b> buttons add those warranties in one tap; <b>Custom</b> adds any other.</li>
<li>Titles and default terms are in <b>Shop Settings → Invoice &amp; quotation types</b>.</li>
</ul>',
'<ul>
<li><b>බිල්පත් වර්ග</b>: <b>Unit + Service</b> (NEW AIR CONDITION INVOICE), <b>Unit Only</b> (AIR CONDITION SUPPLY INVOICE), <b>Service Only</b> (SERVICE INVOICE) සහ <b>Repair</b> (REPAIR INVOICE). මුද්‍රිත මාතෘකාව සහ කොන්දේසි වර්ගය අනුව වෙනස් වේ.</li>
<li><b>මිල ගණන් පත්‍ර වර්ග</b>: <b>New AC</b>, <b>Supply Only</b>, <b>Repair</b>, <b>Cleaning / Service</b>, සහ වලංගු දින ගණන <b>Valid for (days)</b>.</li>
<li><b>Terms</b> (කොන්දේසි) කොටුව ස්වයංක්‍රීයව පිරේ (වගකීම් අවුරුදු ඔබේ වගකීම් වර්ගවලින් ලැබේ). එක් බිල්පතකට පමණක් අවශ්‍ය නම් එය වෙනස් කළ හැක.</li>
<li><b>Add item</b> කවුළුවේ <b>Compressor</b>, <b>Unit</b> සහ <b>PCB / Inverter</b> බොත්තම් එක් වරක් ඔබීමෙන් එම වගකීම් එක් වේ; වෙනත් වගකීමක් සඳහා <b>Custom</b> ඔබන්න.</li>
<li>මාතෘකා සහ පෙරනිමි කොන්දේසි <b>Shop Settings → Invoice &amp; quotation types</b> හි වෙනස් කළ හැක.</li>
</ul>', 'all',
[['invoices', 'Invoices list with type filters', 'වර්ග අනුව පෙරිය හැකි බිල්පත් ලැයිස්තුව']]],

['quotations', 'quote', 'sales', 'Quotations', 'මිල ගණන් පත්‍ර (Quotations)',
'<p>Make a quotation just like an invoice (<b>Quotations → New quotation</b>, or the <b>Quotation</b> tab in the editor). Stock does not change. Print it or send it by SMS. When the customer agrees, open it and tap <b>Convert to invoice</b>, then choose serial numbers and add payments.</p>',
'<p>මිල ගණන් පත්‍රයක් බිල්පතක් සාදන ආකාරයටම සාදන්න (<b>Quotations → New quotation</b>, හෝ සංස්කාරකයේ <b>Quotation</b> ටැබය). තොගය වෙනස් නොවේ. එය මුද්‍රණය කරන්න හෝ SMS මගින් යවන්න. ගනුදෙනුකරු එකඟ වූ පසු එය විවෘත කර <b>Convert to invoice</b> ඔබා, serial අංක තෝරා ගෙවීම් එක් කරන්න.</p>', 'all',
[['quotations', 'Quotations list', 'මිල ගණන් පත්‍ර ලැයිස්තුව']]],

['printing', 'file', 'sales', 'Printing — A4 styles & 80mm receipts', 'මුද්‍රණය — A4 මෝස්තර සහ 80mm රිසිට්පත්',
'<p>Invoices, quotations, job cards, GRNs and payment receipts print on <b>A4</b> paper or on an <b>80mm</b> (or 58mm) receipt printer. The print page has a top bar with <b>← Back</b> (return to the system), the size switch, the style list and <b>Print</b> (or save as PDF).</p>
<p><b>Shop Settings → Printing</b>:</p>
<ul>
<li><b>Default print size</b> — A4 or 80mm. <b>Print buttons</b> — one button for the default size, or both <b>A4</b> and <b>80mm</b> buttons.</li>
<li><b>Invoice style</b> and <b>Quotation style</b> — <b>Modern</b> (navy bands, large title, “Prepared for”, total box, “Yours faithfully”), <b>Classic</b> (the earlier layout) or <b>Compact</b> (more lines on a page).</li>
<li>Brand colour, signature label (e.g. Manager), receipt width, receipt footer line, logo and terms on the receipt, and item codes.</li>
</ul>',
'<p>බිල්පත්, මිල ගණන් පත්‍ර, Job card, GRN සහ ගෙවීම් රිසිට්පත් <b>A4</b> කඩදාසියේ හෝ <b>80mm</b> (හෝ 58mm) රිසිට් මුද්‍රකයේ මුද්‍රණය කළ හැක. මුද්‍රණ පිටුවේ ඉහළ තීරුවේ <b>← Back</b> (පද්ධතියට ආපසු යාම), ප්‍රමාණය තේරීම, මෝස්තර ලැයිස්තුව සහ <b>Print</b> (හෝ PDF ලෙස සුරැකීම) ඇත.</p>
<p><b>Shop Settings → Printing</b>:</p>
<ul>
<li><b>Default print size</b> — A4 හෝ 80mm. <b>Print buttons</b> — පෙරනිමි ප්‍රමාණයට එක් බොත්තමක්, හෝ <b>A4</b> සහ <b>80mm</b> බොත්තම් දෙකම.</li>
<li><b>Invoice style</b> සහ <b>Quotation style</b> — <b>Modern</b> (තද නිල් තීරු, විශාල මාතෘකාව, “Prepared for”, මුළු මුදල් කොටුව, “Yours faithfully”), <b>Classic</b> (පැරණි මෝස්තරය) හෝ <b>Compact</b> (එක් පිටුවකට වැඩි පේළි ගණනක්).</li>
<li>වර්ණය, අත්සන් නාමය (උදා: Manager), රිසිට් පළල, රිසිට්පතේ පහළ පේළිය, රිසිට්පතේ ලාංඡනය සහ කොන්දේසි, සහ භාණ්ඩ කේත.</li>
</ul>', 'all',
[['settings-print', 'Shop Settings → Printing', 'ආයතන සැකසුම් → මුද්‍රණය'], ['print-modern', 'Modern A4 style (default)', 'Modern A4 මෝස්තරය (පෙරනිමිය)'], ['print-classic', 'Classic A4 style', 'Classic A4 මෝස්තරය'], ['print-80', '80mm thermal receipt', '80mm රිසිට්පත']]],

/* =========================================================== WORK */
['jobs', 'briefcase', 'work', 'Jobs & third-party companies', 'වැඩ (Jobs) සහ තෙවන පාර්ශ්ව සමාගම්',
'<ol>
<li><b>Jobs → New job</b>: title, customer, and — if the work comes through another company — the <b>third-party company</b>. Add the technician, location and due date.</li>
<li>Add the job items: stock items, spare parts and service items with quantity and price.</li>
<li>Open the job and tap <b>Create invoice</b> or <b>Create quotation</b>. The editor opens with everything filled in.</li>
<li>When the invoice is saved the job becomes <b>Billed</b>. A quotation marks it <b>Quoted</b>.</li>
</ol>
<p>Filter by status, company, date or search. Job expenses can be added on the job page, which shows the job’s profit. Print a <b>job card</b> in A4 or 80mm. Companies are managed in <b>Third-party Companies</b>.</p>',
'<ol>
<li><b>Jobs → New job</b>: මාතෘකාව, ගනුදෙනුකරු, සහ — වැඩේ වෙනත් සමාගමක් හරහා ලැබුණේ නම් — <b>තෙවන පාර්ශ්ව සමාගම</b>. කාර්මිකයා, ස්ථානය සහ නියමිත දිනය ඇතුළත් කරන්න.</li>
<li>Job එකට අදාළ භාණ්ඩ එක් කරන්න: තොග භාණ්ඩ, අමතර කොටස් සහ සේවා, ප්‍රමාණය සහ මිල සමඟ.</li>
<li>Job එක විවෘත කර <b>Create invoice</b> හෝ <b>Create quotation</b> ඔබන්න. සියල්ල පුරවා ඇති සංස්කාරකය විවෘත වේ.</li>
<li>බිල්පත සුරැකූ විට Job එක <b>Billed</b> (බිල් කළ) තත්ත්වයට පත් වේ. මිල ගණන් පත්‍රයක් සෑදූ විට <b>Quoted</b> වේ.</li>
</ol>
<p>තත්ත්වය, සමාගම, දිනය අනුව පෙරන්න හෝ සොයන්න. Job පිටුවෙන් වියදම් එක් කළ හැකි අතර Job එකේ ලාභයද පෙන්වයි. <b>Job card</b> එක A4 හෝ 80mm ලෙස මුද්‍රණය කළ හැක. සමාගම් කළමනාකරණය <b>Third-party Companies</b> හි සිදු කෙරේ.</p>', 'all',
[['jobs', 'Jobs list', 'Jobs ලැයිස්තුව'], ['job-view', 'A job with its items, expenses and profit', 'භාණ්ඩ, වියදම් සහ ලාභය සහිත Job එකක්']]],

['thirdparty', 'building', 'work', 'Third-party outstanding & payments', 'තෙවන පාර්ශ්ව හිඟ මුදල් සහ ගෙවීම්',
'<p><b>Menu → Third-party Outstanding</b> lists each company with its billed total, outstanding balance, oldest unpaid invoice and last payment. An invoice belongs to a company when it was made from that company’s job.</p>
<ol>
<li>Tap <b>Receive</b> on a company. Its unpaid invoices are listed with their age in days.</li>
<li>Tick the invoices being paid, or <b>Select all</b>.</li>
<li>If the company keeps a <b>deduction</b> (WHT, commission…), choose <b>% of selected</b> or <b>Fixed amount</b>, enter the value and a note. It is shared across the ticked invoices by their balance.</li>
<li>The amount to receive is filled in — change it for a part payment. The table shows the deduction, the amount paid now and what is left on each invoice. The money pays the oldest invoice first.</li>
<li>Choose the date, method and cheque / transfer number, then <b>Save payment</b>.</li>
</ol>
<p>Each invoice gets its payment lines; the deduction is shown as <b>Deduction</b> and is not counted as money received. Print the <b>payment receipt</b> in A4 or 80mm. Deleting a payment (admin) puts the balances back.</p>',
'<p><b>මෙනුව → Third-party Outstanding</b> හි සෑම සමාගමක්ම, බිල් කළ මුළු මුදල, හිඟ ශේෂය, පැරණිම නොගෙවූ බිල්පත සහ අවසන් ගෙවීම සමඟ පෙන්වයි. යම් සමාගමක Job එකකින් සෑදූ බිල්පත් එම සමාගමට අයත් වේ.</p>
<ol>
<li>සමාගම ඉදිරියේ ඇති <b>Receive</b> ඔබන්න. එහි නොගෙවූ බිල්පත් ඒවා නිකුත් කර ගත වූ දින ගණන සමඟ පෙන්වයි.</li>
<li>ගෙවන බිල්පත් සලකුණු කරන්න, නැතහොත් <b>Select all</b> (සියල්ල තෝරන්න).</li>
<li>සමාගම <b>අඩු කිරීමක්</b> (WHT බද්ද, කොමිස් මුදල…) රඳවා ගන්නේ නම් <b>% of selected</b> (ප්‍රතිශතයක්) හෝ <b>Fixed amount</b> (ස්ථිර මුදලක්) තෝරා අගය සහ සටහනක් ඇතුළත් කරන්න. එය සලකුණු කළ බිල්පත් අතර ඒවායේ ශේෂය අනුව බෙදේ.</li>
<li>ලැබිය යුතු මුදල ස්වයංක්‍රීයව පිරේ — කොටසක් පමණක් ගෙවන්නේ නම් එය වෙනස් කරන්න. එක් එක් බිල්පතට අඩු කිරීම, දැන් ගෙවන මුදල සහ ඉතිරි මුදල වගුවේ පෙන්වයි. මුදල මුලින්ම පැරණිම බිල්පතට යොදයි.</li>
<li>දිනය, ගෙවීමේ ක්‍රමය සහ චෙක් / හුවමාරු අංකය ඇතුළත් කර <b>Save payment</b> ඔබන්න.</li>
</ol>
<p>සෑම බිල්පතකටම ගෙවීම් පේළි එකතු වේ. අඩු කිරීම <b>Deduction</b> ලෙස පෙන්වන අතර එය ලැබුණු මුදලක් ලෙස ගණන් නොගනී. <b>ගෙවීම් රිසිට්පත</b> A4 හෝ 80mm ලෙස මුද්‍රණය කරන්න. ගෙවීමක් මකා දැමූ විට (Admin) බිල්පත්වල ශේෂ පෙර තත්ත්වයට පත් වේ.</p>', 'all',
[['tp-list', 'Companies and what they owe', 'සමාගම් සහ ඔවුන් ගෙවිය යුතු මුදල'], ['tp-pay', 'Receiving one payment for several invoices with 5% WHT', '5% WHT අඩු කිරීමක් සමඟ බිල්පත් කිහිපයකට එක් ගෙවීමක් ලබා ගැනීම'], ['tp-receipt', 'Payment receipt', 'ගෙවීම් රිසිට්පත'], ['tp-m', 'Selecting invoices on a phone', 'දුරකථනයෙන් බිල්පත් තේරීම']]],

['agreements', 'contract', 'work', 'Service / maintenance agreements', 'සේවා / නඩත්තු ගිවිසුම් (Agreements)',
'<ol>
<li><b>Agreements → New agreement</b>: customer, start date and period (6 months, 1 year or 2 years).</li>
<li><b>AC units &amp; rates</b>: model, serial, location, qty, <b>regular visits / year</b> with rate and <b>chemical visits / year</b> with rate. <b>From customer’s purchases</b> adds ACs they bought from you. The annual total is worked out as you type.</li>
<li><b>Service visits</b> are spread over the period automatically; change dates or tap <b>Auto-schedule</b> again.</li>
<li><b>Save</b>. On the agreement page: <b>Print</b> the agreement, <b>Create invoice</b> for the annual total, mark each visit <b>Done</b>, or move / cancel it.</li>
<li><b>Renew</b> makes the next period with the same units.</li>
</ol>
<p>Visits due show on the dashboard, bell, calendar and <b>Visits this month</b>. Printed texts and default rates are in <b>Shop Settings → Maintenance agreements</b>.</p>',
'<ol>
<li><b>Agreements → New agreement</b>: ගනුදෙනුකරු, ආරම්භක දිනය සහ කාල සීමාව (මාස 6, අවුරුද්දක් හෝ අවුරුදු 2) තෝරන්න.</li>
<li><b>AC units &amp; rates</b>: model, serial අංකය, ස්ථානය, ප්‍රමාණය, <b>වසරකට සාමාන්‍ය සේවා වාර (regular)</b> සහ ගාස්තුව, <b>වසරකට රසායනික සේවා වාර (chemical)</b> සහ ගාස්තුව. ගනුදෙනුකරු ඔබෙන් මිලදී ගත් AC එක් කිරීමට <b>From customer’s purchases</b> ඔබන්න. වාර්ෂික මුළු මුදල ඇතුළත් කරන විටම ගණනය වේ.</li>
<li><b>Service visits</b> (සේවා වාර) කාල සීමාව පුරා ස්වයංක්‍රීයව බෙදේ; දින වෙනස් කරන්න, නැතහොත් නැවත <b>Auto-schedule</b> ඔබන්න.</li>
<li><b>Save</b> ඔබන්න. ගිවිසුම් පිටුවෙන්: ගිවිසුම <b>Print</b> කරන්න, වාර්ෂික මුදලට <b>Create invoice</b>, සෑම සේවා වාරයක්ම අවසන් වූ විට <b>Done</b> ඔබන්න, නැතහොත් වෙනත් දිනයකට ගෙන යන්න / අවලංගු කරන්න.</li>
<li><b>Renew</b> මගින් එම AC සමඟ ඊළඟ කාල සීමාව සඳහා ගිවිසුම අලුත් කරයි.</li>
</ol>
<p>නියමිත සේවා වාර මුල් පිටුවේ, සීනු අයිකනයේ, දින දර්ශනයේ සහ <b>Visits this month</b> හි පෙන්වයි. මුද්‍රිත පෙළ සහ පෙරනිමි ගාස්තු <b>Shop Settings → Maintenance agreements</b> හි ඇත.</p>', 'all',
[['agreements', 'Agreements list', 'ගිවිසුම් ලැයිස්තුව'], ['agreement-view', 'An agreement with its AC units and visits', 'AC සහ සේවා වාර සහිත ගිවිසුමක්']]],

['calendar', 'calendar', 'work', 'Calendar', 'දින දර්ශනය (Calendar)',
'<p>The <b>Calendar</b> shows the month with jobs (blue), AC services (green), installations (orange) and agreement visits (purple). Overdue days are shaded red.</p>
<ul>
<li>Tap a day for its agenda with call buttons, or <b>+ Job</b> to make a job on that day.</li>
<li>Filter by kind and by technician.</li>
<li>Invoices marked <b>Not installed yet</b> are listed under <b>Awaiting installation</b>.</li>
</ul>',
'<p><b>Calendar</b> හි මාසය පුරා Jobs (නිල්), AC සේවා (කොළ), ස්ථාපන (තැඹිලි) සහ ගිවිසුම් සේවා (දම්) පෙන්වයි. කල් ඉකුත් වූ දින රතු පැහැයෙන් දැක්වේ.</p>
<ul>
<li>එදින කළ යුතු දේ ඇමතුම් බොත්තම් සමඟ බැලීමට දිනය ඔබන්න; එදිනට Job එකක් සෑදීමට <b>+ Job</b> ඔබන්න.</li>
<li>වර්ගය සහ කාර්මිකයා අනුව පෙරන්න.</li>
<li><b>Not installed yet</b> ලෙස සටහන් කළ බිල්පත් <b>Awaiting installation</b> (ස්ථාපනය කිරීමට ඇති) යටතේ පෙන්වයි.</li>
</ul>', 'all',
[['calendar', 'Calendar', 'දින දර්ශනය']]],

['services', 'wrench', 'work', 'AC services & reminders', 'AC සේවා සහ සිහිකැඳවීම්',
'<p><b>Services</b> (bottom bar) lists every scheduled AC service:</p>
<ul>
<li>Tabs: <b>Due now</b>, <b>Overdue</b>, <b>Today</b>, the next days, <b>All pending</b>, <b>Completed</b> and <b>Waiting for installation</b>.</li>
<li>Tap <b>SMS</b> to remind a customer, or tick several and send reminders together.</li>
<li>Mark a service <b>done</b> (date, technician, notes) or change its date. <b>Add service</b> makes a visit by hand.</li>
</ul>
<p>The bell shows services due, open claims and warranties ending within 30 days.</p>',
'<p><b>Services</b> (පහළ තීරුව) හි සැලසුම් කළ සියලු AC සේවා පෙන්වයි:</p>
<ul>
<li>ටැබ: <b>Due now</b> (දැන් කළ යුතු), <b>Overdue</b> (කල් ඉකුත්), <b>Today</b> (අද), ඉදිරි දින, <b>All pending</b> (සියලු ඉතිරි), <b>Completed</b> (අවසන් කළ) සහ <b>Waiting for installation</b> (ස්ථාපනය කිරීමට ඇති).</li>
<li>ගනුදෙනුකරුට මතක් කිරීමට <b>SMS</b> ඔබන්න, නැතහොත් කිහිප දෙනෙකු තෝරා එකවර යවන්න.</li>
<li>සේවාව අවසන් වූ බව සටහන් කරන්න (දිනය, කාර්මිකයා, සටහන්) හෝ දිනය වෙනස් කරන්න. <b>Add service</b> මගින් අතින් සේවා වාරයක් එක් කළ හැක.</li>
</ul>
<p>සීනු අයිකනය නියමිත සේවා, විවෘත වගකීම් ඉල්ලීම් සහ දින 30ක් ඇතුළත අවසන් වන වගකීම් පෙන්වයි.</p>', 'all',
[['services', 'AC services', 'AC සේවා']]],

['claims', 'alert', 'work', 'Warranty claims & warranty check', 'වගකීම් ඉල්ලීම් සහ වගකීම් පරීක්ෂාව',
'<p><b>Warranty Check</b> — search by serial number, invoice number or mobile number to see if the warranty is still valid and when it ends.</p>
<p><b>Warranty Claims → New claim</b> — record the faulty unit and the problem. Change the status (<i>Open → In progress → Resolved / Rejected</i>) as you work; the customer can be told by SMS at each step.</p>',
'<p><b>Warranty Check</b> — serial අංකය, බිල්පත් අංකය හෝ ජංගම අංකය යොදා සොයා, වගකීම තවමත් වලංගුද සහ එය අවසන් වන්නේ කවදාද යන්න බලන්න.</p>
<p><b>Warranty Claims → New claim</b> — දෝෂ සහිත භාණ්ඩය සහ ගැටලුව සටහන් කරන්න. වැඩ කරගෙන යන විට තත්ත්වය වෙනස් කරන්න (<i>Open → In progress → Resolved / Rejected</i>); සෑම පියවරකදීම SMS මගින් ගනුදෙනුකරුට දැනුම් දිය හැක.</p>', 'all',
[['wcheck', 'Warranty check by mobile number', 'ජංගම අංකයෙන් වගකීම් පරීක්ෂාව'], ['claims', 'Warranty claims', 'වගකීම් ඉල්ලීම්']]],

/* =========================================================== MONEY */
['accounts', 'wallet', 'money', 'Accounts, expenses & petty cash', 'ගිණුම්, වියදම් සහ සුළු මුදල් (Petty Cash)',
'<ul>
<li><b>Accounts</b> — for any period: sales, cost of goods, gross profit, expenses by category and <b>net profit</b>; money collected, purchases and supplier payments; what customers owe, what you owe suppliers, stock value and petty cash in hand.</li>
<li><b>Expenses</b> — category, amount and payment method; link it to a job or third-party company if needed.</li>
<li><b>Petty cash</b> — <b>Top up</b> to add cash; <b>Spend from petty cash</b> for small payments (tea, transport…). The petty cash book shows the running balance.</li>
<li><b>Cash book</b> — every money movement with a running total, filtered by method.</li>
</ul>',
'<ul>
<li><b>Accounts</b> (ගිණුම්) — ඕනෑම කාල සීමාවකට: විකුණුම්, විකුණූ භාණ්ඩවල පිරිවැය, දළ ලාභය, වර්ග අනුව වියදම් සහ <b>ශුද්ධ ලාභය</b>; ලැබුණු මුදල්, මිලදී ගැනීම් සහ සැපයුම්කරුවන්ට ගෙවීම්; ගනුදෙනුකරුවන්ගෙන් ලැබිය යුතු මුදල්, සැපයුම්කරුවන්ට ගෙවිය යුතු මුදල්, තොගයේ වටිනාකම සහ අතේ ඇති සුළු මුදල්.</li>
<li><b>Expenses</b> (වියදම්) — වර්ගය, මුදල සහ ගෙවීමේ ක්‍රමය; අවශ්‍ය නම් Job එකකට හෝ තෙවන පාර්ශ්ව සමාගමකට සම්බන්ධ කරන්න.</li>
<li><b>Petty cash</b> (සුළු මුදල්) — මුදල් එක් කිරීමට <b>Top up</b>; තේ, ප්‍රවාහනය වැනි කුඩා ගෙවීම් සඳහා <b>Spend from petty cash</b>. සුළු මුදල් පොතේ ශේෂය පෙන්වයි.</li>
<li><b>Cash book</b> (මුදල් පොත) — සියලු මුදල් ලැබීම් සහ ගෙවීම් ශේෂය සමඟ; ගෙවීමේ ක්‍රමය අනුව පෙරිය හැක.</li>
</ul>', 'all',
[['accounts', 'Accounts summary', 'ගිණුම් සාරාංශය'], ['petty', 'Petty cash book', 'සුළු මුදල් පොත']]],

['reports', 'chart', 'money', 'Reports', 'වාර්තා (Reports)',
'<p><b>Menu → Reports</b>. Choose a period (Today, This month, Last month, This year or your own dates):</p>
<ul>
<li><b>Invoice report</b> — all invoices with totals.</li>
<li><b>Profit report</b> — profit by invoice or item (admin / allowed roles).</li>
<li><b>Payments</b> — money received by method; deductions are shown apart.</li>
<li><b>Outstanding</b> — customers who still owe money.</li>
<li><b>Stock value</b> and <b>Stock batches (FIFO)</b> — what your stock is worth.</li>
<li><b>Low stock / Re-order</b> — what to buy.</li>
</ul>
<p><b>Export CSV</b> opens any report in Excel.</p>',
'<p><b>මෙනුව → Reports</b>. කාල සීමාවක් තෝරන්න (අද, මේ මාසය, පසුගිය මාසය, මේ වසර හෝ ඔබ කැමති දින):</p>
<ul>
<li><b>Invoice report</b> — මුළු එකතුව සමඟ සියලු බිල්පත්.</li>
<li><b>Profit report</b> — බිල්පත අනුව හෝ භාණ්ඩය අනුව ලාභය (Admin / අවසර ඇති භූමිකා).</li>
<li><b>Payments</b> — ගෙවීමේ ක්‍රමය අනුව ලැබුණු මුදල්; අඩු කිරීම් වෙනම පෙන්වයි.</li>
<li><b>Outstanding</b> — තවමත් මුදල් ගෙවිය යුතු ගනුදෙනුකරුවන්.</li>
<li><b>Stock value</b> සහ <b>Stock batches (FIFO)</b> — තොගයේ වටිනාකම.</li>
<li><b>Low stock / Re-order</b> — මිලදී ගත යුතු දේ.</li>
</ul>
<p>ඕනෑම වාර්තාවක් Excel හි විවෘත කිරීමට <b>Export CSV</b> ඔබන්න.</p>', 'all',
[['reports', 'Invoice report', 'බිල්පත් වාර්තාව']]],

/* =========================================================== ADMIN */
['sms', 'sms', 'admin', 'SMS settings', 'SMS සැකසුම්',
'<p><b>Menu → SMS Settings</b> (admin). Choose the gateway — <b>Dialog eSMS</b>, Notify.lk, Text.lk or a custom HTTP gateway — enter the details, tick <b>Enable SMS</b> and send a <b>test SMS</b>.</p>
<ul>
<li>Edit the message <b>templates</b> for invoices, quotations, service reminders and claims. Words in {braces} such as <code>{customer}</code>, <code>{total}</code> and <code>{link}</code> are filled in for you.</li>
<li>Set the <b>Public web address</b> (e.g. <code>https://yourdomain.lk</code>) so the bill links in SMS open for customers.</li>
</ul>',
'<p><b>මෙනුව → SMS Settings</b> (Admin). SMS සේවාව තෝරන්න — <b>Dialog eSMS</b>, Notify.lk, Text.lk හෝ වෙනත් HTTP සේවාවක් — විස්තර ඇතුළත් කර <b>Enable SMS</b> සලකුණු කර <b>පරීක්ෂණ SMS</b> එකක් යවන්න.</p>
<ul>
<li>බිල්පත්, මිල ගණන් පත්‍ර, සේවා සිහිකැඳවීම් සහ වගකීම් ඉල්ලීම් සඳහා පණිවිඩ <b>ආකෘති (templates)</b> වෙනස් කරන්න. <code>{customer}</code>, <code>{total}</code>, <code>{link}</code> වැනි {වරහන්} තුළ ඇති වචන ස්වයංක්‍රීයව පිරවේ.</li>
<li>SMS හි ඇති බිල්පත් සබැඳි ගනුදෙනුකරුවන්ට විවෘත වීමට <b>Public web address</b> (උදා: <code>https://yourdomain.lk</code>) ඇතුළත් කරන්න.</li>
</ul>', 'admin',
[['sms', 'SMS settings', 'SMS සැකසුම්']]],

['subscription', 'card', 'admin', 'Trial & subscription', 'අත්හදා බැලීම සහ දායකත්වය',
'<p>The days left are shown in the top strip and on <b>Menu → Subscription</b>. To continue after the trial, contact us with the WhatsApp, call or e-mail buttons on that page. When the period ends a renewal page is shown — <b>your data is kept safe</b> and everything opens again as soon as the account is renewed.</p>',
'<p>ඉතිරි දින ගණන ඉහළ තීරුවේ සහ <b>මෙනුව → Subscription</b> හි පෙන්වයි. අත්හදා බැලීමෙන් පසුත් දිගටම භාවිත කිරීමට එම පිටුවේ ඇති WhatsApp, ඇමතුම් හෝ ඊ-මේල් බොත්තමෙන් අප අමතන්න. කාලය අවසන් වූ විට ගිණුම අලුත් කිරීමේ පිටුවක් පෙන්වයි — <b>ඔබේ දත්ත ආරක්ෂිතව පවතී</b>; ගිණුම අලුත් කළ විගස සියල්ල නැවත විවෘත වේ.</p>', 'all',
[['subscription', 'Subscription page', 'දායකත්ව පිටුව']]],

['demo', 'store', 'admin', 'Demo shop (practice)', 'නිදර්ශන ආයතනය (පුහුණුව සඳහා)',
'<p>A complete sample shop is ready for training. Super admin: <b>Overview → Demo shop → Load demo data</b> (or <code>php tools/demo.php</code> on the server). <b>Reset demo data</b> removes all changes and loads it again.</p>
<p>Sign-ins: shop admin <b>demo / demo123</b> · staff with the Cashier role <b>kasun / kasun123</b> · super admin <b>superadmin / super123</b> (change this password on a live server).</p>',
'<p>පුහුණුව සඳහා සම්පූර්ණ නිදර්ශන ආයතනයක් සූදානම්ව ඇත. Super admin: <b>Overview → Demo shop → Load demo data</b> (හෝ සේවාදායකයේ <code>php tools/demo.php</code>). <b>Reset demo data</b> මගින් සියලු වෙනස්කම් ඉවත් කර නැවත පූරණය කරයි.</p>
<p>ඇතුල් වීම: ආයතන admin <b>demo / demo123</b> · Cashier භූමිකාව සහිත staff <b>kasun / kasun123</b> · super admin <b>superadmin / super123</b> (සජීවී සේවාදායකයක මෙම මුරපදය අනිවාර්යයෙන් වෙනස් කරන්න).</p>', 'all', []],

['super', 'crown', 'admin', 'Super admin guide', 'Super Admin මාර්ගෝපදේශය',
'<ul>
<li><b>Overview</b> — number of shops, on trial, paid, expired / suspended, and shops ending within 7 days.</li>
<li><b>Shops</b> — search all shops; <b>Manage</b> opens one.</li>
<li>Change <b>trial days</b>, set an expiry date or <b>Never expires</b>, add or remove days, and tick <b>Also mark as paid</b>.</li>
<li><b>Suspend / Reactivate</b> a shop. <b>Open shop</b> to work inside it, then <b>Back to Super Admin</b>.</li>
<li>Reset a user’s password, disable users, set <b>Max users</b>, or delete a shop (type its ID to confirm).</li>
<li><b>Platform Settings</b> — default trial days, registration on / off, support contacts and the trial-ended message.</li>
</ul>',
'<ul>
<li><b>Overview</b> — ආයතන ගණන, අත්හදා බලන, ගෙවූ, කල් ඉකුත් / අත්හිටවූ ආයතන, සහ දින 7ක් ඇතුළත කාලය අවසන් වන ආයතන.</li>
<li><b>Shops</b> — සියලු ආයතන සොයන්න; එකක් විවෘත කිරීමට <b>Manage</b> ඔබන්න.</li>
<li><b>අත්හදා බැලීමේ දින</b> වෙනස් කරන්න, කල් ඉකුත් වන දිනයක් දෙන්න හෝ <b>Never expires</b> තෝරන්න, දින එක් කරන්න / අඩු කරන්න, සහ <b>Also mark as paid</b> සලකුණු කරන්න.</li>
<li>ආයතනයක් <b>Suspend</b> (අත්හිටුවීම) / <b>Reactivate</b> (නැවත සක්‍රිය කිරීම). ආයතනය තුළ වැඩ කිරීමට <b>Open shop</b>, ආපසු පැමිණීමට <b>Back to Super Admin</b>.</li>
<li>පරිශීලකයෙකුගේ මුරපදය යළි සැකසීම, පරිශීලකයින් අක්‍රිය කිරීම, <b>Max users</b> සීමාව, හෝ ආයතනයක් මකා දැමීම (තහවුරු කිරීමට එහි ID අංකය ටයිප් කරන්න).</li>
<li><b>Platform Settings</b> — පෙරනිමි අත්හදා බැලීමේ දින, ලියාපදිංචිය සක්‍රිය / අක්‍රිය කිරීම, සහාය සම්බන්ධතා සහ අත්හදා කාලය අවසන් වූ විට පෙන්වන පණිවිඩය.</li>
</ul>', 'super',
[['super', 'Super admin overview', 'Super admin මුල් පිටුව']]],

['sysupdate', 'download', 'admin', 'System update (upload a zip)', 'පද්ධතිය යාවත්කාලීන කිරීම (zip)',
'<ol>
<li>Super admin → <b>System Update</b>. Check the version and that the folders are <b>Writable</b>.</li>
<li>Choose the new <b>.zip</b> and tap <b>Install update</b>. Keep <b>Also back up the whole database</b> ticked.</li>
<li>Files (and the database) are backed up first, then the new files are copied and every shop database is upgraded. <b>config.php</b>, <b>uploads</b> and <b>backups</b> are never touched.</li>
<li>A wrong or older zip is refused. To go back, install a <i>files-…zip</i> backup with <b>Allow installing an older version</b>.</li>
</ol>',
'<ol>
<li>Super admin → <b>System Update</b>. අනුවාදය සහ ෆෝල්ඩර <b>Writable</b> (ලිවිය හැකි) දැයි බලන්න.</li>
<li>අලුත් <b>.zip</b> ගොනුව තෝරා <b>Install update</b> ඔබන්න. <b>Also back up the whole database</b> සලකුණ තබන්න.</li>
<li>මුලින්ම ගොනු (සහ දත්ත සමුදාය) උපස්ථ (backup) කර, ඉන්පසු අලුත් ගොනු පිටපත් කර සියලු ආයතනවල දත්ත සමුදාය යාවත්කාලීන කරයි. <b>config.php</b>, <b>uploads</b> සහ <b>backups</b> කිසිවිටෙක වෙනස් නොවේ.</li>
<li>වැරදි හෝ පැරණි zip එකක් ප්‍රතික්ෂේප වේ. පෙර තත්ත්වයට යාමට <i>files-…zip</i> උපස්ථය <b>Allow installing an older version</b> සමඟ ස්ථාපනය කරන්න.</li>
</ol>', 'super',
[['sysupdate', 'System update', 'පද්ධති යාවත්කාලීන කිරීම']]],

['faq', 'help', 'admin', 'Questions & answers', 'නිතර අසන ප්‍රශ්න',
'<p><b>I forgot my password.</b> Ask your shop admin to set a new one in <b>Users</b>.</p>
<p><b>I can’t see some menu items or buttons.</b> Your role does not allow them. Ask your admin.</p>
<p><b>Can another shop see my data?</b> No. Each shop’s data is kept separately.</p>
<p><b>The bill link in an SMS does not open.</b> Set the <b>Public web address</b> in SMS Settings.</p>
<p><b>The trial ended — is my data lost?</b> No. It is kept and opens again when the account is renewed.</p>',
'<p><b>මගේ මුරපදය අමතක වුණා.</b> ඔබේ ආයතනයේ Admin ගෙන් <b>Users</b> හි අලුත් මුරපදයක් සකසා දෙන ලෙස ඉල්ලන්න.</p>
<p><b>සමහර මෙනු හෝ බොත්තම් මට පෙනෙන්නේ නැහැ.</b> ඔබේ භූමිකාවට ඒවාට අවසර නැත. ඔබේ Admin අමතන්න.</p>
<p><b>වෙනත් ආයතනයකට මගේ දත්ත පෙනේද?</b> නැත. සෑම ආයතනයකම දත්ත වෙන වෙනම ආරක්ෂිතව තබා ඇත.</p>
<p><b>SMS එකේ ඇති බිල්පත් සබැඳිය විවෘත වෙන්නේ නැහැ.</b> SMS Settings හි <b>Public web address</b> ඇතුළත් කරන්න.</p>
<p><b>අත්හදා බැලීමේ කාලය ඉවරයි — මගේ දත්ත නැති වුණාද?</b> නැත. දත්ත ආරක්ෂිතව පවතින අතර ගිණුම අලුත් කළ විට නැවත විවෘත වේ.</p>', 'all', []],

    ];
}
