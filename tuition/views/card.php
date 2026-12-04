<?php
// Public single-sided student ID card (link is sent by SMS). Access by secret token only.
$token = get('t');
$s = $token !== '' ? q1('SELECT s.*, i.active inst_active FROM students s JOIN institutes i ON i.id = s.institute_id WHERE s.token = ?', [$token]) : null;
define('BARE_LAYOUT', true);
if (!$s || !$s['inst_active']) {
    http_response_code(404);
    layout_start('ID card', '', ['bare' => true]);
    echo '<div class="auth-card center"><div class="empty-ico">🪪</div><h1>Card not available</h1><p class="muted">This link is invalid, or the student or institute is no longer active.</p></div>';
    layout_end();
    exit;
}
$viewerIid = iid();
set_iid((int)$s['institute_id']); // render with this student's institute design
$card = student_card_data($s);
$canBack = current_user() && $viewerIid === (int)$s['institute_id'] && can('students.view');

layout_start('Student ID · ' . $s['name'], '', ['bare' => true, 'body_class' => 'card-page', 'head' => [
    '<script src="' . asset('vendor/qrcode.min.js') . '"></script>',
    '<script src="' . asset('vendor/html2canvas.min.js') . '"></script>',
]]);
?>
<style>
body.card-page { flex-direction: column; gap: 18px; background: radial-gradient(900px 500px at 0% 0%, #e0e7ff, transparent 60%), radial-gradient(800px 500px at 100% 100%, #f3e8ff, transparent 60%), #f4f5fb; }
body.card-page main { width: 100%; }
.idc-wrap { display: flex; flex-direction: column; gap: 18px; align-items: center; width: 100%; }
.idc-wrap .idc-box { width: 100%; max-width: 460px; filter: drop-shadow(0 22px 40px rgba(30,27,58,.22)); }
.idc-actions { display: flex; gap: 8px; flex-wrap: wrap; justify-content: center; }
@media print {
    @page { size: A4 portrait; margin: 12mm; }
    body.card-page { background: #fff; display: block; padding: 0; }
    .idc-actions, .install-banner { display: none !important; }
    .idc-wrap { align-items: flex-start; }
    .idc-wrap .idc-box { width: 85.6mm; max-width: none; filter: none; }
}
</style>
<div class="idc-wrap">
    <div class="idc-box" id="cardBox"><?= id_card_html($card) ?></div>
    <div class="idc-actions">
        <button class="btn" type="button" id="dl"><?= icon('download') ?> Save image</button>
        <button class="btn btn-light" type="button" onclick="window.print()"><?= icon('print') ?> Print</button>
        <?php if ($canBack): ?><a class="btn btn-ghost" href="<?= url('student?id=' . $s['id']) ?>">Back to student</a><?php endif; ?>
    </div>
</div>
<script>
App.renderQRs();
document.getElementById('dl').addEventListener('click', async () => {
    if (!window.html2canvas) return window.print();
    const el = document.querySelector('#cardBox .idc');
    const c = await html2canvas(el, { scale: 1012 / el.offsetWidth, backgroundColor: null, useCORS: true }); // ~300 dpi
    const a = document.createElement('a'); a.href = c.toDataURL('image/png'); a.download = 'student-id-<?= e($card['code']) ?>.png'; a.click();
});
</script>
<?php layout_end();
