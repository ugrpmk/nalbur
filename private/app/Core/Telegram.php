<?php

declare(strict_types=1);

namespace App\Core;

final class Telegram
{
    public static function isConfigured(): bool
    {
        return Settings::get('telegram.enabled') === '1'
            && Settings::get('telegram.bot_token') !== ''
            && Settings::get('telegram.chat_id') !== '';
    }

    public static function send(string $text): void
    {
        self::request('sendMessage', [
            'chat_id' => (string) Settings::get('telegram.chat_id'),
            'text' => $text,
            'parse_mode' => 'HTML',
            'disable_web_page_preview' => 'true',
        ]);
    }

    public static function sendDocument(string $path, string $caption = ''): void
    {
        self::request('sendDocument', [
            'chat_id' => (string) Settings::get('telegram.chat_id'),
            'caption' => $caption,
            'document' => new \CURLFile($path, 'application/octet-stream', basename($path)),
        ], 300);
    }

    /** Bota mesaj yazmış sohbetleri bulur: [chat_id => ad] */
    public static function findChats(): array
    {
        $json = self::request('getUpdates', [], 20, false);
        $chats = [];
        foreach (array_reverse($json['result'] ?? []) as $update) {
            $chat = $update['message']['chat'] ?? $update['channel_post']['chat'] ?? $update['my_chat_member']['chat'] ?? null;
            if ($chat) {
                $chats[(string) $chat['id']] = $chat['title'] ?? trim(($chat['first_name'] ?? '') . ' ' . ($chat['last_name'] ?? ''));
            }
        }
        return $chats;
    }

    private static function request(string $method, array $params, int $timeout = 20, bool $needChat = true): array
    {
        if ($needChat && !self::isConfigured()) {
            throw new \RuntimeException('Telegram ayarları yapılmamış veya kapalı.');
        }
        if (Settings::get('telegram.bot_token') === '') {
            throw new \RuntimeException('Telegram ayarları yapılmamış.');
        }
        $token = (string) Settings::get('telegram.bot_token');
        $ch = curl_init('https://api.telegram.org/bot' . $token . '/' . $method);
        curl_setopt_array($ch, [
            CURLOPT_POST => true,
            CURLOPT_POSTFIELDS => $params,
            CURLOPT_RETURNTRANSFER => true,
            CURLOPT_TIMEOUT => $timeout,
            CURLOPT_CONNECTTIMEOUT => 10,
        ]);
        $body = curl_exec($ch);
        $err = curl_error($ch);
        curl_close($ch);
        if ($body === false) {
            throw new \RuntimeException('Telegram bağlantı hatası: ' . $err);
        }
        $json = json_decode((string) $body, true) ?: [];
        if (empty($json['ok'])) {
            throw new \RuntimeException('Telegram hatası: ' . ($json['description'] ?? 'bilinmeyen'));
        }
        return $json;
    }
}
