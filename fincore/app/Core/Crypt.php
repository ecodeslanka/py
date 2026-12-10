<?php
declare(strict_types=1);

namespace App\Core;

/**
 * Encrypts secrets kept in the database (for example storage keys and API tokens).
 * The key lives in storage/keys/secret.key, outside the web root and outside the database,
 * so a copy of the database alone does not reveal the secrets.
 */
final class Crypt
{
    private const PREFIX = 'enc1:';

    public static function encrypt(string $plain): string
    {
        if ($plain === '') {
            return '';
        }
        $nonce = random_bytes(SODIUM_CRYPTO_SECRETBOX_NONCEBYTES);
        return self::PREFIX . base64_encode($nonce . sodium_crypto_secretbox($plain, $nonce, self::key()));
    }

    /** Returns '' when the value cannot be read (for example the key file was replaced). */
    public static function decrypt(?string $stored): string
    {
        if ($stored === null || $stored === '') {
            return '';
        }
        if (!str_starts_with($stored, self::PREFIX)) {
            return $stored; // saved before encryption was used
        }
        $raw = base64_decode(substr($stored, strlen(self::PREFIX)), true);
        if ($raw === false || strlen($raw) <= SODIUM_CRYPTO_SECRETBOX_NONCEBYTES) {
            return '';
        }
        $plain = sodium_crypto_secretbox_open(substr($raw, SODIUM_CRYPTO_SECRETBOX_NONCEBYTES), substr($raw, 0, SODIUM_CRYPTO_SECRETBOX_NONCEBYTES), self::key());
        return $plain === false ? '' : $plain;
    }

    private static function key(): string
    {
        static $key = null;
        if ($key !== null) {
            return $key;
        }
        $dir = config('storage_path') . '/keys';
        $file = $dir . '/secret.key';
        if (!is_file($file)) {
            if (!is_dir($dir) && !mkdir($dir, 0700, true) && !is_dir($dir)) {
                throw new \RuntimeException('storage/keys is not writable.');
            }
            $new = random_bytes(SODIUM_CRYPTO_SECRETBOX_KEYBYTES);
            if (file_put_contents($file, base64_encode($new), LOCK_EX) === false) {
                throw new \RuntimeException('Cannot write storage/keys/secret.key.');
            }
            @chmod($file, 0600);
        }
        $key = base64_decode(trim((string)file_get_contents($file)), true);
        if ($key === false || strlen($key) !== SODIUM_CRYPTO_SECRETBOX_KEYBYTES) {
            throw new \RuntimeException('storage/keys/secret.key is damaged.');
        }
        return $key;
    }
}
