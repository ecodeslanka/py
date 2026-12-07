</main>

<footer class="site-footer">
  <div class="kolam-border" aria-hidden="true"></div>
  <div class="footer-glow" aria-hidden="true"></div>
  <div class="footer-grid">
    <div class="footer-about">
      <a href="<?= SITE_URL ?>/" class="footer-brand"><img src="<?= SITE_URL ?>/assets/images/logo.png" alt="<?= sanitize(SITE_NAME) ?>"></a>
      <p class="foot-desc"><?= te('Sri Lanka\'s trusted Tamil matrimonial platform. Register, publish your ad with a unique Ad No, and connect directly by call or WhatsApp — every ad is reviewed by our team before it goes live.') ?></p>
      <div class="foot-social">
        <?php if (socialFacebook()): ?><a href="<?= sanitize(socialFacebook()) ?>" target="_blank" rel="noopener" aria-label="Facebook"><i class="fa-brands fa-facebook-f"></i></a><?php endif; ?>
        <?php if (socialInstagram()): ?><a href="<?= sanitize(socialInstagram()) ?>" target="_blank" rel="noopener" aria-label="Instagram"><i class="fa-brands fa-instagram"></i></a><?php endif; ?>
        <?php if (socialYoutube()): ?><a href="<?= sanitize(socialYoutube()) ?>" target="_blank" rel="noopener" aria-label="YouTube"><i class="fa-brands fa-youtube"></i></a><?php endif; ?>
        <?php if (socialTiktok()): ?><a href="<?= sanitize(socialTiktok()) ?>" target="_blank" rel="noopener" aria-label="TikTok"><i class="fa-brands fa-tiktok"></i></a><?php endif; ?>
        <a href="https://wa.me/<?= SUPPORT_WHATSAPP_E164 ?>" target="_blank" rel="noopener" aria-label="WhatsApp"><i class="fa-brands fa-whatsapp"></i></a>
        <a href="tel:+<?= SUPPORT_PHONE_E164 ?>" aria-label="Call"><i class="fa-solid fa-phone"></i></a>
      </div>
    </div>
    <div>
      <h5><?= te('Explore') ?></h5>
      <ul>
        <li><a href="<?= SITE_URL ?>/ads"><i class="fa-solid fa-angle-right"></i> <?= te('Browse Ads') ?></a></li>
        <li><a href="<?= SITE_URL ?>/register"><i class="fa-solid fa-angle-right"></i> <?= te('Register Free') ?></a></li>
        <li><a href="<?= SITE_URL ?>/post-ad"><i class="fa-solid fa-angle-right"></i> <?= te('Post an Ad') ?></a></li>
        <li><a href="<?= SITE_URL ?>/#how"><i class="fa-solid fa-angle-right"></i> <?= te('How It Works') ?></a></li>
        <li><a href="<?= SITE_URL ?>/#faq"><i class="fa-solid fa-angle-right"></i> <?= te('FAQ') ?></a></li>
      </ul>
    </div>
    <div>
      <h5><?= te('Support') ?></h5>
      <ul>
        <li><a href="<?= SITE_URL ?>/#safety"><i class="fa-solid fa-shield-heart"></i> <?= te('Safety Tips') ?></a></li>
        <li><a href="<?= SITE_URL ?>/forgot-password"><i class="fa-solid fa-key"></i> <?= te('Forgot Password') ?></a></li>
        <li><a href="<?= SITE_URL ?>/privacy-policy"><i class="fa-solid fa-file-lines"></i> <?= te('Privacy Policy') ?></a></li>
        <li><a href="<?= SITE_URL ?>/terms"><i class="fa-solid fa-file-contract"></i> <?= te('Terms of Use') ?></a></li>
      </ul>
    </div>
    <div>
      <h5><?= te('Contact Us') ?></h5>
      <ul class="foot-contact">
        <li><a href="tel:+<?= SUPPORT_PHONE_E164 ?>"><i class="fa-solid fa-phone"></i> <?= sanitize(SUPPORT_PHONE_DISPLAY) ?></a></li>
        <li><a href="https://wa.me/<?= SUPPORT_WHATSAPP_E164 ?>" target="_blank" rel="noopener"><i class="fa-brands fa-whatsapp"></i> <?= te('Chat on WhatsApp') ?></a></li>
        <li><a href="mailto:<?= sanitize(SUPPORT_EMAIL) ?>"><i class="fa-regular fa-envelope"></i> <?= sanitize(SUPPORT_EMAIL) ?></a></li>
        <li><span><i class="fa-solid fa-location-dot"></i> <?= sanitize(contactAddress()) ?></span></li>
        <li><span><i class="fa-regular fa-clock"></i> <?= sanitize(contactHours()) ?></span></li>
      </ul>
    </div>
  </div>
  <div class="footer-bottom">
    <span>&copy; <?= date('Y') ?> <?= sanitize(SITE_NAME) ?>. <?= te('All rights reserved.') ?></span>
    <span class="footer-tamil">❀ <?= te('Two hearts, one journey') ?> · இரு மனம் ஒரு மனமாய் ❀</span>
  </div>
</footer>

<a href="https://wa.me/<?= SUPPORT_WHATSAPP_E164 ?>" class="whatsapp-float" target="_blank" rel="noopener" aria-label="<?= te('Chat on WhatsApp') ?>">
  <i class="fa-brands fa-whatsapp"></i>
</a>
<button type="button" class="back-to-top" id="backToTop" aria-label="Back to top"><i class="fa-solid fa-arrow-up"></i></button>

<nav class="app-bottom-nav" aria-label="Quick navigation">
  <a href="<?= SITE_URL ?>/" class="app-nav-item<?= $__page === 'index' ? ' is-active' : '' ?>"><div class="app-ico"><i class="fa-solid fa-house"></i></div><?= te('Home') ?></a>
  <a href="<?= SITE_URL ?>/ads" class="app-nav-item<?= $__page === 'ads' ? ' is-active' : '' ?>"><div class="app-ico"><i class="fa-solid fa-magnifying-glass"></i></div><?= te('Ads') ?></a>
  <a href="<?= SITE_URL ?>/<?= $__loggedIn ? 'post-ad' : 'register' ?>" class="app-nav-item center" aria-label="<?= te('Post Ad') ?>"><div class="app-ico"><i class="fa-solid fa-plus"></i></div></a>
  <a href="tel:+<?= SUPPORT_PHONE_E164 ?>" class="app-nav-item"><div class="app-ico"><i class="fa-solid fa-phone"></i></div><?= te('Call') ?></a>
  <a href="<?= SITE_URL ?>/<?= $__loggedIn ? 'dashboard' : 'login' ?>" class="app-nav-item<?= in_array($__page, ['dashboard', 'login'], true) ? ' is-active' : '' ?>"><div class="app-ico"><i class="fa-solid <?= $__loggedIn ? 'fa-gauge' : 'fa-right-to-bracket' ?>"></i></div><?= $__loggedIn ? te('My Ads') : te('Login') ?></a>
</nav>

<script>
window.VARAN_I18N = <?= json_encode([
    'age' => t('Age: {n} years'),
    'nicOk' => t('Looks like a valid NIC format.'),
    'nicHint' => t('Old (9 digits + V/X) or new (12 digit) Sri Lanka NIC format.'),
    'resendIn' => t('Resend in {s}s'),
    'pwWeak' => t('Weak'), 'pwOk' => t('Good'), 'pwStrong' => t('Strong'),
    'noResults' => t('No results found'),
], JSON_UNESCAPED_UNICODE) ?>;
</script>
<script src="<?= SITE_URL ?>/assets/vendor/jquery/jquery.min.js"></script>
<script src="<?= SITE_URL ?>/assets/vendor/select2/js/select2.min.js"></script>
<script src="<?= SITE_URL ?>/assets/js/main.js?v=<?= ASSET_VERSION ?>"></script>
</body>
</html>
