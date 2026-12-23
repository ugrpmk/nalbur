<?php

declare(strict_types=1);

namespace App\Core;

/**
 * database/migrations içindeki .sql dosyalarını sırayla çalıştırır.
 * SSH olmayan hostingde panelden (Sistem > Güncellemeler) tetiklenir.
 */
final class Migrator
{
    private static function dir(): string
    {
        return PRIVATE_PATH . '/database/migrations';
    }

    private static function ensureTable(): void
    {
        DB::pdo()->exec(
            'CREATE TABLE IF NOT EXISTS migrations (
                id INT UNSIGNED AUTO_INCREMENT PRIMARY KEY,
                name VARCHAR(190) NOT NULL UNIQUE,
                ran_at DATETIME NOT NULL DEFAULT CURRENT_TIMESTAMP
            ) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci'
        );
    }

    public static function all(): array
    {
        $files = glob(self::dir() . '/*.sql') ?: [];
        sort($files, SORT_STRING);
        return array_map('basename', $files);
    }

    public static function ran(): array
    {
        self::ensureTable();
        return DB::pdo()->query('SELECT name FROM migrations ORDER BY name')->fetchAll(\PDO::FETCH_COLUMN);
    }

    public static function pending(): array
    {
        return array_values(array_diff(self::all(), self::ran()));
    }

    /** @return string[] çalıştırılan dosyalar */
    public static function run(): array
    {
        $done = [];
        foreach (self::pending() as $name) {
            $sql = (string) file_get_contents(self::dir() . '/' . $name);
            foreach (self::split($sql) as $statement) {
                DB::pdo()->exec($statement);
            }
            DB::insert('migrations', ['name' => $name]);
            $done[] = $name;
        }
        return $done;
    }

    private static function split(string $sql): array
    {
        $lines = [];
        foreach (preg_split('/\R/', $sql) as $line) {
            if (str_starts_with(ltrim($line), '--')) {
                continue;
            }
            $lines[] = $line;
        }
        $parts = preg_split('/;\s*(\R|$)/', implode("\n", $lines));
        return array_values(array_filter(array_map('trim', $parts), fn ($s) => $s !== ''));
    }
}
