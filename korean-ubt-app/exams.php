<?php
require_once 'config.php';
// Already logged in? Go straight to the app.
if (isset($_SESSION['student_id'])) {
    header('Location: exam_dashboard.php');
    exit;
}
$reg_open = brand('registration_open', '1') === '1';
$phone    = brand('contact_phone');
$wa       = brand_whatsapp_url('Hello, I need help with the ' . brand_full_name() . ' app.');
?>
<!DOCTYPE html>
<html lang="en">
<head>
<?php echo brand_student_head('Student Login'); ?>
</head>
<body class="auth-page">
<div class="auth">

    <!-- Brand / teacher side -->
    <section class="auth-hero" aria-label="About">
        <span class="brush b1"></span><span class="brush b2"></span><span class="brush b3"></span>
        <div class="auth-top">
            <?php echo brand_mark(); ?>
            <span class="lang-pill"><span class="ko">한국어</span> EPS-TOPIK</span>
        </div>

        <div class="hero-body">
            <div class="hero-copy">
                <span class="hero-eyebrow"><span class="dot"></span> UBT exam practice</span>
                <h2 class="hero-title"><?php
                    // Highlight the last two words of the heading
                    $words = preg_split('/\s+/', trim(brand('hero_heading')));
                    $tail  = count($words) > 2 ? array_splice($words, -2) : [];
                    echo htmlspecialchars(implode(' ', $words));
                    if ($tail) echo ' <span class="hl">' . htmlspecialchars(implode(' ', $tail)) . '</span>';
                ?></h2>
                <p class="hero-text"><?php echo be('hero_text'); ?></p>
                <div class="feature-row">
                    <span><i class="fa-solid fa-headphones"></i> Listening</span>
                    <span><i class="fa-solid fa-book-open"></i> Reading</span>
                    <span><i class="fa-solid fa-stopwatch"></i> Timed tests</span>
                    <span><i class="fa-solid fa-chart-simple"></i> Instant results</span>
                </div>
            </div>
            <div class="hero-photo">
                <img src="<?php echo brand_img('teacher_photo'); ?>" alt="<?php echo be('teacher_name'); ?>">
                <div class="teacher-badge">
                    <i class="fa-solid fa-award"></i>
                    <div><b><?php echo be('teacher_name'); ?></b><span><?php echo be('teacher_title'); ?></span></div>
                </div>
            </div>
        </div>
    </section>

    <!-- Login side -->
    <section class="auth-panel">
        <div class="auth-card">
            <h1>Welcome back 👋</h1>
            <p class="sub"><span class="ko">안녕하세요!</span> Log in with your test number to start your exam.</p>

            <div class="alert alert-error" id="errorMessage" role="alert"></div>

            <form id="loginForm" novalidate>
                <div class="field">
                    <label for="studentCode">Test Number</label>
                    <div class="input-box" id="codeWrapper">
                        <i class="fa-regular fa-id-card"></i>
                        <input type="text" id="studentCode" name="studentCode" placeholder="Enter your test number" autocomplete="username" autocapitalize="off" spellcheck="false" required>
                    </div>
                </div>
                <div class="field">
                    <label for="birthday">Date of Birth</label>
                    <div class="input-box" id="birthdayWrapper">
                        <i class="fa-regular fa-calendar"></i>
                        <input type="text" id="birthday" name="birthday" placeholder="YYYYMMDD" inputmode="numeric" maxlength="8" autocomplete="off" required>
                    </div>
                    <p class="hint">Example: 2000 January 15 → <b>20000115</b></p>
                </div>
                <button type="submit" class="btn btn-primary btn-block" id="loginBtn">
                    <span class="spinner"></span>
                    <span>Log In</span>
                    <i class="fa-solid fa-arrow-right btn-label-icon"></i>
                </button>
            </form>

            <?php if ($reg_open): ?>
            <div class="divider">New student?</div>
            <a href="student_register.php" class="btn btn-ghost btn-block"><i class="fa-solid fa-user-plus"></i> Create New Account</a>
            <?php endif; ?>

            <?php if ($phone !== '' || $wa !== ''): ?>
            <div class="contact-strip">
                <span class="cs-ico"><i class="fa-solid fa-headset"></i></span>
                <div class="cs-text">
                    Need help? <?php echo be('contact_name'); ?>
                    <?php if ($phone !== ''): ?><a href="tel:<?php echo brand_tel(); ?>"><?php echo be('contact_phone'); ?></a><?php endif; ?>
                </div>
                <?php if ($wa !== ''): ?><a class="wa" href="<?php echo htmlspecialchars($wa); ?>" target="_blank" rel="noopener" aria-label="WhatsApp"><i class="fa-brands fa-whatsapp"></i></a><?php endif; ?>
            </div>
            <?php endif; ?>
        </div>
        <?php echo brand_app_footer(); ?>
    </section>
</div>

<script>
(function () {
    var form = document.getElementById('loginForm');
    var code = document.getElementById('studentCode');
    var bday = document.getElementById('birthday');
    var cw = document.getElementById('codeWrapper');
    var bw = document.getElementById('birthdayWrapper');
    var btn = document.getElementById('loginBtn');
    var err = document.getElementById('errorMessage');
    var errTimer;

    function showError(msg) {
        err.innerHTML = '<i class="fa-solid fa-circle-exclamation"></i><span></span>';
        err.querySelector('span').textContent = msg;
        err.classList.add('show');
        clearTimeout(errTimer);
        errTimer = setTimeout(function () { err.classList.remove('show'); }, 6000);
    }
    function flash(el) { el.classList.remove('error'); void el.offsetWidth; el.classList.add('error'); setTimeout(function () { el.classList.remove('error'); }, 2000); }
    function validDate(v) {
        if (!/^\d{8}$/.test(v)) return false;
        var y = +v.slice(0, 4), m = +v.slice(4, 6), d = +v.slice(6, 8);
        var dt = new Date(y, m - 1, d);
        return y >= 1950 && y <= new Date().getFullYear() && dt.getMonth() === m - 1 && dt.getDate() === d;
    }

    // No spaces in the test number
    code.addEventListener('keydown', function (e) { if (e.key === ' ') e.preventDefault(); });
    code.addEventListener('input', function () { if (/\s/.test(code.value)) code.value = code.value.replace(/\s+/g, ''); cw.classList.remove('error', 'success'); });
    code.addEventListener('blur', function () { if (code.value.trim()) cw.classList.add('success'); });
    bday.addEventListener('input', function () {
        bday.value = bday.value.replace(/\D/g, '').slice(0, 8);
        bw.classList.remove('success', 'error');
        if (bday.value.length === 8) bw.classList.add(validDate(bday.value) ? 'success' : 'error');
    });

    form.addEventListener('submit', function (e) {
        e.preventDefault();
        var c = code.value.replace(/\s+/g, ''), b = bday.value.replace(/\D+/g, '');
        if (!c) { showError('Please enter your test number'); flash(cw); code.focus(); return; }
        if (b.length !== 8) { showError('Please enter date of birth as YYYYMMDD (8 digits)'); flash(bw); bday.focus(); return; }

        btn.disabled = true; btn.classList.add('loading'); err.classList.remove('show');
        fetch('exam_login.php', {
            method: 'POST',
            headers: { 'Content-Type': 'application/x-www-form-urlencoded' },
            body: 'studentCode=' + encodeURIComponent(c) + '&birthday=' + encodeURIComponent(b)
        })
        .then(function (r) { return r.json(); })
        .then(function (data) {
            if (data.success) {
                cw.classList.add('success'); bw.classList.add('success');
                setTimeout(function () { window.location.href = 'exam_dashboard.php'; }, 350);
            } else {
                btn.disabled = false; btn.classList.remove('loading');
                showError(data.message || 'Login failed. Please try again.');
                flash(cw); flash(bw);
            }
        })
        .catch(function () {
            btn.disabled = false; btn.classList.remove('loading');
            showError('Connection error. Please check your internet and try again.');
        });
    });
})();
</script>
</body>
</html>
