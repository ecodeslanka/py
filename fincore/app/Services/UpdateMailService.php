<?php
declare(strict_types=1);

namespace App\Services;

use App\Core\DB;

/**
 * The "FINCORE has been updated" email sent to the admins of every company: a designed HTML
 * email (and a plain-text copy) in the admin's own language, with the release notes as a clear
 * list, what the company needs to do, and buttons to "What's new" and the user manual.
 */
final class UpdateMailService
{
    private const L = [
        'en' => [
            'badge' => 'System update', 'hello' => 'Hello %s,', 'intro' => 'We have updated FINCORE for %s. Here is what is new and what it means for you.',
            'version' => 'Version', 'from' => 'updated from %s', 'date' => 'Updated on',
            'new' => "What's new in this update", 'todo' => 'What you need to do',
            'todo1' => 'Nothing. Your customers, loans, payments, accounts, settings and users are unchanged.',
            'todo2' => 'Your staff see the new features the next time they open FINCORE. Ask them to refresh the page if it is already open.',
            'todo3' => 'The FINCORE Field phone app updates itself the next time officers open it. Payments waiting to sync stay safe on the phone.',
            'todo4' => 'New features are also explained in the user manual (the ? button on each page).',
            'btn_new' => "See what's new", 'btn_help' => 'Open the user manual',
            'help' => 'Questions or need training on the new features? Just reply to this email or contact us.',
            'thanks' => 'Thank you for using FINCORE,', 'why' => 'You receive this email because you are a company admin of %s on FINCORE.',
            'subject' => 'FINCORE %s: %s',
        ],
        'si' => [
            'badge' => 'පද්ධති යාවත්කාලීනය', 'hello' => 'ආයුබෝවන් %s,', 'intro' => '%s සඳහා අපි FINCORE යාවත්කාලීන කළෙමු. අලුතින් ආ දේ සහ ඔබට එහි තේරුම පහතින්.',
            'version' => 'අනුවාදය', 'from' => '%s සිට යාවත්කාලීන විය', 'date' => 'යාවත්කාලීන කළ දිනය',
            'new' => 'මෙම යාවත්කාලීනයේ අලුත් දේ', 'todo' => 'ඔබ කළ යුතු දේ',
            'todo1' => 'කිසිවක් නැත. ඔබේ පාරිභෝගිකයන්, ණය, ගෙවීම්, ගිණුම්, සැකසුම් සහ පරිශීලකයන් වෙනස් නොවේ.',
            'todo2' => 'ඔබේ කාර්ය මණ්ඩලය ඊළඟ වතාවේ FINCORE විවෘත කරන විට අලුත් විශේෂාංග දකිනු ඇත. දැනටමත් විවෘතව ඇත්නම් පිටුව refresh කරන්න කියන්න.',
            'todo3' => 'FINCORE Field දුරකථන යෙදුම නිලධාරීන් ඊළඟ වතාවේ විවෘත කරන විට ස්වයංක්‍රීයව යාවත්කාලීන වේ. සමමුහුර්ත වීමට ඇති ගෙවීම් දුරකථනයේ ආරක්ෂිතව පවතී.',
            'todo4' => 'අලුත් විශේෂාංග පරිශීලක අත්පොතේද (සෑම පිටුවකම ඇති ? බොත්තම) පැහැදිලි කර ඇත.',
            'btn_new' => 'අලුත් දේ බලන්න', 'btn_help' => 'පරිශීලක අත්පොත',
            'help' => 'ප්‍රශ්න තිබේද, නැතහොත් අලුත් විශේෂාංග ගැන පුහුණුවක් අවශ්‍යද? මෙම email එකට පිළිතුරු දෙන්න හෝ අප අමතන්න.',
            'thanks' => 'FINCORE භාවිත කිරීමට ස්තූතියි,', 'why' => 'ඔබට මෙම email එක ලැබෙන්නේ ඔබ FINCORE හි %s ආයතනයේ company admin කෙනෙකු නිසාය.',
            'subject' => 'FINCORE %s: %s',
        ],
        'ta' => [
            'badge' => 'கணினி புதுப்பிப்பு', 'hello' => 'வணக்கம் %s,', 'intro' => '%s க்காக FINCORE ஐப் புதுப்பித்துள்ளோம். புதியவை என்ன, அவை உங்களுக்கு என்ன அர்த்தம் என்பது கீழே.',
            'version' => 'பதிப்பு', 'from' => '%s இலிருந்து புதுப்பிக்கப்பட்டது', 'date' => 'புதுப்பித்த நாள்',
            'new' => 'இந்தப் புதுப்பிப்பில் புதியவை', 'todo' => 'நீங்கள் செய்ய வேண்டியது',
            'todo1' => 'எதுவும் இல்லை. உங்கள் வாடிக்கையாளர்கள், கடன்கள், கொடுப்பனவுகள், கணக்குகள், அமைப்புகள், பயனர்கள் மாறாது.',
            'todo2' => 'உங்கள் பணியாளர்கள் அடுத்த முறை FINCORE ஐத் திறக்கும்போது புதிய அம்சங்களைக் காண்பார்கள். ஏற்கனவே திறந்திருந்தால் பக்கத்தை refresh செய்யச் சொல்லுங்கள்.',
            'todo3' => 'FINCORE Field தொலைபேசிச் செயலி அலுவலர்கள் அடுத்த முறை திறக்கும்போது தானாகப் புதுப்பிக்கப்படும். ஒத்திசைக்கக் காத்திருக்கும் கொடுப்பனவுகள் தொலைபேசியில் பாதுகாப்பாக இருக்கும்.',
            'todo4' => 'புதிய அம்சங்கள் பயனர் கையேட்டிலும் (ஒவ்வொரு பக்கத்திலும் உள்ள ? பொத்தான்) விளக்கப்பட்டுள்ளன.',
            'btn_new' => 'புதியவற்றைப் பார்க்க', 'btn_help' => 'பயனர் கையேடு',
            'help' => 'கேள்விகள் உள்ளதா அல்லது புதிய அம்சங்களில் பயிற்சி தேவையா? இந்த மின்னஞ்சலுக்குப் பதிலளிக்கவும் அல்லது எங்களைத் தொடர்பு கொள்ளவும்.',
            'thanks' => 'FINCORE ஐப் பயன்படுத்துவதற்கு நன்றி,', 'why' => 'FINCORE இல் %s இன் company admin என்பதால் இந்த மின்னஞ்சல் உங்களுக்கு வருகிறது.',
            'subject' => 'FINCORE %s: %s',
        ],
    ];

    /**
     * Who gets the email: active company admins with an email address in every working company;
     * for a company with no such admin, the company's own email address.
     * Returns rows of [email, name, company, tenant_id, language].
     */
    public static function recipients(): array
    {
        $out = [];
        $tenants = DB::all("SELECT id, name, email FROM tenants WHERE status IN ('trial','active','payment_pending') ORDER BY name");
        foreach ($tenants as $t) {
            $seen = [];
            $admins = DB::all("SELECT u.email, u.full_name, u.language FROM users u JOIN roles r ON r.id = u.role_id
                WHERE u.tenant_id = ? AND u.status = 'active' AND r.slug = 'company_admin' AND u.email IS NOT NULL AND u.email <> ''", [$t['id']]);
            foreach ($admins as $a) {
                $k = strtolower(trim($a['email']));
                if (!isset($seen[$k]) && filter_var($k, FILTER_VALIDATE_EMAIL)) {
                    $seen[$k] = true;
                    $out[] = ['email' => trim($a['email']), 'name' => $a['full_name'], 'company' => $t['name'], 'tenant_id' => (int)$t['id'], 'language' => $a['language'] ?: 'en'];
                }
            }
            if (!$seen && filter_var(trim((string)$t['email']), FILTER_VALIDATE_EMAIL)) {
                $out[] = ['email' => trim($t['email']), 'name' => $t['name'], 'company' => $t['name'], 'tenant_id' => (int)$t['id'], 'language' => 'en'];
            }
        }
        return $out;
    }

    /** Email the update to every recipient. Returns [sent, total, first error]. Records when and how many. */
    public static function sendAll(array $u): array
    {
        $sent = 0;
        $err = null;
        $all = self::recipients();
        foreach ($all as $r) {
            [$subject, $text, $html] = self::render($u, $r);
            [$ok, $e] = MailService::send(null, $r['email'], $subject, $text, 'system_update', $html);
            $sent += $ok ? 1 : 0;
            $err = $err ?? ($ok ? null : $e);
        }
        DB::update('system_updates', ['emailed_at' => date('Y-m-d H:i:s'), 'emailed_count' => $sent], ['id' => $u['id']]);
        return [$sent, count($all), $err];
    }

    /** Send one copy to a single address (a test before emailing every company). */
    public static function sendTest(array $u, string $email, string $name): array
    {
        [$subject, $text, $html] = self::render($u, ['email' => $email, 'name' => $name, 'company' => 'Your company', 'tenant_id' => 0, 'language' => 'en']);
        return MailService::send(null, $email, '[Test] ' . $subject, $text, 'system_update', $html);
    }

    /** "- **Title**: text" lines become list items; other lines become paragraphs. */
    public static function items(string $notes): array
    {
        $items = [];
        foreach (preg_split('/\R/', trim($notes)) as $line) {
            $line = trim($line);
            if ($line === '' || str_starts_with($line, '#')) {
                continue;
            }
            $bullet = (bool)preg_match('/^[-*•]\s+/', $line);
            $items[] = ['bullet' => $bullet, 'text' => $bullet ? preg_replace('/^[-*•]\s+/', '', $line) : $line];
        }
        return $items;
    }

    private static function inline(string $s): string
    {
        $s = htmlspecialchars($s, ENT_QUOTES, 'UTF-8');
        $s = preg_replace('/\*\*(.+?)\*\*/u', '<strong style="color:#10264B">$1</strong>', $s);
        $s = preg_replace('/(?<![*\w])\*(?!\s)(.+?)(?<!\s)\*(?![*\w])/u', '<em>$1</em>', $s);
        return preg_replace('/`(.+?)`/u', '<code style="background:#f1f5f9;padding:1px 5px;border-radius:4px;font-size:13px">$1</code>', $s);
    }

    private static function plain(string $s): string
    {
        return preg_replace(['/\*\*(.+?)\*\*/u', '/(?<![*\w])\*(?!\s)(.+?)(?<!\s)\*(?![*\w])/u', '/`(.+?)`/u'], ['$1', '$1', '$1'], $s);
    }

    /** Returns [subject, text, html]. */
    public static function render(array $u, array $r): array
    {
        $L = self::L[$r['language'] ?? 'en'] ?? self::L['en'];
        $e = fn($s) => htmlspecialchars((string)$s, ENT_QUOTES, 'UTF-8');
        $base = BillingService::systemUrl();
        $newUrl = $base . 'index.php?r=whats-new';
        $helpUrl = $base . 'index.php?r=help';
        $seller = BillingService::seller();
        $when = substr((string)($u['applied_at'] ?: date('Y-m-d')), 0, 10);
        $from = $u['from_version'] ? sprintf($L['from'], $u['from_version']) : '';
        $items = self::items((string)$u['notes']);
        $subject = sprintf($L['subject'], $u['version'], $u['title']);
        $todo = [$L['todo1'], $L['todo2'], $L['todo3'], $L['todo4']];
        $contact = array_filter([$seller['phone'], $seller['email'], $seller['web']]);

        // ---- plain text
        $t = [sprintf($L['hello'], $r['name']), '', sprintf($L['intro'], $r['company']), '',
            'FINCORE ' . $u['version'] . ' - ' . $u['title'] . ($from ? " ($from)" : ''), '', strtoupper($L['new']) . ':'];
        foreach ($items as $it) {
            $t[] = ($it['bullet'] ? '  * ' : '') . self::plain($it['text']);
        }
        $t[] = '';
        $t[] = strtoupper($L['todo']) . ':';
        foreach ($todo as $x) {
            $t[] = '  * ' . $x;
        }
        $t[] = '';
        $t[] = $L['btn_new'] . ': ' . $newUrl;
        $t[] = $L['btn_help'] . ': ' . $helpUrl;
        $t[] = '';
        $t[] = $L['help'];
        $t[] = '';
        $t[] = $L['thanks'];
        $t[] = $seller['name'] . ($contact ? ' · ' . implode(' · ', $contact) : '');

        // ---- html
        $list = '';
        foreach ($items as $it) {
            if ($it['bullet']) {
                $list .= '<tr><td style="vertical-align:top;padding:9px 10px 9px 0;width:26px"><div style="width:22px;height:22px;border-radius:50%;background:#dcfce7;color:#15803d;font-weight:800;font-size:13px;line-height:22px;text-align:center">&#10003;</div></td>'
                    . '<td style="padding:9px 0;border-bottom:1px solid #eef2f7;font-size:14px;line-height:1.55;color:#1e293b">' . self::inline($it['text']) . '</td></tr>';
            } else {
                $list .= '<tr><td colspan="2" style="padding:8px 0;font-size:14px;line-height:1.55;color:#334155">' . self::inline($it['text']) . '</td></tr>';
            }
        }
        $todoHtml = '';
        foreach ($todo as $i => $x) {
            $todoHtml .= '<tr><td style="vertical-align:top;padding:5px 10px 5px 0;width:24px;color:#1d4ed8;font-weight:800">' . ($i + 1) . '.</td><td style="padding:5px 0;font-size:14px;line-height:1.5;color:#1e3a8a">' . $e($x) . '</td></tr>';
        }
        $btn = fn($href, $label, $bg, $fg) => '<a href="' . $e($href) . '" style="display:inline-block;margin:4px 6px 4px 0;padding:11px 20px;border-radius:8px;background:' . $bg . ';color:' . $fg . ';font-weight:700;font-size:14px;text-decoration:none">' . $e($label) . '</a>';
        $html = '<!doctype html><html><head><meta charset="utf-8"><meta name="viewport" content="width=device-width,initial-scale=1"><title>' . $e($subject) . '</title></head>'
            . '<body style="margin:0;background:#eef2f7;font-family:\'Segoe UI\',Roboto,\'Noto Sans Sinhala\',\'Noto Sans Tamil\',Arial,sans-serif;color:#0f172a">'
            . '<div style="display:none;max-height:0;overflow:hidden">' . $e($u['title']) . '</div>'
            . '<div style="max-width:640px;margin:0 auto;padding:24px 12px">'
            // header
            . '<div style="background:#10264B;background:linear-gradient(135deg,#10264B 0%,#1d4ed8 100%);border-radius:16px 16px 0 0;padding:26px 26px 22px;color:#fff">'
            . '<table style="width:100%"><tr><td style="font-size:22px;font-weight:800;letter-spacing:.04em">FINCORE</td>'
            . '<td style="text-align:right"><span style="display:inline-block;padding:5px 12px;border-radius:999px;background:rgba(255,255,255,.16);font-size:12px;font-weight:700;letter-spacing:.03em">' . $e($L['badge']) . '</span></td></tr></table>'
            . '<div style="margin-top:18px;font-size:13px;color:#bfdbfe;text-transform:uppercase;letter-spacing:.08em">' . $e($L['version']) . ' ' . $e($u['version']) . '</div>'
            . '<div style="margin-top:4px;font-size:24px;line-height:1.3;font-weight:800">' . $e($u['title']) . '</div>'
            . '<div style="margin-top:8px;font-size:13px;color:#cbd5e1">' . $e($L['date']) . ' ' . $e($when) . ($from ? ' · ' . $e($from) : '') . '</div></div>'
            // body
            . '<div style="background:#fff;border-radius:0 0 16px 16px;padding:26px">'
            . '<p style="margin:0 0 10px;font-size:15px">' . $e(sprintf($L['hello'], $r['name'])) . '</p>'
            . '<p style="margin:0 0 20px;font-size:15px;line-height:1.55;color:#334155">' . $e(sprintf($L['intro'], $r['company'])) . '</p>'
            . '<div style="font-size:13px;font-weight:800;color:#10264B;text-transform:uppercase;letter-spacing:.06em;margin-bottom:6px">' . $e($L['new']) . '</div>'
            . '<table style="width:100%;border-collapse:collapse">' . $list . '</table>'
            . '<div style="margin-top:22px;padding:16px 18px;border-radius:12px;background:#eff6ff;border:1px solid #bfdbfe">'
            . '<div style="font-size:13px;font-weight:800;color:#1e3a8a;text-transform:uppercase;letter-spacing:.06em;margin-bottom:6px">' . $e($L['todo']) . '</div>'
            . '<table style="width:100%;border-collapse:collapse">' . $todoHtml . '</table></div>'
            . '<div style="margin-top:22px;text-align:center">' . $btn($newUrl, $L['btn_new'], '#1d4ed8', '#ffffff') . $btn($helpUrl, $L['btn_help'], '#eef2f7', '#10264B') . '</div>'
            . '<div style="margin-top:22px;padding:14px 16px;border-radius:12px;background:#fff7ed;border:1px solid #fed7aa;font-size:14px;color:#9a3412;line-height:1.5">' . $e($L['help'])
            . ($contact ? '<div style="margin-top:6px;font-weight:700">' . implode(' &nbsp;·&nbsp; ', array_map($e, $contact)) . '</div>' : '') . '</div>'
            . '<p style="margin:22px 0 0;font-size:14px;color:#334155">' . $e($L['thanks']) . '<br><strong style="color:#10264B">' . $e($seller['name']) . '</strong></p>'
            . '</div>'
            . '<p style="text-align:center;font-size:12px;color:#94a3b8;margin:16px 8px 0;line-height:1.5">' . $e(sprintf($L['why'], $r['company'])) . '<br>FINCORE · ' . $e($seller['web'] ?: 'www.fincore.lk') . '</p>'
            . '</div></body></html>';
        return [$subject, implode("\n", $t), $html];
    }
}
