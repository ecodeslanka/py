<?php
require_once 'includes/form-handler.php';
handle_form('Contact', ['name', 'phone', 'email', 'subject', 'message'], ['name', 'phone', 'message']);
$pageTitle = 'Contact Us';
include 'includes/header.php';
page_banner('contact', ['Contact' => '']);
$map = map_src(s('map_embed'));
?>
<section class="section">
  <div class="wrap split" style="align-items:start">
    <div class="reveal">
      <?php if (s('contact.eyebrow')): ?><span class="eyebrow"><?= e(s('contact.eyebrow')) ?></span><?php endif; ?>
      <h2><?= hl(s('contact.title')) ?></h2>
      <p style="margin-bottom:1.6rem"><?= e(s('contact.text')) ?></p>
      <?php if (s('phone')): ?><div class="info-card"><div class="ibox"><?= fa('phone') ?></div><div><h4>Phone</h4><a href="tel:<?= e(s('phone_int') ?: s('phone')) ?>"><?= e(s('phone')) ?></a><?php if (s('phone2')): ?><br><a href="tel:<?= e(preg_replace('/[^\d+]/', '', s('phone2'))) ?>"><?= e(s('phone2')) ?></a><?php endif; ?></div></div><?php endif; ?>
      <?php if (s('whatsapp')): ?><div class="info-card"><div class="ibox"><?= fa('whats') ?></div><div><h4>WhatsApp</h4><a href="<?= e(wa_link()) ?>" target="_blank" rel="noopener">Chat with us on WhatsApp</a></div></div><?php endif; ?>
      <?php if (s('email')): ?><div class="info-card"><div class="ibox"><?= fa('mail') ?></div><div><h4>Email</h4><a href="mailto:<?= e(s('email')) ?>"><?= e(s('email')) ?></a></div></div><?php endif; ?>
      <?php if (s('address')): ?><div class="info-card"><div class="ibox"><?= fa('pin') ?></div><div><h4>Workshop & Office</h4><p><?= nl2br(e(s('address'))) ?></p><?php if (s('map_link')): ?><a href="<?= e(link_url(s('map_link'))) ?>" target="_blank" rel="noopener" class="dir-link"><?= fa('map') ?> Get directions</a><?php endif; ?></div></div><?php endif; ?>
      <?php if (s('hours')): ?><div class="info-card"><div class="ibox"><?= fa('clock') ?></div><div><h4>Opening Hours</h4><p><?= e(s('hours')) ?></p></div></div><?php endif; ?>
      <?php $socials = social_links(); if ($socials): ?>
      <div class="social social-dark"><?php foreach ($socials as $so): ?><a href="<?= e(link_url($so['url'])) ?>" target="_blank" rel="noopener" aria-label="<?= e($so['name']) ?>" title="<?= e($so['name']) ?>"><?= fa($so['icon']) ?></a><?php endforeach; ?></div>
      <?php endif; ?>
    </div>

    <div class="form-card reveal">
      <h3 style="font-size:1.5rem;margin-bottom:1.2rem"><?= e(s('contact.form_title')) ?></h3>
      <?php if ($form['ok']): ?><div class="alert ok"><?= e(s('contact.success')) ?></div><?php endif; ?>
      <?php if ($form['error']): ?><div class="alert err"><?= e($form['error']) ?></div><?php endif; ?>
      <form method="post" class="form-grid" novalidate>
        <?= csrf_field() ?>
        <input type="text" name="website" class="hp" tabindex="-1" autocomplete="off">
        <div><label for="name">Your name *</label><input id="name" name="name" required value="<?= old('name') ?>"></div>
        <div><label for="phone">Phone *</label><input id="phone" name="phone" type="tel" required value="<?= old('phone') ?>" placeholder="07X XXX XXXX"></div>
        <div class="full"><label for="email">Email</label><input id="email" name="email" type="email" value="<?= old('email') ?>"></div>
        <div class="full"><label for="subject">Subject</label><input id="subject" name="subject" value="<?= old('subject') ?>"></div>
        <div class="full"><label for="message">Message *</label><textarea id="message" name="message" required><?= old('message') ?></textarea></div>
        <div class="full"><button class="btn btn-orange" type="submit">Send Message <?= fa('fa-regular fa-paper-plane') ?></button></div>
      </form>
    </div>
  </div>
</section>

<?php if (on('show_map') && $map): ?>
<section style="padding-bottom:5rem">
  <div class="wrap reveal">
    <iframe class="map" src="<?= e($map) ?>" loading="lazy" referrerpolicy="no-referrer-when-downgrade" allowfullscreen title="Map to <?= e(s('site_name')) ?>"></iframe>
  </div>
</section>
<?php endif; ?>
<?php include 'includes/footer.php'; ?>
