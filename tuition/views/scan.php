<?php
// Quick attendance: auto-detect running classes; scan QR or type ID.
$running = running_classes();
layout_start('Quick attendance', 'scan', ['head' => ['<script src="' . asset('vendor/html5-qrcode.min.js') . '"></script>']]);
?>
<div class="page-head m-hide-title">
    <div><h2>Quick attendance</h2><p>Scan the ID card QR, or type the Student ID / custom ID. Classes running now are detected automatically.</p></div>
</div>

<div class="card" style="padding:14px 16px">
    <div class="flex between">
        <div class="flex-1">
            <div class="small muted" style="font-weight:600"><?= icon('clock', 14) ?> <?= date('l') ?> · <span id="clock"><?= date('g:i A') ?></span> — classes running now</div>
            <div class="running mt" id="running" style="margin-top:8px">
                <?php foreach ($running as $r): ?>
                    <span class="run-chip"><span class="dot"></span><?= e($r['name']) ?> · <?= fmt_time($r['start_time']) ?>–<?= fmt_time($r['end_time']) ?></span>
                <?php endforeach; ?>
                <?php if (!$running): ?><span class="badge warn">No class running right now — you can pick a class after scanning</span><?php endif; ?>
            </div>
        </div>
        <label class="check small"><input type="checkbox" id="autoMark" checked> Auto mark</label>
    </div>
</div>

<div class="scan-layout">
    <div>
        <div class="scanner" id="scanner">
            <div class="reader" id="reader"></div>
            <div class="scan-frame"></div>
            <div class="scan-off hidden"><div><?= icon('camera', 40) ?><p>Camera is off</p><button class="btn btn-sm" type="button" data-start>Start camera</button></div></div>
            <div class="scan-ctl">
                <button class="btn btn-sm" type="button" data-flip><?= icon('switch', 16) ?> Front / Back</button>
                <button class="btn btn-sm" type="button" data-toggle>Pause</button>
            </div>
        </div>
        <form class="code-input mt" id="manual">
            <input type="text" id="code" placeholder="Student ID / custom ID" autocomplete="off" inputmode="text" enterkeyhint="go">
            <button class="btn" type="submit"><?= icon('search', 18) ?></button>
        </form>
        <p class="small muted center">Tip: a USB/Bluetooth barcode scanner also works in this box.</p>
    </div>
    <div>
        <div class="card" id="resultCard">
            <div class="empty" id="placeholder"><div class="empty-ico">📷</div><h3>Ready to scan</h3><p>Student details, months and attendance will show here.</p></div>
            <div id="result" class="hidden"></div>
        </div>
        <div class="card">
            <div class="card-head"><h3>Marked in this session</h3><span class="badge good" id="count">0</span></div>
            <div class="list" id="log"><p class="muted small" id="logEmpty">Nothing yet.</p></div>
        </div>
    </div>
</div>
<?= pay_modal() ?>
<script>
(function () {
    const resBox = document.getElementById('result'), ph = document.getElementById('placeholder');
    let current = null, busy = false, count = 0;
    async function lookup(code, opts = {}) {
        if (busy) return; busy = true;
        const r = await App.api('find', { code, auto: document.getElementById('autoMark').checked ? 1 : 0 });
        busy = false;
        if (!r.ok) { App.beep(false); App.toast(r.error, 'bad'); return; }
        current = r.data.student.id;
        render(r);
        if (r.marked && r.marked.length) {
            App.beep(true);
            r.marked.forEach((m) => addLog(r.data.student, m));
        } else if (r.already && r.already.length) {
            App.beep(true);
        } else App.beep(true);
    }
    async function reload() {
        if (!current) return;
        const r = await App.api('find', { code: 'sid:' + current, auto: 0 });
        if (r.ok) render(r);
    }
    function addLog(s, m) {
        document.getElementById('logEmpty')?.remove();
        document.getElementById('count').textContent = ++count;
        document.getElementById('log').insertAdjacentHTML('afterbegin', `<div class="list-item"><div class="avatar" style="width:34px;height:34px;font-size:12px">${App.esc(s.initials)}</div><div class="flex-1"><strong>${App.esc(s.name)}</strong><div class="small muted">#${App.esc(s.code)} · ${App.esc(m.class_name)}</div></div><span class="small">${App.esc(m.time)}</span></div>`);
    }
    function render(r) {
        const d = r.data, s = d.student;
        ph.classList.add('hidden'); resBox.classList.remove('hidden');
        let msg = '';
        if (r.marked?.length) msg = `<div class="alert alert-success flash-ok">✓ Attendance marked: ${r.marked.map((m) => App.esc(m.class_name)).join(', ')}</div>`;
        else if (r.already?.length) msg = `<div class="alert alert-info">Already marked today: ${r.already.map((m) => App.esc(m.class_name) + ' at ' + App.esc(m.time)).join(', ')}</div>`;
        else if (r.notice) msg = `<div class="alert alert-warning">${App.esc(r.notice)}</div>`;
        resBox.innerHTML = `<div class="result-head mb"><div class="avatar lg">${App.esc(s.initials)}</div><div class="flex-1"><h3 style="margin:0">${App.esc(s.name)}</h3>
            <div class="flex small" style="gap:6px;margin-top:4px"><span class="badge dark">ID #${App.esc(s.code)}</span>${s.mobile ? `<span class="muted">${App.esc(s.mobile)}</span>` : ''}</div></div>
            <a class="btn btn-sm btn-ghost" href="${App.url('student?id=' + s.id)}">Profile</a></div>${msg}` + App.renderStatus(d, { canMark: true, canPay: <?= can('payments.collect') ? 'true' : 'false' ?>, marked: (r.marked || []).map((m) => m.class_id) });
    }
    App.bindPayments(resBox, reload);

    const sc = new App.Scanner(document.getElementById('scanner'), (txt) => lookup(txt));
    document.querySelector('[data-flip]').addEventListener('click', () => sc.flip());
    document.querySelector('[data-start]').addEventListener('click', () => sc.start());
    document.querySelector('[data-toggle]').addEventListener('click', async (e) => {
        if (sc.running) { await sc.stop(); e.target.textContent = 'Resume'; document.querySelector('.scan-off').classList.remove('hidden'); }
        else { await sc.start(); e.target.textContent = 'Pause'; }
    });
    document.getElementById('manual').addEventListener('submit', (e) => {
        e.preventDefault(); const c = document.getElementById('code');
        if (c.value.trim()) { lookup(c.value.trim()); c.value = ''; }
    });
    sc.start();
    window.addEventListener('pagehide', () => sc.stop());
    setInterval(() => { document.getElementById('clock').textContent = new Date().toLocaleTimeString([], { hour: 'numeric', minute: '2-digit' }); }, 15000);
})();
</script>
<?php layout_end();
