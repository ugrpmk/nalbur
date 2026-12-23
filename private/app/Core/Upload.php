<?php

declare(strict_types=1);

namespace App\Core;

/**
 * Görsel yükleme: uzantı + MIME + gerçek görsel kontrolü, yeniden boyutlandırma ve WebP/JPEG/PNG kaydı.
 */
final class Upload
{
    private const MAX_BYTES = 10 * 1024 * 1024;
    private const MIMES = ['image/jpeg' => 'jpg', 'image/png' => 'png', 'image/webp' => 'webp'];

    /**
     * @return string uploads klasörüne göre göreli yol (ör. firma/logo-ab12cd.png)
     */
    public static function image(array $file, string $folder, string $prefix, int $maxSize = 1600, int $thumb = 0): string
    {
        if (($file['error'] ?? UPLOAD_ERR_NO_FILE) !== UPLOAD_ERR_OK) {
            throw new \RuntimeException(self::errorMessage((int) ($file['error'] ?? UPLOAD_ERR_NO_FILE)));
        }
        if ($file['size'] > self::MAX_BYTES) {
            throw new \RuntimeException('Dosya çok büyük (en fazla 10 MB).');
        }
        $mime = (new \finfo(FILEINFO_MIME_TYPE))->file($file['tmp_name']);
        if (!isset(self::MIMES[$mime])) {
            throw new \RuntimeException('Sadece JPG, PNG veya WEBP görsel yükleyebilirsiniz.');
        }
        $info = @getimagesize($file['tmp_name']);
        if ($info === false) {
            throw new \RuntimeException('Dosya geçerli bir görsel değil.');
        }

        $folder = preg_replace('/[^a-z0-9_-]/', '', strtolower($folder));
        $dir = UPLOAD_PATH . '/' . $folder;
        if (!is_dir($dir)) {
            mkdir($dir, 0755, true);
        }

        $src = match ($mime) {
            'image/jpeg' => @imagecreatefromjpeg($file['tmp_name']),
            'image/png' => @imagecreatefrompng($file['tmp_name']),
            'image/webp' => @imagecreatefromwebp($file['tmp_name']),
        };
        if (!$src) {
            throw new \RuntimeException('Görsel okunamadı.');
        }
        if ($mime === 'image/jpeg') {
            $src = self::fixOrientation($src, $file['tmp_name']);
        }

        $keepAlpha = $mime !== 'image/jpeg';
        $ext = function_exists('imagewebp') ? 'webp' : ($keepAlpha ? 'png' : 'jpg');
        $name = $prefix . '-' . bin2hex(random_bytes(5)) . '.' . $ext;
        $target = $dir . '/' . $name;
        $ok = self::write($src, $keepAlpha, $maxSize, $target, $ext, 80);
        if ($ok && $thumb > 0) {
            // Liste ve hızlı satış için küçük kopya: ad_k.webp
            self::write($src, $keepAlpha, $thumb, $dir . '/' . self::thumbName($name), $ext, 72);
        }
        imagedestroy($src);
        if (!$ok) {
            throw new \RuntimeException('Görsel kaydedilemedi.');
        }
        return $folder . '/' . $name;
    }

    /** Görseli en uzun kenarı $max olacak şekilde küçültüp kaydeder */
    public static function write(\GdImage $src, bool $keepAlpha, int $max, string $target, string $ext = 'webp', int $quality = 80): bool
    {
        $w = imagesx($src);
        $h = imagesy($src);
        $scale = min(1, $max / max($w, $h));
        $nw = max(1, (int) round($w * $scale));
        $nh = max(1, (int) round($h * $scale));
        $dst = imagecreatetruecolor($nw, $nh);
        if ($keepAlpha) {
            imagealphablending($dst, false);
            imagesavealpha($dst, true);
        }
        imagecopyresampled($dst, $src, 0, 0, 0, 0, $nw, $nh, $w, $h);
        $ok = match ($ext) {
            'webp' => imagewebp($dst, $target, $quality),
            'png' => imagepng($dst, $target, 6),
            default => imagejpeg($dst, $target, $quality + 5),
        };
        imagedestroy($dst);
        return $ok;
    }

    /** Küçük kopyanın dosya adı (urun-1-ab12.webp → urun-1-ab12_k.webp) */
    public static function thumbName(string $path): string
    {
        return preg_replace('/(\.[a-z0-9]+)$/i', '_k$1', $path);
    }

    /** Küçük kopya varsa onun, yoksa asıl görselin adresi */
    public static function thumbUrl(?string $relative): string
    {
        if (!$relative) {
            return '';
        }
        $t = self::thumbName($relative);
        return is_file(UPLOAD_PATH . '/' . ltrim($t, '/')) ? self::url($t) : self::url($relative);
    }

    public static function delete(string $relative): void
    {
        $relative = str_replace(['..', '\\'], '', $relative);
        foreach ([$relative, self::thumbName($relative)] as $rel) {
            $path = UPLOAD_PATH . '/' . ltrim($rel, '/');
            if ($rel !== '' && is_file($path)) {
                @unlink($path);
            }
        }
    }

    public static function url(?string $relative): string
    {
        return $relative ? '/uploads/' . ltrim($relative, '/') : '';
    }

    private static function fixOrientation(\GdImage $img, string $path): \GdImage
    {
        if (!function_exists('exif_read_data')) {
            return $img;
        }
        $exif = @exif_read_data($path);
        $angle = match ((int) ($exif['Orientation'] ?? 1)) {
            3 => 180,
            6 => -90,
            8 => 90,
            default => 0,
        };
        return $angle ? (imagerotate($img, $angle, 0) ?: $img) : $img;
    }

    private static function errorMessage(int $code): string
    {
        return match ($code) {
            UPLOAD_ERR_INI_SIZE, UPLOAD_ERR_FORM_SIZE => 'Dosya çok büyük.',
            UPLOAD_ERR_NO_FILE => 'Dosya seçilmedi.',
            default => 'Dosya yüklenemedi (kod ' . $code . ').',
        };
    }
}
