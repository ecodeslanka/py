<?php
/* Editable lists managed by admin/manage.php?t=<key>
   fields: column => [Label, type, default, help, 'required' => true, 'options' => [...]]
   list:   columns shown in the table
   grp:    fixed value for the `blocks` table group */

$ENTITIES = [
    'menu' => [
        'table' => 'menu_links', 'title' => 'Menu Links', 'single' => 'Link', 'icon' => 'fa-solid fa-bars',
        'list' => ['label', 'url', 'location'], 'filter' => 'location',
        'intro' => 'Links in the top menu (Header) and the footer links column (Footer). Use a page like about.php, or a full URL like https://… ',
        'fields' => [
            'label'    => ['Text', 'text', '', '', 'required' => true],
            'url'      => ['Link', 'text', '', 'e.g. about.php, projects.php, https://facebook.com/…', 'required' => true],
            'location' => ['Show in', 'select', 'header', '', 'options' => ['header' => 'Header menu', 'footer' => 'Footer links']],
            'icon'     => ['Icon (optional)', 'icon', ''],
            'new_tab'  => ['Open in new tab', 'toggle', '0'],
        ],
    ],
    'social' => [
        'table' => 'social_links', 'title' => 'Social Media', 'single' => 'Social Link', 'icon' => 'fa-solid fa-share-nodes',
        'list' => ['icon', 'name', 'url'],
        'intro' => 'Social media icons shown in the top bar, footer and contact page.',
        'fields' => [
            'name' => ['Name', 'text', '', 'e.g. Facebook', 'required' => true],
            'icon' => ['Icon', 'icon', 'fa-brands fa-facebook-f', 'Brand icons: fa-brands fa-facebook-f, fa-brands fa-instagram, fa-brands fa-youtube, fa-brands fa-tiktok, fa-brands fa-linkedin-in, fa-brands fa-x-twitter'],
            'url'  => ['Link (URL)', 'text', 'https://', '', 'required' => true],
        ],
    ],
    'categories' => [
        'table' => 'categories', 'title' => 'Work Categories', 'single' => 'Category', 'icon' => 'fa-solid fa-tags',
        'list' => ['name'], 'no_active' => true,
        'intro' => 'Categories used to filter the Our Work page.',
        'fields' => ['name' => ['Category name', 'text', '', '', 'required' => true]],
    ],
    'services' => [
        'table' => 'services', 'title' => 'Services', 'single' => 'Service', 'icon' => 'fa-solid fa-screwdriver-wrench', 'nav' => true,
        'list' => ['image', 'title', 'summary'],
        'fields' => [
            'title'   => ['Title', 'text', '', '', 'required' => true],
            'icon'    => ['Icon', 'icon', 'fa-solid fa-boxes-stacked'],
            'image'   => ['Image', 'image', ''],
            'summary' => ['Short description', 'textarea', ''],
            'body'    => ['Extra text on Services page (optional)', 'textarea', ''],
            'items'   => ['Bullet points (one per line)', 'lines', ''],
        ],
    ],
    'products' => [
        'table' => 'products', 'title' => 'Products', 'single' => 'Product', 'icon' => 'fa-solid fa-box', 'nav' => true,
        'list' => ['image', 'name', 'tag', 'price'], 'slug' => ['slug', 'name'],
        'fields' => [
            'name'        => ['Product name', 'text', '', '', 'required' => true],
            'tag'         => ['Badge / short label', 'text', ''],
            'image'       => ['Image', 'image', ''],
            'size'        => ['Size', 'text', ''],
            'best_for'    => ['Best for', 'text', ''],
            'price'       => ['Price (optional)', 'text', '', 'Leave empty to show "Contact us for the latest price"'],
            'description' => ['Description', 'textarea', ''],
            'features'    => ['Features (one per line)', 'lines', ''],
            'slug'        => ['Web address name (optional)', 'text', '', 'Used in the link: product.php?id=this-name. Leave empty to create it from the name.'],
        ],
    ],
    'slides' => [
        'table' => 'blocks', 'grp' => 'slides', 'title' => 'Home Slideshow', 'single' => 'Slide', 'icon' => 'fa-solid fa-panorama', 'nav' => true,
        'list' => ['image', 'title', 'text'],
        'intro' => 'Big moving pictures at the top of the home page. Use wide photos (at least 1600px wide). Drag to change the order.',
        'fields' => [
            'image' => ['Photo', 'image', '', 'Wide landscape photo works best', 'required' => true],
            'title' => ['Caption title (optional)', 'text', ''],
            'text'  => ['Caption text (optional)', 'text', ''],
        ],
    ],
    'stats' => [
        'table' => 'blocks', 'grp' => 'stats', 'title' => 'Numbers / Stats', 'single' => 'Stat', 'icon' => 'fa-solid fa-chart-simple', 'nav' => true,
        'list' => ['value', 'suffix', 'title'], 'intro' => 'Numbers bar under the home page hero.',
        'fields' => [
            'value'  => ['Number', 'text', '', 'e.g. 13', 'required' => true],
            'suffix' => ['After the number (optional)', 'text', '', 'e.g. +'],
            'title'  => ['Label', 'text', '', 'e.g. Years of experience'],
        ],
    ],
    'strengths' => [
        'table' => 'blocks', 'grp' => 'strengths', 'title' => 'Strengths (Why Us)', 'single' => 'Strength', 'icon' => 'fa-solid fa-award', 'nav' => true,
        'list' => ['icon', 'title', 'text'], 'intro' => 'Dark "Why clients trust us" section on Home and About pages.',
        'fields' => ['icon' => ['Icon', 'icon', 'fa-solid fa-check'], 'title' => ['Title', 'text', '', '', 'required' => true], 'text' => ['Text', 'textarea', '']],
    ],
    'audiences' => [
        'table' => 'blocks', 'grp' => 'audiences', 'title' => 'Who We Serve', 'single' => 'Item', 'icon' => 'fa-solid fa-users', 'nav' => true,
        'list' => ['title', 'text'],
        'fields' => ['title' => ['Title', 'text', '', '', 'required' => true], 'text' => ['Text', 'textarea', ''], 'icon' => ['Icon (optional – otherwise a number is shown)', 'icon', '']],
    ],
    'steps' => [
        'table' => 'blocks', 'grp' => 'steps', 'title' => 'How It Works Steps', 'single' => 'Step', 'icon' => 'fa-solid fa-list-ol', 'nav' => true,
        'list' => ['title', 'text'],
        'fields' => ['title' => ['Title', 'text', '', '', 'required' => true], 'text' => ['Text', 'textarea', '']],
    ],
    'benefits' => [
        'table' => 'blocks', 'grp' => 'benefits', 'title' => 'Benefits (About page)', 'single' => 'Benefit', 'icon' => 'fa-solid fa-leaf', 'nav' => true,
        'list' => ['icon', 'title', 'text'],
        'fields' => ['icon' => ['Icon', 'icon', 'fa-solid fa-check'], 'title' => ['Title', 'text', '', '', 'required' => true], 'text' => ['Text', 'textarea', '']],
    ],
    'applications' => [
        'table' => 'blocks', 'grp' => 'applications', 'title' => 'Applications (Services page)', 'single' => 'Application', 'icon' => 'fa-solid fa-shapes', 'nav' => true,
        'list' => ['icon', 'title', 'text'],
        'fields' => ['icon' => ['Icon', 'icon', 'fa-solid fa-boxes-stacked'], 'title' => ['Title', 'text', '', '', 'required' => true], 'text' => ['Text', 'textarea', '']],
    ],
    'faqs' => [
        'table' => 'blocks', 'grp' => 'faqs', 'title' => 'FAQs', 'single' => 'Question', 'icon' => 'fa-regular fa-circle-question', 'nav' => true,
        'list' => ['title', 'text'],
        'fields' => ['title' => ['Question', 'text', '', '', 'required' => true], 'text' => ['Answer', 'textarea', '']],
    ],
];
