<?php

declare(strict_types=1);

namespace App\Services;

use App\Core\DB;
use App\Core\Settings;
use App\Core\Upload;

/**
 * Yüklenen görsellerin bakımı: ürün fotoğraflarını WebP'ye çevirip küçültür, küçük kopyasını üretir,
 * hiçbir kayda bağlı olmayan (silinmiş/değiştirilmiş) dosyaları siler. Veritabanında yalnız dosya yolu tutulur.
 */
final class ImageMaintenance
{
    public const PRODUCT_MAX = 800;
    public const PRODUCT_THUMB = 240;

    /** @return array{converted:int, thumbs:int, orphans:int, missing:int, freed:int} */
    public static function run(): array
    {
        $r = ['converted' => 0, 'thumbs' => 0, 'orphans' => 0, 'missing' => 0, 'freed' => 0];
        if (!function_exists('imagewebp')) {
            return $r;
        }

        foreach (DB::all('SELECT id, photo FROM products WHERE photo IS NOT NULL AND photo <> ""') as $p) {
            $path = UPLOAD_PATH . '/' . $p['photo'];
            if (!is_file($path)) {
                DB::update('products', ['photo' => null], 'id = :id', ['id' => $p['id']]);
                $r['missing']++;
                continue;
            }
            $info = @getimagesize($path);
            $isWebp = str_ends_with(strtolower($p['photo']), '.webp');
            $tooBig = $info && max($info[0], $info[1]) > self::PRODUCT_MAX;
            $thumbPath = UPLOAD_PATH . '/' . Upload::thumbName($p['photo']);
            if ($isWebp && !$tooBig && is_file($thumbPath)) {
                continue;
            }
            $src = self::load($path, $info[2] ?? 0);
            if (!$src) {
                continue;
            }
            $alpha = ($info[2] ?? 0) !== IMAGETYPE_JPEG;
            if (!$isWebp || $tooBig) {
                $before = (int) filesize($path);
                $rel = 'urunler/urun-' . $p['id'] . '-' . bin2hex(random_bytes(5)) . '.webp';
                if (Upload::write($src, $alpha, self::PRODUCT_MAX, UPLOAD_PATH . '/' . $rel, 'webp', 80)) {
                    Upload::write($src, $alpha, self::PRODUCT_THUMB, UPLOAD_PATH . '/' . Upload::thumbName($rel), 'webp', 72);
                    DB::update('products', ['photo' => $rel], 'id = :id', ['id' => $p['id']]);
                    Upload::delete($p['photo']);
                    $r['freed'] += max(0, $before - (int) filesize(UPLOAD_PATH . '/' . $rel));
                    $r['converted']++;
                }
            } elseif (Upload::write($src, $alpha, self::PRODUCT_THUMB, $thumbPath, 'webp', 72)) {
                $r['thumbs']++;
            }
            imagedestroy($src);
        }

        // Kayda bağlı olmayan dosyalar (1 saatten eski; o an yüklenmekte olanlara dokunulmaz)
        $used = [];
        foreach (DB::all('SELECT photo FROM products WHERE photo IS NOT NULL') as $x) {
            $used[$x['photo']] = true;
        }
        if (DB::tableExists('cheques')) {
            foreach (DB::all('SELECT photo FROM cheques WHERE photo IS NOT NULL') as $x) {
                $used[$x['photo']] = true;
            }
        }
        // Firma logosu ve uygulama ikonu
        foreach (['company.logo', 'company.icon'] as $key) {
            if ($file = (string) Settings::get($key)) {
                $used[$file] = true;
            }
        }
        foreach (array_keys($used) as $u) {
            $used[Upload::thumbName($u)] = true;
        }
        foreach (['urunler', 'cekler', 'firma'] as $folder) {
            $dir = UPLOAD_PATH . '/' . $folder;
            if (!is_dir($dir)) {
                continue;
            }
            foreach (new \DirectoryIterator($dir) as $f) {
                if (!$f->isFile() || $f->getFilename()[0] === '.') {
                    continue;
                }
                $rel = $folder . '/' . $f->getFilename();
                if (!isset($used[$rel]) && $f->getMTime() < time() - 3600) {
                    $r['freed'] += $f->getSize();
                    @unlink($f->getPathname());
                    $r['orphans']++;
                }
            }
        }
        return $r;
    }

    public static function summary(array $r): string
    {
        return sprintf('%d fotoğraf WebP\'ye çevrildi, %d küçük kopya üretildi, %d sahipsiz dosya silindi, %.1f MB yer açıldı',
            $r['converted'], $r['thumbs'], $r['orphans'], $r['freed'] / 1048576);
    }

    private static function load(string $path, int $type): ?\GdImage
    {
        $img = match ($type) {
            IMAGETYPE_JPEG => @imagecreatefromjpeg($path),
            IMAGETYPE_PNG => @imagecreatefrompng($path),
            IMAGETYPE_WEBP => @imagecreatefromwebp($path),
            default => false,
        };
        return $img ?: null;
    }
}
