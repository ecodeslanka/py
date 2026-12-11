<?php
declare(strict_types=1);

namespace App\Controllers;

use App\Core\Audit;
use App\Core\Settings;
use App\Services\DomainService;

/** Platform admin > Domains: own addresses for the website, the loan system and the phone app. */
final class DomainController extends Controller
{
    public function index(): void
    {
        if (is_post()) {
            $vals = [];
            $errors = [];
            foreach (DomainService::KINDS as $k) {
                $v = DomainService::clean((string)post('domain_' . $k));
                if ($v === null) {
                    $errors[] = 'The ' . $k . ' address is not a valid domain name (example: ' . $k . '.yourcompany.lk).';
                }
                $vals[$k] = (string)$v;
            }
            $used = array_filter($vals);
            if (count($used) !== count(array_unique($used))) {
                $errors[] = 'Each part needs a different address.';
            }
            // Never cut off the address the admin is using now.
            $here = DomainService::current();
            foreach (['site', 'app'] as $k) {
                if ($vals[$k] !== '' && ($vals[$k] === $here || 'www.' . $vals[$k] === $here) && $vals['system'] === '') {
                    $errors[] = 'You are using ' . $here . ' right now. Set a system address first, or use another address for the ' . $k . '.';
                }
            }
            if ($errors) {
                flash('danger', implode(' ', $errors));
            } else {
                foreach ($vals as $k => $v) {
                    Settings::setPlatform('domain_' . $k, $v);
                }
                Audit::log('domains', 'platform', null, null, $vals);
                flash('success', 'Domains saved.');
            }
            redirect('admin/domains');
        }
        $vals = [];
        foreach (DomainService::KINDS as $k) {
            $vals[$k] = DomainService::host($k);
        }
        $this->render('admin/domains', ['title' => 'Domains', 'd' => $vals, 'here' => DomainService::current()]);
    }
}
