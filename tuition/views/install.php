<?php
// Install instructions for Android and iPhone (public page).
$bare = !current_user();
if ($bare) define('BARE_LAYOUT', true);
layout_start('Install the app', '', $bare ? ['bare' => true] : []);
?>
<div class="<?= $bare ? 'auth-card' : 'card' ?>" style="max-width:640px">
    <div class="center mb"><img src="<?= url('assets/icons/icon-192.png') ?>" alt="" style="width:72px;border-radius:18px"><h2 class="mt"><?= e(setting('inst_name')) ?></h2>
        <p class="muted">Install this app on your phone for a full-screen, app-like experience.</p>
        <button class="btn" data-install type="button" id="installNow"><?= icon('download') ?> Install now</button>
        <p class="small muted" id="installState"></p></div>
    <h3>🤖 Android (Chrome / Edge / Samsung Internet)</h3>
    <ol class="steps">
        <li>Open this website in <b>Chrome</b>.</li>
        <li>Tap <b>Install now</b> above, or the <b>Install</b> banner that appears automatically.</li>
        <li>If you don't see it: tap the <b>⋮ menu</b> → <b>Install app</b> / <b>Add to Home screen</b>.</li>
        <li>Confirm <b>Install</b>. The app opens full screen from your home screen.</li>
    </ol>
    <h3 class="mt">🍎 iPhone / iPad (Safari)</h3>
    <ol class="steps">
        <li>Open this website in <b>Safari</b>.</li>
        <li>Tap the <b>Share</b> button <span class="kbd">⬆︎</span>.</li>
        <li>Choose <b>Add to Home Screen</b> <span class="kbd">＋</span>, then tap <b>Add</b>.</li>
    </ol>
    <h3 class="mt">💻 Desktop (Chrome / Edge)</h3>
    <ol class="steps"><li>Click the <b>install icon</b> in the address bar, or the <b>Install App</b> button in the sidebar.</li></ol>
    <p class="small muted">Note: installing and the camera scanner need the site to be served over <b>https://</b>.</p>
    <?php if ($bare): ?><p class="center"><a class="btn btn-light" href="<?= url('login') ?>">Go to login</a></p><?php endif; ?>
</div>
<script>
if (window.matchMedia('(display-mode: standalone)').matches || navigator.standalone) document.getElementById('installState').textContent = '✓ You are already using the installed app.';
</script>
<?php layout_end();
