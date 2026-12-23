<?php

/**
 * Uygulamada kullanılan ikonlardan küçük bir SVG sprite üretir.
 * Kaynak: private/tools/bootstrap-icons.svg (tam set)
 * Çıktı:  public_html/assets/vendor/icons/icons.svg
 * Yeni bir ikon kullanınca yeniden çalıştırın:  php private/tools/build-icons.php
 */

declare(strict_types=1);

$root = dirname(__DIR__, 2);
$source = __DIR__ . '/bootstrap-icons.svg';
$target = $root . '/public_html/assets/vendor/icons/icons.svg';

$svg = file_get_contents($source);
preg_match_all('#<symbol\b[^>]*\bid="([^"]+)"[^>]*>.*?</symbol>#s', $svg, $m, PREG_SET_ORDER);
$symbols = [];
foreach ($m as $s) {
    $symbols[$s[1]] = $s[0];
}

// Koddaki tırnak içi tüm kelimeler; sprite'ta karşılığı olanlar kullanılmış sayılır
$used = [];
$it = new RecursiveIteratorIterator(new RecursiveDirectoryIterator($root . '/private/app', FilesystemIterator::SKIP_DOTS));
foreach ($it as $file) {
    if ($file->getExtension() !== 'php') {
        continue;
    }
    preg_match_all('#[\'"]([a-z0-9]+(?:-[a-z0-9]+)*)[\'"]#', file_get_contents($file->getPathname()), $w);
    foreach ($w[1] as $name) {
        if (isset($symbols[$name])) {
            $used[$name] = true;
        }
    }
}
ksort($used);

$out = '<svg xmlns="http://www.w3.org/2000/svg">' . implode('', array_map(fn ($n) => $symbols[$n], array_keys($used))) . '</svg>';
file_put_contents($target, $out);
printf("%d ikon, %s KB -> %s\n", count($used), number_format(strlen($out) / 1024, 1), $target);
