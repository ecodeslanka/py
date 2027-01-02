<?php
/**
 * User manual — Sinhala (default) and English. /manual
 * Open to everyone (also from the sign-in page). Language choice is remembered on the device.
 */
$pname = platform_setting('platform_name', 'AC Shop Cloud');

/* [id, icon, English title, Sinhala title, English HTML, Sinhala HTML, who: all|admin|super] */
$S = [
['start', 'play', 'Getting started', 'ආරම්භ කිරීම',
'<ol>
<li>Open the sign-up page (<b>Start your free trial</b> on the sign-in page).</li>
<li>Enter your shop name, mobile number, e-mail, your name, a <b>username</b> and a <b>password</b>, tick the terms and tap <b>Start free trial</b>.</li>
<li>You are signed in straight away and your <b>free trial</b> starts. The days left are shown in the blue strip at the top.</li>
<li>Complete <b>Shop Settings</b> (address, logo, tagline) — they are printed on every invoice.</li>
<li>Add your <b>Warranty types</b>, then your <b>Items</b>, and create your first invoice with the <b>+</b> button.</li>
</ol>
<p class="tip">Next time, sign in with your username (or your e-mail) and password.</p>',
'<ol>
<li>ලියාපදිංචි පිටුව විවෘත කරන්න (ඇතුල්වීමේ පිටුවේ ඇති <b>Start your free trial</b> ඔබන්න).</li>
<li>ඔබගේ ආයතනයේ නම, ජංගම දුරකථන අංකය, ඊ-මේල් ලිපිනය, ඔබගේ නම, <b>පරිශීලක නාමය (username)</b> සහ <b>මුරපදය (password)</b> ඇතුළත් කර, කොන්දේසි වලට එකඟ වී <b>Start free trial</b> ඔබන්න.</li>
<li>ඔබ වහාම පද්ධතියට ඇතුල් වන අතර <b>නොමිලේ අත්හදා බැලීමේ කාලය (free trial)</b> ආරම්භ වේ. ඉතිරි දින ගණන ඉහළ නිල් තීරුවේ පෙන්වයි.</li>
<li><b>Shop Settings</b> හි ලිපිනය, ලාංඡනය (logo) සහ tagline සම්පූර්ණ කරන්න — මේවා සෑම බිල්පතකම මුද්‍රණය වේ.</li>
<li>පළමුව <b>Warranty types</b> (වගකීම් වර්ග), පසුව <b>Items</b> (භාණ්ඩ) ඇතුළත් කර, <b>+</b> බොත්තමෙන් ඔබගේ පළමු බිල්පත සාදන්න.</li>
</ol>
<p class="tip">ඊළඟ වතාවේ ඔබගේ username (හෝ ඊ-මේල්) සහ මුරපදය භාවිතයෙන් ඇතුල් වන්න.</p>', 'all'],

['dashboard', 'home', 'Dashboard', 'Dashboard (මුල් පිටුව)',
'<ul><li><b>Top banner</b>: today\'s sales and money received, plus quick buttons — Invoice, Quotation, Job, Receive stock, Customer, Warranty, Expense, Calendar.</li>
<li><b>Needs attention</b>: coloured tiles for overdue / today\'s services, ACs waiting for installation, agreement visits, late jobs, out-of-stock and low-stock items, open claims and invoices unpaid for over 30 days. Tap a tile to open the list. On a phone, swipe the row sideways.</li>
<li><b>Key figures</b>: today\'s sales (vs yesterday), money received this month, this month\'s sales (vs the same days last month) and what customers owe. Admins also see gross profit (FIFO) with margin and net after expenses, expenses and purchases, stock value (FIFO) and what you owe suppliers.</li>
<li><b>Sales &amp; money received chart</b>: choose 7, 14 or 30 days; the totals above the chart change with it. Touch or hover a bar to see that day\'s figures. Today\'s bar is orange.</li>
<li><b>Today\'s agenda</b>: AC services and agreement visits due, with call, SMS and Open buttons.</li>
<li>Also: recent invoices and quotations, top items and top customers of the month, the month at a glance (paid / partly paid / unpaid and payment methods), jobs by status, low stock and open warranty claims.</li></ul>',
'<ul><li><b>ඉහළ බැනරය</b>: අද විකුණුම් සහ ලැබුණු මුදල, සහ ඉක්මන් බොත්තම් — Invoice, Quotation, Job, Receive stock, Customer, Warranty, Expense, Calendar.</li>
<li><b>අවධානය යොමු කළ යුතු දේ</b>: ප්‍රමාද වූ / අද සේවා, ස්ථාපනය සඳහා බලා සිටින AC, ගිවිසුම් චාරිකා, ප්‍රමාද වූ ජොබ්, තොග අවසන් / අඩු භාණ්ඩ, විවෘත වගකීම් ඉල්ලීම් සහ දින 30කට වඩා නොගෙවූ බිල්පත් සඳහා වර්ණ ටයිල්. ටයිල් එක තට්ටු කර ලැයිස්තුව විවෘත කරන්න. දුරකථනයේ පේළිය පැත්තට ඇදගන්න.</li>
<li><b>ප්‍රධාන සංඛ්‍යා</b>: අද විකුණුම් (ඊයේට සාපේක්ෂව), මේ මාසයේ ලැබුණු මුදල, මේ මාසයේ විකුණුම් (පසුගිය මාසයේ එම දිනවලට සාපේක්ෂව) සහ පාරිභෝගිකයින් ගෙවිය යුතු මුදල. Admin හට දළ ලාභය (FIFO), ලාභ ප්‍රතිශතය, වියදම්වලින් පසු ශුද්ධ ලාභය, වියදම් සහ මිලදී ගැනීම්, තොග වටිනාකම (FIFO) සහ සැපයුම්කරුවන්ට ගෙවිය යුතු මුදලද පෙනේ.</li>
<li><b>විකුණුම් සහ ලැබුණු මුදල ප්‍රස්ථාරය</b>: දින 7, 14 හෝ 30 තෝරන්න; ඉහළ එකතුවද ඒ අනුව වෙනස් වේ. දිනයක විස්තර බැලීමට තීරුව ස්පර්ශ කරන්න. අද තීරුව තැඹිලි පාටයි.</li>
<li><b>අද කළ යුතු දේ</b>: නියමිත AC සේවා සහ ගිවිසුම් චාරිකා, ඇමතුම්, SMS සහ Open බොත්තම් සමඟ.</li>
<li>එසේම: මෑත බිල්පත් සහ මිල ගණන්, මාසයේ වැඩිපුර විකිණුණු භාණ්ඩ සහ ප්‍රධාන පාරිභෝගිකයින්, මාසය එක බැල්මකින් (ගෙවූ / අර්ධ / නොගෙවූ සහ ගෙවීම් ක්‍රම), තත්ත්වය අනුව ජොබ්, අඩු තොග සහ විවෘත වගකීම් ඉල්ලීම්.</li></ul>', 'all'],

['app', 'download', 'Use it as a phone app', 'දුරකථනයේ App එකක් ලෙස භාවිතය',
'<p><b>Android (Chrome):</b> open the system, tap the menu <b>⋮</b> → <b>Install app</b> / <b>Add to Home screen</b>. You can also use <b>Install app</b> in the side menu.</p>
<p><b>iPhone (Safari):</b> tap <b>Share</b> → <b>Add to Home Screen</b>.</p>
<p>The icon opens the system full-screen like a normal app.</p>
<ul>
<li>Bottom bar: <b>Home</b>, <b>Invoices</b>, <b>+</b> (new invoice), <b>Services</b>, <b>More</b> (full menu).</li>
<li>Swipe from the left edge of the screen to open the menu.</li>
<li>In the installed app, pull the page down to refresh.</li>
</ul>',
'<p><b>Android (Chrome):</b> පද්ධතිය විවෘත කර මෙනුව <b>⋮</b> → <b>Install app</b> / <b>Add to Home screen</b> ඔබන්න. පැති මෙනුවේ ඇති <b>Install app</b> බොත්තමද භාවිතා කළ හැක.</p>
<p><b>iPhone (Safari):</b> <b>Share</b> → <b>Add to Home Screen</b> ඔබන්න.</p>
<p>එවිට සාමාන්‍ය App එකක් මෙන් අයිකනයෙන් සම්පූර්ණ තිරයේ විවෘත වේ.</p>
<ul>
<li>පහළ තීරුව: <b>Home</b> (මුල් පිටුව), <b>Invoices</b> (බිල්පත්), <b>+</b> (නව බිල්පත), <b>Services</b> (සේවා), <b>More</b> (සම්පූර්ණ මෙනුව).</li>
<li>තිරයේ වම් කෙළවරේ සිට දකුණට ඇදීමෙන් මෙනුව විවෘත වේ.</li>
<li>ස්ථාපනය කළ App එකේ පිටුව පහළට ඇද (pull down) නැවත පූරණය (refresh) කළ හැක.</li>
</ul>', 'all'],

['settings', 'settings', 'Shop settings', 'ආයතන සැකසුම් (Shop Settings)',
'<p><b>Menu → Shop Settings</b> (admin only).</p>
<ul>
<li>Shop name, address, mobile numbers, landline, WhatsApp, e-mail, website and tagline.</li>
<li><b>Logo</b> — shown on invoices and in the menu (PNG with transparent background works best).</li>
<li><b>Invoice footer</b> — text (use B / U for bold / underline), an image, or both.</li>
<li>Invoice, quotation and warranty claim number <b>prefixes</b>, currency symbol, and how many days ahead upcoming services are shown.</li>
</ul>',
'<p><b>මෙනුව → Shop Settings</b> (admin පමණි).</p>
<ul>
<li>ආයතනයේ නම, ලිපිනය, ජංගම අංක, ස්ථාවර දුරකථන අංකය, WhatsApp, ඊ-මේල්, වෙබ් අඩවිය සහ tagline.</li>
<li><b>ලාංඡනය (Logo)</b> — බිල්පත් සහ මෙනුවේ පෙන්වයි (පසුබිම නැති PNG වඩාත් සුදුසුයි).</li>
<li><b>බිල්පතේ පාදකය (Invoice footer)</b> — පෙළ (B / U මගින් තද / යටි ඉරි), රූපයක්, හෝ දෙකම.</li>
<li>බිල්පත්, quotation සහ වගකීම් ප්‍රකාශ අංකවල <b>උපසර්ග (prefix)</b>, මුදල් සංකේතය, සහ ඉදිරි සේවා පෙන්විය යුතු දින ගණන.</li>
</ul>', 'admin'],

['users', 'user', 'Users (admin & staff)', 'පරිශීලකයින් (Admin සහ Staff)',
'<p><b>Menu → Users → Add user</b>. Choose the type:</p>
<ul>
<li><b>Admin</b> — everything, including settings, users, SMS settings, profit and stock reports, and deleting records.</li>
<li><b>Staff</b> — invoices, quotations, customers, items, services and claims, but no settings, profit report or deleting.</li>
</ul>
<p>Usernames are unique across the whole system — if one is taken, choose another. Untick <b>Active</b> to stop a user signing in. Every user can change their own password in <b>My Account</b>.</p>
<h4>Roles &amp; permissions</h4>
<ol>
<li><b>Users → Roles &amp; permissions → New role</b> (or start from a ready-made role: Manager, Cashier, Technician, Store keeper, Staff).</li>
<li>Tick what the role may do on each page: <b>View, Add, Edit, Delete</b> and the special buttons — <b>Payments</b>, <b>Convert</b> (quotation → invoice), <b>SMS</b>, <b>Stock adjust</b> and <b>Profit / cost</b>. Use the column or <b>All</b> boxes to tick many at once.</li>
<li>Edit a staff user and pick the <b>Role</b>.</li>
</ol>
<p>The user then sees only the allowed menu items, and the buttons they may not use (New, Edit, Delete, Receive payment…) disappear. Opening a blocked page shows <b>No permission</b>. Staff with no role keep the classic rights; admins always have everything.</p>',
'<p><b>මෙනුව → Users → Add user</b>. වර්ගය තෝරන්න:</p>
<ul>
<li><b>Admin</b> — සැකසුම්, පරිශීලකයින්, SMS සැකසුම්, ලාභ සහ තොග වාර්තා, දත්ත මකා දැමීම ඇතුළු සියල්ල.</li>
<li><b>Staff</b> — බිල්පත්, quotations, ගනුදෙනුකරුවන්, භාණ්ඩ, සේවා සහ වගකීම් ප්‍රකාශ. සැකසුම්, ලාභ වාර්තාව සහ මකා දැමීම නොහැක.</li>
</ul>
<p>Username එක සම්පූර්ණ පද්ධතියටම අද්විතීය විය යුතුය — දැනටමත් භාවිතයේ ඇත්නම් වෙනත් එකක් තෝරන්න. පරිශීලකයෙකු ඇතුල්වීම නැවැත්වීමට <b>Active</b> ඉවත් කරන්න. සෑම පරිශීලකයෙකුටම <b>My Account</b> හි තමන්ගේ මුරපදය වෙනස් කළ හැක.</p>
<h4>භූමිකා (Roles) සහ අවසර</h4>
<ol>
<li><b>Users → Roles &amp; permissions → New role</b> (හෝ සූදානම් භූමිකාවකින් අරඹන්න: Manager, Cashier, Technician, Store keeper, Staff).</li>
<li>එක් එක් පිටුවේ භූමිකාවට කළ හැකි දේ ලකුණු කරන්න: <b>View, Add, Edit, Delete</b> සහ විශේෂ බොත්තම් — <b>Payments</b>, <b>Convert</b> (Quotation → බිල්පත), <b>SMS</b>, <b>Stock adjust</b> සහ <b>Profit / cost</b>. තීරු හෝ <b>All</b> කොටුවෙන් එකවර බොහෝ ඒවා ලකුණු කළ හැක.</li>
<li>Staff පරිශීලකයා Edit කර <b>Role</b> තෝරන්න.</li>
</ol>
<p>එවිට පරිශීලකයාට පෙනෙන්නේ අවසර ඇති මෙනු පමණි; භාවිත කළ නොහැකි බොත්තම් (New, Edit, Delete, Receive payment…) නොපෙන්වයි. අවසර නැති පිටුවක් විවෘත කළ විට <b>No permission</b> පෙන්වයි. Role එකක් නැති Staff ට සාමාන්‍ය Staff අයිතිවාසිකම් ඇත; Admin ට සැමවිටම සියල්ල.</p>', 'admin'],

['warranties', 'shield', 'Warranty types', 'වගකීම් වර්ග (Warranty Types)',
'<p><b>Menu → Warranty Types</b>. Add each warranty you give, with a name and a period (e.g. <i>Compressor warranty — 5 years</i>, <i>Service warranty — 1 year</i>).</p>
<p>Then attach one or more warranties to each item. They are added to the invoice automatically and the expiry date is calculated for you.</p>',
'<p><b>මෙනුව → Warranty Types</b>. ඔබ ලබා දෙන සෑම වගකීමක්ම නමක් සහ කාල සීමාවක් සමඟ ඇතුළත් කරන්න (උදා: <i>Compressor warranty — අවුරුදු 5</i>, <i>Service warranty — අවුරුදු 1</i>).</p>
<p>ඉන්පසු එක් එක් භාණ්ඩයට වගකීම් එකක් හෝ කිහිපයක් එක් කරන්න. බිල්පතට ඒවා ස්වයංක්‍රීයව එකතු වී කල් ඉකුත්වන දිනය ගණනය වේ.</p>', 'admin'],

['items', 'box', 'Items & stock', 'භාණ්ඩ සහ තොග (Items & Stock)',
'<p><b>Menu → Items &amp; Stock → New item</b>.</p>
<ul>
<li>Item code, name, description, <b>cost price</b> (for the profit report) and <b>selling price</b>.</li>
<li>Tick <b>Track serial numbers</b> for ACs — enter one serial per line in opening stock.</li>
<li><b>Warranties</b> — tick the warranty types for this item.</li>
<li><b>AC service plan</b> — e.g. <i>every 3 months × 4</i>. Services are scheduled automatically from the installation date.</li>
</ul>
<p>To add or remove stock later, open the item and use <b>Stock in / out</b>. Every change is listed in <b>Inventory Log</b>. Items with 2 or fewer in stock appear under <b>Low stock</b> on the dashboard.</p>',
'<p><b>මෙනුව → Items &amp; Stock → New item</b>.</p>
<ul>
<li>භාණ්ඩ කේතය, නම, විස්තරය, <b>පිරිවැය මිල (cost price)</b> (ලාභ වාර්තාවට) සහ <b>විකුණුම් මිල (selling price)</b>.</li>
<li>AC සඳහා <b>Track serial numbers</b> තෝරන්න — ආරම්භක තොගයේ පේළියකට එක serial අංකය බැගින් ඇතුළත් කරන්න.</li>
<li><b>Warranties</b> — මෙම භාණ්ඩයට අදාළ වගකීම් වර්ග තෝරන්න.</li>
<li><b>AC service plan</b> — උදා: <i>සෑම මාස 3 කට වරක් × 4</i>. ස්ථාපන දිනයේ සිට සේවා ස්වයංක්‍රීයව සැලසුම් වේ.</li>
</ul>
<p>පසුව තොග එකතු කිරීමට / අඩු කිරීමට භාණ්ඩය විවෘත කර <b>Stock in / out</b> භාවිතා කරන්න. සෑම වෙනසක්ම <b>Inventory Log</b> හි පෙන්වයි. තොගය 2 හෝ අඩු භාණ්ඩ dashboard හි <b>Low stock</b> යටතේ පෙන්වයි.</p>', 'all'],

['types', 'tag', 'Item types, units & service items', 'භාණ්ඩ වර්ග, ඒකක සහ සේවා භාණ්ඩ',
'<p>All items are in <b>one list</b>. Use the type chips on top of <b>Items &amp; Stock</b> (Air Conditioner, Spare Parts, Service…) to filter.</p>
<ul>
<li><b>Item types</b> (menu → Item Types &amp; Units): default <b>Air Conditioner</b> (serial numbers), <b>Spare Parts</b> and <b>Service</b>. Add your own, e.g. "Copper pipes", "Gas".</li>
<li>Tick <b>Service type — no stock</b> for labour, installation, repair or gas filling. Service items are sold on invoices but never change stock.</li>
<li><b>Units</b>: default <b>pcs</b> (pieces) and <b>m</b> (meters, decimals allowed — e.g. 4.5 m). Add custom units such as ft, kg or roll.</li>
<li>Choose the type and unit when adding an item. Quantities show with the unit on the invoice, GRN, job and inventory log.</li>
</ul>',
'<p>සියලුම භාණ්ඩ <b>එකම ලැයිස්තුවක</b> ඇත. <b>Items &amp; Stock</b> පිටුවේ ඉහළ ඇති වර්ග බොත්තම් (Air Conditioner, Spare Parts, Service…) මගින් පෙරහන් කරන්න.</p>
<ul>
<li><b>භාණ්ඩ වර්ග</b> (මෙනුව → Item Types &amp; Units): පෙරනිමියෙන් <b>Air Conditioner</b> (serial අංක සහිත), <b>Spare Parts</b> සහ <b>Service</b>. ඔබට අවශ්‍ය වර්ග එකතු කළ හැක (උදා: "Copper pipes", "Gas").</li>
<li>ශ්‍රමය, ස්ථාපනය, අලුත්වැඩියා වැනි දේ සඳහා <b>Service type — no stock</b> තෝරන්න. සේවා භාණ්ඩ බිල්පතේ විකිණිය හැකි නමුත් තොගය වෙනස් නොවේ.</li>
<li><b>ඒකක</b>: පෙරනිමියෙන් <b>pcs</b> (කෑලි) සහ <b>m</b> (මීටර් — දශම සහිතව, උදා: 4.5 m). ft, kg, roll වැනි ඔබගේම ඒකක එකතු කළ හැක.</li>
<li>භාණ්ඩයක් එකතු කිරීමේදී වර්ගය සහ ඒකකය තෝරන්න. බිල්පත, GRN, Job සහ තොග ලොගයේ ප්‍රමාණය ඒකකය සමඟ පෙන්වයි.</li>
</ul>', 'all'],

['grn', 'inbox', 'GRN, suppliers & balances', 'GRN, සැපයුම්කරුවන් සහ ශේෂ',
'<ol>
<li>Open <b>GRN / Purchases → New GRN</b>. Select the supplier or choose <b>+ Add new supplier…</b> to create one on the spot.</li>
<li>Add the items received with quantity and unit cost. For serial-tracked ACs type the serial numbers (one per line) — the quantity is counted automatically.</li>
<li>Optionally tick <b>Pay the supplier now</b> and enter the amount paid. The unpaid part is added to the supplier balance.</li>
<li><b>Save GRN</b> — stock increases, the item cost price is updated and every line appears in the <b>Inventory Log</b> with the GRN number and supplier.</li>
</ol>
<p><b>Suppliers</b> shows each supplier with the balance payable. Open a supplier to see the full ledger (opening balance, GRNs, payments, running balance) and tap <b>Pay</b> to record a payment — against a GRN or on account.</p>
<p class="tip">Admin can delete a GRN; its stock is reversed (blocked if its serial numbers were already sold).</p>',
'<ol>
<li><b>GRN / Purchases → New GRN</b> විවෘත කරන්න. සැපයුම්කරු තෝරන්න, නැතහොත් <b>+ Add new supplier…</b> තෝරා එතැනම අලුත් සැපයුම්කරුවෙකු සාදන්න.</li>
<li>ලැබුණු භාණ්ඩ, ප්‍රමාණය සහ ඒකක මිල (cost) එකතු කරන්න. Serial අංක සහිත AC සඳහා serial අංක (පේළියකට එකක්) ඇතුළත් කරන්න — ප්‍රමාණය ස්වයංක්‍රීයව ගණනය වේ.</li>
<li>අවශ්‍ය නම් <b>Pay the supplier now</b> තෝරා ගෙවූ මුදල ඇතුළත් කරන්න. නොගෙවූ කොටස සැපයුම්කරුගේ ශේෂයට එකතු වේ.</li>
<li><b>Save GRN</b> ඔබන්න — තොගය වැඩි වේ, භාණ්ඩයේ cost මිල යාවත්කාලීන වේ, සහ <b>Inventory Log</b> හි GRN අංකය සහ සැපයුම්කරු සමඟ සටහන් වේ.</li>
</ol>
<p><b>Suppliers</b> පිටුවේ එක් එක් සැපයුම්කරුට ගෙවිය යුතු ශේෂය පෙන්වයි. සැපයුම්කරු විවෘත කර සම්පූර්ණ ලෙජරය (ආරම්භක ශේෂය, GRN, ගෙවීම්, ශේෂය) බලන්න; <b>Pay</b> මගින් ගෙවීමක් (GRN එකකට හෝ ගිණුමට) සටහන් කරන්න.</p>
<p class="tip">Admin හට GRN එකක් මකා දැමිය හැක; එවිට තොගය ආපසු අඩු වේ (serial අංක දැනටමත් විකුණා ඇත්නම් මකා දැමිය නොහැක).</p>', 'all'],

['stocklog', 'layers', 'Inventory log', 'තොග ලොගය (Inventory Log)',
'<p>Every stock movement is recorded: opening stock, GRN, stock in/out, sale, sale reversal and adjustment. Each row shows the date, quantity with unit, unit cost, balance after, the source document (GRN + supplier or invoice + customer), serial numbers and who did it.</p>
<p>Filter by date, movement type, item type or search by item, serial, GRN, invoice, supplier or customer. Tap <b>history</b> under an item to see only that item.</p>',
'<p>සෑම තොග චලනයක්ම සටහන් වේ: ආරම්භක තොගය, GRN, තොග ඇතුළු/පිට, විකිණීම, විකිණීම ආපසු හැරවීම සහ ගැලපීම. සෑම පේළියකම දිනය, ඒකකය සමඟ ප්‍රමාණය, ඒකක මිල, ඉතිරි තොගය, මූලාශ්‍ර ලේඛනය (GRN + සැපයුම්කරු හෝ බිල්පත + ගනුදෙනුකරු), serial අංක සහ කළ පුද්ගලයා පෙන්වයි.</p>
<p>දිනය, චලන වර්ගය, භාණ්ඩ වර්ගය අනුව පෙරහන් කරන්න හෝ භාණ්ඩය, serial, GRN, බිල්පත, සැපයුම්කරු, ගනුදෙනුකරු අනුව සොයන්න. එක් භාණ්ඩයක් පමණක් බැලීමට <b>history</b> ඔබන්න.</p>', 'all'],

['fifo', 'layers', 'FIFO stock batches (price changes)', 'FIFO තොග කාණ්ඩ (මිල වෙනස් වීම)',
'<p>Every time stock comes in — a <b>GRN</b>, <b>Stock in</b>, opening stock or a count increase — it is saved as a <b>batch</b> with its own unit cost (B00001, B00002 …). When the price changes, the new stock is a new batch and the old stock keeps its old cost.</p>
<ul><li><b>Cost price is automatic</b>: the item cost and selling price are always those of the <b>oldest batch in stock</b>. When that batch is sold out they change to the next batch by themselves (no manual cost update). The items list shows each item’s batches (e.g. 91.5 @ 1,380 · 50 @ 1,500).</li>
<li><b>FIFO (first in, first out)</b>: invoices, stock out and count decreases take the <b>oldest batch first</b>. A serial-numbered AC comes out of the batch its serial arrived in. The Stock out form shows which batches will be used before you save, and the inventory log records them.</li>
<li><b>Profit is exact</b>: each invoice line gets the real cost of the batches it used (e.g. 101.5 m @ 1,250 + 8.5 m @ 1,380). Editing or deleting an invoice puts the stock back into the same batches.</li>
<li><b>New selling price</b>: enter it on the GRN line (or Stock in). Stock you already have keeps its old price; the new batch sells at the new price once the old stock is finished. The invoice editor fills in the price of the batch being sold. Turn this off in <b>Shop Settings → FIFO selling price</b>.</li>
<li>The item page shows <b>Stock batches (FIFO)</b>: received date, supplier / GRN, cost, selling price, qty in and left, and which batch sells <b>Next</b>.</li>
<li><b>Reports → Stock batches (FIFO)</b> lists every open batch with its age and value (CSV export); <b>Stock value</b>, <b>Accounts</b> and <b>Spare Parts</b> use the FIFO value.</li>
<li>If you sell more than you have, the extra is costed at the item cost and corrected automatically from the next batch you receive.</li></ul>',
'<p>තොග ලැබෙන සෑම විටම — <b>GRN</b>, <b>Stock in</b>, ආරම්භක තොගය හෝ ගණනය වැඩි කිරීම — එය තමන්ගේම ඒකක පිරිවැය සහිත <b>කාණ්ඩයක් (batch)</b> ලෙස සුරැකේ (B00001, B00002 …). මිල වෙනස් වූ විට නව තොගය නව කාණ්ඩයක් වන අතර පැරණි තොගය පැරණි පිරිවැයම රඳවා ගනී.</p>
<ul><li><b>පිරිවැය මිල ස්වයංක්‍රීයයි</b>: භාණ්ඩයේ පිරිවැය සහ විකුණුම් මිල සැමවිටම <b>තොගයේ ඇති පැරණිම කාණ්ඩයේ</b> මිලයි. එම කාණ්ඩය අවසන් වූ විට ඊළඟ කාණ්ඩයේ මිලට ස්වයංක්‍රීයව මාරු වේ. භාණ්ඩ ලැයිස්තුවේ සෑම භාණ්ඩයකම කාණ්ඩ පෙන්වයි (උදා: 91.5 @ 1,380 · 50 @ 1,500).</li>
<li><b>FIFO (මුලින් ආ දේ මුලින් යයි)</b>: බිල්පත්, stock out සහ ගණනය අඩු කිරීම් <b>පැරණිම කාණ්ඩයෙන් මුලින්</b> ගනී. Serial අංක සහිත AC එකක් එහි serial අංකය පැමිණි කාණ්ඩයෙන්ම යයි.</li>
<li><b>ලාභය නිවැරදියි</b>: සෑම බිල්පත් පේළියකටම එය භාවිත කළ කාණ්ඩවල සැබෑ පිරිවැය ලැබේ (උදා: මීටර් 101.5 @ 1,250 + මීටර් 8.5 @ 1,380). බිල්පතක් සංස්කරණය හෝ මකා දැමූ විට තොගය එම කාණ්ඩවලටම නැවත යයි.</li>
<li><b>නව විකුණුම් මිල</b>: GRN පේළියේ (හෝ Stock in) ඇතුළත් කරන්න. දැනට ඇති තොගය පැරණි මිලම රඳවා ගනී; පැරණි තොගය අවසන් වූ පසු නව කාණ්ඩය නව මිලට විකිණේ. බිල්පත් editor එක විකිණෙන කාණ්ඩයේ මිල ස්වයංක්‍රීයව යොදයි. මෙය <b>Shop Settings → FIFO selling price</b> හි අක්‍රිය කළ හැක.</li>
<li>භාණ්ඩ පිටුවේ <b>Stock batches (FIFO)</b> පෙන්වයි: ලැබුණු දිනය, සැපයුම්කරු / GRN, පිරිවැය, විකුණුම් මිල, ලැබුණු සහ ඉතිරි ප්‍රමාණය, සහ <b>ඊළඟට (Next)</b> විකිණෙන කාණ්ඩය.</li>
<li><b>Reports → Stock batches (FIFO)</b> සියලු විවෘත කාණ්ඩ ඒවායේ වයස සහ වටිනාකම සමඟ (CSV); <b>Stock value</b>, <b>Accounts</b> සහ <b>Spare Parts</b> FIFO වටිනාකම භාවිත කරයි.</li>
<li>තොගයට වඩා වැඩියෙන් විකුණුවහොත්, අමතර ප්‍රමාණය භාණ්ඩ පිරිවැයට ගණනය වී ඊළඟට ලැබෙන කාණ්ඩයෙන් ස්වයංක්‍රීයව නිවැරදි වේ.</li></ul>', 'all'],

['spareparts', 'tool', 'Spare Parts section', 'අමතර කොටස් (Spare Parts)',
'<p><b>Menu → Spare Parts</b> shows only spare parts (and any other type ticked <b>Show in the Spare Parts section</b> in <b>Item Types</b>, e.g. Copper &amp; Gas). They are the <b>same items</b> as in Items &amp; Stock — the same stock, GRN, invoices and inventory log — just in their own easy list.</p>
<ul><li>Cards on top: number of spare parts, stock value, <b>low stock</b> and <b>out of stock</b> counts (tap to filter).</li>
<li>Each row shows cost, selling price, stock, <b>alert qty</b>, qty sold in the last 30 days and the last GRN date. Low items are listed first.</li>
<li><b>New spare part</b> opens the normal item form with the Spare Parts type already selected. <b>New GRN</b> to buy stock.</li>
<li><b>Set alert qty</b> lets you type the alert qty for many spare parts at once and save.</li></ul>',
'<p><b>මෙනුව → Spare Parts</b> හි පෙන්වන්නේ අමතර කොටස් පමණි (සහ <b>Item Types</b> හි <b>Show in the Spare Parts section</b> ලකුණු කළ වෙනත් වර්ග, උදා: Copper &amp; Gas). මේවා Items &amp; Stock හි ඇති <b>එකම භාණ්ඩ</b>යි — එකම තොගය, GRN, බිල්පත් සහ තොග ලොගය — වෙනම පහසු ලැයිස්තුවක පමණි.</p>
<ul><li>ඉහළ කාඩ්පත්: අමතර කොටස් ගණන, තොග වටිනාකම, <b>අඩු තොග</b> සහ <b>තොග නැති</b> ගණන (ඔබා පෙරහන් කරන්න).</li>
<li>සෑම පේළියකම පිරිවැය, විකුණුම් මිල, තොගය, <b>alert qty</b>, පසුගිය දින 30 විකුණූ ප්‍රමාණය සහ අවසන් GRN දිනය. අඩු තොග ඇති ඒවා මුලින්ම පෙන්වයි.</li>
<li><b>New spare part</b> — Spare Parts වර්ගය තෝරාගෙනම සාමාන්‍ය භාණ්ඩ පෝරමය විවෘත වේ. තොගය මිලදී ගැනීමට <b>New GRN</b>.</li>
<li><b>Set alert qty</b> — අමතර කොටස් රාශියක alert qty එකවර ඇතුළත් කර සුරකින්න.</li></ul>', 'all'],

['lowstock', 'alert', 'Low-stock alerts & re-order report', 'අඩු තොග අනතුරු ඇඟවීම් සහ නැවත ඇණවුම් වාර්තාව',
'<p>Every stock item has an <b>Alert qty</b> (item form). When the stock falls to that qty or below you are alerted. Leave it blank to use the shop default (<b>Shop Settings → Default low-stock alert qty</b>, normally 2).</p>
<ul><li><b>Dashboard</b>: an orange bar shows how many items are low / out of stock, plus a <b>Low stock alerts</b> list.</li>
<li>The <b>bell</b> count and <b>Notifications</b> page include low-stock items.</li>
<li>The item page shows a <b>Low stock</b> warning with a link to make a GRN.</li>
<li><b>Reports → Low stock / Re-order</b>: every low item with stock, alert qty, qty sold in 30 days, a <b>suggested order qty</b> and the last supplier. Filter <b>Spare parts only</b> and <b>Export CSV</b> to send to your supplier.</li></ul>',
'<p>සෑම තොග භාණ්ඩයකටම <b>Alert qty</b> එකක් ඇත (භාණ්ඩ පෝරමය). තොගය එම ප්‍රමාණයට හෝ ඊට අඩු වූ විට ඔබට අනතුරු ඇඟවීමක් ලැබේ. හිස්ව තැබුවොත් ආයතන පෙරනිමිය භාවිත වේ (<b>Shop Settings → Default low-stock alert qty</b>, සාමාන්‍යයෙන් 2).</p>
<ul><li><b>Dashboard</b>: අඩු / තොග නැති භාණ්ඩ ගණන තැඹිලි තීරුවකින් සහ <b>Low stock alerts</b> ලැයිස්තුවකින් පෙන්වයි.</li>
<li><b>ඝණ්ටාරය</b> ගණනට සහ <b>Notifications</b> පිටුවට අඩු තොග භාණ්ඩද ඇතුළත් වේ.</li>
<li>භාණ්ඩ පිටුවේ GRN එකක් සෑදීමට සබැඳියක් සමඟ <b>Low stock</b> අනතුරු ඇඟවීම පෙන්වයි.</li>
<li><b>Reports → Low stock / Re-order</b>: සියලු අඩු තොග භාණ්ඩ — තොගය, alert qty, දින 30 විකුණුම්, <b>යෝජිත ඇණවුම් ප්‍රමාණය</b> සහ අවසන් සැපයුම්කරු. <b>Spare parts only</b> පෙරහන සහ සැපයුම්කරුට යැවීමට <b>Export CSV</b>.</li></ul>', 'all'],

['demo', 'store', 'Demo data (try the system)', 'නිදර්ශන දත්ත (Demo)',
'<p>A full sample shop is available for training and demonstrations. Super admin: <b>Overview → Demo shop → Load demo data</b> (or on the server: <code>php tools/demo.php</code>). <b>Reset demo data</b> deletes all changes and loads it again; you can also show a <b>Try the demo</b> button on the sign-in page.</p>
<p>Logins: shop admin <b>demo / demo123</b> · staff <b>kasun / kasun123</b> · super admin <b>superadmin / super123</b> (change the super admin password on a live server).</p>',
'<p>පුහුණුව සහ පෙන්වීම් සඳහා සම්පූර්ණ නිදර්ශන ආයතනයක් ඇත. Super admin: <b>Overview → Demo shop → Load demo data</b> (හෝ සේවාදායකයේ: <code>php tools/demo.php</code>). <b>Reset demo data</b> මගින් සියලු වෙනස්කම් මකා නැවත පූරණය කරයි; ඇතුල්වීමේ පිටුවේ <b>Try the demo</b> බොත්තමක්ද පෙන්විය හැක.</p>
<p>ඇතුල්වීම්: ආයතන admin <b>demo / demo123</b> · staff <b>kasun / kasun123</b> · super admin <b>superadmin / super123</b> (සජීවී සේවාදායකයක super admin මුරපදය වෙනස් කරන්න).</p>', 'all'],

['customers', 'users', 'Customers', 'ගනුදෙනුකරුවන් (Customers)',
'<p><b>Menu → Customers</b> to add, search or edit customers (name, mobile, address). You can also add a new customer directly inside an invoice with <b>Customer → New</b>. Open a customer to see all their invoices and the outstanding balance.</p>',
'<p>ගනුදෙනුකරුවන් එක් කිරීමට, සෙවීමට හෝ සංස්කරණය කිරීමට <b>මෙනුව → Customers</b> (නම, ජංගම අංකය, ලිපිනය). බිල්පත තුළම <b>Customer → New</b> මගින් නව ගනුදෙනුකරුවෙකු එක් කළ හැක. ගනුදෙනුකරුවෙකු විවෘත කළ විට ඔහුගේ සියලු බිල්පත් සහ හිඟ මුදල පෙනේ.</p>', 'all'],

['invoices', 'file', 'Creating an invoice', 'බිල්පතක් සෑදීම (Invoice)',
'<ol>
<li>Tap the <b>+</b> button (or <b>New Invoice</b>).</li>
<li><b>Customer</b> — tap <b>Select</b> to search an existing customer or <b>New</b> to add one. Leave it empty for a walk-in customer.</li>
<li><b>Add item</b> — pick the item. Its warranties and service plan are added automatically. Choose the <b>serial numbers</b>, change qty, price or discount, and edit / remove warranties or services if needed.</li>
<li><b>Installation</b> — <i>installed on invoice date</i>, <i>another date</i>, or <i>not installed yet</i>. AC services are counted from this date.</li>
<li><b>Add payment</b> — cash, card, bank transfer or cheque (with reference / cheque date). You can add several payments; leave a balance for credit sales.</li>
<li>Add an invoice discount (amount or %) if needed and tap <b>Save</b> or <b>Print</b>.</li>
</ol>
<p>From the invoice page you can <b>Print</b> (or save as PDF), <b>Edit</b>, add more payments, send the bill by <b>SMS</b>, and copy the customer\'s <b>bill link</b>.</p>',
'<ol>
<li><b>+</b> බොත්තම (හෝ <b>New Invoice</b>) ඔබන්න.</li>
<li><b>Customer</b> — පවතින ගනුදෙනුකරුවෙකු සෙවීමට <b>Select</b>, නව අයෙකු සඳහා <b>New</b> ඔබන්න. සාමාන්‍ය (walk-in) ගනුදෙනුකරුවෙකු නම් හිස්ව තබන්න.</li>
<li><b>Add item</b> — භාණ්ඩය තෝරන්න. එහි වගකීම් සහ සේවා සැලැස්ම ස්වයංක්‍රීයව එකතු වේ. <b>Serial අංක</b> තෝරා, ප්‍රමාණය, මිල හෝ වට්ටම වෙනස් කරන්න; අවශ්‍ය නම් වගකීම් / සේවා සංස්කරණය හෝ ඉවත් කරන්න.</li>
<li><b>Installation</b> — <i>බිල්පත් දිනයේ ස්ථාපනය</i>, <i>වෙනත් දිනයක්</i>, හෝ <i>තවම ස්ථාපනය කර නැත</i>. AC සේවා ගණනය වන්නේ මෙම දිනයේ සිටය.</li>
<li><b>Add payment</b> — මුදල් (cash), කාඩ්පත (card), බැංකු මාරු (bank transfer) හෝ චෙක්පත (cheque — යොමු අංකය / චෙක් දිනය සමඟ). ගෙවීම් කිහිපයක් එක් කළ හැක; ණයට විකිණීමේදී ශේෂයක් තබන්න.</li>
<li>අවශ්‍ය නම් බිල්පත් වට්ටමක් (මුදලක් හෝ %) දී <b>Save</b> හෝ <b>Print</b> ඔබන්න.</li>
</ol>
<p>බිල්පත් පිටුවෙන් <b>Print</b> (හෝ PDF ලෙස සුරැකීම), <b>Edit</b>, තවත් ගෙවීම් එක් කිරීම, <b>SMS</b> මගින් බිල්පත යැවීම, සහ ගනුදෙනුකරුගේ <b>බිල්පත් සබැඳිය (bill link)</b> පිටපත් කිරීම කළ හැක.</p>', 'all'],

['quotations', 'quote', 'Quotations', 'මිල ගණන් (Quotations)',
'<p>Create a quotation the same way as an invoice (<b>Quotations → New</b>, or the <b>Quotation</b> tab in the editor). Stock is not reduced. Send it by SMS or print it. When the customer agrees, open it and tap <b>Convert to invoice</b>, then choose serial numbers and add payments.</p>',
'<p>Quotation එකක් බිල්පතක් ලෙසම සාදන්න (<b>Quotations → New</b>, හෝ editor එකේ <b>Quotation</b> tab එක). තොගය අඩු නොවේ. SMS මගින් යවන්න හෝ මුද්‍රණය කරන්න. ගනුදෙනුකරු එකඟ වූ විට එය විවෘත කර <b>Convert to invoice</b> ඔබා, serial අංක තෝරා ගෙවීම් එක් කරන්න.</p>', 'all'],

['doctypes', 'file', 'Invoice & quotation types', 'බිල්පත් සහ මිල ගණන් වර්ග',
'<p>At the top of the editor choose the <b>type</b>. The printed title and the terms change with it:</p>
<ul><li><b>Invoices</b>: <b>Unit + Service</b> (NEW AIR CONDITION INVOICE), <b>Unit Only</b> (AIR CONDITION SUPPLY INVOICE), <b>Service Only</b> (SERVICE INVOICE), <b>Repair</b> (REPAIR INVOICE).</li>
<li><b>Quotations</b>: <b>New AC</b>, <b>Supply Only</b>, <b>Repair</b>, <b>Cleaning / Service</b>. Set <b>Valid for (days)</b>; the print shows the <i>valid until</i> date.</li>
<li>The <b>Terms</b> box is filled automatically (warranty years come from your Warranty types). Change it for one bill if you like — your text is kept.</li>
<li>Lists have type filter chips. A converted quotation becomes the matching invoice type (New AC → Unit + Service, Cleaning → Service Only).</li>
<li>Change titles and default terms in <b>Shop Settings → Invoice &amp; quotation types</b>. Placeholders: <code>{compressor_years}</code> <code>{pcb_years}</code> <code>{unit_years}</code> <code>{validity_days}</code> <code>{shop}</code>.</li></ul>',
'<p>Editor එකේ ඉහළින් <b>වර්ගය (type)</b> තෝරන්න. මුද්‍රිත මාතෘකාව සහ කොන්දේසි ඒ අනුව වෙනස් වේ:</p>
<ul><li><b>බිල්පත්</b>: <b>Unit + Service</b> (NEW AIR CONDITION INVOICE), <b>Unit Only</b> (AIR CONDITION SUPPLY INVOICE), <b>Service Only</b> (SERVICE INVOICE), <b>Repair</b> (REPAIR INVOICE).</li>
<li><b>Quotations</b>: <b>New AC</b>, <b>Supply Only</b>, <b>Repair</b>, <b>Cleaning / Service</b>. <b>Valid for (days)</b> දෙන්න; මුද්‍රණයේ <i>valid until</i> දිනය පෙන්වයි.</li>
<li><b>Terms</b> කොටුව ස්වයංක්‍රීයව පිරේ (වගකීම් අවුරුදු ඔබගේ Warranty types වලින්). අවශ්‍ය නම් එක් බිල්පතකට වෙනස් කරන්න — ඔබ ලියූ දේ රැකේ.</li>
<li>ලැයිස්තු වල වර්ග අනුව පෙරීමේ chips ඇත. Convert කළ quotation එක ගැළපෙන බිල්පත් වර්ගය වේ (New AC → Unit + Service, Cleaning → Service Only).</li>
<li>මාතෘකා සහ පෙරනිමි කොන්දේසි <b>Shop Settings → Invoice &amp; quotation types</b> හි වෙනස් කරන්න. Placeholders: <code>{compressor_years}</code> <code>{pcb_years}</code> <code>{unit_years}</code> <code>{validity_days}</code> <code>{shop}</code>.</li></ul>', 'all'],

['warrquick', 'shield', 'Warranty — 3 quick options + custom', 'වගකීම — ඉක්මන් විකල්ප 3 + Custom',
'<p>In the item window (<b>Add item</b>) under <b>Warranties</b> there are four buttons:</p>
<ul><li><b>Compressor</b>, <b>Unit</b>, <b>PCB / Inverter</b> — tap to add or remove that warranty. The period comes from your Warranty types (default 5, 1 and 2 years) and can be changed in the row below.</li>
<li><b>Custom</b> — add any other warranty name and period.</li></ul>
<p>Warranties set on the item are ticked automatically. Each warranty prints with its <i>valid until</i> date and can be checked under <b>Warranty Check</b>.</p>',
'<p>භාණ්ඩ කවුළුවේ (<b>Add item</b>) <b>Warranties</b> යටතේ බොත්තම් හතරක් ඇත:</p>
<ul><li><b>Compressor</b>, <b>Unit</b>, <b>PCB / Inverter</b> — එම වගකීම එක් කිරීමට හෝ ඉවත් කිරීමට ඔබන්න. කාලය ඔබගේ Warranty types වලින් (පෙරනිමිය අවුරුදු 5, 1 සහ 2) ලැබේ; පහළ පේළියේ වෙනස් කළ හැක.</li>
<li><b>Custom</b> — වෙනත් ඕනෑම වගකීම් නමක් සහ කාලයක් එක් කරන්න.</li></ul>
<p>භාණ්ඩයට සකසා ඇති වගකීම් ස්වයංක්‍රීයව සලකුණු වේ. සෑම වගකීමක්ම <i>valid until</i> දිනය සමඟ මුද්‍රණය වන අතර <b>Warranty Check</b> හි පරීක්ෂා කළ හැක.</p>', 'all'],

['agreements', 'contract', 'Service / maintenance agreements', 'සේවා / නඩත්තු ගිවිසුම් (Agreements)',
'<ol>
<li><b>Menu → Agreements → New agreement</b>. Select the customer (or <b>+ New customer…</b>), the start date and the period (<b>6 months / 1 year / 2 years</b>).</li>
<li><b>AC units &amp; rates</b> — add each unit: model, serial no, location, qty, <b>regular visits / year</b> with the regular rate and <b>chemical visits / year</b> with the chemical rate. Tap <b>From customer\'s purchases</b> to add ACs the customer bought from you in one tap. Unit total = qty × (regular visits × rate + chemical visits × rate); the annual total is shown live.</li>
<li><b>Service visits</b> are spread over the period automatically (chemical visits among them). Change a date or type, add or remove visits, or tap <b>Auto-schedule</b> again.</li>
<li><b>Save</b>. On the agreement page: <b>Print</b> the agreement (schedule, charges, visit plan, terms, declaration and signatures), <b>Create invoice</b> for the annual total, and tap <b>Done</b> on each visit (date, technician, remarks) or the calendar button to move / cancel it.</li>
<li><b>Renew</b> makes the next period with the same units. Agreements past their end date become <b>Expired</b>; ones ending in 30 days show as <b>Expiring</b>.</li>
</ol>
<p>Visits due appear on the <b>Dashboard</b>, the <b>bell</b>, <b>Notifications</b>, the <b>Calendar</b> (purple) and <b>Agreements → Visits this month</b>. The printed title, introduction, terms, declaration and default rates are in <b>Shop Settings → Maintenance agreements</b>.</p>',
'<ol>
<li><b>මෙනුව → Agreements → New agreement</b>. ගනුදෙනුකරු (හෝ <b>+ New customer…</b>), ආරම්භක දිනය සහ කාලය (<b>මාස 6 / අවුරුද්ද / අවුරුදු 2</b>) තෝරන්න.</li>
<li><b>AC units &amp; rates</b> — එක් එක් යන්ත්‍රය එක් කරන්න: model, serial අංකය, ස්ථානය, ප්‍රමාණය, <b>වසරකට සාමාන්‍ය සේවා (regular)</b> ගණන සහ මිල, <b>වසරකට රසායනික සේවා (chemical)</b> ගණන සහ මිල. ගනුදෙනුකරු ඔබෙන් මිලදී ගත් AC එක ස්පර්ශයකින් එක් කිරීමට <b>From customer\'s purchases</b> ඔබන්න. Unit total = ප්‍රමාණය × (regular ගණන × මිල + chemical ගණන × මිල); වාර්ෂික මුළු මුදල එසැණින් පෙන්වයි.</li>
<li><b>Service visits</b> කාලය පුරා ස්වයංක්‍රීයව බෙදේ (chemical සේවා ඒ අතරට). දිනයක් හෝ වර්ගයක් වෙනස් කරන්න, සේවා එක් / ඉවත් කරන්න, නැතහොත් නැවත <b>Auto-schedule</b> ඔබන්න.</li>
<li><b>Save</b>. ගිවිසුම් පිටුවෙන්: ගිවිසුම <b>Print</b> කරන්න (උපකරණ ලැයිස්තුව, ගාස්තු, සේවා සැලැස්ම, කොන්දේසි, ප්‍රකාශය සහ අත්සන්), වාර්ෂික මුදලට <b>Create invoice</b>, සහ එක් එක් සේවාව අවසන් වූ විට <b>Done</b> (දිනය, තාක්ෂණ ශිල්පියා, සටහන්) හෝ දින බොත්තමෙන් වෙනත් දිනයකට ගෙන යාම / අවලංගු කිරීම.</li>
<li><b>Renew</b> මගින් එම යන්ත්‍ර සමඟ ඊළඟ කාලය සාදයි. අවසන් දිනය ඉක්මවූ ගිවිසුම් <b>Expired</b> වේ; දින 30ක් ඇතුළත අවසන් වන ඒවා <b>Expiring</b> ලෙස පෙන්වයි.</li>
</ol>
<p>නියමිත සේවා <b>Dashboard</b>, <b>ඝණ්ටාරය</b>, <b>Notifications</b>, <b>Calendar</b> (දම් පාට) සහ <b>Agreements → Visits this month</b> හි පෙන්වයි. මුද්‍රිත මාතෘකාව, හැඳින්වීම, කොන්දේසි, ප්‍රකාශය සහ පෙරනිමි මිල <b>Shop Settings → Maintenance agreements</b> හි ඇත.</p>', 'all'],

['jobs', 'briefcase', 'Jobs & third-party companies', 'Jobs (වැඩ) සහ තෙවන පාර්ශව සමාගම්',
'<ol>
<li><b>Jobs → New job</b>: enter a title, select the customer (or <b>+ New customer…</b>) and optionally a <b>third-party company</b> (or <b>+ New company…</b>), technician, location and due date.</li>
<li>Add the job items — stock items, spare parts and service items (labour, installation) with quantity and price.</li>
<li>Open the job and tap <b>Create invoice</b> or <b>Create quotation</b>. The same invoice editor opens with the customer and all job items filled in. You can also tap <b>From job</b> inside any new invoice / quotation to add a job’s items.</li>
<li>When the invoice is saved the job becomes <b>Billed</b> and leaves the active job list. A quotation from a job marks it <b>Quoted</b>; converting that quotation to an invoice bills the job.</li>
</ol>
<p><b>Filters:</b> status chips (Active, Open, In progress, Completed, Quoted, Billed, Cancelled, All), third-party company, own jobs only, date range and search (job no, title, customer, mobile, location).</p>
<p>Manage companies in <b>Third-party Companies</b>. Job expenses (e.g. third-party charges) can be added from the job page; the job shows its profit.</p>',
'<ol>
<li><b>Jobs → New job</b>: මාතෘකාව ඇතුළත් කර, ගනුදෙනුකරු තෝරන්න (හෝ <b>+ New customer…</b>), අවශ්‍ය නම් <b>තෙවන පාර්ශව සමාගම</b> (හෝ <b>+ New company…</b>), කාර්මිකයා, ස්ථානය සහ නියමිත දිනය ඇතුළත් කරන්න.</li>
<li>Job එකට භාණ්ඩ එකතු කරන්න — තොග භාණ්ඩ, අමතර කොටස් සහ සේවා (ශ්‍රමය, ස්ථාපනය) ප්‍රමාණය සහ මිල සමඟ.</li>
<li>Job එක විවෘත කර <b>Create invoice</b> හෝ <b>Create quotation</b> ඔබන්න. ගනුදෙනුකරු සහ සියලු භාණ්ඩ සහිතව එකම බිල්පත් සංස්කාරකය විවෘත වේ. ඕනෑම නව බිල්පතක/Quotation එකක ඇති <b>From job</b> බොත්තමෙන්ද Job එකක භාණ්ඩ එකතු කළ හැක.</li>
<li>බිල්පත සුරැකූ විට Job එක <b>Billed</b> වී සක්‍රිය ලැයිස්තුවෙන් ඉවත් වේ. Quotation එකක් සෑදූ විට <b>Quoted</b> වේ; එම Quotation එක බිල්පතක් බවට පත් කළ විට Job එක Billed වේ.</li>
</ol>
<p><b>පෙරහන්:</b> තත්ව බොත්තම් (Active, Open, In progress, Completed, Quoted, Billed, Cancelled, All), තෙවන පාර්ශව සමාගම, තමන්ගේම Jobs, දින පරාසය සහ සෙවීම (Job අංකය, මාතෘකාව, ගනුදෙනුකරු, දුරකථනය, ස්ථානය).</p>
<p>සමාගම් <b>Third-party Companies</b> හි කළමනාකරණය කරන්න. Job පිටුවෙන් Job වියදම් (උදා: තෙවන පාර්ශව ගාස්තු) එකතු කළ හැකි අතර Job ලාභය පෙන්වයි.</p>', 'all'],

['thirdparty', 'building', 'Third-party outstanding & payments', 'තෙවන පාර්ශව හිඟ මුදල් සහ ගෙවීම්',
'<p><b>Menu → Third-party Outstanding</b> lists every company with its billed total, outstanding balance, oldest unpaid invoice and last payment. Invoices belong to a company when they are made from that company\'s job.</p>
<ol>
<li>Tap <b>Receive</b> on a company. Its unpaid invoices are listed with the age in days.</li>
<li>Tick the invoices the company is paying — or <b>Select all</b>.</li>
<li>If the company keeps a <b>deduction</b> (WHT, commission…), choose <b>% of selected</b> or <b>Fixed amount</b> and enter the value and a note. The deduction is shared across the ticked invoices by their balance.</li>
<li>The amount to receive is filled in; change it for a part payment. The table shows, for each invoice, the deduction, the amount paid now and what is left. The money settles the oldest invoice first.</li>
<li>Pick the date, method and cheque / transfer reference and tap <b>Save payment</b>.</li>
</ol>
<p>Each invoice gets its own payment lines (the deduction shows as <b>Deduction</b>, which is not counted as money received). Print the <b>payment receipt</b> in A4 or 80mm from the payment list. Deleting a payment (admin) puts the invoice balances back.</p>',
'<p><b>මෙනුව → Third-party Outstanding</b> හි සෑම සමාගමක්ම, බිල් කළ මුළු මුදල, හිඟ ශේෂය, පැරණිම නොගෙවූ බිල්පත සහ අවසන් ගෙවීම සමඟ පෙන්වයි. සමාගමේ Job එකකින් සෑදූ බිල්පත් එම සමාගමට අයත් වේ.</p>
<ol>
<li>සමාගමක <b>Receive</b> ඔබන්න. නොගෙවූ බිල්පත් දින ගණන සමඟ පෙන්වයි.</li>
<li>සමාගම ගෙවන බිල්පත් ලකුණු කරන්න — හෝ <b>Select all</b>.</li>
<li>සමාගම <b>අඩු කිරීමක්</b> (WHT, කොමිස්…) රඳවා ගන්නේ නම් <b>% of selected</b> හෝ <b>Fixed amount</b> තෝරා අගය සහ සටහනක් ඇතුළත් කරන්න. එය ලකුණු කළ බිල්පත් අතර ශේෂය අනුව බෙදේ.</li>
<li>ලැබිය යුතු මුදල ස්වයංක්‍රීයව පිරේ; කොටස් ගෙවීමක් නම් වෙනස් කරන්න. එක් එක් බිල්පතට අඩු කිරීම, දැන් ගෙවන මුදල සහ ඉතිරිය වගුවේ පෙන්වයි. මුදල පළමුව පැරණිම බිල්පතට යොදයි.</li>
<li>දිනය, ක්‍රමය සහ චෙක්/හුවමාරු අංකය තෝරා <b>Save payment</b> ඔබන්න.</li>
</ol>
<p>සෑම බිල්පතකටම ගෙවීම් පේළි එකතු වේ (අඩු කිරීම <b>Deduction</b> ලෙස පෙන්වන අතර ලැබුණු මුදලක් ලෙස ගණන් නොගනී). ගෙවීම් ලැයිස්තුවෙන් <b>ගෙවීම් රිසිට්පත</b> A4 හෝ 80mm ලෙස මුද්‍රණය කරන්න. ගෙවීමක් මැකූ විට (Admin) බිල්පත් ශේෂ නැවත පෙර තත්වයට පැමිණේ.</p>', 'all'],

['printing', 'file', 'Printing — A4 styles & 80mm receipts', 'මුද්‍රණය — A4 මෝස්තර සහ 80mm රිසිට්පත්',
'<p>Invoices, quotations, job cards, GRNs and payment receipts print in <b>A4</b> or on an <b>80mm</b> (or 58mm) thermal printer. The print page has a bar with <b>← Back</b> (return to the system), the size switch, the style list and <b>Print</b>.</p>
<p><b>Settings → Printing</b>:</p>
<ul>
<li><b>Default size</b> — A4 or 80mm. <b>Print buttons</b> — one button (default size) or show both <b>A4</b> and <b>80mm</b> buttons.</li>
<li><b>Invoice style</b> and <b>Quotation style</b> — <b>Modern</b> (the estimate layout: navy bands, big title, “Prepared for”, total box, “Yours faithfully”), <b>Classic</b> (the earlier layout) or <b>Compact</b> (more lines per page). <b>Other documents</b> — Modern or Compact.</li>
<li>Brand colour, signature label (e.g. Manager), receipt width (80 / 58 mm), receipt footer line, logo on receipt, terms on receipt and item codes.</li>
</ul>',
'<p>බිල්පත්, quotations, Job cards, GRN සහ ගෙවීම් රිසිට්පත් <b>A4</b> හෝ <b>80mm</b> (හෝ 58mm) තාප මුද්‍රකයේ මුද්‍රණය කළ හැක. මුද්‍රණ පිටුවේ <b>← Back</b> (පද්ධතියට ආපසු), ප්‍රමාණය, මෝස්තරය සහ <b>Print</b> බොත්තම් ඇත.</p>
<p><b>Settings → Printing</b>:</p>
<ul>
<li><b>Default size</b> — A4 හෝ 80mm. <b>Print buttons</b> — එක් බොත්තමක් හෝ <b>A4</b> සහ <b>80mm</b> දෙකම පෙන්වීම.</li>
<li><b>Invoice style</b> සහ <b>Quotation style</b> — <b>Modern</b> (Estimate මෝස්තරය: නිල් තීරු, විශාල මාතෘකාව, “Prepared for”, මුළු මුදල් කොටුව, “Yours faithfully”), <b>Classic</b> (පැරණි මෝස්තරය) හෝ <b>Compact</b>. <b>Other documents</b> — Modern හෝ Compact.</li>
<li>වර්ණය, අත්සන් නාමය (උදා: Manager), රිසිට් පළල (80 / 58 mm), රිසිට් පාද පේළිය, රිසිට්හි ලාංඡනය, නියමයන් සහ අයිතම කේත.</li>
</ul>', 'all'],

['calendar', 'calendar', 'Smart calendar', 'ස්මාර්ට් දින දර්ශනය (Calendar)',
'<p><b>Calendar</b> shows on one month view: <span style="color:#1e63c8">●</span> <b>jobs</b> (job date and due date), <span style="color:#16794a">●</span> <b>AC services</b> due and <span style="color:#b26a00">●</span> <b>installations</b>. Overdue days are shaded red.</p>
<ul>
<li>Tap a day to see its agenda with call buttons; tap <b>+ Job</b> to create a job on that day.</li>
<li>Filter Everything / Jobs / AC services / Installations and by technician.</li>
<li>When creating an invoice choose <b>Installation on another date (past or planned)</b> to schedule the installation — it appears on the calendar. <b>Not installed yet</b> invoices are listed under <b>Awaiting installation</b>.</li>
</ul>',
'<p><b>Calendar</b> පිටුවේ එක් මාස දර්ශනයක: <span style="color:#1e63c8">●</span> <b>Jobs</b> (Job දිනය සහ නියමිත දිනය), <span style="color:#16794a">●</span> නියමිත <b>AC සේවා</b> සහ <span style="color:#b26a00">●</span> <b>ස්ථාපන (installations)</b> පෙන්වයි. ප්‍රමාද වූ දින රතු පැහැයෙන් පෙන්වයි.</p>
<ul>
<li>දිනයක් ඔබා එදින කටයුතු ලැයිස්තුව (ඇමතුම් බොත්තම් සමඟ) බලන්න; <b>+ Job</b> මගින් එදිනට Job එකක් සාදන්න.</li>
<li>Everything / Jobs / AC services / Installations සහ කාර්මිකයා අනුව පෙරහන් කරන්න.</li>
<li>බිල්පතක් සෑදීමේදී <b>Installation on another date (past or planned)</b> තෝරා ස්ථාපන දිනය සැලසුම් කරන්න — එය දින දර්ශනයේ පෙන්වයි. <b>Not installed yet</b> බිල්පත් <b>Awaiting installation</b> යටතේ පෙන්වයි.</li>
</ul>', 'all'],

['accounts', 'wallet', 'Accounts, expenses & petty cash', 'ගිණුම්, වියදම් සහ සුළු මුදල් (Petty Cash)',
'<ul>
<li><b>Accounts</b> (summary): for any period — sales, cost of goods sold, gross profit, expenses by category and <b>net profit</b>; collections, GRN purchases and supplier payments; customer receivables, supplier payables, stock value and petty cash in hand.</li>
<li><b>Expenses</b>: add an expense with category, amount, payment method and optionally link it to a <b>job</b> or third-party company. Admin manages categories.</li>
<li><b>Petty cash</b>: <b>Top up</b> to put cash in; <b>Spend from petty cash</b> to record small payments (tea, transport…). The petty cash book shows opening, in, out and running balance. An expense paid by "Petty cash" also reduces the petty cash balance.</li>
<li><b>Cash book</b>: every money movement — sale receipts, supplier payments, expenses and petty cash top-ups — with a running total, filterable by method.</li>
</ul>',
'<ul>
<li><b>Accounts</b> (සාරාංශය): ඕනෑම කාල සීමාවකට — විකුණුම්, විකුණූ භාණ්ඩවල පිරිවැය, දළ ලාභය, ප්‍රවර්ග අනුව වියදම් සහ <b>ශුද්ධ ලාභය</b>; ලැබීම්, GRN මිලදී ගැනීම් සහ සැපයුම්කරුවන්ට ගෙවීම්; ගනුදෙනුකරුවන්ගෙන් ලැබිය යුතු මුදල්, සැපයුම්කරුවන්ට ගෙවිය යුතු මුදල්, තොග වටිනාකම සහ අතේ ඇති සුළු මුදල්.</li>
<li><b>Expenses</b> (වියදම්): ප්‍රවර්ගය, මුදල, ගෙවීමේ ක්‍රමය සමඟ වියදමක් එකතු කර අවශ්‍ය නම් <b>Job</b> එකකට හෝ තෙවන පාර්ශව සමාගමකට සම්බන්ධ කරන්න. ප්‍රවර්ග Admin විසින් කළමනාකරණය කරයි.</li>
<li><b>Petty cash</b> (සුළු මුදල්): <b>Top up</b> මගින් මුදල් දමන්න; <b>Spend from petty cash</b> මගින් කුඩා ගෙවීම් (තේ, ප්‍රවාහන…) සටහන් කරන්න. ආරම්භක ශේෂය, ලැබීම්, වියදම් සහ ශේෂය පොතේ පෙන්වයි. "Petty cash" ලෙස ගෙවූ වියදම්ද සුළු මුදල් ශේෂයෙන් අඩු වේ.</li>
<li><b>Cash book</b> (මුදල් පොත): සියලු මුදල් චලන — විකුණුම් ලැබීම්, සැපයුම්කරු ගෙවීම්, වියදම් සහ petty cash top-ups — ධාවන එකතුව සමඟ, ගෙවීමේ ක්‍රමය අනුව පෙරහන් කළ හැක.</li>
</ul>', 'all'],

['services', 'wrench', 'AC services & reminders', 'AC සේවා සහ මතක් කිරීම්',
'<p><b>Services</b> (bottom bar) lists every scheduled AC service:</p>
<ul>
<li><b>Due now / Overdue / Today / Upcoming</b> — tap a tab to filter.</li>
<li><b>Waiting for installation</b> — sold ACs without an installation date. Set the date and the service schedule starts.</li>
<li>Tap the <b>SMS</b> button to remind a customer, or select several and send reminders in bulk.</li>
<li>Open a service to <b>mark it done</b> (date, technician, notes) or change the due date.</li>
<li><b>Add service</b> creates a manual service visit for any customer.</li>
</ul>
<p>The bell <b>🔔</b> shows services due, open claims and warranties expiring within 30 days.</p>',
'<p><b>Services</b> (පහළ තීරුව) හි සැලසුම් කළ සියලු AC සේවා පෙන්වයි:</p>
<ul>
<li><b>Due now / Overdue / Today / Upcoming</b> — පෙරීමට tab එකක් ඔබන්න (දැන් කළ යුතු / කල් ඉකුත් / අද / ඉදිරි).</li>
<li><b>Waiting for installation</b> — ස්ථාපන දිනයක් නොමැති විකුණූ AC. දිනය ඇතුළත් කළ විට සේවා කාලසටහන ආරම්භ වේ.</li>
<li>ගනුදෙනුකරුට මතක් කිරීමට <b>SMS</b> බොත්තම ඔබන්න, හෝ කිහිපයක් තෝරා එකවර යවන්න.</li>
<li>සේවාවක් විවෘත කර <b>සම්පූර්ණ කළ බව (mark done)</b> සටහන් කරන්න (දිනය, කාර්මිකයා, සටහන්) හෝ නියමිත දිනය වෙනස් කරන්න.</li>
<li><b>Add service</b> මගින් ඕනෑම ගනුදෙනුකරුවෙකුට අතින් සේවාවක් එක් කළ හැක.</li>
</ul>
<p>සීනුව <b>🔔</b> මගින් නියමිත සේවා, විවෘත වගකීම් ප්‍රකාශ සහ දින 30 ක් ඇතුළත කල් ඉකුත් වන වගකීම් පෙන්වයි.</p>', 'all'],

['claims', 'alert', 'Warranty claims & check', 'වගකීම් ප්‍රකාශ සහ පරීක්ෂාව',
'<p><b>Warranty Check</b> — search by <b>serial number</b>, <b>invoice number</b> or <b>mobile number</b> to see whether the warranty is still valid and when it expires.</p>
<p><b>Warranty Claims → Add</b> — record the faulty unit and the issue. Change the status (<i>Open → In progress → Resolved / Rejected</i>) as you work on it; the customer can be informed by SMS at each step.</p>',
'<p><b>Warranty Check</b> — <b>serial අංකය</b>, <b>බිල්පත් අංකය</b> හෝ <b>ජංගම අංකය</b> මගින් සොයා වගකීම තවමත් වලංගුද, කවදා කල් ඉකුත් වේද යන්න බලන්න.</p>
<p><b>Warranty Claims → Add</b> — දෝෂ සහිත භාණ්ඩය සහ ගැටලුව සටහන් කරන්න. වැඩ කරන විට තත්ත්වය වෙනස් කරන්න (<i>Open → In progress → Resolved / Rejected</i>); සෑම පියවරකදීම SMS මගින් ගනුදෙනුකරුට දැනුම් දිය හැක.</p>', 'all'],

['reports', 'chart', 'Reports', 'වාර්තා (Reports)',
'<p><b>Menu → Reports</b>. Choose a date range (Today, This month, Last month, This year or your own dates):</p>
<ul>
<li><b>Invoice report</b> — all invoices with totals.</li>
<li><b>Profit report</b> — profit by invoice or by item (admin).</li>
<li><b>Payments</b> — money received by method.</li>
<li><b>Outstanding</b> — customers who still owe money.</li>
<li><b>Stock value</b> — stock quantity × cost (admin).</li>
</ul>
<p>Use <b>Export CSV</b> to open the report in Excel.</p>',
'<p><b>මෙනුව → Reports</b>. දින පරාසයක් තෝරන්න (අද, මේ මාසය, පසුගිය මාසය, මේ වසර හෝ ඔබේම දින):</p>
<ul>
<li><b>Invoice report</b> — මුළු එකතු සමඟ සියලු බිල්පත්.</li>
<li><b>Profit report</b> — බිල්පත අනුව හෝ භාණ්ඩය අනුව ලාභය (admin).</li>
<li><b>Payments</b> — ගෙවීම් ක්‍රමය අනුව ලැබුණු මුදල්.</li>
<li><b>Outstanding</b> — තවමත් මුදල් ගෙවිය යුතු ගනුදෙනුකරුවන්.</li>
<li><b>Stock value</b> — තොග ප්‍රමාණය × පිරිවැය (admin).</li>
</ul>
<p>Excel හි විවෘත කිරීමට <b>Export CSV</b> භාවිතා කරන්න.</p>', 'all'],

['sms', 'sms', 'SMS settings', 'SMS සැකසුම්',
'<p><b>Menu → SMS Settings</b> (admin). Choose your gateway — <b>Dialog eSMS</b> (URL message key, or username &amp; password), Notify.lk, Text.lk or a custom HTTP gateway — enter the details, tick <b>Enable SMS</b> and send a <b>test SMS</b>.</p>
<ul>
<li>Edit the message <b>templates</b> for invoices, quotations, service reminders and claims. Words in {braces} such as <code>{customer}</code>, <code>{total}</code>, <code>{link}</code> are filled in automatically.</li>
<li>Set <b>Public web address</b> (e.g. <code>https://yourdomain.lk</code>) so bill links in SMS open for customers.</li>
</ul>',
'<p><b>මෙනුව → SMS Settings</b> (admin). ඔබගේ SMS සේවාව තෝරන්න — <b>Dialog eSMS</b> (URL message key හෝ username සහ මුරපදය), Notify.lk, Text.lk හෝ වෙනත් HTTP gateway — විස්තර ඇතුළත් කර <b>Enable SMS</b> තෝරා <b>පරීක්ෂණ SMS</b> එකක් යවන්න.</p>
<ul>
<li>බිල්පත්, quotations, සේවා මතක් කිරීම් සහ වගකීම් ප්‍රකාශ සඳහා පණිවිඩ <b>සැකිලි (templates)</b> සංස්කරණය කරන්න. <code>{customer}</code>, <code>{total}</code>, <code>{link}</code> වැනි {වරහන්} තුළ ඇති වචන ස්වයංක්‍රීයව පිරවේ.</li>
<li>SMS හි ඇති බිල්පත් සබැඳි ගනුදෙනුකරුවන්ට විවෘත වීමට <b>Public web address</b> (උදා: <code>https://yourdomain.lk</code>) ඇතුළත් කරන්න.</li>
</ul>', 'admin'],

['subscription', 'card', 'Trial & subscription', 'අත්හදා බැලීම සහ දායකත්වය',
'<p>Your free trial length is shown in the strip at the top and on <b>Menu → Subscription</b>. To continue after the trial, contact us using the WhatsApp / call / e-mail buttons on that page. When the trial or subscription ends, the system shows a renewal page — <b>your data is kept safe</b> and everything opens again as soon as the account is renewed.</p>',
'<p>ඔබගේ නොමිලේ අත්හදා බැලීමේ ඉතිරි දින ගණන ඉහළ තීරුවේ සහ <b>මෙනුව → Subscription</b> හි පෙන්වයි. අත්හදා බැලීමෙන් පසුවත් දිගටම භාවිතා කිරීමට, එම පිටුවේ ඇති WhatsApp / ඇමතුම් / ඊ-මේල් බොත්තම් මගින් අප අමතන්න. කාලය අවසන් වූ විට අලුත් කිරීමේ පිටුවක් පෙන්වයි — <b>ඔබගේ දත්ත ආරක්ෂිතව පවතී</b>, ගිණුම අලුත් කළ විගස සියල්ල නැවත විවෘත වේ.</p>', 'all'],

['super', 'crown', 'Super admin guide', 'Super Admin මාර්ගෝපදේශය',
'<ul>
<li><b>Overview</b> — number of shops, on trial, paid, expired / suspended, and shops expiring in 7 days.</li>
<li><b>Shops</b> — search and filter all shops. Tap <b>Manage</b> to open one.</li>
<li><b>Trial days</b> — change the number and save: expiry = registration date + days. Or set an <b>expiry date</b> directly, or <b>Never expires</b>.</li>
<li><b>Add / remove days</b> — +7, +14, +30, +90 days, +1 year, or any number (use a minus number to remove days). Tick <b>Also mark as paid</b> to make it Active.</li>
<li><b>Suspend / Reactivate</b> a shop. <b>Open shop</b> to work inside it as its admin, then tap <b>Back to Super Admin</b>.</li>
<li>Reset a shop user\'s password, disable users, set <b>Max users</b>, or delete a shop (type its ID to confirm).</li>
<li><b>Platform Settings</b> — default trial days for new shops, allow / stop registration, support mobile and e-mail, and the message shown when a trial ends.</li>
</ul>',
'<ul>
<li><b>Overview</b> — ආයතන ගණන, අත්හදා බැලීමේ, ගෙවූ, කල් ඉකුත් / අත්හිටවූ ආයතන, සහ දින 7 ක් ඇතුළත කල් ඉකුත් වන ආයතන.</li>
<li><b>Shops</b> — සියලු ආයතන සොයන්න සහ පෙරන්න. එකක් විවෘත කිරීමට <b>Manage</b> ඔබන්න.</li>
<li><b>Trial days</b> — දින ගණන වෙනස් කර සුරකින්න: කල් ඉකුත් දිනය = ලියාපදිංචි දිනය + දින. නැතහොත් <b>කල් ඉකුත් දිනය (expiry date)</b> සෘජුවම දෙන්න, හෝ <b>Never expires</b> තෝරන්න.</li>
<li><b>Add / remove days</b> — දින +7, +14, +30, +90, +අවුරුද්ද, හෝ ඕනෑම සංඛ්‍යාවක් (දින අඩු කිරීමට සෘණ අංකයක්). Active කිරීමට <b>Also mark as paid</b> තෝරන්න.</li>
<li>ආයතනයක් <b>අත්හිටුවීම (Suspend) / නැවත සක්‍රීය කිරීම</b>. ආයතනය තුළ එහි admin ලෙස වැඩ කිරීමට <b>Open shop</b>, ආපසු පැමිණීමට <b>Back to Super Admin</b>.</li>
<li>ආයතන පරිශීලකයෙකුගේ මුරපදය යළි සැකසීම, පරිශීලකයින් අක්‍රීය කිරීම, <b>Max users</b> සීමාව, හෝ ආයතනයක් මකා දැමීම (තහවුරු කිරීමට එහි ID එක ටයිප් කරන්න).</li>
<li><b>Platform Settings</b> — නව ආයතන සඳහා අත්හදා බැලීමේ දින, ලියාපදිංචිය සක්‍රීය / අක්‍රීය කිරීම, සහාය දුරකථන අංකය සහ ඊ-මේල්, සහ කාලය අවසන් වූ විට පෙන්වන පණිවිඩය.</li>
</ul>', 'super'],

['sysupdate', 'download', 'System update (upload a zip)', 'පද්ධතිය යාවත්කාලීන කිරීම (zip)',
'<ol><li>Super admin: <b>System Update</b>. Check the installed version and that the folders are <b>Writable</b>.</li>
<li>Choose (or drag in) the new <b>.zip</b> and tap <b>Install update</b>. Leave <b>Also back up the whole database</b> ticked.</li>
<li>The current files (and database) are backed up first, the new files are copied and every shop database is upgraded. <b>config.php</b>, <b>uploads</b> and <b>backups</b> are never changed.</li>
<li>A wrong zip or an older version is refused. To roll back, install a <i>files-…zip</i> backup with <b>Allow installing an older version</b>.</li></ol>
<p class="tip">If the zip is too big for the server, ask your host to raise <code>upload_max_filesize</code> / <code>post_max_size</code> (the package includes <code>.user.ini</code> with 64 MB), or use the smaller <i>update</i> zip.</p>',
'<ol><li>Super admin: <b>System Update</b>. ස්ථාපිත අනුවාදය සහ ෆෝල්ඩර <b>Writable</b> දැයි බලන්න.</li>
<li>නව <b>.zip</b> ගොනුව තෝරන්න (හෝ ඇදගෙන එන්න) සහ <b>Install update</b> ඔබන්න. <b>Also back up the whole database</b> සලකුණු කර තබන්න.</li>
<li>පළමුව වත්මන් ගොනු (සහ දත්ත සමුදාය) backup වේ, පසුව නව ගොනු පිටපත් වී සියලු ආයතන දත්ත සමුදායන් යාවත්කාලීන වේ. <b>config.php</b>, <b>uploads</b> සහ <b>backups</b> කිසිවිටෙක වෙනස් නොවේ.</li>
<li>වැරදි zip එකක් හෝ පැරණි අනුවාදයක් ප්‍රතික්ෂේප වේ. ආපසු යාමට <i>files-…zip</i> backup එක <b>Allow installing an older version</b> සමඟ ස්ථාපනය කරන්න.</li></ol>
<p class="tip">Zip එක සේවාදායකයට විශාල නම්, <code>upload_max_filesize</code> / <code>post_max_size</code> වැඩි කරන්නට host ගෙන් ඉල්ලන්න (පැකේජයේ 64 MB සහිත <code>.user.ini</code> ඇත), නැතහොත් කුඩා <i>update</i> zip එක භාවිත කරන්න.</p>', 'super'],


['faq', 'help', 'Questions & answers', 'නිතර අසන ප්‍රශ්න',
'<p><b>I forgot my password.</b> Ask your shop admin to set a new one in <b>Users</b>. Shop owners can contact us.</p>
<p><b>I can\'t see Settings or the Profit report.</b> Those are for <b>admin</b> users only.</p>
<p><b>Can another shop see my data?</b> No. Every shop\'s data is stored separately and only your users can open it.</p>
<p><b>A bill link in SMS does not open.</b> Set the <b>Public web address</b> in SMS Settings.</p>
<p><b>The trial ended — is my data lost?</b> No. It is kept and opens again when the account is renewed.</p>',
'<p><b>මගේ මුරපදය අමතක වුණා.</b> ඔබගේ ආයතනයේ admin ගෙන් <b>Users</b> හි නව මුරපදයක් දෙන ලෙස ඉල්ලන්න. ආයතන හිමිකරුවන්ට අපව ඇමතිය හැක.</p>
<p><b>මට Settings හෝ Profit report පෙනෙන්නේ නැහැ.</b> ඒවා <b>admin</b> පරිශීලකයින්ට පමණි.</p>
<p><b>වෙනත් ආයතනයකට මගේ දත්ත පෙනේද?</b> නැත. සෑම ආයතනයකම දත්ත වෙන වෙනම ගබඩා වන අතර ඔබගේ පරිශීලකයින්ට පමණක් ඒවා විවෘත කළ හැක.</p>
<p><b>SMS හි ඇති බිල්පත් සබැඳිය විවෘත නොවේ.</b> SMS Settings හි <b>Public web address</b> ඇතුළත් කරන්න.</p>
<p><b>අත්හදා බැලීමේ කාලය අවසන් වුණා — මගේ දත්ත නැති වුණාද?</b> නැත. දත්ත ආරක්ෂිතව පවතින අතර ගිණුම අලුත් කළ විට නැවත විවෘත වේ.</p>', 'all'],
];

// show the super admin part to the super admin only; hide admin-only parts from staff
$S = array_values(array_filter($S, function ($s) {
    if ($s[6] === 'super') return is_super();
    if (is_super()) return in_array($s[0], ['app', 'subscription', 'faq'], true);
    if ($s[6] === 'admin') return !user() || is_admin();
    return true;
}));

ob_start(); ?>
<div class="manual">
  <div class="man-top">
    <div class="lang-switch" role="group" aria-label="Language">
      <button type="button" data-set-lang="si">සිංහල</button><button type="button" data-set-lang="en">English</button>
    </div>
    <p class="muted mb0"><span lang="si"><?= e($pname) ?> පරිශීලක අත්පොත</span><span lang="en"><?= e($pname) ?> user manual</span></p>
  </div>
  <input type="search" class="man-search" placeholder="Search / සොයන්න…" data-man-search>
  <nav class="man-toc">
    <?php foreach ($S as [$id, $ic, $en, $si]): ?>
      <a href="#m-<?= $id ?>"><?= icon($ic, 18) ?><span lang="si"><?= e($si) ?></span><span lang="en"><?= e($en) ?></span></a>
    <?php endforeach; ?>
  </nav>
  <?php foreach ($S as $i => [$id, $ic, $en, $si, $enH, $siH]): ?>
    <details class="card man-sec" id="m-<?= $id ?>" <?= $i === 0 ? 'open' : '' ?>>
      <summary class="card-h"><span class="dot-ic blue"><?= icon($ic, 18) ?></span><h2><span lang="si"><?= e($si) ?></span><span lang="en"><?= e($en) ?></span></h2><?= icon('arrow-left', 18) ?></summary>
      <div class="card-b"><div lang="si"><?= $siH ?></div><div lang="en"><?= $enH ?></div></div>
    </details>
  <?php endforeach; ?>
  <p class="tc muted"><span lang="si">තවත් උදව් අවශ්‍යද?</span><span lang="en">Need more help?</span>
    <?php if (platform_setting('support_mobile')): ?> · <a href="tel:<?= e(platform_setting('support_mobile')) ?>"><?= e(platform_setting('support_mobile')) ?></a><?php endif; ?>
    <?php if (platform_setting('support_email')): ?> · <a href="mailto:<?= e(platform_setting('support_email')) ?>"><?= e(platform_setting('support_email')) ?></a><?php endif; ?>
    · <a href="https://ecodes.lk" target="_blank" rel="noopener">ecodes.lk</a></p>
</div>
<?php
$body = ob_get_clean();

if (user()) {
    layout_start('User Manual', 'manual');
    echo $body;
    layout_end('manual');
    return;
}
// not signed in: simple page with a back link to sign in
?>
<!doctype html>
<html lang="si">
<head><?php app_head('User Manual'); ?></head>
<body class="public-man">
<header class="topbar"><a class="icon-btn" href="<?= e(url('login')) ?>" aria-label="Back"><?= icon('arrow-left') ?></a><h1><span lang="si">පරිශීලක අත්පොත</span><span lang="en">User Manual</span></h1></header>
<div class="content" style="max-width:860px"><?= $body ?><?= powered_by() ?></div>
<script src="<?= asset('assets/app.js') ?>"></script>
</body>
</html>
