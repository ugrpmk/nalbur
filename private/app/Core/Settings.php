<?php

declare(strict_types=1);

namespace App\Core;

final class Settings
{
    private static ?array $cache = null;

    /** Ayarların varsayılan değerleri */
    public const DEFAULTS = [
        'company.name' => 'Barkod Sistemi',
        'company.title' => '',
        'company.address' => '',
        'company.phone' => '',
        'company.email' => '',
        'company.tax_office' => '',
        'company.tax_number' => '',
        'company.logo' => '',
        'company.icon' => '',
        'company.footer_note' => '',

        'mail.enabled' => '0',
        'mail.host' => '',
        'mail.port' => '587',
        'mail.encryption' => 'tls',
        'mail.username' => '',
        'mail.password' => '',
        'mail.from_address' => '',
        'mail.from_name' => '',
        'mail.notify_to' => '',

        'telegram.enabled' => '0',
        'telegram.bot_token' => '',
        'telegram.chat_id' => '',

        'notify.daily_time' => '09:00',
        'notify.cheque_days' => '7,3,1',
        'notify.credit_overdue_days' => '30',
        'notify.credit_reminder_repeat_days' => '7',
        'notify.channels' => 'mail,telegram,push',

        'log.retention_days' => '180',
        'log.login_attempt_retention_days' => '30',

        'backup.enabled' => '1',
        'backup.time' => '03:00',
        'backup.retention_days' => '30',
        'backup.send_telegram' => '0',
        'backup.send_mail' => '0',

        'rates.source' => 'altinkaynak',
        'rates.interval_minutes' => '60',

        'price.rounding' => '0.50',
        'price.default_profit' => '30',
        'product.code_prefix' => 'TI',
        'product.barcode_prefix' => '29',

        'quote.valid_days' => '15',
        'quote.terms' => "Fiyatlarımıza KDV dahildir.\nTeklif, geçerlilik tarihine kadar geçerlidir; döviz ve hammadde fiyatlarındaki değişikliklerde güncellenebilir.\nTeslimat ve ödeme şekli siparişte belirlenir.",
        'quote.show_banks' => '0',
        'receipt.width' => '80',
        'receipt.auto_print' => '1',
        'receipt.header' => '',
        'receipt.footer' => 'Bizi tercih ettiğiniz için teşekkür ederiz.',
        'receipt.show_vat' => '1',
        'images.brave_key' => '',
        'price_watch.enabled' => '1',
        'price_watch.interval_hours' => '24',
        'price_watch.alert_percent' => '5',
        'price_watch.search_sites' => "Akakçe|https://www.akakce.com/arama/?q={q}\nCimri|https://www.cimri.com/arama?q={q}\nGoogle Alışveriş|https://www.google.com/search?tbm=shop&q={q}\nGoogle (barkod)|https://www.google.com/search?q={barkod}\nTrendyol|https://www.trendyol.com/sr?q={q}\nHepsiburada|https://www.hepsiburada.com/ara?q={q}\nn11|https://www.n11.com/arama?q={q}",
        'product.next_code' => '1',
        'stock.enabled' => '0',

        'cron.key' => '',
    ];

    public static function get(string $key, mixed $default = null): mixed
    {
        self::load();
        if (array_key_exists($key, self::$cache)) {
            return self::$cache[$key];
        }
        return $default ?? (self::DEFAULTS[$key] ?? null);
    }

    public static function set(string $key, mixed $value): void
    {
        $value = is_array($value) ? json_encode($value, JSON_UNESCAPED_UNICODE) : (string) $value;
        DB::query(
            'INSERT INTO settings (`key`, `value`) VALUES (?, ?) ON DUPLICATE KEY UPDATE `value` = VALUES(`value`)',
            [$key, $value]
        );
        self::load();
        self::$cache[$key] = $value;
    }

    public static function setMany(array $values): void
    {
        foreach ($values as $k => $v) {
            self::set($k, $v);
        }
    }

    private static function load(): void
    {
        if (self::$cache !== null) {
            return;
        }
        self::$cache = [];
        try {
            foreach (DB::all('SELECT `key`, `value` FROM settings') as $row) {
                self::$cache[$row['key']] = $row['value'];
            }
        } catch (\PDOException) {
            // Kurulum öncesi tablo yok
        }
    }
}
