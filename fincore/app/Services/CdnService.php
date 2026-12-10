<?php
declare(strict_types=1);

namespace App\Services;

use App\Core\Crypt;
use App\Core\DB;
use App\Core\Migrator;
use App\Core\Settings;

/**
 * Cloudflare R2 storage and CDN (Platform admin > Cloudflare CDN & R2).
 *
 * - System files (styles, scripts, icons, logos, website pictures, user manual screenshots) are
 *   published to the PUBLIC bucket under <version>/... and served from its public address
 *   (custom domain on Cloudflare or r2.dev). Pages fall back to the local files whenever the
 *   published version is not the running version, so an update never breaks the pages.
 * - Website pictures uploaded by the admin can be kept in the public bucket (site-up/...).
 * - Customer and loan documents go to the PRIVATE bucket (documents/<company>/...) and are only
 *   reached through short-lived signed links after the usual permission checks.
 */
final class CdnService
{
    public const SETTINGS = [
        'cdn_account_id' => '', 'cdn_access_key' => '', 'cdn_secret' => '', 'cdn_endpoint' => '',
        'cdn_public_bucket' => '', 'cdn_public_url' => '', 'cdn_private_bucket' => '',
        'cdn_zone_id' => '', 'cdn_api_token' => '',
        'cdn_assets_on' => '0', 'cdn_assets_version' => '', 'cdn_uploads_r2' => '0',
        'cdn_last_test' => '', 'cdn_last_purge' => '',
    ];
    public const SECRET_KEYS = ['cdn_secret', 'cdn_api_token'];

    /** Folders published as system files: [local folder under public/, key prefix]. */
    public const STATIC_DIRS = [
        ['assets', 'assets'],
        ['site/assets', 'site/assets'],
        ['site/img', 'site/img'],
    ];
    public const STEP_SECONDS = 12;

    private static ?array $cache = null;
    private static array $baseMemo = [];

    public static function settings(): array
    {
        if (self::$cache === null) {
            $s = self::SETTINGS;
            try {
                $rows = DB::all("SELECT skey, svalue FROM platform_settings WHERE skey LIKE 'cdn\\_%'");
                foreach ($rows as $r) {
                    if (array_key_exists($r['skey'], $s)) {
                        $s[$r['skey']] = (string)$r['svalue'];
                    }
                }
            } catch (\Throwable) {
                // not installed yet
            }
            self::$cache = $s;
        }
        return self::$cache;
    }

    public static function setting(string $k): string
    {
        $v = self::settings()[$k] ?? '';
        return in_array($k, self::SECRET_KEYS, true) ? Crypt::decrypt($v) : $v;
    }

    public static function set(string $k, string $v): void
    {
        Settings::setPlatform($k, in_array($k, self::SECRET_KEYS, true) && $v !== '' ? Crypt::encrypt($v) : $v);
        self::$cache = null;
        self::$baseMemo = [];
    }

    public static function configured(): bool
    {
        $s = self::settings();
        return ($s['cdn_account_id'] !== '' || $s['cdn_endpoint'] !== '') && $s['cdn_access_key'] !== '' && $s['cdn_secret'] !== '';
    }

    public static function publicReady(): bool
    {
        return self::configured() && self::setting('cdn_public_bucket') !== '' && self::publicBase() !== '';
    }

    public static function privateReady(): bool
    {
        return self::configured() && self::setting('cdn_private_bucket') !== '';
    }

    public static function publicBase(): string
    {
        return rtrim(self::setting('cdn_public_url'), '/');
    }

    public static function client(): R2Client
    {
        if (!self::configured()) {
            throw new \RuntimeException('Enter the Cloudflare account ID and the R2 access keys first.');
        }
        $endpoint = self::setting('cdn_endpoint') ?: R2Client::r2Endpoint(self::setting('cdn_account_id'));
        return new R2Client($endpoint, self::setting('cdn_access_key'), self::setting('cdn_secret'));
    }

    /**
     * Base address for system files of the running version, or null to use the local files.
     * Returns e.g. https://cdn.example.lk/1.5.0
     */
    public static function assetBase(): ?string
    {
        if (array_key_exists('b', self::$baseMemo)) {
            return self::$baseMemo['b'];
        }
        $b = null;
        try {
            if (is_file(config('storage_path') . '/installed.lock')) {
                $s = self::settings();
                $ver = Migrator::codeVersion();
                if ($s['cdn_assets_on'] === '1' && $s['cdn_assets_version'] === $ver && self::publicBase() !== '') {
                    $b = self::publicBase() . '/' . rawurlencode($ver);
                }
            }
        } catch (\Throwable) {
            $b = null;
        }
        return self::$baseMemo['b'] = $b;
    }

    /** CDN is switched on but the files of this version have not been published yet. */
    public static function needsPublish(): bool
    {
        $s = self::settings();
        return $s['cdn_assets_on'] === '1' && $s['cdn_assets_version'] !== Migrator::codeVersion();
    }

    public static function uploadsToR2(): bool
    {
        return self::settings()['cdn_uploads_r2'] === '1';
    }

    // ---------------------------------------------------------------- system files

    /** All system files as [relative path under public/, key without version]. */
    public static function staticFiles(): array
    {
        $out = [];
        foreach (self::STATIC_DIRS as [$dir, $prefix]) {
            $root = FC_ROOT . '/public/' . $dir;
            if (!is_dir($root)) {
                continue;
            }
            $it = new \RecursiveIteratorIterator(new \RecursiveDirectoryIterator($root, \FilesystemIterator::SKIP_DOTS));
            foreach ($it as $f) {
                /** @var \SplFileInfo $f */
                if (!$f->isFile() || str_starts_with($f->getFilename(), '.')) {
                    continue;
                }
                $rel = str_replace('\\', '/', substr($f->getPathname(), strlen($root) + 1));
                $out[] = [$dir . '/' . $rel, $prefix . '/' . $rel];
            }
        }
        usort($out, fn($a, $b) => strcmp($a[1], $b[1]));
        return $out;
    }

    // ---------------------------------------------------------------- jobs

    public const JOBS = ['publish', 'docs_up', 'docs_down', 'shots_up', 'shots_down'];

    /** Counts for the status panel. */
    public static function counts(): array
    {
        $d = DB::row("SELECT SUM(storage = 'local') l, SUM(storage = 'r2') r, COALESCE(SUM(CASE WHEN storage = 'local' THEN size_bytes END),0) lb, COALESCE(SUM(CASE WHEN storage = 'r2' THEN size_bytes END),0) rb FROM customer_documents");
        $s = DB::row("SELECT SUM(file LIKE 'up/%') l, SUM(file LIKE 'r2/%') r FROM site_shots");
        return [
            'static' => count(self::staticFiles()),
            'docs_local' => (int)($d['l'] ?? 0), 'docs_r2' => (int)($d['r'] ?? 0),
            'docs_local_bytes' => (int)($d['lb'] ?? 0), 'docs_r2_bytes' => (int)($d['rb'] ?? 0),
            'shots_local' => (int)($s['l'] ?? 0), 'shots_r2' => (int)($s['r'] ?? 0),
        ];
    }

    /**
     * Runs one slice of a job (about STEP_SECONDS long) and says where to continue.
     * @return array{done:bool, cursor:int, processed:int, total:int, errors:string[], message:string}
     */
    public static function step(string $job, int $cursor): array
    {
        @set_time_limit(120);
        $start = microtime(true);
        $errors = [];
        $processed = 0;
        $c = self::client();
        $timeUp = fn() => microtime(true) - $start > self::STEP_SECONDS;

        switch ($job) {
            case 'publish':
                if (!self::publicReady()) {
                    throw new \RuntimeException('Enter the public bucket and its public address first.');
                }
                $files = self::staticFiles();
                $ver = Migrator::codeVersion();
                $bucket = self::setting('cdn_public_bucket');
                $total = count($files);
                while ($cursor < $total && !$timeUp()) {
                    [$local, $key] = $files[$cursor];
                    try {
                        $c->putFile($bucket, $ver . '/' . $key, FC_ROOT . '/public/' . $local, null, ['cache-control' => 'public, max-age=31536000, immutable']);
                    } catch (\Throwable $e) {
                        $errors[] = $e->getMessage();
                        if (count($errors) >= 3) {
                            throw new \RuntimeException(implode(' ', $errors));
                        }
                    }
                    $cursor++;
                    $processed++;
                }
                $done = $cursor >= $total;
                $msg = '';
                if ($done && !$errors) {
                    try {
                        $c->putCors($bucket, self::origins());
                    } catch (\Throwable $e) {
                        $msg = 'Files are published, but CORS could not be set (' . $e->getMessage() . '). Add a CORS rule for GET on the bucket in the Cloudflare dashboard so icon fonts load.';
                    }
                    self::set('cdn_assets_version', $ver);
                }
                return ['done' => $done, 'cursor' => $cursor, 'processed' => $processed, 'total' => $total, 'errors' => $errors, 'message' => $msg];

            case 'docs_up':
            case 'docs_down':
                $up = $job === 'docs_up';
                if (!self::privateReady()) {
                    throw new \RuntimeException('Enter the private bucket for documents first.');
                }
                $bucket = self::setting('cdn_private_bucket');
                $from = $up ? 'local' : 'r2';
                $total = (int)DB::value('SELECT COUNT(*) FROM customer_documents WHERE storage = ? AND id > ?', [$from, $cursor]);
                while (!$timeUp()) {
                    $rows = DB::all('SELECT id, tenant_id, stored_name, mime, size_bytes FROM customer_documents WHERE storage = ? AND id > ? ORDER BY id LIMIT 20', [$from, $cursor]);
                    if (!$rows) {
                        break;
                    }
                    foreach ($rows as $d) {
                        $cursor = (int)$d['id'];
                        try {
                            $up ? self::docToR2($c, $bucket, $d) : self::docToLocal($c, $bucket, $d);
                        } catch (\Throwable $e) {
                            $errors[] = 'Document #' . $d['id'] . ': ' . $e->getMessage();
                        }
                        $processed++;
                        if ($timeUp()) {
                            break 2;
                        }
                    }
                }
                $left = (int)DB::value('SELECT COUNT(*) FROM customer_documents WHERE storage = ? AND id > ?', [$from, $cursor]);
                return ['done' => $left === 0, 'cursor' => $cursor, 'processed' => $processed, 'total' => $total, 'errors' => $errors, 'message' => ''];

            case 'shots_up':
            case 'shots_down':
                $up = $job === 'shots_up';
                if (!self::publicReady()) {
                    throw new \RuntimeException('Enter the public bucket and its public address first.');
                }
                $bucket = self::setting('cdn_public_bucket');
                $like = $up ? 'up/%' : 'r2/%';
                $rows = DB::all('SELECT id, file FROM site_shots WHERE file LIKE ? AND id > ? ORDER BY id', [$like, $cursor]);
                $total = count($rows);
                foreach ($rows as $r) {
                    $cursor = (int)$r['id'];
                    $name = substr((string)$r['file'], 3);
                    try {
                        if ($up) {
                            $p = SiteService::uploadedPath($name);
                            if ($p === null) {
                                throw new \RuntimeException('local file is missing');
                            }
                            $c->putFile($bucket, 'site-up/' . $name, $p, null, ['cache-control' => 'public, max-age=31536000, immutable']);
                            $h = $c->head($bucket, 'site-up/' . $name);
                            if (!$h || $h['size'] !== filesize($p)) {
                                throw new \RuntimeException('upload could not be checked');
                            }
                            DB::update('site_shots', ['file' => 'r2/' . $name], ['id' => $r['id']]);
                            @unlink($p);
                        } else {
                            if (!preg_match('/^[a-f0-9]{32}\.(jpg|png|webp)$/', $name)) {
                                throw new \RuntimeException('bad file name');
                            }
                            $body = $c->get($bucket, 'site-up/' . $name);
                            if ($body === null) {
                                throw new \RuntimeException('not found in R2');
                            }
                            if (file_put_contents(SiteService::dir() . '/' . $name, $body, LOCK_EX) === false) {
                                throw new \RuntimeException('cannot write storage/site');
                            }
                            DB::update('site_shots', ['file' => 'up/' . $name], ['id' => $r['id']]);
                            $c->delete($bucket, 'site-up/' . $name);
                        }
                    } catch (\Throwable $e) {
                        $errors[] = 'Picture #' . $r['id'] . ': ' . $e->getMessage();
                    }
                    $processed++;
                    if ($timeUp()) {
                        break;
                    }
                }
                $left = (int)DB::value('SELECT COUNT(*) FROM site_shots WHERE file LIKE ? AND id > ?', [$like, $cursor]);
                return ['done' => $left === 0, 'cursor' => $cursor, 'processed' => $processed, 'total' => $total, 'errors' => $errors, 'message' => ''];
        }
        throw new \RuntimeException('Unknown job.');
    }

    private static function docKey(array $d): string
    {
        return 'documents/' . (int)$d['tenant_id'] . '/' . $d['stored_name'];
    }

    private static function docToR2(R2Client $c, string $bucket, array $d): void
    {
        $p = \App\Core\Upload::path((int)$d['tenant_id'], (string)$d['stored_name']);
        if (!is_file($p)) {
            throw new \RuntimeException('local file is missing');
        }
        $c->putFile($bucket, self::docKey($d), $p, (string)$d['mime']);
        $h = $c->head($bucket, self::docKey($d));
        if (!$h || $h['size'] !== filesize($p)) {
            throw new \RuntimeException('upload could not be checked');
        }
        DB::update('customer_documents', ['storage' => 'r2'], ['id' => $d['id']]);
        @unlink($p);
    }

    private static function docToLocal(R2Client $c, string $bucket, array $d): void
    {
        $p = \App\Core\Upload::path((int)$d['tenant_id'], (string)$d['stored_name']);
        $body = $c->get($bucket, self::docKey($d));
        if ($body === null) {
            throw new \RuntimeException('not found in R2');
        }
        $dir = dirname($p);
        if (!is_dir($dir) && !mkdir($dir, 0750, true) && !is_dir($dir)) {
            throw new \RuntimeException('storage/documents is not writable');
        }
        if (file_put_contents($p, $body, LOCK_EX) === false) {
            throw new \RuntimeException('cannot write the file');
        }
        DB::update('customer_documents', ['storage' => 'local'], ['id' => $d['id']]);
        $c->delete($bucket, self::docKey($d));
    }

    // ---------------------------------------------------------------- uploads

    /** Moves a just-saved document to the private bucket when R2 uploads are on. Returns the storage value. */
    public static function storeDocument(int $tenantId, string $storedName, string $mime): string
    {
        if (!self::uploadsToR2() || !self::privateReady()) {
            return 'local';
        }
        $d = ['tenant_id' => $tenantId, 'stored_name' => $storedName, 'mime' => $mime];
        $p = \App\Core\Upload::path($tenantId, $storedName);
        try {
            $c = self::client();
            $c->putFile(self::setting('cdn_private_bucket'), self::docKey($d), $p, $mime);
            @unlink($p);
            return 'r2';
        } catch (\Throwable $e) {
            error_log('[cdn] document kept on the server: ' . $e->getMessage());
            return 'local'; // the file stays on the server; it can be moved later
        }
    }

    /** Signed link (5 minutes) to a document kept in R2. */
    public static function documentLink(array $d, bool $download): string
    {
        $name = preg_replace('/[^\w.\-]/', '_', (string)$d['original_name']);
        return self::client()->presignGet(self::setting('cdn_private_bucket'), self::docKey($d), 300, [
            'response-content-disposition' => ($download ? 'attachment' : 'inline') . '; filename="' . $name . '"',
            'response-content-type' => (string)$d['mime'],
            'response-cache-control' => 'private, no-store',
        ]);
    }

    public static function deleteDocument(array $d): void
    {
        if (($d['storage'] ?? 'local') === 'r2') {
            self::client()->delete(self::setting('cdn_private_bucket'), self::docKey($d));
        }
    }

    /** Puts a new website picture in the public bucket when R2 uploads are on. Returns the site_shots.file value. */
    public static function storeSitePicture(string $localFile): string
    {
        $name = substr($localFile, 3);
        if (!self::uploadsToR2() || !self::publicReady() || ($p = SiteService::uploadedPath($name)) === null) {
            return $localFile;
        }
        try {
            self::client()->putFile(self::setting('cdn_public_bucket'), 'site-up/' . $name, $p, null, ['cache-control' => 'public, max-age=31536000, immutable']);
            @unlink($p);
            return 'r2/' . $name;
        } catch (\Throwable $e) {
            error_log('[cdn] website picture kept on the server: ' . $e->getMessage());
            return $localFile;
        }
    }

    public static function sitePictureUrl(string $name): string
    {
        return self::publicBase() . '/site-up/' . rawurlencode($name);
    }

    public static function deleteSitePicture(string $name): void
    {
        try {
            self::client()->delete(self::setting('cdn_public_bucket'), 'site-up/' . $name);
        } catch (\Throwable $e) {
            error_log('[cdn] could not delete website picture: ' . $e->getMessage());
        }
    }

    // ---------------------------------------------------------------- checks and cache

    /** Writes, reads and deletes a small test file in each bucket. Returns lines of results. */
    public static function test(): array
    {
        $c = self::client();
        $out = [];
        $buckets = array_filter(['public' => self::setting('cdn_public_bucket'), 'private' => self::setting('cdn_private_bucket')]);
        if (!$buckets) {
            throw new \RuntimeException('Enter at least one bucket name.');
        }
        foreach ($buckets as $kind => $b) {
            $key = 'fincore-test/' . bin2hex(random_bytes(6)) . '.txt';
            $body = 'FINCORE storage test ' . date('c');
            $c->bucketOk($b);
            $c->put($b, $key, $body, 'text/plain; charset=utf-8');
            $back = $c->get($b, $key);
            if ($back !== $body) {
                throw new \RuntimeException('The test file in "' . $b . '" did not read back correctly.');
            }
            $line = ['ok', ucfirst($kind) . ' bucket "' . $b . '": write, read and delete work.'];
            if ($kind === 'public') {
                if (self::publicBase() === '') {
                    $line = ['warn', 'Public bucket "' . $b . '" works, but the public address is empty.'];
                } else {
                    $code = self::httpStatus(self::publicBase() . '/' . $key);
                    $line = $code === 200
                        ? ['ok', 'Public bucket "' . $b . '" works and files open at ' . self::publicBase() . '.']
                        : ['warn', 'Public bucket "' . $b . '" works, but ' . self::publicBase() . ' answered HTTP ' . $code . '. Turn on public access (custom domain or r2.dev) for this bucket.'];
                }
            }
            $c->delete($b, $key);
            $out[] = $line;
        }
        if (self::setting('cdn_public_bucket') !== '' && self::setting('cdn_public_bucket') === self::setting('cdn_private_bucket')) {
            $out[] = ['warn', 'Use two different buckets: customer documents must not be in the public bucket.'];
        }
        self::set('cdn_last_test', date('Y-m-d H:i'));
        return $out;
    }

    private static function httpStatus(string $url): int
    {
        $ch = curl_init($url);
        curl_setopt_array($ch, [CURLOPT_NOBODY => false, CURLOPT_RETURNTRANSFER => true, CURLOPT_TIMEOUT => 15, CURLOPT_CONNECTTIMEOUT => 10, CURLOPT_FOLLOWLOCATION => true]);
        curl_exec($ch);
        $code = (int)curl_getinfo($ch, CURLINFO_RESPONSE_CODE);
        curl_close($ch);
        return $code;
    }

    /** Origins allowed to load files from the public bucket (this system and its website). */
    public static function origins(): array
    {
        $o = [];
        if (config('app_url')) {
            $p = parse_url((string)config('app_url'));
            if (!empty($p['host'])) {
                $o[] = ($p['scheme'] ?? 'https') . '://' . $p['host'] . (isset($p['port']) ? ':' . $p['port'] : '');
            }
        }
        if (!empty($_SERVER['HTTP_HOST'])) {
            $https = (!empty($_SERVER['HTTPS']) && $_SERVER['HTTPS'] !== 'off') || ($_SERVER['HTTP_X_FORWARDED_PROTO'] ?? '') === 'https';
            $o[] = ($https ? 'https' : 'http') . '://' . $_SERVER['HTTP_HOST'];
        }
        return array_values(array_unique($o)) ?: ['*'];
    }

    /** Clears everything Cloudflare has cached for the zone. */
    public static function purge(): void
    {
        $zone = self::setting('cdn_zone_id');
        $token = self::setting('cdn_api_token');
        if ($zone === '' || $token === '') {
            throw new \RuntimeException('Enter the Cloudflare zone ID and API token first.');
        }
        if (!preg_match('/^[a-f0-9]{32}$/', $zone)) {
            throw new \RuntimeException('The zone ID should be 32 letters and numbers (Cloudflare dashboard > your domain > Overview).');
        }
        $ch = curl_init('https://api.cloudflare.com/client/v4/zones/' . $zone . '/purge_cache');
        curl_setopt_array($ch, [
            CURLOPT_POST => true, CURLOPT_POSTFIELDS => '{"purge_everything":true}', CURLOPT_RETURNTRANSFER => true, CURLOPT_TIMEOUT => 20,
            CURLOPT_HTTPHEADER => ['Authorization: Bearer ' . $token, 'Content-Type: application/json'],
        ]);
        $resp = curl_exec($ch);
        $err = curl_error($ch);
        curl_close($ch);
        if ($resp === false) {
            throw new \RuntimeException('Cannot reach Cloudflare: ' . $err);
        }
        $j = json_decode((string)$resp, true);
        if (!($j['success'] ?? false)) {
            throw new \RuntimeException('Cloudflare refused: ' . ($j['errors'][0]['message'] ?? 'unknown error'));
        }
        self::set('cdn_last_purge', date('Y-m-d H:i'));
    }
}
