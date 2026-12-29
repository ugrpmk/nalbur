<?php

declare(strict_types=1);

namespace App\Core;

use PDO;
use PDOStatement;

final class DB
{
    private static ?PDO $pdo = null;

    public static function pdo(): PDO
    {
        if (self::$pdo === null) {
            $dsn = sprintf(
                'mysql:host=%s;port=%s;dbname=%s;charset=utf8mb4',
                env('DB_HOST', 'localhost'),
                env('DB_PORT', '3306'),
                env('DB_NAME', '')
            );
            self::$pdo = new PDO($dsn, (string) env('DB_USER', ''), (string) env('DB_PASS', ''), [
                PDO::ATTR_ERRMODE => PDO::ERRMODE_EXCEPTION,
                PDO::ATTR_DEFAULT_FETCH_MODE => PDO::FETCH_ASSOC,
                PDO::ATTR_EMULATE_PREPARES => false,
                PDO::MYSQL_ATTR_INIT_COMMAND => "SET NAMES utf8mb4 COLLATE utf8mb4_unicode_ci, time_zone = '+03:00'",
            ]);
        }
        return self::$pdo;
    }

    public static function query(string $sql, array $params = []): PDOStatement
    {
        $stmt = self::pdo()->prepare($sql);
        $stmt->execute($params);
        return $stmt;
    }

    public static function all(string $sql, array $params = []): array
    {
        return self::query($sql, $params)->fetchAll();
    }

    public static function one(string $sql, array $params = []): ?array
    {
        $row = self::query($sql, $params)->fetch();
        return $row === false ? null : $row;
    }

    public static function value(string $sql, array $params = []): mixed
    {
        $val = self::query($sql, $params)->fetchColumn();
        return $val === false ? null : $val;
    }

    public static function insert(string $table, array $data): int
    {
        $cols = array_keys($data);
        $sql = sprintf(
            'INSERT INTO `%s` (%s) VALUES (%s)',
            $table,
            implode(',', array_map(fn ($c) => "`$c`", $cols)),
            implode(',', array_map(fn ($c) => ":$c", $cols))
        );
        self::query($sql, $data);
        return (int) self::pdo()->lastInsertId();
    }

    public static function update(string $table, array $data, string $where, array $whereParams = []): int
    {
        $set = [];
        $params = [];
        foreach ($data as $col => $val) {
            $set[] = "`$col` = :set_$col";
            $params["set_$col"] = $val;
        }
        $sql = sprintf('UPDATE `%s` SET %s WHERE %s', $table, implode(', ', $set), $where);
        return self::query($sql, array_merge($params, $whereParams))->rowCount();
    }

    /**
     * Kayıt işlemleri sırayla yapılır: iki kasa aynı anda kaydederse ikincisi birkaç milisaniye bekler.
     * Böylece aynı belge numarası verilmez, aynı ürün iki kez iade alınamaz.
     */
    public static function transaction(callable $fn): mixed
    {
        $pdo = self::pdo();
        $lock = 'nalbur_kayit_' . substr(md5((string) env('DB_NAME', '')), 0, 12);
        if ((string) self::value('SELECT GET_LOCK(?, 15)', [$lock]) === '0') {
            throw new \RuntimeException('Şu anda başka bir kayıt yapılıyor. Lütfen birkaç saniye sonra tekrar deneyin.');
        }
        try {
            $pdo->beginTransaction();
            try {
                $result = $fn();
                $pdo->commit();
                return $result;
            } catch (\Throwable $e) {
                if ($pdo->inTransaction()) {
                    $pdo->rollBack();
                }
                throw $e;
            }
        } catch (\PDOException $e) {
            // Veritabanının teknik mesajı ekrana çıkmasın
            error_log('Kayıt hatası: ' . $e->getMessage() . ' @ ' . $e->getFile() . ':' . $e->getLine());
            throw new \RuntimeException('Kayıt yapılamadı, hiçbir değişiklik kaydedilmedi. Lütfen tekrar deneyin.', 0, $e);
        } finally {
            try {
                self::value('SELECT RELEASE_LOCK(?)', [$lock]);
            } catch (\PDOException) {
                // Bağlantı koptuysa kilit zaten bırakılmıştır
            }
        }
    }

    public static function columnExists(string $table, string $column): bool
    {
        return (bool) self::value(
            'SELECT COUNT(*) FROM information_schema.columns WHERE table_schema = DATABASE() AND table_name = ? AND column_name = ?',
            [$table, $column]
        );
    }

    public static function tableExists(string $table): bool
    {
        return (bool) self::value(
            'SELECT COUNT(*) FROM information_schema.tables WHERE table_schema = DATABASE() AND table_name = ?',
            [$table]
        );
    }
}
