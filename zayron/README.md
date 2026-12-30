# ZAYRON LK – වෙබ් අඩවි ආරක්ෂක සේවාව

ZAYRON යනු PHP සහ MySQL වලින් සෑදූ, පාරිභෝගිකයන් බොහෝ දෙනෙකුට එකවර භාවිතා කළ හැකි (SaaS) ආරක්ෂක dashboard එකකි.
පාරිභෝගිකයා ලියාපදිංචි වී, තම වෙබ් අඩවිය එකතු කර, එය තමාගේ බව **තහවුරු කර (verify)**, කුඩා connector එකක් upload කරයි.
එතැන් සිට ප්‍රහාර, ස්පෑම්, වයිරස් සහ හානිකර robots නවත්වා, සියල්ල dashboard එකේ පෙන්වයි.

| කොටස | කරන දේ |
|---|---|
| ප්‍රහාර | SQL injection, XSS, path traversal, command injection, web shell uploads, මුරපද අනුමාන කිරීම්, අධික ඉල්ලීම් |
| IP | නැවත නැවත ප්‍රහාර කරන IP ස්වයංක්‍රීයව අවහිර වේ; IP හෝ පරාස අතින් අවහිර කිරීම / ඉඩ දීම |
| AI site පරීක්ෂාව | Site එක පිටතින් පරීක්ෂා කර, හැදිය යුතු දේ පිළිවෙළට කියා දෙයි |
| AI ප්‍රහාර විශ්ලේෂණය | සිදුවීම් කියවා ප්‍රහාරකයන් හඳුනාගෙන අවහිර කිරීම් යෝජනා කරයි (තීරණය ඔබේ) |
| Robot පරීක්ෂාව | "මම robot කෙනෙක් නොවේ", ව්‍යාජ Googlebot, AI crawlers, "Under attack" mode |
| ගොනු | Web shells සහ වෙනස් වූ ගොනු සොයයි |
| Badge | Site එකේ පැත්තේ "Secured by ZAYRON" logo එක; click කළ විට එම site එකේ ආරක්ෂක පිටුව |

## 1. ZAYRON install කිරීම (ඔබේ server එකේ, එක වරක්)

අවශ්‍ය: PHP 8.1+ (`pdo_mysql`, `curl`, `mbstring`, `zip`, `openssl`), MySQL 5.7+ හෝ MariaDB, Composer, HTTPS.

1. මෙම folder එක server එකට upload කර, එය තුළ `composer install --no-dev` ධාවනය කරන්න. (Hosting එකේ Composer නැත්නම් ඔබේ පරිගණකයේ එය කර `vendor` folder එකත් upload කරන්න.)
2. හිස් MySQL database එකක් සාදන්න.
3. `config.sample.php` ගොනුව `config.php` ලෙස rename (හෝ copy) කර පුරවන්න. `base_url` ට folder එකත් ඇතුළත් කරන්න, උදා: `https://ඔබේ-domain/zayron`. `app_secret` සහ `setup_key` සඳහා අහඹු වචන දෙකක්: `php -r "echo bin2hex(random_bytes(32));"`
4. Browser එකෙන් `https://ඔබේ-domain/install.php` විවෘත කර admin ගිණුම සාදන්න. ඉන්පසු **install.php මකන්න**.
5. Cron job එක (AI පරීක්ෂාව, සතිපතා site පරීක්ෂාව, පිරිසිදු කිරීම):

       */5 * * * * php /home/USER/zayron/cron.php

`app_secret` පසුව වෙනස් කළොත් සියලු connectors නවතී; එය ආරක්ෂිතව තබා ගන්න.

### AI සක්‍රිය කිරීම

`config.php` හි `ai_api_key` ට https://platform.claude.com වෙතින් ගත් key එකක් දමන්න. AI භාවිතයට **Anthropic ගාස්තු** අය වේ;
`plans` හි `ai` අගයෙන් දිනකට වාර්තා ගණන සීමා වේ. භාවිතා කරන model එකට Anthropic සමාගම දත්ත දින 30ක් තබා ගනී.
Key එක නැතිවත් AI හැර අන් සියල්ල ක්‍රියා කරයි.

### Nginx

Nginx `.htaccess` කියවන්නේ නැත. PHP location එකට **පෙර** මෙය දමන්න:

    location ~ ^/(app|vendor|tests|connector)/ { deny all; }
    location ~ ^/(config(\.sample)?\.php|cron\.php|schema\.sql|composer\.(json|lock)|README\.md|\.) { deny all; }

පාරිභෝගික site එකේ: `location ~ ^/zayron/ { deny all; }`

### System එක update කිරීම (zip ගොනුවකින්)

Admin ලෙස ඇතුල් වී **System update** පිටුවට ගොස්, අලුත් `zayron.zip` එක තෝරා, ඔබේ මුරපදය දී "දැන් update කරන්න" ඔබන්න.
`config.php`, database දත්ත සහ `install.php` වෙනස් නොවේ. පැරණි ගොනු `app/storage` හි backup වේ (අවසන් 3); එම පිටුවෙන්ම පැරණි version එකට යා හැක.
Database එකේ backup එකක් මෙයින් සෑදෙන්නේ **නැත**. මෙම පිටුව අවශ්‍ය නැත්නම් `config.php` හි `'allow_updates' => false` දමන්න.

## 2. වෙබ් අඩවියක් ආරක්ෂා කිරීම

1. ලියාපදිංචි වී domain එක එකතු කරන්න.
2. Meta tag, ගොනුවක් හෝ DNS TXT record එකකින් තහවුරු කරන්න. (එය පසුවත් තබන්න; දිනපතා නැවත පරීක්ෂා වේ. දින 3ක් නොමැති වුවහොත් ආරක්ෂාව නවතී.)
3. Connector එක download කර `zayron` folder එක `public_html` ට දමන්න. PHP 7.4+ අවශ්‍යයි.
4. `index.php` හි පළමු පේළිය: `<?php require_once __DIR__ . '/zayron/agent.php'; ?>`
   WordPress වැනි site සඳහා `.user.ini` හි: `auto_prepend_file = /home/USER/public_html/zayron/agent.php`
5. පළමු දින කිහිපය "සටහන් කිරීම පමණයි" mode එකේ තබා, වැරදීමකින් අවහිර වන දේ ඇත්දැයි බලා, පසුව අවහිර කිරීම සක්‍රිය කරන්න.

**විශේෂ (admin ට පමණයි):** තහවුරු කිරීමකින් තොරව site එකතු කළ හැක. "මගේ වෙබ් අඩවි" හි "විශේෂ" කොටුව ලකුණු කරන්න, නැතහොත් "පාරිභෝගිකයන්" පිටුවෙන් පාරිභෝගිකයෙකුගේ site එකක් අනුමත කරන්න.
එවැනි site වල ප්‍රසිද්ධ පිටුවේ "හිමිකරු තහවුරු කර ඇත" වෙනුවට "ZAYRON කණ්ඩායම විසින් අනුමත කර ඇත" ලෙස පෙන්වයි.

Robot පරීක්ෂාව, ස්පෑම් පරීක්ෂාව සහ badge code එක dashboard එකේ "Robot ආරක්ෂාව" සහ "ආරක්ෂක badge එක" පිටුවල ඇත.
ඔබේම login පිටුවක මුරපදය වැරදි වූ විට `zayron_login_failed()` call කරන්න.

ZAYRON server එක නැවතුණත් පාරිභෝගික site දිගටම වැඩ කරයි; අවසන් වරට ලැබුණු නීති අනුව ආරක්ෂාවද පවතී.

## සීමාවන්

- Connector එක **PHP site** සඳහා පමණි. වෙනත් site වලට site පරීක්ෂාව සහ badge එක පමණක් භාවිතා කළ හැක.
- විශාල DDoS ප්‍රහාර PHP වලින් නැවැත්විය නොහැක. Cloudflare වැනි සේවාවක් ඉදිරියෙන් තබන්න.
- කිසිදු ආරක්ෂක පද්ධතියක් 100% නොවේ. Backups සහ updates දිගටම කරන්න.
- Payments (ගෙවීම්) සහ email තහවුරු කිරීම මෙහි නැත. Admin "පාරිභෝගිකයන්" පිටුවෙන් plan එක වෙනස් කරයි.
- "අපැහැදිලි ඉල්ලීම් AI මගින්" සක්‍රිය කළොත් අමුත්තන් type කළ දේවල කොටස් Anthropic වෙත යයි (emails සහ දිගු අංක ඉවත් කර). Privacy policy එකේ සඳහන් කරන්න.

## Tests

    php tests/unit.php
    DB_NAME=empty_test_db DB_USER=.. DB_PASS=.. node tests/e2e.js
