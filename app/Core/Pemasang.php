<?php
declare(strict_types=1);

namespace App\Core;

final class Pemasang
{
    public static function buatTabel(): void
    {
        $sqlite = DB::isSqlite();
        $skema = require BASE . '/database/skema.php';
        $indeks = $skema['#indeks'];
        unset($skema['#indeks']);
        $baru = !self::tabelAda('users');
        foreach ($skema as $nama => $kolom) {
            $kolom = str_replace('{pk}', $sqlite ? 'INTEGER PRIMARY KEY AUTOINCREMENT' : 'INT NOT NULL AUTO_INCREMENT PRIMARY KEY', $kolom);
            DB::pdo()->exec("CREATE TABLE IF NOT EXISTS $nama ($kolom)" . ($sqlite ? '' : ' ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci'));
        }
        if ($baru) {
            foreach ($indeks as $sql) {
                DB::pdo()->exec($sql);
            }
        }
    }

    private static function tabelAda(string $t): bool
    {
        try {
            DB::val("SELECT COUNT(*) FROM $t");
            return true;
        } catch (\PDOException) {
            return false;
        }
    }

    public static function pasang(string $sekolah, string $nama, string $username, string $sandi, bool $contoh): void
    {
        self::buatTabel();
        DB::tx(static function () use ($sekolah, $nama, $username, $sandi, $contoh): void {
            if ((int) DB::val('SELECT COUNT(*) FROM users') > 0) {
                throw new Gagal('Aplikasi sudah terpasang.');
            }
            DB::insert('users', ['nama' => $nama, 'username' => $username, 'password' => password_hash($sandi, PASSWORD_DEFAULT), 'peran' => 'admin']);
            simpan_setelan('nama_sekolah', $sekolah);
            simpan_setelan('format_nomor', '{urut}/{kode}/{singkatan}/{bulan}/{tahun}');
            simpan_setelan('singkatan', 'SCH');
            self::dataAwal();
            if ($contoh) {
                (require BASE . '/database/contoh.php')();
            }
        });
    }

    private static function dataAwal(): void
    {
        $th = (int) date('n') >= 7 ? (int) date('Y') : (int) date('Y') - 1;
        DB::insert('tahun_ajaran', ['nama' => $th . '/' . ($th + 1), 'aktif' => 1]);

        $kode = [];
        foreach ([
            '400.3' => 'Pendidikan', '421' => 'Sekolah', '422' => 'Kesiswaan', '423' => 'Kurikulum dan kegiatan belajar',
            '425' => 'Sarana pendidikan', '800' => 'Kepegawaian', '094' => 'Perjalanan dinas', '005' => 'Undangan', '900' => 'Keuangan',
        ] as $k => $n) {
            $kode[(string) $k] = DB::insert('klasifikasi', ['kode' => (string) $k, 'nama' => $n]);
        }
        foreach (require BASE . '/database/template_surat.php' as [$nama, $subjek, $k, $judul, $isi]) {
            DB::insert('template_surat', ['nama' => $nama, 'subjek' => $subjek, 'klasifikasi_id' => $kode[$k], 'judul' => $judul, 'isi' => $isi]);
        }
    }
}
