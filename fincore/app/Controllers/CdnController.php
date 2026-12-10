<?php
declare(strict_types=1);

namespace App\Controllers;

use App\Core\Audit;
use App\Core\Migrator;
use App\Services\CdnService;

/** Platform admin > Cloudflare CDN & R2. */
final class CdnController extends Controller
{
    public function index(): void
    {
        if (is_post()) {
            $this->handle((string)post('do'));
            redirect('admin/cdn');
        }
        $this->render('admin/cdn', [
            'title' => 'Cloudflare CDN & R2',
            's' => CdnService::settings(),
            'hasSecret' => CdnService::setting('cdn_secret') !== '',
            'hasToken' => CdnService::setting('cdn_api_token') !== '',
            'configured' => CdnService::configured(),
            'publicReady' => CdnService::publicReady(),
            'privateReady' => CdnService::privateReady(),
            'counts' => CdnService::counts(),
            'version' => Migrator::codeVersion(),
            'active' => CdnService::assetBase(),
            'tests' => $_SESSION['cdn_test'] ?? null,
        ]);
        unset($_SESSION['cdn_test']);
    }

    /** One slice of a long job (publish or move files). Called again and again by the page until done. */
    public function step(): void
    {
        $this->requirePost();
        $job = (string)post('job');
        if (!in_array($job, CdnService::JOBS, true)) {
            json_response(['ok' => false, 'error' => 'Unknown job'], 400);
        }
        try {
            $r = CdnService::step($job, max(0, (int)post('cursor')));
            if ($r['done']) {
                Audit::log('cdn_' . $job, 'platform', null, null, ['errors' => count($r['errors'])]);
            }
            json_response(['ok' => true] + $r);
        } catch (\Throwable $e) {
            json_response(['ok' => false, 'error' => $e->getMessage()]);
        }
    }

    private function handle(string $do): void
    {
        try {
            switch ($do) {
                case 'save':
                    $before = CdnService::settings();
                    $text = [
                        'cdn_account_id' => '/^[a-f0-9]{32}$/i', 'cdn_access_key' => '/^[A-Za-z0-9]{8,128}$/',
                        'cdn_public_bucket' => '/^[a-z0-9][a-z0-9-]{1,62}$/', 'cdn_private_bucket' => '/^[a-z0-9][a-z0-9-]{1,62}$/',
                        'cdn_zone_id' => '/^[a-f0-9]{32}$/i',
                    ];
                    $labels = ['cdn_account_id' => 'Account ID', 'cdn_access_key' => 'Access key ID', 'cdn_public_bucket' => 'Public bucket', 'cdn_private_bucket' => 'Private bucket', 'cdn_zone_id' => 'Zone ID'];
                    $vals = [];
                    foreach ($text as $k => $re) {
                        $v = trim((string)post($k));
                        if ($v !== '' && !preg_match($re, $v)) {
                            throw new \RuntimeException($labels[$k] . ' does not look right. Copy it again from the Cloudflare dashboard.');
                        }
                        $vals[$k] = $k === 'cdn_account_id' || $k === 'cdn_zone_id' ? strtolower($v) : $v;
                    }
                    if ($vals['cdn_public_bucket'] !== '' && $vals['cdn_public_bucket'] === $vals['cdn_private_bucket']) {
                        throw new \RuntimeException('Use two different buckets: customer documents must not be in the public bucket.');
                    }
                    foreach (['cdn_public_url', 'cdn_endpoint'] as $k) {
                        $v = rtrim(trim((string)post($k)), '/');
                        if ($v !== '' && !preg_match('#^https?://[a-z0-9.\-]+(:\d+)?(/[\w.\-/]*)?$#i', $v)) {
                            throw new \RuntimeException(($k === 'cdn_public_url' ? 'Public address' : 'Endpoint') . ' must be a web address like https://cdn.example.lk');
                        }
                        $vals[$k] = $v;
                    }
                    if ($vals['cdn_public_url'] !== '' && str_starts_with($vals['cdn_public_url'], 'http://') && config('env') !== 'development') {
                        throw new \RuntimeException('The public address must start with https://');
                    }
                    foreach ($vals as $k => $v) {
                        CdnService::set($k, $v);
                    }
                    // Secrets are only replaced when a new value is typed (the form never shows them).
                    foreach (['cdn_secret', 'cdn_api_token'] as $k) {
                        $v = trim((string)post($k));
                        if ($v !== '') {
                            CdnService::set($k, $v);
                        } elseif (post($k . '_clear')) {
                            CdnService::set($k, '');
                        }
                    }
                    // Published files belong to the old bucket/address: publish again.
                    foreach (['cdn_account_id', 'cdn_endpoint', 'cdn_public_bucket', 'cdn_public_url'] as $k) {
                        if ($before[$k] !== $vals[$k]) {
                            CdnService::set('cdn_assets_version', '');
                            break;
                        }
                    }
                    Audit::log('cdn_settings', 'platform', null, null, array_intersect_key($vals, array_flip(['cdn_account_id', 'cdn_public_bucket', 'cdn_private_bucket', 'cdn_public_url', 'cdn_endpoint'])));
                    flash('success', 'Settings saved.');
                    return;

                case 'test':
                    $_SESSION['cdn_test'] = CdnService::test();
                    return;

                case 'assets':
                    $on = post('on') === '1';
                    if ($on && CdnService::setting('cdn_assets_version') !== Migrator::codeVersion()) {
                        throw new \RuntimeException('Publish the system files first.');
                    }
                    CdnService::set('cdn_assets_on', $on ? '1' : '0');
                    Audit::log('cdn_assets_' . ($on ? 'on' : 'off'), 'platform');
                    flash('success', $on ? 'Pages now load styles, icons and pictures from Cloudflare.' : 'Pages now load all files from this server again.');
                    return;

                case 'uploads':
                    $on = post('on') === '1';
                    if ($on && !CdnService::privateReady()) {
                        throw new \RuntimeException('Enter the private bucket for documents first.');
                    }
                    CdnService::set('cdn_uploads_r2', $on ? '1' : '0');
                    Audit::log('cdn_uploads_' . ($on ? 'on' : 'off'), 'platform');
                    flash('success', $on ? 'New documents and website pictures will be saved in R2.' : 'New uploads will be saved on this server.');
                    return;

                case 'purge':
                    CdnService::purge();
                    Audit::log('cdn_purge', 'platform');
                    flash('success', 'Cloudflare cache cleared. Visitors get fresh files on their next visit.');
                    return;
            }
        } catch (\Throwable $e) {
            flash('danger', $e->getMessage());
        }
    }
}
