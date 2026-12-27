<?php

namespace App\Support;

class UrlMasker
{
    /**
     * Prefix penanda URL terenkripsi di browser (contoh: /~k8F2x9...).
     */
    public const PREFIX = '/~';

    /**
     * Periksa apakah fitur enkripsi URL aktif.
     */
    public static function isEnabled(): bool
    {
        $configured = config('app.mask_urls');

        if ($configured !== null) {
            return (bool) $configured;
        }

        return ! app()->runningUnitTests();
    }

    /**
     * Tentukan apakah URI internal perlu dienkripsi pada address bar browser.
     */
    public static function shouldMask(string $uri): bool
    {
        $normalized = self::normalizeRelativeUri($uri);
        if ($normalized === null) {
            return false;
        }

        $path = (string) (parse_url($normalized, PHP_URL_PATH) ?: '/');

        if ($path === '/' || $path === '') {
            return false;
        }

        // Sudah terenkripsi
        if (str_starts_with($path, self::PREFIX)) {
            return false;
        }

        // Endpoint API (Mobile App & Public AJAX) dan healthcheck
        if (
            $path === '/api'
            || str_starts_with($path, '/api/')
            || preg_match('#^/[^/]+/api/#', $path)
            || $path === '/up'
        ) {
            return false;
        }

        // File statis & storage publik
        if (
            preg_match('#^/(build|images|storage)/#', $path)
            || in_array($path, ['/favicon.ico', '/robots.txt'], true)
        ) {
            return false;
        }

        // Stream biner dokumen KTP/KK & unduhan file CSV langsung
        if (preg_match('#^/admin/(penduduk/\d+/dokumen|pendatang/\d+/dokumen|laporan/export/)#', $path)) {
            return false;
        }

        return true;
    }

    /**
     * Enkripsi URI relatif menjadi token URL-safe deterministik terautentikasi (AES-256-CTR + HMAC-SIV).
     */
    public static function encode(string $uri): string
    {
        $normalized = self::normalizeRelativeUri($uri);
        if ($normalized === null || ! self::shouldMask($normalized)) {
            return $normalized ?? $uri;
        }

        $masterKey = self::deriveMasterKey();

        // 8-byte Synthetic IV (SIV) menjaga URL deterministik sekaligus anti-tamper (MAC)
        $siv = substr(hash_hmac('sha256', $normalized, $masterKey, true), 0, 8);
        $encKey = hash_hmac('sha256', $siv, $masterKey, true);
        $iv = $siv . str_repeat("\0", 8);

        $cipher = openssl_encrypt($normalized, 'aes-256-ctr', $encKey, OPENSSL_RAW_DATA, $iv);
        if ($cipher === false) {
            return $normalized;
        }

        $token = rtrim(strtr(base64_encode($siv . $cipher), '+/', '-_'), '=');

        return self::PREFIX . $token;
    }

    /**
     * Enkripsi URI hanya jika fitur mask_urls aktif.
     */
    public static function maskIfEnabled(string $uri): string
    {
        if (! self::isEnabled()) {
            return $uri;
        }

        return self::encode($uri);
    }

    /**
     * Dekripsi token URL kembali ke URI internal asli (path + query).
     * Mengembalikan null jika token rusak atau dimodifikasi.
     */
    public static function decode(string $tokenOrPath): ?string
    {
        $token = ltrim(trim($tokenOrPath), '/');
        if (str_starts_with($token, '~')) {
            $token = substr($token, 1);
        }

        if ($token === '' || ! preg_match('/^[A-Za-z0-9\-_]+$/', $token)) {
            return null;
        }

        $padded = strtr($token, '-_', '+/');
        $remainder = strlen($padded) % 4;
        if ($remainder > 0) {
            $padded .= str_repeat('=', 4 - $remainder);
        }

        $raw = base64_decode($padded, true);
        if ($raw === false || strlen($raw) < 9) {
            return null;
        }

        $siv = substr($raw, 0, 8);
        $cipher = substr($raw, 8);

        $masterKey = self::deriveMasterKey();
        $encKey = hash_hmac('sha256', $siv, $masterKey, true);
        $iv = $siv . str_repeat("\0", 8);

        $plain = openssl_decrypt($cipher, 'aes-256-ctr', $encKey, OPENSSL_RAW_DATA, $iv);
        if (! is_string($plain) || $plain === '' || ! str_starts_with($plain, '/')) {
            return null;
        }

        $expectedSiv = substr(hash_hmac('sha256', $plain, $masterKey, true), 0, 8);
        if (! hash_equals($siv, $expectedSiv)) {
            return null;
        }

        return $plain;
    }

    /**
     * Normalisasi URL penuh atau relatif menjadi path + query relatif (diawali '/').
     */
    public static function normalizeRelativeUri(string $uri): ?string
    {
        $uri = trim($uri);
        if ($uri === '') {
            return null;
        }

        if (preg_match('#^https?://#i', $uri)) {
            $parts = parse_url($uri);
            if ($parts === false) {
                return null;
            }
            $path = $parts['path'] ?? '/';
            $query = isset($parts['query']) && $parts['query'] !== '' ? '?' . $parts['query'] : '';

            return (str_starts_with($path, '/') ? $path : '/' . $path) . $query;
        }

        if (str_starts_with($uri, '//')) {
            return null;
        }

        return str_starts_with($uri, '/') ? $uri : '/' . $uri;
    }

    /**
     * Turunkan kunci 256-bit khusus URL masking dari APP_KEY aplikasi.
     */
    private static function deriveMasterKey(): string
    {
        $appKey = (string) (config('app.key') ?: 'semar-default-url-mask-key');

        return hash('sha256', $appKey . '|SEMAR_URL_MASK_V1', true);
    }
}
