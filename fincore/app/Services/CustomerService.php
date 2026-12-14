<?php
declare(strict_types=1);

namespace App\Services;

use App\Core\Auth;
use App\Core\DB;
use App\Core\Nic;
use App\Core\Settings;

/** Customer data checks shared by the web form and the FINCORE Field app. */
final class CustomerService
{
    /**
     * Normalise and validate customer fields. Returns [$data, $errors].
     * Fields that are not set are treated as empty.
     */
    public static function prepare(int $tid, array $d, ?array $existing, bool $nicOverride = false, bool $dupOverride = false): array
    {
        foreach (['status', 'id_type', 'language', 'gender', 'full_name', 'mobile', 'branch_id', 'officer_id', 'center_id', 'group_id', 'monthly_income', 'monthly_expenses', 'nic', 'dob'] as $k) {
            $d[$k] ??= null;
        }
        $d['status'] = in_array($d['status'], ['active', 'inactive', 'blacklisted'], true) ? $d['status'] : 'active';
        $d['id_type'] = in_array($d['id_type'], ['nic', 'passport', 'driving_licence', 'other'], true) ? $d['id_type'] : 'nic';
        $d['language'] = in_array($d['language'], ['en', 'si', 'ta'], true) ? $d['language'] : 'en';
        $d['gender'] = in_array($d['gender'], ['male', 'female', 'other'], true) ? $d['gender'] : null;
        $errors = [];
        if (!$d['full_name']) {
            $errors[] = 'Full name is required.';
        } else {
            $d['full_name'] = preg_replace('/\s+/u', ' ', trim($d['full_name']));
            // Name with initials and preferred name are filled in from the full name when left empty.
            if (empty($d['initials'])) {
                $d['initials'] = NameService::withInitials($d['full_name']) ?: null;
            }
            if (empty($d['preferred_name'])) {
                $d['preferred_name'] = NameService::preferred($d['full_name']) ?: null;
            }
        }
        if (!$d['mobile'] || !preg_match('/^(?:\+?94|0)?7\d{8}$/', preg_replace('/[\s-]/', '', $d['mobile']))) {
            $errors[] = 'A valid Sri Lankan mobile number is required (e.g. 0771234567).';
        }
        if (!$d['branch_id'] || !Auth::canAccessBranch($d['branch_id']) || !DB::value('SELECT id FROM branches WHERE id = ? AND tenant_id = ?', [$d['branch_id'], $tid])) {
            $errors[] = 'Select a valid branch.';
        }
        if ($d['officer_id'] && !DB::value('SELECT id FROM users WHERE id = ? AND tenant_id = ?', [$d['officer_id'], $tid])) {
            $d['officer_id'] = null;
        }
        $d['center_id'] = $d['center_id'] ? (int)$d['center_id'] : null;
        $d['group_id'] = $d['group_id'] ? (int)$d['group_id'] : null;
        if ($d['center_id']) {
            $ctr = DB::row("SELECT id, branch_id FROM centers WHERE id = ? AND tenant_id = ? AND status = 'active'", [$d['center_id'], $tid]);
            if (!$ctr || !Auth::canAccessBranch($ctr['branch_id'])) {
                $errors[] = 'Select a valid center.';
            } elseif ((int)$ctr['branch_id'] !== (int)$d['branch_id']) {
                $errors[] = 'The center belongs to a different branch than the customer.';
            }
        }
        if ($d['group_id'] && (!$d['center_id'] || !DB::value('SELECT id FROM customer_groups WHERE id = ? AND center_id = ? AND tenant_id = ?', [$d['group_id'], $d['center_id'], $tid]))) {
            $d['group_id'] = null;
        }
        foreach (['monthly_income', 'monthly_expenses'] as $m) {
            if ($d[$m] !== null && !is_numeric(str_replace(',', '', $d[$m]))) {
                $errors[] = 'Income and expenses must be numbers.';
            } elseif ($d[$m] !== null) {
                $d[$m] = str_replace(',', '', $d[$m]);
            }
        }
        if ($d['nic']) {
            $d['nic'] = Nic::normalize($d['nic']);
            if ($d['id_type'] === 'nic') {
                $parsed = Nic::parse($d['nic']);
                $mode = Settings::get($tid, 'nic_validation');
                if (!$parsed && $mode === 'strict' && !$nicOverride) {
                    $errors[] = 'NIC number format is invalid. Tick "authorised exception" to save anyway.';
                }
                if ($parsed) {
                    $d['dob'] = $d['dob'] ?: $parsed['dob'];
                    $d['gender'] = $d['gender'] ?: $parsed['gender'];
                }
            }
            $dupNic = DB::value('SELECT customer_no FROM customers WHERE tenant_id = ? AND nic = ? AND deleted_at IS NULL AND id <> ?', [$tid, $d['nic'], $existing['id'] ?? 0]);
            if ($dupNic && !$dupOverride) {
                $errors[] = "A customer with this NIC already exists ($dupNic). Tick \"reviewed duplicate warning\" to continue.";
            }
        } elseif ($d['id_type'] === 'nic') {
            $errors[] = 'NIC number is required (or choose another ID type).';
        }
        if ($d['dob'] && !strtotime($d['dob'])) {
            $d['dob'] = null;
        }
        return [$d, $errors];
    }

    /** Distance in metres between two GPS points. */
    public static function distance(float $lat1, float $lng1, float $lat2, float $lng2): float
    {
        $r = 6371000;
        $dl = deg2rad($lat2 - $lat1);
        $dn = deg2rad($lng2 - $lng1);
        $a = sin($dl / 2) ** 2 + cos(deg2rad($lat1)) * cos(deg2rad($lat2)) * sin($dn / 2) ** 2;
        return 2 * $r * asin(min(1, sqrt($a)));
    }

    public static function validGeo($lat, $lng): bool
    {
        return is_numeric($lat) && is_numeric($lng) && abs((float)$lat) <= 90 && abs((float)$lng) <= 180 && !((float)$lat == 0.0 && (float)$lng == 0.0);
    }
}
