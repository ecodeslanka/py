<?php
// A4 sheets of ID cards: 2 x 5 = 10 standard cards (85.6 x 54 mm) per page. Print or download as PDF.
const CARDS_PER_PAGE = 10;
const MAX_CARDS = 500;
$mode = get('mode') === 'blank' ? 'blank' : 'students';
$from = max(0, (int)get('from'));
$to = max(0, (int)get('to'));
if ($to < $from) [$from, $to] = [$to, $from];
$cards = [];
$note = '';
$d = card_design();

if ($mode === 'students') {
    $classId = (int)get('class_id');
    if ($classId && !own('classes', $classId)) $classId = 0;
    $sql = 'SELECT s.* FROM students s WHERE s.institute_id = ? AND s.student_no BETWEEN ? AND ?';
    $args = [iid(), $from, $to];
    if ($classId) { $sql .= ' AND EXISTS (SELECT 1 FROM student_classes sc WHERE sc.student_id = s.id AND sc.class_id = ? AND sc.active = 1)'; $args[] = $classId; }
    if (get('skip_qr')) $sql .= " AND (s.qr_code IS NULL OR s.qr_code = '')";
    $sql .= ' ORDER BY s.student_no LIMIT ' . (MAX_CARDS + 1);
    $rows = q($sql, $args)->fetchAll();
    if (count($rows) > MAX_CARDS) { array_pop($rows); $note = 'Only the first ' . MAX_CARDS . ' cards are shown. Use a smaller range for the rest.'; }
    foreach ($rows as $s) $cards[] = student_card_data($s);
    $desc = "Printed student ID cards #{$from}–#{$to} (" . count($cards) . ' cards)' . ($classId ? ' for class ' . lookup_name('classes', $classId) : '');
} else {
    $prefix = mb_substr(preg_replace('~[^A-Za-z0-9\-]~', '', get('prefix', (string)setting('blank_prefix'))), 0, 10);
    if ($to - $from + 1 > MAX_CARDS) { $to = $from + MAX_CARDS - 1; $note = 'Limited to ' . MAX_CARDS . ' cards per batch (up to ' . $prefix . $to . ').'; }
    for ($n = $from; $n <= $to; $n++) {
        $code = $prefix . $n;
        $cards[] = ['label' => setting('blank_label') ?: 'Card No', 'code' => $code, 'blank' => true, 'qr' => $code];
    }
    $desc = "Printed blank QR cards {$prefix}{$from}–{$prefix}{$to} (" . count($cards) . ' cards)';
}
if ($cards) audit('print', 'idcards', null, $desc);
$pages = array_chunk($cards, CARDS_PER_PAGE);

define('BARE_LAYOUT', true);
layout_start('Print ID cards', 'id-cards', ['bare' => true, 'body_class' => 'print-sheet', 'head' => [
    '<script src="' . asset('vendor/qrcode.min.js') . '"></script>',
    '<script src="' . asset('vendor/html2canvas.min.js') . '"></script>',
    '<script src="' . asset('vendor/jspdf.umd.min.js') . '"></script>',
]]);
?>
<style>
body.print-sheet { display: block; padding: 14px; background: #e9eaf3; }
.print-bar { max-width: 210mm; margin: 0 auto 14px; position: sticky; top: 8px; z-index: 5; }
</style>
<div class="card print-bar">
    <div class="flex between" style="flex-wrap:wrap;gap:10px">
        <div><strong><?= count($cards) ?> card<?= count($cards) === 1 ? '' : 's' ?> · <?= count($pages) ?> A4 page<?= count($pages) === 1 ? '' : 's' ?></strong>
            <div class="small muted">85.6 × 54 mm, 10 per page. Print at 100% / actual size.</div></div>
        <div class="flex" style="gap:8px;flex-wrap:wrap">
            <button class="btn" type="button" id="pdfBtn" <?= $cards ? '' : 'disabled' ?>><?= icon('download') ?> Download PDF</button>
            <button class="btn btn-light" type="button" onclick="window.print()" <?= $cards ? '' : 'disabled' ?>><?= icon('print') ?> Print</button>
            <a class="btn btn-ghost" href="<?= url('id-cards') ?>">Back</a>
        </div>
    </div>
    <div class="small mt" id="pdfStatus" style="display:none"></div>
</div>
<?php if ($note): ?><div class="alert warn print-bar"><?= e($note) ?></div><?php endif; ?>
<?php if (!$cards): ?>
    <div class="card print-bar empty"><p>No cards in this range.</p><a class="btn" href="<?= url('id-cards') ?>">Change range</a></div>
<?php endif; ?>
<div class="sheets" id="sheets">
<?php foreach ($pages as $i => $page): ?>
    <div class="sheet-scale"><div class="sheet">
        <?php foreach ($page as $c): ?><div class="slot"><?= id_card_html($c, $d) ?></div><?php endforeach; ?>
        <div class="page-no"><?= $i + 1 ?> / <?= count($pages) ?></div>
    </div></div>
<?php endforeach; ?>
</div>
<script>
(function () {
    App.renderQRs();
    const sheets = [...document.querySelectorAll('.sheet')];
    function fit() { // shrink A4 pages to the screen width on phones
        sheets.forEach((s) => {
            const wrap = s.parentElement, k = Math.min(1, wrap.clientWidth / s.offsetWidth);
            s.style.transform = k < 1 ? `scale(${k})` : '';
            wrap.style.height = k < 1 ? (s.offsetHeight * k) + 'px' : '';
        });
    }
    fit(); window.addEventListener('resize', fit);

    const btn = document.getElementById('pdfBtn'), st = document.getElementById('pdfStatus');
    btn && btn.addEventListener('click', async () => {
        if (!window.html2canvas || !window.jspdf) return window.print();
        btn.disabled = true; st.style.display = '';
        document.body.classList.add('pdf-busy');
        const pdf = new window.jspdf.jsPDF({ unit: 'mm', format: 'a4', orientation: 'portrait', compress: true });
        try {
            for (let i = 0; i < sheets.length; i++) {
                st.textContent = `Creating PDF… page ${i + 1} of ${sheets.length}`;
                const s = sheets[i], tf = s.style.transform;
                s.style.transform = 'none'; s.style.boxShadow = 'none';
                s.querySelector('.page-no').style.visibility = 'hidden';
                const canvas = await html2canvas(s, { scale: 2480 / s.offsetWidth, backgroundColor: '#ffffff', useCORS: true, logging: false }); // 300 dpi
                s.style.transform = tf; s.style.boxShadow = ''; s.querySelector('.page-no').style.visibility = '';
                if (i) pdf.addPage('a4', 'portrait');
                pdf.addImage(canvas.toDataURL('image/jpeg', 0.92), 'JPEG', 0, 0, 210, 297, undefined, 'FAST');
            }
            pdf.save(<?= json_encode('id-cards-' . ($mode === 'blank' ? 'blank-' : '') . $from . '-' . $to . '.pdf') ?>);
            st.textContent = 'PDF ready.';
        } catch (e) { st.textContent = 'Could not create PDF: ' + e.message + '. Use Print → Save as PDF instead.'; }
        btn.disabled = false; fit();
    });
})();
</script>
<?php layout_end();
