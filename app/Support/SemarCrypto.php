<?php

namespace App\Support;

/**
 * Modul Enkripsi-Dekripsi Kredensial Warga (100% Kompatibel dengan Mobile App `security.js`).
 *
 * Format Ciphertext: "ENC:" + Base64(8-byte Nonce + RC4-drop768(4-byte FNV-1a Checksum + UTF-8 Plaintext))
 */
class SemarCrypto
{
    public const DEFAULT_SALT = 'GR14_RT14_TERBAN_YOGYAKARTA_SECURE_KEY_2026';

    public static function salt(): string
    {
        return (string) (env('SEMAR_CREDENTIAL_SALT') ?: self::DEFAULT_SALT);
    }

    public static function isEncrypted(?string $value): bool
    {
        return is_string($value) && str_starts_with(trim($value), 'ENC:');
    }

    /**
     * Enkripsi teks sensitif menjadi format `ENC:...` yang kompatibel dua arah dengan Mobile App.
     */
    public static function encrypt(?string $plainText): ?string
    {
        if ($plainText === null) {
            return null;
        }

        $str = trim($plainText);
        if ($str === '') {
            return null;
        }

        if (str_starts_with($str, 'ENC:')) {
            return $str;
        }

        $cs = self::fnv1aChecksum($str);
        $payload = pack('N', $cs) . $str;

        $nonce = random_bytes(8);
        $nonceHex = bin2hex($nonce);
        $key = self::salt() . $nonceHex;

        $encPayload = self::streamCrypt($key, $payload);

        return 'ENC:' . base64_encode($nonce . $encPayload);
    }

    /**
     * Dekripsi ciphertext `ENC:...` kembali ke teks/angka asli.
     * Jika input bukan format `ENC:...` (data lama plaintext), dikembalikan apa adanya.
     */
    public static function decrypt(?string $cipherText): ?string
    {
        if ($cipherText === null) {
            return null;
        }

        $str = trim($cipherText);
        if ($str === '') {
            return '';
        }

        if (! str_starts_with($str, 'ENC:')) {
            return $str;
        }

        $rawB64 = preg_replace('/[^A-Za-z0-9+\/=]/', '', substr($str, 4));
        $full = base64_decode((string) $rawB64, true);

        if ($full === false || strlen($full) < 12) {
            return $str;
        }

        $nonce = substr($full, 0, 8);
        $encPayload = substr($full, 8);
        $nonceHex = bin2hex($nonce);
        $key = self::salt() . $nonceHex;

        $payload = self::streamCrypt($key, $encPayload);
        if (strlen($payload) < 4) {
            return $str;
        }

        $unpacked = unpack('Ncs', substr($payload, 0, 4));
        $expectedCs = $unpacked['cs'] ?? -1;
        $plainBytes = substr($payload, 4);
        $actualCs = self::fnv1aChecksum($plainBytes);

        if ($expectedCs !== $actualCs) {
            return $str;
        }

        return $plainBytes;
    }

    /**
     * Hasilkan blind-index SHA-256 deterministik dari nilai asli (untuk pencarian cepat & cek duplikasi).
     */
    public static function hashIndex(?string $value): ?string
    {
        if ($value === null) {
            return null;
        }

        $plain = self::decrypt($value);
        $clean = trim((string) $plain);

        if ($clean === '') {
            return null;
        }

        return hash('sha256', $clean);
    }

    /**
     * 32-bit FNV-1a unsigned checksum (identik dengan `fnv1aChecksum` di JS).
     */
    public static function fnv1aChecksum(string $bytes): int
    {
        $h = 0x811c9dc5;
        $len = strlen($bytes);
        for ($i = 0; $i < $len; $i++) {
            $h ^= ord($bytes[$i]);
            $h = ($h * 0x01000193) & 0xffffffff;
        }

        return $h;
    }

    /**
     * RC4-drop768 stream cipher (identik dengan `streamCrypt` di JS).
     */
    public static function streamCrypt(string $key, string $input): string
    {
        $s = range(0, 255);
        $keyLen = strlen($key);
        $j = 0;

        for ($i = 0; $i < 256; $i++) {
            $j = ($j + $s[$i] + ord($key[$i % $keyLen])) & 255;
            $tmp = $s[$i];
            $s[$i] = $s[$j];
            $s[$j] = $tmp;
        }

        $i = 0;
        $j = 0;

        // Drop 768 byte pertama
        for ($step = 0; $step < 768; $step++) {
            $i = ($i + 1) & 255;
            $j = ($j + $s[$i]) & 255;
            $tmp = $s[$i];
            $s[$i] = $s[$j];
            $s[$j] = $tmp;
        }

        $inLen = strlen($input);
        $out = str_repeat("\0", $inLen);

        for ($k = 0; $k < $inLen; $k++) {
            $i = ($i + 1) & 255;
            $j = ($j + $s[$i]) & 255;
            $tmp = $s[$i];
            $s[$i] = $s[$j];
            $s[$j] = $tmp;
            $out[$k] = chr(ord($input[$k]) ^ $s[($s[$i] + $s[$j]) & 255]);
        }

        return $out;
    }
}
