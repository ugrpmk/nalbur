<?php

declare(strict_types=1);

namespace App\Controllers;

use App\Core\DB;
use App\Core\Logger;
use App\Core\Migrator;
use App\Core\Scheduler;
use App\Core\Settings;
use App\Services\AppIcon;

final class SystemController extends Controller
{
    public function index(): void
    {
        $runs = [];
        foreach (DB::all('SELECT * FROM cron_runs') as $r) {
            $runs[$r['task']] = $r;
        }
        $this->view('system/index', [
            'title' => 'Sistem',
            'pending' => Migrator::pending(),
            'ran' => Migrator::ran(),
            'tasks' => Scheduler::tasks(),
            'runs' => $runs,
            'cronKey' => (string) Settings::get('cron.key'),
            'info' => [
                'Uygulama sürümü' => APP_VERSION,
                'PHP sürümü' => PHP_VERSION,
                'Veritabanı' => (string) DB::value('SELECT VERSION()'),
                'Bellek sınırı' => ini_get('memory_limit'),
                'Yükleme sınırı' => ini_get('upload_max_filesize'),
                'Sunucu saati' => date('d.m.Y H:i:s'),
                'Son cron çalışması' => date_tr(Settings::get('cron.last_tick'), true) ?: 'Henüz çalışmadı',
            ],
        ]);
    }

    public function migrate(): void
    {
        try {
            $done = Migrator::run();
            Logger::log('system.migrate', 'Veritabanı güncellendi: ' . (implode(', ', $done) ?: 'yok'));
            flash('success', $done ? count($done) . ' güncelleme uygulandı.' : 'Bekleyen güncelleme yok.');
        } catch (\Throwable $e) {
            flash('danger', 'Güncelleme hatası: ' . $e->getMessage());
        }
        redirect('/sistem');
    }

    public function runTask(string $task): void
    {
        if (!array_key_exists($task, Scheduler::tasks())) {
            abort(404);
        }
        $result = Scheduler::run(true, $task);
        Logger::log('system.task', 'Görev elle çalıştırıldı: ' . $task);
        $msg = $result[$task] ?? 'Görev şu anda başka bir işlem tarafından çalıştırılıyor.';
        flash(str_starts_with($msg, 'ok') ? 'success' : 'warning', $msg);
        redirect('/sistem');
    }

    /** Telefona kurulum bilgisi; ana ekrandaki ad firma adıdır */
    public function manifest(): void
    {
        $name = trim((string) Settings::get('company.name')) ?: 'Barkod Sistemi';
        header('Content-Type: application/manifest+json; charset=utf-8');
        header('Cache-Control: no-cache');
        echo json_encode([
            'name' => $name,
            'short_name' => mb_strlen($name) > 12 ? rtrim(mb_substr($name, 0, 12)) : $name,
            'lang' => 'tr',
            'start_url' => '/',
            'scope' => '/',
            'display' => 'standalone',
            'background_color' => '#26282c',
            'theme_color' => '#26282c',
            'icons' => [
                ['src' => AppIcon::url(192), 'sizes' => '192x192', 'type' => 'image/png'],
                ['src' => AppIcon::url(512), 'sizes' => '512x512', 'type' => 'image/png'],
                ['src' => AppIcon::url(512), 'sizes' => '512x512', 'type' => 'image/png', 'purpose' => 'maskable'],
            ],
        ], JSON_UNESCAPED_UNICODE | JSON_UNESCAPED_SLASHES | JSON_PRETTY_PRINT);
        exit;
    }

    /** Firmaya özel uygulama ikonu: /uygulama-ikonu/192.png */
    public function icon(string $file): void
    {
        $path = AppIcon::file((int) $file);
        header('Content-Type: image/png');
        header('Content-Length: ' . filesize($path));
        header('Cache-Control: public, max-age=86400');
        readfile($path);
        exit;
    }

    public function webCron(string $key): void
    {
        $expected = (string) Settings::get('cron.key');
        if ($expected === '' || !hash_equals($expected, $key)) {
            http_response_code(404);
            exit;
        }
        ignore_user_abort(true);
        @set_time_limit(600);
        $result = Scheduler::run();
        header('Content-Type: text/plain; charset=utf-8');
        echo $result ? implode("\n", array_map(fn ($k, $v) => "$k: $v", array_keys($result), $result)) : 'ok';
        exit;
    }
}
