<?php
declare(strict_types=1);

namespace App\Services;

/**
 * Sri Lankan name helpers.
 *   "Herath Mudiyanselage Nimal Kumara Perera" -> name with initials "H.M.N.K. Perera", preferred name "Nimal"
 *   "Fathima Rifka Marikkar"                   -> "F.R. Marikkar", "Fathima"
 * The same rules run in the browser (customers/form.php) so the boxes fill as the full name is typed.
 */
final class NameService
{
    private const TITLES = ['mr', 'mrs', 'miss', 'ms', 'dr', 'rev', 'prof', 'mst', 'master'];

    /** @return string[] */
    private static function words(string $full): array
    {
        $w = preg_split('/[\s,]+/u', trim($full), -1, PREG_SPLIT_NO_EMPTY) ?: [];
        while ($w && in_array(strtolower(rtrim($w[0], '.')), self::TITLES, true)) {
            array_shift($w);
        }
        return $w;
    }

    /** First letter with its vowel signs (Sinhala and Tamil letters are more than one character). */
    private static function first(string $w): string
    {
        return preg_match('/^\X/u', $w, $m) ? mb_strtoupper($m[0]) : mb_strtoupper(mb_substr($w, 0, 1));
    }

    private static function cap(string $w): string
    {
        return mb_strtoupper(mb_substr($w, 0, 1)) . mb_substr($w, 1);
    }

    /** "Ge" names (family names ending in -ge, e.g. Mudiyanselage, Arachchige, or ගේ in Sinhala). */
    private static function isGeName(string $w): bool
    {
        return mb_strlen($w) > 3 && (preg_match('/ge$/iu', $w) || preg_match('/ගේ$/u', $w));
    }

    public static function withInitials(string $full): string
    {
        $w = self::words($full);
        if (!$w) {
            return '';
        }
        $last = self::cap(array_pop($w));
        $ini = implode('', array_map(fn($x) => self::first($x) . '.', $w));
        return mb_substr(trim($ini . ' ' . $last), 0, 50);
    }

    public static function preferred(string $full): string
    {
        $w = self::words($full);
        // Skip the family part: everything up to the last "-ge" name (Herath Mudiyanselage Nimal -> Nimal).
        $start = 0;
        foreach ($w as $i => $x) {
            if (self::isGeName($x)) {
                $start = $i + 1;
            }
        }
        $pick = $w[$start] ?? ($w[0] ?? '');
        return mb_substr(self::cap($pick), 0, 100);
    }
}
