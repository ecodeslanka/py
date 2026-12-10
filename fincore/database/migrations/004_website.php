<?php
/**
 * v1.4.0 - public product website inside FINCORE (public/site/), managed by the platform admin:
 * links, contact details, notices and screenshots.
 */
use App\Core\DB;
use App\Core\Settings;

return function (): void {
    $pdo = DB::pdo();

    $pdo->exec("CREATE TABLE IF NOT EXISTS site_shots (
      id INT UNSIGNED AUTO_INCREMENT PRIMARY KEY,
      code VARCHAR(40) NULL,
      file VARCHAR(120) NOT NULL COMMENT 'img/<name> = bundled with the site, up/<name> = uploaded (storage/site)',
      kind ENUM('desktop','phone') NOT NULL DEFAULT 'desktop',
      caption_en VARCHAR(160) NOT NULL,
      caption_si VARCHAR(160) NULL,
      caption_ta VARCHAR(160) NULL,
      in_gallery TINYINT(1) NOT NULL DEFAULT 1,
      sort INT NOT NULL DEFAULT 0,
      active TINYINT(1) NOT NULL DEFAULT 1,
      updated_at DATETIME NOT NULL DEFAULT CURRENT_TIMESTAMP ON UPDATE CURRENT_TIMESTAMP,
      UNIQUE KEY uq_site_shot_code (code)
    ) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4");

    $pdo->exec("CREATE TABLE IF NOT EXISTS site_notices (
      id INT UNSIGNED AUTO_INCREMENT PRIMARY KEY,
      kind ENUM('news','update','offer','important') NOT NULL DEFAULT 'news',
      title_en VARCHAR(200) NOT NULL,
      title_si VARCHAR(200) NULL,
      title_ta VARCHAR(200) NULL,
      body_en TEXT NULL,
      body_si TEXT NULL,
      body_ta TEXT NULL,
      link_url VARCHAR(255) NULL,
      show_bar TINYINT(1) NOT NULL DEFAULT 0,
      start_date DATE NULL,
      end_date DATE NULL,
      active TINYINT(1) NOT NULL DEFAULT 1,
      created_at DATETIME NOT NULL DEFAULT CURRENT_TIMESTAMP
    ) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4");

    $pdo->exec("CREATE TABLE IF NOT EXISTS site_links (
      id INT UNSIGNED AUTO_INCREMENT PRIMARY KEY,
      label_en VARCHAR(80) NOT NULL,
      label_si VARCHAR(80) NULL,
      label_ta VARCHAR(80) NULL,
      url VARCHAR(255) NOT NULL,
      place ENUM('header','hero','footer') NOT NULL DEFAULT 'footer',
      new_tab TINYINT(1) NOT NULL DEFAULT 1,
      sort INT NOT NULL DEFAULT 0,
      active TINYINT(1) NOT NULL DEFAULT 1
    ) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4");

    // Screenshots that come with the site. The tour, hero and phone section use them by code;
    // the platform admin can replace any picture, change captions, hide them or add new ones.
    if (!(int)DB::value('SELECT COUNT(*) FROM site_shots')) {
        $shots = [
            ['dashboard', 'desktop', 'Dashboard', 'උපකරණ පුවරුව', 'முகப்புப் பலகை'],
            ['customer', 'desktop', 'Customer profile', 'පාරිභෝගික පැතිකඩ', 'வாடிக்கையாளர் விவரம்'],
            ['custom-loan', 'desktop', 'New loan with custom terms', 'විශේෂ කොන්දේසි සහිත නව ණය', 'சிறப்பு நிபந்தனைகளுடன் புதிய கடன்'],
            ['application', 'desktop', 'Application with checks', 'පරීක්ෂා සහිත අයදුම්පත', 'சோதனைகளுடன் விண்ணப்பம்'],
            ['loan', 'desktop', 'Loan account and schedule', 'ණය ගිණුම සහ සැලැස්ම', 'கடன் கணக்கும் அட்டவணையும்'],
            ['center', 'desktop', 'Center with groups', 'කණ්ඩායම් සහිත මධ්‍යස්ථානය', 'குழுக்களுடன் மையம்'],
            ['center-collect', 'desktop', 'Center collection', 'මධ්‍යස්ථාන එකතුව', 'மைய வசூல்'],
            ['recovery', 'desktop', 'Arrears and recovery', 'හිඟ සහ අයකර ගැනීම', 'நிலுவையும் மீட்பும்'],
            ['accounting', 'desktop', 'Profit and loss', 'ලාභ අලාභ', 'இலாப நட்டம்'],
            ['reports', 'desktop', 'Portfolio at risk report', 'අවදානම් ණය කළඹ වාර්තාව', 'ஆபத்துக் கடன் தொகுப்பு அறிக்கை'],
            ['sms', 'desktop', 'SMS log', 'SMS ලොගය', 'SMS பதிவு'],
            ['sinhala', 'desktop', 'Sinhala dashboard', 'සිංහල උපකරණ පුවරුව', 'சிங்கள முகப்புப் பலகை'],
            ['platform', 'desktop', 'Companies (platform admin)', 'සමාගම් (වේදිකා පරිපාලනය)', 'நிறுவனங்கள் (தள நிர்வாகம்)'],
            ['updates', 'desktop', 'System updates', 'පද්ධති යාවත්කාලීන', 'அமைப்புப் புதுப்பிப்புகள்'],
            ['demo-data', 'desktop', 'Demo data', 'Demo දත්ත', 'Demo தரவு'],
            ['setup-wizard', 'desktop', 'Setup wizard', 'ස්ථාපන විශාරදයා', 'நிறுவல் வழிகாட்டி'],
            ['m-field', 'phone', 'Field app: today\'s customers', 'ක්ෂේත්‍ර යෙදුම: අද පාරිභෝගිකයින්', 'களப் பயன்பாடு: இன்றைய வாடிக்கையாளர்கள்'],
            ['m-field-center', 'phone', 'Field app: choose a center', 'ක්ෂේත්‍ර යෙදුම: මධ්‍යස්ථානය තෝරන්න', 'களப் பயன்பாடு: மையத்தைத் தேர்ந்தெடுங்கள்'],
            ['m-center-modal', 'phone', 'Center collection on the phone', 'දුරකථනයෙන් මධ්‍යස්ථාන එකතුව', 'கைபேசியில் மைய வசூல்'],
            ['m-dashboard', 'phone', 'Dashboard on the phone', 'දුරකථනයේ උපකරණ පුවරුව', 'கைபேசியில் முகப்புப் பலகை'],
            ['m-customers', 'phone', 'Customers on the phone', 'දුරකථනයේ පාරිභෝගිකයින්', 'கைபேசியில் வாடிக்கையாளர்கள்'],
        ];
        foreach ($shots as $i => [$code, $kind, $en, $si, $ta]) {
            DB::insert('site_shots', [
                'code' => $code, 'file' => 'img/' . $code . '.webp', 'kind' => $kind,
                'caption_en' => $en, 'caption_si' => $si, 'caption_ta' => $ta,
                'in_gallery' => $code === 'm-field-center' ? 0 : 1, 'sort' => ($i + 1) * 10,
            ]);
        }
    }

    if (!(int)DB::value('SELECT COUNT(*) FROM site_notices')) {
        DB::insert('site_notices', [
            'kind' => 'update',
            'title_en' => 'New in FINCORE 1.4: a website you manage from the system',
            'title_si' => 'FINCORE 1.4 හි නව: පද්ධතියෙන්ම කළමනාකරණය කරන වෙබ් අඩවිය',
            'title_ta' => 'FINCORE 1.4 இல் புதியது: அமைப்பிலிருந்தே நிர்வகிக்கும் இணையதளம்',
            'body_en' => 'The platform admin can now change this website\'s links, contact details, notices and screenshots under Website in FINCORE.',
            'body_si' => 'වේදිකා පරිපාලකට දැන් FINCORE හි Website යටතේ මෙම වෙබ් අඩවියේ සබැඳි, සම්බන්ධතා විස්තර, දැන්වීම් සහ තිර රූප වෙනස් කළ හැක.',
            'body_ta' => 'தள நிர்வாகி இப்போது FINCORE இல் Website பகுதியில் இந்த இணையதளத்தின் இணைப்புகள், தொடர்பு விவரங்கள், அறிவிப்புகள் மற்றும் திரைப்படங்களை மாற்றலாம்.',
            'show_bar' => 0,
        ]);
    }

    foreach (['site_enabled' => '1', 'site_home' => '0', 'site_show_demo' => '1', 'site_show_releases' => '1'] as $k => $v) {
        if (Settings::platform($k) === null) {
            Settings::setPlatform($k, $v);
        }
    }

    if (!DB::value("SELECT id FROM system_updates WHERE version = '1.4.0'")) {
        DB::insert('system_updates', [
            'version' => '1.4.0', 'from_version' => '1.3.0', 'title' => 'Product website inside FINCORE',
            'notes' => "- New public website at /site in English, Sinhala and Tamil, with feature details, screenshots, loan options, reports and FAQ.\n- Platform admin > Website: turn the site on or off, show it as the home page, add links and contact details, publish notices and replace screenshots.\n- The website shows the latest release notes and links straight to the FINCORE login.",
            'status' => 'release_note', 'applied_at' => date('Y-m-d H:i:s'),
        ]);
    }
};
