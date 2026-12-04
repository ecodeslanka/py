<?php
// Assign pre-printed QR cards to students quickly by scanning.
$sid = (int)get('student_id');
$pre = $sid ? q1('SELECT id, name, student_no, custom_id, qr_code FROM students WHERE id = ?', [$sid]) : null;
$recent = q("SELECT id, name, student_no, custom_id, qr_code FROM students WHERE qr_code IS NOT NULL ORDER BY id DESC LIMIT 8")->fetchAll();
$without = (int)qv('SELECT COUNT(*) FROM students WHERE qr_code IS NULL');

layout_start('Assign QR cards', 'assign-qr', ['head' => ['<script src="' . asset('vendor/html5-qrcode.min.js') . '"></script>']]);
?>
<div class="page-head m-hide-title">
    <div><h2>Assign QR cards</h2><p>Select a student, scan the card — done. <?= $without ?> students without a QR card.</p></div>
</div>
<div class="scan-layout">
    <div>
        <div class="scanner" id="scanner">
            <div class="reader" id="reader"></div>
            <div class="scan-frame"></div>
            <div class="scan-off hidden"><div><?= icon('camera', 40) ?><p>Camera is off</p><button class="btn btn-sm" type="button" data-start>Start camera</button></div></div>
            <div class="scan-ctl">
                <button class="btn btn-sm" type="button" data-flip><?= icon('switch', 16) ?> Front / Back</button>
            </div>
        </div>
        <p class="small muted center">Camera opens automatically. Use “Front / Back” to switch cameras.</p>
    </div>
    <div>
        <div class="card">
            <div class="field mb"><label>1. Select student</label>
                <select id="student" data-ajax="students-search" data-placeholder="Search by name, ID or mobile">
                    <?php if ($pre): ?><option value="<?= $pre['id'] ?>" selected>#<?= e(student_code($pre)) ?> · <?= e($pre['name']) ?></option><?php endif; ?>
                </select>
                <label class="check small mt"><input type="checkbox" id="autoNext" checked> After assigning, jump to the next student without a QR card</label>
            </div>
            <div class="field"><label>2. Scan the card or type its code</label>
                <form class="code-input" id="manual"><input type="text" id="code" placeholder="Card code" autocomplete="off"><button class="btn" type="submit">Assign</button></form>
            </div>
            <div id="result" class="mt"></div>
        </div>
        <div class="card">
            <div class="card-head"><h3>Recently assigned</h3></div>
            <div class="list" id="recent">
                <?php foreach ($recent as $r): ?>
                    <div class="list-item"><div class="avatar" style="width:34px;height:34px;font-size:12px"><?= e(initials($r['name'])) ?></div><div class="flex-1"><strong><?= e($r['name']) ?></strong> <span class="muted small">#<?= e(student_code($r)) ?></span></div><code class="small"><?= e(mb_strimwidth($r['qr_code'], 0, 22, '…')) ?></code></div>
                <?php endforeach; ?>
                <?php if (!$recent): ?><p class="muted small">No QR cards assigned yet.</p><?php endif; ?>
            </div>
        </div>
    </div>
</div>
<script>
(function () {
    const $st = jQuery('#student'), res = document.getElementById('result');
    async function assign(code) {
        const sid = $st.val();
        if (!sid) { App.beep(false); App.toast('Select a student first', 'bad'); return; }
        const r = await App.api('assign-qr', { student_id: sid, code });
        App.beep(r.ok);
        res.innerHTML = `<div class="alert ${r.ok ? 'alert-success' : 'alert-danger'} mb0 ${r.ok ? 'flash-ok' : ''}">${App.esc(r.ok ? r.message : r.error)}</div>`;
        if (r.ok) {
            document.getElementById('recent').insertAdjacentHTML('afterbegin', `<div class="list-item"><div class="flex-1"><strong>${App.esc(r.student.name)}</strong> <span class="muted small">#${App.esc(r.student.code)}</span></div><code class="small">${App.esc(code.slice(0, 22))}</code></div>`);
            if (document.getElementById('autoNext').checked && r.next) {
                $st.empty().append(new Option('#' + r.next.code + ' · ' + r.next.name, r.next.id, true, true)).trigger('change');
            }
        }
    }
    const sc = new App.Scanner(document.getElementById('scanner'), assign);
    document.querySelector('[data-flip]').addEventListener('click', () => sc.flip());
    document.querySelector('[data-start]').addEventListener('click', () => sc.start());
    document.getElementById('manual').addEventListener('submit', (e) => { e.preventDefault(); const c = document.getElementById('code'); if (c.value.trim()) { assign(c.value.trim()); c.value = ''; } });
    sc.start();
    window.addEventListener('pagehide', () => sc.stop());
})();
</script>
<?php layout_end();
