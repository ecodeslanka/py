<?php
// ID card rendering (single sided, standard CR80 size 85.6 x 54 mm).

function card_design(array $override = []): array
{
    $hex = fn($v, $d) => preg_match('~^#[0-9a-fA-F]{6}$~', (string)$v) ? $v : $d;
    $d = [
        'template' => setting('card_template') === 'custom' ? 'custom' : 'white',
        'color' => $hex(setting('card_color'), '#4f46e5'),
        'bg' => $hex(setting('card_bg'), '#4f46e5'),
        'bg2' => $hex(setting('card_bg2'), '#1e1b4b'),
        'text' => $hex(setting('card_text'), '#ffffff'),
        'title' => (string)setting('card_title'),
        'footer' => (string)setting('card_footer'),
        'show_classes' => setting('card_show_classes') === '1',
        'show_mobile' => setting('card_show_mobile') === '1',
        'show_contact' => setting('card_show_contact') === '1',
        'inst' => (string)setting('inst_name'),
        'logo' => logo_url(),
        'contact' => implode(' · ', array_filter([setting('inst_mobile'), setting('inst_landline'), setting('inst_website')])),
    ];
    return array_merge($d, $override);
}

/** Card data for a student row. */
function student_card_data(array $s): array
{
    $classes = q("SELECT c.name FROM student_classes sc JOIN classes c ON c.id = sc.class_id WHERE sc.student_id = ? AND sc.active = 1 ORDER BY c.name", [$s['id']])->fetchAll(PDO::FETCH_COLUMN);
    return [
        'label' => 'Student ID',
        'code' => student_code($s),
        'name' => $s['name'],
        'sub' => implode(' • ', $classes),
        'mobile' => $s['mobile'],
        'qr' => abs_url('card?t=' . $s['token']),
    ];
}

/**
 * Render one card. $c: label, code, name, sub, mobile, qr, blank(bool)
 * Size follows its container width (uses container query units).
 */
function id_card_html(array $c, ?array $d = null): string
{
    $d = $d ?? card_design();
    $style = sprintf('--ac:%s;--bg:%s;--bg2:%s;--tx:%s', $d['color'], $d['bg'], $d['bg2'], $d['text']);
    ob_start(); ?>
<div class="idc tpl-<?= e($d['template']) ?>" style="<?= e($style) ?>">
    <div class="idc-deco"></div>
    <div class="idc-head">
        <?php if ($d['logo']): ?><img class="idc-logo" src="<?= e($d['logo']) ?>" alt="" crossorigin="anonymous"><?php else: ?><div class="idc-logo idc-mono"><?= e(initials($d['inst'])) ?></div><?php endif; ?>
        <div class="idc-inst"><strong><?= e($d['inst']) ?></strong><span><?= e($d['title']) ?></span></div>
    </div>
    <div class="idc-body">
        <div class="idc-label"><?= e($c['label']) ?></div>
        <div class="idc-code"><?= e($c['code']) ?></div>
        <?php if (!empty($c['blank'])): ?>
            <div class="idc-line">Name</div><div class="idc-line">Class</div>
        <?php else: ?>
            <div class="idc-name"><?= e($c['name']) ?></div>
            <?php if ($d['show_classes'] && !empty($c['sub'])): ?><div class="idc-sub"><?= e($c['sub']) ?></div><?php endif; ?>
            <?php if ($d['show_mobile'] && !empty($c['mobile'])): ?><div class="idc-sub">☎ <?= e($c['mobile']) ?></div><?php endif; ?>
        <?php endif; ?>
    </div>
    <div class="idc-qr" data-qr="<?= e($c['qr']) ?>"></div>
    <div class="idc-foot"><span><?= e($d['footer']) ?></span><?php if ($d['show_contact'] && $d['contact']): ?><span><?= e($d['contact']) ?></span><?php endif; ?></div>
</div>
<?php return ob_get_clean();
}
