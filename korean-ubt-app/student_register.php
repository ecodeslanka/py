<?php
require_once 'config.php';
require_once 'batch_helper.php';
$__conn = getDBConnection();
// ?batch=ID from the shared link; invalid / inactive / missing -> default batch
$reg_batch_id   = resolveBatchId($__conn, $_GET['batch'] ?? '', true);
$reg_batch      = getBatchById($__conn, $reg_batch_id);
$reg_batch_name = $reg_batch ? $reg_batch['batch_name'] : DEFAULT_BATCH_NAME;
$__conn->close();

$reg_open = brand('registration_open', '1') === '1';
$phone    = brand('contact_phone');
$wa       = brand_whatsapp_url('Hello, I registered for the ' . brand_full_name() . ' app.');
?>
<!DOCTYPE html>
<html lang="en">
<head>
<?php echo brand_student_head('Student Registration'); ?>
</head>
<body class="auth-page">
<div class="auth">

    <section class="auth-hero" aria-label="About">
        <span class="brush b1"></span><span class="brush b2"></span><span class="brush b3"></span>
        <div class="auth-top">
            <?php echo brand_mark(); ?>
            <a href="exams.php" class="lang-pill"><i class="fa-solid fa-arrow-left"></i> Log in</a>
        </div>
        <div class="hero-body">
            <div class="hero-copy">
                <span class="hero-eyebrow"><span class="dot"></span> Join the class</span>
                <h2 class="hero-title">Start your journey to <span class="hl">Korea</span></h2>
                <p class="hero-text">Create your student account in less than a minute and get access to UBT model papers, recordings, live classes and your results.</p>
                <div class="feature-row">
                    <span><i class="fa-solid fa-laptop"></i> Real UBT style</span>
                    <span><i class="fa-solid fa-video"></i> Class recordings</span>
                    <span><i class="fa-solid fa-tower-broadcast"></i> Live classes</span>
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

    <section class="auth-panel">
        <div class="auth-card">
        <?php if (!$reg_open): ?>
            <h1>Registration closed</h1>
            <p class="sub">New registrations are not open right now. Please contact us for details.</p>
            <?php echo brand_social_links(); ?>
            <div class="divider">Already registered?</div>
            <a href="exams.php" class="btn btn-primary btn-block"><i class="fa-solid fa-right-to-bracket"></i> Log In</a>
        <?php else: ?>
            <div id="registrationFormContainer">
                <div class="steps" aria-hidden="true"><span class="on" id="st1"></span><span id="st2"></span><span id="st3"></span></div>
                <h1>Create your account</h1>
                <p class="sub"><span class="ko">환영합니다!</span> Fill in your details below.</p>

                <span class="batch-chip"><i class="fa-solid fa-layer-group"></i> Batch <?php echo htmlspecialchars($reg_batch_name); ?></span>

                <div class="alert alert-error" id="errorMessage" role="alert"></div>

                <form id="registrationForm" enctype="multipart/form-data" novalidate>
                    <input type="hidden" name="batch_id" value="<?php echo (int)$reg_batch_id; ?>">

                    <label class="photo-pick" for="studentImage">
                        <span class="pp-img" id="imagePreview"><i class="fa-solid fa-camera"></i></span>
                        <span>
                            <b>Add your photo</b>
                            <span id="fileSizeInfo">Optional · JPG / PNG · max 200 KB</span>
                        </span>
                        <input type="file" id="studentImage" name="studentImage" accept="image/*">
                    </label>

                    <div class="field">
                        <label for="studentName">Full Name</label>
                        <div class="input-box" id="nameWrapper">
                            <i class="fa-regular fa-user"></i>
                            <input type="text" id="studentName" name="studentName" placeholder="Your full name" autocomplete="name" required>
                        </div>
                    </div>

                    <div class="grid-2">
                        <div class="field">
                            <label for="studentCode">Test Number / Student Code</label>
                            <div class="input-box" id="codeWrapper">
                                <i class="fa-regular fa-id-card"></i>
                                <input type="text" id="studentCode" name="studentCode" placeholder="Choose a code" autocapitalize="off" spellcheck="false" autocomplete="off" required>
                            </div>
                        </div>
                        <div class="field">
                            <label for="mobileNo">Mobile Number</label>
                            <div class="input-box" id="mobileWrapper">
                                <i class="fa-solid fa-mobile-screen"></i>
                                <input type="tel" id="mobileNo" name="mobileNo" placeholder="07XXXXXXXX" inputmode="numeric" maxlength="10" autocomplete="tel" required>
                            </div>
                        </div>
                    </div>

                    <div class="field">
                        <label for="birthday">Date of Birth</label>
                        <div class="input-box" id="birthdayWrapper">
                            <i class="fa-regular fa-calendar"></i>
                            <input type="text" id="birthday" name="birthday" placeholder="YYYYMMDD" inputmode="numeric" maxlength="8" autocomplete="off" required>
                        </div>
                        <p class="hint">You will use your test number + birthday (e.g. <b>19950831</b>) to log in.</p>
                    </div>

                    <button type="submit" class="btn btn-primary btn-block" id="submitBtn">
                        <span class="spinner"></span>
                        <span>Create Account</span>
                        <i class="fa-solid fa-arrow-right btn-label-icon"></i>
                    </button>
                </form>

                <div class="divider">Already have an account?</div>
                <a href="exams.php" class="btn btn-outline btn-block"><i class="fa-solid fa-right-to-bracket"></i> Log In</a>
            </div>

            <!-- Success -->
            <div class="success-view" id="successScreen">
                <div class="tick"><i class="fa-solid fa-check"></i></div>
                <h1>You're registered! 🎉</h1>
                <p class="sub">Save these details. You need them to log in.</p>
                <div class="ticket">
                    <div class="ticket-head"><span>TEST NUMBER</span><span class="code" id="displayStudentCode">-</span></div>
                    <div class="ticket-row"><span>Name</span><b id="displayStudentName">-</b></div>
                    <div class="ticket-row"><span>Mobile</span><b id="displayMobileNo">-</b></div>
                    <div class="ticket-row"><span>Birthday (password)</span><b id="displayBirthday">-</b></div>
                    <div class="ticket-row"><span>Batch</span><b><?php echo htmlspecialchars($reg_batch_name); ?></b></div>
                </div>
                <a href="exams.php" class="btn btn-primary btn-block"><i class="fa-solid fa-bullseye"></i> Log In &amp; Start Exam</a>
                <div style="height:10px"></div>
                <a href="?batch=<?php echo (int)$reg_batch_id; ?>" class="btn btn-ghost btn-block"><i class="fa-solid fa-user-plus"></i> Register Another Student</a>
            </div>

            <?php if ($phone !== '' || $wa !== ''): ?>
            <div class="contact-strip">
                <span class="cs-ico"><i class="fa-solid fa-headset"></i></span>
                <div class="cs-text">
                    Questions? <?php echo be('contact_name'); ?>
                    <?php if ($phone !== ''): ?><a href="tel:<?php echo brand_tel(); ?>"><?php echo be('contact_phone'); ?></a><?php endif; ?>
                </div>
                <?php if ($wa !== ''): ?><a class="wa" href="<?php echo htmlspecialchars($wa); ?>" target="_blank" rel="noopener" aria-label="WhatsApp"><i class="fa-brands fa-whatsapp"></i></a><?php endif; ?>
            </div>
            <?php endif; ?>
        <?php endif; ?>
        </div>
        <?php echo brand_app_footer(); ?>
    </section>
</div>

<?php if ($reg_open): ?>
<script>
(function () {
    var form = document.getElementById('registrationForm');
    var $ = function (id) { return document.getElementById(id); };
    var err = $('errorMessage'), btn = $('submitBtn'), errTimer;

    function showError(msg) {
        err.innerHTML = '<i class="fa-solid fa-circle-exclamation"></i><span></span>';
        err.querySelector('span').textContent = msg;
        err.classList.add('show');
        err.scrollIntoView({ behavior: 'smooth', block: 'center' });
        clearTimeout(errTimer);
        errTimer = setTimeout(function () { err.classList.remove('show'); }, 7000);
    }
    function mark(w, ok) { w.classList.remove('success', 'error'); if (ok === true) w.classList.add('success'); if (ok === false) w.classList.add('error'); }
    function validDate(v) {
        if (!/^\d{8}$/.test(v)) return false;
        var y = +v.slice(0, 4), m = +v.slice(4, 6), d = +v.slice(6, 8), dt = new Date(y, m - 1, d);
        return y >= 1950 && y <= new Date().getFullYear() && dt.getMonth() === m - 1 && dt.getDate() === d;
    }
    function progress() {
        var n = 0;
        if ($('studentName').value.trim().length >= 3) n++;
        if ($('studentCode').value.trim() && /^0\d{9}$/.test($('mobileNo').value)) n++;
        if (validDate($('birthday').value)) n++;
        ['st1', 'st2', 'st3'].forEach(function (id, i) { $(id).classList.toggle('on', i < Math.max(1, n)); });
    }

    // Photo preview (max 200 KB, same as server)
    $('studentImage').addEventListener('change', function (e) {
        var f = e.target.files[0], info = $('fileSizeInfo'), prev = $('imagePreview');
        if (!f) return;
        var kb = (f.size / 1024).toFixed(1);
        if (f.size > 204800) {
            info.innerHTML = '<span style="color:#e5484d">Too large: ' + kb + ' KB (max 200 KB)</span>';
            e.target.value = ''; prev.innerHTML = '<i class="fa-solid fa-camera"></i>'; return;
        }
        info.innerHTML = '<span style="color:#12a46b"><i class="fa-solid fa-circle-check"></i> ' + kb + ' KB · tap to change</span>';
        var r = new FileReader();
        r.onload = function (ev) { prev.innerHTML = ''; var img = new Image(); img.src = ev.target.result; img.alt = 'Preview'; prev.appendChild(img); };
        r.readAsDataURL(f);
    });

    $('studentCode').addEventListener('keydown', function (e) { if (e.key === ' ') e.preventDefault(); });
    $('studentCode').addEventListener('input', function () { this.value = this.value.replace(/\s+/g, ''); mark($('codeWrapper'), this.value ? true : null); progress(); });
    $('studentName').addEventListener('input', function () { mark($('nameWrapper'), this.value.trim().length >= 3 ? true : null); progress(); });
    $('mobileNo').addEventListener('input', function () {
        this.value = this.value.replace(/\D/g, '').slice(0, 10);
        mark($('mobileWrapper'), this.value.length === 10 ? /^0\d{9}$/.test(this.value) : (this.value.length >= 8 ? false : null));
        progress();
    });
    $('birthday').addEventListener('input', function () {
        this.value = this.value.replace(/\D/g, '').slice(0, 8);
        mark($('birthdayWrapper'), this.value.length === 8 ? validDate(this.value) : null);
        progress();
    });

    function fmtDate(s) {
        if (s.length !== 8) return s;
        var d = new Date(+s.slice(0, 4), +s.slice(4, 6) - 1, +s.slice(6, 8));
        return s + ' (' + d.toLocaleDateString('en-GB', { day: 'numeric', month: 'short', year: 'numeric' }) + ')';
    }

    form.addEventListener('submit', function (e) {
        e.preventDefault();
        var name = $('studentName').value.trim(), code = $('studentCode').value.trim(),
            mobile = $('mobileNo').value, bday = $('birthday').value;
        if (name.length < 3) { mark($('nameWrapper'), false); return showError('Please enter your full name'); }
        if (!code) { mark($('codeWrapper'), false); return showError('Please choose a test number / student code'); }
        if (!/^0\d{9}$/.test(mobile)) { mark($('mobileWrapper'), false); return showError('Mobile number must be 10 digits, starting with 0'); }
        if (!validDate(bday)) { mark($('birthdayWrapper'), false); return showError('Enter a valid date of birth as YYYYMMDD'); }

        btn.disabled = true; btn.classList.add('loading'); err.classList.remove('show');
        fetch('register_student.php', { method: 'POST', body: new FormData(form) })
            .then(function (r) { return r.json(); })
            .then(function (data) {
                btn.disabled = false; btn.classList.remove('loading');
                if (!data.success) { showError((data.message || 'Registration failed').replace(/^[❌✅]\s*/u, '')); return; }
                $('displayStudentCode').textContent = code;
                $('displayStudentName').textContent = name;
                $('displayMobileNo').textContent = mobile;
                $('displayBirthday').textContent = fmtDate(bday);
                $('registrationFormContainer').style.display = 'none';
                $('successScreen').classList.add('show');
                window.scrollTo({ top: 0, behavior: 'smooth' });
            })
            .catch(function () {
                btn.disabled = false; btn.classList.remove('loading');
                showError('Connection error. Please try again.');
            });
    });

    if (window.history.replaceState) window.history.replaceState(null, '', window.location.href);
})();
</script>
<?php endif; ?>
</body>
</html>
