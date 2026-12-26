<?php
declare(strict_types=1);

namespace App\Controllers;

use App\Core\Aksi;
use App\Core\DB;
use App\Core\Gagal;

final class KenaikanController
{
    public static function catatRiwayat(int $siswa, int $ta, int $kelas): void
    {
        $id = DB::val('SELECT id FROM riwayat_kelas WHERE siswa_id = ? AND tahun_ajaran_id = ?', [$siswa, $ta]);
        $id ? DB::update('riwayat_kelas', ['kelas_id' => $kelas], (int) $id)
            : DB::insert('riwayat_kelas', ['siswa_id' => $siswa, 'tahun_ajaran_id' => $ta, 'kelas_id' => $kelas]);
    }

    #[Aksi]
    public function index(): void
    {
        $asal = masukan_int('asal');
        tampil('kenaikan', [
            'judul' => 'Kenaikan & kelulusan', 'asal' => $asal,
            'kelas' => DB::pairs('SELECT id, nama FROM kelas ORDER BY tingkat, nama'),
            'ta' => DB::pairs('SELECT id, nama FROM tahun_ajaran ORDER BY nama DESC'),
            'siswa' => $asal ? DB::all("SELECT id, nis, nama, jk FROM siswa WHERE kelas_id = ? AND status = 'Aktif' ORDER BY nama", [$asal]) : [],
        ]);
    }

    #[Aksi(ubah: true, post: true)]
    public function proses(): void
    {
        $asal = masukan_int('asal');
        $ids = array_map('intval', masukan_larik('siswa'));
        $tujuan = masukan('tujuan');
        if (!$ids) {
            throw new Gagal('Pilih minimal satu siswa.');
        }
        $n = DB::tx(function () use ($asal, $ids, $tujuan): int {
            $boleh = array_column(DB::all("SELECT id FROM siswa WHERE kelas_id = ? AND status = 'Aktif'", [$asal]), 'id');
            if (array_diff($ids, array_map('intval', $boleh))) {
                throw new Gagal('Sebagian siswa sudah tidak berada di kelas ini. Muat ulang daftar lalu ulangi.');
            }
            if ($tujuan === 'lulus') {
                $tgl = masukan('tanggal');
                if (!tanggal_valid($tgl)) {
                    throw new Gagal('Tanggal kelulusan tidak valid.');
                }
                foreach ($ids as $id) {
                    DB::update('siswa', ['status' => 'Lulus', 'tanggal_keluar' => $tgl, 'alasan_keluar' => 'Lulus'], $id);
                }
                $ke = 'Lulus';
            } else {
                $ke = DB::val('SELECT nama FROM kelas WHERE id = ?', [(int) $tujuan]);
                $ta = DB::val('SELECT id FROM tahun_ajaran WHERE id = ?', [masukan_int('ta')]);
                if (!$ke || !$ta) {
                    throw new Gagal('Pilih kelas tujuan dan tahun ajaran.');
                }
                foreach ($ids as $id) {
                    DB::update('siswa', ['kelas_id' => (int) $tujuan], $id);
                    self::catatRiwayat($id, (int) $ta, (int) $tujuan);
                }
            }
            catat('kenaikan', count($ids) . ' siswa dari ' . DB::val('SELECT nama FROM kelas WHERE id = ?', [$asal]) . " ke $ke");
            return count($ids);
        });
        flash('ok', $tujuan === 'lulus' ? "$n siswa dinyatakan lulus." : "$n siswa dipindahkan.");
        redirect('kenaikan', 'index', ['asal' => $asal]);
    }
}
