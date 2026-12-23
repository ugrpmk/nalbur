<?php

declare(strict_types=1);

namespace App\Core;

final class Auth
{
    private const REMEMBER_COOKIE = 'nalbur_remember';
    private const REMEMBER_DAYS = 30;
    private const MAX_ATTEMPTS = 5;
    private const LOCK_MINUTES = 15;

    private static ?array $user = null;
    private static bool $resolved = false;

    public static function user(): ?array
    {
        if (self::$resolved) {
            return self::$user;
        }
        self::$resolved = true;

        $id = $_SESSION['user_id'] ?? null;
        if ($id) {
            self::$user = self::loadUser((int) $id);
        }
        if (!self::$user) {
            self::$user = self::loginFromRememberCookie();
        }
        return self::$user;
    }

    public static function check(): bool
    {
        return self::user() !== null;
    }

    public static function id(): ?int
    {
        return self::user()['id'] ?? null;
    }

    public static function isAdmin(): bool
    {
        return (self::user()['role'] ?? '') === 'admin';
    }

    public static function can(string $permission): bool
    {
        $user = self::user();
        if (!$user) {
            return false;
        }
        if ($user['role'] === 'admin') {
            return true;
        }
        return in_array($permission, $user['permissions'], true);
    }

    public static function authorize(string $permission): void
    {
        if (!self::can($permission)) {
            abort(403, 'Bu işlem için yetkiniz yok.');
        }
    }

    public static function allPermissions(): array
    {
        static $perms = null;
        return $perms ??= require APP_PATH . '/config/permissions.php';
    }

    public static function defaultStaffPermissions(): array
    {
        $out = [];
        foreach (self::allPermissions() as $group) {
            foreach ($group as $key => $def) {
                if (!empty($def['default'])) {
                    $out[] = $key;
                }
            }
        }
        return $out;
    }

    /** @return true|string true veya hata mesajı */
    public static function attempt(string $username, string $password, bool $remember): bool|string
    {
        $ip = client_ip();
        $failures = (int) DB::value(
            'SELECT COUNT(*) FROM login_attempts WHERE (ip = ? OR username = ?) AND created_at > (NOW() - INTERVAL ? MINUTE)',
            [$ip, $username, self::LOCK_MINUTES]
        );
        if ($failures >= self::MAX_ATTEMPTS) {
            return 'Çok fazla hatalı deneme. ' . self::LOCK_MINUTES . ' dakika sonra tekrar deneyin.';
        }

        $row = DB::one('SELECT * FROM users WHERE username = ? LIMIT 1', [$username]);
        if (!$row || !password_verify($password, $row['password_hash'])) {
            DB::insert('login_attempts', ['ip' => $ip, 'username' => mb_substr($username, 0, 60)]);
            Logger::log('auth.failed', 'Hatalı giriş denemesi: ' . $username, null, null, null);
            return 'Kullanıcı adı veya şifre hatalı.';
        }
        if (!(int) $row['is_active']) {
            return 'Hesabınız pasif durumda. Yönetici ile görüşün.';
        }

        if (password_needs_rehash($row['password_hash'], PASSWORD_DEFAULT)) {
            DB::update('users', ['password_hash' => password_hash($password, PASSWORD_DEFAULT)], 'id = :id', ['id' => $row['id']]);
        }

        DB::query('DELETE FROM login_attempts WHERE username = ? OR ip = ?', [$username, $ip]);
        self::loginUser((int) $row['id']);
        if ($remember) {
            self::issueRememberToken((int) $row['id']);
        }
        Logger::log('auth.login', 'Sisteme giriş yapıldı');
        return true;
    }

    public static function loginUser(int $id): void
    {
        session_regenerate_id(true);
        $_SESSION['user_id'] = $id;
        self::$user = self::loadUser($id);
        self::$resolved = true;
        DB::update('users', ['last_login_at' => date('Y-m-d H:i:s')], 'id = :id', ['id' => $id]);
    }

    public static function logout(): void
    {
        if (self::check()) {
            Logger::log('auth.logout', 'Oturum kapatıldı');
        }
        if (!empty($_COOKIE[self::REMEMBER_COOKIE])) {
            [$selector] = explode(':', (string) $_COOKIE[self::REMEMBER_COOKIE]) + [null];
            if ($selector) {
                DB::query('DELETE FROM user_tokens WHERE selector = ?', [$selector]);
            }
            self::setCookie('', time() - 3600);
        }
        $_SESSION = [];
        session_regenerate_id(true);
        self::$user = null;
    }

    public static function forgetAllDevices(int $userId): void
    {
        DB::query('DELETE FROM user_tokens WHERE user_id = ?', [$userId]);
    }

    private static function loadUser(int $id): ?array
    {
        $row = DB::one('SELECT id, name, username, email, phone, role, permissions, is_active FROM users WHERE id = ?', [$id]);
        if (!$row || !(int) $row['is_active']) {
            return null;
        }
        $row['permissions'] = json_decode((string) $row['permissions'], true) ?: [];
        return $row;
    }

    private static function issueRememberToken(int $userId): void
    {
        $selector = bin2hex(random_bytes(9));
        $validator = bin2hex(random_bytes(32));
        $expires = time() + self::REMEMBER_DAYS * 86400;
        DB::insert('user_tokens', [
            'user_id' => $userId,
            'selector' => $selector,
            'token_hash' => hash('sha256', $validator),
            'user_agent' => mb_substr((string) ($_SERVER['HTTP_USER_AGENT'] ?? ''), 0, 255),
            'expires_at' => date('Y-m-d H:i:s', $expires),
        ]);
        self::setCookie($selector . ':' . $validator, $expires);
    }

    private static function loginFromRememberCookie(): ?array
    {
        $cookie = (string) ($_COOKIE[self::REMEMBER_COOKIE] ?? '');
        if (!str_contains($cookie, ':')) {
            return null;
        }
        [$selector, $validator] = explode(':', $cookie, 2);
        $token = DB::one('SELECT * FROM user_tokens WHERE selector = ? AND expires_at > NOW()', [$selector]);
        if (!$token || !hash_equals($token['token_hash'], hash('sha256', $validator))) {
            self::setCookie('', time() - 3600);
            return null;
        }
        // Token her kullanımda yenilenir
        DB::query('DELETE FROM user_tokens WHERE id = ?', [$token['id']]);
        $user = self::loadUser((int) $token['user_id']);
        if (!$user) {
            return null;
        }
        session_regenerate_id(true);
        $_SESSION['user_id'] = $user['id'];
        self::issueRememberToken((int) $user['id']);
        return $user;
    }

    private static function setCookie(string $value, int $expires): void
    {
        $secure = (!empty($_SERVER['HTTPS']) && $_SERVER['HTTPS'] !== 'off');
        setcookie(self::REMEMBER_COOKIE, $value, [
            'expires' => $expires,
            'path' => '/',
            'secure' => $secure,
            'httponly' => true,
            'samesite' => 'Lax',
        ]);
    }
}
