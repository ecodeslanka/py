<?php
/**
 * Printing: A4 documents in named styles (Modern · Classic · Compact) and 80 / 58 mm thermal receipts.
 * Settings (Shop Settings → Printing): default size, one button or both (A4 + 80mm), style per document, colour, signatory.
 * Every print page has a toolbar: Back to the system, A4 / 80mm, style, Print.
 */

const PRINT_STYLES = [
    'modern'  => ['Modern', 'Colour header band, large title, shaded total box (estimate style)'],
    'classic' => ['Classic', 'Logo and shop details on top, boxed customer and payment status'],
    'compact' => ['Compact', 'Smaller text and ruled table — fits long bills on one page'],
];

function print_size_default(): string { return setting('print_size', 'a4') === '80mm' ? '80mm' : 'a4'; }
function print_both(): bool { return setting('print_buttons', 'default') === 'both'; }
function print_style_for(string $docType): string
{
    $s = setting($docType === 'quotation' ? 'quotation_style' : ($docType === 'invoice' ? 'invoice_style' : 'doc_style'), 'modern');
    return isset(PRINT_STYLES[$s]) ? $s : 'modern';
}
function print_color(): string
{
    $c = setting('print_color', '#0b2a5b');
    return preg_match('/^#[0-9a-f]{6}$/i', $c) ? $c : '#0b2a5b';
}
/** size / style chosen for this print (toolbar choice → setting default) */
function print_req_size(): string
{
    $s = get('size');
    return in_array($s, ['a4', '80mm'], true) ? $s : print_size_default();
}
function print_req_style(string $docType, bool $allowClassic = true): string
{
    $s = get('style');
    if (!isset(PRINT_STYLES[$s]) || (!$allowClassic && $s === 'classic')) $s = print_style_for($docType);
    if (!$allowClassic && $s === 'classic') $s = 'modern';
    return $s;
}

/** Print button(s) for a view page: one button in the default size, or "A4" + "80mm" when the shop shows both */
function print_buttons(string $path, string $cls = 'btn', bool $iconOnly = false): string
{
    $mk = function (string $size, string $label, string $c) use ($path, $iconOnly) {
        $u = url($path . (str_contains($path, '?') ? '&' : '?') . 'size=' . $size);
        return '<a class="' . $c . '" href="' . e($u) . '" title="Print ' . e($size === '80mm' ? '80mm receipt' : 'A4') . '">' . icon('print', 16) . ($iconOnly ? '' : ' ' . e($label)) . '</a>';
    };
    if (!print_both()) return $mk(print_size_default(), 'Print', $cls);
    if ($iconOnly) return $mk('a4', 'A4', $cls) . ' ' . '<a class="' . e($cls) . '" href="' . e(url($path . (str_contains($path, '?') ? '&' : '?') . 'size=80mm')) . '" title="Print 80mm receipt"><small style="font-weight:700;font-size:10.5px">80</small></a>';
    return $mk('a4', 'Print A4', $cls) . ' ' . $mk('80mm', 'Print 80mm', $cls === 'btn primary' ? 'btn' : $cls);
}

/** same page with other query values (for the toolbar) */
function print_self(array $set): string
{
    $path = strtok($_SERVER['REQUEST_URI'] ?? '', '?');
    $q = $_GET; unset($q['auto']);
    foreach ($set as $k => $v) { if ($v === null) unset($q[$k]); else $q[$k] = $v; }
    return $path . ($q ? '?' . http_build_query($q) : '');
}

/** lines "**bold**" → <b> */
function print_rich(string $t): string
{
    return preg_replace('/\*\*(.+?)\*\*/u', '<b>$1</b>', e($t));
}
function print_qty(float $q, ?string $unit): string
{
    $n = abs($q - round($q)) < 0.0001 ? (abs($q) < 10 && $q >= 0 ? sprintf('%02d', (int)round($q)) : (string)(int)round($q)) : rtrim(rtrim(number_format($q, 2, '.', ''), '0'), '.');
    return $unit && !in_array(strtolower($unit), ['pcs', 'pc', 'nos', 'no'], true) ? $n . ' ' . $unit : $n;
}

const PRINT_TB_CSS = <<<'CSS'
.ptb { position: sticky; top: 0; z-index: 10; background: #0d1b2e; color: #fff; padding: 8px 10px; display: flex; gap: 8px; align-items: center; flex-wrap: wrap; justify-content: center; font-size: 13.5px; }
.ptb a, .ptb button, .ptb select { font: inherit; font-weight: 600; border: 0; border-radius: 8px; padding: 8px 14px; cursor: pointer; text-decoration: none; }
.ptb .back { background: #fff; color: #0d1b2e; margin-right: auto; }
.ptb .seg { display: inline-flex; background: rgba(255,255,255,.12); border-radius: 9px; padding: 3px; }
.ptb .seg a { color: #dfe8f5; padding: 6px 12px; border-radius: 7px; }
.ptb .seg a.on { background: #fff; color: #0d1b2e; }
.ptb select { background: rgba(255,255,255,.12); color: #fff; padding: 7px 10px; }
.ptb select option { color: #000; }
.ptb .go { background: #10b5c9; color: #fff; margin-left: auto; }
.ptb .go:hover { background: #0e9fb1; }
.ptb .lbl { opacity: .7; font-size: 12px; font-weight: 500; }
@media (max-width: 640px) { .ptb { justify-content: space-between; } .ptb .back, .ptb .go { margin: 0; } .ptb .lbl { display: none; } .ptb a, .ptb button { padding: 7px 10px; } }
@media print { .ptb { display: none !important; } body { background: #fff; } }
CSS;

/** the dark bar on top of every print page: Back · size · style · Print (hidden when printing) */
function print_toolbar(string $size, array $o = []): void
{
    echo '<style>' . PRINT_TB_CSS . '</style><div class="ptb">';
    if (!empty($o['back'])) echo '<a class="back" href="' . e($o['back']) . '">← Back</a>';
    if (($o['sizes'] ?? true) !== false) echo '<span class="lbl">Size</span><div class="seg"><a href="' . e(print_self(['size' => 'a4'])) . '" class="' . ($size === 'a4' ? 'on' : '') . '">A4</a><a href="' . e(print_self(['size' => '80mm'])) . '" class="' . ($size === '80mm' ? 'on' : '') . '">' . (setting('print_80_width', '80') === '58' ? '58mm' : '80mm') . '</a></div>';
    if ($size === 'a4' && !empty($o['styles'])) {
        echo '<span class="lbl">Style</span><select onchange="location.href=this.value" aria-label="Style">';
        foreach ($o['styles'] as $k) echo '<option value="' . e(print_self(['size' => 'a4', 'style' => $k])) . '"' . (($o['style'] ?? '') === $k ? ' selected' : '') . '>' . e(PRINT_STYLES[$k][0]) . '</option>';
        echo '</select>';
    }
    echo '<button class="go" onclick="window.print()">' . (!empty($o['public']) ? 'Print / Save PDF' : 'Print') . '</button></div>';
}

/* ============================================================== page shell */
function print_page_start(string $title, string $size, array $o = []): void
{
    $w = setting('print_80_width', '80') === '58' ? 58 : 80;
    $col = print_color();
    ?><!doctype html>
<html lang="en">
<head>
<meta charset="utf-8">
<meta name="viewport" content="width=device-width, initial-scale=1">
<meta name="robots" content="noindex, nofollow">
<title><?= e($title) ?> · <?= e(setting('shop_name')) ?></title>
<style>
<?php $def = strtolower($col) === '#0b2a5b'; $fu = fn($w) => e(url('assets/fonts/inter-' . $w . '.woff2')); ?>
  @font-face { font-family: InterE; font-weight: 400; src: url(<?= $fu(400) ?>) format("woff2"); font-display: swap; }
  @font-face { font-family: InterE; font-weight: 600; src: url(<?= $fu(600) ?>) format("woff2"); font-display: swap; }
  @font-face { font-family: InterE; font-weight: 700 900; src: url(<?= $fu(700) ?>) format("woff2"); font-display: swap; }
  :root { --c: <?= $col ?>; --c-soft: <?= $def ? '#e9f0fd' : "color-mix(in srgb, $col 9%, #fff)" ?>; --c-line: <?= $def ? '#cfd8e6' : "color-mix(in srgb, $col 16%, #dfe5ee)" ?>; }
  * { box-sizing: border-box; -webkit-print-color-adjust: exact; print-color-adjust: exact; }
  body { margin: 0; background: #e6ebf2; color: #15233b; font-family: InterE, "Segoe UI", Roboto, Arial, sans-serif; }
<?php if ($size === '80mm'): ?>
  @page { size: <?= $w ?>mm auto; margin: 0; }
  .rcpt { width: <?= $w ?>mm; margin: 16px auto; background: #fff; padding: 4mm <?= $w === 58 ? 2.5 : 4 ?>mm 6mm; box-shadow: 0 4px 24px rgba(0,0,0,.15); font-size: <?= $w === 58 ? 10.5 : 11.5 ?>px; line-height: 1.35; color: #000; font-family: "Segoe UI", Roboto, Arial, sans-serif; }
  .rcpt .c { text-align: center; }
  .rcpt .logo { max-width: 60%; max-height: 22mm; display: block; margin: 0 auto 4px; object-fit: contain; filter: grayscale(1) contrast(1.2); }
  .rcpt h1 { font-size: 1.45em; margin: 0; line-height: 1.15; }
  .rcpt .tag { font-style: italic; font-size: .92em; }
  .rcpt .hr { border-top: 1px dashed #000; margin: 6px 0; }
  .rcpt .hr2 { border-top: 2px solid #000; margin: 6px 0; }
  .rcpt .title { font-size: 1.3em; font-weight: 800; letter-spacing: .08em; text-transform: uppercase; text-align: center; margin: 2px 0; }
  .rcpt .kv { display: flex; justify-content: space-between; gap: 6px; }
  .rcpt .kv span:first-child { color: #333; }
  .rcpt .kv b, .rcpt .kv span:last-child { text-align: right; }
  .rcpt .it { padding: 3px 0; border-bottom: 1px dotted #999; }
  .rcpt .it:last-child { border-bottom: 0; }
  .rcpt .it .n { font-weight: 700; }
  .rcpt .it .d { font-size: .9em; color: #222; }
  .rcpt .it .q { display: flex; justify-content: space-between; font-variant-numeric: tabular-nums; }
  .rcpt .grand { font-size: 1.35em; font-weight: 800; }
  .rcpt .num { font-variant-numeric: tabular-nums; }
  .rcpt .sec { font-weight: 800; text-transform: uppercase; font-size: .9em; margin: 4px 0 2px; }
  .rcpt .small { font-size: .88em; }
  .rcpt ol { margin: 0; padding-left: 14px; font-size: .88em; }
  .rcpt .foot { text-align: center; margin-top: 6px; font-size: .95em; }
  @media print { .rcpt { margin: 0; box-shadow: none; width: 100%; } }
<?php else: ?>
  @page { size: A4; margin: 0; }
  .page { width: 210mm; min-height: 296.5mm; margin: 24px auto 80px; background: #fff; box-shadow: 0 2px 14px #0b2a5b26; display: flex; flex-direction: column; position: relative; font-size: 12.5px; }
  @media print { .page { margin: 0; box-shadow: none; zoom: 1 !important; } }
  @media screen and (max-width: 820px) { .page { margin: 0 auto; } }

  /* ---------- Modern (estimate style) ---------- */
  /* ---------- Modern: same measurements as the estimate template (mm / pt, Inter) ---------- */
  .st-modern { font: 10.5pt/1.5 InterE, "Segoe UI", Arial, sans-serif; color: #15233b; font-variant-numeric: tabular-nums; }
  .st-modern .band-top { height: 3mm; background: var(--c); flex: none; }
  .st-modern .inner { padding: 5mm 17mm 0; flex: 1; display: flex; flex-direction: column; }
  .st-modern .hd { display: flex; justify-content: space-between; align-items: center; gap: 6mm; margin-top: 3mm; }
  .st-modern .brand { display: flex; align-items: center; gap: 5mm; max-width: 60%; }
  .st-modern .brand img { width: 25mm; max-height: 26mm; flex: none; object-fit: contain; }
  .st-modern .brand h1 { margin: 0; font: 700 17pt/1.2 InterE, "Segoe UI", Arial, sans-serif; color: var(--c); letter-spacing: -.01em; }
  .st-modern .brand .tag { font-size: 9pt; line-height: 1.45; color: #4b5a72; margin-top: 1mm; }
  .st-modern .contact { font-size: 9pt; line-height: 1.65; text-align: right; color: #34435c; }
  .st-modern .contact .l { color: #64728a; margin-right: 1.5mm; }
  .st-modern .trow { display: flex; justify-content: space-between; align-items: flex-end; gap: 6mm; margin-top: 8mm; padding-bottom: 4mm; border-bottom: 1px solid var(--c-line); }
  .st-modern .trow h2 { margin: 0; font: 700 27pt/1 InterE, "Segoe UI", Arial, sans-serif; color: var(--c); letter-spacing: -.02em; }
  .st-modern .meta { display: flex; gap: 11mm; }
  .st-modern .meta small { display: block; font-size: 9pt; color: #64728a; }
  .st-modern .meta b { font-weight: 600; white-space: nowrap; }
  .st-modern .parties { display: flex; justify-content: space-between; gap: 8mm; margin: 5mm 0 6mm; }
  .st-modern .party { flex: 1; }
  .st-modern .party small { display: block; font-size: 9pt; color: #64728a; }
  .st-modern .party .pn { font-size: 13pt; font-weight: 600; }
  .st-modern .party.r { text-align: right; flex: 0 1 auto; }
  .st-modern table.items { width: 100%; border-collapse: collapse; }
  .st-modern table.items th { background: var(--c); color: #fff; font-size: 9pt; font-weight: 600; text-align: left; padding: 2.8mm 3mm; white-space: nowrap; }
  .st-modern table.items td { padding: 3mm; vertical-align: top; border-bottom: 1px solid #dde4ee; }
  .st-modern table.items td.i { color: #64728a; width: 9mm; }
  .st-modern table.items .n { font-weight: 700; }
  .st-modern table.items .d { font-size: 9.5pt; color: #4b5a72; max-width: 82mm; }
  .st-modern .r, .st-modern table.items th.r { text-align: right; white-space: nowrap; }
  .st-modern table.items td.b { font-weight: 600; }
  .st-modern table.items tr { break-inside: avoid; }
  .st-modern .totrow { display: flex; justify-content: flex-end; margin-top: 5mm; break-inside: avoid; }
  .st-modern .totbox { width: 84mm; background: var(--c-soft); padding: 4mm 3mm 4mm 5mm; color: var(--c); }
  .st-modern .totbox .kv { display: flex; justify-content: space-between; font-size: 9.5pt; color: #34435c; padding: .4mm 0; }
  .st-modern .totbox .grand { display: flex; justify-content: space-between; align-items: baseline; font-weight: 600; }
  .st-modern .totbox .grand b { font-size: 16pt; font-weight: 700; }
  .st-modern .totbox .kv + .grand { border-top: 1px solid var(--c-line); margin-top: 1.5mm; padding-top: 1.5mm; }
  .st-modern .totbox .after { border-top: 1px solid var(--c-line); margin-top: 1.5mm; padding-top: 1mm; }
  .st-modern .sec { break-inside: avoid; }
  .st-modern .sec h3 { margin: 7mm 0 2mm; font: 600 11pt InterE, "Segoe UI", Arial, sans-serif; color: var(--c); }
  .st-modern .sec ol { margin: 0; padding-left: 5mm; font-size: 9.5pt; color: #34435c; }
  .st-modern .sec li { margin-bottom: 1.4mm; padding-left: 1mm; } .st-modern .sec li b { color: #15233b; }
  .st-modern table.mini { width: 100%; border-collapse: collapse; font-size: 9pt; }
  .st-modern table.mini th { text-align: left; color: #64728a; font-weight: 600; border-bottom: 1px solid var(--c-line); padding: 1.5mm 2mm; }
  .st-modern table.mini .r { text-align: right; }
  .st-modern table.mini td { border-bottom: 1px solid #edf1f5; padding: 1.5mm 2mm; }
  .st-modern .note { font-size: 9.5pt; margin-top: 3mm; color: #34435c; }
  .st-modern .sign { display: flex; justify-content: space-between; gap: 10mm; margin-top: auto; padding: 10mm 0 13mm; break-inside: avoid; }
  .st-modern .sign .ln { width: 62mm; border-top: 1px solid #15233b; margin-top: 16mm; padding-top: 1.5mm; font-weight: 600; }
  .st-modern .sign .ln.cust { text-align: center; }
  .st-modern .band-bot { background: var(--c); color: #fff; text-align: center; padding: 4.5mm 17mm; font-size: 9pt; flex: none; }
  .st-modern .band-bot * { color: #fff !important; }
  .st-modern .fimg { padding: 0 17mm 4mm; } .st-modern .fimg img { max-width: 100%; display: block; }
  .st-modern .stamp { display: inline-block; margin-top: 6px; padding: 3px 10px; border: 2px solid; border-radius: 6px; font-weight: 800; font-size: 12px; letter-spacing: .08em; }
  .stamp.paid { color: #12805c; } .stamp.part { color: #b26a00; } .stamp.unpaid { color: #c8352b; }

  /* ---------- Compact: same layout, tighter and ruled ---------- */
  .st-compact { font-size: 11.5px; }
  .st-compact .band-top { height: 0; }
  .st-compact .inner { padding: 10mm 11mm 6mm; }
  .st-compact .hd { border-bottom: 2.5px solid var(--c); padding-bottom: 10px; }
  .st-compact .brand img { max-height: 64px; max-width: 90px; }
  .st-compact .brand h1 { font-size: 20px; margin-bottom: 4px; }
  .st-compact .brand .tag, .st-compact .contact { font-size: 11.5px; line-height: 1.5; }
  .st-compact .trow { margin-top: 12px; padding-bottom: 8px; border-bottom: 1px solid #cfd6df; }
  .st-compact .trow h2 { font-size: 24px; text-transform: uppercase; letter-spacing: .06em; }
  .st-compact .meta { gap: 22px; } .st-compact .meta b { font-size: 12.5px; } .st-compact .meta small { font-size: 11px; margin-bottom: 1px; }
  .st-compact .parties { margin: 10px 0 12px; gap: 12px; }
  .st-compact .party { border: 1px solid #d5dbe3; border-radius: 6px; padding: 7px 10px; }
  .st-compact .party .pn { font-size: 14px; } .st-compact .party div { font-size: 12px; line-height: 1.4; } .st-compact .party.r { text-align: left; flex: 1; }
  .st-compact table.items th { padding: 7px 8px; font-size: 11.5px; }
  .st-compact table.items td { padding: 6px 8px; font-size: 12px; border: 1px solid #dde3ea; }
  .st-compact table.items .n { font-size: 12px; } .st-compact table.items .d { font-size: 11.5px; line-height: 1.35; }
  .st-compact .totrow { margin-top: 10px; } .st-compact .totbox { width: 40%; padding: 6px 12px; }
  .st-compact .totbox .kv { font-size: 12px; padding: 2px 0; } .st-compact .totbox .grand b { font-size: 18px; } .st-compact .totbox .grand { padding: 6px 0; }
  .st-compact .sec { margin-top: 12px; } .st-compact .sec h3 { font-size: 12.5px; text-transform: uppercase; letter-spacing: .05em; margin-bottom: 4px; }
  .st-compact .sec ol { font-size: 11.5px; line-height: 1.4; } .st-compact .sec li { margin-bottom: 2px; }
  .st-compact .sign { padding: 8mm 0 6mm; font-size: 12.5px; } .st-compact .sign .ln { width: 200px; margin-top: 12mm; font-size: 12.5px; }
  .st-compact .band-bot { background: none; color: #333; border-top: 1px solid #cfd6df; padding: 8px 11mm; font-size: 11.5px; }
  .st-compact .band-bot * { color: #333 !important; }
<?php endif; ?>
</style>
</head>
<body>
<?php
    if (empty($o['no_toolbar'])) print_toolbar($size, $o);
}

function print_page_end(): void
{
    echo '<script>(function(){var s=document.querySelector(".page");if(!s)return;function f(){s.style.zoom=Math.min(1,document.documentElement.clientWidth/794)}f();addEventListener("resize",f)})()</script>';
    if (get('auto')) echo '<script>window.addEventListener("load",function(){setTimeout(function(){window.print()},350)});</script>';
    echo '</body></html>';
}

/* ============================================================== shop blocks */
function print_contacts(): array
{
    return array_filter([
        'WhatsApp' => setting('whatsapp'),
        'Phone' => trim(setting('mobile1') . (setting('mobile2') ? ' / ' . setting('mobile2') : '')),
        'Tel' => setting('landline'),
    ]);
}

/**
 * A4 document in the Modern / Compact style.
 * $d: title, num_label, no, date, meta[[label,value]], party[label,name,lines[]], party2[label,name,lines[],stamp?],
 *     cols{qty,price,total}, disc(bool), rows[[name, sub[] html, qty, price, disc, total]], totals[[label, value]], grand[label, value], after[[label, value, bold?]],
 *     sections[[title, html]], terms[], note(html), sign_right(label|null), footer_text(html|null)
 */
function print_doc_a4(array $d, string $style): void
{
    $cur = setting('currency', 'Rs.');
    $logo = setting('logo');
    $footMode = setting('footer_mode', 'text');
    $footText = $d['footer_text'] ?? null;
    if ($footText === null) $footText = in_array($footMode, ['text', 'both'], true) && trim(strip_tags(setting('invoice_footer'))) !== '' ? setting('invoice_footer') : 'Thank you for trusting ' . e(setting('shop_name'));
    ?>
<div class="page <?= $style === 'compact' ? 'st-modern st-compact' : 'st-modern' ?>">
  <div class="band-top"></div>
  <div class="inner">
    <div class="hd">
      <div class="brand">
        <?php if ($logo): ?><img src="<?= e(url($logo)) ?>" alt=""><?php endif; ?>
        <div><h1><?= e(setting('shop_name')) ?></h1><?php if (setting('tagline')): ?><div class="tag"><?= nl2br(e(setting('tagline'))) ?></div><?php endif; ?></div>
      </div>
      <div class="contact">
        <?php foreach (array_filter(array_map('trim', explode("\n", (string)setting('address')))) as $a): ?><div><?= e($a) ?></div><?php endforeach; ?>
        <?php if (setting('email')): ?><div><?= e(setting('email')) ?></div><?php endif; ?>
        <?php if (setting('website')): ?><div><?= e(setting('website')) ?></div><?php endif; ?>
        <?php foreach (print_contacts() as $l => $v): ?><div><span class="l"><?= e($l) ?></span><?= e($v) ?></div><?php endforeach; ?>
      </div>
    </div>

    <div class="trow">
      <?php $tt = $d['title']; if ($tt === mb_strtoupper($tt)) $tt = mb_convert_case(mb_strtolower($tt), MB_CASE_TITLE); $tl = mb_strlen($tt); ?>
      <h2 style="<?= $tl > 26 ? 'font-size:18pt' : ($tl > 16 ? 'font-size:22pt' : '') ?>"><?= e($tt) ?></h2>
      <div class="meta">
        <div><small><?= e($d['num_label']) ?></small><b><?= e($d['no']) ?></b></div>
        <div><small>Date</small><b><?= e($d['date']) ?></b></div>
        <?php foreach ($d['meta'] ?? [] as [$l, $v]): ?><div><small><?= e($l) ?></small><b><?= e($v) ?></b></div><?php endforeach; ?>
      </div>
    </div>

    <div class="parties">
      <?php if (!empty($d['party'])): [$pl, $pn, $plines] = $d['party']; ?>
      <div class="party"><small><?= e($pl) ?></small><div class="pn"><?= e($pn) ?></div><?php foreach (array_filter($plines) as $x): ?><div><?= e($x) ?></div><?php endforeach; ?></div>
      <?php endif; ?>
      <?php if (!empty($d['party2'])): [$pl, $pn, $plines] = $d['party2']; ?>
      <div class="party r"><small><?= e($pl) ?></small><div class="pn"><?= e($pn) ?></div><?php foreach (array_filter($plines) as $x): ?><div><?= e($x) ?></div><?php endforeach; ?>
        <?php if (!empty($d['party2'][3])): [$sc, $st] = $d['party2'][3]; ?><span class="stamp <?= e($sc) ?>"><?= e($st) ?></span><?php endif; ?></div>
      <?php endif; ?>
    </div>

    <?php foreach ($d['sections_before'] ?? [] as [$t, $h]): ?><div class="sec" style="margin:0 0 18px"><h3><?= e($t) ?></h3><?= $h ?></div><?php endforeach; ?>
    <?php if (!empty($d['rows'])): ?>
    <table class="items">
      <thead><tr><th class="i">#</th><th>Item description</th><th class="r"><?= e($d['cols']['qty'] ?? 'Qty') ?></th><th class="r"><?= e($d['cols']['price'] ?? "Unit price ($cur)") ?></th><?php if (!empty($d['disc'])): ?><th class="r hm">Discount</th><?php endif; ?><th class="r"><?= e($d['cols']['total'] ?? "Subtotal ($cur)") ?></th></tr></thead>
      <tbody>
      <?php foreach ($d['rows'] as $k => $r): ?>
        <tr><td class="i"><?= $k + 1 ?></td>
          <td><div class="n"><?= e($r[0]) ?></div><?php foreach (array_filter($r[1]) as $s): ?><div class="d"><?= $s ?></div><?php endforeach; ?></td>
          <td class="r"><?= e($r[2]) ?></td><td class="r"><?= e($r[3]) ?></td>
          <?php if (!empty($d['disc'])): ?><td class="r hm"><?= e($r[4] ?: '-') ?></td><?php endif; ?>
          <td class="r b"><?= e($r[5]) ?></td></tr>
      <?php endforeach; ?>
      </tbody>
    </table>
    <?php endif; ?>

    <?php if (!empty($d['grand'])): ?>
    <div class="totrow"><div class="totbox">
      <?php foreach ($d['totals'] ?? [] as [$l, $v]): ?><div class="kv"><span><?= e($l) ?></span><span><?= e($v) ?></span></div><?php endforeach; ?>
      <div class="grand"><span><?= e($d['grand'][0]) ?></span><b><?= e($d['grand'][1]) ?></b></div>
      <?php if (!empty($d['after'])): ?><div class="after"><?php foreach ($d['after'] as $a): ?><div class="kv"><span><?= !empty($a[2]) ? '<b>' . e($a[0]) . '</b>' : e($a[0]) ?></span><span><?= !empty($a[2]) ? '<b>' . e($a[1]) . '</b>' : e($a[1]) ?></span></div><?php endforeach; ?></div><?php endif; ?>
    </div></div>
    <?php endif; ?>

    <?php foreach ($d['sections'] ?? [] as [$t, $h]): ?><div class="sec"><h3><?= e($t) ?></h3><?= $h ?></div><?php endforeach; ?>

    <?php if (!empty($d['terms'])): ?>
    <div class="sec"><h3>Terms &amp; conditions</h3><ol><?php foreach ($d['terms'] as $t): ?><li><?= print_rich($t) ?></li><?php endforeach; ?></ol></div>
    <?php endif; ?>
    <?php if (!empty($d['note'])): ?><div class="note"><?= $d['note'] ?></div><?php endif; ?>

    <?php if (($d['sign'] ?? true) !== false): ?>
    <div class="sign">
      <div>Yours faithfully,<div class="ln"><?= e(setting('print_signatory', 'Manager')) ?></div></div>
      <?php if (!empty($d['sign_right'])): ?><div>&nbsp;<div class="ln cust"><?= e($d['sign_right']) ?></div></div><?php endif; ?>
    </div>
    <?php endif; ?>
  </div>
  <?php if (in_array($footMode, ['image', 'both'], true) && setting('footer_image')): ?><div class="fimg"><img src="<?= e(url(setting('footer_image'))) ?>" alt=""></div><?php endif; ?>
  <div class="band-bot"><?= $footText ?></div>
</div>
<?php
}

/**
 * 80 / 58 mm thermal receipt from the same $d, plus:
 *   r80[] sections [[title, [[label, value], ...]]], r80_lines (item lines override)
 */
function print_doc_80(array $d): void
{
    $logo = setting('logo');
    ?>
<div class="rcpt">
  <div class="c">
    <?php if ($logo && setting('print_80_logo', '1') === '1'): ?><img class="logo" src="<?= e(url($logo)) ?>" alt=""><?php endif; ?>
    <h1><?= e(setting('shop_name')) ?></h1>
    <?php if (setting('tagline')): ?><div class="tag"><?= e(setting('tagline')) ?></div><?php endif; ?>
    <div class="small"><?= nl2br(e(setting('address'))) ?></div>
    <?php $ph = array_filter([setting('mobile1'), setting('mobile2'), setting('landline')]); if ($ph): ?><div class="small">Tel: <?= e(implode(' / ', $ph)) ?></div><?php endif; ?>
    <?php if (setting('whatsapp')): ?><div class="small">WhatsApp: <?= e(setting('whatsapp')) ?></div><?php endif; ?>
  </div>
  <div class="hr2"></div>
  <div class="title"><?= e($d['title']) ?></div>
  <div class="kv"><span>No</span><b><?= e($d['no']) ?></b></div>
  <div class="kv"><span>Date</span><span><?= e($d['date']) ?><?= !empty($d['time']) ? ' ' . e($d['time']) : '' ?></span></div>
  <?php foreach ($d['meta'] ?? [] as [$l, $v]): ?><div class="kv"><span><?= e($l) ?></span><span><?= e($v) ?></span></div><?php endforeach; ?>
  <?php if (!empty($d['party'])): [$pl, $pn, $plines] = $d['party']; ?>
    <div class="kv"><span><?= e(preg_replace('/^(Prepared for|Bill to)$/', 'Customer', $pl)) ?></span><b><?= e($pn) ?></b></div>
    <?php foreach (array_filter($plines) as $x): ?><div class="kv"><span></span><span><?= e($x) ?></span></div><?php endforeach; ?>
  <?php endif; ?>
  <?php if (!empty($d['party2_80'])): foreach ($d['party2_80'] as [$l, $v]): ?><div class="kv"><span><?= e($l) ?></span><span><?= e($v) ?></span></div><?php endforeach; endif; ?>
  <?php if (!empty($d['rows'])): ?>
  <div class="hr"></div>
  <?php foreach ($d['rows'] as $r): ?>
    <div class="it"><div class="n"><?= e($r[0]) ?></div>
      <?php foreach (array_filter($r[6] ?? []) as $s): ?><div class="d"><?= e($s) ?></div><?php endforeach; ?>
      <div class="q"><span><?= e($r[2]) ?> × <?= e($r[3]) ?><?= !empty($r[4]) ? ' − ' . e($r[4]) : '' ?></span><b><?= e($r[5]) ?></b></div></div>
  <?php endforeach; ?>
  <?php endif; ?>
  <?php if (!empty($d['grand'])): ?>
  <div class="hr"></div>
  <?php foreach ($d['totals'] ?? [] as [$l, $v]): ?><div class="kv num"><span><?= e($l) ?></span><span><?= e($v) ?></span></div><?php endforeach; ?>
  <div class="kv grand num"><span><?= e(strtoupper($d['grand'][0])) ?></span><span><?= e($d['grand'][1]) ?></span></div>
  <?php foreach ($d['after'] ?? [] as $a): ?><div class="kv num"><span><?= !empty($a[2]) ? '<b>' . e($a[0]) . '</b>' : e($a[0]) ?></span><span><?= !empty($a[2]) ? '<b>' . e($a[1]) . '</b>' : e($a[1]) ?></span></div><?php endforeach; ?>
  <?php endif; ?>
  <?php foreach ($d['r80'] ?? [] as [$t, $lines]): if (!$lines) continue; ?>
    <div class="hr"></div><div class="sec"><?= e($t) ?></div>
    <?php foreach ($lines as $ln): ?><div class="kv small"><span><?= e($ln[0]) ?></span><span><?= e($ln[1] ?? '') ?></span></div><?php endforeach; ?>
  <?php endforeach; ?>
  <?php if (!empty($d['terms']) && setting('print_80_terms', '1') === '1'): ?>
    <div class="hr"></div><div class="sec">Terms</div><ol><?php foreach ($d['terms'] as $t): ?><li><?= print_rich($t) ?></li><?php endforeach; ?></ol>
  <?php endif; ?>
  <?php if (!empty($d['note80'])): ?><div class="hr"></div><div class="small c"><?= $d['note80'] ?></div><?php endif; ?>
  <div class="hr2"></div>
  <div class="foot"><b><?= e(setting('print_80_footer', 'Thank you! Come again.')) ?></b>
    <?php $ft = trim(strip_tags(str_replace(['<br>', '</div>', '</p>'], "\n", (string)setting('invoice_footer')))); if ($ft !== ''): ?><div class="small"><?= nl2br(e($ft)) ?></div><?php endif; ?>
  </div>
</div>
<?php
}

/** mini table html for the A4 sections */
function print_mini(array $head, array $rows, array $right = []): string
{
    $h = '<table class="mini"><tr>';
    foreach ($head as $i => $t) $h .= '<th' . (in_array($i, $right, true) ? ' class="r"' : '') . '>' . e($t) . '</th>';
    $h .= '</tr>';
    foreach ($rows as $r) { $h .= '<tr>'; foreach ($r as $i => $c) $h .= '<td' . (in_array($i, $right, true) ? ' class="r"' : '') . '>' . $c . '</td>'; $h .= '</tr>'; }
    return $h . '</table>';
}
