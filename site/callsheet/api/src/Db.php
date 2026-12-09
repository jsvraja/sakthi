<?php
declare(strict_types=1);

namespace App;

final class Db
{
    private static ?\PDO $pdo = null;

    public static function pdo(): \PDO
    {
        if (self::$pdo === null) {
            $c = config();
            self::$pdo = new \PDO($c['db_dsn'], $c['db_user'] ?? null, $c['db_pass'] ?? null, [
                \PDO::ATTR_ERRMODE => \PDO::ERRMODE_EXCEPTION,
                \PDO::ATTR_DEFAULT_FETCH_MODE => \PDO::FETCH_ASSOC,
                \PDO::ATTR_EMULATE_PREPARES => false,
            ]);
        }
        return self::$pdo;
    }

    public static function all(string $sql, array $args = []): array
    {
        $st = self::pdo()->prepare($sql);
        $st->execute($args);
        return $st->fetchAll();
    }

    public static function one(string $sql, array $args = []): ?array
    {
        $st = self::pdo()->prepare($sql);
        $st->execute($args);
        $row = $st->fetch();
        return $row === false ? null : $row;
    }

    public static function exec(string $sql, array $args = []): int
    {
        $st = self::pdo()->prepare($sql);
        $st->execute($args);
        return $st->rowCount();
    }

    /** Insert or replace a row by primary key `id` (portable across MySQL and SQLite). */
    public static function upsert(string $table, array $row): void
    {
        $cols = array_keys($row);
        $exists = self::one("SELECT id FROM $table WHERE id = ?", [$row['id']]);
        if ($exists) {
            $set = implode(', ', array_map(fn($c) => "$c = :$c", array_filter($cols, fn($c) => $c !== 'id')));
            self::exec("UPDATE $table SET $set WHERE id = :id", $row);
        } else {
            $names = implode(', ', $cols);
            $params = implode(', ', array_map(fn($c) => ":$c", $cols));
            self::exec("INSERT INTO $table ($names) VALUES ($params)", $row);
        }
    }
}
