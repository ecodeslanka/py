<?php
require_once __DIR__ . '/functions.php';
$pageTitle = "Privacy Policy";
include __DIR__ . '/includes/header.php';
?>

<section class="form-page">
  <div class="form-wrap reveal">
    <h1 class="section-title"><?= te('Privacy Policy') ?></h1>
    <?php if (isTamil()): ?><div class="alert alert-info"><i class="fa-solid fa-language"></i> <span>இந்தப் பக்கம் தற்போது ஆங்கிலத்தில் மட்டுமே கிடைக்கிறது.</span></div><?php endif; ?>
    <div class="legal-content">
      <p class="legal-updated">Last updated: <?= date('d M Y') ?></p>

      <p><?= sanitize(SITE_NAME) ?> ("we", "us", "our") operates this website to help Sri Lankan families connect for matrimonial purposes. This Privacy Policy explains what information we collect, how we use it, and the choices you have. By registering an account or publishing an ad on <?= sanitize(SITE_NAME) ?>, you agree to the practices described here.</p>

      <h2>1. Information We Collect</h2>
      <p>When you register and publish a matrimonial ad, we collect information such as your name, National Identity Card (NIC) number, phone number, email address, and the personal details you choose to include in your ad — for example date of birth, religion, caste, education, career, horoscope details, and photos of the applicable illustration/avatar used on your ad.</p>
      <p>We also automatically record technical information when ads are viewed, such as IP address, browser/device information, and the date and time of the view, so we can show accurate view counts and help detect abuse.</p>

      <h2>2. How We Use Your Information</h2>
      <ul>
        <li>To create and manage your account and published ad(s).</li>
        <li>To verify your identity and reduce fake or duplicate profiles (including NIC checks and, where enabled, SMS and email OTP verification).</li>
        <li>To allow other registered members to view your public ad details and, if you've enabled it, to contact you by phone call or WhatsApp.</li>
        <li>To review and approve/reject ads before they go live, and to respond to support requests.</li>
        <li>To keep the platform safe, prevent misuse, and comply with legal obligations.</li>
      </ul>

      <h2>3. What Is Shown Publicly</h2>
      <p>Your Ad No, "looking for" category, and the profile details you filled in on the ad form (age, height, religion, education, career, and similar fields) are shown on your ad's public page once approved. Your NIC number and phone number are <strong>never</strong> shown publicly. Your phone/WhatsApp number is only revealed to other logged-in, registered members, and only if you have chosen to enable "Receive Call" and/or "Receive WhatsApp" on your ad.</p>

      <h2>4. Sharing of Information</h2>
      <p>We do not sell your personal information. We may share limited information with:</p>
      <ul>
        <li>Our SMS gateway provider, solely to deliver OTP verification codes where this feature is enabled.</li>
        <li>Law enforcement or regulators, where required by Sri Lankan law.</li>
        <li>Service providers who help us run the website (e.g. hosting), under confidentiality obligations.</li>
      </ul>

      <h2>5. Data Retention</h2>
      <p>We retain account and ad information for as long as your account is active, or as needed to comply with legal obligations, resolve disputes, and enforce our agreements. You may contact us at any time to request deletion of your account and ad.</p>

      <h2>6. Your Choices</h2>
      <ul>
        <li>You can choose whether to enable call and/or WhatsApp contact on each ad you publish.</li>
        <li>You can request a correction, update, or removal of your ad or account by contacting our support team.</li>
        <li>You can log out at any time, and only registered, logged-in members can view contact details on any ad.</li>
      </ul>

      <h2>7. Security</h2>
      <p>We take reasonable technical and organisational measures to protect your information, including password hashing and admin review of every ad before publication. However, no method of transmission or storage is 100% secure, and we cannot guarantee absolute security.</p>

      <h2>8. Children's Privacy</h2>
      <p><?= sanitize(SITE_NAME) ?> is a matrimonial platform intended for adults of legal marriageable age under Sri Lankan law. We do not knowingly collect information from minors.</p>

      <h2>9. Changes to This Policy</h2>
      <p>We may update this Privacy Policy from time to time. Changes will be posted on this page with an updated "Last updated" date. Continued use of the site after changes means you accept the revised policy.</p>

      <h2>10. Contact Us</h2>
      <p>If you have questions about this Privacy Policy or how your information is handled, please contact us at <a href="mailto:<?= sanitize(SUPPORT_EMAIL) ?>"><?= sanitize(SUPPORT_EMAIL) ?></a> or <a href="tel:+<?= SUPPORT_PHONE_E164 ?>"><?= sanitize(SUPPORT_PHONE_DISPLAY) ?></a>.</p>
    </div>
  </div>
</section>

<?php include __DIR__ . '/includes/footer.php'; ?>
