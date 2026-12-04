<?php
/* Line-drawn shipping container (SVG) that draws itself.
   $mode = 'auto'  : all stages draw one after another (hero)
   $mode = 'stage' : stages are switched on by JS as visitors scroll (build section)
   Stages: 1 frame · 2 corrugated walls & doors · 3 window & door cut-outs · 4 finish (colour, glass, deck, sizes) */
function container_art($mode = 'auto', $class = '') {
    // Oblique projection: front face + depth vector (120, -75)
    $dx = 120; $dy = -75;
    $A = [30, 150]; $B = [390, 150]; $C = [390, 320]; $D = [30, 320];
    $P = fn($p) => $p[0] . ' ' . $p[1];
    $off = fn($p) => [$p[0] + $dx, $p[1] + $dy];
    $side = fn($x, $y) => [$x, $y + ($x - 390) * $dy / $dx]; // point on side face

    $st = [1 => [], 2 => [], 3 => [], 4 => []];
    // 1 – frame
    $st[1][] = ['M' . $P($A) . ' L' . $P($B) . ' L' . $P($C) . ' L' . $P($D) . ' Z', 'acc w3'];
    $st[1][] = ['M' . $P($A) . ' L' . $P($off($A)) . ' L' . $P($off($B)) . ' L' . $P($B), 'w3'];
    $st[1][] = ['M' . $P($off($B)) . ' L' . $P($off($C)) . ' L' . $P($C), 'w3'];
    $st[1][] = ['M0 336 L560 336', 'thin'];
    // corner castings
    foreach ([$A, $B, $C, $D] as $p) $st[1][] = ['M' . ($p[0] - 6) . ' ' . ($p[1] - 6) . ' h12 v12 h-12 Z', 'acc'];
    // 2 – corrugation, roof ribs, side doors
    for ($x = 50; $x <= 372; $x += 18) {
        $segs = [[160, 310]];
        if ($x > 196 && $x < 366) $segs = [[160, 174], [286, 310]];   // window opening
        if ($x > 62 && $x < 134) $segs = [[160, 192]];                // door opening
        foreach ($segs as $sg) $st[2][] = ['M' . $x . ' ' . $sg[0] . ' L' . $x . ' ' . $sg[1], 'thin'];
    }
    for ($i = 1; $i <= 5; $i++) { $t = $i / 6; $x = 30 + 360 * $t; $st[2][] = ['M' . $x . ' 150 L' . ($x + $dx) . ' ' . (150 + $dy), 'thin']; }
    $mid = $side(450, 150); $midB = $side(450, 320);
    $st[2][] = ['M' . $P($mid) . ' L' . $P($midB), ''];
    foreach ([414, 432, 468, 486] as $x) { $a = $side($x, 158); $b = $side($x, 312); $st[2][] = ['M' . $P($a) . ' L' . $P($b), 'acc thin']; }
    foreach ([[440, 230], [460, 230]] as $h) { $a = $side($h[0], $h[1]); $st[2][] = ['M' . $P($a) . ' l0 18', 'acc w3']; }
    // 3 – conversion: window, door, awning
    $st[3][] = ['M200 178 H362 V282 H200 Z', 'acc w3'];
    $st[3][] = ['M254 178 V282 M308 178 V282', ''];
    $st[3][] = ['M190 170 L372 170 L382 160 L180 160 Z', 'acc'];
    $st[3][] = ['M66 196 H130 V320 H66 Z', 'acc w3'];
    $st[3][] = ['M118 258 h6', 'w3'];
    // 4 – finish: dimensions, deck, plants, lights
    $st[4][] = ['M30 360 H390 M30 352 v16 M390 352 v16', 'acc thin'];
    $st[4][] = ['M10 150 V320 M2 150 h16 M2 320 h16', 'acc thin'];
    $st[4][] = ['M50 332 H150', 'w3'];
    $st[4][] = ['M420 330 c-4 -22 6 -34 14 -40 c2 14 -4 26 -14 40 Z', 'acc'];
    $st[4][] = ['M434 330 c6 -18 18 -24 26 -24 c-4 12 -14 20 -26 24 Z', 'acc'];
    $st[4][] = ['M226 150 v-10 M281 150 v-10 M336 150 v-10', 'acc'];

    $fills = [
        ['M' . $P($A) . ' L' . $P($B) . ' L' . $P($C) . ' L' . $P($D) . ' Z', 'f-front'],
        ['M' . $P($A) . ' L' . $P($off($A)) . ' L' . $P($off($B)) . ' L' . $P($B) . ' Z', 'f-top'],
        ['M' . $P($B) . ' L' . $P($off($B)) . ' L' . $P($off($C)) . ' L' . $P($C) . ' Z', 'f-side'],
        ['M200 178 H362 V282 H200 Z', 'f-glass'],
        ['M66 196 H130 V320 H66 Z', 'f-door'],
    ];

    $uid = 'ca' . substr(md5(uniqid('', true)), 0, 6);
    $out = '<svg class="cart ' . ($mode === 'stage' ? 'stage' : 'auto') . ' ' . e($class) . '" viewBox="0 0 560 380" role="img" aria-label="Container being built" xmlns="http://www.w3.org/2000/svg">';
    $out .= '<defs><linearGradient id="' . $uid . 'g" x1="0" y1="0" x2="1" y2="1"><stop offset="0" stop-color="var(--orange)"/><stop offset="1" stop-color="var(--orange-d)"/></linearGradient>'
          . '<linearGradient id="' . $uid . 'w" x1="0" y1="0" x2="1" y2="1"><stop offset="0" stop-color="#BFE3FF" stop-opacity=".9"/><stop offset="1" stop-color="#5BA4D8" stop-opacity=".55"/></linearGradient></defs>';
    $delay = 0.0;
    // fills sit underneath the lines
    $out .= '<g class="st st4f" data-s="4">';
    foreach ($fills as $i => $f) {
        $fillAttr = $f[1] === 'f-front' ? 'url(#' . $uid . 'g)' : ($f[1] === 'f-glass' ? 'url(#' . $uid . 'w)' : '');
        $out .= '<path class="fill ' . $f[1] . '" d="' . $f[0] . '"' . ($fillAttr ? ' fill="' . $fillAttr . '"' : '') . ' style="--d:' . (5.6 + $i * .15) . 's;--k:' . $i . '"/>';
    }
    $out .= '</g>';
    $gap = [1 => .16, 2 => .05, 3 => .18, 4 => .12];
    foreach ($st as $s => $paths) {
        $out .= '<g class="st" data-s="' . $s . '">';
        foreach ($paths as $k => $p) {
            $out .= '<path class="ln ' . $p[1] . '" pathLength="1" d="' . $p[0] . '" style="--d:' . round($delay, 2) . 's;--k:' . $k . '"/>';
            $delay += $gap[$s];
        }
        if ($s === 4) $out .= '<text x="210" y="377" class="dim" style="--d:' . round($delay, 2) . 's">6.0 m</text><text x="-245" y="-14" transform="rotate(-90)" class="dim" style="--d:' . round($delay, 2) . 's">2.4 m</text>';
        $out .= '</g>';
        $delay += .2;
    }
    return $out . '</svg>';
}

/* Split a title into words for the staggered entrance animation. **words** are highlighted. */
function anim_title($t) {
    $out = ''; $i = 0;
    foreach (preg_split('/(\*\*.+?\*\*)/u', (string)$t, -1, PREG_SPLIT_DELIM_CAPTURE | PREG_SPLIT_NO_EMPTY) as $seg) {
        $hl = preg_match('/^\*\*(.+)\*\*$/u', $seg, $m);
        foreach (preg_split('/\s+/u', trim($hl ? $m[1] : $seg), -1, PREG_SPLIT_NO_EMPTY) as $w)
            $out .= '<span class="w"><span class="' . ($hl ? 'hl' : '') . '" style="--i:' . $i++ . '">' . e($w) . '</span></span> ';
    }
    return $out;
}
