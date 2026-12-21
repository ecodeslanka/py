<?php
declare(strict_types=1);

final class SettingsController extends Controller
{
    public function index(): void
    {
        if (!can('shop.manage')) {
            $this->authorize('sms.manage');
            redirect(url('settings/sms'));
        }
        $shop = Tenant::shop();
        if (is_post()) {
            $name = trim((string)input('name'));
            if ($name === '') {
                throw new DomainException('Shop name is required.');
            }
            $prefs = json_decode((string)($shop['prefs'] ?? ''), true) ?: [];
            foreach (array_keys(InvoiceService::TYPES) as $t) {
                $p = strtoupper(preg_replace('/[^A-Za-z0-9]/', '', (string)input('prefix_' . $t, '')));
                $prefs['prefix_' . $t] = substr($p, 0, 8);
            }
            $prefs['print_size'] = input('print_size') === '80' ? '80' : 'a4';
            $data = [
                'name' => mb_substr($name, 0, 150), 'address' => trim((string)input('address')) ?: null,
                'phone' => trim((string)input('phone')) ?: null, 'email' => trim((string)input('email')) ?: null,
                'currency' => strtoupper(substr(preg_replace('/[^A-Za-z]/', '', (string)input('currency', 'LKR')), 0, 5)) ?: 'LKR',
                'invoice_footer' => trim((string)input('invoice_footer')) ?: null,
                'prefs' => json_encode($prefs), 'updated_at' => now(),
            ];
            if ($logo = Uploader::image('logo', 'logos')) {
                Uploader::delete($shop['logo']);
                $data['logo'] = $logo;
            } elseif (input('remove_logo') === '1') {
                Uploader::delete($shop['logo']);
                $data['logo'] = null;
            }
            DB::update('shops', $data, 'id = ?', [$this->shopId()]);
            Audit::log('shop.settings', 'shop', $this->shopId());
            flash('success', 'Shop settings saved.');
            redirect(url('settings'));
        }
        $this->render('settings/index', ['title' => 'Shop Settings', 'shop' => $shop, 'tab' => 'shop']);
    }

    public function sms(): void
    {
        $this->authorize('sms.manage');
        $shopId = $this->shopId();
        $s = SmsService::settings($shopId);
        if (is_post()) {
            $url = rtrim(trim((string)input('api_url', '')), '/');
            if ($url !== '' && !preg_match('#^https://[A-Za-z0-9.-]+(:\d+)?(/[A-Za-z0-9._/-]*)?$#', $url)) {
                throw new DomainException('API URL must be a valid https:// address.');
            }
            $data = [
                'shop_id' => $shopId, 'enabled' => input('enabled') === '1' ? 1 : 0, 'provider' => 'dialog_esms', 'api_url' => $url ?: null,
                'username' => trim((string)input('username')) ?: null, 'sender_mask' => mb_substr(trim((string)input('sender_mask')), 0, 30) ?: null,
                'send_on_create' => input('send_on_create') === '1' ? 1 : 0, 'send_on_payment' => input('send_on_payment') === '1' ? 1 : 0,
                'template' => mb_substr(trim((string)input('template')), 0, 600), 'updated_at' => now(),
                'password_enc' => $s['password_enc'] ?? null,
            ];
            $pw = (string)($_POST['password'] ?? '');
            if ($pw !== '') {
                $data['password_enc'] = Crypto::encrypt($pw);
            }
            DB::run('DELETE FROM shop_sms_settings WHERE shop_id = ?', [$shopId]);
            DB::insert('shop_sms_settings', $data);
            Audit::log('sms.settings', 'shop', $shopId, ['enabled' => $data['enabled']]);
            if (input('test_mobile')) {
                $mobile = Nic::normalizeMobile((string)input('test_mobile'));
                if (!$mobile) {
                    throw new DomainException('Test mobile number is not valid.');
                }
                [$ok, $msg] = SmsService::send(SmsService::settings($shopId), $mobile, 'TailorMate test message from ' . Tenant::shop()['name'], $shopId);
                flash($ok ? 'success' : 'error', $msg);
            } else {
                flash('success', 'SMS settings saved.');
            }
            redirect(url('settings/sms'));
        }
        $logs = DB::all('SELECT l.*, i.invoice_no FROM sms_logs l LEFT JOIN invoices i ON i.id = l.invoice_id WHERE l.shop_id = ? ORDER BY l.id DESC LIMIT 30', [$shopId]);
        $this->render('settings/sms', ['title' => 'SMS Settings', 's' => $s, 'logs' => $logs, 'tab' => 'sms']);
    }
}
