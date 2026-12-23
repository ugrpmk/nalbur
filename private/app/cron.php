<?php

// Komut satırı cron girişi.
// Hosting kontrol panelinizde (Cron Jobs / Zamanlanmış Görevler), her 5 dakikada: php /YOL/private/app/cron.php

declare(strict_types=1);

if (PHP_SAPI !== 'cli') {
    http_response_code(404);
    exit;
}

require __DIR__ . '/bootstrap.php';

use App\Core\DB;
use App\Core\Scheduler;

try {
    if (!DB::tableExists('cron_runs')) {
        exit(0);
    }
    $force = in_array('--force', $argv, true);
    $only = null;
    foreach ($argv as $arg) {
        if (str_starts_with($arg, '--task=')) {
            $only = substr($arg, 7);
        }
    }
    foreach (Scheduler::run($force, $only) as $task => $result) {
        echo date('Y-m-d H:i:s') . " [$task] $result\n";
    }
} catch (Throwable $e) {
    fwrite(STDERR, $e->getMessage() . "\n");
    exit(1);
}
