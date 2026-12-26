<?php
declare(strict_types=1);

namespace App\Core;

use PDO;
use PDOException;
use PDOStatement;
use Throwable;

final class DB
{
    private static ?PDO $pdo = null;
    private static bool $dalamTransaksi = false;

    public static function pdo(): PDO
    {
        if (self::$pdo) {
            return self::$pdo;
        }
        $c = config('db');
        $opt = [
            PDO::ATTR_ERRMODE => PDO::ERRMODE_EXCEPTION,
            PDO::ATTR_DEFAULT_FETCH_MODE => PDO::FETCH_ASSOC,
            PDO::ATTR_EMULATE_PREPARES => false,
        ];
        if ($c['driver'] === 'sqlite') {
            $pdo = new PDO('sqlite:' . $c['database'], null, null, $opt);
            $pdo->exec('PRAGMA foreign_keys = ON');
            $pdo->exec('PRAGMA busy_timeout = 5000');
        } else {
            $dsn = sprintf('mysql:host=%s;port=%d;dbname=%s;charset=utf8mb4', $c['host'], $c['port'] ?? 3306, $c['database']);
            $pdo = new PDO($dsn, $c['username'], $c['password'], $opt);
            $pdo->exec("SET SESSION sql_mode = 'STRICT_TRANS_TABLES,ONLY_FULL_GROUP_BY,NO_ENGINE_SUBSTITUTION'");
            // Setiap pernyataan membaca data terbaru, sehingga sisa tagihan/stok benar setelah kunci didapat.
            $pdo->exec('SET SESSION TRANSACTION ISOLATION LEVEL READ COMMITTED');
        }
        return self::$pdo = $pdo;
    }

    public static function isSqlite(): bool
    {
        return config('db')['driver'] === 'sqlite';
    }

    public static function q(string $sql, array $params = []): PDOStatement
    {
        $st = self::pdo()->prepare($sql);
        $st->execute(array_values($params));
        return $st;
    }

    public static function all(string $sql, array $params = []): array
    {
        return self::q($sql, $params)->fetchAll();
    }

    public static function row(string $sql, array $params = []): ?array
    {
        return self::q($sql, $params)->fetch() ?: null;
    }

    public static function val(string $sql, array $params = []): mixed
    {
        $v = self::q($sql, $params)->fetchColumn();
        return $v === false ? null : $v;
    }

    /** Hasil dua kolom menjadi [kolom1 => kolom2]. */
    public static function pairs(string $sql, array $params = []): array
    {
        return self::q($sql, $params)->fetchAll(PDO::FETCH_KEY_PAIR);
    }

    // Nama tabel dan kolom selalu berasal dari kode, bukan dari masukan pengguna.
    public static function insert(string $table, array $data): int
    {
        $cols = implode(', ', array_keys($data));
        $marks = implode(', ', array_fill(0, count($data), '?'));
        self::q("INSERT INTO $table ($cols) VALUES ($marks)", $data);
        return (int) self::pdo()->lastInsertId();
    }

    public static function update(string $table, array $data, int $id): void
    {
        $set = implode(', ', array_map(static fn ($c) => "$c = ?", array_keys($data)));
        self::q("UPDATE $table SET $set WHERE id = ?", [...array_values($data), $id]);
    }

    public static function delete(string $table, int $id): void
    {
        self::q("DELETE FROM $table WHERE id = ?", [$id]);
    }

    /**
     * Menjalankan fungsi dalam satu transaksi. Pemanggilan bersarang ikut transaksi terluar.
     * SQLite memakai BEGIN IMMEDIATE supaya kunci tulis diambil sebelum membaca saldo.
     */
    public static function tx(callable $fn): mixed
    {
        if (self::$dalamTransaksi) {
            return $fn();
        }
        $pdo = self::pdo();
        $pdo->exec(self::isSqlite() ? 'BEGIN IMMEDIATE' : 'START TRANSACTION');
        self::$dalamTransaksi = true;
        try {
            $hasil = $fn();
            $pdo->exec('COMMIT');
            return $hasil;
        } catch (Throwable $e) {
            $pdo->exec('ROLLBACK');
            throw $e;
        } finally {
            self::$dalamTransaksi = false;
        }
    }

    public static function forUpdate(): string
    {
        return self::isSqlite() ? '' : ' FOR UPDATE';
    }

    /** Nomor urut yang aman dari pemakaian bersamaan (panggil di dalam tx). */
    public static function nomorBerikut(string $kunci): int
    {
        $naik = static fn () => self::q('UPDATE penomoran SET nilai = nilai + 1 WHERE kunci = ?', [$kunci])->rowCount();
        if ($naik() === 0) {
            try {
                self::q('INSERT INTO penomoran (kunci, nilai) VALUES (?, 1)', [$kunci]);
            } catch (PDOException $e) {
                if (!self::isDuplikat($e)) {
                    throw $e;
                }
                $naik();
            }
        }
        return (int) self::val('SELECT nilai FROM penomoran WHERE kunci = ?', [$kunci]);
    }

    public static function isDuplikat(PDOException $e): bool
    {
        $m = $e->getMessage();
        return str_contains($m, 'UNIQUE constraint') || str_contains($m, 'Duplicate entry');
    }

    public static function isDipakai(PDOException $e): bool
    {
        $m = $e->getMessage();
        return str_contains($m, 'FOREIGN KEY constraint') || str_contains($m, 'foreign key constraint');
    }

    public static function terpasang(): bool
    {
        try {
            return (int) self::val('SELECT COUNT(*) FROM users') > 0;
        } catch (PDOException $e) {
            // Hanya "tabel belum ada" yang berarti belum terpasang; gangguan lain diteruskan.
            if (str_contains($e->getMessage(), 'no such table') || $e->getCode() === '42S02') {
                return false;
            }
            throw $e;
        }
    }
}
