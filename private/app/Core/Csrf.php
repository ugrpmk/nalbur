<?php

declare(strict_types=1);

namespace App\Core;

final class Csrf
{
    public static function token(): string
    {
        if (empty($_SESSION['_csrf'])) {
            $_SESSION['_csrf'] = bin2hex(random_bytes(32));
        }
        return $_SESSION['_csrf'];
    }

    public static function verify(): void
    {
        $sent = (string) ($_POST['_token'] ?? $_SERVER['HTTP_X_CSRF_TOKEN'] ?? '');
        if ($sent === '' || !hash_equals(self::token(), $sent)) {
            if (is_ajax()) {
                json_response(['error' => 'Güvenlik doğrulaması başarısız. Sayfayı yenileyin.'], 419);
            }
            flash('danger', 'Form süresi doldu, lütfen tekrar deneyin.');
            back();
        }
    }
}
