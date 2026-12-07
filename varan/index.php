<?php
require_once __DIR__ . '/functions.php';
require_once __DIR__ . '/includes/tamil-art.php';
$pageTitle = "Home";

$recentAds = array_slice(getApprovedAds(), 0, 8);
$successStories = getSuccessStories();
$stats = getSiteStats();
$ctaUrl = SITE_URL . '/' . (isUserLoggedIn() ? 'post-ad' : 'register');

include __DIR__ . '/includes/header.php';
?>

<!-- ================= HERO ================= -->
<section class="hero" id="hero">
  <?= artThoranam(19) ?>
  <div class="hero-bg-kolam"><?= artKolam('kolam--hero') ?></div>
  <div class="petal-field" id="petalField" aria-hidden="true"></div>
  <div class="tamil-float" aria-hidden="true">
    <span style="--x:6%;--y:30%;--d:0s">வரன்</span>
    <span style="--x:44%;--y:12%;--d:3s">திருமணம்</span>
    <span style="--x:12%;--y:78%;--d:6s">மங்களம்</span>
    <span style="--x:52%;--y:86%;--d:9s">அன்பு</span>
    <span style="--x:88%;--y:18%;--d:4.5s">இல்லறம்</span>
  </div>

  <div class="hero-inner">
    <div class="hero-copy">
      <div class="eyebrow reveal"><span class="dot"></span> <?= te(SITE_TAGLINE_LONG) ?></div>
      <h1 class="hero-title reveal">
        <?= te('Find your') ?> <span class="accent-script"><?= te('life partner') ?></span><br>
        <span class="hero-title-sub"><?= te('with family, faith & trust.') ?></span>
      </h1>
      <p class="hero-desc reveal"><?= te('Register free, verify your phone & email, publish your matrimonial ad with a unique Ad No and connect directly by call or WhatsApp. Every ad is reviewed by our team before it goes live.') ?></p>
      <div class="hero-ctas reveal">
        <a href="<?= $ctaUrl ?>" class="btn btn-primary btn-lg btn-shine"><i class="fa-solid fa-heart"></i> <?= isUserLoggedIn() ? te('Post New Ad') : te('Register & Post Ad') ?></a>
        <a href="<?= SITE_URL ?>/ads" class="btn btn-ghost btn-lg"><i class="fa-solid fa-magnifying-glass"></i> <?= te('Browse Ads') ?></a>
      </div>
      <div class="hero-trust reveal">
        <span><i class="fa-solid fa-shield-halved"></i> <?= te('Admin verified') ?></span>
        <span><i class="fa-solid fa-mobile-screen"></i> <?= te('SMS & Email OTP') ?></span>
        <span><i class="fa-solid fa-language"></i> <?= te('English & Tamil') ?></span>
      </div>
    </div>

    <div class="hero-visual">
      <div class="lamp-wrap lamp-left"><?= artLamp() ?></div>
      <div class="logo-stage">
        <?= artMandala() ?>
        <div class="logo-disc">
          <img src="<?= SITE_URL ?>/assets/images/logo.png" alt="<?= sanitize(SITE_NAME) ?> — <?= sanitize(SITE_TAGLINE) ?>">
        </div>
        <div class="orbit-heart h1"><i class="fa-solid fa-heart"></i></div>
        <div class="orbit-heart h2"><i class="fa-solid fa-ring"></i></div>
        <div class="orbit-heart h3"><i class="fa-solid fa-star"></i></div>
      </div>
      <div class="lamp-wrap lamp-right"><?= artLamp() ?></div>
    </div>
  </div>
  <div class="hero-wave" aria-hidden="true">
    <svg viewBox="0 0 1440 90" preserveAspectRatio="none"><path d="M0,50 C240,95 480,0 720,40 C960,80 1200,10 1440,45 L1440,90 L0,90 Z"/></svg>
  </div>
</section>

<!-- ================= SEARCH ================= -->
<form class="search-panel reveal" action="<?= SITE_URL ?>/ads" method="get">
  <div class="search-panel-title"><i class="fa-solid fa-magnifying-glass-heart"></i> <?= te('Start your search') ?></div>
  <div class="field">
    <label><?= te('I am looking for') ?></label>
    <select name="looking_for" class="select2-field">
      <option value=""><?= te('Any') ?></option>
      <option value="Bride"><?= te('Bride') ?></option>
      <option value="Groom"><?= te('Groom') ?></option>
    </select>
  </div>
  <div class="field">
    <label><?= te('Min Age') ?></label>
    <select name="age_min" class="select2-field">
      <option value=""><?= te('Any') ?></option>
      <?php for ($a = 18; $a <= 60; $a += 2): ?><option value="<?= $a ?>"><?= $a ?></option><?php endfor; ?>
    </select>
  </div>
  <div class="field">
    <label><?= te('Living Country') ?></label>
    <select name="living_country" class="select2-field">
      <option value=""><?= te('Any') ?></option>
      <?php foreach (array_keys(optionsCountries()) as $c): ?><option value="<?= sanitize($c) ?>"><?= te($c) ?></option><?php endforeach; ?>
    </select>
  </div>
  <div class="field">
    <label><?= te('Marital Status') ?></label>
    <select name="marital_status" class="select2-field">
      <option value=""><?= te('Any') ?></option>
      <?php foreach (optionsMaritalStatus() as $ms): ?><option value="<?= sanitize($ms) ?>"><?= te($ms) ?></option><?php endforeach; ?>
    </select>
  </div>
  <button class="search-btn" type="submit"><i class="fa-solid fa-magnifying-glass"></i> <?= te('Search') ?></button>
</form>

<!-- ================= STATS ================= -->
<section class="stats-strip">
  <div class="section-inner stats-grid">
    <div class="stat reveal"><i class="fa-solid fa-bullhorn"></i><strong data-count="<?= (int)$stats['ads'] ?>">0</strong><span><?= te('Live Ads') ?></span></div>
    <div class="stat reveal"><i class="fa-solid fa-users"></i><strong data-count="<?= (int)$stats['members'] ?>">0</strong><span><?= te('Registered Families') ?></span></div>
    <div class="stat reveal"><i class="fa-solid fa-earth-asia"></i><strong data-count="<?= (int)$stats['countries'] ?>">0</strong><span><?= te('Countries') ?></span></div>
    <div class="stat reveal"><i class="fa-solid fa-user-shield"></i><strong data-count="100" data-suffix="%">0</strong><span><?= te('Admin Reviewed') ?></span></div>
  </div>
</section>

<!-- ================= LATEST ADS ================= -->
<section class="profiles">
  <div class="section-inner">
    <div class="section-head reveal">
      <div class="section-eyebrow"><?= te('Recently published') ?></div>
      <h2 class="section-title"><?= te('Latest matrimonial ads') ?></h2>
      <div class="title-ornament" aria-hidden="true"><span></span><i class="fa-solid fa-heart"></i><span></span></div>
      <p class="section-desc"><?= te('Genuine, admin-reviewed ads from Sri Lanka and Tamil families around the world.') ?></p>
    </div>
    <div class="profiles-grid">
      <?php if (empty($recentAds)): ?>
        <div class="empty-note"><i class="fa-regular fa-heart"></i> <?= te('No approved ads yet.') ?> <a href="<?= $ctaUrl ?>"><?= te('Be the first to publish one!') ?></a></div>
      <?php else: foreach ($recentAds as $ad): $age = calculateAge($ad['dob']); ?>
        <a class="profile-card reveal" href="<?= SITE_URL ?>/view-ad?id=<?= (int)$ad['id'] ?>">
          <div class="profile-photo">
            <img src="<?= sanitize(adAvatarUrlHome($ad['looking_for'])) ?>" alt="<?= te(adAdvertiserLabel($ad['looking_for'])) ?>" loading="lazy">
            <span class="verified-tag"><i class="fa-solid fa-circle-check"></i> <?= te('Verified') ?></span>
            <span class="gender-tag"><?= te('Seeking a ' . $ad['looking_for']) ?></span>
          </div>
          <div class="profile-info">
            <span class="ad-no-chip"><?= sanitize($ad['ad_no'] ?: formatAdNo($ad['id'])) ?></span>
            <h4><?= te(adAdvertiserLabel($ad['looking_for'])) ?> · <?= te('{n} yrs', ['n' => (int)$age]) ?></h4>
            <p><i class="fa-solid fa-graduation-cap"></i> <?= $ad['education'] ? te($ad['education']) : te('Education N/A') ?></p>
            <p><i class="fa-solid fa-location-dot"></i> <?= te($ad['living_country']) ?></p>
            <span class="btn btn-ghost btn-sm btn-block"><?= te('View Ad') ?> <i class="fa-solid fa-arrow-right"></i></span>
          </div>
        </a>
      <?php endforeach; endif; ?>
    </div>
    <div class="center-cta reveal"><a href="<?= SITE_URL ?>/ads" class="btn btn-primary"><?= te('See all ads') ?> <i class="fa-solid fa-arrow-right"></i></a></div>
  </div>
</section>

<!-- ================= HOW IT WORKS (animated steps) ================= -->
<section class="steps" id="how">
  <div class="steps-kolam"><?= artKolam('kolam--soft') ?></div>
  <div class="section-inner">
    <div class="section-head reveal">
      <div class="section-eyebrow"><?= te('How it works') ?></div>
      <h2 class="section-title"><?= te('Five simple steps to your wedding') ?></h2>
      <div class="title-ornament" aria-hidden="true"><span></span><i class="fa-solid fa-ring"></i><span></span></div>
      <p class="section-desc"><?= te('From registration to the wedding day — we walk with your family at every step.') ?></p>
    </div>

    <ol class="timeline" id="stepsTimeline">
      <li class="timeline-step">
        <div class="timeline-icon"><i class="fa-solid fa-user-plus"></i><b>௧</b></div>
        <div class="timeline-card">
          <span class="timeline-num"><?= te('Step {n}', ['n' => 1]) ?></span>
          <h4><?= te('Register free') ?></h4>
          <p><?= te('Create your account with your name, NIC, phone number and email address. It takes less than two minutes.') ?></p>
        </div>
      </li>
      <li class="timeline-step">
        <div class="timeline-icon"><i class="fa-solid fa-shield-halved"></i><b>௨</b></div>
        <div class="timeline-card">
          <span class="timeline-num"><?= te('Step {n}', ['n' => 2]) ?></span>
          <h4><?= te('Verify phone & email') ?></h4>
          <p><?= te('Enter the one-time codes (OTP) we send by SMS and email. Verified accounts keep fake profiles away.') ?></p>
        </div>
      </li>
      <li class="timeline-step">
        <div class="timeline-icon"><i class="fa-solid fa-file-pen"></i><b>௩</b></div>
        <div class="timeline-card">
          <span class="timeline-num"><?= te('Step {n}', ['n' => 3]) ?></span>
          <h4><?= te('Publish your ad') ?></h4>
          <p><?= te('Fill in education, career, Rasi, Nakshatram, Sevvai Dosham and upload horoscopes — all in one easy form.') ?></p>
        </div>
      </li>
      <li class="timeline-step">
        <div class="timeline-icon"><i class="fa-solid fa-user-check"></i><b>௪</b></div>
        <div class="timeline-card">
          <span class="timeline-num"><?= te('Step {n}', ['n' => 4]) ?></span>
          <h4><?= te('Review & Ad No') ?></h4>
          <p><?= te('Our team reviews every ad and gives it a unique Ad No. You get an email the moment it goes live.') ?></p>
        </div>
      </li>
      <li class="timeline-step">
        <div class="timeline-icon"><i class="fa-brands fa-whatsapp"></i><b>௫</b></div>
        <div class="timeline-card">
          <span class="timeline-num"><?= te('Step {n}', ['n' => 5]) ?></span>
          <h4><?= te('Connect & celebrate') ?></h4>
          <p><?= te('Interested families call or WhatsApp you directly, quoting your Ad No. The rest is your beautiful story.') ?></p>
        </div>
      </li>
    </ol>
  </div>
</section>

<!-- ================= WHY VARAN ================= -->
<section class="features">
  <div class="section-inner">
    <div class="section-head reveal">
      <div class="section-eyebrow"><?= te('Why {site}', ['site' => SITE_NAME]) ?></div>
      <h2 class="section-title"><?= te('Built for Tamil families') ?></h2>
      <div class="title-ornament" aria-hidden="true"><span></span><i class="fa-solid fa-om"></i><span></span></div>
    </div>
    <div class="feature-grid">
      <div class="feature-card reveal"><div class="feature-ico"><i class="fa-solid fa-user-shield"></i></div><h4><?= te('Every ad reviewed') ?></h4><p><?= te('No ad goes live without a manual check by our team, so you only see genuine proposals.') ?></p></div>
      <div class="feature-card reveal"><div class="feature-ico"><i class="fa-solid fa-lock"></i></div><h4><?= te('Privacy first') ?></h4><p><?= te('Your NIC is never shown. Contact numbers are only visible to logged-in, registered members.') ?></p></div>
      <div class="feature-card reveal"><div class="feature-ico"><i class="fa-solid fa-star"></i></div><h4><?= te('Horoscope details') ?></h4><p><?= te('Rasi, Nakshatram, Sevvai Dosham plus Birth & Navamsam horoscope uploads for easy porutham.') ?></p></div>
      <div class="feature-card reveal"><div class="feature-ico"><i class="fa-solid fa-envelope-circle-check"></i></div><h4><?= te('SMS & Email verified') ?></h4><p><?= te('One-time passwords sent by SMS and email confirm every new member\'s phone and email.') ?></p></div>
      <div class="feature-card reveal"><div class="feature-ico"><i class="fa-solid fa-earth-americas"></i></div><h4><?= te('Local & overseas') ?></h4><p><?= te('Families from Sri Lanka, Canada, UK, Australia, Europe and the Middle East.') ?></p></div>
      <div class="feature-card reveal"><div class="feature-ico"><i class="fa-solid fa-language"></i></div><h4><?= te('English & தமிழ்') ?></h4><p><?= te('Switch the whole site between English and Tamil with one tap — perfect for parents and elders.') ?></p></div>
    </div>
  </div>
</section>

<!-- ================= TAMIL TRADITIONS ================= -->
<section class="traditions">
  <div class="section-inner">
    <div class="section-head reveal">
      <div class="section-eyebrow on-dark"><?= te('Rooted in tradition') ?></div>
      <h2 class="section-title on-dark"><?= te('Tamil wedding traditions we honour') ?></h2>
      <div class="title-ornament gold" aria-hidden="true"><span></span><i class="fa-solid fa-fire-flame-curved"></i><span></span></div>
    </div>
    <div class="tradition-grid">
      <div class="tradition-card reveal"><div class="tradition-ta">பொருத்தம்</div><h4><?= te('Jathaga Porutham') ?></h4><p><?= te('Horoscope matching between the families — share your Rasi, Nakshatram and charts right in your ad.') ?></p></div>
      <div class="tradition-card reveal"><div class="tradition-ta">நிச்சயதார்த்தம்</div><h4><?= te('Nichayathartham') ?></h4><p><?= te('The engagement where both families give their blessings and fix the auspicious wedding date.') ?></p></div>
      <div class="tradition-card reveal"><div class="tradition-ta">முகூர்த்தம்</div><h4><?= te('Muhurtham & Thali') ?></h4><p><?= te('At the auspicious hour the groom ties the sacred thali — the heart of the Tamil wedding.') ?></p></div>
      <div class="tradition-card reveal"><div class="tradition-ta">அம்மி மிதித்தல்</div><h4><?= te('Ammi & Arundhati') ?></h4><p><?= te('Stepping on the grinding stone and seeing the Arundhati star — a promise of steadfast togetherness.') ?></p></div>
    </div>
  </div>
</section>

<!-- ================= PROMO BANNER ================= -->
<section class="promo">
  <div class="section-inner promo-card reveal">
    <div class="promo-text">
      <div class="section-eyebrow"><?= te('Varan.lk promise') ?></div>
      <h3><?= te('Find suitable marriage proposals. Publish your profile and connect directly with families.') ?></h3>
      <ul class="promo-points">
        <li><i class="fa-solid fa-shield-heart"></i> <?= te('Trusted platform') ?></li>
        <li><i class="fa-solid fa-people-roof"></i> <?= te('Family oriented') ?></li>
        <li><i class="fa-solid fa-lock"></i> <?= te('Secure & reliable') ?></li>
        <li><i class="fa-solid fa-hand-holding-heart"></i> <?= te('Meaningful connections') ?></li>
      </ul>
      <a href="<?= $ctaUrl ?>" class="btn btn-gold"><?= te('Get Started') ?> <i class="fa-solid fa-arrow-right"></i></a>
    </div>
    <div class="promo-photo">
      <img src="<?= SITE_URL ?>/assets/images/couple.jpg" alt="<?= te('Happy couple') ?>">
      <span class="promo-badge"><i class="fa-solid fa-heart"></i> <?= sanitize(SITE_NAME) ?></span>
    </div>
  </div>
</section>

<!-- ================= SUCCESS STORIES ================= -->
<?php if (!empty($successStories)): ?>
<section id="stories" class="testimonials">
  <div class="section-inner">
    <div class="section-head reveal">
      <div class="section-eyebrow"><?= te('Success stories') ?></div>
      <h2 class="section-title"><?= te('Families who found their match') ?></h2>
      <div class="title-ornament" aria-hidden="true"><span></span><i class="fa-solid fa-heart"></i><span></span></div>
    </div>
    <div class="test-grid">
      <?php foreach ($successStories as $story): ?>
        <div class="test-card reveal">
          <i class="fa-solid fa-quote-left test-quote-ico"></i>
          <p class="test-quote"><?= sanitize($story['quote']) ?></p>
          <div class="test-person">
            <div class="test-avatar"><?= sanitize($story['initials'] ?: mb_substr($story['couple_names'], 0, 2)) ?></div>
            <div><strong><?= sanitize($story['couple_names']) ?></strong><?php if (!empty($story['subtitle'])): ?><span><?= sanitize($story['subtitle']) ?></span><?php endif; ?></div>
          </div>
        </div>
      <?php endforeach; ?>
    </div>
  </div>
</section>
<?php endif; ?>

<!-- ================= FAQ + SAFETY ================= -->
<section class="faq" id="faq">
  <div class="section-inner faq-grid">
    <div>
      <div class="section-head section-head--left reveal">
        <div class="section-eyebrow"><?= te('Questions') ?></div>
        <h2 class="section-title"><?= te('Frequently asked questions') ?></h2>
      </div>
      <div class="faq-list">
        <?php
        $faqs = [
            ['Is registration free?', 'Yes. Creating an account on Varan.lk is completely free. You can register and publish your matrimonial ad at no cost.'],
            ['Why do I need to verify my phone and email?', 'Verification with a one-time code (OTP) confirms that the phone number and email really belong to you. This keeps fake profiles away and lets us send you updates about your ad.'],
            ['How long does ad approval take?', 'Most ads are reviewed within 24 hours. You will receive an email as soon as your ad is approved and live.'],
            ['Who can see my phone number?', 'Only registered members who are logged in can see the call or WhatsApp buttons on your ad — and only if you enabled them. Your NIC is never shown publicly.'],
            ['Can parents register on behalf of their son or daughter?', 'Of course. Choose "On Behalf Of" — Son, Daughter, Brother, Sister, Friend or Relative — when you register.'],
            ['How do I contact Varan.lk?', 'Call or WhatsApp us on {phone} or email {email}. We are happy to help in English and Tamil.'],
        ];
        foreach ($faqs as $i => $f): ?>
          <details class="faq-item reveal"<?= $i === 0 ? ' open' : '' ?>>
            <summary><?= te($f[0]) ?><i class="fa-solid fa-plus"></i></summary>
            <div class="faq-body"><p><?= te($f[1], ['phone' => SUPPORT_PHONE_DISPLAY, 'email' => SUPPORT_EMAIL]) ?></p></div>
          </details>
        <?php endforeach; ?>
      </div>
    </div>
    <aside class="safety-card reveal" id="safety">
      <div class="safety-head"><i class="fa-solid fa-shield-heart"></i><h3><?= te('Safety tips') ?></h3></div>
      <ul>
        <li><i class="fa-solid fa-check"></i> <?= te('Always involve your family when talking to a new proposal.') ?></li>
        <li><i class="fa-solid fa-check"></i> <?= te('Meet for the first time in a public place with relatives.') ?></li>
        <li><i class="fa-solid fa-check"></i> <?= te('Never send money or share bank details with anyone you met online.') ?></li>
        <li><i class="fa-solid fa-check"></i> <?= te('Never share your OTP code — Varan.lk staff will never ask for it.') ?></li>
        <li><i class="fa-solid fa-check"></i> <?= te('Report any suspicious ad to us quoting the Ad No.') ?></li>
      </ul>
      <a href="https://wa.me/<?= SUPPORT_WHATSAPP_E164 ?>" target="_blank" rel="noopener" class="btn btn-whatsapp btn-block"><i class="fa-brands fa-whatsapp"></i> <?= te('Report on WhatsApp') ?></a>
    </aside>
  </div>
</section>

<!-- ================= CONTACT ================= -->
<section class="contact" id="contact">
  <div class="section-inner">
    <div class="section-head reveal">
      <div class="section-eyebrow"><?= te('We are here to help') ?></div>
      <h2 class="section-title"><?= te('Contact {site}', ['site' => SITE_NAME]) ?></h2>
      <div class="title-ornament" aria-hidden="true"><span></span><i class="fa-solid fa-phone"></i><span></span></div>
      <p class="section-desc"><?= te('Need help publishing your ad or have a question? Talk to us in English or Tamil.') ?></p>
    </div>
    <div class="contact-grid">
      <a class="contact-card reveal" href="tel:+<?= SUPPORT_PHONE_E164 ?>">
        <div class="contact-ico ring"><i class="fa-solid fa-phone-volume"></i></div>
        <span><?= te('Call us') ?></span><strong><?= sanitize(SUPPORT_PHONE_DISPLAY) ?></strong>
      </a>
      <a class="contact-card reveal" href="https://wa.me/<?= SUPPORT_WHATSAPP_E164 ?>" target="_blank" rel="noopener">
        <div class="contact-ico wa"><i class="fa-brands fa-whatsapp"></i></div>
        <span><?= te('WhatsApp') ?></span><strong><?= sanitize(SUPPORT_PHONE_DISPLAY) ?></strong>
      </a>
      <a class="contact-card reveal" href="mailto:<?= sanitize(SUPPORT_EMAIL) ?>">
        <div class="contact-ico"><i class="fa-regular fa-envelope"></i></div>
        <span><?= te('Email') ?></span><strong><?= sanitize(SUPPORT_EMAIL) ?></strong>
      </a>
      <div class="contact-card reveal">
        <div class="contact-ico"><i class="fa-regular fa-clock"></i></div>
        <span><?= te('Office hours') ?></span><strong><?= sanitize(contactHours()) ?></strong>
      </div>
    </div>
  </div>
</section>

<!-- ================= CTA ================= -->
<section class="cta-section">
  <div class="cta-banner reveal">
    <div class="cta-kolam"><?= artKolam('kolam--cta') ?></div>
    <div class="cta-text">
      <div class="cta-ring-icon"><i class="fa-solid fa-ring"></i></div>
      <div>
        <h3><?= te('Your journey begins with one ad.') ?></h3>
        <p><?= te('Register free today — get your own Ad No and connect instantly via call or WhatsApp.') ?></p>
      </div>
    </div>
    <a href="<?= $ctaUrl ?>" class="btn btn-gold btn-lg btn-shine"><?= te('Get Started') ?> <i class="fa-solid fa-arrow-right"></i></a>
  </div>
</section>

<?php include __DIR__ . '/includes/footer.php'; ?>
