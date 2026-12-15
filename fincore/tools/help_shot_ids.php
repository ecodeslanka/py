<?php
/**
 * Prints the record ids that tools/capture_help.js photographs for the user manual, as JSON.
 * Usage: php tools/help_shot_ids.php <company username>
 */
declare(strict_types=1);

require __DIR__ . '/../app/bootstrap.php';

use App\Core\DB;

$user = $argv[1] ?? 'demo.admin';
$tid = (int)DB::value('SELECT tenant_id FROM users WHERE username = ?', [$user]);
if (!$tid) {
    fwrite(STDERR, "User $user not found\n");
    exit(1);
}
$v = fn(string $sql) => (int)DB::value($sql, [$tid]);
echo json_encode([
    'customer' => $v("SELECT c.id FROM customers c JOIN loans l ON l.customer_id = c.id WHERE c.tenant_id = ? AND l.status = 'active' GROUP BY c.id ORDER BY COUNT(*) DESC, c.id LIMIT 1"),
    'center' => $v('SELECT ce.id FROM centers ce JOIN customers m ON m.center_id = ce.id WHERE ce.tenant_id = ? GROUP BY ce.id ORDER BY COUNT(*) DESC LIMIT 1'),
    'product' => $v('SELECT id FROM loan_products WHERE tenant_id = ? AND is_custom = 0 ORDER BY id LIMIT 1'),
    'app_submitted' => $v("SELECT id FROM loan_applications WHERE tenant_id = ? AND status IN ('submitted','under_review','pending_approval') ORDER BY id DESC LIMIT 1"),
    'app_approved' => $v("SELECT id FROM loan_applications WHERE tenant_id = ? AND status = 'approved' ORDER BY id DESC LIMIT 1"),
    'app_draft' => $v("SELECT id FROM loan_applications WHERE tenant_id = ? AND status = 'draft' ORDER BY id DESC LIMIT 1"),
    'loan' => $v("SELECT l.id FROM loans l JOIN loan_transactions t ON t.loan_id = l.id WHERE l.tenant_id = ? AND l.status = 'active' AND t.txn_type = 'repayment' GROUP BY l.id ORDER BY COUNT(*) DESC LIMIT 1"),
    'topup_loan' => $v("SELECT l.id FROM loans l JOIN loan_product_versions v ON v.id = l.product_version_id WHERE l.tenant_id = ? AND l.status = 'active' AND l.days_overdue = 0 AND l.arrears_amount = 0 AND v.allow_topup = 1
        AND NOT EXISTS (SELECT 1 FROM loan_applications a WHERE a.topup_loan_id = l.id AND a.status NOT IN ('rejected','cancelled','disbursed')) ORDER BY l.disbursed_on, l.id LIMIT 1"),
    'receipt' => $v("SELECT id FROM loan_transactions WHERE tenant_id = ? AND txn_type = 'repayment' ORDER BY id DESC LIMIT 1"),
    'case' => $v('SELECT id FROM recovery_cases WHERE tenant_id = ? ORDER BY id LIMIT 1'),
    'route' => $v('SELECT id FROM collection_routes WHERE tenant_id = ? ORDER BY id LIMIT 1'),
    'role' => $v("SELECT id FROM roles WHERE tenant_id = ? ORDER BY id DESC LIMIT 1"),
    'user' => $v("SELECT id FROM users WHERE tenant_id = ? ORDER BY id DESC LIMIT 1"),
    'savings_acc' => $v('SELECT s.id FROM savings_accounts s JOIN savings_transactions t ON t.account_id = s.id WHERE s.tenant_id = ? GROUP BY s.id ORDER BY COUNT(*) DESC, s.id LIMIT 1'),
    'savings_txn' => $v("SELECT id FROM savings_transactions WHERE tenant_id = ? AND txn_type = 'deposit' AND is_reversed = 0 ORDER BY id DESC LIMIT 1"),
    'savings_loan' => $v('SELECT id FROM loans WHERE tenant_id = ? AND savings_deduction > 0 ORDER BY id DESC LIMIT 1'),
    'tenant' => $tid,
], JSON_PRETTY_PRINT) . "\n";
