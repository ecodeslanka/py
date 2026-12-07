<?php
require_once __DIR__ . '/functions.php';
$pageTitle = "Terms of Use";
include __DIR__ . '/includes/header.php';
?>

<section class="form-page">
  <div class="form-wrap reveal">
    <h1 class="section-title"><?= te('Terms of Use') ?></h1>
    <?php if (isTamil()): ?><div class="alert alert-info"><i class="fa-solid fa-language"></i> <span>இந்தப் பக்கம் தற்போது ஆங்கிலத்தில் மட்டுமே கிடைக்கிறது.</span></div><?php endif; ?>
    <div class="legal-content">
      <p class="legal-updated">Last updated: <?= date('d M Y') ?></p>

      <p>These Terms of Use ("Terms") govern your access to and use of <?= sanitize(SITE_NAME) ?> (<?= sanitize(SITE_TAGLINE) ?>). By registering an account, publishing an ad, or otherwise using this website, you agree to be bound by these Terms. If you do not agree, please do not use the site.</p>

      <h2>1. Eligibility</h2>
      <p>You must be of legal marriageable age under the laws of Sri Lanka to register or be advertised on this platform. If you are registering "On Behalf Of" a son, daughter, sibling, friend, or relative, you confirm that you have their consent to publish the ad and to be contacted regarding it.</p>

      <h2>2. Account Registration</h2>
      <p>You agree to provide accurate, current, and complete information (including your NIC and phone number) during registration, and to keep your login credentials confidential. You are responsible for all activity that happens under your account.</p>

      <h2>3. Ad Content &amp; Admin Review</h2>
      <p>Every ad submitted is reviewed by our admin team before it is published. We reserve the right to approve, reject, edit, or remove any ad at our discretion — for example if it contains false information, inappropriate content, duplicate/fake profiles, or violates these Terms.</p>
      <p>You agree not to submit information that is false, misleading, defamatory, obscene, or that impersonates another person. Horoscope files and any other documents you upload must belong to the person being advertised (or a person you have consent to represent).</p>

      <h2>4. Contact &amp; Communication</h2>
      <p>Enabling "Receive Call" and/or "Receive WhatsApp" on your ad means logged-in, registered members may contact you directly using the number you provide. <?= sanitize(SITE_NAME) ?> is not responsible for the content of communications between members, and we encourage caution — see our safety guidance below.</p>

      <h2>5. Prohibited Use</h2>
      <ul>
        <li>Using the platform for any purpose other than genuine matrimonial matchmaking.</li>
        <li>Harassing, threatening, or defrauding other members.</li>
        <li>Posting an ad on behalf of someone without their knowledge or consent.</li>
        <li>Attempting to scrape, copy, or misuse ad data or contact details for commercial or unrelated purposes.</li>
        <li>Circumventing admin review, verification (including OTP), or security measures.</li>
      </ul>

      <h2>6. Safety Guidance</h2>
      <p>Please exercise reasonable caution when communicating with or meeting anyone through this platform. Verify details independently, meet in public places, involve family where appropriate, and never send money or sensitive financial information to someone you have connected with through an ad. <?= sanitize(SITE_NAME) ?> does not verify every claim made within an ad beyond basic admin review, and does not guarantee the accuracy of any profile.</p>

      <h2>7. No Warranty</h2>
      <p>The platform and its content are provided "as is" without warranties of any kind, express or implied. We do not guarantee that any ad will result in a successful match, that the service will be uninterrupted or error-free, or that any information submitted by other members is accurate.</p>

      <h2>8. Limitation of Liability</h2>
      <p>To the fullest extent permitted by law, <?= sanitize(SITE_NAME) ?> and its operators shall not be liable for any indirect, incidental, or consequential damages arising from your use of the platform, or from interactions with other members.</p>

      <h2>9. Account &amp; Ad Removal</h2>
      <p>We may suspend or terminate your account, or remove any ad, at any time if we believe these Terms have been violated, without prior notice. You may also request removal of your own account or ad by contacting support.</p>

      <h2>10. Changes to These Terms</h2>
      <p>We may update these Terms from time to time. Continued use of the site after changes are posted means you accept the revised Terms. We recommend checking this page periodically.</p>

      <h2>11. Governing Law</h2>
      <p>These Terms are governed by the laws of Sri Lanka, and any disputes shall be subject to the exclusive jurisdiction of the courts of Sri Lanka.</p>

      <h2>12. Contact Us</h2>
      <p>Questions about these Terms can be sent to <a href="mailto:<?= sanitize(SUPPORT_EMAIL) ?>"><?= sanitize(SUPPORT_EMAIL) ?></a> or <a href="tel:+<?= SUPPORT_PHONE_E164 ?>"><?= sanitize(SUPPORT_PHONE_DISPLAY) ?></a>.</p>
    </div>
  </div>
</section>

<?php include __DIR__ . '/includes/footer.php'; ?>
