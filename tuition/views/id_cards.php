<?php
// ID cards: design (white / custom template) and A4 bulk print setup.
$tab = get('tab', can('idcards.print') ? 'print' : 'design');
if ($tab === 'print' && !can('idcards.print')) $tab = 'design';
if ($tab === 'design' && !can('idcards.design')) $tab = 'print';

$keys = ['card_template' => 'Template', 'card_color' => 'Accent colour', 'card_bg' => 'Background colour 1', 'card_bg2' => 'Background colour 2', 'card_text' => 'Text colour',
    'card_title' => 'Card title', 'card_footer' => 'Footer text', 'card_show_classes' => 'Show classes', 'card_show_mobile' => 'Show mobile', 'card_show_contact' => 'Show institute contact',
    'blank_prefix' => 'Blank card code prefix', 'blank_label' => 'Blank card label'];

if (is_post() && post('action') === 'design') {
    require_perm('idcards.design');
    $before = [];
    foreach ($keys as $k => $l) $before[$k] = (string)setting($k);
    $hex = fn($v, $d) => preg_match('~^#[0-9a-fA-F]{6}$~', $v) ? $v : $d;
    $new = [
        'card_template' => post('card_template') === 'custom' ? 'custom' : 'white',
        'card_color' => $hex(post('card_color'), '#4f46e5'),
        'card_bg' => $hex(post('card_bg'), '#4f46e5'),
        'card_bg2' => $hex(post('card_bg2'), '#1e1b4b'),
        'card_text' => $hex(post('card_text'), '#ffffff'),
        'card_title' => mb_substr(post('card_title'), 0, 40),
        'card_footer' => mb_substr(post('card_footer'), 0, 80),
        'card_show_classes' => post('card_show_classes') ? '1' : '0',
        'card_show_mobile' => post('card_show_mobile') ? '1' : '0',
        'card_show_contact' => post('card_show_contact') ? '1' : '0',
        'blank_prefix' => mb_substr(preg_replace('~[^A-Za-z0-9\-]~', '', post('blank_prefix')), 0, 10),
        'blank_label' => mb_substr(post('blank_label') ?: 'Card No', 0, 20),
    ];
    foreach ($new as $k => $v) set_setting($k, $v);
    $ch = audit_diff($before, $new, $keys);
    if ($ch) audit('update', 'settings', null, 'Changed ID card design: ' . changes_text($ch), $ch);
    flash('ID card design saved.');
    redirect('id-cards?tab=design');
}

$sample = ['label' => 'Student ID', 'code' => '128', 'name' => 'Nimal Perera', 'sub' => 'A/L Combined Maths • Physics', 'mobile' => '077 123 4567', 'qr' => abs_url('card?t=sample')];
$blankSample = ['label' => setting('blank_label'), 'code' => setting('blank_prefix') . '1001', 'blank' => true, 'qr' => setting('blank_prefix') . '1001'];
$maxNo = (int)qv('SELECT COALESCE(MAX(student_no), 0) FROM students WHERE institute_id = ?', [iid()]);
$minNo = (int)qv('SELECT COALESCE(MIN(student_no), 0) FROM students WHERE institute_id = ?', [iid()]);

layout_start('ID cards', 'id-cards', ['head' => ['<script src="' . asset('vendor/qrcode.min.js') . '"></script>']]);
?>
<div class="page-head m-hide-title">
    <div><h2>ID cards</h2><p>Single-sided cards in the standard size (85.6 × 54 mm). Print 10 per A4 page as a PDF.</p></div>
</div>
<div class="tabs">
    <?php if (can('idcards.print')): ?><a href="?tab=print" class="<?= $tab === 'print' ? 'active' : '' ?>"><?= icon('print', 16) ?> Print A4 / PDF</a><?php endif; ?>
    <?php if (can('idcards.design')): ?><a href="?tab=design" class="<?= $tab === 'design' ? 'active' : '' ?>"><?= icon('card', 16) ?> Card design</a><?php endif; ?>
</div>

<?php if ($tab === 'print'): ?>
<div class="grid g-2">
    <form class="card" method="get" action="<?= url('id-cards-print') ?>" target="_blank">
        <div class="card-head"><h3><?= icon('users') ?> Student ID cards</h3><span class="badge primary">IDs <?= $minNo ?>–<?= $maxNo ?></span></div>
        <input type="hidden" name="mode" value="students">
        <div class="form-grid mb">
            <div class="field"><label>From student ID</label><input type="number" name="from" min="1" value="<?= max(1, $minNo) ?>" required></div>
            <div class="field"><label>To student ID</label><input type="number" name="to" min="1" value="<?= max(1, $maxNo) ?>" required></div>
        </div>
        <div class="field mb"><label>Only class <span class="muted">(optional)</span></label><select name="class_id" data-clear="1" data-placeholder="All classes"><option value=""></option><?= class_options() ?></select></div>
        <label class="check small mb"><input type="checkbox" name="skip_qr" value="1"> Skip students who already have a QR card assigned</label>
        <button class="btn btn-block" type="submit"><?= icon('print') ?> Make A4 sheets</button>
        <p class="small muted mt">Each card shows the student's ID and a QR code with their personal card link. Scanning it in Quick attendance marks attendance.</p>
    </form>
    <form class="card" method="get" action="<?= url('id-cards-print') ?>" target="_blank">
        <div class="card-head"><h3><?= icon('qr') ?> Blank numbered QR cards</h3><span class="badge">Pre-printed</span></div>
        <input type="hidden" name="mode" value="blank">
        <div class="form-grid mb">
            <div class="field"><label>Start number</label><input type="number" name="from" min="0" value="1001" required></div>
            <div class="field"><label>End number</label><input type="number" name="to" min="0" value="1020" required></div>
        </div>
        <div class="field mb"><label>Code prefix</label><input type="text" name="prefix" value="<?= e(setting('blank_prefix')) ?>" maxlength="10" placeholder="e.g. C"><span class="hint">Card codes will be <b><span id="pfx"><?= e(setting('blank_prefix')) ?></span>1001</b>, <span id="pfx2"><?= e(setting('blank_prefix')) ?></span>1002 …</span></div>
        <button class="btn btn-block" type="submit"><?= icon('print') ?> Make A4 sheets</button>
        <p class="small muted mt">Print numbered cards in advance, then give one to each student with <a href="<?= url('assign-qr') ?>">Assign QR cards</a>.</p>
    </form>
</div>
<div class="card">
    <div class="card-head"><h3>Layout</h3></div>
    <p class="small muted">A4 (210 × 297 mm) · 2 columns × 5 rows = <b>10 cards per page</b> at the real card size 85.6 × 54 mm, with light cut guides. Up to 500 cards per batch. Print at <b>100% / Actual size</b> (not "fit to page").</p>
</div>
<script>document.querySelector('[name=prefix]').addEventListener('input', (e) => { document.getElementById('pfx').textContent = e.target.value; document.getElementById('pfx2').textContent = e.target.value; });</script>

<?php else: $d = card_design(); ?>
<form method="post" id="designForm">
<?= csrf_field() ?><input type="hidden" name="action" value="design">
<div class="grid g-2">
    <div class="card">
        <div class="card-head"><h3><?= icon('card') ?> Design</h3></div>
        <div class="field mb"><label>Template</label>
            <div class="seg">
                <label><input type="radio" name="card_template" value="white" <?= $d['template'] === 'white' ? 'checked' : '' ?>><span>Classic white</span></label>
                <label><input type="radio" name="card_template" value="custom" <?= $d['template'] === 'custom' ? 'checked' : '' ?>><span>Custom colours</span></label>
            </div></div>
        <div class="form-grid mb">
            <div class="field"><label>Accent colour</label><input type="color" name="card_color" value="<?= e($d['color']) ?>" class="color-in"></div>
            <div class="field t-custom"><label>Text colour</label><input type="color" name="card_text" value="<?= e($d['text']) ?>" class="color-in"></div>
            <div class="field t-custom"><label>Background 1</label><input type="color" name="card_bg" value="<?= e($d['bg']) ?>" class="color-in"></div>
            <div class="field t-custom"><label>Background 2</label><input type="color" name="card_bg2" value="<?= e($d['bg2']) ?>" class="color-in"></div>
        </div>
        <div class="field mb"><label>Card title</label><input type="text" name="card_title" value="<?= e($d['title']) ?>" maxlength="40"></div>
        <div class="field mb"><label>Footer text</label><input type="text" name="card_footer" value="<?= e($d['footer']) ?>" maxlength="80"></div>
        <label class="switch"><span class="s-text"><strong>Show classes</strong></span><input type="checkbox" name="card_show_classes" value="1" <?= $d['show_classes'] ? 'checked' : '' ?>><span class="slider"></span></label>
        <label class="switch"><span class="s-text"><strong>Show student mobile</strong></span><input type="checkbox" name="card_show_mobile" value="1" <?= $d['show_mobile'] ? 'checked' : '' ?>><span class="slider"></span></label>
        <label class="switch"><span class="s-text"><strong>Show institute contact</strong><small>Mobile / landline / website from Settings</small></span><input type="checkbox" name="card_show_contact" value="1" <?= $d['show_contact'] ? 'checked' : '' ?>><span class="slider"></span></label>
        <div class="form-grid mt">
            <div class="field"><label>Blank card label</label><input type="text" name="blank_label" value="<?= e(setting('blank_label')) ?>" maxlength="20"></div>
            <div class="field"><label>Blank card code prefix</label><input type="text" name="blank_prefix" value="<?= e(setting('blank_prefix')) ?>" maxlength="10"></div>
        </div>
        <div class="flex mt" style="justify-content:flex-end"><button class="btn" type="submit"><?= icon('check') ?> Save design</button></div>
    </div>
    <div>
        <div class="card">
            <div class="card-head"><h3>Preview · student card</h3><span class="small muted">Logo from Settings</span></div>
            <div class="idc-box" id="pv1"><?= id_card_html($sample, $d) ?></div>
        </div>
        <div class="card">
            <div class="card-head"><h3>Preview · blank QR card</h3></div>
            <div class="idc-box" id="pv2" style="max-width:380px"><?= id_card_html($blankSample, $d) ?></div>
        </div>
    </div>
</div>
</form>
<style>.color-in { height: 44px; padding: 4px; width: 100%; border: 1.5px solid var(--line); border-radius: 10px; background: #fff; }</style>
<script>
(function () {
    const f = document.getElementById('designForm');
    const cards = () => document.querySelectorAll('#pv1 .idc, #pv2 .idc');
    function apply() {
        const tpl = f.card_template.value;
        document.querySelectorAll('.t-custom').forEach((e) => e.style.display = tpl === 'custom' ? '' : 'none');
        cards().forEach((c) => {
            c.className = 'idc tpl-' + tpl;
            c.style.setProperty('--ac', f.card_color.value); c.style.setProperty('--bg', f.card_bg.value);
            c.style.setProperty('--bg2', f.card_bg2.value); c.style.setProperty('--tx', f.card_text.value);
            c.querySelector('.idc-inst span').textContent = f.card_title.value;
            c.querySelector('.idc-foot span').textContent = f.card_footer.value;
        });
        document.querySelectorAll('#pv1 .idc-sub').forEach((e, i) => e.style.display = (i === 0 ? f.card_show_classes.checked : f.card_show_mobile.checked) ? '' : 'none');
        document.querySelectorAll('.idc-foot span:nth-child(2)').forEach((e) => e.style.display = f.card_show_contact.checked ? '' : 'none');
        const lbl = document.querySelector('#pv2 .idc-label'); if (lbl) lbl.textContent = f.blank_label.value;
        const code = document.querySelector('#pv2 .idc-code'); if (code) code.textContent = f.blank_prefix.value + '1001';
    }
    f.addEventListener('input', apply); f.addEventListener('change', apply);
    App.renderQRs(); apply();
})();
</script>
<?php endif; ?>
<?php layout_end();
