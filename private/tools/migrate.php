<?php

/**
 * Bekleyen veritabanı güncellemelerini komut satırından uygular.
 *   php private/tools/migrate.php
 * Yeni sürümün dosyaları yüklendikten sonra çalıştırılır; panelde Sistem → Güncellemeleri uygula ile aynı işi yapar.
 */

declare(strict_types=1);

if (PHP_SAPI !== 'cli') {
    http_response_code(404);
    exit;
}

require dirname(__DIR__) . '/app/bootstrap.php';

use App\Core\Logger;
use App\Core\Migrator;

try {
    $done = Migrator::run();
    if ($done) {
        Logger::log('system.migrate', 'Veritabanı güncellendi (komut satırı): ' . implode(', ', $done));
        echo count($done) . " güncelleme uygulandı:\n  " . implode("\n  ", $done) . "\n";
    } else {
        echo "Bekleyen veritabanı güncellemesi yok.\n";
    }
    echo 'Sürüm: ' . APP_VERSION . "\n";
} catch (\Throwable $e) {
    fwrite(STDERR, 'Veritabanı güncelleme hatası: ' . $e->getMessage() . "\n");
    exit(1);
}
