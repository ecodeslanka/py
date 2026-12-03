<?php
// Check if user is logged in
if (!isset($_SESSION)) {
    session_start();
}

// Redirect to login if not logged in
if (!isset($_SESSION['user_id'])) {
    header('Location: login.php');
    exit;
}

// Get user data
// Keep any $user array the page already loaded (e.g. settings.php needs created_at)
$user = array_merge([
    'name' => isset($_SESSION['user_name']) ? $_SESSION['user_name'] : 'User',
    'username' => isset($_SESSION['username']) ? $_SESSION['username'] : 'user',
    'notifications' => 0
], (isset($user) && is_array($user)) ? $user : []);
$user_initials = strtoupper(mb_substr(trim($user['name']) ?: 'U', 0, 1));

$current_page = basename($_SERVER['PHP_SELF'], '.php');

// ── Menu definition ────────────────────────────────────────────
// Each item: [label, icon, href]  or  [label, icon, children[]]
$admin_menu = [
    ['Dashboard', 'fa-house', 'index.php'],
    ['Quizzes', 'fa-clipboard-list', [
        ['My Quizzes',  'fa-list-check', 'quizzes.php'],
        ['Color Tests', 'fa-palette',    'color.php'],
    ]],
    ['Classes', 'fa-video', [
        ['Live Classes',       'fa-tower-broadcast', 'live_classes.php'],
        ['Recordings',         'fa-circle-play',     'recordings.php'],
        ['Recording Category', 'fa-folder-open',     'recording_category.php'],
        ['Course Packages',    'fa-box-open',        'course_packages.php'],
    ]],
    ['Students', 'fa-user-graduate', [
        ['All Students', 'fa-users',       'students_list.php'],
        ['Batches',      'fa-layer-group', 'batches.php'],
    ]],
    ['Payments', 'fa-wallet', [
        ['Monthly Payments',      'fa-money-bill-wave',      'payments.php'],
        ['Bulk Payments',         'fa-money-bills',          'bulk_payments.php'],
        ['Course Payment',        'fa-money-check-dollar',   'course_payment_add.php'],
        ['Course Payment Report', 'fa-file-invoice-dollar',  'course_payment_report.php'],
        ['Payment Report',        'fa-table',                'payments_report.php'],
    ]],
    ['Documents', 'fa-file-pdf', 'documents.php'],
    ['Reports', 'fa-chart-line', [
        ['Report with Summary',    'fa-chart-line', 'public_report.php'],
        ['Report without Summary', 'fa-table-list', 'public_reportw.php'],
    ]],
    ['Settings', 'fa-gear', [
        ['Branding & Theme', 'fa-palette',  'branding_settings.php'],
        ['General Settings', 'fa-sliders',  'settings.php'],
        ['LMS Config',       'fa-gears',    'lms_configuration.php'],
    ]],
];

// Pages that aren't in the menu but belong to a section
$page_aliases = [
    'edit_quiz' => 'quizzes.php', 'add_questions' => 'quizzes.php', 'view_questions' => 'quizzes.php',
    'view_quiz' => 'quizzes.php', 'edit_question' => 'quizzes.php', 'bulk_import_questions' => 'quizzes.php',
    'view_student' => 'students_list.php', 'payment_report' => 'payments_report.php',
    'view_payment' => 'payments.php', 'color_test_exam' => 'color.php', 'color_share_report' => 'color.php',
];
$active_href = $page_aliases[$current_page] ?? ($current_page . '.php');

function navIsActive($item, $active_href) {
    if (is_array($item[2])) {
        foreach ($item[2] as $child) if ($child[2] === $active_href) return true;
        return false;
    }
    return $item[2] === $active_href;
}
?>
<!DOCTYPE html>
<html lang="en">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <meta name="description" content="<?php echo be('site_name'); ?> admin">
    <title><?php echo isset($page_title) ? htmlspecialchars($page_title) . ' - ' : ''; ?><?php echo htmlspecialchars(brand_full_name()); ?> Admin</title>
    <link rel="stylesheet" href="styles.css">
    <link rel="stylesheet" href="https://cdnjs.cloudflare.com/ajax/libs/font-awesome/6.4.0/css/all.min.css">
    <link rel="preconnect" href="https://fonts.googleapis.com"><link rel="preconnect" href="https://fonts.gstatic.com" crossorigin>
    <link href="https://fonts.googleapis.com/css2?family=Plus+Jakarta+Sans:wght@400;500;600;700;800&family=Noto+Sans+Sinhala:wght@500;700&display=swap" rel="stylesheet">
    <?php echo brand_head(); ?>
<style>
/* ================= Modern brand look for admin ================= */
body { font-family: 'Plus Jakarta Sans', 'Noto Sans Sinhala', system-ui, -apple-system, 'Segoe UI', Roboto, sans-serif; background: #f4f7fd; }
.logo img.brand-logo { width: 38px; height: 38px; border-radius: 11px; object-fit: contain; background: #fff; box-shadow: 0 2px 8px rgba(11,23,54,.08); }
.logo .brand-txt { display: flex; flex-direction: column; line-height: 1.05; color: var(--brand-ink, #0b1736); }
.logo .brand-txt small { font-size: .62rem; font-weight: 800; letter-spacing: .14em; text-transform: uppercase; color: var(--brand, #1d4ed8); }
.logo .brand-txt span { font-size: 1.02rem; max-width: 220px; overflow: hidden; text-overflow: ellipsis; }
.main-nav > ul > li > a.active, .main-nav .nav-parent.active { background: linear-gradient(135deg, var(--brand, #1d4ed8), var(--brand-dark, #173fa9)); box-shadow: 0 8px 16px -8px var(--brand, #1d4ed8); }
.btn-primary, .btn.btn-primary { background: linear-gradient(135deg, var(--brand, #1d4ed8), var(--brand-dark, #173fa9)) !important; border-color: transparent !important; }
.card, .stat-card { border-radius: 16px; }
.main-header .logo .brand-txt { display: flex !important; }
.main-header .logo .brand-txt small, .main-header .logo .brand-txt span { display: block; }
@media (min-width: 1200px) and (max-width: 1599px) { .main-header .header-content > .logo .brand-txt { display: none !important; } }
/* ================= Admin header / navigation ================= */
html, body { max-width: 100%; overflow-x: hidden; }
.main-header { position: sticky; top: 0; z-index: 1000; background: #fff; box-shadow: 0 1px 0 #e2e8f0, 0 4px 12px rgba(15,23,42,.04); }
.main-header .container { max-width: 1400px; }
.header-content { display: flex; align-items: center; gap: 1rem; padding: .6rem 0; min-height: 64px; }

.logo { display: flex; align-items: center; gap: .55rem; text-decoration: none; color: var(--primary-color,#6366f1); font-weight: 800; font-size: 1.2rem; white-space: nowrap; flex-shrink: 0; }
.logo i { font-size: 1.5rem; }
.main-header .logo span { display: inline; }  /* styles.css hid it on phones */

/* Desktop menu */
.main-nav { flex: 1; min-width: 0; }
.main-nav > ul { display: flex; align-items: center; gap: .15rem; list-style: none; margin: 0; padding: 0; }
.main-nav > ul > li { position: relative; }
.main-nav a, .main-nav .nav-parent {
    display: flex; align-items: center; gap: .45rem; padding: .55rem .75rem; border-radius: 9px;
    color: #475569; text-decoration: none; font-weight: 600; font-size: .9rem; white-space: nowrap;
    background: none; border: 0; cursor: pointer; font-family: inherit; transition: background .15s, color .15s;
}
.main-nav a i, .main-nav .nav-parent > i:first-child { font-size: .9rem; width: 16px; text-align: center; }
.main-nav > ul > li > a:hover, .main-nav .nav-parent:hover { background: #f1f5f9; color: var(--primary-color,#6366f1); }
.main-nav > ul > li > a.active, .main-nav .nav-parent.active { background: var(--primary-color,#6366f1); color: #fff; }
.nav-caret { font-size: .65rem !important; width: auto !important; transition: transform .2s; opacity: .8; }
.has-submenu.open > .nav-parent .nav-caret { transform: rotate(180deg); }

/* Dropdown (vertical) */
.main-nav .submenu {
    position: absolute; top: calc(100% + 6px); left: 0; min-width: 230px; list-style: none; margin: 0; padding: .4rem;
    background: #fff; border: 1px solid #e2e8f0; border-radius: 12px; box-shadow: 0 12px 32px rgba(15,23,42,.12);
    display: block; opacity: 0; visibility: hidden; transform: translateY(-6px); transition: opacity .15s, transform .15s, visibility .15s; z-index: 1001;
}
.main-nav > ul > li:nth-last-child(-n+2) > .submenu { left: auto; right: 0; }
.main-nav .has-submenu.open > .submenu { opacity: 1; visibility: visible; transform: none; }
.main-nav .submenu a { padding: .6rem .8rem; border-radius: 8px; font-weight: 500; color: #334155; }
.main-nav .submenu a:hover { background: #f1f5f9; color: var(--primary-color,#6366f1); }
.main-nav .submenu a.active { background: #eef2ff; color: var(--primary-color,#6366f1); font-weight: 700; }

/* Right side */
.header-actions { display: flex; align-items: center; gap: .5rem; position: relative; flex-shrink: 0; margin-left: auto; }
.user-profile { display: flex; align-items: center; gap: .5rem; padding: .3rem .6rem .3rem .3rem; border-radius: 999px; cursor: pointer; background: #f8fafc; border: 1px solid #e2e8f0; }
.user-profile:hover { border-color: #c7d2fe; }
.user-profile .user-avatar, .dropdown-header .user-avatar { display: grid; }
.user-avatar { width: 34px; height: 34px; border-radius: 50%; background: var(--primary-color,#6366f1); color: #fff; display: grid; place-items: center; font-weight: 700; font-size: .95rem; flex-shrink: 0; }
.user-profile .user-name { font-weight: 600; font-size: .9rem; color: #1e293b; max-width: 140px; overflow: hidden; text-overflow: ellipsis; white-space: nowrap; }
.user-profile .fa-chevron-down { font-size: .7rem; color: #64748b; }
.user-dropdown { position: absolute; top: calc(100% + 8px); right: 0; width: 240px; background: #fff; border: 1px solid #e2e8f0; border-radius: 12px; box-shadow: 0 12px 32px rgba(15,23,42,.14); opacity: 0; visibility: hidden; transform: translateY(-6px); transition: all .15s; z-index: 1002; overflow: hidden; }
.user-dropdown.show { opacity: 1; visibility: visible; transform: none; }
.user-dropdown .dropdown-header { display: flex; gap: .7rem; align-items: center; padding: .9rem 1rem; border-bottom: 1px solid #f1f5f9; }
.user-dropdown .dropdown-header strong { display: block; font-size: .95rem; }
.user-dropdown .dropdown-header p { margin: 0; font-size: .8rem; color: #64748b; }
.user-dropdown ul { list-style: none; margin: 0; padding: .4rem; }
.user-dropdown ul li a { display: flex; gap: .6rem; align-items: center; padding: .6rem .7rem; border-radius: 8px; color: #334155; text-decoration: none; font-size: .9rem; }
.user-dropdown ul li a:hover { background: #f1f5f9; }
.user-dropdown ul li.divider { height: 1px; background: #f1f5f9; margin: .3rem 0; }
.user-dropdown ul li a.logout { color: #dc2626; }
.user-dropdown ul li a.logout:hover { background: #fee2e2; }

.mobile-menu-toggle { display: none; width: 42px; height: 42px; border-radius: 10px; border: 1px solid #e2e8f0; background: #fff; color: #1e293b; font-size: 1.15rem; cursor: pointer; flex-shrink: 0; align-items: center; justify-content: center; }
.nav-overlay, .nav-drawer-head { display: none; }

/* Narrow desktops: text-only top menu so everything fits */
@media (min-width: 1200px) and (max-width: 1399px) {
    .main-nav > ul > li > a > i, .main-nav .nav-parent > i:first-child { display: none; }
    .main-nav > ul > li > a, .main-nav .nav-parent { padding: .5rem .6rem; font-size: .88rem; gap: .3rem; }
    .user-profile .user-name { display: none; }
    .header-content { gap: .75rem; }
}

/* ============ Tablet & phone: slide-in drawer ============ */
@media (max-width: 1199px) {
    .mobile-menu-toggle { display: inline-flex; order: -1; }
    .main-nav {
        position: fixed; top: 0; left: 0; bottom: 0; height: auto; width: min(310px, 86vw); flex: none;
        background: #fff; box-shadow: 8px 0 32px rgba(15,23,42,.18); z-index: 1100;
        transform: translateX(-105%); transition: transform .25s ease; overflow-y: auto; padding: 0 .75rem 1.5rem;
        -webkit-overflow-scrolling: touch;
    }
    .main-nav.show { transform: none; }
    .nav-drawer-head { display: flex; align-items: center; justify-content: space-between; padding: .9rem .25rem; margin-bottom: .5rem; border-bottom: 1px solid #f1f5f9; position: sticky; top: 0; background: #fff; z-index: 1; }
    .nav-close { width: 38px; height: 38px; border-radius: 9px; border: 1px solid #e2e8f0; background: #fff; font-size: 1.1rem; cursor: pointer; color: #475569; }
    .main-nav > ul { flex-direction: column; align-items: stretch; gap: .15rem; }
    .main-nav a, .main-nav .nav-parent { width: 100%; padding: .75rem .8rem; font-size: .95rem; }
    .nav-caret { margin-left: auto; }
    .main-nav .submenu, .main-nav > ul > li:nth-last-child(-n+2) > .submenu {
        position: static; min-width: 0; border: 0; box-shadow: none; padding: 0 0 .3rem 1.1rem; margin: .1rem 0 0 .9rem;
        border-left: 2px solid #e0e7ff; border-radius: 0; opacity: 1; visibility: visible; transform: none; display: none;
    }
    .main-nav .has-submenu.open > .submenu { display: block; }
    .main-nav .submenu a { padding: .6rem .7rem; font-size: .9rem; }
    .nav-overlay { display: block; position: fixed; inset: 0; background: rgba(15,23,42,.45); z-index: 1090; opacity: 0; visibility: hidden; transition: opacity .2s; }
    .main-nav.show + .nav-overlay { opacity: 1; visibility: visible; }
    html.nav-locked, html.nav-locked body { overflow: hidden; }
}
@media (max-width: 600px) {
    .header-content { gap: .6rem; min-height: 58px; }
    .logo { font-size: 1.05rem; }
    .logo i { font-size: 1.3rem; }
    .user-profile .user-name, .user-profile .fa-chevron-down { display: none; }
    .user-profile { padding: .2rem; }
}

/* ============ Admin footer (compact) ============ */
.main-footer.admin-footer { background: #fff; border-top: 1px solid #e2e8f0; padding: 1rem 0; margin-top: auto; }
.admin-footer .container { display: flex; justify-content: space-between; align-items: center; gap: .75rem; flex-wrap: wrap; font-size: .85rem; color: #64748b; }
.admin-footer a { color: var(--primary-color,#6366f1); text-decoration: none; font-weight: 600; }

/* ============ Shared responsive helpers for admin pages ============ */
@media (max-width: 768px) {
    .main-content { padding: 1.25rem 0; }
    .container { padding: 0 14px; }
    .dashboard-header { gap: .9rem; }
    .dashboard-header h1 { font-size: 1.5rem; }
    .dashboard-header .btn { width: 100%; justify-content: center; }
    table { max-width: 100%; }
    .table-responsive, .table-container { overflow-x: auto; -webkit-overflow-scrolling: touch; }
}
</style>
</head>
<body>
    <header class="main-header">
        <div class="container">
            <div class="header-content">
                <button type="button" class="mobile-menu-toggle" id="mobileMenuToggle" aria-label="Open menu" aria-controls="mainNav" aria-expanded="false">
                    <i class="fas fa-bars"></i>
                </button>

                <a href="index.php" class="logo">
                    <img src="<?php echo brand_img('logo'); ?>" alt="" class="brand-logo">
                    <span class="brand-txt"><span><?php echo be('site_name'); ?></span><small><?php echo be('app_title'); ?></small></span>
                </a>

                <nav class="main-nav" id="mainNav" aria-label="Main">
                    <div class="nav-drawer-head">
                        <span class="logo"><img src="<?php echo brand_img('logo'); ?>" alt="" class="brand-logo"><span class="brand-txt"><span><?php echo be('site_name'); ?></span><small><?php echo be('app_title'); ?></small></span></span>
                        <button type="button" class="nav-close" id="navClose" aria-label="Close menu"><i class="fas fa-xmark"></i></button>
                    </div>
                    <ul>
                        <?php foreach ($admin_menu as $item):
                            $active = navIsActive($item, $active_href);
                            if (is_array($item[2])): ?>
                        <li class="has-submenu<?php echo $active ? ' current' : ''; ?>">
                            <button type="button" class="nav-parent<?php echo $active ? ' active' : ''; ?>" aria-expanded="false">
                                <i class="fas <?php echo $item[1]; ?>"></i> <?php echo htmlspecialchars($item[0]); ?>
                                <i class="fas fa-chevron-down nav-caret"></i>
                            </button>
                            <ul class="submenu">
                                <?php foreach ($item[2] as $child): ?>
                                <li>
                                    <a href="<?php echo $child[2]; ?>" class="<?php echo $child[2] === $active_href ? 'active' : ''; ?>">
                                        <i class="fas <?php echo $child[1]; ?>"></i> <?php echo htmlspecialchars($child[0]); ?>
                                    </a>
                                </li>
                                <?php endforeach; ?>
                            </ul>
                        </li>
                            <?php else: ?>
                        <li>
                            <a href="<?php echo $item[2]; ?>" class="<?php echo $active ? 'active' : ''; ?>">
                                <i class="fas <?php echo $item[1]; ?>"></i> <?php echo htmlspecialchars($item[0]); ?>
                            </a>
                        </li>
                            <?php endif; ?>
                        <?php endforeach; ?>
                    </ul>
                </nav>
                <div class="nav-overlay" id="navOverlay"></div>

                <div class="header-actions">
                    <div class="user-profile" onclick="toggleUserMenu()" role="button" tabindex="0" aria-label="Account menu">
                        <span class="user-avatar"><?php echo htmlspecialchars($user_initials); ?></span>
                        <span class="user-name"><?php echo htmlspecialchars($user['name']); ?></span>
                        <i class="fas fa-chevron-down"></i>
                    </div>

                    <div class="user-dropdown" id="userDropdown">
                        <div class="dropdown-header">
                            <span class="user-avatar"><?php echo htmlspecialchars($user_initials); ?></span>
                            <div>
                                <strong><?php echo htmlspecialchars($user['name']); ?></strong>
                                <p>@<?php echo htmlspecialchars($user['username']); ?></p>
                            </div>
                        </div>
                        <ul>
                            <li><a href="branding_settings.php"><i class="fas fa-palette"></i> Branding &amp; Theme</a></li>
                            <li><a href="settings.php"><i class="fas fa-sliders"></i> General Settings</a></li>
                            <li><a href="lms_configuration.php"><i class="fas fa-gears"></i> LMS Config</a></li>
                            <li class="divider"></li>
                            <li><a href="logout.php" class="logout"><i class="fas fa-right-from-bracket"></i> Logout</a></li>
                        </ul>
                    </div>
                </div>
            </div>
        </div>
    </header>

    <script>
    (function () {
        var nav     = document.getElementById('mainNav');
        var toggle  = document.getElementById('mobileMenuToggle');
        var overlay = document.getElementById('navOverlay');
        var closeBt = document.getElementById('navClose');
        var mq      = window.matchMedia('(max-width: 1199px)');

        function openDrawer() {
            nav.classList.add('show');
            document.documentElement.classList.add('nav-locked');
            toggle.setAttribute('aria-expanded', 'true');
            // open the section of the current page
            var cur = nav.querySelector('.has-submenu.current');
            if (cur) setOpen(cur, true);
        }
        function closeDrawer() {
            nav.classList.remove('show');
            document.documentElement.classList.remove('nav-locked');
            toggle.setAttribute('aria-expanded', 'false');
        }
        function setOpen(li, open) {
            li.classList.toggle('open', open);
            var b = li.querySelector('.nav-parent');
            if (b) b.setAttribute('aria-expanded', open ? 'true' : 'false');
        }
        function closeAll(except) {
            nav.querySelectorAll('.has-submenu.open').forEach(function (li) { if (li !== except) setOpen(li, false); });
        }

        toggle.addEventListener('click', function (e) {
            e.stopPropagation();
            nav.classList.contains('show') ? closeDrawer() : openDrawer();
        });
        overlay.addEventListener('click', closeDrawer);
        closeBt.addEventListener('click', closeDrawer);

        // Parent items: click toggles (desktop + drawer)
        nav.querySelectorAll('.nav-parent').forEach(function (btn) {
            btn.addEventListener('click', function (e) {
                e.preventDefault();
                e.stopPropagation();
                var li = btn.parentElement, willOpen = !li.classList.contains('open');
                if (!mq.matches) closeAll(li);   // desktop: one dropdown at a time
                setOpen(li, willOpen);
            });
        });

        // Desktop: open on hover too
        nav.querySelectorAll('.has-submenu').forEach(function (li) {
            var t;
            li.addEventListener('mouseenter', function () { if (mq.matches) return; clearTimeout(t); closeAll(li); setOpen(li, true); });
            li.addEventListener('mouseleave', function () { if (mq.matches) return; t = setTimeout(function () { setOpen(li, false); }, 180); });
        });

        // Click outside closes desktop dropdowns
        document.addEventListener('click', function (e) {
            if (!mq.matches && !e.target.closest('.has-submenu')) closeAll(null);
        });
        document.addEventListener('keydown', function (e) {
            if (e.key === 'Escape') { closeAll(null); closeDrawer(); }
        });
        // Leaving drawer mode (rotate / resize) resets state
        (mq.addEventListener ? mq.addEventListener.bind(mq, 'change') : mq.addListener.bind(mq))(function () { closeDrawer(); closeAll(null); });

        // Keyboard access for the profile chip
        var prof = document.querySelector('.user-profile');
        if (prof) prof.addEventListener('keydown', function (e) { if (e.key === 'Enter' || e.key === ' ') { e.preventDefault(); prof.click(); } });
    })();
    </script>
