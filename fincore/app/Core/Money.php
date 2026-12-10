<?php
declare(strict_types=1);

namespace App\Core;

/**
 * Decimal-safe money handling.
 *
 * Money is converted from DECIMAL strings to integer cents and all arithmetic is
 * done on integers, then converted back to "1234.56" strings for storage.
 * Binary floating point is never used to hold stored money values.
 *
 * Rounding rule (central): half-up to the nearest cent.
 */
final class Money
{
    /** "1,234.5" | "1234.56" | int -> cents (int). */
    public static function toCents($value): int
    {
        if ($value === null || $value === '') {
            return 0;
        }
        if (is_int($value)) {
            return $value * 100;
        }
        $s = str_replace([',', ' '], '', (string)$value);
        if (!preg_match('/^(-)?(\d*)(?:\.(\d*))?$/', $s, $m)) {
            throw new \InvalidArgumentException('Invalid money value: ' . $value);
        }
        $neg = $m[1] === '-';
        $int = $m[2] === '' ? '0' : $m[2];
        $frac = $m[3] ?? '';
        $frac3 = str_pad(substr($frac, 0, 3), 3, '0');
        $cents = (int)$int * 100 + intdiv((int)$frac3, 10);
        if ((int)$frac3 % 10 >= 5) {
            $cents += 1; // half-up on the third decimal
        }
        return $neg ? -$cents : $cents;
    }

    /** cents (int) -> "1234.56" */
    public static function fromCents(int $cents): string
    {
        $neg = $cents < 0;
        $abs = abs($cents);
        return ($neg ? '-' : '') . intdiv($abs, 100) . '.' . str_pad((string)($abs % 100), 2, '0', STR_PAD_LEFT);
    }

    public static function format($value): string
    {
        $c = is_int($value) ? $value : self::toCents($value);
        $neg = $c < 0;
        $abs = abs($c);
        return ($neg ? '-' : '') . number_format(intdiv($abs, 100)) . '.' . str_pad((string)($abs % 100), 2, '0', STR_PAD_LEFT);
    }

    /** Integer division rounded half-up (for non-negative numerator/denominator). */
    public static function divRound(int $num, int $den): int
    {
        if ($den === 0) {
            throw new \DivisionByZeroError();
        }
        $neg = ($num < 0) !== ($den < 0);
        $num = abs($num);
        $den = abs($den);
        $q = intdiv($num, $den);
        if (($num % $den) * 2 >= $den) {
            $q++;
        }
        return $neg ? -$q : $q;
    }

    /**
     * A percentage rate such as "24.5000" -> integer micro-percent (24.5 => 24500000)
     * so rate math stays integer: amount * rate_micro / 100_000_000.
     */
    public static function rateMicro($rate): int
    {
        $s = (string)$rate;
        if (!preg_match('/^(\d*)(?:\.(\d*))?$/', $s, $m)) {
            throw new \InvalidArgumentException('Invalid rate: ' . $rate);
        }
        $frac = str_pad(substr($m[2] ?? '', 0, 6), 6, '0');
        return (int)($m[1] === '' ? '0' : $m[1]) * 1000000 + (int)$frac;
    }

    /** amount(cents) * percent -> cents, rounded half-up. */
    public static function percentOf(int $cents, $rate): int
    {
        return self::divRound($cents * self::rateMicro($rate), 100000000);
    }
}
