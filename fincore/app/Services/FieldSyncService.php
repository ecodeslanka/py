<?php
declare(strict_types=1);

namespace App\Services;

use App\Core\Audit;
use App\Core\Auth;
use App\Core\DB;
use App\Core\Money;
use App\Core\Sequence;
use App\Core\Upload;

/**
 * Applies entries made offline on an officer's phone (FINCORE Field app and the older field page).
 * Every entry carries a client_uuid used as its idempotency key: sending the same entry twice
 * (a retry after a dropped connection) never creates a second receipt, customer or photo.
 *
 * Entry types: payment, visit, customer (new registration), location (customer GPS pin), photo.
 * Results: synced | duplicate | failed (with error) | retry (waiting for another entry, e.g. a
 * photo of a customer whose registration has not been applied yet).
 */
final class FieldSyncService
{
    public const TYPES = ['payment', 'visit', 'customer', 'location', 'photo', 'savings'];
    private const DOC_TYPES = ['photo', 'nic_front', 'nic_back', 'utility_bill', 'income_proof', 'business_reg', 'other'];

    /** Apply a batch; customers are applied first so photos and pins sent with them can find them. */
    public static function apply(int $tid, int $uid, ?string $device, array $items): array
    {
        $order = ['customer' => 0, 'location' => 1, 'photo' => 2, 'payment' => 3, 'visit' => 3, 'savings' => 3];
        $idx = array_keys($items);
        usort($idx, fn($a, $b) => [($order[$items[$a]['type'] ?? 'payment'] ?? 3), $a] <=> [($order[$items[$b]['type'] ?? 'payment'] ?? 3), $b]);
        $out = [];
        foreach ($idx as $i) {
            $out[$i] = self::one($tid, $uid, $device, is_array($items[$i]) ? $items[$i] : []);
        }
        ksort($out);
        if ($items) {
            Audit::log('field_sync', 'collection_sync', null, null, ['items' => count($items), 'device' => $device]);
        }
        return array_values($out);
    }

    public static function one(int $tid, int $uid, ?string $device, array $it): array
    {
        $uuid = preg_replace('/[^a-zA-Z0-9-]/', '', (string)($it['client_uuid'] ?? ''));
        $type = in_array($it['type'] ?? 'payment', self::TYPES, true) ? ($it['type'] ?? 'payment') : 'payment';
        if (strlen($uuid) < 8) {
            return ['client_uuid' => $uuid, 'status' => 'failed', 'error' => 'Missing client id'];
        }
        $prior = DB::row("SELECT * FROM collection_sync_logs WHERE tenant_id = ? AND client_uuid = ? AND status IN ('synced','duplicate','resolved') ORDER BY id LIMIT 1", [$tid, $uuid]);
        if ($prior) {
            return self::result($uuid, 'duplicate', $prior['txn_id'] ? (int)$prior['txn_id'] : null, $prior['ref_id'] ? (int)$prior['ref_id'] : null, $type);
        }
        $log = $it;
        if (isset($log['data']) && is_string($log['data'])) {
            $log['data'] = '[file ' . strlen($log['data']) . ' chars]';
        }
        $payload = json_encode($log, JSON_UNESCAPED_UNICODE);
        $txnId = null;
        $refId = null;
        try {
            $date = preg_match('/^\d{4}-\d{2}-\d{2}$/', (string)($it['date'] ?? '')) && $it['date'] <= today() ? $it['date'] : today();
            if ($type === 'customer') {
                $refId = self::customer($tid, $uid, $it);
                $status = 'synced';
            } elseif ($type === 'location' || $type === 'photo') {
                $refId = self::customerRef($tid, $it);
                if ($refId === null) {
                    return ['client_uuid' => $uuid, 'status' => 'retry', 'error' => 'Waiting for the customer registration to sync.'];
                }
                $type === 'location' ? self::location($tid, $uid, $refId, $it) : self::photo($tid, $uid, $refId, $it);
                $status = 'synced';
            } elseif ($type === 'savings') {
                $acc = self::savingsAccount($tid, $it);
                if ($acc === null) {
                    return ['client_uuid' => $uuid, 'status' => 'retry', 'error' => 'Waiting for the customer registration to sync.'];
                }
                $key = 'off-' . $uuid;
                $existing = DB::value('SELECT id FROM savings_transactions WHERE tenant_id = ? AND idempotency_key = ?', [$tid, $key]);
                $refId = SavingsService::post($tid, $acc, 'deposit', ['amount' => (string)($it['amount'] ?? '0'), 'date' => $date, 'method' => 'cash',
                    'cash_account_id' => AccountingService::account($tid, 'CASH'), 'reference' => 'Field ' . substr($uuid, 0, 8), 'idempotency_key' => $key, 'source' => 'offline',
                    'notes' => mb_substr((string)($it['note'] ?? ''), 0, 200) ?: null]);
                $status = $existing ? 'duplicate' : 'synced';
            } else {
                [$txnId, $status] = self::collection($tid, $uid, $uuid, $type, $date, $it);
            }
            DB::insert('collection_sync_logs', ['tenant_id' => $tid, 'user_id' => $uid, 'device_id' => $device, 'client_uuid' => $uuid, 'kind' => $type,
                'payload' => $payload, 'status' => $status, 'txn_id' => $txnId, 'ref_id' => $refId]);
            // Earlier failed tries of this entry (e.g. fixed on the phone and sent again) no longer need attention.
            DB::query("UPDATE collection_sync_logs SET status = 'resolved', error = LEFT(CONCAT('Synced on a later try. ', COALESCE(error,'')), 255) WHERE tenant_id = ? AND client_uuid = ? AND status = 'failed'", [$tid, $uuid]);
            return self::result($uuid, $status, $txnId, $refId, $type);
        } catch (\Throwable $e) {
            $msg = $e instanceof \RuntimeException || $e instanceof \InvalidArgumentException ? $e->getMessage() : 'Server error';
            if (!($e instanceof \RuntimeException) && !($e instanceof \InvalidArgumentException)) {
                error_log('[sync] ' . $e->getMessage() . ' @ ' . $e->getFile() . ':' . $e->getLine());
            }
            DB::insert('collection_sync_logs', ['tenant_id' => $tid, 'user_id' => $uid, 'device_id' => $device, 'client_uuid' => $uuid, 'kind' => $type,
                'payload' => $payload, 'status' => 'failed', 'error' => mb_substr($msg, 0, 255)]);
            return ['client_uuid' => $uuid, 'status' => 'failed', 'error' => $msg];
        }
    }

    private static function result(string $uuid, string $status, ?int $txnId, ?int $refId, string $type): array
    {
        $r = ['client_uuid' => $uuid, 'status' => $status, 'txn_id' => $txnId];
        if ($txnId) {
            $r['receipt_no'] = DB::value('SELECT txn_no FROM loan_transactions WHERE id = ?', [$txnId]);
        }
        if ($type === 'savings' && $refId) {
            $sv = DB::row('SELECT t.txn_no, t.balance_after, s.account_no FROM savings_transactions t JOIN savings_accounts s ON s.id = t.account_id WHERE t.id = ?', [$refId]);
            $r['receipt_no'] = $sv['txn_no'] ?? null;
            $r['account_no'] = $sv['account_no'] ?? null;
            $r['balance'] = $sv['balance_after'] ?? null;
        }
        if ($type === 'customer' && $refId) {
            $c = DB::row('SELECT id, customer_no FROM customers WHERE id = ?', [$refId]);
            $r['customer_id'] = $c ? (int)$c['id'] : null;
            $r['customer_no'] = $c['customer_no'] ?? null;
        }
        return $r;
    }

    /** Payment and/or visit outcome for a loan. Returns [txn id, status]. */
    private static function collection(int $tid, int $uid, string $uuid, string $type, string $date, array $it): array
    {
        $loanId = (int)($it['loan_id'] ?? 0);
        $loan = DB::row('SELECT id, branch_id, status FROM loans WHERE id = ? AND tenant_id = ?', [$loanId, $tid]);
        if (!$loan || !Auth::canAccessBranch($loan['branch_id'])) {
            throw new \RuntimeException('Loan not found or not in your branch.');
        }
        $txnId = null;
        $status = 'synced';
        if ($type === 'payment') {
            if (!Auth::can('payments.create')) {
                throw new \RuntimeException('You are not allowed to record payments.');
            }
            $key = 'off-' . $uuid;
            $existing = DB::value('SELECT id FROM loan_transactions WHERE tenant_id = ? AND idempotency_key = ?', [$tid, $key]);
            $txnId = LoanService::repay($tid, $loanId, [
                'amount' => (string)($it['amount'] ?? '0'), 'date' => $date, 'method' => 'cash', 'cash_account_id' => AccountingService::account($tid, 'CASH'),
                'reference' => 'Field ' . substr($uuid, 0, 8), 'idempotency_key' => $key, 'source' => 'offline',
                'notes' => mb_substr((string)($it['note'] ?? ''), 0, 200) ?: null,
            ]);
            $status = $existing ? 'duplicate' : 'synced';
            if (!empty($it['center_batch'])) {
                CenterService::attach($tid, $txnId, $loanId, (string)$it['center_batch'], $date);
            }
        }
        $outcome = $it['outcome'] ?? ($type === 'payment' ? 'paid' : null);
        if ($outcome && in_array($outcome, ['paid', 'partial', 'promise', 'not_home', 'refused', 'other'], true)) {
            $ptpDate = preg_match('/^\d{4}-\d{2}-\d{2}$/', (string)($it['ptp_date'] ?? '')) ? $it['ptp_date'] : null;
            $ptpAmt = $ptpDate && is_numeric($it['ptp_amount'] ?? null) ? Money::fromCents(Money::toCents($it['ptp_amount'])) : null;
            $geo = CustomerService::validGeo($it['lat'] ?? null, $it['lng'] ?? null);
            DB::insert('collection_visits', [
                'tenant_id' => $tid, 'loan_id' => $loanId, 'officer_id' => $uid, 'visit_date' => $date, 'outcome' => $outcome,
                'ptp_date' => $ptpDate, 'ptp_amount' => $ptpAmt, 'note' => mb_substr((string)($it['note'] ?? ''), 0, 255) ?: null,
                'lat' => $geo ? round((float)$it['lat'], 7) : null, 'lng' => $geo ? round((float)$it['lng'], 7) : null,
            ]);
            if ($outcome === 'promise' && $ptpDate) {
                $case = DB::value("SELECT id FROM recovery_cases WHERE loan_id = ? AND status <> 'closed' ORDER BY id DESC LIMIT 1", [$loanId]);
                DB::insert('recovery_actions', ['tenant_id' => $tid, 'case_id' => $case ?: null, 'loan_id' => $loanId, 'action_type' => 'visit',
                    'outcome' => 'Promise to pay (field) ' . mb_substr((string)($it['note'] ?? ''), 0, 200), 'ptp_date' => $ptpDate, 'ptp_amount' => $ptpAmt, 'ptp_status' => 'pending', 'user_id' => $uid]);
            }
        }
        return [$txnId, $status];
    }

    /** New customer registered on the phone. Returns the customer id. */
    private static function customer(int $tid, int $uid, array $it): int
    {
        if (!Auth::can('customers.create')) {
            throw new \RuntimeException('You are not allowed to register customers.');
        }
        $in = is_array($it['customer'] ?? null) ? $it['customer'] : [];
        $fields = ['title', 'full_name', 'initials', 'preferred_name', 'name_local', 'id_type', 'nic', 'dob', 'gender', 'mobile', 'mobile2', 'email', 'language',
            'perm_address', 'curr_address', 'district', 'ds_division', 'gn_division', 'occupation', 'employer', 'monthly_income', 'monthly_expenses',
            'emergency_name', 'emergency_phone', 'emergency_relation', 'branch_id', 'center_id', 'group_id'];
        $d = [];
        foreach ($fields as $f) {
            $v = $in[$f] ?? null;
            $v = is_scalar($v) ? trim((string)$v) : null;
            $d[$f] = $v === null || $v === '' ? null : mb_substr($v, 0, 255);
        }
        $d['branch_id'] = $d['branch_id'] ?: (Auth::user()['primary_branch_id'] ?? null);
        if ($d['center_id'] && !$d['branch_id']) {
            $d['branch_id'] = DB::value('SELECT branch_id FROM centers WHERE id = ? AND tenant_id = ?', [$d['center_id'], $tid]);
        }
        $d['officer_id'] = $uid;
        $d['status'] = 'active';
        $d['sms_opt_in'] = empty($in['sms_opt_out']) ? 1 : 0;
        [$d, $errors] = CustomerService::prepare($tid, $d, null, !empty($in['nic_override']), !empty($in['dup_override']));
        if ($errors) {
            throw new \RuntimeException(implode(' ', $errors));
        }
        if (CustomerService::validGeo($in['lat'] ?? null, $in['lng'] ?? null)) {
            $d['geo_lat'] = round((float)$in['lat'], 7);
            $d['geo_lng'] = round((float)$in['lng'], 7);
            $d['geo_accuracy'] = is_numeric($in['acc'] ?? null) ? min(65535, (int)$in['acc']) : null;
            $d['geo_at'] = date('Y-m-d H:i:s');
            $d['geo_by'] = $uid;
        }
        $d['tenant_id'] = $tid;
        $d['customer_no'] = Sequence::forTenant($tid, 'customer');
        $d['created_by'] = $uid;
        $id = DB::insert('customers', $d);
        Audit::log('customer_created', 'customer', $id, null, ['customer_no' => $d['customer_no'], 'name' => $d['full_name'], 'source' => 'field app']);
        try {
            SavingsService::afterCustomerCreated($tid, $id, 'auto', $uid);
        } catch (\Throwable $e) {
            error_log('[savings] auto-create failed: ' . $e->getMessage());
        }
        if (!empty($in['dup_override'])) {
            Audit::log('duplicate_warning_overridden', 'customer', $id, null, ['nic' => $d['nic'], 'mobile' => $d['mobile']]);
        }
        return $id;
    }

    /** Savings account for a deposit from the phone; opens one when the customer has none. Null = customer not synced yet. */
    private static function savingsAccount(int $tid, array $it): ?int
    {
        if (!SavingsService::enabled($tid)) {
            throw new \RuntimeException('Savings accounts are not turned on for this company.');
        }
        if (!Auth::can('savings.deposit')) {
            throw new \RuntimeException('You are not allowed to take savings deposits.');
        }
        if (!empty($it['account_id'])) {
            $a = SavingsService::account($tid, (int)$it['account_id']);
            if (!$a) {
                throw new \RuntimeException('Savings account not found.');
            }
            return (int)$a['id'];
        }
        $cid = self::customerRef($tid, $it);
        if ($cid === null) {
            return null;
        }
        return SavingsService::open($tid, $cid, 'app');
    }

    /** Customer id from customer_id, or from customer_ref (the client_uuid of a registration sent earlier). Null = not synced yet. */
    private static function customerRef(int $tid, array $it): ?int
    {
        if (!empty($it['customer_id'])) {
            $c = DB::row('SELECT id, branch_id FROM customers WHERE id = ? AND tenant_id = ? AND deleted_at IS NULL', [(int)$it['customer_id'], $tid]);
            if (!$c || !Auth::canAccessBranch($c['branch_id'])) {
                throw new \RuntimeException('Customer not found or not in your branch.');
            }
            return (int)$c['id'];
        }
        $ref = preg_replace('/[^a-zA-Z0-9-]/', '', (string)($it['customer_ref'] ?? ''));
        if ($ref === '') {
            throw new \RuntimeException('Customer missing.');
        }
        $id = DB::value("SELECT ref_id FROM collection_sync_logs WHERE tenant_id = ? AND client_uuid = ? AND kind = 'customer' AND status IN ('synced','duplicate','resolved') AND ref_id IS NOT NULL LIMIT 1", [$tid, $ref]);
        return $id ? (int)$id : null;
    }

    private static function location(int $tid, int $uid, int $customerId, array $it): void
    {
        if (!Auth::can('customers.edit') && !Auth::can('collections.field') && !Auth::can('customers.create')) {
            throw new \RuntimeException('You are not allowed to change customer locations.');
        }
        if (!CustomerService::validGeo($it['lat'] ?? null, $it['lng'] ?? null)) {
            throw new \RuntimeException('Invalid GPS position.');
        }
        $old = DB::row('SELECT geo_lat, geo_lng FROM customers WHERE id = ?', [$customerId]);
        $new = ['geo_lat' => round((float)$it['lat'], 7), 'geo_lng' => round((float)$it['lng'], 7),
            'geo_accuracy' => is_numeric($it['acc'] ?? null) ? min(65535, (int)$it['acc']) : null, 'geo_at' => date('Y-m-d H:i:s'), 'geo_by' => $uid];
        DB::update('customers', $new, ['id' => $customerId, 'tenant_id' => $tid]);
        Audit::log('customer_location', 'customer', $customerId, $old, $new);
    }

    private static function photo(int $tid, int $uid, int $customerId, array $it): void
    {
        if (!Auth::can('customers.documents') && !Auth::can('customers.create')) {
            throw new \RuntimeException('You are not allowed to add customer documents.');
        }
        $bytes = base64_decode(preg_replace('/^data:[^,]+,/', '', (string)($it['data'] ?? '')), true);
        if ($bytes === false || strlen($bytes) < 100) {
            throw new \RuntimeException('The photo is empty or damaged.');
        }
        $docType = in_array($it['doc_type'] ?? 'photo', self::DOC_TYPES, true) ? $it['doc_type'] : 'photo';
        $meta = Upload::storeData($bytes, $docType . '.jpg', $tid);
        $docId = DB::insert('customer_documents', ['tenant_id' => $tid, 'customer_id' => $customerId, 'doc_type' => $docType, 'uploaded_by' => $uid] + $meta);
        Audit::log('document_uploaded', 'customer_document', $docId, null, ['customer_id' => $customerId, 'type' => $docType, 'source' => 'field app']);
        if ($docType === 'photo') {
            DB::update('customers', ['photo_doc_id' => $docId], ['id' => $customerId, 'tenant_id' => $tid]);
        }
    }
}
