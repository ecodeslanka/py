<?php
$t = current_tenant(); $p = $profile;
$sections = jdec($p['sections'] ?? null) ?: array_map(fn($k) => ['key' => $k, 'visible' => true], array_keys(PageService::SECTIONS));
$contactOnly = ($p['visibility'] ?? 'full') === 'contact_only';
$cover = !empty($p['cover_media_id']) ? MediaService::url((int) $p['cover_media_id']) : null;
$logo = $t['logo_media_id'] ? MediaService::url((int) $t['logo_media_id']) : null;
$ctaMap = ['book' => [url('/book/' . $t['slug']), 'Book Now', 'book_click'], 'quote' => [url('/book/' . $t['slug'] . '?mode=enquiry'), 'Request a Quote', 'quote_click'],
    'contact' => [url('/contact/' . $t['slug']), 'Contact Us', 'contact_click'], 'whatsapp' => [PageService::whatsappLink($t['whatsapp'] ?: $t['phone'], 'Hi ' . $t['name']), 'WhatsApp Us', 'whatsapp_click']];
[$ctaUrl, $ctaDefault, $ctaTrack] = $ctaMap[$p['primary_cta'] ?? 'book'] ?? $ctaMap['book'];
$ctaLabel = $p['cta_label'] ?: $ctaDefault;
$show = function ($key) use ($p) { $map = ['services' => 'show_prices', 'team' => 'show_staff', 'gallery' => 'show_gallery', 'reviews' => 'show_reviews', 'contact' => 'show_contact']; return true; };
$isPhoto = is_industry('photography', $t);
?>
<?php if ($preview): ?><div class="impersonation"><?= icon('eye') ?> Preview mode – status: <?= e($p['status']) ?>. <a href="<?= url('/app/profile') ?>">Back to editor</a></div><?php endif; ?>
<section class="pub-hero" <?= $cover ? 'style="background-image:url(' . e($cover) . ')"' : '' ?>>
  <div class="inner">
    <?php if ($logo): ?><img class="logo" src="<?= e($logo) ?>" alt="<?= e($t['name']) ?> logo"><?php endif; ?>
    <div class="grow">
      <h1><?= e($t['name']) ?></h1>
      <?php if ($p['tagline']): ?><div style="font-size:1.15rem;opacity:.95"><?= e($p['tagline']) ?></div><?php endif; ?>
      <?php if ($p['short_description']): ?><div style="opacity:.85"><?= e($p['short_description']) ?></div><?php endif; ?>
      <div class="small" style="opacity:.85;margin-top:.3rem">
        <?php if ($p['show_address'] && $t['city']): ?><?= icon('map-pin') ?> <?= e($t['city']) ?><?php endif; ?>
        <?php if ($summary['count'] && $p['show_reviews']): ?> · <?= ReviewService::stars($summary['avg']) ?> <?= $summary['avg'] ?> (<?= $summary['count'] ?> reviews)<?php endif; ?>
      </div>
      <?php if ($p['holiday_notice']): ?><div class="alert alert-warn" style="margin:.6rem 0 0;display:inline-block"><?= icon('bell') ?> <?= e($p['holiday_notice']) ?></div><?php endif; ?>
    </div>
    <div class="flex">
      <a class="btn btn-lg btn-cta" href="<?= e($ctaUrl) ?>" data-track="<?= e($ctaTrack) ?>"><?= e($ctaLabel) ?></a>
      <?php if ($isPhoto && ($p['primary_cta'] ?? '') !== 'book'): ?><a class="btn btn-lg" href="<?= url('/book/' . $t['slug']) ?>" data-track="book_click">Book Studio Session</a><?php endif; ?>
    </div>
  </div>
</section>

<?php foreach ($sections as $s): if (empty($s['visible'])) continue; $k = $s['key'];
  if ($contactOnly && !in_array($k, ['hero', 'contact', 'hours'], true)) continue; ?>

  <?php if ($k === 'about' && ($p['about'] || $p['service_areas'] || $p['languages'])): ?>
    <section class="pub-section"><h2>About us</h2>
      <?php if ($p['about']): ?><p><?= nl2br(e($p['about'])) ?></p><?php endif; ?>
      <div class="flex small muted">
        <?php if ($p['service_areas']): ?><span><?= icon('map-pin') ?> Service areas: <?= e($p['service_areas']) ?></span><?php endif; ?>
        <?php if ($p['languages']): ?><span><?= icon('message-square') ?> Languages: <?= e($p['languages']) ?></span><?php endif; ?>
      </div>
    </section>

  <?php elseif ($k === 'services' && $services): ?>
    <section class="pub-section"><h2><?= e(term('services', 'Services', $t)) ?></h2>
      <?php $cats = []; foreach ($services as $sv) $cats[$sv['category'] ?? 'Other'][] = $sv; ?>
      <?php foreach ($cats as $cat => $list): ?>
        <h3 class="muted" style="margin-top:1rem"><?= e($cat) ?></h3>
        <div class="grid grid-3">
          <?php foreach ($list as $sv): ?>
            <div class="svc-card">
              <?php if ($sv['image_media_id']): ?><img src="<?= e(MediaService::url((int) $sv['image_media_id'])) ?>" alt="" style="border-radius:8px;aspect-ratio:16/10;object-fit:cover"><?php endif; ?>
              <strong><?= e($sv['name']) ?></strong>
              <?php if ($sv['kind'] === 'package'): ?><span class="tag">Package<?= $sv['coverage_hours'] ? ' · ' . (float) $sv['coverage_hours'] . ' hrs coverage' : '' ?></span><?php endif; ?>
              <?php if ($sv['description']): ?><span class="small muted"><?= e(mb_strimwidth($sv['description'], 0, 160, '…')) ?></span><?php endif; ?>
              <?php if ($sv['deliverables']): ?><ul class="small" style="margin:.2rem 0;padding-left:1.1rem"><?php foreach (array_filter(explode("\n", $sv['deliverables'])) as $d): ?><li><?= e($d) ?></li><?php endforeach; ?></ul><?php endif; ?>
              <span class="small muted"><?= $sv['kind'] === 'service' ? (int) $sv['duration_min'] . ' min' : '' ?></span>
              <?php if ($p['show_prices']): ?><span class="price"><?= e(PricingService::display($sv, $t['currency'])) ?></span><?php endif; ?>
              <?php if ($sv['booking_mode'] === 'enquiry' || $sv['price_type'] === 'quote'): ?>
                <a class="btn btn-sm" href="<?= url('/book/' . $t['slug'] . '?mode=enquiry&service=' . $sv['id']) ?>" data-track="quote_click">Request a quote</a>
              <?php else: ?>
                <a class="btn btn-sm" href="<?= url('/book/' . $t['slug'] . '?service=' . $sv['id'] . ($sv['kind'] === 'package' && module_on('events', $t) ? '&mode=event' : '')) ?>" data-track="book_click">Book</a>
              <?php endif; ?>
            </div>
          <?php endforeach; ?>
        </div>
      <?php endforeach; ?>
    </section>

  <?php elseif ($k === 'gallery' && $gallery && $p['show_gallery']): ?>
    <section class="pub-section"><h2><?= $isPhoto ? 'Portfolio' : 'Gallery' ?></h2>
      <?php $gcats = array_unique(array_filter(array_column($gallery, 'category'))); if ($gcats): ?><p class="small muted"><?= e(implode(' · ', $gcats)) ?></p><?php endif; ?>
      <div class="gallery"><?php foreach ($gallery as $g): ?><a href="<?= e(MediaService::url((int) $g['mid'])) ?>" target="_blank"><img src="<?= e(MediaService::url((int) $g['mid'])) ?>" alt="<?= e($g['caption'] ?? '') ?>" loading="lazy" title="<?= e($g['caption'] ?? '') ?>"></a><?php endforeach; ?></div>
    </section>

  <?php elseif ($k === 'team' && $staff && $p['show_staff']): ?>
    <section class="pub-section"><h2>Meet the <?= e(strtolower(term('staff_plural', 'team', $t))) ?></h2>
      <div class="grid grid-4">
        <?php foreach ($staff as $s): ?>
          <div class="card team-card">
            <?php if ($s['photo_media_id']): ?><img class="photo" src="<?= e(MediaService::url((int) $s['photo_media_id'])) ?>" alt=""><?php else: ?><span class="photo avatar" style="width:84px;height:84px;font-size:1.8rem;display:flex"><?= e(mb_substr($s['name'], 0, 1)) ?></span><?php endif; ?>
            <strong><?= e($s['name']) ?></strong><div class="small muted"><?= e($s['role_title']) ?></div>
            <?php if ($s['bio']): ?><p class="small"><?= e(mb_strimwidth($s['bio'], 0, 140, '…')) ?></p><?php endif; ?>
          </div>
        <?php endforeach; ?>
      </div>
    </section>

  <?php elseif ($k === 'hours' && $hours): ?>
    <section class="pub-section"><h2>Opening hours</h2>
      <div class="card" style="max-width:420px"><table class="table"><?php foreach (weekdays() as $i => $d): ?><tr><td><?= $d ?></td><td><?= e(isset($hours[$i]) ? implode(', ', $hours[$i]) : 'Closed') ?></td></tr><?php endforeach; ?></table>
      <?php if (module_on('walk_ins', $t)): ?><p class="small muted mb0 mt">Walk-ins welcome subject to availability.</p><?php endif; ?></div>
    </section>

  <?php elseif ($k === 'reviews' && $p['show_reviews'] && module_on('reviews', $t) && $summary['count']): ?>
    <section class="pub-section"><h2>Customer reviews</h2>
      <p><?= ReviewService::stars($summary['avg']) ?> <strong><?= $summary['avg'] ?></strong> / 5 from <?= $summary['count'] ?> verified reviews · <a href="<?= url('/reviews/' . $t['slug']) ?>">See all</a></p>
      <?php foreach ($reviews as $r): ?>
        <div class="review"><?= ReviewService::stars((float) $r['rating']) ?> <strong><?= e(tcfg('review.show_name', true, $t) ? $r['display_name'] : 'Customer') ?></strong>
          <?php if ($r['is_verified']): ?><span class="badge badge-completed">Verified booking</span><?php endif; ?>
          <span class="small muted"><?= tcfg('review.show_date', true, $t) ? e(local($r['created_at'], 'j M Y')) : '' ?></span>
          <?php if ($r['review_text']): ?><p class="mb0"><?= nl2br(e($r['review_text'])) ?></p><?php endif; ?>
          <?php if ($r['reply']): ?><div class="reply"><strong>Reply from <?= e($t['name']) ?>:</strong> <?= nl2br(e($r['reply'])) ?></div><?php endif; ?></div>
      <?php endforeach; ?>
    </section>

  <?php elseif ($k === 'contact' && $p['show_contact']): ?>
    <section class="pub-section"><h2>Contact</h2>
      <div class="grid grid-2">
        <div class="card">
          <ul class="list-plain">
            <?php if ($t['phone']): ?><li><?= icon('phone') ?> <a href="tel:<?= e($t['phone']) ?>" data-track="call_click"><?= e($t['phone']) ?></a></li><?php endif; ?>
            <?php if ($t['whatsapp'] ?: $t['phone']): ?><li><?= icon('whatsapp') ?> <a href="<?= e(PageService::whatsappLink($t['whatsapp'] ?: $t['phone'], 'Hi ' . $t['name'])) ?>" target="_blank" data-track="whatsapp_click">WhatsApp us</a></li><?php endif; ?>
            <?php if ($t['email']): ?><li><?= icon('mail') ?> <a href="mailto:<?= e($t['email']) ?>" data-track="contact_click"><?= e($t['email']) ?></a></li><?php endif; ?>
            <?php if ($t['website']): ?><li><?= icon('globe') ?> <a href="<?= e($t['website']) ?>" target="_blank" rel="noopener"><?= e($t['website']) ?></a></li><?php endif; ?>
            <?php if ($p['show_address'] && ($t['address'] || $t['city'])): ?><li><?= icon('map-pin') ?> <?= e(trim($t['address'] . ', ' . $t['city'], ', ')) ?></li><?php endif; ?>
            <?php foreach ($social as $s): ?><li><?= icon('link') ?> <a href="<?= e($s['url']) ?>" target="_blank" rel="noopener"><?= e(PageService::SOCIAL[$s['platform']] ?? $s['platform']) ?></a></li><?php endforeach; ?>
          </ul>
          <?php if (module_on('contact_page', $t)): ?><a class="btn" href="<?= url('/contact/' . $t['slug']) ?>" data-track="contact_click">Send us a message</a><?php endif; ?>
        </div>
        <?php if ($p['map_embed_url'] && $p['show_address'] && str_starts_with($p['map_embed_url'], 'https://')): ?>
          <iframe src="<?= e($p['map_embed_url']) ?>" style="width:100%;min-height:260px;border:0;border-radius:12px" loading="lazy" referrerpolicy="no-referrer-when-downgrade"></iframe>
        <?php endif; ?>
      </div>
    </section>

  <?php elseif ($k === 'policies' && $p['policies']): ?>
    <section class="pub-section"><h2>Policies</h2><div class="card small"><?= nl2br(e($p['policies'])) ?></div></section>
  <?php endif; ?>
<?php endforeach; ?>

<div class="sticky-cta">
  <a class="btn btn-primary" style="background:var(--primary)" href="<?= e($ctaUrl) ?>" data-track="<?= e($ctaTrack) ?>"><?= e($ctaLabel) ?></a>
  <?php if ($t['whatsapp'] ?: $t['phone']): ?><a class="btn" href="<?= e(PageService::whatsappLink($t['whatsapp'] ?: $t['phone'])) ?>" data-track="whatsapp_click">WhatsApp</a><?php endif; ?>
</div>
