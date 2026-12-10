<?php
declare(strict_types=1);

namespace App\Controllers;

use App\Core\Auth;
use App\Core\DB;
use App\Core\View;

abstract class Controller
{
    protected function render(string $view, array $data = []): void
    {
        View::render($view, $data);
    }

    protected function tid(): int
    {
        return Auth::tenantId();
    }

    protected function requirePost(): void
    {
        if (!is_post()) {
            http_response_code(405);
            exit('Method not allowed');
        }
    }

    /** Fetch a tenant-owned row or 404. Never trusts a client-supplied tenant id. */
    protected function findOr404(string $table, int $id, ?string $branchColumn = 'branch_id'): array
    {
        $row = DB::row("SELECT * FROM `$table` WHERE id = ? AND tenant_id = ?", [$id, $this->tid()]);
        if (!$row || ($branchColumn && isset($row[$branchColumn]) && !Auth::canAccessBranch($row[$branchColumn]))) {
            http_response_code(404);
            View::render('errors/404');
            exit;
        }
        return $row;
    }

    protected function scopedBranches(): array
    {
        [$w, $p] = Auth::branchScope('id');
        return DB::all("SELECT id, code, name FROM branches WHERE tenant_id = ? AND status = 'active' AND $w ORDER BY name", array_merge([$this->tid()], $p));
    }

    protected function branchOptions(): array
    {
        $o = [];
        foreach ($this->scopedBranches() as $b) {
            $o[$b['id']] = $b['name'];
        }
        return $o;
    }

    protected function officers(): array
    {
        $o = [];
        foreach (DB::all("SELECT id, full_name FROM users WHERE tenant_id = ? AND status = 'active' ORDER BY full_name", [$this->tid()]) as $u) {
            $o[$u['id']] = $u['full_name'];
        }
        return $o;
    }

    /** Stream rows as CSV (permission and audit enforced). */
    protected function csv(string $name, array $headers, array $rows): never
    {
        Auth::require('reports.export');
        \App\Core\Audit::log('export', 'report', null, null, ['report' => $name, 'rows' => count($rows)]);
        header('Content-Type: text/csv; charset=utf-8');
        header('Content-Disposition: attachment; filename="' . preg_replace('/[^a-z0-9_-]/i', '_', $name) . '_' . date('Ymd_His') . '.csv"');
        $out = fopen('php://output', 'w');
        fwrite($out, "\xEF\xBB\xBF");
        fputcsv($out, $headers);
        foreach ($rows as $r) {
            // neutralise spreadsheet formula injection
            fputcsv($out, array_map(fn($v) => is_string($v) && preg_match('/^[=+\-@]/', $v) && !is_numeric($v) ? "'" . $v : $v, array_values($r)));
        }
        fclose($out);
        exit;
    }
}
