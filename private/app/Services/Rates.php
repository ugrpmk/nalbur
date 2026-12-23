<?php

declare(strict_types=1);

namespace App\Services;

use App\Core\DB;

/**
 * Altınkaynak döviz ve altın kurları.
 * Döviz: "51,070" (virgül ondalık) — Altın: "6.370" / "3.127.479" (nokta binlik)
 */
final class Rates
{
    private const SOURCES = [
        'currency' => 'https://static.altinkaynak.com/public/Currency',
        'gold' => 'https://static.altinkaynak.com/public/Gold',
    ];

    /** Fiyatlandırmada kullanılabilen para birimleri */
    public const CURRENCIES = ['TRY' => 'TL', 'USD' => 'USD', 'EUR' => 'EUR'];

    /** Ana sayfada gösterilecek kurlar */
    public const HIGHLIGHT = ['USD', 'EUR', 'GA'];

    private static ?array $cache = null;

    /** Kurları çeker ve kaydeder. @return int güncellenen kayıt sayısı */
    public static function update(): int
    {
        $count = 0;
        $errors = [];
        foreach (self::SOURCES as $type => $url) {
            try {
                $rows = self::fetch($url);
            } catch (\RuntimeException $e) {
                $errors[] = $e->getMessage();
                continue;
            }
            foreach ($rows as $r) {
                $code = substr((string) ($r['Kod'] ?? ''), 0, 10);
                if ($code === '') {
                    continue;
                }
                $buy = self::parse((string) ($r['Alis'] ?? '0'));
                $sell = self::parse((string) ($r['Satis'] ?? '0'));
                if ($sell <= 0) {
                    continue;
                }
                $time = \DateTime::createFromFormat('d.m.Y H:i:s', (string) ($r['GuncellenmeZamani'] ?? ''));
                DB::query(
                    'INSERT INTO exchange_rates (code, name, type, buy, sell, prev_sell, source_time, updated_at)
                     VALUES (?, ?, ?, ?, ?, NULL, ?, NOW())
                     ON DUPLICATE KEY UPDATE
                        prev_sell = IF(sell <> VALUES(sell), sell, prev_sell),
                        name = VALUES(name), buy = VALUES(buy), sell = VALUES(sell),
                        source_time = VALUES(source_time), updated_at = NOW()',
                    [$code, trim((string) ($r['Aciklama'] ?? $code)), $type, $buy, $sell, $time ? $time->format('Y-m-d H:i:s') : null]
                );
                DB::query(
                    'INSERT INTO exchange_rate_history (code, day, buy, sell) VALUES (?, CURDATE(), ?, ?)
                     ON DUPLICATE KEY UPDATE buy = VALUES(buy), sell = VALUES(sell)',
                    [$code, $buy, $sell]
                );
                $count++;
            }
        }
        self::$cache = null;
        if ($count === 0 && $errors) {
            throw new \RuntimeException(implode(' / ', $errors));
        }
        return $count;
    }

    /** Satış kuru (TL karşılığı). TRY için 1. */
    public static function sell(string $code): float
    {
        if ($code === 'TRY' || $code === '') {
            return 1.0;
        }
        return (float) (self::all()[$code]['sell'] ?? 0);
    }

    public static function all(): array
    {
        if (self::$cache === null) {
            self::$cache = [];
            foreach (DB::all('SELECT * FROM exchange_rates') as $r) {
                self::$cache[$r['code']] = $r;
            }
        }
        return self::$cache;
    }

    public static function highlights(): array
    {
        $all = self::all();
        $out = [];
        foreach (self::HIGHLIGHT as $code) {
            if (isset($all[$code])) {
                $out[$code] = $all[$code];
            }
        }
        return $out;
    }

    public static function lastUpdate(): ?string
    {
        return DB::value('SELECT MAX(updated_at) FROM exchange_rates');
    }

    public static function parse(string $value): float
    {
        $value = str_replace(['.', ' '], '', trim($value));
        return (float) str_replace(',', '.', $value);
    }

    private static function fetch(string $url): array
    {
        $ch = curl_init($url);
        curl_setopt_array($ch, [
            CURLOPT_RETURNTRANSFER => true,
            CURLOPT_TIMEOUT => 20,
            CURLOPT_CONNECTTIMEOUT => 10,
            CURLOPT_USERAGENT => 'Mozilla/5.0 (compatible; NalburApp/1.0)',
            CURLOPT_HTTPHEADER => ['Accept: application/json'],
        ]);
        $body = curl_exec($ch);
        $code = (int) curl_getinfo($ch, CURLINFO_HTTP_CODE);
        $err = curl_error($ch);
        curl_close($ch);
        if ($body === false || $code !== 200) {
            throw new \RuntimeException('Kur alınamadı (' . ($err ?: 'HTTP ' . $code) . ')');
        }
        $json = json_decode((string) $body, true);
        if (!is_array($json)) {
            throw new \RuntimeException('Kur verisi okunamadı');
        }
        return $json;
    }
}
