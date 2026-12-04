<?php
/* Default content – inserted by the installer (taken from the original website) */

function seed_database(PDO $pdo) {
    $ins = function ($table, array $row) use ($pdo) {
        $cols = array_keys($row);
        $sql = 'INSERT INTO ' . $table . ' (' . implode(',', $cols) . ') VALUES (' . implode(',', array_fill(0, count($cols), '?')) . ')';
        $pdo->prepare($sql)->execute(array_values($row));
        return (int)$pdo->lastInsertId();
    };

    // Settings & page content defaults
    $st = $pdo->prepare('INSERT IGNORE INTO settings (skey, svalue) VALUES (?, ?)');
    foreach (schema_defaults() as $k => $v) $st->execute([$k, $v]);
    $st->execute(['db_version', '2']);

    // Menu
    $i = 0;
    foreach ([['Home', 'index.php'], ['About', 'about.php'], ['Services', 'services.php'], ['Products', 'products.php'], ['Our Work', 'projects.php'], ['Contact', 'contact.php']] as $m)
        $ins('menu_links', ['label' => $m[0], 'url' => $m[1], 'location' => 'header', 'sort' => ++$i]);
    $i = 0;
    foreach ([['About Us', 'about.php'], ['Services', 'services.php'], ['Our Work', 'projects.php'], ['FAQ', 'faq.php'], ['Request a Quote', 'quote.php'], ['Contact', 'contact.php']] as $m)
        $ins('menu_links', ['label' => $m[0], 'url' => $m[1], 'location' => 'footer', 'sort' => ++$i]);

    // Social
    $i = 0;
    foreach ([['Facebook', 'fa-brands fa-facebook-f', '#'], ['Instagram', 'fa-brands fa-instagram', '#'], ['YouTube', 'fa-brands fa-youtube', '#'],
              ['TikTok', 'fa-brands fa-tiktok', '#'], ['WhatsApp', 'fa-brands fa-whatsapp', 'https://wa.me/94772744742']] as $m)
        $ins('social_links', ['name' => $m[0], 'icon' => $m[1], 'url' => $m[2], 'sort' => ++$i]);

    // Services
    $services = [
        ['Container Conversion', 'fa-solid fa-boxes-stacked', 'assets/img/stack-colour.jpg',
         'We turn shipping containers into offices, cafés, homes and cabins that are ready to use.',
         'Each conversion includes cutting openings, structural reinforcement, rust treatment, insulation, flooring, wall and ceiling panels, doors, windows and painting — so the unit is comfortable in our hot, humid climate.',
         "Office containers (site & corporate)\nContainer cafés & shops\nContainer homes\nSecurity cabins & guard rooms"],
        ['Custom Design & Fabrication', 'fa-solid fa-pen-ruler', 'assets/img/green-home.jpg',
         'Every unit can be designed around your layout, brand and budget, with finishing done in-house.',
         'Share a sketch, a photo or just an idea. We’ll draw a layout, suggest finishes and fittings, then fabricate everything in-house, including electrical and plumbing work.',
         "Tailor-made designs\nInterior & exterior finishing\nElectrical installation\nPlumbing installation"],
        ['Rental & Sales', 'fa-solid fa-key', 'assets/img/container-yard.jpg',
         'Need a unit for a project? Rent an office container, or buy a converted unit outright.',
         'Rental units are ideal for construction projects and short-term needs. When you’d rather own, choose from our converted units for sale or order a new build.',
         "Office containers for rent\nSale of converted units\nShort and long-term rentals\nBuy-back options"],
        ['Transport & Installation', 'fa-solid fa-truck', 'assets/img/multi-storey.jpg',
         'We deliver anywhere in Sri Lanka and handle the crane work and installation on site.',
         'We plan the access route, provide crane handling, and position and level the unit on your prepared base. We can also guide you on simple foundations for your site.',
         "Island-wide delivery\nCrane handling\nFull site installation support\nFoundation guidance"],
    ];
    foreach ($services as $n => $s)
        $ins('services', ['title' => $s[0], 'icon' => $s[1], 'image' => $s[2], 'summary' => $s[3], 'body' => $s[4], 'items' => $s[5], 'sort' => $n + 1]);

    // Products
    $products = [
        ['site-office-20ft', '20ft Site Office', 'Basic Functional Model', 'assets/img/container-yard.jpg', '20ft (approx. 6.0m × 2.4m)',
         'Construction sites, project offices, temporary admin units',
         'A practical, ready-to-use site office built from a 20ft shipping container. Insulated walls, a lockable steel door, windows with security grills and full electrical wiring make it ideal for construction and industrial projects.',
         "Insulated walls & ceiling\nSteel door with lock\nWindows with grills\nLighting, fan & power sockets\nVinyl flooring\nExterior anti-rust paint"],
        ['luxury-office-20ft', '20ft Luxury Office Container', 'Premium Business Setup', 'assets/img/multi-storey.jpg', '20ft (approx. 6.0m × 2.4m)',
         'Corporate offices, sales galleries, showrooms, reception units',
         'A premium office container with modern glass frontage, interior panelling and A/C provision. Designed to impress clients while staying cost-effective and fully relocatable.',
         "Aluminium & glass frontage\nGypsum / panel ceiling\nA/C provision & LED lighting\nPremium flooring\nOptional washroom\nCustom branding & colours"],
        ['container-cafe', 'Container Café Unit', 'Starter Business Package', 'assets/img/container-cafe.jpg', '20ft or 40ft',
         'Cafés, juice bars, fast food outlets, kiosks',
         'Start your food or retail business quickly with a container café. Includes a serving hatch, counter, plumbing points and electrical setup — ready for your kitchen equipment and branding.',
         "Lift-up serving hatch\nService counter\nSink & plumbing points\nHeavy-duty electrical\nMenu board area\nOptional rooftop deck"],
        ['container-home-40ft', '40ft Container Home', '1 Bedroom Living Space', 'assets/img/container-home-black.jpg', '40ft (approx. 12.0m × 2.4m)',
         'Homes, tourism villas, staff quarters, holiday cabins',
         'A comfortable one-bedroom home with living area, pantry and bathroom. Fully insulated and finished inside, delivered and installed on your land — an affordable alternative to traditional construction.',
         "1 bedroom + living area\nPantry with sink\nBathroom with fittings\nFull insulation\nSliding / glass doors\nDeck & roof options"],
        ['security-cabin', 'Security Cabin', 'Budget-Friendly Guard Room', 'assets/img/garden-units.jpg', '10ft or 20ft',
         'Factories, gates, car parks, construction sites',
         'A compact, durable guard room with all-round visibility. Quick to deliver and easy to relocate, it is the budget-friendly choice for gate security.',
         "Wide viewing windows\nSteel door with lock\nLight, fan & sockets\nOptional toilet\nWeather-proof roof\nEasy relocation"],
    ];
    foreach ($products as $n => $p)
        $ins('products', ['slug' => $p[0], 'name' => $p[1], 'tag' => $p[2], 'image' => $p[3], 'size' => $p[4], 'best_for' => $p[5], 'description' => $p[6], 'features' => $p[7], 'sort' => $n + 1]);

    // Blocks
    $blocks = [
        'stats' => [
            ['', 'Years of experience', '', '13', '+'], ['', 'Workforce managed', '', '250', '+'],
            ['', 'Container solutions', '', '6', ''], ['', 'Districts we deliver to', '', '25', ''],
        ],
        'strengths' => [
            ['fa-regular fa-clock', '13+ Years Industrial Experience', 'Over a decade in industrial and fabrication work behind every unit we build.'],
            ['fa-solid fa-shield-halved', 'Strong Project Handling', 'Clear timelines, regular updates and one team responsible from drawing to handover.'],
            ['fa-solid fa-users', '250+ Workforce Management', 'Experience leading large teams means we can handle big, multi-unit projects.'],
            ['fa-solid fa-screwdriver-wrench', 'Practical Engineering Knowledge', 'Structural cutting, reinforcement, insulation and ventilation done the right way.'],
            ['fa-solid fa-coins', 'Low-Cost Custom Solutions', 'Smart designs that cut construction cost without cutting quality.'],
            ['fa-regular fa-circle-check', 'Proven Completed Projects', 'Real units in use by businesses, sites and homeowners around the island.'],
        ],
        'audiences' => [
            ['', 'Construction Companies', 'Site offices, stores and labour accommodation.'],
            ['', 'Tourism & Hospitality Investors', 'Eco villas, cabanas and boutique stays.'],
            ['', 'Landowners for Tourism Projects', 'Turn idle land into income-earning villas.'],
            ['', 'Small Business Owners', 'Cafés, shops and kiosks at a low start-up cost.'],
            ['', 'Industrial & Factory Projects', 'Guard rooms, offices and utility units.'],
            ['', 'Event Organizers', 'Pop-up bars, ticket booths and VIP lounges.'],
        ],
        'steps' => [
            ['', 'Consult', 'Call or WhatsApp us with your idea, site location and budget.'],
            ['', 'Design & Quote', 'We prepare a layout and a clear, itemised quotation.'],
            ['', 'Fabricate', 'Your unit is cut, reinforced, insulated and finished in our workshop.'],
            ['', 'Deliver & Install', 'We transport, crane-lift and set it up on your site, ready to use.'],
        ],
        'benefits' => [
            ['fa-regular fa-clock', 'Faster', 'Most units are built in our workshop while your site is prepared, so they’re ready much sooner than a conventional build.'],
            ['fa-solid fa-coins', 'Lower Cost', 'Less masonry, less labour on site and fewer delays mean real savings on your project.'],
            ['fa-solid fa-truck', 'Relocatable', 'Move your office, café or cabin to a new site when your project or business changes.'],
            ['fa-solid fa-leaf', 'Eco-Friendly', 'Upcycling containers reduces waste and the need for new building materials.'],
        ],
        'applications' => [
            ['fa-solid fa-briefcase', 'Offices', 'Corporate, sales and site offices with A/C provision and modern finishes.'],
            ['fa-solid fa-mug-hot', 'Cafés & Restaurants', 'Serving hatches, counters, plumbing and rooftop seating.'],
            ['fa-solid fa-house', 'Container Homes', 'One- or two-bedroom homes with kitchen and bathroom.'],
            ['fa-solid fa-helmet-safety', 'Site Offices', 'Durable, relocatable units for construction projects.'],
            ['fa-solid fa-store', 'Shops & Kiosks', 'Retail pods, mobile shops and pop-up stores.'],
            ['fa-solid fa-umbrella-beach', 'Tourism Villas', 'Eco cabanas and boutique stays with decks and glass fronts.'],
        ],
        'faqs' => [
            ['', 'How long does it take to build a container unit?', 'Most standard models take about 2–4 weeks from confirmed order, depending on size, finishes and workshop schedule. Custom and multi-unit projects are planned with you individually.'],
            ['', 'Do container buildings get too hot?', 'Not when they are built correctly. We insulate walls and ceilings, add ventilation and can provide A/C provision, roof shading and reflective paint to keep interiors comfortable in Sri Lanka’s climate.'],
            ['', 'Do you deliver outside Colombo and Gampaha?', 'Yes. We deliver island-wide and provide crane handling and site installation support. Transport cost depends on distance and site access.'],
            ['', 'Can I rent instead of buying?', 'Yes. Office containers are available for rent — ideal for construction projects and short-term needs. Converted units are also available for sale.'],
            ['', 'What foundation do I need?', 'Usually a simple level base such as concrete pads or plinths is enough. We will advise you on what suits your land before delivery.'],
            ['', 'Can you customise the standard models?', 'Absolutely. Every model can be changed — size, layout, windows, colours, washrooms, kitchen, electrical and plumbing.'],
            ['', 'Do I need approval from the local council?', 'Requirements vary by area and use. For permanent homes or commercial buildings, check with your local authority. We can provide drawings to support your application.'],
            ['', 'How do I get a price?', 'Use our Request a Quote form, call or WhatsApp 077 274 4742. Share the model, location and any special needs, and we will send an itemised quotation.'],
        ],
    ];
    foreach ($blocks as $grp => $list)
        foreach ($list as $n => $b)
            $ins('blocks', ['grp' => $grp, 'icon' => $b[0], 'title' => $b[1], 'text' => $b[2], 'value' => $b[3] ?? '', 'suffix' => $b[4] ?? '', 'sort' => $n + 1]);

    // Home page hero slides
    foreach (default_slides() as $n => $sl)
        $ins('blocks', ['grp' => 'slides', 'image' => $sl[0], 'title' => $sl[1], 'text' => $sl[2], 'sort' => $n + 1]);

    // Work categories & sample projects
    $cats = [];
    foreach (['Homes & Villas', 'Cafés & Shops', 'Offices', 'Site & Industrial'] as $n => $c)
        $cats[$c] = $ins('categories', ['name' => $c, 'slug' => slugify($c), 'sort' => $n + 1]);

    $projects = [
        ['Container Café', 'Cafés & Shops', 'Two-level café with rooftop pergola', ['assets/img/container-cafe.jpg']],
        ['Colourful Villa Concept', 'Homes & Villas', 'Stacked 2-storey container home', ['assets/img/stack-colour.jpg']],
        ['40ft Container Home', 'Homes & Villas', 'Black finish with timber deck', ['assets/img/container-home-black.jpg']],
        ['Multi-storey Office', 'Offices', 'Stacked modular building', ['assets/img/multi-storey.jpg']],
        ['Garden Container Home', 'Homes & Villas', 'Spiral stair & roof access', ['assets/img/green-home.jpg']],
        ['Garden Units', 'Cafés & Shops', 'Leisure & tourism cabins', ['assets/img/garden-units.jpg']],
        ['Container Sourcing', 'Site & Industrial', '', ['assets/img/container-yard.jpg']],
    ];
    foreach ($projects as $n => $p) {
        $pid = $ins('projects', ['category_id' => $cats[$p[1]], 'title' => $p[0], 'description' => $p[2], 'sort' => $n + 1]);
        foreach ($p[3] as $k => $img) $ins('project_media', ['project_id' => $pid, 'type' => 'image', 'path' => $img, 'sort' => $k + 1]);
    }
}

function default_slides() {
    return [
        ['assets/img/stack-colour.jpg', 'Two-storey container villa', 'Stacked design with full glass frontage'],
        ['assets/img/container-cafe.jpg', 'Container café', 'Two levels with a rooftop pergola'],
        ['assets/img/container-home-black.jpg', '40ft container home', 'Black finish with timber deck'],
        ['assets/img/multi-storey.jpg', 'Multi-storey office', 'Stacked modular building'],
        ['assets/img/green-home.jpg', 'Garden container home', 'Spiral stair and roof access'],
    ];
}
