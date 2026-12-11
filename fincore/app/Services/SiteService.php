<?php
declare(strict_types=1);

namespace App\Services;

use App\Core\DB;
use App\Core\Settings;

/** The public product website (public/site): its data, settings and uploaded screenshots. */
final class SiteService
{
    public const SETTINGS = [
        'site_enabled' => '1',       // website is open to visitors
        'site_home' => '0',          // visitors who open the FINCORE address see the website instead of the login page
        'site_show_releases' => '0', // show the latest release notes from System updates
        'site_phone' => '',
        'site_whatsapp' => '',
        'site_email' => '',
        'site_address' => '',
        'site_hours' => '',
        'site_contact_note' => '',
    ];
    public const LANGS = ['en', 'si', 'ta'];
    public const NOTICE_KINDS = ['news' => 'News', 'update' => 'Update', 'offer' => 'Offer', 'important' => 'Important'];
    public const PLACES = ['header' => 'Top menu', 'hero' => 'Button on the first screen', 'footer' => 'Footer'];
    public const REQUEST_STATUS = ['new' => 'New', 'contacted' => 'Contacted', 'account_created' => 'Account created', 'closed' => 'Closed'];

    public static function setting(string $key): string
    {
        return (string)(Settings::platform($key) ?? self::SETTINGS[$key] ?? '');
    }

    public static function settings(): array
    {
        $out = [];
        foreach (self::SETTINGS as $k => $v) {
            $out[$k] = self::setting($k);
        }
        return $out;
    }

    public static function enabled(): bool
    {
        return self::setting('site_enabled') === '1';
    }

    /** Address of a screenshot as the website (public/site/) reaches it. */
    public static function shotUrl(array $s): string
    {
        $f = (string)$s['file'];
        if (str_starts_with($f, 'up/')) {
            return 'shot.php?f=' . rawurlencode(substr($f, 3)) . '&v=' . strtotime((string)$s['updated_at']);
        }
        if (str_starts_with($f, 'r2/')) {
            return CdnService::sitePictureUrl(substr($f, 3)); // in the public R2 bucket
        }
        $cdn = CdnService::assetBase();
        return $cdn !== null ? $cdn . '/site/' . $f : $f;
    }

    /** Address of a screenshot as the admin pages (public/) reach it. */
    public static function adminShotUrl(array $s): string
    {
        $u = self::shotUrl($s);
        return preg_match('#^https?://#', $u) ? $u : 'site/' . $u;
    }

    /** Base address of the website's own files (site/assets, ../assets) as public/site/ reaches them. */
    public static function base(string $which): string
    {
        $cdn = CdnService::assetBase();
        if ($which === 'site') {
            return $cdn !== null ? $cdn . '/site/assets/' : 'assets/';
        }
        return $cdn !== null ? $cdn . '/assets/' : '../assets/';
    }

    private static function tr(array $row, string $field): array
    {
        $o = [];
        foreach (self::LANGS as $l) {
            $v = trim((string)($row[$field . '_' . $l] ?? ''));
            if ($v !== '') {
                $o[$l] = $v;
            }
        }
        return $o;
    }

    /** Everything the website shows that the platform admin controls. Plain text only: the page escapes it. */
    public static function data(): array
    {
        $today = date('Y-m-d');
        $s = self::settings();

        $shots = DB::all('SELECT * FROM site_shots WHERE active = 1 ORDER BY sort, id');
        $byCode = [];
        $gallery = [];
        foreach ($shots as $r) {
            $url = self::shotUrl($r);
            if ($r['code'] !== null && $r['code'] !== '') {
                $byCode[$r['code']] = $url;
            }
            if ((int)$r['in_gallery'] === 1) {
                $gallery[] = ['url' => $url, 'phone' => $r['kind'] === 'phone', 'cap' => self::tr($r, 'caption')];
            }
        }

        $notices = [];
        foreach (DB::all('SELECT * FROM site_notices WHERE active = 1 AND (start_date IS NULL OR start_date <= ?) AND (end_date IS NULL OR end_date >= ?) ORDER BY id DESC LIMIT 12', [$today, $today]) as $n) {
            $notices[] = [
                'id' => (int)$n['id'], 'kind' => $n['kind'], 'bar' => (int)$n['show_bar'] === 1,
                'title' => self::tr($n, 'title'), 'body' => self::tr($n, 'body'),
                'url' => (string)$n['link_url'], 'date' => substr((string)($n['start_date'] ?: $n['created_at']), 0, 10),
            ];
        }

        $links = [];
        foreach (DB::all('SELECT * FROM site_links WHERE active = 1 ORDER BY sort, id') as $k) {
            $links[] = ['label' => self::tr($k, 'label'), 'url' => (string)$k['url'], 'place' => $k['place'], 'tab' => (int)$k['new_tab'] === 1];
        }

        $releases = [];
        if ($s['site_show_releases'] === '1') {
            foreach (DB::all("SELECT version, title, notes, applied_at FROM system_updates WHERE status IN ('applied','release_note') ORDER BY applied_at DESC, id DESC LIMIT 12") as $u) {
                if (isset($releases[$u['version']])) {
                    continue;
                }
                $points = array_values(array_filter(array_map(static fn($x) => trim(ltrim(trim($x), '-*• ')), preg_split('/\R/', (string)$u['notes']))));
                $releases[$u['version']] = ['v' => $u['version'], 'title' => (string)$u['title'], 'date' => substr((string)$u['applied_at'], 0, 10), 'points' => $points];
                if (count($releases) === 3) {
                    break;
                }
            }
        }

        return [
            'version' => \App\Core\Migrator::codeVersion(),
            'img' => (CdnService::assetBase() !== null ? CdnService::assetBase() . '/site/' : '') . 'img/',
            'login' => DomainService::loginUrl(),
            'app' => DomainService::base('app') ?? '../app/',
            'contact' => [
                'phone' => $s['site_phone'], 'whatsapp' => $s['site_whatsapp'], 'email' => $s['site_email'],
                'address' => $s['site_address'], 'hours' => $s['site_hours'], 'note' => $s['site_contact_note'],
            ],
            'shots' => $byCode,
            'gallery' => $gallery,
            'notices' => $notices,
            'links' => $links,
            'releases' => array_values($releases),
        ];
    }

    /**
     * Save an account request from the website form. Returns [ok, error-code]; error codes are
     * 'missing', 'invalid_email', 'busy' (too many from this address) and 'closed'.
     */
    public static function saveRequest(array $in, string $ip): array
    {
        if (!self::enabled()) {
            return [false, 'closed'];
        }
        $t = static fn(string $k, int $max) => mb_substr(trim(preg_replace('/\s+/u', ' ', (string)($in[$k] ?? ''))), 0, $max);
        $row = [
            'company' => $t('company', 150), 'contact_name' => $t('name', 120), 'phone' => $t('phone', 30),
            'email' => $t('email', 150) ?: null, 'city' => $t('city', 100) ?: null,
            'branches' => ($b = (int)($in['branches'] ?? 0)) > 0 ? min($b, 9999) : null,
            'message' => mb_substr(trim((string)($in['message'] ?? '')), 0, 2000) ?: null,
            'lang' => in_array($in['lang'] ?? '', self::LANGS, true) ? $in['lang'] : 'en',
            'ip' => mb_substr($ip, 0, 45),
        ];
        if ($row['company'] === '' || $row['contact_name'] === '' || !preg_match('/\d{7,}/', preg_replace('/\D/', '', $row['phone']))) {
            return [false, 'missing'];
        }
        if ($row['email'] !== null && !filter_var($row['email'], FILTER_VALIDATE_EMAIL)) {
            return [false, 'invalid_email'];
        }
        $recent = (int)DB::value('SELECT COUNT(*) FROM site_requests WHERE ip = ? AND created_at > NOW() - INTERVAL 1 HOUR', [$row['ip']]);
        $today = (int)DB::value('SELECT COUNT(*) FROM site_requests WHERE created_at > NOW() - INTERVAL 1 DAY');
        if ($recent >= 5 || $today >= 200) {
            return [false, 'busy'];
        }
        $id = DB::insert('site_requests', $row);

        // Tell the platform owner by email when SMTP is set up and a website email is given.
        $to = self::setting('site_email');
        if ($to !== '' && MailService::enabled(null)) {
            $body = "New account request from the FINCORE website (#$id)\n\n"
                . "Company: {$row['company']}\nName: {$row['contact_name']}\nPhone: {$row['phone']}\n"
                . 'Email: ' . ($row['email'] ?? '-') . "\nTown/district: " . ($row['city'] ?? '-') . "\nBranches: " . ($row['branches'] ?? '-') . "\n"
                . "Language: {$row['lang']}\n\n" . ($row['message'] ?? '') . "\n\nOpen FINCORE > Platform > Website > Requests to follow it up.";
            MailService::send(null, $to, 'New FINCORE account request: ' . $row['company'], $body, 'site_request');
        }
        return [true, null];
    }

    public static function newRequests(): int
    {
        try {
            return (int)DB::value("SELECT COUNT(*) FROM site_requests WHERE status = 'new'");
        } catch (\Throwable) {
            return 0;
        }
    }

    /** http(s), mailto:, tel:, a page anchor (#features) or a path on this server (/..., ../index.php...). */
    public static function cleanUrl(string $url): ?string
    {
        $url = trim($url);
        if ($url === '') {
            return null;
        }
        if (preg_match('~^(https?://[^\s<>"]+|mailto:[^\s<>"]+|tel:[+0-9 ()-]+|#[A-Za-z0-9_-]*|/[^\s<>"]*|\.\./index\.php[^\s<>"]*)$~i', $url)) {
            return mb_substr($url, 0, 255);
        }
        if (preg_match('~^[a-z0-9.-]+\.[a-z]{2,}(/[^\s<>"]*)?$~i', $url)) {
            return mb_substr('https://' . $url, 0, 255); // www.example.lk -> https://www.example.lk
        }
        return null;
    }

    public static function dir(): string
    {
        $d = config('storage_path') . '/site';
        if (!is_dir($d) && !mkdir($d, 0750, true) && !is_dir($d)) {
            throw new \RuntimeException('storage/site is not writable.');
        }
        return $d;
    }

    /** Save an uploaded screenshot (JPG, PNG or WEBP, up to 5 MB). Returns the value for site_shots.file. */
    public static function storeShot(array $file): string
    {
        if (($file['error'] ?? UPLOAD_ERR_NO_FILE) !== UPLOAD_ERR_OK) {
            throw new \RuntimeException('Choose a picture to upload.');
        }
        if ((int)$file['size'] > 5 * 1048576) {
            throw new \RuntimeException('The picture is larger than 5 MB.');
        }
        $mime = (new \finfo(FILEINFO_MIME_TYPE))->file($file['tmp_name']);
        $ext = ['image/jpeg' => 'jpg', 'image/png' => 'png', 'image/webp' => 'webp'][$mime] ?? null;
        if ($ext === null || @getimagesize($file['tmp_name']) === false) {
            throw new \RuntimeException('Use a JPG, PNG or WEBP picture.');
        }
        $name = bin2hex(random_bytes(16)) . '.' . $ext;
        $dest = self::dir() . '/' . $name;
        if (!move_uploaded_file($file['tmp_name'], $dest) && !(PHP_SAPI === 'cli' && rename($file['tmp_name'], $dest))) {
            throw new \RuntimeException('Could not save the picture.');
        }
        return CdnService::storeSitePicture('up/' . $name);
    }

    /** Full path of an uploaded screenshot, or null if the name is not one of ours. */
    public static function uploadedPath(string $name): ?string
    {
        if (!preg_match('/^[a-f0-9]{32}\.(jpg|png|webp)$/', $name)) {
            return null;
        }
        $p = config('storage_path') . '/site/' . $name;
        return is_file($p) ? $p : null;
    }

    public static function deleteUpload(string $file): void
    {
        if (str_starts_with($file, 'up/') && ($p = self::uploadedPath(substr($file, 3)))) {
            @unlink($p);
        } elseif (str_starts_with($file, 'r2/') && preg_match('/^[a-f0-9]{32}\.(jpg|png|webp)$/', substr($file, 3))) {
            CdnService::deleteSitePicture(substr($file, 3));
        }
    }
}
