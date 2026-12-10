<?php
declare(strict_types=1);

namespace App\Core;

/**
 * Sri Lankan NIC validation.
 *  - Old format: 9 digits + V/X  (e.g. 853400937V)  -> born 1900s
 *  - New format: 12 digits        (e.g. 198534000937)
 * Day-of-year > 500 indicates female. Validation never replaces manual identity verification.
 */
final class Nic
{
    public static function normalize(string $nic): string
    {
        return strtoupper(preg_replace('/\s+/', '', $nic));
    }

    /** Returns null if invalid, otherwise ['dob'=>Y-m-d, 'gender'=>male|female, 'format'=>old|new]. */
    public static function parse(string $nic): ?array
    {
        $nic = self::normalize($nic);
        if (preg_match('/^(\d{2})(\d{3})(\d{4})[VX]$/', $nic, $m)) {
            $year = 1900 + (int)$m[1];
            $days = (int)$m[2];
            $format = 'old';
        } elseif (preg_match('/^(\d{4})(\d{3})(\d{5})$/', $nic, $m)) {
            $year = (int)$m[1];
            $days = (int)$m[2];
            $format = 'new';
            if ($year < 1900 || $year > (int)date('Y')) {
                return null;
            }
        } else {
            return null;
        }
        $gender = 'male';
        if ($days > 500) {
            $gender = 'female';
            $days -= 500;
        }
        if ($days < 1 || $days > 366) {
            return null;
        }
        // The NIC day count treats every year as a leap year (Feb has 29 days).
        $dt = \DateTime::createFromFormat('Y-m-d', '2000-01-01');
        $dt->modify('+' . ($days - 1) . ' days');
        $month = (int)$dt->format('m');
        $day = (int)$dt->format('d');
        if (!checkdate($month, $day, $year)) {
            // Feb 29 in a non-leap year: still a valid NIC encoding, map to Feb 28.
            $day = 28;
        }
        return ['dob' => sprintf('%04d-%02d-%02d', $year, $month, $day), 'gender' => $gender, 'format' => $format];
    }

    public static function isValid(string $nic): bool
    {
        return self::parse($nic) !== null;
    }
}
