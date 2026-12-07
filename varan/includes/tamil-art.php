<?php
/**
 * includes/tamil-art.php
 * Inline, CSS-animated SVG decorations inspired by Tamil wedding art:
 *  - Thoranam  (மாவிலை தோரணம்) — swaying mango-leaf & marigold garland
 *  - Kolam     (கோலம்)          — self-drawing line kolam / rangoli
 *  - Kuthuvilakku (குத்துவிளக்கு) — brass lamp with flickering flame
 *  - Lotus mandala ring behind the logo
 * All animation lives in assets/css/style.css and respects
 * prefers-reduced-motion.
 */

function artThoranam($leaves = 17) {
    $w = 1200;
    $step = $w / ($leaves - 1);
    ob_start(); ?>
<svg class="thoranam" viewBox="0 0 1200 120" preserveAspectRatio="none" aria-hidden="true" focusable="false">
  <defs>
    <linearGradient id="thLeaf" x1="0" y1="0" x2="0" y2="1">
      <stop offset="0" stop-color="#3E8E2F"/><stop offset="1" stop-color="#1F5E1A"/>
    </linearGradient>
    <radialGradient id="thMarigold" cx=".5" cy=".5" r=".5">
      <stop offset="0" stop-color="#FFD54A"/><stop offset=".7" stop-color="#F59E0B"/><stop offset="1" stop-color="#D97706"/>
    </radialGradient>
  </defs>
  <path d="M0 8 Q600 34 1200 8" fill="none" stroke="#B8860B" stroke-width="3"/>
  <?php for ($i = 0; $i < $leaves; $i++):
      $x = round($i * $step, 1);
      $y = round(8 + 26 * (1 - pow(($x - 600) / 600, 2)), 1);
      $isFlower = ($i % 2 === 1);
      $delay = round(($i % 5) * 0.35, 2); ?>
    <g transform="translate(<?= $x ?> <?= $y ?>)">
      <g class="th-sway" style="animation-delay:-<?= $delay ?>s">
        <?php if ($isFlower): ?>
          <line x1="0" y1="0" x2="0" y2="20" stroke="#B8860B" stroke-width="1.5"/>
          <circle cx="0" cy="28" r="10" fill="url(#thMarigold)"/>
          <circle cx="0" cy="28" r="4" fill="#C2410C" opacity=".55"/>
          <circle cx="0" cy="46" r="7" fill="#fff" stroke="#F1E3C0"/>
          <circle cx="0" cy="58" r="5" fill="#C8102E"/>
        <?php else: ?>
          <path d="M0 0 C 14 22, 14 52, 0 78 C -14 52, -14 22, 0 0 Z" fill="url(#thLeaf)"/>
          <path d="M0 4 L0 74" stroke="#9AD27C" stroke-width="1.2" opacity=".8"/>
        <?php endif; ?>
      </g>
    </g>
  <?php endfor; ?>
</svg>
<?php return ob_get_clean();
}

function artKolam($class = '') {
    ob_start(); ?>
<svg class="kolam <?= htmlspecialchars($class, ENT_QUOTES) ?>" viewBox="-160 -160 320 320" aria-hidden="true" focusable="false">
  <g class="kolam-draw" fill="none" stroke-linecap="round" stroke-linejoin="round">
    <circle r="34" pathLength="1"/>
    <?php for ($i = 0; $i < 8; $i++): ?>
      <path pathLength="1" transform="rotate(<?= $i * 45 ?>)" d="M0,-34 C 26,-62 26,-104 0,-128 C -26,-104 -26,-62 0,-34"/>
      <path pathLength="1" transform="rotate(<?= $i * 45 + 22.5 ?>)" d="M0,-44 C 14,-62 14,-80 0,-92 C -14,-80 -14,-62 0,-44"/>
    <?php endfor; ?>
    <circle r="146" pathLength="1" stroke-dasharray=".012 .02"/>
  </g>
  <g class="kolam-dots">
    <?php for ($i = 0; $i < 16; $i++): $a = deg2rad($i * 22.5); ?>
      <circle cx="<?= round(sin($a) * 138, 1) ?>" cy="<?= round(-cos($a) * 138, 1) ?>" r="3.2"/>
    <?php endfor; ?>
    <?php for ($i = 0; $i < 8; $i++): $a = deg2rad($i * 45 + 22.5); ?>
      <circle cx="<?= round(sin($a) * 108, 1) ?>" cy="<?= round(-cos($a) * 108, 1) ?>" r="3.6"/>
    <?php endfor; ?>
    <circle r="6"/>
  </g>
</svg>
<?php return ob_get_clean();
}

function artLamp($class = '') {
    ob_start(); ?>
<svg class="lamp <?= htmlspecialchars($class, ENT_QUOTES) ?>" viewBox="0 0 120 260" aria-hidden="true" focusable="false">
  <defs>
    <linearGradient id="brass" x1="0" x2="1">
      <stop offset="0" stop-color="#8A5A00"/><stop offset=".45" stop-color="#F7D774"/><stop offset=".6" stop-color="#E0B23A"/><stop offset="1" stop-color="#8A5A00"/>
    </linearGradient>
    <radialGradient id="flameGlow" cx=".5" cy=".5" r=".5">
      <stop offset="0" stop-color="#FFE9A8" stop-opacity=".9"/><stop offset="1" stop-color="#FFB300" stop-opacity="0"/>
    </radialGradient>
    <linearGradient id="flame" x1="0" y1="1" x2="0" y2="0">
      <stop offset="0" stop-color="#FF6A00"/><stop offset=".55" stop-color="#FFC107"/><stop offset="1" stop-color="#FFF8D6"/>
    </linearGradient>
  </defs>
  <circle class="lamp-glow" cx="60" cy="34" r="34" fill="url(#flameGlow)"/>
  <path class="lamp-flame" d="M60 12 C 70 28, 68 44, 60 50 C 52 44, 50 28, 60 12 Z" fill="url(#flame)"/>
  <path d="M60 4 l4 6 -4 4 -4 -4z" fill="url(#brass)"/>
  <path d="M28 56 Q60 74 92 56 Q88 70 60 74 Q32 70 28 56Z" fill="url(#brass)"/>
  <rect x="55" y="74" width="10" height="110" rx="4" fill="url(#brass)"/>
  <ellipse cx="60" cy="104" rx="12" ry="5" fill="url(#brass)"/>
  <ellipse cx="60" cy="140" rx="10" ry="4" fill="url(#brass)"/>
  <path d="M36 184 Q60 176 84 184 L96 214 Q60 226 24 214Z" fill="url(#brass)"/>
  <ellipse cx="60" cy="236" rx="46" ry="12" fill="url(#brass)"/>
</svg>
<?php return ob_get_clean();
}

function artMandala() {
    ob_start(); ?>
<svg class="mandala" viewBox="-200 -200 400 400" aria-hidden="true" focusable="false">
  <g class="mandala-outer">
    <?php for ($i = 0; $i < 24; $i++): ?>
      <path transform="rotate(<?= $i * 15 ?>)" d="M0,-150 C 14,-168 14,-184 0,-196 C -14,-184 -14,-168 0,-150Z"/>
    <?php endfor; ?>
  </g>
  <g class="mandala-inner">
    <?php for ($i = 0; $i < 16; $i++): ?>
      <path transform="rotate(<?= $i * 22.5 ?>)" d="M0,-120 C 20,-132 20,-150 0,-160 C -20,-150 -20,-132 0,-120Z"/>
    <?php endfor; ?>
    <circle r="116" fill="none" stroke-dasharray="3 7"/>
  </g>
</svg>
<?php return ob_get_clean();
}
