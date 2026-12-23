<?php

/**
 * Hostinge yüklenecek paketi hazırlar: deploy/barkod-sistemi-SURUM.zip
 *   php private/tools/build-package.php [çıktı klasörü]
 * Docker'da:  docker exec nalbur_web php -d open_basedir= /var/www/site/private/tools/build-package.php /tmp
 *             docker cp nalbur_web:/tmp/barkod-sistemi-1.0.0.zip deploy/
 *
 * Pakete girmeyenler: .env (canlı ayarları siz girersiniz), yüklenen dosyalar, yedekler,
 * oturum/önbellek/kayıt dosyaları, kullanılmayan PDF yazı tipleri, Bootstrap kaynak paketi.
 */

declare(strict_types=1);

$root = dirname(__DIR__, 2);
preg_match("/define\\('APP_VERSION', '([^']+)'\\)/", (string) file_get_contents($root . '/private/app/bootstrap.php'), $v);
$version = $v[1] ?? date('Ymd');
$outDir = rtrim($argv[1] ?? $root . '/deploy', '/');
@mkdir($outDir, 0775, true);
$target = $outDir . '/barkod-sistemi-' . $version . '.zip';
@unlink($target);

$skip = [
    '#^private/\.env$#',
    '#^private/storage/(backups|cache|logs|sessions)/(?!\.gitkeep$|\.htaccess$)#',
    '#^public_html/uploads/(?!\.htaccess$)#',
    '#^private/vendor/twbs(/|$)#',
    '#^private/vendor/mpdf/mpdf/ttfonts/(?!DejaVu)#',
    '#^private/tools/bootstrap-icons\.svg$#',
    '#(^|/)\.git(/|$)#',
    '#(^|/)(\.DS_Store|Thumbs\.db)$#',
];

$zip = new ZipArchive();
if ($zip->open($target, ZipArchive::CREATE) !== true) {
    exit("Paket oluşturulamadı: $target\n");
}
$count = 0;
$bytes = 0;
foreach (['public_html', 'private'] as $dir) {
    $it = new RecursiveIteratorIterator(new RecursiveDirectoryIterator($root . '/' . $dir, FilesystemIterator::SKIP_DOTS), RecursiveIteratorIterator::SELF_FIRST);
    foreach ($it as $file) {
        $rel = str_replace('\\', '/', substr($file->getPathname(), strlen($root) + 1));
        foreach ($skip as $re) {
            if (preg_match($re, $rel)) {
                continue 2;
            }
        }
        if ($file->isDir()) {
            $zip->addEmptyDir($rel);
        } else {
            $zip->addFile($file->getPathname(), $rel);
            $count++;
            $bytes += $file->getSize();
        }
    }
}
foreach (['LICENSE', 'UCUNCU-TARAF.md'] as $doc) {
    if (is_file($root . '/' . $doc)) {
        $zip->addFile($root . '/' . $doc, $doc);
        $count++;
    } else {
        fwrite(STDERR, "UYARI: $doc bulunamadı; lisans dosyası olmadan dağıtmayın.\n");
    }
}
$zip->close();
printf("%d dosya, %.1f MB (açılmış), paket %.1f MB -> %s\n", $count, $bytes / 1048576, filesize($target) / 1048576, $target);
