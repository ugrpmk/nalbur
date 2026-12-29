<?php

declare(strict_types=1);

namespace App\Core;

use ZipArchive;

/**
 * Saf PHP yedekleme: veritabanı SQL dökümü + uploads klasörü tek zip içinde.
 * Paylaşımlı hostingde exec/mysqldump kapalı olabileceği için harici komut kullanmaz.
 */
final class Backup
{
    public static function dir(): string
    {
        $dir = STORAGE_PATH . '/backups';
        if (!is_dir($dir)) {
            mkdir($dir, 0750, true);
        }
        return $dir;
    }

    public static function list(): array
    {
        // guncelleme-…: 1.5 sürümlerinin güncelleme öncesi aldığı yedekler; listede kalır, süresi dolunca silinir
        $files = array_merge(glob(self::dir() . '/yedek-*.zip') ?: [], glob(self::dir() . '/guncelleme-*.zip') ?: []);
        $items = array_map(fn ($f) => [
            'name' => basename($f),
            'size' => filesize($f),
            'time' => filemtime($f),
        ], $files);
        usort($items, fn ($a, $b) => [$b['time'], $b['name']] <=> [$a['time'], $a['name']]);
        return $items;
    }

    public static function path(string $name): ?string
    {
        if (!preg_match('/^(yedek|guncelleme)-[0-9]{8}-[0-9]{6}(-v[0-9][0-9.]{0,20})?\.zip$/', $name)) {
            return null;
        }
        $path = self::dir() . '/' . $name;
        return is_file($path) ? $path : null;
    }

    public static function create(): string
    {
        @set_time_limit(900);
        $name = 'yedek-' . date('Ymd-His') . '.zip';
        $zipPath = self::dir() . '/' . $name;
        $sqlPath = self::dir() . '/tmp-' . bin2hex(random_bytes(4)) . '.sql';

        try {
            self::dumpDatabase($sqlPath);

            $zip = new ZipArchive();
            if ($zip->open($zipPath, ZipArchive::CREATE | ZipArchive::OVERWRITE) !== true) {
                throw new \RuntimeException('Zip dosyası oluşturulamadı.');
            }
            $zip->addFile($sqlPath, 'veritabani.sql');
            self::addTree($zip, UPLOAD_PATH, 'uploads', fn ($rel) => $rel !== '.htaccess');
            if (!$zip->close()) {
                throw new \RuntimeException('Yedek dosyası yazılamadı (disk dolu olabilir).');
            }
        } catch (\Throwable $e) {
            @unlink($zipPath);
            throw $e;
        } finally {
            @unlink($sqlPath);
        }

        return $zipPath;
    }

    private static function addTree(ZipArchive $zip, string $base, string $prefix, callable $accept): void
    {
        if (!is_dir($base)) {
            return;
        }
        $it = new \RecursiveIteratorIterator(new \RecursiveDirectoryIterator($base, \FilesystemIterator::SKIP_DOTS));
        foreach ($it as $file) {
            if (!$file->isFile()) {
                continue;
            }
            $rel = str_replace('\\', '/', substr($file->getPathname(), strlen($base) + 1));
            if ($accept($rel)) {
                $zip->addFile($file->getPathname(), $prefix . '/' . $rel);
            }
        }
    }

    /** Saklama süresini (gün) aşan yedekleri siler; en yeni 3 tanesi her zaman kalır */
    public static function cleanup(): int
    {
        $n = 0;
        $limit = time() - max(1, (int) Settings::get('backup.retention_days')) * 86400;
        foreach (array_slice(self::list(), 3) as $b) {
            if ($b['time'] < $limit && @unlink(self::dir() . '/' . $b['name'])) {
                $n++;
            }
        }
        foreach (glob(self::dir() . '/tmp-*.sql') ?: [] as $f) {
            if (filemtime($f) < time() - 86400) {
                @unlink($f);
            }
        }
        return $n;
    }

    /** Zamanlanmış yedek: oluşturur, ayarlara göre gönderir, eskileri temizler */
    public static function scheduled(): string
    {
        $path = self::create();
        $size = format_bytes((int) filesize($path));
        $caption = Settings::get('company.name') . ' yedeği - ' . date('d.m.Y H:i') . ' (' . $size . ')';
        self::cleanup();

        // Gönderim hatası görevi başarısız saymaz; sayılırsa görev tekrar çalışıp her seferinde yeni yedek alır
        $failed = [];
        if (Settings::get('backup.send_telegram') === '1' && Telegram::isConfigured()) {
            try {
                if (filesize($path) < 49 * 1024 * 1024) {
                    Telegram::sendDocument($path, $caption);
                } else {
                    Telegram::send('Yedek alındı ancak Telegram sınırı (50 MB) aşıldığı için gönderilemedi: ' . $size);
                }
            } catch (\Throwable $e) {
                $failed[] = 'Telegram (' . $e->getMessage() . ')';
            }
        }
        if (Settings::get('backup.send_mail') === '1' && Mailer::isConfigured()) {
            try {
                if (filesize($path) < 15 * 1024 * 1024) {
                    Mailer::notify('Günlük yedek', '<p>' . e($caption) . '</p>', [['path' => $path]]);
                } else {
                    Mailer::notify('Günlük yedek', '<p>Yedek alındı ancak dosya e-posta için büyük: ' . e($size) . '</p>');
                }
            } catch (\Throwable $e) {
                $failed[] = 'e-posta (' . $e->getMessage() . ')';
            }
        }
        if (!$failed) {
            return basename($path);
        }
        $msg = 'Yedek alındı ve sunucuda duruyor (' . basename($path) . ') ancak gönderilemedi: ' . implode('; ', $failed);
        error_log($msg);
        if (DB::tableExists('notifications')) {
            \App\Services\Notifier::cronFailed('backup_send', 'Yedek gönderimi', $msg);
        }
        return $msg;
    }

    private static function dumpDatabase(string $file): void
    {
        $pdo = DB::pdo();
        $fh = fopen($file, 'wb');
        if ($fh === false) {
            throw new \RuntimeException('Yedek klasörüne yazılamıyor.');
        }
        fwrite($fh, "-- Veritabanı yedeği\n-- Tarih: " . date('Y-m-d H:i:s') . "\n-- Sürüm: " . APP_VERSION . "\n\n");
        fwrite($fh, "SET NAMES utf8mb4;\nSET FOREIGN_KEY_CHECKS=0;\n\n");

        $tables = $pdo->query("SHOW FULL TABLES WHERE Table_type = 'BASE TABLE'")->fetchAll(\PDO::FETCH_NUM);
        foreach ($tables as [$table]) {
            $create = $pdo->query("SHOW CREATE TABLE `$table`")->fetch(\PDO::FETCH_NUM)[1];
            fwrite($fh, "DROP TABLE IF EXISTS `$table`;\n$create;\n\n");

            $stmt = $pdo->query("SELECT * FROM `$table`", \PDO::FETCH_NUM);
            $batch = [];
            while ($row = $stmt->fetch(\PDO::FETCH_NUM)) {
                $vals = array_map(fn ($v) => $v === null ? 'NULL' : $pdo->quote((string) $v), $row);
                $batch[] = '(' . implode(',', $vals) . ')';
                if (count($batch) >= 200) {
                    fwrite($fh, "INSERT INTO `$table` VALUES\n" . implode(",\n", $batch) . ";\n");
                    $batch = [];
                }
            }
            if ($batch) {
                fwrite($fh, "INSERT INTO `$table` VALUES\n" . implode(",\n", $batch) . ";\n");
            }
            fwrite($fh, "\n");
        }
        fwrite($fh, "SET FOREIGN_KEY_CHECKS=1;\n");
        fclose($fh);
    }
}
