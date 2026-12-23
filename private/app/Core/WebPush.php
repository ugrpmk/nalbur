<?php

declare(strict_types=1);

namespace App\Core;

/**
 * Web Push (RFC 8030 / 8291 aes128gcm / RFC 8292 VAPID), yalnız OpenSSL ile.
 * Telefon ve bilgisayar tarayıcılarına uygulama kapalıyken bildirim gönderir.
 */
final class WebPush
{
    /** P-256 açık anahtarı için SubjectPublicKeyInfo başlığı */
    private const P256_SPKI = '3059301306072a8648ce3d020106082a8648ce3d030107034200';

    public static function isSupported(): bool
    {
        return function_exists('openssl_pkey_derive') && function_exists('hash_hkdf') && function_exists('curl_init')
            && in_array('aes-128-gcm', openssl_get_cipher_methods(), true);
    }

    public static function b64u(string $s): string
    {
        return rtrim(strtr(base64_encode($s), '+/', '-_'), '=');
    }

    public static function b64uDecode(string $s): string
    {
        return (string) base64_decode(strtr($s, '-_', '+/') . str_repeat('=', (4 - strlen($s) % 4) % 4), true);
    }

    /** VAPID anahtarları; ilk çağrıda üretilip ayarlara yazılır */
    public static function keys(): array
    {
        $priv = (string) Settings::get('push.vapid_private', '');
        $pub = (string) Settings::get('push.vapid_public', '');
        if ($priv === '' || $pub === '') {
            $key = self::newKey();
            openssl_pkey_export($key, $priv);
            $pub = self::b64u(self::rawPublic($key));
            Settings::setMany(['push.vapid_private' => $priv, 'push.vapid_public' => $pub]);
        }
        return ['private' => $priv, 'public' => $pub];
    }

    public static function publicKey(): string
    {
        return self::keys()['public'];
    }

    /**
     * Tek aboneliğe gönderir.
     * @param array{endpoint: string, p256dh: string, auth: string} $sub
     * @return int HTTP durum kodu (201 başarılı; 404/410 abonelik geçersiz)
     */
    public static function send(array $sub, array $payload, int $ttl = 86400): int
    {
        $body = self::encrypt(json_encode($payload, JSON_UNESCAPED_UNICODE), $sub['p256dh'], $sub['auth']);
        $ch = curl_init($sub['endpoint']);
        curl_setopt_array($ch, [
            CURLOPT_POST => true,
            CURLOPT_POSTFIELDS => $body,
            CURLOPT_RETURNTRANSFER => true,
            CURLOPT_TIMEOUT => 15,
            CURLOPT_CONNECTTIMEOUT => 8,
            CURLOPT_HTTPHEADER => [
                'Content-Type: application/octet-stream',
                'Content-Encoding: aes128gcm',
                'TTL: ' . $ttl,
                'Urgency: normal',
                'Authorization: ' . self::vapidHeader($sub['endpoint']),
            ],
        ]);
        $res = curl_exec($ch);
        $code = (int) curl_getinfo($ch, CURLINFO_RESPONSE_CODE);
        $err = curl_error($ch);
        curl_close($ch);
        if ($res === false) {
            throw new \RuntimeException('Bildirim sunucusuna bağlanılamadı: ' . $err);
        }
        return $code;
    }

    /** aes128gcm içerik şifreleme (RFC 8291) */
    public static function encrypt(string $payload, string $uaPublicB64, string $authB64): string
    {
        $uaPublic = self::b64uDecode($uaPublicB64);
        $auth = self::b64uDecode($authB64);
        if (strlen($uaPublic) !== 65 || strlen($auth) !== 16) {
            throw new \RuntimeException('Geçersiz abonelik anahtarı.');
        }
        $local = self::newKey();
        $localPublic = self::rawPublic($local);
        $shared = openssl_pkey_derive(self::publicFromRaw($uaPublic), $local, 32);
        if ($shared === false) {
            throw new \RuntimeException('Anahtar türetilemedi.');
        }
        $ikm = hash_hkdf('sha256', $shared, 32, "WebPush: info\0" . $uaPublic . $localPublic, $auth);
        $salt = random_bytes(16);
        $cek = hash_hkdf('sha256', $ikm, 16, "Content-Encoding: aes128gcm\0", $salt);
        $nonce = hash_hkdf('sha256', $ikm, 12, "Content-Encoding: nonce\0", $salt);
        $tag = '';
        $cipher = openssl_encrypt($payload . "\x02", 'aes-128-gcm', $cek, OPENSSL_RAW_DATA, $nonce, $tag, '', 16);
        if ($cipher === false) {
            throw new \RuntimeException('Bildirim şifrelenemedi.');
        }
        return $salt . pack('N', 4096) . chr(65) . $localPublic . $cipher . $tag;
    }

    private static function vapidHeader(string $endpoint): string
    {
        $keys = self::keys();
        $u = parse_url($endpoint);
        $aud = $u['scheme'] . '://' . $u['host'] . (isset($u['port']) ? ':' . $u['port'] : '');
        $head = self::b64u(json_encode(['typ' => 'JWT', 'alg' => 'ES256']));
        $claims = self::b64u(json_encode(['aud' => $aud, 'exp' => time() + 12 * 3600, 'sub' => self::subject()], JSON_UNESCAPED_SLASHES));
        $key = openssl_pkey_get_private($keys['private']);
        if (!$key || !openssl_sign($head . '.' . $claims, $der, $key, OPENSSL_ALGO_SHA256)) {
            throw new \RuntimeException('VAPID imzası oluşturulamadı.');
        }
        return 'vapid t=' . $head . '.' . $claims . '.' . self::b64u(self::derToRaw($der)) . ', k=' . $keys['public'];
    }

    private static function subject(): string
    {
        $url = (string) env('APP_URL', '');
        if (str_starts_with($url, 'https://')) {
            return rtrim($url, '/');
        }
        $from = (string) Settings::get('mail.from_address', '');
        return 'mailto:' . ($from !== '' ? $from : 'bildirim@example.com');
    }

    private static function newKey(): \OpenSSLAsymmetricKey
    {
        $key = openssl_pkey_new(['curve_name' => 'prime256v1', 'private_key_type' => OPENSSL_KEYTYPE_EC]);
        if (!$key) {
            throw new \RuntimeException('Sunucuda EC anahtarı üretilemiyor (OpenSSL).');
        }
        return $key;
    }

    private static function rawPublic(\OpenSSLAsymmetricKey $key): string
    {
        $ec = openssl_pkey_get_details($key)['ec'];
        return "\x04" . str_pad($ec['x'], 32, "\0", STR_PAD_LEFT) . str_pad($ec['y'], 32, "\0", STR_PAD_LEFT);
    }

    private static function publicFromRaw(string $raw): \OpenSSLAsymmetricKey
    {
        $pem = "-----BEGIN PUBLIC KEY-----\n" . chunk_split(base64_encode(hex2bin(self::P256_SPKI) . $raw), 64, "\n") . "-----END PUBLIC KEY-----\n";
        $key = openssl_pkey_get_public($pem);
        if (!$key) {
            throw new \RuntimeException('Geçersiz abonelik anahtarı.');
        }
        return $key;
    }

    /** ECDSA DER imzasını JWT'nin istediği 64 baytlık r||s biçimine çevirir */
    private static function derToRaw(string $der): string
    {
        $pos = 2;
        if (ord($der[1]) & 0x80) {
            $pos += ord($der[1]) & 0x7f;
        }
        $out = '';
        for ($i = 0; $i < 2; $i++) {
            $len = ord($der[$pos + 1]);
            $int = ltrim(substr($der, $pos + 2, $len), "\0");
            $out .= str_pad($int, 32, "\0", STR_PAD_LEFT);
            $pos += 2 + $len;
        }
        return $out;
    }
}
