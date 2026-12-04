<?php
header('Content-Type: application/manifest+json; charset=utf-8');
$name = setting('inst_name');
echo json_encode([
    'name' => $name,
    'short_name' => mb_strimwidth($name, 0, 14, ''),
    'description' => 'Tuition class management: students, attendance, payments and reports',
    'start_url' => url('dashboard'),
    'scope' => url(''),
    'display' => 'standalone',
    'orientation' => 'portrait',
    'background_color' => '#f4f5fb',
    'theme_color' => '#4f46e5',
    'icons' => [
        ['src' => url('assets/icons/icon-192.png'), 'sizes' => '192x192', 'type' => 'image/png', 'purpose' => 'any'],
        ['src' => url('assets/icons/icon-512.png'), 'sizes' => '512x512', 'type' => 'image/png', 'purpose' => 'any'],
        ['src' => url('assets/icons/maskable-512.png'), 'sizes' => '512x512', 'type' => 'image/png', 'purpose' => 'maskable'],
    ],
    'shortcuts' => [
        ['name' => 'Quick attendance', 'url' => url('scan')],
        ['name' => 'New student', 'url' => url('student-form')],
    ],
], JSON_UNESCAPED_SLASHES | JSON_UNESCAPED_UNICODE);
