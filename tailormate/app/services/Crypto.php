<?php
declare(strict_types=1);

/**
 * Symmetric encryption for stored secrets (e.g. SMS provider passwords).
 * Uses libsodium when the server has it, otherwise OpenSSL AES-256-GCM.
 * Values encrypted with OpenSSL carry the prefix "o1:"; values without a prefix are sodium.
 */
final class Crypto
{
    public static function available(): bool
    {
        return function_exists('sodium_crypto_secretbox')
            || (function_exists('openssl_encrypt') && in_array('aes-256-gcm', openssl_get_cipher_methods(), true));
    }

    private static function key(): string
    {
        $raw = base64_decode((string)config('app_key', ''), true);
        if (!$raw || strlen($raw) < 32) {
            throw new RuntimeException('Application key is missing. Re-run the installer or set app_key in config.');
        }
        return hash('sha256', $raw, true); // 32 bytes
    }

    public static function encrypt(string $plain): string
    {
        if (function_exists('sodium_crypto_secretbox')) {
            $nonce = random_bytes(SODIUM_CRYPTO_SECRETBOX_NONCEBYTES);
            return base64_encode($nonce . sodium_crypto_secretbox($plain, $nonce, self::key()));
        }
        if (!self::available()) {
            throw new DomainException('This server has neither the PHP sodium nor the openssl extension, so secrets cannot be stored. Ask your host to enable one of them.');
        }
        $iv = random_bytes(12);
        $tag = '';
        $cipher = openssl_encrypt($plain, 'aes-256-gcm', self::key(), OPENSSL_RAW_DATA, $iv, $tag);
        return 'o1:' . base64_encode($iv . $tag . $cipher);
    }

    public static function decrypt(?string $cipher): string
    {
        if (!$cipher) {
            return '';
        }
        if (str_starts_with($cipher, 'o1:')) {
            $raw = base64_decode(substr($cipher, 3), true);
            if ($raw === false || strlen($raw) < 28 || !function_exists('openssl_decrypt')) {
                return '';
            }
            $plain = openssl_decrypt(substr($raw, 28), 'aes-256-gcm', self::key(), OPENSSL_RAW_DATA, substr($raw, 0, 12), substr($raw, 12, 16));
            return $plain === false ? '' : $plain;
        }
        if (!function_exists('sodium_crypto_secretbox_open')) {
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
