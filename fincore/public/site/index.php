<?php
/**
 * FINCORE product website. Static text is in assets/site.js (English, Sinhala, Tamil);
 * links, contact details, notices, screenshots and release notes come from the system
 * (Platform admin > Website).
 */
declare(strict_types=1);

require dirname(__DIR__, 2) . '/app/bootstrap.php';

use App\Core\Auth;
use App\Core\Installer;
use App\Services\SiteService;

if (!Installer::isInstalled()) {
    header('Location: ../install.php');
    exit;
}
header('X-Content-Type-Options: nosniff');
header('Referrer-Policy: strict-origin-when-cross-origin');
header('X-Frame-Options: SAMEORIGIN');

// A closed website sends visitors to the login page. A signed-in platform admin can still preview it.
if (!SiteService::enabled()) {
    $super = false;
    if (isset($_COOKIE[config('session_name')])) {
        Auth::startSession();
        $super = Auth::check() && Auth::isSuper();
    }
    if (!$super) {
        header('Location: ' . \App\Services\DomainService::loginUrl());
        exit;
    }
}

try {
    $site = SiteService::data();
} catch (\Throwable $e) { // e.g. new code uploaded but the database not updated yet
    error_log('[site] ' . $e->getMessage());
    header('Location: ' . \App\Services\DomainService::loginUrl());
    exit;
}
$v = rawurlencode($site['version']);
$json = json_encode($site, JSON_UNESCAPED_UNICODE | JSON_UNESCAPED_SLASHES | JSON_HEX_TAG | JSON_HEX_AMP | JSON_HEX_APOS | JSON_HEX_QUOT);
$hero = $site['shots']['dashboard'] ?? $site['img'] . 'dashboard.webp';
$heroPhone = $site['shots']['m-field-center'] ?? $site['img'] . 'm-field-center.webp';
$A = e(\App\Services\SiteService::base('app'));   // ../assets/ or the CDN
$SA = e(\App\Services\SiteService::base('site')); // assets/ or the CDN
?><!DOCTYPE html>
<html lang="en">
<head>
<meta charset="utf-8">
<meta name="viewport" content="width=device-width, initial-scale=1">
<meta name="theme-color" content="#ffffff">
<title>FINCORE · Loan management software for microfinance</title>
<meta name="description" content="FINCORE: loan management for microfinance companies in Sri Lanka. Customers, loans, center collections, offline field app, recovery, accounting, reports and SMS, in English, Sinhala and Tamil.">
<meta property="og:title" content="FINCORE · Loan management software">
<meta property="og:description" content="Customers, loans, center collections, an offline field app, recovery, accounting and SMS in English, Sinhala and Tamil.">
<meta property="og:image" content="<?= e($hero) ?>">
<link rel="icon" type="image/png" href="<?= $A ?>img/favicon.png">
<link rel="preconnect" href="https://fonts.googleapis.com">
<link rel="preconnect" href="https://fonts.gstatic.com" crossorigin>
<link href="https://fonts.googleapis.com/css2?family=Inter:wght@400;500;600;700&family=Noto+Sans+Sinhala:wght@400;600;700&family=Noto+Sans+Tamil:wght@400;600;700&display=swap" rel="stylesheet">
<link href="<?= $A ?>vendor/bootstrap-icons/bootstrap-icons.min.css" rel="stylesheet">
<link href="<?= $SA ?>site.css?v=<?= $v ?>" rel="stylesheet">
</head>
<body>
<div class="bar" id="bar" hidden><div class="wrap"><i class="bi bi-megaphone" aria-hidden="true"></i><p id="barText"></p><button id="barX" aria-label="Close"><i class="bi bi-x-lg"></i></button></div></div>

<header><div class="hd">
 <a href="#top" aria-label="FINCORE"><img class="logo" src="<?= $A ?>img/logo-t.png" alt="FINCORE - Loan Management Software" width="130" height="46"></a>
 <nav class="links" id="nav" aria-label="Sections">
  <a href="#features" data-i="nav_features">Features</a><a href="#tour" data-i="nav_tour">Tour</a><a href="#loans" data-i="nav_loans">Loan options</a><a href="#field" data-i="nav_field">Mobile app</a><a href="#reports" data-i="nav_reports">Reports</a><a href="#screens" data-i="nav_screens">Screenshots</a><a href="#news" data-i="nav_news" id="navNews">News</a><a href="#start" data-i="nav_start">Get started</a><a href="#faq" data-i="nav_faq">FAQ</a><a href="#contact" data-i="nav_contact" id="navContact">Contact</a>
 </nav>
 <div class="hdr">
  <div class="lang" role="group" aria-label="Language"><button data-l="en" aria-pressed="true">EN</button><button data-l="si" aria-pressed="false">සිං</button><button data-l="ta" aria-pressed="false">தமி</button></div>
  <a class="btn b" href="<?= e($site['login']) ?>"><i class="bi bi-box-arrow-in-right"></i><span data-i="login">Log in</span></a>
 </div>
</div></header>

<main>
<section class="hero band" id="top"><div class="wrap">
 <div>
  <h1 data-i="hero_t">Loan management made simple for microfinance in Sri Lanka</h1>
  <p class="lead" data-i="hero_p">FINCORE runs your whole lending business in one place: customers, loans, center group collections, an offline mobile app for field officers, recovery, accounts, reports and SMS. Your staff can use it in English, Sinhala or Tamil.</p>
  <div class="cta" id="cta"><a class="btn o" href="#start" id="ctaTry"><i class="bi bi-rocket-takeoff"></i><span data-i="cta_try">Ask for a free demo</span></a><a class="btn g" href="#tour"><i class="bi bi-play-circle"></i><span data-i="cta_tour">See how it works</span></a></div>
  <div class="chips"><span><i class="bi bi-translate"></i><span data-i="chip1">English · සිංහල · தமிழ்</span></span><span><i class="bi bi-wifi-off"></i><span data-i="chip2">Works offline in the field</span></span><span><i class="bi bi-cloud-check"></i><span data-i="chip3">Nothing to install</span></span><span><i class="bi bi-chat-dots"></i><span data-i="chip4">Dialog eSMS built in</span></span></div>
 </div>
 <div class="stage">
  <div class="laptop"><div class="dots"><i></i><i></i><i></i></div><img src="<?= e($hero) ?>" alt="FINCORE dashboard" width="1440" height="900"></div>
  <div class="base"></div>
  <div class="badge-off"><i class="bi bi-cloud-check" style="font-size:20px;color:#15803d"></i><span data-i="hero_badge">Collected offline at the center meeting, <b>synced</b> when back in signal</span></div>
  <div class="phone"><img src="<?= e($heroPhone) ?>" alt="Field collection app on a phone" width="585" height="1266"></div>
 </div>
</div></section>

<section class="band" style="padding-top:0;padding-bottom:0"><div class="wrap"><div class="facts" id="facts"></div></div></section>

<section class="band" id="features"><div class="wrap">
 <h2 data-i="feat_t">Everything a loan company needs</h2>
 <p class="lead" data-i="feat_p">From the first customer registration to the last receipt, each step is in FINCORE. Here is what it does, in plain words.</p>
 <div class="grid" id="feats"></div>
</div></section>

<section class="band soft" id="tour"><div class="wrap">
 <h2 data-i="tour_t">A tour of the main screens</h2>
 <p class="lead" data-i="tour_p">These are real screens with sample data. Click any picture to see it larger.</p>
 <div class="tour" id="tours"></div>
</div></section>

<section class="band" id="loans"><div class="wrap">
 <h2 data-i="loans_t">Loan options in detail</h2>
 <p class="lead" data-i="loans_p">Each loan product sets these rules once. Officers then only pick the product, the amount and the term. For one special customer you can type the terms on the application instead.</p>
 <div class="cards" id="loanCards"></div>
</div></section>

<section class="band soft" id="how"><div class="wrap">
 <h2 data-i="how_t">How it works, step by step</h2>
 <p class="lead" data-i="how_p">This is the normal life of a loan in FINCORE. Each step is done by the right person and recorded with their name and time.</p>
 <div class="steps" id="steps"></div>
</div></section>

<section class="band sky" id="field"><div class="wrap">
 <h2 data-i="fa_t">The mobile app for field officers, even without signal</h2>
 <p class="lead" data-i="fa_p">Officers collect at the customer's door or at the center meeting on their phone. Nothing to download from an app store: open FINCORE in the phone's browser and add it to the home screen.</p>
 <div class="fapp">
  <div class="phones" id="phones"></div>
  <div class="lists">
   <div class="box"><h3><i class="bi bi-phone"></i><span data-i="fa_s_t">Set up the phone (once)</span></h3><ol id="fa_setup"></ol></div>
   <div class="box"><h3><i class="bi bi-arrow-repeat"></i><span data-i="fa_d_t">Every day</span></h3><ol id="fa_day"></ol><p class="note" data-i="fa_note">Each entry has its own ID, so it is posted only once even if the signal drops during sync. Entries wait safely on the phone until they are sent.</p></div>
  </div>
 </div>
</div></section>

<section class="band" id="roles"><div class="wrap">
 <h2 data-i="roles_t">Who uses FINCORE</h2>
 <p class="lead" data-i="roles_p">Every staff member logs in with their own username and sees only what their role allows, only for their branches.</p>
 <div class="scroll"><table class="stack"><thead><tr><th data-i="th_role">Role</th><th data-i="th_does">What they do</th></tr></thead><tbody id="roleRows"></tbody></table></div>
</div></section>

<section class="band soft" id="reports"><div class="wrap">
 <h2 data-i="rep_t">Reports included</h2>
 <p class="lead" data-i="rep_p">Every report can be filtered by branch, officer or dates, printed, or downloaded as a CSV file for Excel.</p>
 <div class="reps" id="reps"></div>
</div></section>

<section class="band" id="security"><div class="wrap">
 <h2 data-i="sec_t">Safe and under control</h2>
 <p class="lead" data-i="sec_p">Money needs checks. FINCORE keeps a record of who did what and stops mistakes before they reach the books.</p>
 <div class="sec" id="sec"></div>
</div></section>

<section class="band soft" id="screens"><div class="wrap">
 <h2 data-i="gal_t">Screenshots</h2>
 <p class="lead" data-i="gal_p">Swipe or use the arrows. Click a picture to open it full size.</p>
 <div class="gal" id="gal" tabindex="0" aria-label="Screenshots"></div>
 <div class="galnav"><button id="gPrev" aria-label="Previous"><i class="bi bi-arrow-left"></i></button><button id="gNext" aria-label="Next"><i class="bi bi-arrow-right"></i></button></div>
</div></section>

<section class="band" id="news"><div class="wrap">
 <h2 data-i="news_t">News and updates</h2>
 <p class="lead" data-i="news_p">Notices from the FINCORE team and what changed in the latest versions.</p>
 <div class="news" id="newsWrap"><div id="noticeCol"><h3 data-i="not_t">Notices</h3><div id="notices"></div></div><div id="relCol"><h3 data-i="rel_t">What's new in FINCORE</h3><div id="rels"></div></div></div>
</div></section>

<section class="band soft" id="start"><div class="wrap">
 <h2 data-i="start_t">Get started in three steps</h2>
 <p class="lead" data-i="start_p">You don't need to install anything. We create your company's account, and your staff log in from any computer or phone.</p>
 <div class="steps gs" id="startSteps"></div>
 <p class="need"><i class="bi bi-laptop"></i><span data-i="need">All you need: a computer, tablet or phone with internet, and a web browser.</span></p>
 <form class="reqf" id="reqForm" novalidate>
  <h3 data-i="form_t">Ask for an account or a free demo</h3>
  <div class="fg">
   <label><span><span data-i="f_company">Company name</span> *</span><input name="company" maxlength="150" required autocomplete="organization"></label>
   <label><span><span data-i="f_person">Your name</span> *</span><input name="name" maxlength="120" required autocomplete="name"></label>
   <label><span><span data-i="f_phone">Phone</span> *</span><input name="phone" type="tel" maxlength="30" required autocomplete="tel" inputmode="tel"></label>
   <label><span data-i="f_email">Email (optional)</span><input name="email" type="email" maxlength="150" autocomplete="email"></label>
   <label><span data-i="f_city">Town or district</span><input name="city" maxlength="100" autocomplete="address-level2"></label>
   <label><span data-i="f_branches">Number of branches</span><input name="branches" type="number" min="1" max="9999" inputmode="numeric"></label>
   <label class="wide"><span data-i="f_msg">Message (optional)</span><textarea name="message" rows="3" maxlength="2000"></textarea></label>
   <label class="hp" aria-hidden="true">Website<input name="website" tabindex="-1" autocomplete="off"></label>
  </div>
  <div class="fs"><button class="btn o" type="submit" id="reqBtn"><i class="bi bi-send"></i><span data-i="f_send">Send request</span></button><p id="reqMsg" role="status" aria-live="polite"></p></div>
 </form>
</div></section>

<section class="band" id="faq"><div class="wrap">
 <h2 data-i="faq_t">Questions people ask</h2>
 <div class="faqw" id="faqs"></div>
</div></section>

<section class="band sky" id="contact" hidden><div class="wrap">
 <h2 data-i="contact_t">Talk to us</h2>
 <p class="lead" id="contactNote" data-i="contact_p">Ask us about a demonstration, prices or an account.</p>
 <div class="contact" id="contactBox"></div>
</div></section>

<section class="band end"><div class="wrap">
 <div><h2 data-i="end_t">Ready to run your loans on FINCORE?</h2><p class="lead" data-i="end_p">Tell us about your company. We will show you FINCORE and set up your account.</p></div>
 <div class="cta"><a class="btn o" href="#start"><i class="bi bi-send"></i><span data-i="end_b">Request an account</span></a><a class="btn w" href="<?= e($site['login']) ?>"><i class="bi bi-box-arrow-in-right"></i><span data-i="login">Log in</span></a></div>
</div></section>
</main>

<footer><div class="wrap">
 <img class="logo" src="<?= $A ?>img/logo-t.png" alt="FINCORE - Loan Management Software" width="180" height="64">
 <nav id="footLinks" aria-label="Links"></nav>
 <span><span data-i="foot">Loan management software for microfinance · English, Sinhala and Tamil</span> · <span id="ver"></span></span>
</div></footer>

<dialog id="lb"><button id="lbX" aria-label="Close"><i class="bi bi-x-lg"></i></button><img id="lbI" alt=""><p id="lbC"></p></dialog>

<script>window.SITE = <?= $json ?>;</script>
<script src="<?= $SA ?>site.js?v=<?= $v ?>"></script>
</body>
</html>
