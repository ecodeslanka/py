<?php
declare(strict_types=1);

namespace App\Services;

use App\Core\Audit;
use App\Core\Auth;
use App\Core\DB;
use App\Core\Money;
use App\Core\Sequence;

/** Center (group) collection: build the meeting sheet and post a whole center's payments as one batch. */
final class CenterService
{
    /**
     * Every active loan of the center's members with what is due at the meeting.
     * Amounts are integer cents. "suggested" = arrears + today's installment, or the
     * next installment when it falls within the coming week (weekly center meetings).
     */
    public static function sheet(int $tenantId, int $centerId, string $date): array
    {
        [$w, $p] = Auth::branchScope('l.branch_id');
        $loans = DB::all("SELECT l.id, l.loan_no, l.status, l.customer_id, c.full_name, c.customer_no, c.nic, c.mobile, c.group_id,
                g.code group_code, g.name group_name
            FROM loans l JOIN customers c ON c.id = l.customer_id LEFT JOIN customer_groups g ON g.id = c.group_id
            WHERE l.tenant_id = ? AND c.center_id = ? AND l.status = 'active' AND $w
            ORDER BY g.code IS NULL, g.code, c.full_name, l.id", array_merge([$tenantId, $centerId], $p));
        $weekAhead = date('Y-m-d', strtotime($date . ' +6 days'));
        $groups = [];
        $totals = ['loans' => 0, 'due_now' => 0, 'arrears' => 0, 'suggested' => 0, 'outstanding' => 0, 'collected' => 0];
        foreach ($loans as $l) {
            $pos = LoanService::position((int)$l['id'], $date);
            $suggested = $pos['due_now'];
            if ($suggested === 0 && $pos['next_due'] !== null && $pos['next_due'] <= $weekAhead) {
                $suggested = $pos['next_due_amount'];
            }
            $suggested = min($suggested, $pos['total']);
            $collected = Money::toCents((string)DB::value("SELECT COALESCE(SUM(amount),0) FROM loan_transactions WHERE loan_id = ? AND txn_date = ? AND txn_type IN ('repayment','settlement') AND is_reversed = 0", [$l['id'], $date]));
            $row = [
                'loan_id' => (int)$l['id'], 'loan_no' => $l['loan_no'], 'customer_id' => (int)$l['customer_id'], 'name' => $l['full_name'],
                'customer_no' => $l['customer_no'], 'nic' => $l['nic'], 'mobile' => $l['mobile'],
                'due_now' => $pos['due_now'], 'arrears' => $pos['arrears'], 'outstanding' => $pos['total'], 'suggested' => $suggested,
                'next_due' => $pos['next_due'], 'next_due_amount' => $pos['next_due_amount'], 'days_overdue' => $pos['days_overdue'], 'collected' => $collected,
            ];
            $gk = $l['group_id'] ? (int)$l['group_id'] : 0;
            $groups[$gk] ??= ['id' => $gk, 'code' => $l['group_code'] ?? '', 'name' => $l['group_name'] ?? 'No group', 'rows' => [], 'suggested' => 0, 'collected' => 0];
            $groups[$gk]['rows'][] = $row;
            $groups[$gk]['suggested'] += $suggested;
            $groups[$gk]['collected'] += $collected;
            $totals['loans']++;
            foreach (['due_now', 'arrears', 'suggested', 'outstanding', 'collected'] as $k) {
                $totals[$k] += $row[$k];
            }
        }
        return ['groups' => array_values($groups), 'totals' => $totals, 'date' => $date];
    }

    /**
     * Post a center's payments. $amounts = [loan_id => "amount"]. Idempotent on $opts['key']:
     * a resubmitted form returns the existing batch instead of posting twice.
     *
     * @return array{batch_id:int, batch_no:string, posted:int, total:int, failed:string[], duplicate:bool}
     */
    public static function post(int $tenantId, array $center, string $date, array $amounts, array $opts): array
    {
        if ($date > today()) {
            throw new \RuntimeException('Collection date cannot be in the future.');
        }
        $key = preg_replace('/[^a-zA-Z0-9-]/', '', (string)($opts['key'] ?? '')) ?: uuid4();
        $key = mb_substr($key, 0, 80);
        $existing = DB::row('SELECT * FROM center_collections WHERE tenant_id = ? AND idempotency_key = ?', [$tenantId, $key]);
        if ($existing) {
            return ['batch_id' => (int)$existing['id'], 'batch_no' => $existing['batch_no'], 'posted' => 0, 'total' => 0, 'failed' => [], 'duplicate' => true];
        }
        $clean = [];
        foreach ($amounts as $loanId => $amt) {
            $amt = str_replace([',', ' '], '', (string)$amt);
            if ($amt === '' || !is_numeric($amt) || (float)$amt <= 0) {
                continue;
            }
            $clean[(int)$loanId] = $amt;
        }
        if (!$clean) {
            throw new \RuntimeException('Enter at least one amount to collect.');
        }
        $cashId = (int)($opts['cash_account_id'] ?? 0) ?: AccountingService::account($tenantId, 'CASH');
        $source = ($opts['source'] ?? 'cashier') === 'field' ? 'field' : 'cashier';
        $batchId = self::openBatch($tenantId, $center, $date, $key, $source, $opts['note'] ?? null, $opts['attendance'] ?? null);
        $batchNo = (string)DB::value('SELECT batch_no FROM center_collections WHERE id = ?', [$batchId]);
        $posted = 0;
        $total = 0;
        $failed = [];
        foreach ($clean as $loanId => $amt) {
            $loan = DB::row('SELECT l.id, l.loan_no FROM loans l JOIN customers c ON c.id = l.customer_id WHERE l.id = ? AND l.tenant_id = ? AND c.center_id = ?', [$loanId, $tenantId, $center['id']]);
            if (!$loan) {
                $failed[] = "loan #$loanId is not in this center";
                continue;
            }
            try {
                $txnId = LoanService::repay($tenantId, $loanId, [
                    'amount' => $amt, 'date' => $date, 'method' => 'cash', 'cash_account_id' => $cashId,
                    'idempotency_key' => 'cc' . $batchId . '-' . $loanId, 'source' => $source === 'field' ? 'mobile' : 'web',
                    'notes' => 'Center collection ' . $batchNo . ' · ' . $center['name'],
                ]);
                DB::update('loan_transactions', ['collection_batch_id' => $batchId], ['id' => $txnId]);
                $posted++;
                $total += Money::toCents($amt);
            } catch (\RuntimeException $e) {
                $failed[] = $loan['loan_no'] . ': ' . $e->getMessage();
            }
        }
        self::recalc($batchId, count($failed));
        Audit::log('center_collection', 'center_collection', $batchId, null, ['center' => $center['code'], 'batch' => $batchNo, 'posted' => $posted, 'total' => Money::fromCents($total), 'failed' => $failed]);
        return ['batch_id' => $batchId, 'batch_no' => $batchNo, 'posted' => $posted, 'total' => $total, 'failed' => $failed, 'duplicate' => false];
    }

    /** Find or create the batch for a key (used by the cashier screen and by field-app sync). */
    public static function openBatch(int $tenantId, array $center, string $date, string $key, string $source, ?string $note = null, ?int $attendance = null, ?int $collectedBy = null): int
    {
        $id = DB::value('SELECT id FROM center_collections WHERE tenant_id = ? AND idempotency_key = ?', [$tenantId, $key]);
        if ($id) {
            return (int)$id;
        }
        try {
            return DB::insert('center_collections', [
                'tenant_id' => $tenantId, 'center_id' => $center['id'], 'branch_id' => $center['branch_id'],
                'batch_no' => Sequence::next($tenantId, 'center_batch', 'CC'), 'collection_date' => $date, 'collected_by' => $collectedBy ?? Auth::id(),
                'source' => $source, 'note' => $note, 'attendance' => $attendance, 'idempotency_key' => $key,
            ]);
        } catch (\PDOException $e) {
            // Lost a race with a parallel request using the same key.
            $id = DB::value('SELECT id FROM center_collections WHERE tenant_id = ? AND idempotency_key = ?', [$tenantId, $key]);
            if ($id) {
                return (int)$id;
            }
            throw $e;
        }
    }

    /** Attach a (field-synced) receipt to its center batch. */
    public static function attach(int $tenantId, int $txnId, int $loanId, string $batchKey, string $date): void
    {
        $center = DB::row('SELECT ce.* FROM loans l JOIN customers c ON c.id = l.customer_id JOIN centers ce ON ce.id = c.center_id WHERE l.id = ? AND l.tenant_id = ?', [$loanId, $tenantId]);
        if (!$center) {
            return;
        }
        $key = 'fld-' . mb_substr(preg_replace('/[^a-zA-Z0-9-]/', '', $batchKey), 0, 60) . '-' . $center['id'];
        $batchId = self::openBatch($tenantId, $center, $date, $key, 'field');
        DB::update('loan_transactions', ['collection_batch_id' => $batchId], ['id' => $txnId, 'tenant_id' => $tenantId]);
        self::recalc($batchId);
    }

    public static function recalc(int $batchId, ?int $failed = null): void
    {
        $r = DB::row('SELECT COUNT(*) n, COALESCE(SUM(amount),0) total FROM loan_transactions WHERE collection_batch_id = ? AND is_reversed = 0', [$batchId]);
        $upd = ['items_count' => (int)$r['n'], 'total_amount' => $r['total']];
        if ($failed !== null) {
            $upd['failed_count'] = $failed;
        }
        DB::update('center_collections', $upd, ['id' => $batchId]);
    }
}
