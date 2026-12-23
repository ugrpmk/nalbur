<?php

declare(strict_types=1);

namespace App\Controllers;

use App\Core\Csrf;
use PDO;

/**
 * İlk kurulum, 1. adım: sunucu uygunluğu ve veritabanı bilgileri → private/.env
 * Yalnız .env dosyası yokken çalışır; sonra /kurulum (yönetici hesabı) adımına geçilir.
 */
final class SetupController extends Controller
{
    public function handle(): void
    {
        $checks = self::requirements();
        $ok = !in_array(false, array_column($checks, 'ok'), true);
        $errors = [];
        $old = [
            'app_url' => self::guessUrl(),
            'db_host' => 'localhost',
            'db_port' => '3306',
            'db_name' => '',
            'db_user' => '',
        ];

        if (($_SERVER['REQUEST_METHOD'] ?? 'GET') === 'POST' && $ok) {
            Csrf::verify();
            foreach (array_keys($old) as $k) {
                $old[$k] = trim((string) ($_POST[$k] ?? ''));
            }
            $pass = (string) ($_POST['db_pass'] ?? '');

            if (!preg_match('#^https?://[^\s/]+$#', rtrim($old['app_url'], '/'))) {
                $errors['app_url'] = 'Site adresini https://alanadi.com biçiminde yazın.';
            }
            if (!preg_match('/^[A-Za-z0-9._-]+$/', $old['db_host'])) {
                $errors['db_host'] = 'Sunucu adı geçersiz.';
            }
            if (!ctype_digit($old['db_port'])) {
                $errors['db_port'] = 'Port sayı olmalı.';
            }
            foreach (['db_name' => 'Veritabanı adı', 'db_user' => 'Kullanıcı adı'] as $k => $label) {
                if (!preg_match('/^[A-Za-z0-9_$-]{1,64}$/', $old[$k])) {
                    $errors[$k] = $label . ' gerekli (harf, rakam, alt çizgi).';
                }
            }
            if (preg_match('/[\r\n]/', $pass)) {
                $errors['db_pass'] = 'Şifre satır sonu içeremez.';
            }

            if (!$errors) {
                try {
                    $pdo = new PDO(
                        sprintf('mysql:host=%s;port=%s;dbname=%s;charset=utf8mb4', $old['db_host'], $old['db_port'], $old['db_name']),
                        $old['db_user'],
                        $pass,
                        [PDO::ATTR_ERRMODE => PDO::ERRMODE_EXCEPTION, PDO::ATTR_TIMEOUT => 8]
                    );
                    $version = (string) $pdo->query('SELECT VERSION()')->fetchColumn();
                    $pdo = null;
                } catch (\PDOException $e) {
                    $errors['db_pass'] = 'Veritabanına bağlanılamadı: ' . self::dbError($e);
                }
            }

            if (!$errors) {
                $env = "APP_ENV=production\nAPP_DEBUG=false\nAPP_URL=" . rtrim($old['app_url'], '/') . "\n\n"
                    . 'DB_HOST=' . $old['db_host'] . "\nDB_PORT=" . $old['db_port'] . "\nDB_NAME=" . $old['db_name'] . "\n"
                    . 'DB_USER=' . $old['db_user'] . "\nDB_PASS=\"" . $pass . "\"\n";
                if (@file_put_contents(PRIVATE_PATH . '/.env', $env, LOCK_EX) === false) {
                    $errors['db_pass'] = 'private/.env dosyası yazılamadı. private klasörüne yazma izni verin ya da .env.example dosyasını elle .env olarak kaydedin.';
                } else {
                    @chmod(PRIVATE_PATH . '/.env', 0600);
                    redirect('/kurulum');
                }
            }
        }

        $this->view('setup/index', [
            'title' => 'Kurulum',
            'checks' => $checks,
            'ready' => $ok,
            'old' => $old,
            'errors' => $errors,
        ], 'auth');
    }

    /** @return array<int, array{label:string, ok:bool, value:string}> */
    public static function requirements(): array
    {
        $ext = fn (string $e) => ['label' => $e . ' eklentisi', 'ok' => extension_loaded($e), 'value' => extension_loaded($e) ? 'var' : 'yok'];
        $writable = fn (string $label, string $path) => ['label' => $label . ' yazılabilir', 'ok' => is_dir($path) && is_writable($path), 'value' => is_writable($path) ? 'evet' : 'hayır'];
        return [
            ['label' => 'PHP 8.2 veya üstü', 'ok' => version_compare(PHP_VERSION, '8.2.0', '>='), 'value' => PHP_VERSION],
            $ext('pdo_mysql'),
            $ext('mbstring'),
            $ext('zip'),
            $ext('gd'),
            $ext('curl'),
            $ext('fileinfo'),
            $writable('private', PRIVATE_PATH),
            $writable('private/storage', STORAGE_PATH),
            $writable('public_html/uploads', UPLOAD_PATH),
        ];
    }

    private static function guessUrl(): string
    {
        $https = ($_SERVER['HTTPS'] ?? '') === 'on' || ($_SERVER['HTTP_X_FORWARDED_PROTO'] ?? '') === 'https';
        $host = preg_replace('/[^A-Za-z0-9.:-]/', '', (string) ($_SERVER['HTTP_HOST'] ?? 'localhost'));
        return ($https ? 'https' : 'http') . '://' . $host;
    }

    private static function dbError(\PDOException $e): string
    {
        return match ((int) ($e->errorInfo[1] ?? 0)) {
            1045 => 'kullanıcı adı ya da şifre yanlış.',
            1049 => 'bu adda veritabanı yok.',
            1044 => 'kullanıcının bu veritabanına izni yok.',
            2002, 2003, 2005 => 'veritabanı sunucusuna ulaşılamadı (sunucu adı/port).',
            default => 'hata kodu ' . (int) ($e->errorInfo[1] ?? $e->getCode()) . '.',
        };
    }
}
