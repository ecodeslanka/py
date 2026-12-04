<?php
// Public student ID card (link is sent by SMS). Access by secret token only.
$token = get('t');
$s = $token !== '' ? q1('SELECT * FROM students WHERE token = ?', [$token]) : null;
define('BARE_LAYOUT', true);
if (!$s) {
    http_response_code(404);
    layout_start('ID card', '', ['bare' => true]);
    echo '<div class="auth-card center"><div class="empty-ico">🪪</div><h1>Card not found</h1><p class="muted">This link is invalid or the student was removed.</p></div>';
    layout_end();
    exit;
}
$classes = q("SELECT c.name, g.name grade FROM student_classes sc JOIN classes c ON c.id = sc.class_id LEFT JOIN grades g ON g.id = c.grade_id
              WHERE sc.student_id = ? AND sc.active = 1 ORDER BY c.name", [$s['id']])->fetchAll();
$logo = logo_url();
$color = preg_match('~^#[0-9a-fA-F]{6}$~', (string)setting('card_color')) ? setting('card_color') : '#4f46e5';
$cardUrl = abs_url('card?t=' . $s['token']);
$code = student_code($s);

layout_start('Student ID · ' . $s['name'], '', ['bare' => true, 'body_class' => 'card-page', 'head' => [
    '<script src="' . asset('vendor/qrcode.min.js') . '"></script>',
    '<script src="' . asset('vendor/html2canvas.min.js') . '"></script>',
]]);
?>
<style>
body.card-page { flex-direction: column; gap: 18px; background: radial-gradient(900px 500px at 0% 0%, <?= $color ?>33, transparent 60%), radial-gradient(800px 500px at 100% 100%, #c084fc33, transparent 60%), #f4f5fb; }
body.card-page main { width: 100%; }
.idc-wrap { display: flex; flex-direction: column; gap: 18px; align-items: center; width: 100%; }
.idc { width: 100%; max-width: 440px; aspect-ratio: 85.6 / 54; border-radius: 20px; position: relative; overflow: hidden; color: #fff; box-shadow: 0 24px 50px rgba(30,27,58,.28); font-family: "Plus Jakarta Sans", system-ui, sans-serif; container-type: inline-size; }
.idc.front { background: linear-gradient(135deg, <?= $color ?> 0%, #1e1b4b 100%); }
.idc .deco1 { position: absolute; width: 70%; aspect-ratio: 1; border-radius: 50%; right: -25%; top: -45%; background: rgba(255,255,255,.08); }
.idc .deco2 { position: absolute; width: 45%; aspect-ratio: 1; border-radius: 50%; left: -15%; bottom: -40%; background: rgba(255,255,255,.06); }
.idc .deco3 { position: absolute; inset: auto 0 0 0; height: 4%; background: linear-gradient(90deg, #fbbf24, #f472b6, #818cf8); }
.idc .top { position: absolute; left: 5%; right: 5%; top: 6%; display: flex; align-items: center; gap: 3cqw; }
.idc .top img, .idc .top .lm { width: 11cqw; height: 11cqw; border-radius: 2.6cqw; background: #fff; object-fit: contain; padding: .6cqw; color: <?= $color ?>; display: grid; place-items: center; font-weight: 800; font-size: 4cqw; }
.idc .inst { font-weight: 800; font-size: 4.3cqw; line-height: 1.15; }
.idc .inst small { display: block; font-weight: 500; font-size: 2.6cqw; opacity: .8; letter-spacing: .12em; text-transform: uppercase; }
.idc .body { position: absolute; left: 5%; bottom: 11%; width: 58%; }
.idc .lbl { font-size: 2.4cqw; text-transform: uppercase; letter-spacing: .14em; opacity: .75; }
.idc .sid { font-size: 11cqw; font-weight: 800; line-height: 1; letter-spacing: -.02em; }
.idc .nm { font-size: 4.6cqw; font-weight: 700; margin-top: 1.6cqw; line-height: 1.15; overflow: hidden; display: -webkit-box; -webkit-line-clamp: 2; -webkit-box-orient: vertical; }
.idc .cls { font-size: 2.6cqw; opacity: .85; margin-top: 1cqw; white-space: nowrap; overflow: hidden; text-overflow: ellipsis; }
.idc .qr { position: absolute; right: 5%; bottom: 11%; width: 31%; aspect-ratio: 1; background: #fff; border-radius: 3cqw; padding: 2cqw; box-shadow: 0 6px 20px rgba(0,0,0,.25); }
.idc .qr canvas, .idc .qr img { width: 100% !important; height: 100% !important; display: block; }
.idc.back { background: #fff; color: #1e1b3a; border: 1px solid #e6e6f0; }
.idc.back .band { position: absolute; left: 0; right: 0; top: 0; height: 22%; background: linear-gradient(90deg, <?= $color ?>, #7c3aed); display: flex; align-items: center; padding: 0 5%; color: #fff; font-weight: 800; font-size: 4cqw; gap: 2cqw; }
.idc.back .info { position: absolute; left: 5%; right: 5%; top: 28%; font-size: 2.9cqw; line-height: 1.6; }
.idc.back .info b { display: inline-block; min-width: 22cqw; color: #6b6a85; font-weight: 600; }
.idc.back .foot { position: absolute; left: 5%; right: 5%; bottom: 6%; font-size: 2.4cqw; color: #6b6a85; border-top: 1px dashed #e6e6f0; padding-top: 1.6cqw; display: flex; justify-content: space-between; }
.idc-actions { display: flex; gap: 8px; flex-wrap: wrap; justify-content: center; }
@media print { body.card-page { background: #fff; } .idc-actions, .install-banner { display: none !important; } .idc { box-shadow: none; width: 85.6mm; max-width: none; -webkit-print-color-adjust: exact; print-color-adjust: exact; } }
</style>
<div class="idc-wrap">
    <div class="idc front" id="cardFront">
        <div class="deco1"></div><div class="deco2"></div><div class="deco3"></div>
        <div class="top">
            <?php if ($logo): ?><img src="<?= e($logo) ?>" alt="" crossorigin="anonymous"><?php else: ?><div class="lm"><?= e(initials(setting('inst_name'))) ?></div><?php endif; ?>
            <div class="inst"><?= e(setting('inst_name')) ?><small>Student ID Card</small></div>
        </div>
        <div class="body">
            <div class="lbl">Student ID</div>
            <div class="sid"><?= e($code) ?></div>
            <div class="nm"><?= e($s['name']) ?></div>
            <?php if ($classes): ?><div class="cls"><?= e(implode(' • ', array_column($classes, 'name'))) ?></div><?php endif; ?>
        </div>
        <div class="qr" id="qr"></div>
    </div>

    <div class="idc back" id="cardBack">
        <div class="band"><?php if ($logo): ?><img src="<?= e($logo) ?>" alt="" style="height:60%;background:#fff;border-radius:2cqw;padding:.5cqw" crossorigin="anonymous"><?php endif; ?><?= e(setting('inst_name')) ?></div>
        <div class="info">
            <div><b>Student</b> <?= e($s['name']) ?></div>
            <?php if ($s['parent_name']): ?><div><b>Guardian</b> <?= e($s['parent_name']) ?> <?= e($s['parent_mobile']) ?></div><?php endif; ?>
            <div><b>Mobile</b> <?= e($s['mobile']) ?></div>
            <?php if (setting('inst_address')): ?><div><b>Institute</b> <?= e(setting('inst_address')) ?></div><?php endif; ?>
            <?php if (setting('inst_mobile') || setting('inst_landline')): ?><div><b>Contact</b> <?= e(implode(' / ', array_filter([setting('inst_mobile'), setting('inst_landline')]))) ?></div><?php endif; ?>
            <?php if (setting('inst_website')): ?><div><b>Web</b> <?= e(setting('inst_website')) ?></div><?php endif; ?>
        </div>
        <div class="foot"><span>Show this card when entering the class.</span><span>If found, please return.</span></div>
    </div>

    <div class="idc-actions">
        <button class="btn" type="button" id="dl"><?= icon('download') ?> Save image</button>
        <button class="btn btn-light" type="button" onclick="window.print()"><?= icon('print') ?> Print</button>
        <?php if (current_user()): ?><a class="btn btn-ghost" href="<?= url('student?id=' . $s['id']) ?>">Back to student</a><?php endif; ?>
    </div>
</div>
<script>
new QRCode(document.getElementById('qr'), { text: <?= json_encode($cardUrl) ?>, width: 360, height: 360, colorDark: '#1e1b3a', colorLight: '#ffffff', correctLevel: QRCode.CorrectLevel.M });
document.getElementById('dl').addEventListener('click', async () => {
    if (!window.html2canvas) return window.print();
    const c = await html2canvas(document.getElementById('cardFront'), { scale: 3, backgroundColor: null, useCORS: true });
    const a = document.createElement('a'); a.href = c.toDataURL('image/png'); a.download = 'student-id-<?= e($code) ?>.png'; a.click();
});
</script>
<?php layout_end();
