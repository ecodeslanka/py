<?php
declare(strict_types=1);

/** Generates the next running code, e.g. SR0001, GRN-202612-0001, SUP-0001. */
final class CodeService
{
    public static function next(string $table, string $column, string $prefix, int $pad = 4): string
    {
        $last = DB::val(
            "SELECT `$column` FROM `$table` WHERE `$column` LIKE ? ORDER BY LENGTH(`$column`) DESC, `$column` DESC LIMIT 1",
            [str_replace(['%', '_'], ['\\%', '\\_'], $prefix) . '%']
        );
        $n = 0;
        if ($last !== null && preg_match('/(\d+)$/', substr((string)$last, strlen($prefix)), $m)) {
            $n = (int)$m[1];
        }
        return $prefix . str_pad((string)($n + 1), $pad, '0', STR_PAD_LEFT);
    }

    public static function monthly(string $table, string $column, string $code, ?string $date = null): string
    {
        $ym = date('Ym', strtotime($date ?: today()));
        return self::next($table, $column, $code . '-' . $ym . '-', 4);
    }

    public static function employee(string $type): string
    {
        $p = $type === 'Driver' ? (setting('prefix_driver', 'DR')) : (setting('prefix_rep', 'SR'));
        return self::next('employees', 'employee_code', $p, 4);
    }

    public static function itemForCategory(int $categoryId): string
    {
        $code = (string)DB::val('SELECT code FROM categories WHERE id=?', [$categoryId]);
        if ($code === '') {
            return '';
        }
        // Old system: CATEGORYCODE-001, numbered from the highest number already used in the category.
        $max = 0;
        foreach (DB::col('SELECT item_code FROM items WHERE category_id=? OR item_code LIKE ?', [$categoryId, $code . '-%']) as $c) {
            $parts = explode('-', (string)$c);
            if (count($parts) >= 2 && ctype_digit(end($parts))) $max = max($max, (int)end($parts));
        }
        do {
            $next = $code . '-' . str_pad((string)++$max, 3, '0', STR_PAD_LEFT);
        } while (DB::val('SELECT id FROM items WHERE item_code=?', [$next]));
        return $next;
    }

    public static function batchNo(string $itemCode, string $date): string
    {
        return self::next('item_batches', 'batch_no', $itemCode . '-' . date('ymd', strtotime($date)) . '-', 2);
    }
}
