<?php

declare(strict_types=1);

namespace App\Core;

use PHPMailer\PHPMailer\PHPMailer;

final class Mailer
{
    public static function isConfigured(): bool
    {
        return Settings::get('mail.enabled') === '1'
            && Settings::get('mail.host') !== ''
            && Settings::get('mail.from_address') !== '';
    }

    /**
     * @param string|string[] $to
     * @param array<int, array{path:string, name?:string}> $attachments
     */
    public static function send(string|array $to, string $subject, string $html, array $attachments = []): void
    {
        if (!self::isConfigured()) {
            throw new \RuntimeException('E-posta ayarları yapılmamış.');
        }
        $mail = new PHPMailer(true);
        $mail->isSMTP();
        $mail->CharSet = 'UTF-8';
        $mail->Host = (string) Settings::get('mail.host');
        $mail->Port = (int) Settings::get('mail.port');
        $enc = (string) Settings::get('mail.encryption');
        if ($enc === 'ssl') {
            $mail->SMTPSecure = PHPMailer::ENCRYPTION_SMTPS;
        } elseif ($enc === 'tls') {
            $mail->SMTPSecure = PHPMailer::ENCRYPTION_STARTTLS;
        } else {
            $mail->SMTPSecure = '';
            $mail->SMTPAutoTLS = false;
        }
        $username = (string) Settings::get('mail.username');
        if ($username !== '') {
            $mail->SMTPAuth = true;
            $mail->Username = $username;
            $mail->Password = (string) Settings::get('mail.password');
        }
        $mail->Timeout = 20;
        $mail->setFrom(
            (string) Settings::get('mail.from_address'),
            (string) (Settings::get('mail.from_name') ?: Settings::get('company.name'))
        );
        foreach ((array) $to as $address) {
            foreach (preg_split('/[,;\s]+/', (string) $address) as $a) {
                if (filter_var($a, FILTER_VALIDATE_EMAIL)) {
                    $mail->addAddress($a);
                }
            }
        }
        foreach ($attachments as $att) {
            $mail->addAttachment($att['path'], $att['name'] ?? '');
        }
        $mail->isHTML(true);
        $mail->Subject = $subject;
        $mail->Body = self::wrap($subject, $html);
        $mail->AltBody = trim(strip_tags(str_replace(['<br>', '<br/>', '</p>', '</li>'], "\n", $html)));
        $mail->send();
    }

    /** Bildirim adresine gönderir (ayarlardaki "bildirim e-postası") */
    public static function notify(string $subject, string $html, array $attachments = []): void
    {
        $to = (string) (Settings::get('mail.notify_to') ?: Settings::get('mail.from_address'));
        self::send($to, $subject, $html, $attachments);
    }

    private static function wrap(string $title, string $body): string
    {
        $company = e(Settings::get('company.name'));
        return '<div style="font-family:Arial,sans-serif;background:#f1f2f4;padding:24px">'
            . '<div style="max-width:560px;margin:auto;background:#fff;border-radius:6px;overflow:hidden">'
            . '<div style="background:#2b2d31;color:#fff;padding:14px 20px;font-weight:bold">' . $company . '</div>'
            . '<div style="padding:20px;color:#222;font-size:14px;line-height:1.5">'
            . '<h3 style="margin-top:0">' . e($title) . '</h3>' . $body . '</div></div></div>';
    }
}
