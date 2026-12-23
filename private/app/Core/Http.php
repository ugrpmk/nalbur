<?php

declare(strict_types=1);

namespace App\Core;

use RuntimeException;

/**
 * Dış adreslere güvenli GET isteği: yalnız http(s), iç ağ/sunucu adresleri yasak,
 * her yönlendirmede adres yeniden denetlenir, boyut ve süre sınırlı.
 */
final class Http
{
    public const UA = 'Mozilla/5.0 (Windows NT 10.0; Win64; x64) AppleWebKit/537.36 (KHTML, like Gecko) Chrome/124.0 Safari/537.36';

    /** @return array{host:string, port:int, ip:string} */
    public static function resolve(string $url): array
    {
        $u = parse_url($url);
        if (!$u || !in_array(strtolower($u['scheme'] ?? ''), ['http', 'https'], true) || empty($u['host'])) {
            throw new RuntimeException('Geçerli bir internet adresi girin (https:// ile başlayan).');
        }
        if (isset($u['user']) || isset($u['pass'])) {
            throw new RuntimeException('Adreste kullanıcı adı veya şifre olamaz.');
        }
        if (isset($u['port']) && !in_array((int) $u['port'], [80, 443], true)) {
            throw new RuntimeException('Bu adres desteklenmiyor.');
        }
        $host = strtolower($u['host']);
        $ips = filter_var($host, FILTER_VALIDATE_IP) ? [$host] : (gethostbynamel($host) ?: []);
        if (!$ips) {
            throw new RuntimeException('Site adresi bulunamadı: ' . $host);
        }
        foreach ($ips as $ip) {
            if (!filter_var($ip, FILTER_VALIDATE_IP, FILTER_FLAG_NO_PRIV_RANGE | FILTER_FLAG_NO_RES_RANGE)) {
                throw new RuntimeException('Bu adres desteklenmiyor.');
            }
        }
        $port = (int) ($u['port'] ?? (strtolower($u['scheme']) === 'https' ? 443 : 80));
        return ['host' => $host, 'port' => $port, 'ip' => $ips[0]];
    }

    /**
     * @param string[] $headers
     * @return array{code:int, body:string, type:string, url:string}
     */
    public static function get(string $url, array $headers = [], int $maxBytes = 3_000_000, int $timeout = 15): array
    {
        for ($hop = 0; $hop < 5; $hop++) {
            // Bağlantı denetlenen IP'ye sabitlenir (DNS değişimiyle iç ağa yönlendirmeyi önler)
            $r = self::resolve($url);
            $body = '';
            $tooBig = false;
            $ch = curl_init($url);
            curl_setopt_array($ch, [
                CURLOPT_RESOLVE => [$r['host'] . ':' . $r['port'] . ':' . $r['ip']],
                CURLOPT_IPRESOLVE => CURL_IPRESOLVE_V4,
                CURLOPT_RETURNTRANSFER => false,
                CURLOPT_FOLLOWLOCATION => false,
                CURLOPT_TIMEOUT => $timeout,
                CURLOPT_CONNECTTIMEOUT => 6,
                CURLOPT_PROTOCOLS => CURLPROTO_HTTP | CURLPROTO_HTTPS,
                CURLOPT_ENCODING => '',
                CURLOPT_USERAGENT => self::UA,
                CURLOPT_HTTPHEADER => $headers ?: ['Accept: text/html,application/xhtml+xml,image/*;q=0.9,*/*;q=0.5', 'Accept-Language: tr-TR,tr;q=0.9'],
                CURLOPT_WRITEFUNCTION => function ($ch, $chunk) use (&$body, &$tooBig, $maxBytes) {
                    $body .= $chunk;
                    if (strlen($body) > $maxBytes) {
                        $tooBig = true;
                        return 0;
                    }
                    return strlen($chunk);
                },
            ]);
            curl_exec($ch);
            $code = (int) curl_getinfo($ch, CURLINFO_HTTP_CODE);
            $type = strtolower((string) curl_getinfo($ch, CURLINFO_CONTENT_TYPE));
            $next = (string) curl_getinfo($ch, CURLINFO_REDIRECT_URL);
            $err = curl_errno($ch) && !$tooBig ? curl_error($ch) : '';
            curl_close($ch);
            if ($code >= 300 && $code < 400 && $next !== '') {
                $url = $next;
                continue;
            }
            if ($tooBig) {
                throw new RuntimeException('Dosya çok büyük.');
            }
            if ($err !== '') {
                throw new RuntimeException('Bağlanılamadı: ' . $err);
            }
            return ['code' => $code, 'body' => $body, 'type' => $type, 'url' => $url];
        }
        throw new RuntimeException('Çok fazla yönlendirme');
    }
}
