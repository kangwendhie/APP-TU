<?php
declare(strict_types=1);

namespace App\Controllers;

use App\Core\Aksi;
use App\Core\DB;
use PDO;

final class CadanganController
{
    #[Aksi]
    public function index(): void
    {
        tampil('cadangan', ['judul' => 'Cadangan data', 'sqlite' => DB::isSqlite()]);
    }

    #[Aksi(ubah: true, post: true)]
    public function unduh(): void
    {
        catat('cadangan', 'Mengunduh cadangan database');
        $tmp = tempnam(sys_get_temp_dir(), 'tu');
        $sqlite = DB::isSqlite();
        if ($sqlite) {
            unlink($tmp); // VACUUM INTO menolak berkas yang sudah ada isinya
            DB::q('VACUUM INTO ?', [$tmp]);
        } else {
            $this->dumpMysql($tmp);
        }
        while (ob_get_level()) {
            ob_end_clean();
        }
        header('Content-Type: application/octet-stream');
        header('Content-Length: ' . filesize($tmp));
        header('Content-Disposition: attachment; filename="cadangan-tu-' . date('Ymd-His') . ($sqlite ? '.sqlite' : '.sql') . '"');
        readfile($tmp);
        unlink($tmp);
        exit;
    }

    private function dumpMysql(string $file): void
    {
        $pdo = DB::pdo();
        $f = fopen($file, 'w');
        fwrite($f, "SET NAMES utf8mb4;\nSET FOREIGN_KEY_CHECKS = 0;\n");
        $tabel = array_keys(require BASE . '/database/skema.php');
        $pdo->exec('SET TRANSACTION ISOLATION LEVEL REPEATABLE READ');
        $pdo->exec('START TRANSACTION WITH CONSISTENT SNAPSHOT');
        foreach ($tabel as $t) {
            if ($t[0] === '#') {
                continue;
            }
            $buat = $pdo->query("SHOW CREATE TABLE $t")->fetch(PDO::FETCH_NUM)[1];
            fwrite($f, "\nDROP TABLE IF EXISTS `$t`;\n$buat;\n");
            foreach ($pdo->query("SELECT * FROM $t") as $b) {
                $v = array_map(static fn ($x) => $x === null ? 'NULL' : $pdo->quote((string) $x), $b);
                fwrite($f, "INSERT INTO `$t` (" . implode(', ', array_keys($b)) . ') VALUES (' . implode(', ', $v) . ");\n");
            }
        }
        $pdo->exec('COMMIT');
        fwrite($f, "\nSET FOREIGN_KEY_CHECKS = 1;\n");
        fclose($f);
    }
}
