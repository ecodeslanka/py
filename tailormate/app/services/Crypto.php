<?php
declare(strict_types=1);

/** Symmetric encryption for stored secrets (e.g. SMS provider passwords). */
final class Crypto
{
    private static function key(): string
    {
        $raw = base64_decode((string)config('app_key', ''), true);
        if (!$raw || strlen($raw) < 32) {
            throw new RuntimeException('Application key is missing. Re-run the installer or set app_key in config.');
        }
        return substr(hash('sha256', $raw, true), 0, SODIUM_CRYPTO_SECRETBOX_KEYBYTES);
    }

    public static function encrypt(string $plain): string
    {
        $nonce = random_bytes(SODIUM_CRYPTO_SECRETBOX_NONCEBYTES);
        return base64_encode($nonce . sodium_crypto_secretbox($plain, $nonce, self::key()));
    }

    public static function decrypt(?string $cipher): string
    {
        if (!$cipher) {
            return '';
        }
        $raw = base64_decode($cipher, true);
        if ($raw === false || strlen($raw) <= SODIUM_CRYPTO_SECRETBOX_NONCEBYTES) {
            return '';
        }
        $nonce = substr($raw, 0, SODIUM_CRYPTO_SECRETBOX_NONCEBYTES);
        $plain = sodium_crypto_secretbox_open(substr($raw, SODIUM_CRYPTO_SECRETBOX_NONCEBYTES), $nonce, self::key());
        return $plain === false ? '' : $plain;
    }
}
