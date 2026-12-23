<?php

declare(strict_types=1);

namespace App\Services;

use App\Core\DB;
use App\Core\Settings;
use App\Core\View;
use chillerlan\QRCode\Output\QRGdImagePNG;
use chillerlan\QRCode\QRCode;
use chillerlan\QRCode\QROptions;
use Mpdf\Mpdf;

/**
 * PDF belgeler (ekstre, teklif...) ve karekod.
 */
final class Documents
{
    public static function qrDataUri(string $text, int $scale = 6): string
    {
        $options = new QROptions([
            'outputInterface' => QRGdImagePNG::class,
            'outputBase64' => true,
            'scale' => $scale,
            'quietzoneSize' => 1,
            'eccLevel' => \chillerlan\QRCode\Common\EccLevel::M,
        ]);
        return (new QRCode($options))->render($text);
    }

    /** Belgelerde gösterilebilecek banka hesapları (seçilenler veya varsayılanlar) */
    public static function banks(?array $ids = null): array
    {
        if ($ids !== null) {
            $ids = array_values(array_filter(array_map('intval', $ids)));
            if (!$ids) {
                return [];
            }
            $in = implode(',', array_fill(0, count($ids), '?'));
            return DB::all("SELECT * FROM bank_accounts WHERE is_active = 1 AND id IN ($in) ORDER BY sort_order, bank_name", $ids);
        }
        return DB::all('SELECT * FROM bank_accounts WHERE is_active = 1 AND show_on_documents = 1 ORDER BY is_default DESC, sort_order, bank_name');
    }

    public static function company(): array
    {
        $logo = (string) Settings::get('company.logo');
        $logoPath = $logo !== '' && is_file(UPLOAD_PATH . '/' . $logo) ? UPLOAD_PATH . '/' . $logo : null;
        return [
            'name' => (string) Settings::get('company.name'),
            'title' => (string) (Settings::get('company.title') ?: Settings::get('company.name')),
            'address' => (string) Settings::get('company.address'),
            'phone' => (string) Settings::get('company.phone'),
            'email' => (string) Settings::get('company.email'),
            'tax_office' => (string) Settings::get('company.tax_office'),
            'tax_number' => (string) Settings::get('company.tax_number'),
            'footer_note' => (string) Settings::get('company.footer_note'),
            'logo_path' => $logoPath ? self::pdfImage($logoPath) : null,
        ];
    }

    /** mPDF webp desteklemediği için PNG'ye çevirir (önbellekli) */
    private static function pdfImage(string $path): string
    {
        if (!str_ends_with(strtolower($path), '.webp')) {
            return $path;
        }
        $cache = STORAGE_PATH . '/cache/pdf-' . md5($path . filemtime($path)) . '.png';
        if (!is_file($cache)) {
            $img = @imagecreatefromwebp($path);
            if (!$img) {
                return $path;
            }
            imagesavealpha($img, true);
            imagepng($img, $cache);
            imagedestroy($img);
        }
        return $cache;
    }

    public static function pdf(string $view, array $data, string $title): string
    {
        $tmp = STORAGE_PATH . '/cache/mpdf';
        if (!is_dir($tmp)) {
            mkdir($tmp, 0750, true);
        }
        $mpdf = new Mpdf([
            'mode' => 'utf-8',
            'format' => 'A4',
            'margin_left' => 12,
            'margin_right' => 12,
            'margin_top' => 12,
            'margin_bottom' => 16,
            'default_font' => 'dejavusans',
            'default_font_size' => 9,
            'tempDir' => $tmp,
        ]);
        $mpdf->SetTitle($title);
        $mpdf->SetAuthor((string) Settings::get('company.name'));
        $mpdf->SetCreator((string) Settings::get('company.name'));
        $mpdf->SetFooter('{PAGENO} / {nbpg}');
        $mpdf->WriteHTML(View::partial($view, $data + ['company' => self::company()]));
        return $mpdf->Output('', 'S');
    }

    public static function sendPdf(string $content, string $filename, bool $download = false): never
    {
        header('Content-Type: application/pdf');
        header('Content-Disposition: ' . ($download ? 'attachment' : 'inline') . '; filename="' . $filename . '"');
        header('Content-Length: ' . strlen($content));
        header('Cache-Control: private, no-store');
        echo $content;
        exit;
    }

    public static function slug(string $s): string
    {
        $s = strtr($s, ['ı' => 'i', 'İ' => 'I', 'ğ' => 'g', 'Ğ' => 'G', 'ü' => 'u', 'Ü' => 'U', 'ş' => 's', 'Ş' => 'S', 'ö' => 'o', 'Ö' => 'O', 'ç' => 'c', 'Ç' => 'C']);
        return trim(preg_replace('/[^A-Za-z0-9]+/', '-', $s), '-') ?: 'belge';
    }
}
