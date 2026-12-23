<?php

declare(strict_types=1);

namespace App\Controllers;

use App\Core\Backup;
use App\Core\Logger;

final class BackupController extends Controller
{
    public function index(): void
    {
        $this->view('backups/index', ['title' => 'Yedekler', 'backups' => Backup::list()]);
    }

    public function create(): void
    {
        try {
            $path = Backup::create();
            Logger::log('backup.create', 'Elle yedek alındı: ' . basename($path));
            flash('success', 'Yedek oluşturuldu: ' . basename($path) . ' (' . format_bytes((int) filesize($path)) . ')');
        } catch (\Throwable $e) {
            flash('danger', 'Yedek alınamadı: ' . $e->getMessage());
        }
        redirect('/yedekler');
    }

    public function download(string $name): void
    {
        $path = Backup::path($name) ?? abort(404, 'Yedek bulunamadı');
        Logger::log('backup.download', 'Yedek indirildi: ' . $name);
        header('Content-Type: application/zip');
        header('Content-Disposition: attachment; filename="' . $name . '"');
        header('Content-Length: ' . filesize($path));
        header('Cache-Control: no-store');
        readfile($path);
        exit;
    }

    public function delete(string $name): void
    {
        $path = Backup::path($name) ?? abort(404, 'Yedek bulunamadı');
        unlink($path);
        Logger::log('backup.delete', 'Yedek silindi: ' . $name);
        flash('success', 'Yedek silindi.');
        redirect('/yedekler');
    }
}
