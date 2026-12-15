<!DOCTYPE html><html><head><meta charset="utf-8"><title>Batch labels</title>
<style>@page{size:A4;margin:8mm}body{font-family:Arial,sans-serif;margin:0}.grid{display:flex;flex-wrap:wrap;gap:2mm}.lbl{width:38mm;height:25mm;border:1px dashed #bbb;box-sizing:border-box;padding:1.5mm;font-size:7.5pt;overflow:hidden;display:flex;flex-direction:column;justify-content:space-between}.code{font-weight:bold;font-size:9pt}.bc{font-family:'Libre Barcode 39',monospace;font-size:20pt;line-height:1;letter-spacing:0}.price{font-weight:bold}.np{padding:8px;text-align:center}@media print{.np{display:none}.lbl{border-color:#eee}}</style>
<link href="https://fonts.googleapis.com/css2?family=Libre+Barcode+39&display=swap" rel="stylesheet"></head><body>
<div class="np"><button onclick="window.print()">Print labels (38 × 25 mm)</button> <?= count($rows) ?> batch(es) × <?= (int)$copies ?> copies — <a href="?<?= e(http_build_query(query_except(['copies'], ['copies' => $copies + 1]))) ?>">more copies</a></div>
<div class="grid"><?php foreach ($rows as $r) for ($i = 0; $i < $copies; $i++): ?>
<div class="lbl"><div class="code"><?= e($r['item_code']) ?></div><div class="bc">*<?= e(strtoupper($r['batch_no'])) ?>*</div><div><?= e($r['batch_no']) ?></div><div><span class="price"><?= money($r['assortment_price']) ?></span></div></div>
<?php endfor; ?></div></body></html>
