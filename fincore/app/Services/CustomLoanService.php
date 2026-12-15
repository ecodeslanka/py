<?php
declare(strict_types=1);

namespace App\Services;

use App\Core\Auth;
use App\Core\DB;
use App\Core\Money;

/**
 * Loans with custom terms (no loan product). Every company has one hidden product "Custom loan" (is_custom = 1);
 * each custom application gets its own version of it holding exactly the terms that were entered.
 */
final class CustomLoanService
{
    public const CODE = 'CUSTOM';

    /** Form field => [version column, default]. */
    public const FIELDS = [
        'c_method'          => ['interest_method', 'flat'],
        'c_rate'            => ['interest_rate', '24'],
        'c_rate_period'     => ['rate_period', 'annual'],
        'c_fee_type'        => ['processing_fee_type', 'percent'],
        'c_fee'             => ['processing_fee', '0'],
        'c_doc_fee'         => ['documentation_fee', '0'],
        'c_service_fee'     => ['service_fee', '0'],
        'c_insurance_fee'   => ['insurance_fee', '0'],
        'c_fee_collection'  => ['fee_collection', 'upfront'],
        'c_penalty_type'    => ['penalty_type', 'none'],
        'c_penalty_rate'    => ['penalty_rate', '0'],
        'c_grace'           => ['grace_days', '3'],
        'c_early_pct'       => ['early_settlement_pct', '0'],
        'c_savings_type'    => ['savings_type', 'none'],
        'c_savings'         => ['savings_value', '0'],
        'c_balance_basis'   => ['balance_basis', 'total'],
        'c_rounding'        => ['rental_rounding', '0'],
        'c_guarantors'      => ['required_guarantors', '0'],
        'c_notes'           => ['notes', ''],
    ];

    /** Default form values, or the values stored in an existing custom version. */
    public static function formValues(?array $version = null): array
    {
        $out = [];
        foreach (self::FIELDS as $f => [$col, $def]) {
            $v = $version[$col] ?? $def;
            $out[$f] = is_numeric($v) && str_contains((string)$v, '.') ? rtrim(rtrim((string)$v, '0'), '.') : (string)$v;
        }
        return $out;
    }

    /** Validate custom terms from input. Returns [version columns, errors]. */
    public static function terms(array $in): array
    {
        $v = fn(string $f) => trim(str_replace(',', '', (string)($in[$f] ?? self::FIELDS[$f][1])));
        $err = [];
        $num = function (string $f, string $label, float $max) use ($v, &$err): string {
            $x = $v($f) === '' ? '0' : $v($f);
            if (!is_numeric($x) || (float)$x < 0 || (float)$x > $max) {
                $err[] = "$label must be a number from 0 to " . rtrim(rtrim(number_format($max, 2, '.', ''), '0'), '.') . '.';
                return '0';
            }
            return $x;
        };
        $pick = function (string $f, array $allowed, string $label) use ($v, &$err): string {
            $x = $v($f);
            if (!in_array($x, $allowed, true)) {
                $err[] = "Choose a valid $label.";
                return $allowed[0];
            }
            return $x;
        };
        $t = [
            'interest_method' => $pick('c_method', ['flat', 'reducing', 'bullet'], 'interest method'),
            'rate_period' => $pick('c_rate_period', ['annual', 'monthly'], 'rate period'),
            'processing_fee_type' => $pick('c_fee_type', ['percent', 'fixed'], 'processing fee type'),
            'fee_collection' => $pick('c_fee_collection', ['upfront', 'financed', 'separate'], 'fee collection'),
            'penalty_type' => $pick('c_penalty_type', ['none', 'percent_month', 'fixed_day'], 'penalty type'),
        ];
        $t['savings_type'] = $pick('c_savings_type', ['none', 'percent', 'fixed'], 'savings type');
        $t['savings_value'] = $t['savings_type'] === 'none' ? '0' : $num('c_savings', 'Compulsory savings', $t['savings_type'] === 'percent' ? 50 : 100000000);
        $t['balance_basis'] = $pick('c_balance_basis', ['total', 'principal'], 'schedule balance');
        $t['rental_rounding'] = (int)$pick('c_rounding', array_map('strval', \App\Controllers\ProductController::ROUNDING), 'rental rounding');
        $t['interest_rate'] = $num('c_rate', 'Interest rate', $t['rate_period'] === 'monthly' ? 20 : 240);
        $t['processing_fee'] = $num('c_fee', 'Processing fee', $t['processing_fee_type'] === 'percent' ? 25 : 100000000);
        $t['documentation_fee'] = $num('c_doc_fee', 'Documentation fee', 100000000);
        $t['service_fee'] = $num('c_service_fee', 'Service fee', 100000000);
        $t['insurance_fee'] = $num('c_insurance_fee', 'Insurance fee', 100000000);
        $t['penalty_rate'] = $t['penalty_type'] === 'none' ? '0' : $num('c_penalty_rate', 'Penalty rate', $t['penalty_type'] === 'percent_month' ? 20 : 1000000);
        $t['grace_days'] = (int)$num('c_grace', 'Grace days', 90);
        $t['early_settlement_pct'] = $num('c_early_pct', 'Early settlement charge', 25);
        $t['required_guarantors'] = (int)$num('c_guarantors', 'Guarantors required', 5);
        $t['notes'] = mb_substr($v('c_notes'), 0, 500) ?: null;
        return [$t, $err];
    }

    /** The company's hidden "Custom loan" product (created on first use). */
    public static function productId(int $tenantId): int
    {
        $id = DB::value('SELECT id FROM loan_products WHERE tenant_id = ? AND is_custom = 1', [$tenantId]);
        if ($id) {
            return (int)$id;
        }
        $code = self::CODE;
        $n = 1;
        while (DB::value('SELECT id FROM loan_products WHERE tenant_id = ? AND code = ?', [$tenantId, $code])) {
            $code = self::CODE . (++$n);
        }
        return DB::insert('loan_products', ['tenant_id' => $tenantId, 'code' => $code, 'name' => 'Custom loan', 'category' => 'custom',
            'description' => 'Loans with terms entered on the application (no product)', 'status' => 'active', 'is_custom' => 1]);
    }

    /** Build a full version row (also used for the preview) from validated terms and the requested loan. */
    public static function versionRow(array $terms, string $amount, int $term, string $freq): array
    {
        return $terms + [
            'min_amount' => '1.00', 'max_amount' => Money::fromCents(max(100, Money::toCents($amount))), 'default_amount' => Money::fromCents(Money::toCents($amount)),
            'min_term' => 1, 'max_term' => max(1, $term), 'frequencies' => $freq, 'allow_partial' => 1, 'allow_advance' => 1, 'allow_reschedule' => 1,
            'allocation_order' => 'penalty,fee,interest,principal', 'approval_levels' => 1, 'first_due_rule' => 'one_period', 'due_day' => null,
            'min_age' => null, 'max_age' => null, 'required_documents' => null,
        ];
    }

    /**
     * Store the terms for an application: updates the application's own custom version when it already has one
     * (a custom version is never shared), otherwise adds a new version. Returns [product_id, version_id].
     */
    public static function save(int $tenantId, ?int $currentVersionId, array $terms, string $amount, int $term, string $freq): array
    {
        $pid = self::productId($tenantId);
        $row = self::versionRow($terms, $amount, $term, $freq);
        if ($currentVersionId && DB::value('SELECT id FROM loan_product_versions WHERE id = ? AND product_id = ? AND tenant_id = ?', [$currentVersionId, $pid, $tenantId])
            && !DB::value('SELECT id FROM loans WHERE product_version_id = ?', [$currentVersionId])) {
            DB::update('loan_product_versions', $row, ['id' => $currentVersionId]);
            return [$pid, $currentVersionId];
        }
        $no = (int)DB::value('SELECT COALESCE(MAX(version_no), 0) + 1 FROM loan_product_versions WHERE product_id = ?', [$pid]);
        $vid = DB::insert('loan_product_versions', $row + ['tenant_id' => $tenantId, 'product_id' => $pid, 'version_no' => $no,
            'effective_date' => today(), 'created_by' => Auth::id()]);
        DB::update('loan_products', ['current_version_id' => $vid], ['id' => $pid]);
        return [$pid, $vid];
    }

    public static function isCustomProduct(int $productId): bool
    {
        return (bool)DB::value('SELECT is_custom FROM loan_products WHERE id = ?', [$productId]);
    }

    /** Short description of the terms, e.g. "Reducing · 26% p.a. · fee 1.5% · penalty 2% p.m." */
    public static function summary(array $v): string
    {
        $fee = (float)$v['processing_fee'] > 0 ? ' · fee ' . ((string)$v['processing_fee_type'] === 'percent' ? (float)$v['processing_fee'] . '%' : money($v['processing_fee'])) : '';
        $pen = match ((string)$v['penalty_type']) {
            'percent_month' => ' · penalty ' . (float)$v['penalty_rate'] . '% p.m.',
            'fixed_day' => ' · penalty ' . money($v['penalty_rate']) . '/day',
            default => '',
        };
        $sav = match ((string)($v['savings_type'] ?? 'none')) {
            'percent' => (float)$v['savings_value'] > 0 ? ' · savings ' . (float)$v['savings_value'] . '%' : '',
            'fixed' => (float)$v['savings_value'] > 0 ? ' · savings ' . money($v['savings_value']) : '',
            default => '',
        };
        return ucfirst((string)$v['interest_method']) . ' · ' . (float)$v['interest_rate'] . '% ' . ($v['rate_period'] === 'monthly' ? 'p.m.' : 'p.a.') . $fee . $pen . $sav;
    }
}
