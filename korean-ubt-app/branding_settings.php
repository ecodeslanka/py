<?php
$page_title = "Branding & Theme";
require_once 'config.php';

if (!isset($_SESSION['user_id'])) {
    header('Location: login.php');
    exit;
}
if (empty($_SESSION['brand_csrf'])) {
    $_SESSION['brand_csrf'] = bin2hex(random_bytes(16));
}

$messages = [];
$errors   = [];

if ($_SERVER['REQUEST_METHOD'] === 'POST') {
    if (!hash_equals($_SESSION['brand_csrf'], $_POST['csrf'] ?? '')) {
        $errors[] = 'Your session expired. Please try again.';
    } elseif (isset($_POST['reset_theme'])) {
        $d = brand_defaults();
        brand_save(['color_primary' => $d['color_primary'], 'color_ink' => $d['color_ink'], 'color_accent' => $d['color_accent']]);
        $messages[] = 'Colours reset to the default theme.';
    } else {
        $text_keys = ['site_name', 'app_title', 'tagline', 'teacher_name', 'teacher_title', 'welcome_text', 'hero_heading', 'hero_text',
                      'contact_name', 'contact_phone', 'contact_phone_2', 'whatsapp', 'email', 'address',
                      'facebook', 'youtube', 'tiktok', 'telegram', 'papers_url', 'powered_by', 'powered_url', 'footer_note'];
        $save = [];
        foreach ($text_keys as $k) {
            $save[$k] = trim((string)($_POST[$k] ?? ''));
        }
        foreach (['site_name' => 'Academy name', 'app_title' => 'App title'] as $k => $label) {
            if ($save[$k] === '') $errors[] = $label . ' cannot be empty.';
        }
        foreach (['facebook', 'youtube', 'tiktok', 'telegram', 'papers_url', 'powered_url'] as $k) {
            if ($save[$k] !== '' && !preg_match('~^https?://~i', $save[$k]) && !preg_match('~^[\w./-]+\.php~', $save[$k])) {
                $save[$k] = 'https://' . $save[$k];
            }
        }
        if ($save['email'] !== '' && !filter_var($save['email'], FILTER_VALIDATE_EMAIL)) {
            $errors[] = 'Please enter a valid email address.';
        }
        foreach (['color_primary', 'color_ink', 'color_accent'] as $k) {
            $v = trim($_POST[$k] ?? '');
            if (preg_match('/^#[0-9a-fA-F]{6}$/', $v)) $save[$k] = strtolower($v);
        }
        $save['registration_open'] = isset($_POST['registration_open']) ? '1' : '0';

        // Images
        foreach (['logo' => 'logo', 'teacher_photo' => 'teacher'] as $key => $prefix) {
            if (!empty($_POST['remove_' . $key])) {
                $save[$key] = brand_defaults()[$key];
                continue;
            }
            [$ok, $res] = brand_upload_image($_FILES[$key . '_file'] ?? null, $prefix);
            if ($ok) $save[$key] = $res;
            elseif ($res !== '') $errors[] = ($key === 'logo' ? 'Logo: ' : 'Photo: ') . $res;
        }

        if (!$errors) {
            brand_save($save);
            $messages[] = 'Branding saved. Students will see the changes right away.';
        }
    }
}

$b = brand_all(true);
function bv($k) { global $b; return htmlspecialchars($b[$k] ?? '', ENT_QUOTES, 'UTF-8'); }

include 'header.php';
?>
<style>
.bs-wrap { max-width: 1200px; margin: 0 auto; padding: 1.5rem 0 3rem; }
.bs-head { display: flex; flex-wrap: wrap; align-items: center; justify-content: space-between; gap: 1rem; margin-bottom: 1.25rem; }
.bs-head h1 { font-size: 1.6rem; font-weight: 800; color: #0f172a; margin: 0; }
.bs-head p { color: #64748b; margin: .2rem 0 0; }
.bs-grid { display: grid; grid-template-columns: minmax(0, 1fr) 360px; gap: 1.25rem; align-items: start; }
.bs-card { background: #fff; border: 1px solid #e2e8f0; border-radius: 18px; padding: 1.4rem; margin-bottom: 1.25rem; box-shadow: 0 1px 2px rgba(15,23,42,.04); }
.bs-card h2 { display: flex; align-items: center; gap: .6rem; font-size: 1.05rem; font-weight: 800; margin: 0 0 1.1rem; color: #0f172a; }
.bs-card h2 i { width: 34px; height: 34px; border-radius: 10px; display: grid; place-items: center; background: var(--brand-light, #e8eefc); color: var(--primary-color); font-size: .9rem; }
.bs-row { display: grid; grid-template-columns: 1fr 1fr; gap: 0 1rem; }
.bs-field { margin-bottom: 1rem; }
.bs-field label { display: block; font-size: .82rem; font-weight: 700; color: #334155; margin-bottom: .35rem; }
.bs-field input[type=text], .bs-field input[type=email], .bs-field input[type=tel], .bs-field input[type=url], .bs-field textarea {
    width: 100%; padding: .75rem .9rem; border: 1.5px solid #e2e8f0; border-radius: 11px; font: inherit; font-size: .95rem; background: #f8fafc; transition: border-color .2s, background .2s; box-sizing: border-box; }
.bs-field textarea { min-height: 78px; resize: vertical; }
.bs-field input:focus, .bs-field textarea:focus { outline: none; border-color: var(--primary-color); background: #fff; box-shadow: 0 0 0 4px rgba(29,78,216,.1); }
.bs-field small { display: block; color: #94a3b8; font-size: .75rem; margin-top: .3rem; }
.img-pick { display: flex; align-items: center; gap: 1rem; padding: 1rem; border: 1.5px dashed #cbd5e1; border-radius: 14px; background: #f8fafc; }
.img-pick img { width: 86px; height: 86px; object-fit: contain; border-radius: 14px; background: #fff; border: 1px solid #e2e8f0; flex-shrink: 0; }
.img-pick.photo img { object-fit: cover; object-position: top; }
.img-pick .ip-body { min-width: 0; flex: 1; }
.img-pick .ip-body b { display: block; font-size: .92rem; }
.img-pick .ip-body small { color: #94a3b8; font-size: .75rem; }
.img-pick .ip-actions { display: flex; flex-wrap: wrap; gap: .5rem; margin-top: .55rem; align-items: center; }
.img-pick input[type=file] { display: none; }
.img-pick .pick-btn { display: inline-flex; align-items: center; gap: .4rem; padding: .5rem .85rem; border-radius: 9px; background: var(--primary-color); color: #fff; font-size: .82rem; font-weight: 700; cursor: pointer; }
.img-pick .rm { font-size: .78rem; color: #64748b; display: inline-flex; align-items: center; gap: .3rem; cursor: pointer; }
.colors { display: grid; grid-template-columns: repeat(3, 1fr); gap: .8rem; }
.color-sw { border: 1.5px solid #e2e8f0; border-radius: 14px; padding: .7rem; display: flex; align-items: center; gap: .6rem; cursor: pointer; }
.color-sw input[type=color] { width: 42px; height: 42px; border: 0; border-radius: 10px; padding: 0; background: none; cursor: pointer; flex-shrink: 0; }
.color-sw b { display: block; font-size: .82rem; }
.color-sw code { font-size: .72rem; color: #64748b; }
.presets { display: flex; flex-wrap: wrap; gap: .5rem; margin-top: .9rem; }
.presets button { display: inline-flex; align-items: center; gap: .4rem; border: 1px solid #e2e8f0; background: #fff; border-radius: 999px; padding: .35rem .7rem .35rem .4rem; font-size: .78rem; font-weight: 700; cursor: pointer; }
.presets button span { display: inline-flex; }
.presets button span i { width: 14px; height: 14px; border-radius: 50%; display: block; margin-right: -4px; border: 2px solid #fff; }
.switch { display: flex; align-items: center; justify-content: space-between; gap: 1rem; padding: .9rem 1rem; border-radius: 12px; background: #f8fafc; border: 1px solid #e2e8f0; }
.switch b { display: block; font-size: .92rem; } .switch small { color: #64748b; font-size: .78rem; }
.switch input { width: 46px; height: 26px; appearance: none; -webkit-appearance: none; background: #cbd5e1; border-radius: 999px; position: relative; cursor: pointer; transition: background .2s; flex-shrink: 0; }
.switch input::after { content: ''; position: absolute; top: 3px; left: 3px; width: 20px; height: 20px; border-radius: 50%; background: #fff; transition: transform .2s; box-shadow: 0 1px 3px rgba(0,0,0,.2); }
.switch input:checked { background: #16a34a; } .switch input:checked::after { transform: translateX(20px); }
.bs-msg { padding: .85rem 1rem; border-radius: 12px; margin-bottom: 1rem; font-weight: 600; display: flex; gap: .6rem; align-items: center; }
.bs-msg.ok { background: #ecfdf5; color: #047857; border: 1px solid #a7f3d0; }
.bs-msg.err { background: #fef2f2; color: #b91c1c; border: 1px solid #fecaca; }
.save-bar { position: sticky; bottom: 0; z-index: 20; display: flex; justify-content: flex-end; gap: .6rem; padding: .9rem 0; background: linear-gradient(to top, var(--light, #f8fafc) 70%, transparent); }
.btn-save { display: inline-flex; align-items: center; gap: .5rem; border: 0; border-radius: 12px; padding: .85rem 1.4rem; background: var(--primary-color); color: #fff; font-weight: 800; font-size: .95rem; cursor: pointer; box-shadow: 0 10px 20px -8px var(--primary-color); }
.btn-soft { display: inline-flex; align-items: center; gap: .5rem; border: 1px solid #e2e8f0; border-radius: 12px; padding: .85rem 1.1rem; background: #fff; color: #334155; font-weight: 700; cursor: pointer; text-decoration: none; font-size: .9rem; }
/* Live preview (phone) */
.preview { position: sticky; top: 84px; }
.phone { width: 300px; margin: 0 auto; border-radius: 38px; padding: 10px; background: #0f172a; box-shadow: 0 30px 60px -20px rgba(15,23,42,.45); }
.phone-screen { border-radius: 30px; overflow: hidden; background: #f4f7fd; height: 560px; display: flex; flex-direction: column; font-family: 'Plus Jakarta Sans', system-ui, sans-serif; }
.pv-top { display: flex; align-items: center; gap: .55rem; padding: 16px 14px 8px; }
.pv-top img { width: 34px; height: 34px; border-radius: 10px; object-fit: contain; background: #fff; }
.pv-top b { font-size: .8rem; display: block; line-height: 1.1; color: #0f1b3d; }
.pv-top span { font-size: .6rem; font-weight: 800; letter-spacing: .1em; text-transform: uppercase; color: var(--pv-primary); }
.pv-hero { margin: 6px 12px; border-radius: 20px; padding: 14px; color: #fff; display: grid; grid-template-columns: 1fr 44%; min-height: 150px; position: relative; overflow: hidden;
    background: radial-gradient(260px 160px at 100% 0%, var(--pv-primary), transparent 70%), var(--pv-ink); }
.pv-hero small { color: var(--pv-accent); font-size: .55rem; font-weight: 800; letter-spacing: .14em; }
.pv-hero h4 { font-size: 1.15rem; margin: 2px 0; font-weight: 900; }
.pv-hero p { font-size: .62rem; opacity: .75; margin: 0; }
.pv-hero img { align-self: end; width: 100%; max-height: 140px; object-fit: contain; object-position: bottom; margin: 0 -14px -14px 0; background: #fff; border-radius: 12px 12px 0 0; }
.pv-tiles { display: grid; grid-template-columns: 1fr 1fr; gap: 8px; padding: 10px 12px; }
.pv-tile { background: #fff; border-radius: 14px; padding: 10px; border: 1px solid #e4e9f5; font-size: .66rem; font-weight: 800; color: #0f1b3d; }
.pv-tile i { width: 28px; height: 28px; border-radius: 9px; display: grid; place-items: center; color: #fff; margin-bottom: 8px; font-size: .7rem; }
.pv-tile.f { grid-column: span 2; background: var(--pv-primary); color: #fff; display: flex; align-items: center; gap: 8px; border: 0; }
.pv-tile.f i { background: rgba(255,255,255,.2); margin: 0; }
.pv-tile.f em { margin-left: auto; width: 24px; height: 24px; border-radius: 50%; background: var(--pv-accent); color: var(--pv-ink); display: grid; place-items: center; font-style: normal; }
.pv-tab { margin: auto 10px 10px; background: #fff; border-radius: 16px; display: flex; justify-content: space-around; padding: 9px 0; border: 1px solid #e4e9f5; font-size: .55rem; font-weight: 700; color: #8a93ad; }
.pv-tab div { display: flex; flex-direction: column; align-items: center; gap: 3px; }
.pv-tab div.on { color: var(--pv-primary); }
.pv-links { display: flex; gap: .5rem; justify-content: center; margin-top: 1rem; flex-wrap: wrap; }
@media (max-width: 1100px) { .bs-grid { grid-template-columns: 1fr; } .preview { position: static; order: -1; } }
@media (max-width: 640px) {
    .bs-row, .colors { grid-template-columns: 1fr; }
    .bs-card { padding: 1.1rem; border-radius: 16px; }
    .phone { width: 260px; } .phone-screen { height: 480px; }
    .img-pick { flex-direction: column; align-items: flex-start; }
    .save-bar { justify-content: stretch; } .save-bar > * { flex: 1; justify-content: center; }
}
</style>

<main class="main-content">
<div class="container bs-wrap">
    <div class="bs-head">
        <div>
            <h1><i class="fas fa-palette" style="color:var(--primary-color)"></i> Branding &amp; Theme</h1>
            <p>Change the academy name, logo, teacher photo, contact numbers and app colours. Students see changes instantly.</p>
        </div>
    </div>

    <?php foreach ($messages as $m): ?><div class="bs-msg ok"><i class="fas fa-circle-check"></i> <?php echo htmlspecialchars($m); ?></div><?php endforeach; ?>
    <?php foreach ($errors as $m): ?><div class="bs-msg err"><i class="fas fa-triangle-exclamation"></i> <?php echo htmlspecialchars($m); ?></div><?php endforeach; ?>

    <form method="post" enctype="multipart/form-data" id="brandForm">
    <input type="hidden" name="csrf" value="<?php echo $_SESSION['brand_csrf']; ?>">
    <div class="bs-grid">
        <div>
            <!-- Identity -->
            <section class="bs-card">
                <h2><i class="fas fa-id-badge"></i> Academy &amp; App name</h2>
                <div class="bs-row">
                    <div class="bs-field"><label>Academy / brand name *</label><input type="text" name="site_name" id="f_site_name" value="<?php echo bv('site_name'); ?>" required maxlength="80"></div>
                    <div class="bs-field"><label>App title *</label><input type="text" name="app_title" id="f_app_title" value="<?php echo bv('app_title'); ?>" required maxlength="60"><small>Shown under the name, e.g. "UBT Exam"</small></div>
                </div>
                <div class="bs-field"><label>Tagline</label><input type="text" name="tagline" value="<?php echo bv('tagline'); ?>" maxlength="160"></div>
                <div class="bs-row">
                    <div class="bs-field"><label>Teacher name</label><input type="text" name="teacher_name" value="<?php echo bv('teacher_name'); ?>" maxlength="80"></div>
                    <div class="bs-field"><label>Teacher title</label><input type="text" name="teacher_title" value="<?php echo bv('teacher_title'); ?>" maxlength="80"></div>
                </div>
                <div class="bs-field"><label>Login page heading</label><input type="text" name="hero_heading" value="<?php echo bv('hero_heading'); ?>" maxlength="120"><small>The last two words are highlighted.</small></div>
                <div class="bs-field"><label>Login page text</label><textarea name="hero_text" maxlength="300"><?php echo bv('hero_text'); ?></textarea></div>
                <div class="bs-field"><label>Dashboard welcome message</label><textarea name="welcome_text" id="f_welcome" maxlength="300"><?php echo bv('welcome_text'); ?></textarea><small>Sinhala, Tamil, Korean or English.</small></div>
            </section>

            <!-- Images -->
            <section class="bs-card">
                <h2><i class="fas fa-image"></i> Logo &amp; photo</h2>
                <div class="bs-row">
                    <div class="bs-field">
                        <label>Logo</label>
                        <div class="img-pick">
                            <img src="<?php echo brand_img('logo'); ?>" alt="Logo" id="pv_logo_img">
                            <div class="ip-body">
                                <b>App logo / icon</b><small>Square PNG with transparent background works best. Max 3 MB.</small>
                                <div class="ip-actions">
                                    <label class="pick-btn"><i class="fas fa-upload"></i> Upload<input type="file" name="logo_file" accept="image/png,image/jpeg,image/webp,image/gif" data-preview="pv_logo_img,pv_logo"></label>
                                    <label class="rm"><input type="checkbox" name="remove_logo" value="1"> Use default</label>
                                </div>
                            </div>
                        </div>
                    </div>
                    <div class="bs-field">
                        <label>Teacher photo</label>
                        <div class="img-pick photo">
                            <img src="<?php echo brand_img('teacher_photo'); ?>" alt="Teacher" id="pv_photo_img">
                            <div class="ip-body">
                                <b>Hero photo</b><small>Portrait on a white background looks best. Max 3 MB.</small>
                                <div class="ip-actions">
                                    <label class="pick-btn"><i class="fas fa-upload"></i> Upload<input type="file" name="teacher_photo_file" accept="image/png,image/jpeg,image/webp,image/gif" data-preview="pv_photo_img,pv_photo"></label>
                                    <label class="rm"><input type="checkbox" name="remove_teacher_photo" value="1"> Use default</label>
                                </div>
                            </div>
                        </div>
                    </div>
                </div>
            </section>

            <!-- Contact -->
            <section class="bs-card">
                <h2><i class="fas fa-phone"></i> Contact details</h2>
                <div class="bs-row">
                    <div class="bs-field"><label>Contact person</label><input type="text" name="contact_name" value="<?php echo bv('contact_name'); ?>" maxlength="80"></div>
                    <div class="bs-field"><label>Contact number</label><input type="tel" name="contact_phone" value="<?php echo bv('contact_phone'); ?>" placeholder="07X XXX XXXX" maxlength="30"></div>
                </div>
                <div class="bs-row">
                    <div class="bs-field"><label>Second number</label><input type="tel" name="contact_phone_2" value="<?php echo bv('contact_phone_2'); ?>" maxlength="30"></div>
                    <div class="bs-field"><label>WhatsApp number</label><input type="tel" name="whatsapp" value="<?php echo bv('whatsapp'); ?>" placeholder="07X XXX XXXX" maxlength="30"><small>07X numbers are converted to +94 automatically.</small></div>
                </div>
                <div class="bs-row">
                    <div class="bs-field"><label>Email</label><input type="email" name="email" value="<?php echo bv('email'); ?>" maxlength="120"></div>
                    <div class="bs-field"><label>Address</label><input type="text" name="address" value="<?php echo bv('address'); ?>" maxlength="200"></div>
                </div>
                <div class="bs-row">
                    <div class="bs-field"><label><i class="fab fa-facebook"></i> Facebook page</label><input type="text" name="facebook" value="<?php echo bv('facebook'); ?>" placeholder="https://facebook.com/..."></div>
                    <div class="bs-field"><label><i class="fab fa-youtube"></i> YouTube channel</label><input type="text" name="youtube" value="<?php echo bv('youtube'); ?>" placeholder="https://youtube.com/@..."></div>
                </div>
                <div class="bs-row">
                    <div class="bs-field"><label><i class="fab fa-tiktok"></i> TikTok</label><input type="text" name="tiktok" value="<?php echo bv('tiktok'); ?>" placeholder="https://tiktok.com/@..."></div>
                    <div class="bs-field"><label><i class="fab fa-telegram"></i> Telegram</label><input type="text" name="telegram" value="<?php echo bv('telegram'); ?>" placeholder="https://t.me/..."></div>
                </div>
            </section>

            <!-- Theme -->
            <section class="bs-card">
                <h2><i class="fas fa-swatchbook"></i> Theme colours</h2>
                <div class="colors">
                    <label class="color-sw"><input type="color" name="color_primary" id="c_primary" value="<?php echo bv('color_primary'); ?>"><span><b>Primary</b><code id="c_primary_t"><?php echo bv('color_primary'); ?></code></span></label>
                    <label class="color-sw"><input type="color" name="color_ink" id="c_ink" value="<?php echo bv('color_ink'); ?>"><span><b>Dark / navy</b><code id="c_ink_t"><?php echo bv('color_ink'); ?></code></span></label>
                    <label class="color-sw"><input type="color" name="color_accent" id="c_accent" value="<?php echo bv('color_accent'); ?>"><span><b>Accent</b><code id="c_accent_t"><?php echo bv('color_accent'); ?></code></span></label>
                </div>
                <div class="presets">
                    <?php foreach ([
                        ['Royal Blue', '#1d4ed8', '#0b1736', '#f5b301'],
                        ['Korea Red',  '#e11d48', '#1a1033', '#2563eb'],
                        ['Emerald',    '#059669', '#052e2b', '#fbbf24'],
                        ['Violet',     '#7c3aed', '#1e1038', '#f472b6'],
                        ['Ocean',      '#0891b2', '#082f49', '#f97316'],
                        ['Midnight',   '#334155', '#020617', '#38bdf8'],
                    ] as $p): ?>
                    <button type="button" data-p="<?php echo $p[1]; ?>" data-i="<?php echo $p[2]; ?>" data-a="<?php echo $p[3]; ?>"><span><i style="background:<?php echo $p[1]; ?>"></i><i style="background:<?php echo $p[2]; ?>"></i><i style="background:<?php echo $p[3]; ?>"></i></span> <?php echo $p[0]; ?></button>
                    <?php endforeach; ?>
                </div>
            </section>

            <!-- App options -->
            <section class="bs-card">
                <h2><i class="fas fa-sliders"></i> App options</h2>
                <div class="switch" style="margin-bottom:1rem">
                    <div><b>Student self-registration</b><small>Show "Create New Account" on the login page.</small></div>
                    <input type="checkbox" name="registration_open" value="1" <?php echo ($b['registration_open'] ?? '1') === '1' ? 'checked' : ''; ?>>
                </div>
                <div class="bs-field"><label>Papers link (PDF button on student home)</label><input type="text" name="papers_url" value="<?php echo bv('papers_url'); ?>" placeholder="https://... or pdf_viewer.php"><small>Leave empty to hide the button.</small></div>
                <div class="bs-row">
                    <div class="bs-field"><label>Technology by (name)</label><input type="text" name="powered_by" value="<?php echo bv('powered_by'); ?>" maxlength="60"></div>
                    <div class="bs-field"><label>Technology by (link)</label><input type="text" name="powered_url" value="<?php echo bv('powered_url'); ?>"></div>
                </div>
                <div class="bs-field"><label>Footer note</label><input type="text" name="footer_note" value="<?php echo bv('footer_note'); ?>" maxlength="160" placeholder="e.g. Reg. No. / slogan"></div>
            </section>

            <div class="save-bar">
                <button type="submit" name="reset_theme" value="1" class="btn-soft" formnovalidate onclick="return confirm('Reset colours to the default theme?')"><i class="fas fa-rotate-left"></i> Reset colours</button>
                <button type="submit" class="btn-save"><i class="fas fa-floppy-disk"></i> Save changes</button>
            </div>
        </div>

        <!-- Live preview -->
        <aside class="preview">
            <div class="bs-card" style="padding:1.2rem">
                <h2><i class="fas fa-mobile-screen"></i> Live preview</h2>
                <div class="phone" id="phone" style="--pv-primary:<?php echo bv('color_primary'); ?>;--pv-ink:<?php echo bv('color_ink'); ?>;--pv-accent:<?php echo bv('color_accent'); ?>">
                    <div class="phone-screen">
                        <div class="pv-top">
                            <img src="<?php echo brand_img('logo'); ?>" id="pv_logo" alt="">
                            <div><b id="pv_name"><?php echo bv('site_name'); ?></b><span id="pv_title"><?php echo bv('app_title'); ?></span></div>
                        </div>
                        <div class="pv-hero">
                            <div><small>환영합니다 · WELCOME</small><h4>안녕하세요!</h4><p id="pv_welcome"><?php echo bv('welcome_text'); ?></p></div>
                            <img src="<?php echo brand_img('teacher_photo'); ?>" id="pv_photo" alt="">
                        </div>
                        <div class="pv-tiles">
                            <div class="pv-tile f"><i class="fas fa-pen-nib"></i> Start a UBT Exam <em><i class="fas fa-arrow-right" style="background:none;width:auto;height:auto;margin:0;color:inherit"></i></em></div>
                            <div class="pv-tile"><i class="fas fa-circle-play" style="background:#e11d48"></i>Recordings</div>
                            <div class="pv-tile"><i class="fas fa-tower-broadcast" style="background:#0d9488"></i>Live Classes</div>
                        </div>
                        <div class="pv-tab">
                            <div class="on"><i class="fas fa-house"></i>Home</div><div><i class="fas fa-pen-nib"></i>Exams</div><div><i class="fas fa-circle-play"></i>Videos</div><div><i class="fas fa-file-lines"></i>Docs</div>
                        </div>
                    </div>
                </div>
                <div class="pv-links">
                    <a href="exams.php" target="_blank" class="btn-soft"><i class="fas fa-right-to-bracket"></i> Student login</a>
                    <a href="student_register.php" target="_blank" class="btn-soft"><i class="fas fa-user-plus"></i> Registration</a>
                </div>
            </div>
        </aside>
    </div>
    </form>
</div>
</main>

<script>
(function () {
    var phone = document.getElementById('phone');
    function setC(id, v) {
        var el = document.getElementById(id); el.value = v;
        document.getElementById(id + '_t').textContent = v;
        var map = { c_primary: '--pv-primary', c_ink: '--pv-ink', c_accent: '--pv-accent' };
        phone.style.setProperty(map[id], v);
    }
    ['c_primary', 'c_ink', 'c_accent'].forEach(function (id) {
        document.getElementById(id).addEventListener('input', function () { setC(id, this.value); });
    });
    document.querySelectorAll('.presets button').forEach(function (b) {
        b.addEventListener('click', function () { setC('c_primary', b.dataset.p); setC('c_ink', b.dataset.i); setC('c_accent', b.dataset.a); });
    });
    function bindText(src, dst) {
        var s = document.getElementById(src), d = document.getElementById(dst);
        s.addEventListener('input', function () { d.textContent = s.value; });
    }
    bindText('f_site_name', 'pv_name'); bindText('f_app_title', 'pv_title'); bindText('f_welcome', 'pv_welcome');
    document.querySelectorAll('input[type=file][data-preview]').forEach(function (inp) {
        inp.addEventListener('change', function () {
            var f = inp.files[0]; if (!f) return;
            var url = URL.createObjectURL(f);
            inp.dataset.preview.split(',').forEach(function (id) { document.getElementById(id).src = url; });
        });
    });
})();
</script>

<?php include 'footer.php'; ?>
