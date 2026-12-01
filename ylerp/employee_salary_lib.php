<?php
/**
 * employee_salary_lib.php — the salary details kept on each employee (employees table), one list for
 * Bulk Employee Update (bulk_salary_update.php), Edit Employee (edit_employee.php) and View Employee (view_employee.php),
 * the same columns the salary sheets and the Live Salary Sheet read. A change from any of them is the same column,
 * so it shows on the others; every changed amount is written to the employee log (employee_logs, action 'salary_detail').
 */
if (!function_exists('esf_fields')) {
    /* column => [label, group]; groups: E earnings / allowances, R reimbursements, D deductions */
    function esf_fields() {
        return [
            'basic_salary'            => ['Basic Salary', 'E'],
            'attendance_allowance'    => ['Attendance Allowance', 'E'],
            'arrears_salary'          => ['Arrears', 'E'],
            'insurance_amount'        => ['Insurance', 'E'],
            'reimbursement_meal'      => ['Meal', 'R'],
            'reimbursement_traveling' => ['Traveling', 'R'],
            'reimbursement_mobile'    => ['Mobile', 'R'],
            'reimbursement_fuel'      => ['Fuel', 'R'],
            'reimbursement_other'     => ['Other', 'R'],
            'welfare_amount'          => ['Welfare', 'D'],
            'welfare_loan_deduction'  => ['Welfare Loan', 'D'],
            'welfare_society'         => ['Welfare Society', 'D'],
            'donations'               => ['Donations', 'D'],
            'loan_deduction'          => ['Loan Deduction', 'D'],
            'credit_recovery'         => ['Credit Recovery', 'D'],
            'cash_short'              => ['Cash Short', 'D'],
            'good_short'              => ['Good Short', 'D'],
            'retention'               => ['Retention', 'D'],
            'excess_payment'          => ['Excess Payment', 'D'],
            'payee'                   => ['PAYEE', 'D'],
        ];
    }
    function esf_groups() { return ['E' => 'Salary & Allowances', 'R' => 'Reimbursements', 'D' => 'Deductions']; }

    function esf_ensure($conn) {
        static $d = false; if ($d) return; $d = true;
        foreach (array_keys(esf_fields()) as $c) { try { mysqli_query($conn, "ALTER TABLE employees ADD COLUMN IF NOT EXISTS `$c` DECIMAL(12,2) NULL"); } catch (Throwable $e) {} }
        esf_hide_ensure($conn);
    }
    /* employees.exclude_salary = 1: left out of every salary sheet, the Live Salary Sheet and the Incentives Sheet (until shown again) */
    function esf_hide_ensure($conn) {
        static $d = false; if ($d) return; $d = true;
        try { mysqli_query($conn, "ALTER TABLE employees ADD COLUMN IF NOT EXISTS exclude_salary TINYINT(1) NOT NULL DEFAULT 0"); } catch (Throwable $e) {}
    }
    function esf_set_hidden($conn, $eid, $hide, $by = 'System', $from = '') {
        esf_hide_ensure($conn); $eid = (int)$eid; $hide = $hide ? 1 : 0;
        $q = mysqli_query($conn, "SELECT exclude_salary FROM employees WHERE id = $eid"); $x = $q ? mysqli_fetch_row($q) : null;
        if (!$x) return false; if ((int)$x[0] === $hide) return true;
        if (!mysqli_query($conn, "UPDATE employees SET exclude_salary = $hide WHERE id = $eid")) return false;
        $d = mysqli_real_escape_string($conn, ($hide ? 'Hidden from salary & incentives' : 'Shown again in salary & incentives') . ($from !== '' ? " ($from)" : ''));
        $by = mysqli_real_escape_string($conn, (string)$by);
        try { mysqli_query($conn, "INSERT INTO employee_logs (employee_id, action, description, old_value, new_value, created_by) VALUES ($eid, 'salary_hidden', '$d', '" . (1 - $hide) . "', '$hide', '$by')"); } catch (Throwable $e) {}
        return true;
    }
    /* '' → NULL, else a number ≥ 0 (commas allowed); false = not a number */
    function esf_val($v) {
        $v = trim(str_replace(',', '', (string)$v));
        if ($v === '') return null;
        return is_numeric($v) && (float)$v >= 0 ? round((float)$v, 2) : false;
    }
    /**
     * save the posted salary details ($vals: column => value) of an employee; only the columns given and changed are written.
     * → ['changed' => n, 'errors' => [...]]
     */
    function esf_save($conn, $eid, array $vals, $by = 'System', $from = '') {
        esf_ensure($conn); $eid = (int)$eid; $F = esf_fields(); $o = ['changed' => 0, 'errors' => []];
        $cur = null; try { $q = mysqli_query($conn, "SELECT * FROM employees WHERE id = $eid"); $cur = $q ? mysqli_fetch_assoc($q) : null; } catch (Throwable $e) {}
        if (!$cur) { $o['errors'][] = "Employee $eid not found"; return $o; }
        $sets = []; $logs = [];
        foreach ($vals as $c => $raw) {
            if (!isset($F[$c])) continue;
            $v = esf_val($raw);
            if ($v === false) { $o['errors'][] = $F[$c][0] . ': enter an amount (0 or more)'; continue; }
            $old = isset($cur[$c]) && $cur[$c] !== null && $cur[$c] !== '' ? round((float)$cur[$c], 2) : null;
            if ($old === $v) continue;
            $sets[] = "`$c` = " . ($v === null ? 'NULL' : $v);
            $logs[] = [$F[$c][0], $old, $v];
        }
        if (!$sets) return $o;
        try { $ok = mysqli_query($conn, "UPDATE employees SET " . implode(', ', $sets) . " WHERE id = $eid"); } catch (Throwable $e) { $ok = false; }
        if (!$ok) { $o['errors'][] = 'Could not save: ' . mysqli_error($conn); return $o; }
        $o['changed'] = count($sets);
        $by = mysqli_real_escape_string($conn, (string)$by); $src = $from !== '' ? ' (' . $from . ')' : '';
        foreach ($logs as [$lb, $old, $new]) {
            $d = mysqli_real_escape_string($conn, $lb . ' changed' . $src);
            $ov = $old === null ? '' : number_format($old, 2, '.', ''); $nv = $new === null ? '' : number_format($new, 2, '.', '');
            try { mysqli_query($conn, "INSERT INTO employee_logs (employee_id, action, description, old_value, new_value, created_by) VALUES ($eid, 'salary_detail', '$d', '$ov', '$nv', '$by')"); } catch (Throwable $e) {}
        }
        return $o;
    }
    function esf_user() { return (string)($_SESSION['username'] ?? $_SESSION['user_name'] ?? $_SESSION['full_name'] ?? 'System'); }
}
