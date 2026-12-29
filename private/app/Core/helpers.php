<?php

declare(strict_types=1);

use App\Core\Auth;
use App\Core\Csrf;
use App\Core\Env;
use App\Core\Settings;

function env(string $key, mixed $default = null): mixed
{
    return Env::get($key, $default);
}

function e(mixed $value): string
{
    return htmlspecialchars((string) ($value ?? ''), ENT_QUOTES | ENT_SUBSTITUTE, 'UTF-8');
}

function base_url(string $path = ''): string
{
    return rtrim((string) env('APP_URL', ''), '/') . '/' . ltrim($path, '/');
}

function url(string $path = ''): string
{
    return '/' . ltrim($path, '/');
}

function asset(string $path): string
{
    $file = PUBLIC_PATH . '/assets/' . ltrim($path, '/');
    $v = is_file($file) ? filemtime($file) : 0;
    return '/assets/' . ltrim($path, '/') . '?v=' . $v;
}

/** İkon: yalnız kullanılan ikonları içeren sprite (private/tools/build-icons.php üretir) */
function icon(string $name, string $class = ''): string
{
    static $sprite = null;
    $sprite ??= asset('vendor/icons/icons.svg');
    return sprintf(
        '<svg class="bi %s" aria-hidden="true"><use href="%s#%s"/></svg>',
        e($class),
        $sprite,
        e($name)
    );
}

function redirect(string $path): never
{
    header('Location: ' . (str_starts_with($path, 'http') ? $path : url($path)));
    exit;
}

function back(): never
{
    $ref = $_SERVER['HTTP_REFERER'] ?? '';
    $host = $_SERVER['HTTP_HOST'] ?? '';
    if ($ref !== '' && parse_url($ref, PHP_URL_HOST) === explode(':', $host)[0]) {
        header('Location: ' . $ref);
        exit;
    }
    redirect('/');
}

function input(string $key, mixed $default = null): mixed
{
    $val = $_POST[$key] ?? $_GET[$key] ?? $default;
    return is_string($val) ? trim($val) : $val;
}

function old(string $key, mixed $default = ''): mixed
{
    return $_SESSION['_old'][$key] ?? $default;
}

function csrf_field(): string
{
    return '<input type="hidden" name="_token" value="' . e(Csrf::token()) . '">';
}

function flash(string $type, string $message): void
{
    $_SESSION['_flash'][] = ['type' => $type, 'message' => $message];
}

function setting(string $key, mixed $default = null): mixed
{
    return Settings::get($key, $default);
}

/** Yüklenen firma logosu; yüklenmemişse boş (o zaman firma adı yazılır) */
function logo_url(): string
{
    $logo = (string) Settings::get('company.logo');
    return $logo !== '' && is_file(UPLOAD_PATH . '/' . $logo) ? '/uploads/' . $logo . '?v=' . filemtime(UPLOAD_PATH . '/' . $logo) : '';
}

function can(string $permission): bool
{
    return Auth::can($permission);
}

function user(): ?array
{
    return Auth::user();
}

function client_ip(): string
{
    return substr((string) ($_SERVER['REMOTE_ADDR'] ?? 'cli'), 0, 45);
}

function money(float|int|string|null $amount, string $currency = 'TL'): string
{
    $formatted = number_format((float) $amount, 2, ',', '.');
    return $currency === '' ? $formatted : $formatted . ' ' . $currency;
}

function parse_decimal(mixed $value): float
{
    // Sayı olarak gelen değerde nokta ondalıktır (Excel hücresi, hesaplanan tutar)
    if (is_int($value) || is_float($value)) {
        return (float) $value;
    }
    $value = str_replace([' ', "\u{00A0}"], '', trim((string) $value));
    if ($value === '') {
        return 0.0;
    }
    if (str_contains($value, ',')) {
        // 1.234,56 → 1234.56
        $value = str_replace(',', '.', str_replace('.', '', $value));
    } elseif (preg_match('/^-?[1-9]\d{0,2}(\.\d{3})+$/', $value)) {
        // Virgülsüz "1.500" veya "12.345.678" binlik ayraçtır; "0.085" ondalıktır
        $value = str_replace('.', '', $value);
    }
    return (float) $value;
}

function date_tr(?string $date, bool $withTime = false): string
{
    if (!$date) {
        return '';
    }
    $ts = strtotime($date);
    return $ts ? date($withTime ? 'd.m.Y H:i' : 'd.m.Y', $ts) : '';
}

function random_token(int $bytes = 32): string
{
    return rtrim(strtr(base64_encode(random_bytes($bytes)), '+/', '-_'), '=');
}

function format_bytes(int $bytes): string
{
    $units = ['B', 'KB', 'MB', 'GB'];
    $i = 0;
    $size = (float) $bytes;
    while ($size >= 1024 && $i < count($units) - 1) {
        $size /= 1024;
        $i++;
    }
    return number_format($size, $i === 0 ? 0 : 1, ',', '.') . ' ' . $units[$i];
}

function is_ajax(): bool
{
    return ($_SERVER['HTTP_X_REQUESTED_WITH'] ?? '') === 'XMLHttpRequest'
        || str_contains($_SERVER['HTTP_ACCEPT'] ?? '', 'application/json');
}

function json_response(mixed $data, int $status = 200): never
{
    http_response_code($status);
    header('Content-Type: application/json; charset=utf-8');
    echo json_encode($data, JSON_UNESCAPED_UNICODE);
    exit;
}

function abort(int $status, string $message = ''): never
{
    http_response_code($status);
    if (is_ajax()) {
        json_response(['error' => $message ?: 'Hata'], $status);
    }
    $view = $status === 403 ? 'errors/403' : 'errors/404';
    \App\Core\View::render($view, ['title' => $message ?: 'Hata', 'message' => $message], \App\Core\Auth::check() ? 'app' : 'auth');
    exit;
}

function normalize_iban(string $iban): string
{
    return strtoupper(preg_replace('/[^A-Za-z0-9]/', '', $iban));
}

function valid_iban(string $iban): bool
{
    $iban = normalize_iban($iban);
    if (!preg_match('/^[A-Z]{2}\d{2}[A-Z0-9]{10,30}$/', $iban)) {
        return false;
    }
    if (str_starts_with($iban, 'TR') && strlen($iban) !== 26) {
        return false;
    }
    $moved = substr($iban, 4) . substr($iban, 0, 4);
    $numeric = '';
    foreach (str_split($moved) as $ch) {
        $numeric .= ctype_alpha($ch) ? (string) (ord($ch) - 55) : $ch;
    }
    $mod = 0;
    foreach (str_split($numeric, 7) as $chunk) {
        $mod = (int) (($mod . $chunk) % 97);
    }
    return $mod === 1;
}

function format_iban(string $iban): string
{
    return trim(chunk_split(normalize_iban($iban), 4, ' '));
}

function strftime_tr(?int $ts = null): string
{
    $ts ??= time();
    $months = ['Ocak', 'Şubat', 'Mart', 'Nisan', 'Mayıs', 'Haziran', 'Temmuz', 'Ağustos', 'Eylül', 'Ekim', 'Kasım', 'Aralık'];
    $days = ['Pazar', 'Pazartesi', 'Salı', 'Çarşamba', 'Perşembe', 'Cuma', 'Cumartesi'];
    return date('j', $ts) . ' ' . $months[(int) date('n', $ts) - 1] . ' ' . date('Y', $ts) . ', ' . $days[(int) date('w', $ts)];
}

function device_name(string $ua): string
{
    $os = match (true) {
        str_contains($ua, 'iPhone') => 'iPhone',
        str_contains($ua, 'iPad') => 'iPad',
        str_contains($ua, 'Android') => 'Android',
        str_contains($ua, 'Windows') => 'Windows',
        str_contains($ua, 'Mac OS') => 'Mac',
        default => 'Bilinmeyen cihaz',
    };
    $browser = match (true) {
        str_contains($ua, 'Edg/') => 'Edge',
        str_contains($ua, 'CriOS') || str_contains($ua, 'Chrome') => 'Chrome',
        str_contains($ua, 'Firefox') => 'Firefox',
        str_contains($ua, 'Safari') => 'Safari',
        default => '',
    };
    return trim($os . ' · ' . $browser, ' ·');
}

/** WhatsApp için uluslararası numara (90XXXXXXXXXX) */
function phone_wa(?string $phone): ?string
{
    $d = preg_replace('/\D/', '', (string) $phone);
    if ($d === '') {
        return null;
    }
    if (str_starts_with($d, '0')) {
        $d = '90' . substr($d, 1);
    } elseif (strlen($d) === 10 && $d[0] === '5') {
        $d = '90' . $d;
    }
    // Türkiye'de yalnız cep numaraları (5xx) WhatsApp kullanır
    if (str_starts_with($d, '90')) {
        return preg_match('/^905\d{9}$/', $d) ? $d : null;
    }
    return strlen($d) >= 11 ? $d : null;
}

function phone_format(?string $phone): string
{
    $d = preg_replace('/\D/', '', (string) $phone);
    if (strlen($d) === 11 && $d[0] === '0') {
        return sprintf('%s %s %s %s', substr($d, 0, 4), substr($d, 4, 3), substr($d, 7, 2), substr($d, 9, 2));
    }
    if (strlen($d) === 10 && $d[0] === '5') {
        return sprintf('0%s %s %s %s', substr($d, 0, 3), substr($d, 3, 3), substr($d, 6, 2), substr($d, 8, 2));
    }
    return (string) $phone;
}

function qty_format(float|string|null $n): string
{
    return rtrim(rtrim(number_format((float) $n, 3, ',', '.'), '0'), ',');
}
