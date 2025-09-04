<?php
namespace App;

class Crypto {
    public static function key(): string {
        $raw = DB::env('SECRET_KEY', '');
        if ($raw === '') return '';
        if (strlen($raw) === 64 && ctype_xdigit($raw)) return hex2bin($raw);
        $b64 = base64_decode($raw, true);
        if ($b64 !== false && strlen($b64) === SODIUM_CRYPTO_SECRETBOX_KEYBYTES) return $b64;
        return $raw; // assume raw if length is correct
    }
    public static function canUse(): bool {
        return function_exists('sodium_crypto_secretbox') && self::key() !== '';
    }
    public static function encrypt(?string $plaintext): ?string {
        if (!$plaintext || !self::canUse()) return $plaintext;
        $key = self::key();
        $nonce = random_bytes(SODIUM_CRYPTO_SECRETBOX_NONCEBYTES);
        $cipher = sodium_crypto_secretbox($plaintext, $nonce, $key);
        return base64_encode($nonce . $cipher);
    }
    public static function decrypt(?string $blob): ?string {
        if (!$blob || !self::canUse()) return $blob;
        $key = self::key();
        $raw = base64_decode($blob, true);
        if ($raw === false) return null;
        $nonce = substr($raw, 0, SODIUM_CRYPTO_SECRETBOX_NONCEBYTES);
        $cipher = substr($raw, SODIUM_CRYPTO_SECRETBOX_NONCEBYTES);
        $plain = sodium_crypto_secretbox_open($cipher, $nonce, $key);
        return $plain === false ? null : $plain;
    }
}
