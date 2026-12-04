<?php
/* Adds the default home page slides (used when upgrading an older install) */
$st = db()->prepare("INSERT INTO blocks (grp, image, title, text, sort) VALUES ('slides', ?, ?, ?, ?)");
foreach ([
    ['assets/img/stack-colour.jpg', 'Two-storey container villa', 'Stacked design with full glass frontage'],
    ['assets/img/container-cafe.jpg', 'Container café', 'Two levels with a rooftop pergola'],
    ['assets/img/container-home-black.jpg', '40ft container home', 'Black finish with timber deck'],
    ['assets/img/multi-storey.jpg', 'Multi-storey office', 'Stacked modular building'],
    ['assets/img/green-home.jpg', 'Garden container home', 'Spiral stair and roof access'],
] as $n => $r) $st->execute([$r[0], $r[1], $r[2], $n + 1]);
