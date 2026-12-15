<?php
declare(strict_types=1);

/*
 * Indexes for stock work. Every stock move counts the batch's qty on customer samples
 * (customer_sample_items by batch_id); without an index that read scans the whole table,
 * which made the "Stock" step of an old-data import (and daily stock moves) very slow.
 * Each index is added only when it is not there yet.
 */
return function (PDO $pdo): void {
    $want = [
        ['customer_sample_items', 'ix_csi_batch', 'batch_id'],
        ['customer_sample_items', 'ix_csi_item', 'item_id'],
        ['order_sheet_item_batches', 'ix_osib_batch', 'batch_id'],
    ];
    $has = $pdo->prepare('SELECT COUNT(*) FROM information_schema.STATISTICS WHERE TABLE_SCHEMA = DATABASE() AND TABLE_NAME = ? AND (INDEX_NAME = ? OR (COLUMN_NAME = ? AND SEQ_IN_INDEX = 1))');
    foreach ($want as [$table, $name, $col]) {
        $has->execute([$table, $name, $col]);
        if ((int)$has->fetchColumn() === 0) {
            $pdo->exec("ALTER TABLE `$table` ADD INDEX `$name` (`$col`)");
        }
    }
};
