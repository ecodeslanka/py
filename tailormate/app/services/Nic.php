<?php
declare(strict_types=1);

/** Sri Lankan NIC and mobile number helpers. */
final class Nic
{
    /** Returns ['year'=>int,'days'=>int,'gender'=>'M'|'F'] or null when invalid. */
    public static function parse(string $nic): ?array
    {
        $nic = strtoupper(trim($nic));
        if (preg_match('/^(\d{2})(\d{3})\d{4}[VX]$/', $nic, $m)) {
            $year = 1900 + (int)$m[1];
            $days = (int)$m[2];
        } elseif (preg_match('/^(\d{4})(\d{3})\d{5}$/', $nic, $m)) {
            $year = (int)$m[1];
            $days = (int)$m[2];
        } else {
            return null;
        }
        $gender = 'M';
        if ($days > 500) {
            $gender = 'F';
            $days -= 500;
        }
        if ($days < 1 || $days > 366 || $year < 1900 || $year > (int)date('Y')) {
            return null;
        }
        return ['year' => $year, 'days' => $days, 'gender' => $gender];
    }

    public static function valid(string $nic): bool
    {
        return self::parse($nic) !== null;
    }

    /** Birthday (Y-m-d). NIC day numbers always assume a 29-day February. */
    public static function birthday(string $nic): ?string
    {
        $p = self::parse($nic);
        if (!$p) {
            return null;
        }
        $months = [31, 29, 31, 30, 31, 30, 31, 31, 30, 31, 30, 31];
        $d = $p['days'];
        foreach ($months as $i => $len) {
            if ($d <= $len) {
                if ($i === 1 && $d === 29 && !checkdate(2, 29, $p['year'])) {
                    return null;
                }
                return sprintf('%04d-%02d-%02d', $p['year'], $i + 1, $d);
            }
            $d -= $len;
        }
        return null;
    }

    public static function validMobile(string $mobile): bool
    {
        return self::normalizeMobile($mobile) !== null;
    }

    /** Normalise a Sri Lankan mobile to 94XXXXXXXXX; returns null if invalid. */
    public static function normalizeMobile(string $mobile): ?string
    {
        $digits = preg_replace('/\D+/', '', $mobile);
        if (preg_match('/^0(7\d{8})$/', $digits, $m)) {
            return '94' . $m[1];
        }
        if (preg_match('/^94(7\d{8})$/', $digits, $m)) {
            return '94' . $m[1];
        }
        if (preg_match('/^(7\d{8})$/', $digits, $m)) {
            return '94' . $m[1];
        }
        return null;
    }
}
