<?php

declare(strict_types=1);

namespace App\Core;

/**
 * Tek cron girişi (her 5 dakikada bir çağrılır) üzerinden zamanlanmış görevleri yürütür.
 * Görev tanımları: 'interval' => dakika ya da 'daily' => 'SS:DD'
 */
final class Scheduler
{
    /** @return array<string, array{label:string, run:callable, interval?:int, daily?:string}> */
    public static function tasks(): array
    {
        return [
            'rates' => [
                'label' => 'Döviz ve altın kurları + fiyat güncelleme',
                'interval' => max(15, (int) Settings::get('rates.interval_minutes')),
                'run' => function () {
                    $n = \App\Services\Rates::update();
                    $changed = \App\Services\Pricing::recalculateAll();
                    return "$n kur alındı, $changed ürün fiyatı güncellendi";
                },
            ],
            'backup' => [
                'label' => 'Otomatik yedek',
                'daily' => (string) Settings::get('backup.time'),
                'enabled' => Settings::get('backup.enabled') === '1',
                'run' => fn () => basename(Backup::scheduled()),
            ],
            'notify_daily' => [
                'label' => 'Günlük bildirim özeti',
                'daily' => (string) Settings::get('notify.daily_time'),
                'enabled' => DB::tableExists('notifications'),
                'run' => fn () => \App\Services\Notifier::daily(),
            ],
            'price_watch' => [
                'label' => 'İnternet fiyat takibi',
                'interval' => 60,
                'enabled' => Settings::get('price_watch.enabled') === '1' && DB::tableExists('price_watch_links'),
                'run' => function () {
                    $r = \App\Services\PriceWatch::runDue();
                    return "{$r['checked']} link kontrol edildi, {$r['ok']} başarılı, {$r['fail']} hatalı";
                },
            ],
            'image_cleanup' => [
                'label' => 'Fotoğraf bakımı (WebP, küçük kopya, sahipsiz dosyalar)',
                'daily' => '04:45',
                'run' => fn () => \App\Services\ImageMaintenance::summary(\App\Services\ImageMaintenance::run()),
            ],
            'log_cleanup' => [
                'label' => 'Eski kayıtların ve yedeklerin temizliği',
                'daily' => '04:30',
                'run' => function () {
                    $n = Logger::cleanup();
                    $m = DB::tableExists('notifications') ? \App\Services\Notifier::cleanup() : 0;
                    $b = Backup::cleanup();
                    return "$n kayıt, $m eski bildirim, $b eski yedek silindi";
                },
            ],
        ];
    }

    /** @return array<string, string> çalışan görevler ve sonuçları */
    public static function run(bool $force = false, ?string $only = null): array
    {
        $lock = (int) DB::value("SELECT GET_LOCK('nalbur_cron', 0)");
        if ($lock !== 1) {
            return [];
        }
        $results = [];
        try {
            foreach (self::tasks() as $name => $task) {
                if ($only !== null && $only !== $name) {
                    continue;
                }
                if (isset($task['enabled']) && !$task['enabled']) {
                    continue;
                }
                $last = DB::one('SELECT * FROM cron_runs WHERE task = ?', [$name]);
                $retry = ($last['last_status'] ?? '') === 'error' && strtotime((string) $last['last_run_at']) < time() - 300;
                if (!$force && !$retry && !self::isDue($task, $last['last_run_at'] ?? null)) {
                    continue;
                }
                $started = microtime(true);
                try {
                    $out = (string) ($task['run'])();
                    $status = 'ok';
                } catch (\Throwable $e) {
                    $out = $e->getMessage();
                    $status = 'error';
                    error_log("Cron [$name]: " . $e->getMessage());
                    if ($name !== 'notify_daily' && DB::tableExists('notifications')) {
                        \App\Services\Notifier::cronFailed($name, $task['label'], $out);
                    }
                }
                DB::query(
                    'INSERT INTO cron_runs (task, last_run_at, last_status, last_message, duration_ms)
                     VALUES (?, NOW(), ?, ?, ?)
                     ON DUPLICATE KEY UPDATE last_run_at = NOW(), last_status = VALUES(last_status),
                        last_message = VALUES(last_message), duration_ms = VALUES(duration_ms)',
                    [$name, $status, mb_substr($out, 0, 500), (int) ((microtime(true) - $started) * 1000)]
                );
                $results[$name] = $status . ': ' . $out;
            }
            Settings::set('cron.last_tick', date('Y-m-d H:i:s'));
        } finally {
            DB::value("SELECT RELEASE_LOCK('nalbur_cron')");
        }
        return $results;
    }

    private static function isDue(array $task, ?string $lastRun): bool
    {
        $now = time();
        $last = $lastRun ? strtotime($lastRun) : 0;

        if (isset($task['interval'])) {
            return $now - $last >= $task['interval'] * 60 - 30;
        }
        if (isset($task['daily'])) {
            if (!preg_match('/^(\d{1,2}):(\d{2})$/', $task['daily'], $m)) {
                return false;
            }
            $todayAt = mktime((int) $m[1], (int) $m[2], 0);
            return $now >= $todayAt && $last < $todayAt;
        }
        return false;
    }
}
