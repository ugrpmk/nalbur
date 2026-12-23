<?php

declare(strict_types=1);

namespace App\Services;

use App\Core\Settings;

/**
 * Firmaya özel uygulama ikonu (ana ekran, sekme, bildirim).
 * Öncelik: Ayarlar > Firma'dan yüklenen ikon; yoksa beyaz zemin üzerinde logo; o da yoksa firma adının baş harfi.
 * Üretilen PNG'ler storage/cache içinde saklanır; firma adı ya da logo değişince yenisi üretilir.
 */
final class AppIcon
{
    public const SIZES = [32, 180, 192, 512];
    private const DARK = [0x26, 0x28, 0x2c];
    private const ACCENT = [0xe0, 0x7a, 0x1f];

    public static function url(int $size): string
    {
        return '/uygulama-ikonu/' . $size . '.png?v=' . self::version();
    }

    /** Firma adı ve logo değişince değişen kısa imza */
    public static function version(): string
    {
        $logo = self::logoPath();
        $icon = self::iconPath();
        return substr(md5(self::name() . '|' . ($logo ? $logo . filemtime($logo) : '')
            . '|' . ($icon ? $icon . filemtime($icon) : '') . '|3'), 0, 10);
    }

    /** İstenen boyuttaki ikon dosyası (gerekirse üretir) */
    public static function file(int $size): string
    {
        if (!in_array($size, self::SIZES, true)) {
            $size = 192;
        }
        $dir = STORAGE_PATH . '/cache';
        $ver = self::version();
        $path = $dir . '/ikon-' . $ver . '-' . $size . '.png';
        if (!is_file($path)) {
            foreach (glob($dir . '/ikon-*.png') ?: [] as $old) {
                if (!str_contains($old, '/ikon-' . $ver . '-')) {
                    @unlink($old);
                }
            }
            $im = self::render($size);
            imagepng($im, $path . '.tmp', 9);
            imagedestroy($im);
            @rename($path . '.tmp', $path);
        }
        return $path;
    }

    private static function name(): string
    {
        return trim((string) Settings::get('company.name')) ?: 'Barkod Sistemi';
    }

    private static function logoPath(): ?string
    {
        $logo = (string) Settings::get('company.logo');
        return $logo !== '' && is_file(UPLOAD_PATH . '/' . $logo) ? UPLOAD_PATH . '/' . $logo : null;
    }

    private static function iconPath(): ?string
    {
        $icon = (string) Settings::get('company.icon');
        return $icon !== '' && is_file(UPLOAD_PATH . '/' . $icon) ? UPLOAD_PATH . '/' . $icon : null;
    }

    private static function render(int $size): \GdImage
    {
        // Yüklenen hazır ikon: kareye kırpılıp tam alana yerleştirilir
        $icon = self::iconPath();
        $src = $icon ? @imagecreatefromstring((string) file_get_contents($icon)) : false;
        if ($src) {
            $out = imagecreatetruecolor($size, $size);
            imagefill($out, 0, 0, imagecolorallocate($out, 255, 255, 255));
            imagealphablending($out, true);
            $w = imagesx($src);
            $h = imagesy($src);
            $side = min($w, $h);
            imagecopyresampled($out, $src, 0, 0, (int) (($w - $side) / 2), (int) (($h - $side) / 2), $size, $size, $side, $side);
            imagedestroy($src);
            return $out;
        }

        // Büyük çizip küçültmek kenarları yumuşatır
        $ss = $size < 128 ? 8 : 2;
        $S = $size * $ss;
        $im = imagecreatetruecolor($S, $S);
        imagealphablending($im, true);

        $logo = self::logoPath();
        $src = $logo ? @imagecreatefromstring((string) file_get_contents($logo)) : false;
        if ($src) {
            imagefill($im, 0, 0, imagecolorallocate($im, 255, 255, 255));
            // Telefonların yuvarlak/kare maskesinde kesilmesin: güvenli alanın içine sığdır
            $boxW = $S * ($size <= 32 ? 0.9 : 0.66);
            $boxH = $S * ($size <= 32 ? 0.9 : 0.5);
            $w = imagesx($src);
            $h = imagesy($src);
            $k = min($boxW / $w, $boxH / $h);
            $dw = (int) round($w * $k);
            $dh = (int) round($h * $k);
            imagecopyresampled($im, $src, (int) (($S - $dw) / 2), (int) (($S - $dh) / 2), 0, 0, $dw, $dh, $w, $h);
            imagedestroy($src);
        } else {
            imagefill($im, 0, 0, imagecolorallocate($im, ...self::DARK));
            $letter = mb_substr(self::name(), 0, 1);
            $letter = $letter === 'i' ? 'İ' : mb_strtoupper($letter);
            $font = PRIVATE_PATH . '/vendor/mpdf/mpdf/ttfonts/DejaVuSans-Bold.ttf';
            $color = imagecolorallocate($im, ...self::ACCENT);
            if (is_file($font)) {
                $pt = $S * 0.5;
                $b = imagettfbbox($pt, 0, $font, $letter);
                $tw = $b[2] - $b[0];
                $th = $b[1] - $b[7];
                imagettftext($im, $pt, 0, (int) (($S - $tw) / 2 - $b[0]), (int) (($S + $th) / 2 - $b[1]), $color, $font, $letter);
            } else {
                imagefilledrectangle($im, (int) ($S * .3), (int) ($S * .3), (int) ($S * .7), (int) ($S * .7), $color);
            }
            // Altta ince turuncu çizgi: harf tek başına kalmasın
            if ($size > 32) imagefilledrectangle($im, (int) ($S * .3), (int) ($S * .8), (int) ($S * .7), (int) ($S * .8 + max(1, $S * .025)), $color);
        }

        if ($ss === 1) {
            return $im;
        }
        $out = imagecreatetruecolor($size, $size);
        imagecopyresampled($out, $im, 0, 0, 0, 0, $size, $size, $S, $S);
        imagedestroy($im);
        return $out;
    }
}
