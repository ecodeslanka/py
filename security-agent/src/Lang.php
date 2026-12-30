<?php
namespace SecurityAgent;

final class Lang
{
    /** @var string */
    public static $lang = 'si';

    const TEXT = [
        'title' => ['ආරක්ෂක නියෝජිතයා', 'Security Agent'],
        'login' => ['ඇතුල් වන්න', 'Log in'],
        'logout' => ['ඉවත් වන්න', 'Log out'],
        'username' => ['පරිශීලක නාමය', 'Username'],
        'password' => ['මුරපදය', 'Password'],
        'login_bad' => ['පරිශීලක නාමය හෝ මුරපදය වැරදියි.', 'Wrong username or password.'],
        'login_wait' => ['උත්සාහයන් වැඩියි. විනාඩි 15කින් නැවත උත්සාහ කරන්න.', 'Too many attempts. Try again in 15 minutes.'],
        'expired' => ['පිටුව කල් ඉකුත් වී ඇත. නැවත උත්සාහ කරන්න.', 'The page expired. Please try again.'],
        'home' => ['මුල් පිටුව', 'Overview'],
        'events' => ['ප්‍රහාර සහ ස්පෑම්', 'Attacks and spam'],
        'ips' => ['IP කළමනාකරණය', 'IP management'],
        'files' => ['ගොනු සහ වයිරස්', 'Files and viruses'],
        'events_24h' => ['පැය 24 තුළ සිදුවීම්', 'Events in 24 hours'],
        'spam_24h' => ['පැය 24 තුළ ස්පෑම්', 'Spam in 24 hours'],
        'blocked_ips' => ['අවහිර කළ IP', 'Blocked IPs'],
        'open_findings' => ['පරීක්ෂා කළ යුතු ගොනු', 'Files to review'],
        'mode_block' => ['ප්‍රහාර අවහිර කිරීම ක්‍රියාත්මකයි.', 'Attacks are being blocked.'],
        'mode_monitor' => ['නිරීක්ෂණ පමණයි: ප්‍රහාර සටහන් වන නමුත් අවහිර නොවේ. config.php හි mode එක block කරන්න.', 'Monitoring only: attacks are recorded but not blocked. Set mode to block in config.php.'],
        'not_attached' => ['පසුගිය පැය 24 තුළ agent එකට කිසිදු ඉල්ලීමක් ලැබී නැත. agent.php ඔබේ වෙබ් අඩවියට එකතු කර ඇත්දැයි බලන්න.', 'The agent saw no requests in the last 24 hours. Check that agent.php is included in your site.'],
        'no_scan' => ['පසුගිය දින 2 තුළ ගොනු පරීක්ෂාවක් කර නැත. cron.php සකසන්න.', 'No file scan in the last 2 days. Set up cron.php.'],
        'delete_install' => ['install.php ගොනුව මකා දමන්න.', 'Delete install.php.'],
        'proxy' => ['ඔබේ site එක proxy එකක් පිටුපස ඇති බව පෙනේ. trusted_proxies සකසන්න, නැතහොත් සැමගේ IP එක එකම ලෙස පෙනේ.', 'Your site seems to be behind a proxy. Set trusted_proxies, or all visitors will look like one IP.'],
        'top_ips' => ['වැඩිම ප්‍රහාර එල්ල කළ IP (දින 7)', 'Top attacking IPs (7 days)'],
        'latest' => ['අලුත්ම සිදුවීම්', 'Latest events'],
        'time' => ['වේලාව', 'Time'], 'type' => ['වර්ගය', 'Type'], 'detail' => ['විස්තර', 'Details'],
        'path' => ['ලිපිනය', 'Path'], 'action' => ['ක්‍රියාව', 'Action'], 'count' => ['ගණන', 'Count'],
        'reason' => ['හේතුව', 'Reason'], 'until' => ['කල් ඉකුත් වන්නේ', 'Until'], 'hits' => ['නැවැත්වූ වාර', 'Stopped'],
        'rule' => ['රීතිය', 'Rule'], 'forever' => ['සදහටම', 'Forever'], 'file' => ['ගොනුව', 'File'],
        'nothing' => ['පෙන්වීමට කිසිවක් නැත.', 'Nothing to show.'],
        'block' => ['අවහිර කරන්න', 'Block'], 'allow' => ['ඉඩ දෙන්න', 'Allow'],
        'monitor' => ['සටහන් කළා', 'Recorded'], 'blocked' => ['අවහිර කළා', 'Blocked'],
        'remove' => ['ඉවත් කරන්න', 'Remove'], 'add_rule' => ['IP එකක් එකතු කරන්න', 'Add an IP'],
        'ip_label' => ['IP හෝ පරාසය (උදා: 203.0.113.5 හෝ 203.0.113.0/24)', 'IP or range (e.g. 203.0.113.5 or 203.0.113.0/24)'],
        'duration' => ['කාලය', 'Duration'], 'hour' => ['පැය 1', '1 hour'], 'day' => ['දින 1', '1 day'], 'month' => ['දින 30', '30 days'],
        'all' => ['සියල්ල', 'All'], 'filter' => ['පෙරන්න', 'Filter'],
        'next' => ['පැරණි ඒවා', 'Older'], 'newest' => ['අලුත්ම ඒවා', 'Newest'],
        'scan_now' => ['දැන් පරීක්ෂා කරන්න', 'Scan now'], 'last_scan' => ['අවසන් පරීක්ෂාව', 'Last scan'],
        'never' => ['තවම නැත', 'Never'],
        'scan_done' => ['පරීක්ෂාව අවසන්. ගොනු: %d, අලුත් දේ: %d', 'Scan finished. Files: %d, new findings: %d'],
        'scan_failed' => ['පරීක්ෂාව අසාර්ථකයි. PHP error log බලන්න.', 'The scan failed. See the PHP error log.'],
        'accept' => ['ආරක්ෂිතයි', 'Safe'], 'quarantine' => ['හුදකලා කරන්න', 'Quarantine'], 'restore' => ['නැවත තබන්න', 'Restore'],
        'quarantine_help' => ['හුදකලා කිරීමෙන් ගොනුව site එකෙන් ඉවත් වේ. එය ඔබේ site එකේ අවශ්‍ය ගොනුවක් නම් site එක නවතින්න පුළුවන්. "නැවත තබන්න" මගින් ආපසු ගත හැක.', 'Quarantine moves the file out of the site. If your site needs that file it may stop working. Restore puts it back.'],
        'quarantined' => ['හුදකලා කළ ගොනු', 'Quarantined files'],
        'ok' => ['සාර්ථකයි.', 'Done.'],
        'failed' => ['කළ නොහැකි විය. ගොනුව වෙනස් වී හෝ අවසර නොමැති විය හැක.', 'It did not work. The file may have changed or permissions are missing.'],
        'bad_ip' => ['IP ලිපිනය වැරදියි.', 'That is not a valid IP address.'],
        'too_wide' => ['පරාසය විශාල වැඩියි.', 'That range is too wide.'],
        'own_ip' => ['එය ඔබේම IP එකයි. අවහිර කළේ නැත.', 'That is your own IP. It was not blocked.'],
        't_sqli' => ['SQL injection', 'SQL injection'], 't_xss' => ['XSS (script)', 'XSS (script)'],
        't_traversal' => ['ගොනු වෙත අනවසර ප්‍රවේශය', 'File access'], 't_command' => ['විධාන ප්‍රහාරය', 'Command injection'],
        't_code' => ['කේත ප්‍රහාරය', 'Code injection'], 't_upload' => ['භයානක ගොනුවක්', 'Dangerous upload'],
        't_scanner' => ['ප්‍රහාරක මෙවලමක්', 'Attack tool'], 't_probe' => ['රහස් ගොනු සෙවීම', 'Secret file probe'],
        't_login' => ['මුරපද අනුමාන කිරීම', 'Password guessing'], 't_spam' => ['ස්පෑම්', 'Spam'],
        't_rate' => ['ඉල්ලීම් වැඩියි', 'Too many requests'],
        's_high' => ['භයානකයි', 'High'], 's_medium' => ['සැක සහිතයි', 'Suspicious'], 's_info' => ['වෙනසක්', 'Change'],
    ];

    public static function t(string $k): string
    {
        return self::TEXT[$k][self::$lang === 'en' ? 1 : 0] ?? $k;
    }
}
