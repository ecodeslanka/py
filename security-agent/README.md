# 🛡️ Security Agent – වෙබ් අඩවි ආරක්ෂක නියෝජිතයා

## හැඳින්වීම

මෙය **ඕනෑම වෙබ් අඩවියකට** එකතු කළ හැකි පොදු ආරක්ෂක පද්ධතියකි (PHP + MySQL).
ඔබේ site එකට එන සෑම ඉල්ලීමක්ම (request) පරීක්ෂා කර, ප්‍රහාර නවත්වා, නැවත නැවත ප්‍රහාර එල්ල කරන
IP ලිපින ස්වයංක්‍රීයව අවහිර කරයි. සියල්ල සිංහල හෝ English dashboard එකකින් බලා කළමනාකරණය කළ හැක.

| ආරක්ෂාව | කරන දේ |
|---|---|
| ප්‍රහාර | SQL injection, XSS, command / code injection, රහස් ගොනු කියවීමේ උත්සාහ නවත්වයි |
| ස්පෑම් | Honeypot, form token, links, spam වචන, නැවත නැවත එන පණිවිඩ හඳුනා ගනී |
| වයිරස් | Upload වන ගොනු සහ site එකේ ගොනු පරීක්ෂා කරයි (web shells; ClamAV ඇත්නම් වයිරස් ද) |
| ගොනු වෙනස්වීම් | අලුත්, වෙනස් වූ, මැකුණු ගොනු පෙන්වයි; සැක සහිත ගොනු හුදකලා (quarantine) කළ හැක |
| IP අවහිර කිරීම | ස්වයංක්‍රීය සහ අතින්; IPv4, IPv6 සහ පරාස (ranges); ඉඩ දෙන ලැයිස්තුව |
| Brute force / flood | මුරපද අනුමාන කිරීම සහ අධික ඉල්ලීම් සීමා කරයි |

## අවශ්‍ය දේ

PHP 7.4+ (`pdo_mysql`), MySQL 5.7+ හෝ MariaDB 10.3+. cPanel වැනි shared hosting වල ද වැඩ කරයි.

## ස්ථාපනය

1. `security-agent` folder එක ඔබේ site එකේ ප්‍රධාන folder එකට (`public_html`) upload කරන්න.
2. Hosting panel එකෙන් හිස් MySQL database එකක් සහ user කෙනෙක් සාදන්න.
3. `config.sample.php` එක `config.php` ලෙස copy කර database විස්තර, `setup_key` සහ `secret` පුරවන්න.
   අහඹු අගයක් සාදා ගැනීමට:

   ```bash
   php -r "echo bin2hex(random_bytes(32)), PHP_EOL;"
   ```

4. Browser එකෙන් `https://ඔබේ-site/security-agent/install.php` විවෘත කර admin ගිණුම සාදන්න.
5. **`install.php` මකා දමන්න.**
6. පහත ක්‍රමයකින් agent එක site එකට සම්බන්ධ කරන්න.
7. Dashboard: `https://ඔබේ-site/security-agent/admin/`

### සම්බන්ධ කිරීම

**PHP site එකක්** – `index.php` (හෝ පොදු header ගොනුවේ) පළමු පේළිය ලෙස:

```php
<?php require_once __DIR__ . '/security-agent/agent.php';
```

**WordPress, Laravel හෝ PHP ගොනු ගොඩක් ඇති site** – site folder එකේ `.user.ini` ගොනුවකට
(සම්පූර්ණ path එක ලියන්න; ක්‍රියාත්මක වීමට විනාඩි 5ක් පමණ යයි):

```ini
auto_prepend_file = /home/USER/public_html/security-agent/agent.php
```

**Python, Node.js වැනි වෙනත් භාෂා** – `config.php` හි `api_token` (අකුරු 32+) සකසා, සෑම request එකකදීම `api.php` ගෙන් අසන්න:

```python
r = requests.post("https://example.com/security-agent/api.php",
    headers={"X-Agent-Token": TOKEN}, timeout=2,
    json={"ip": visitor_ip, "method": "POST", "uri": "/contact?x=1",
          "user_agent": user_agent, "fields": {"message": "..."}}).json()
if r["action"] == "block":
    abort(r["status"])
```

API එක upload වන ගොනු සහ cookies පරීක්ෂා නොකරයි.

### Forms සඳහා ස්පෑම් ආරක්ෂාව

```php
<form method="post"><?= sa_form_fields() ?> ... </form>

<?php if (sa_is_spam()) { exit('Spam'); } ?>
```

### Login ආරක්ෂාව

මුරපදය වැරදුණු විට `sa_login_failed();` අමතන්න. ඔබේ login ලිපිනය `login_paths` එකට ද එකතු කරන්න.

### දිනපතා ගොනු පරීක්ෂාව (cron job)

```bash
0 3 * * * php /home/USER/public_html/security-agent/cron.php
```

පළමු පරීක්ෂාවෙන් පවතින ගොනු මතක තබා ගනී; ඊළඟ ඒවායින් වෙනස්කම් පෙන්වයි. `alert_email` සැකසුවහොත් email එකක් ලැබේ.

## වැදගත් කරුණු

- **මුලින් `'mode' => 'monitor'` ලෙස දින කිහිපයක් තබන්න.** හොඳ පරිශීලකයන් වැරදීමකින් හසු නොවන බව තහවුරු වූ පසු `block` කරන්න.
- Admin editor (HTML ලියන තැන්) අවහිර වුවහොත් `exclude_paths` (උදා: `/wp-admin/`) හෝ `exclude_fields` භාවිතා කරන්න. Path එක site එකේ මුල සිටම ලියන්න.
- Cloudflare ස්වයංක්‍රීයව හඳුනා ගනී. වෙනත් proxy / load balancer එකක් ඇත්නම් `trusted_proxies` සකසන්න.
- Database එක නැවතුණොත් site එක දිගටම වැඩ කරයි, නමුත් **ආරක්ෂාව නැත**; PHP error log එකේ සටහන් වේ.
- ඔබම අවහිර වුවහොත් dashboard එක තවමත් විවෘත කළ හැක. නැතහොත්:

  ```bash
  php cron.php unblock 203.0.113.5
  ```

- **nginx** `.htaccess` කියවන්නේ නැත. මෙය එකතු කරන්න:

  ```nginx
  location ~ /security-agent/(src|storage|tests)/ { deny all; }
  ```

## සීමාවන්

කිසිදු මෙවලමකින් 100% ආරක්ෂාවක් ලැබෙන්නේ නැත. මෙය අමතර ආරක්ෂක ස්තරයක් පමණි:

- PHP හරහා නොයන ගොනු (images, static HTML) සඳහා ඉල්ලීම් පරීක්ෂා නොවේ.
- විශාල DDoS ප්‍රහාර PHP වලින් නවත්වන්න බැහැ; Cloudflare වැනි සේවාවක් භාවිතා කරන්න.
- සම්පූර්ණ වයිරස් පරීක්ෂාවට server එකේ ClamAV ස්ථාපනය කර `clamav_socket` සකසන්න. එය නැතිව ප්‍රසිද්ධ web-shell රටා පමණක් හඳුනා ගනී.
- Prepared statements, output escaping, updates සහ backups තවමත් අවශ්‍යයි.

## Tests

```bash
php tests/unit.php
```

```bash
DB_NAME=empty_test_db DB_USER=user DB_PASS=pass bash tests/http.sh
```
