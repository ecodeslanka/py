</main>

<?php if (on('show_cta')): ?>
<section class="cta-band">
  <div class="wrap cta-in">
    <div>
      <h2><?= hl(s('cta_title')) ?></h2>
      <p><?= e(s('cta_text')) ?></p>
    </div>
    <div class="cta-btns">
      <?php if (s('cta_btn1')): ?><a href="<?= e(link_url(s('cta_btn1_link'))) ?>" class="btn btn-white"><?= e(s('cta_btn1')) ?></a><?php endif; ?>
      <?php if (s('cta_btn2') && s('whatsapp')): ?><a href="<?= e(wa_link()) ?>" class="btn btn-ghost-w" target="_blank" rel="noopener"><?= fa('whats') ?> <?= e(s('cta_btn2')) ?></a><?php endif; ?>
    </div>
  </div>
</section>
<?php endif; ?>

<footer class="footer">
  <div class="wrap foot-grid">
    <div>
      <?php if (s('logo_light')): ?><img src="<?= e(url(s('logo_light'))) ?>" alt="<?= e(s('site_name')) ?>" class="foot-logo"><?php else: ?><h4><?= e(s('site_name')) ?></h4><?php endif; ?>
      <p><?= e(s('footer_about')) ?></p>
      <?php if (s('footer_tags')): ?><p class="foot-tags"><?= e(s('footer_tags')) ?></p><?php endif; ?>
      <div class="social">
        <?php foreach ($socials as $so): ?>
          <a href="<?= e(link_url($so['url'])) ?>" target="_blank" rel="noopener" aria-label="<?= e($so['name']) ?>" title="<?= e($so['name']) ?>"><?= fa($so['icon']) ?></a>
        <?php endforeach; ?>
      </div>
    </div>
    <div>
      <h4><?= e(s('footer_links_title')) ?></h4>
      <?php foreach (nav_links('footer') as $m): ?>
        <a href="<?= e(link_url($m['url'])) ?>"<?= $m['new_tab'] ? ' target="_blank" rel="noopener"' : '' ?>><?= $m['icon'] ? fa($m['icon']) . ' ' : '' ?><?= e($m['label']) ?></a>
      <?php endforeach; ?>
    </div>
    <div>
      <h4><?= e(s('footer_products_title')) ?></h4>
      <?php foreach (all_products() as $p): ?>
        <a href="product.php?id=<?= e($p['slug']) ?>"><?= e($p['name']) ?></a>
      <?php endforeach; ?>
    </div>
    <div>
      <h4><?= e(s('footer_contact_title')) ?></h4>
      <?php if (s('address')): ?><p class="fc"><?= fa('pin') ?> <span><?= nl2br(e(s('address'))) ?></span></p><?php endif; ?>
      <?php if (s('phone')): ?><p class="fc"><?= fa('phone') ?> <a href="tel:<?= e(s('phone_int') ?: s('phone')) ?>"><?= e(s('phone')) ?></a></p><?php endif; ?>
      <?php if (s('phone2')): ?><p class="fc"><?= fa('phone') ?> <a href="tel:<?= e(preg_replace('/[^\d+]/', '', s('phone2'))) ?>"><?= e(s('phone2')) ?></a></p><?php endif; ?>
      <?php if (s('whatsapp')): ?><p class="fc"><?= fa('whats') ?> <a href="<?= e(wa_link()) ?>" target="_blank" rel="noopener">WhatsApp</a></p><?php endif; ?>
      <?php if (s('email')): ?><p class="fc"><?= fa('mail') ?> <a href="mailto:<?= e(s('email')) ?>"><?= e(s('email')) ?></a></p><?php endif; ?>
      <?php if (s('hours')): ?><p class="fc"><?= fa('clock') ?> <?= e(s('hours')) ?></p><?php endif; ?>
    </div>
  </div>
  <div class="wrap foot-bottom">
    <span><?= e(str_replace('{year}', date('Y'), s('copyright'))) ?></span>
    <span><?= e(s('footer_right')) ?></span>
  </div>
</footer>

<?php if (on('show_wa_float') && s('whatsapp')): ?>
<a href="<?= e(wa_link()) ?>" class="wa-float" target="_blank" rel="noopener" aria-label="Chat on WhatsApp"><i class="fa-brands fa-whatsapp"></i></a>
<?php endif; ?>

<div class="lightbox" id="lightbox" aria-hidden="true">
  <button class="lb-close" aria-label="Close">&times;</button>
  <button class="lb-prev" aria-label="Previous"><i class="fa-solid fa-chevron-left"></i></button>
  <div class="lb-stage"></div>
  <button class="lb-next" aria-label="Next"><i class="fa-solid fa-chevron-right"></i></button>
  <div class="lb-cap"></div>
</div>

<script src="assets/js/main.js?v=3"></script>
</body>
</html>
