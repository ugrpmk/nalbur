<?php

declare(strict_types=1);

namespace App\Core;

final class Logger
{
    /**
     * İşlem kaydı. $userId verilmezse oturumdaki kullanıcı kullanılır.
     */
    public static function log(
        string $action,
        string $description,
        ?string $entity = null,
        ?int $entityId = null,
        ?array $data = null,
        ?int $userId = null
    ): void {
        try {
            DB::insert('activity_logs', [
                'user_id' => $userId ?? (PHP_SAPI === 'cli' ? null : Auth::id()),
                'action' => mb_substr($action, 0, 60),
                'entity' => $entity,
                'entity_id' => $entityId,
                'description' => mb_substr($description, 0, 500),
                'data' => $data ? json_encode($data, JSON_UNESCAPED_UNICODE) : null,
                'ip' => client_ip(),
            ]);
        } catch (\Throwable $e) {
            error_log('Logger: ' . $e->getMessage());
        }
    }

    public static function cleanup(): int
    {
        $days = max(7, (int) Settings::get('log.retention_days'));
        $attemptDays = max(1, (int) Settings::get('log.login_attempt_retention_days'));
        $n = DB::query('DELETE FROM activity_logs WHERE created_at < (NOW() - INTERVAL ? DAY)', [$days])->rowCount();
        DB::query('DELETE FROM login_attempts WHERE created_at < (NOW() - INTERVAL ? DAY)', [$attemptDays]);
        DB::query('DELETE FROM user_tokens WHERE expires_at < NOW()');
        return $n;
    }
}
