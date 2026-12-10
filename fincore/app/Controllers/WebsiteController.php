<?php
declare(strict_types=1);

namespace App\Controllers;

use App\Core\Audit;
use App\Core\DB;
use App\Core\Settings;
use App\Services\SiteService;

/** Platform admin > Website: settings, contact details, links, notices and screenshots of the public site (public/site). */
final class WebsiteController extends Controller
{
    private const TABS = ['requests', 'settings', 'notices', 'shots', 'links'];

    public function index(): void
    {
        $tab = in_array(get('tab'), self::TABS, true) ? get('tab') : 'requests';
        if (is_post()) {
            try {
                $tab = $this->handle((string)post('do'));
            } catch (\RuntimeException $e) {
                flash('danger', $e->getMessage());
                $tab = in_array(post('tab'), self::TABS, true) ? post('tab') : $tab;
            }
            redirect('admin/website', ['tab' => $tab] + (post('keep_edit') ? ['edit' => (int)post('id')] : []));
        }
        $edit = (int)get('edit');
        $this->render('admin/website', [
            'title' => 'Website',
            'tab' => $tab,
            's' => SiteService::settings(),
            'notices' => DB::all('SELECT * FROM site_notices ORDER BY id DESC'),
            'shots' => DB::all('SELECT * FROM site_shots ORDER BY sort, id'),
            'links' => DB::all('SELECT * FROM site_links ORDER BY place, sort, id'),
            'reqStatus' => $rs = (array_key_exists((string)get('status'), SiteService::REQUEST_STATUS) || get('status') === 'all') ? (string)get('status') : 'open',
            'requests' => DB::all('SELECT * FROM site_requests' . ($rs === 'all' ? '' : ($rs === 'open' ? " WHERE status IN ('new','contacted')" : ' WHERE status = ' . DB::pdo()->quote($rs))) . ' ORDER BY id DESC LIMIT 300'),
            'newCount' => SiteService::newRequests(),
            'editNotice' => $tab === 'notices' && $edit ? DB::row('SELECT * FROM site_notices WHERE id = ?', [$edit]) : null,
            'editShot' => $tab === 'shots' && $edit ? DB::row('SELECT * FROM site_shots WHERE id = ?', [$edit]) : null,
            'editLink' => $tab === 'links' && $edit ? DB::row('SELECT * FROM site_links WHERE id = ?', [$edit]) : null,
        ]);
    }

    private function text(string $key, int $max): ?string
    {
        $v = trim((string)post($key));
        return $v === '' ? null : mb_substr($v, 0, $max);
    }

    private function langs(string $field, int $max, bool $required): array
    {
        $o = [];
        foreach (SiteService::LANGS as $l) {
            $o[$field . '_' . $l] = $this->text($field . '_' . $l, $max);
        }
        if ($required && $o[$field . '_en'] === null) {
            throw new \RuntimeException('Fill in the English text. Sinhala and Tamil are optional: English is shown when they are empty.');
        }
        return $o;
    }

    private function date(string $key): ?string
    {
        $v = trim((string)post($key));
        return preg_match('/^\d{4}-\d{2}-\d{2}$/', $v) ? $v : null;
    }

    private function handle(string $do): string
    {
        switch ($do) {
            case 'settings':
                $before = SiteService::settings();
                foreach (['site_enabled', 'site_home', 'site_show_releases'] as $k) {
                    Settings::setPlatform($k, post($k) ? '1' : '0');
                }
                $email = trim((string)post('site_email'));
                if ($email !== '' && !filter_var($email, FILTER_VALIDATE_EMAIL)) {
                    throw new \RuntimeException('The email address is not valid.');
                }
                Settings::setPlatform('site_email', $email);
                foreach (['site_phone' => 30, 'site_whatsapp' => 30, 'site_address' => 255, 'site_hours' => 120, 'site_contact_note' => 300] as $k => $max) {
                    Settings::setPlatform($k, mb_substr(trim((string)post($k)), 0, $max));
                }
                Audit::log('website_settings', 'platform', null, $before, SiteService::settings());
                flash('success', 'Website settings saved.');
                return 'settings';

            case 'request_update':
                $id = (int)post('id');
                $data = ['status' => array_key_exists(post('status'), SiteService::REQUEST_STATUS) ? post('status') : 'contacted', 'admin_note' => $this->text('admin_note', 500)];
                DB::update('site_requests', $data, ['id' => $id]);
                Audit::log('website_request', 'site_request', $id, null, $data);
                flash('success', 'Request updated.');
                return 'requests';

            case 'request_company':
                // Open "New company" filled in from the request; the admin completes and saves it there.
                $r = DB::row('SELECT * FROM site_requests WHERE id = ?', [(int)post('id')]);
                if ($r) {
                    keep_old(['name' => $r['company'], 'phone' => $r['phone'], 'email' => $r['email'], 'address' => $r['city'], 'language' => $r['lang'],
                        'admin_name' => $r['contact_name'], 'admin_email' => $r['email']]);
                    if ($r['status'] === 'new') {
                        DB::update('site_requests', ['status' => 'contacted'], ['id' => $r['id']]);
                    }
                    flash('info', 'Filled in from website request #' . $r['id'] . '. Check the details, choose a code, plan and admin login, then save. Afterwards mark the request "Account created".');
                    redirect('admin/tenant_new');
                }
                return 'requests';

            case 'request_delete':
                DB::query('DELETE FROM site_requests WHERE id = ?', [(int)post('id')]);
                Audit::log('website_request_delete', 'site_request', (int)post('id'));
                flash('success', 'Request deleted.');
                return 'requests';

            case 'notice_save':
                $data = $this->langs('title', 200, true) + $this->langs('body', 2000, false) + [
                    'kind' => array_key_exists(post('kind'), SiteService::NOTICE_KINDS) ? post('kind') : 'news',
                    'link_url' => post('link_url') !== '' ? (SiteService::cleanUrl((string)post('link_url')) ?? throw new \RuntimeException('The link must start with https://, http://, mailto:, tel: or #.')) : null,
                    'show_bar' => post('show_bar') ? 1 : 0,
                    'start_date' => $this->date('start_date'), 'end_date' => $this->date('end_date'),
                    'active' => post('active') ? 1 : 0,
                ];
                if ($id = (int)post('id')) {
                    DB::update('site_notices', $data, ['id' => $id]);
                } else {
                    $id = DB::insert('site_notices', $data);
                }
                Audit::log('website_notice', 'site_notice', $id, null, ['title' => $data['title_en'], 'active' => $data['active']]);
                flash('success', $data['active'] ? 'Notice saved and shown on the website.' : 'Notice saved (hidden).');
                return 'notices';

            case 'notice_toggle':
                DB::query('UPDATE site_notices SET active = 1 - active WHERE id = ?', [(int)post('id')]);
                return 'notices';

            case 'notice_delete':
                DB::query('DELETE FROM site_notices WHERE id = ?', [(int)post('id')]);
                Audit::log('website_notice_delete', 'site_notice', (int)post('id'));
                flash('success', 'Notice deleted.');
                return 'notices';

            case 'link_save':
                $url = SiteService::cleanUrl((string)post('url'));
                if ($url === null) {
                    throw new \RuntimeException('Enter a web address (https://...), an email (mailto:...), a phone (tel:...) or a section (#contact).');
                }
                $data = $this->langs('label', 80, true) + [
                    'url' => $url,
                    'place' => array_key_exists(post('place'), SiteService::PLACES) ? post('place') : 'footer',
                    'new_tab' => post('new_tab') ? 1 : 0, 'sort' => (int)post('sort'), 'active' => post('active') ? 1 : 0,
                ];
                if ($id = (int)post('id')) {
                    DB::update('site_links', $data, ['id' => $id]);
                } else {
                    $id = DB::insert('site_links', $data);
                }
                Audit::log('website_link', 'site_link', $id, null, ['label' => $data['label_en'], 'url' => $url]);
                flash('success', 'Link saved.');
                return 'links';

            case 'link_toggle':
                DB::query('UPDATE site_links SET active = 1 - active WHERE id = ?', [(int)post('id')]);
                return 'links';

            case 'link_delete':
                DB::query('DELETE FROM site_links WHERE id = ?', [(int)post('id')]);
                flash('success', 'Link deleted.');
                return 'links';

            case 'shot_save':
                $id = (int)post('id');
                $row = $id ? DB::row('SELECT * FROM site_shots WHERE id = ?', [$id]) : null;
                if ($id && !$row) {
                    throw new \RuntimeException('Screenshot not found.');
                }
                $data = $this->langs('caption', 160, true) + [
                    'kind' => post('kind') === 'phone' ? 'phone' : 'desktop',
                    'in_gallery' => post('in_gallery') ? 1 : 0, 'sort' => (int)post('sort'), 'active' => post('active') ? 1 : 0,
                ];
                $hasFile = ($_FILES['picture']['error'] ?? UPLOAD_ERR_NO_FILE) !== UPLOAD_ERR_NO_FILE;
                if ($hasFile) {
                    $data['file'] = SiteService::storeShot($_FILES['picture']);
                } elseif (!$row) {
                    throw new \RuntimeException('Choose a picture to upload.');
                }
                if ($row) {
                    DB::update('site_shots', $data, ['id' => $id]);
                    if ($hasFile) {
                        SiteService::deleteUpload((string)$row['file']);
                    }
                } else {
                    $id = DB::insert('site_shots', $data);
                }
                Audit::log('website_shot', 'site_shot', $id, null, ['caption' => $data['caption_en'], 'new_picture' => $hasFile]);
                flash('success', $hasFile ? 'Screenshot uploaded.' : 'Screenshot saved.');
                return 'shots';

            case 'shot_toggle':
                DB::query('UPDATE site_shots SET active = 1 - active WHERE id = ?', [(int)post('id')]);
                return 'shots';

            case 'shot_restore':
                // Put back the picture that came with FINCORE (only for the built-in screenshots).
                $row = DB::row('SELECT * FROM site_shots WHERE id = ? AND code IS NOT NULL', [(int)post('id')]);
                if ($row && is_file(FC_ROOT . '/public/site/img/' . $row['code'] . '.webp')) {
                    SiteService::deleteUpload((string)$row['file']);
                    DB::update('site_shots', ['file' => 'img/' . $row['code'] . '.webp'], ['id' => $row['id']]);
                    flash('success', 'The original picture is back.');
                }
                return 'shots';

            case 'shot_delete':
                $row = DB::row('SELECT * FROM site_shots WHERE id = ?', [(int)post('id')]);
                if ($row && $row['code'] !== null) {
                    throw new \RuntimeException('Built-in screenshots are used by the screen tour, so they can be hidden or replaced but not deleted.');
                }
                if ($row) {
                    DB::query('DELETE FROM site_shots WHERE id = ?', [$row['id']]);
                    SiteService::deleteUpload((string)$row['file']);
                    flash('success', 'Screenshot deleted.');
                }
                return 'shots';
        }
        return 'settings';
    }
}
