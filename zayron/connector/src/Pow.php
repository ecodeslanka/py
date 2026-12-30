<?php
namespace Zayron;

final class Pow
{
    /** Server side of pow.js. $bits is at most 32. */
    public static function valid(string $challenge, string $n, int $bits): bool
    {
        return preg_match('/^\d{1,12}$/', $n) === 1
            && (unpack('N', hash('sha256', "$challenge:$n", true))[1] >> (32 - $bits)) === 0;
    }
}
