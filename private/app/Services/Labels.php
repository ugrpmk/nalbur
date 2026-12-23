<?php

declare(strict_types=1);

namespace App\Services;

/**
 * Raf ve barkod etiketi kâğıt ölçüleri (mm).
 * A4 hazır etiket kâğıtları: sütun × satır, etiket boyu, sayfa kenar boşlukları ve etiket aralıkları.
 * Rulo: etiket yazıcısı, her etiket ayrı sayfa.
 */
final class Labels
{
    public const PAPERS = [
        'a4-24' => ['label' => 'A4 · 24 etiket (3×8, 70×37 mm)', 'cols' => 3, 'rows' => 8, 'w' => 70, 'h' => 37, 'top' => 0.5, 'left' => 0, 'gx' => 0, 'gy' => 0],
        'a4-21' => ['label' => 'A4 · 21 etiket (3×7, 70×42,3 mm)', 'cols' => 3, 'rows' => 7, 'w' => 70, 'h' => 42.3, 'top' => 0.4, 'left' => 0, 'gx' => 0, 'gy' => 0],
        'a4-14' => ['label' => 'A4 · 14 etiket (2×7, 99,1×38,1 mm)', 'cols' => 2, 'rows' => 7, 'w' => 99.1, 'h' => 38.1, 'top' => 15.1, 'left' => 4.6, 'gx' => 2.5, 'gy' => 0],
        'a4-40' => ['label' => 'A4 · 40 etiket (4×10, 52,5×29,7 mm)', 'cols' => 4, 'rows' => 10, 'w' => 52.5, 'h' => 29.7, 'top' => 0, 'left' => 0, 'gx' => 0, 'gy' => 0],
        'a4-65' => ['label' => 'A4 · 65 etiket (5×13, 38,1×21,2 mm)', 'cols' => 5, 'rows' => 13, 'w' => 38.1, 'h' => 21.2, 'top' => 10.7, 'left' => 4.7, 'gx' => 2.5, 'gy' => 0],
        'roll-40x30' => ['label' => 'Etiket yazıcısı · 40×30 mm', 'cols' => 1, 'rows' => 1, 'w' => 40, 'h' => 30, 'top' => 0, 'left' => 0, 'gx' => 0, 'gy' => 0],
        'roll-50x30' => ['label' => 'Etiket yazıcısı · 50×30 mm', 'cols' => 1, 'rows' => 1, 'w' => 50, 'h' => 30, 'top' => 0, 'left' => 0, 'gx' => 0, 'gy' => 0],
        'roll-58x40' => ['label' => 'Etiket yazıcısı · 58×40 mm', 'cols' => 1, 'rows' => 1, 'w' => 58, 'h' => 40, 'top' => 0, 'left' => 0, 'gx' => 0, 'gy' => 0],
        'roll-100x50' => ['label' => 'Etiket yazıcısı · 100×50 mm', 'cols' => 1, 'rows' => 1, 'w' => 100, 'h' => 50, 'top' => 0, 'left' => 0, 'gx' => 0, 'gy' => 0],
    ];

    public const TEMPLATES = [
        'shelf' => 'Raf fiyat etiketi',
        'barcode' => 'Ürün barkod etiketi',
    ];

    public static function isRoll(string $paper): bool
    {
        return str_starts_with($paper, 'roll-');
    }
}
