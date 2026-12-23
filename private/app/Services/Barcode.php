<?php

declare(strict_types=1);

namespace App\Services;

/**
 * Etiketler için SVG barkod: 13 haneli geçerli kodlar EAN-13, diğerleri Code 128 (B).
 */
final class Barcode
{
    private const EAN_L = ['0001101', '0011001', '0010011', '0111101', '0100011', '0110001', '0101111', '0111011', '0110111', '0001011'];
    private const EAN_G = ['0100111', '0110011', '0011011', '0100001', '0011101', '0111001', '0000101', '0010001', '0001001', '0010111'];
    private const EAN_R = ['1110010', '1100110', '1101100', '1000010', '1011100', '1001110', '1010000', '1000100', '1001000', '1110100'];
    private const EAN_PARITY = ['LLLLLL', 'LLGLGG', 'LLGGLG', 'LLGGGL', 'LGLLGG', 'LGGLLG', 'LGGGLL', 'LGLGLG', 'LGLGGL', 'LGGLGL'];

    private const C128 = [
        '212222', '222122', '222221', '121223', '121322', '131222', '122213', '122312', '132212', '221213',
        '221312', '231212', '112232', '122132', '122231', '113222', '123122', '123221', '223211', '221132',
        '221231', '213212', '223112', '312131', '311222', '321122', '321221', '312212', '322112', '322211',
        '212123', '212321', '232121', '111323', '131123', '131321', '112313', '132113', '132311', '211313',
        '231113', '231311', '112133', '112331', '132131', '113123', '113321', '133121', '313121', '211331',
        '231131', '213113', '213311', '213131', '311123', '311321', '331121', '312113', '312311', '332111',
        '314111', '221411', '431111', '111224', '111422', '121124', '121421', '141122', '141221', '112214',
        '112412', '122114', '122411', '142112', '142211', '241211', '221114', '413111', '241112', '134111',
        '111242', '121142', '121241', '114212', '124112', '124211', '411212', '421112', '421211', '212141',
        '214121', '412121', '111143', '111341', '131141', '114113', '114311', '411113', '411311', '113141',
        '114131', '311141', '411131', '211412', '211214', '211232', '2331112',
    ];

    public static function isEan13(string $code): bool
    {
        return (bool) preg_match('/^\d{13}$/', $code) && ProductCodes::ean13Check(substr($code, 0, 12)) === (int) $code[12];
    }

    /** Barkod SVG'si; kod yazdırılamıyorsa null */
    public static function svg(string $code, float $height = 40): ?string
    {
        $code = trim($code);
        if ($code === '') {
            return null;
        }
        if (self::isEan13($code)) {
            return self::render(self::ean13($code), $height, 9);
        }
        $mods = self::code128($code);
        return $mods === null ? null : self::render($mods, $height, 10);
    }

    /**
     * EAN-13 modülleri: '1' çizgi, '0' boşluk, 'g' uzun koruma çizgisi
     */
    private static function ean13(string $code): string
    {
        $parity = self::EAN_PARITY[(int) $code[0]];
        $out = 'g0g';
        for ($i = 1; $i <= 6; $i++) {
            $d = (int) $code[$i];
            $out .= $parity[$i - 1] === 'L' ? self::EAN_L[$d] : self::EAN_G[$d];
        }
        $out .= '0g0g0';
        for ($i = 7; $i <= 12; $i++) {
            $out .= self::EAN_R[(int) $code[$i]];
        }
        return $out . 'g0g';
    }

    /** Code 128 B; ASCII 32–126 dışındaki karakterler desteklenmez */
    private static function code128(string $code): ?string
    {
        if (!preg_match('/^[\x20-\x7E]{1,40}$/', $code)) {
            return null;
        }
        $values = [104];
        foreach (str_split($code) as $ch) {
            $values[] = ord($ch) - 32;
        }
        $sum = 104;
        foreach (array_slice($values, 1) as $i => $v) {
            $sum += $v * ($i + 1);
        }
        $values[] = $sum % 103;
        $values[] = 106;
        $out = '';
        foreach ($values as $v) {
            $bar = true;
            foreach (str_split(self::C128[$v]) as $w) {
                $out .= str_repeat($bar ? '1' : '0', (int) $w);
                $bar = !$bar;
            }
        }
        return $out;
    }

    private static function render(string $mods, float $height, int $quiet): string
    {
        $width = strlen($mods) + $quiet * 2;
        $guard = $height + 5;
        $hasGuard = str_contains($mods, 'g');
        $rects = '';
        $len = strlen($mods);
        for ($i = 0; $i < $len;) {
            $m = $mods[$i];
            if ($m === '0') {
                $i++;
                continue;
            }
            $j = $i;
            while ($j < $len && $mods[$j] === $m) {
                $j++;
            }
            $h = $m === 'g' ? $guard : $height;
            $rects .= sprintf('<rect x="%d" y="0" width="%d" height="%s"/>', $i + $quiet, $j - $i, $h);
            $i = $j;
        }
        $totalH = $hasGuard ? $guard : $height;
        return sprintf('<svg class="bc" xmlns="http://www.w3.org/2000/svg" viewBox="0 0 %d %s" preserveAspectRatio="none" shape-rendering="crispEdges" aria-hidden="true">%s</svg>', $width, $totalH, $rects);
    }
}
