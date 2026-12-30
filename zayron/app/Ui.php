<?php
namespace Zayron;

/** Small HTML building blocks shared by the pages. */
final class Ui
{
    public static function csrf(): string
    {
        return '<input type="hidden" name="csrf" value="' . h($_SESSION['csrf']) . '">';
    }

    /** A size from php.ini in bytes; "no limit" is a very large number. */
    public static function bytes(string $setting): int
    {
        $v = trim((string) ini_get($setting));
        $n = (int) $v * (['k' => 1024, 'm' => 1048576, 'g' => 1073741824][strtolower(substr($v, -1))] ?? 1);
        return $n > 0 ? $n : PHP_INT_MAX;
    }

    /** A form with a single button. */
    public static function button(string $do, string $label, array $values = [], string $class = 'small'): string
    {
        $o = '<form method="post" class="inline">' . self::csrf() . '<input type="hidden" name="do" value="' . h($do) . '">';
        foreach ($values as $k => $v) {
            $o .= '<input type="hidden" name="' . h($k) . '" value="' . h($v) . '">';
        }
        return $o . '<button class="' . h($class) . '">' . h($label) . '</button></form>';
    }

    public static function when(?int $t): string
    {
        return $t ? '<time datetime="' . gmdate('c', $t) . '">' . gmdate('Y-m-d H:i', $t) . ' UTC</time>' : L('Never', 'තවම නැත');
    }

    public static function grade(?int $score): string
    {
        return $score === null ? '–' : ($score >= 90 ? 'A' : ($score >= 75 ? 'B' : ($score >= 60 ? 'C' : ($score >= 40 ? 'D' : 'F'))));
    }

    public static function state(array $site): string
    {
        [$class, $text] = match (Sites::state($site)) {
            'active' => ['good', L('Protected', 'ආරක්ෂිතයි')],
            'monitor' => ['warn', L('Monitoring only', 'නිරීක්ෂණය පමණයි')],
            'offline' => ['warn', L('Connector not connected', 'Connector එක සම්බන්ධ නැත')],
            default => ['bad', L('Not verified', 'තහවුරු කර නැත')],
        };
        return "<span class=\"pill $class\">" . h($text) . '</span>';
    }

    public static function risk(string $r): string
    {
        [$class, $text] = match ($r) {
            'critical' => ['bad', L('Critical risk', 'අතිශය අවදානම්')], 'high' => ['bad', L('High risk', 'අවදානම ඉහළයි')],
            'medium' => ['warn', L('Medium risk', 'මධ්‍යම අවදානම')], default => ['good', L('Low risk', 'අවදානම අඩුයි')],
        };
        return "<span class=\"pill $class\">" . h($text) . '</span>';
    }

    public static function empty(string $text = ''): string
    {
        return '<p class="muted empty">' . h($text ?: L('Nothing to show yet.', 'පෙන්වීමට තවම කිසිවක් නැත.')) . '</p>';
    }

    public static function code(string $text): string
    {
        return '<div class="code"><pre>' . h($text) . '</pre><button type="button" class="small copy">' . h(L('Copy', 'Copy')) . '</button></div>';
    }

    public static function check(string $name, bool $on, string $title, string $help): string
    {
        return '<label class="switch"><input type="checkbox" name="' . h($name) . '"' . ($on ? ' checked' : '') . '><span><b>' . h($title) . '</b><small>' . h($help) . '</small></span></label>';
    }

    public static function events(array $rows): string
    {
        if (!$rows) {
            return self::empty();
        }
        $o = '<div class="scroll"><table><thead><tr><th>' . h(L('Time', 'වේලාව')) . '<th>IP<th>' . h(L('Type', 'වර්ගය')) . '<th>' . h(L('Page', 'පිටුව')) . '<th>' . h(L('Details', 'විස්තර')) . '<th>' . h(L('Result', 'ප්‍රතිඵලය')) . '<th></tr></thead><tbody>';
        foreach ($rows as $e) {
            $blocked = $e['action'] === 'block' && $e['type'] !== 'ai';
            $o .= '<tr><td class="nowrap">' . gmdate('m-d H:i', $e['created_at']) . '<td class="nowrap">' . h($e['ip']) . '<td>' . h(Protect::typeName($e['type']))
                . '<br><small>' . h($e['rule']) . '</small><td class="break">' . h($e['method'] . ' ' . $e['path']) . '<td class="break">' . h($e['detail'])
                . '<td><span class="pill ' . ($blocked ? 'good' : 'warn') . '">' . h($blocked ? L('Blocked', 'අවහිර කළා') : L('Recorded', 'සටහන් කළා')) . '</span>'
                . '<td>' . self::button('rule', L('Block IP', 'IP අවහිර'), ['ip' => $e['subject'], 'action' => 'block', 'reason' => $e['type'], 'for' => 'month'], 'small danger') . '</tr>';
        }
        return $o . '</tbody></table></div>';
    }

    /** Stacked columns: blocked traffic per day for two weeks, with a table for screen readers and keyboards. */
    public static function chart(array $siteIds): string
    {
        $names = ['attack' => L('Attacks', 'ප්‍රහාර'), 'spam' => L('Spam', 'ස්පෑම්'), 'bot' => L('Bots and floods', 'Robots සහ අධික ඉල්ලීම්')];
        $today = intdiv(time(), 86400);
        $days = array_fill_keys(range($today - 13, $today), array_fill_keys(array_keys($names), 0));
        if ($siteIds) {
            $in = implode(',', array_map('intval', $siteIds));
            foreach (App::$db->all("SELECT FLOOR(created_at / 86400) d, type, COUNT(*) n FROM {events} WHERE site_id IN ($in) AND created_at >= ? GROUP BY d, type", [($today - 13) * 86400]) as $r) {
                foreach (Protect::GROUPS as $g => $types) {
                    if (isset($days[$r['d']]) && in_array($r['type'], $types, true)) {
                        $days[$r['d']][$g] += $r['n'];
                    }
                }
            }
        }
        $max = max(1, ...array_map('array_sum', $days));
        $step = 10 ** floor(log10($max));
        $step = $max / $step > 5 ? $step * 2 : ($max / $step > 2 ? $step : max(1, $step / 2));
        $top = ceil($max / $step) * $step;
        [$w, $ht, $l, $b] = [720, 220, 44, 24];
        $y = fn ($v) => 10 + ($ht - $b - 10) * (1 - $v / $top);
        $svg = '';
        for ($v = 0; $v <= $top; $v += $step) {
            $svg .= sprintf('<line class="grid" x1="%d" x2="%d" y1="%.1f" y2="%.1f"/>', $l, $w, $y($v), $y($v));
            $svg .= sprintf('<text x="%d" y="%.1f" text-anchor="end">%s</text>', $l - 8, $y($v) + 4, number_format($v));
        }
        $band = ($w - $l) / 14;
        $i = 0;
        $table = '';
        foreach ($days as $d => $v) {
            $date = gmdate('M j', $d * 86400);
            $x = $l + $band * $i + ($band - 22) / 2;
            $tip = $date;
            $sum = 0;
            $cells = '';
            $last = array_key_last(array_filter($v)) ?? '';
            $col = '';
            foreach ($v as $g => $n) {
                $tip .= "\n$names[$g]: $n";
                $cells .= "<td>$n";
                if ($n) {
                    $y1 = $y($sum + $n);
                    $h = max(1.5, $y($sum) - $y1 - ($sum ? 2 : 0));
                    $col .= self::bar($g, $x, $y1, 22, $h, $g === $last ? min(4, $h) : 0);
                    $sum += $n;
                }
            }
            $svg .= "<g>$col" . sprintf('<rect class="hit" x="%.1f" y="0" width="%.1f" height="%d" tabindex="0" data-tip="%s"/></g>', $l + $band * $i, $band, $ht - $b, h($tip));
            if ($i % 2 === 1) {
                $svg .= sprintf('<text x="%.1f" y="%d" text-anchor="middle">%s</text>', $x + 11, $ht - 6, $date);
            }
            $table .= "<tr><td>$date$cells</tr>";
            $i++;
        }
        $legend = '';
        foreach ($names as $g => $n) {
            $legend .= "<span><i class=\"s-$g\"></i>" . h($n) . '</span>';
        }
        return '<figure class="chart"><figcaption><b>' . h(L('Threats per day, last 14 days', 'දිනකට තර්ජන, පසුගිය දින 14')) . "</b><span class=\"legend\">$legend</span></figcaption>"
            . "<div class=\"plot\"><svg viewBox=\"0 0 $w $ht\" role=\"img\" aria-label=\"" . h(L('Threats per day', 'දිනකට තර්ජන')) . "\">$svg</svg><div class=\"tip\" hidden></div></div>"
            . '<details><summary>' . h(L('Show as table', 'වගුවක් ලෙස')) . '</summary><div class="scroll"><table><thead><tr><th>' . h(L('Day', 'දිනය')) . '<th>' . implode('<th>', array_map('Zayron\h', $names)) . "</tr></thead><tbody>$table</tbody></table></div></details></figure>";
    }

    private static function bar(string $g, float $x, float $y, float $w, float $h, float $r): string
    {
        return sprintf('<path class="s-%s" d="M%.1f %.1fV%.1fQ%.1f %.1f %.1f %.1fH%.1fQ%.1f %.1f %.1f %.1fV%.1fZ"/>',
            $g, $x, $y + $h, $y + $r, $x, $y, $x + $r, $y, $x + $w - $r, $x + $w, $y, $x + $w, $y + $r, $y + $h);
    }
}
