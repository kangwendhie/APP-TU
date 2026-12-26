<?php
declare(strict_types=1);

namespace App\Controllers;

use App\Core\Auth;
use App\Core\DB;

final class SiswaController extends CrudController
{
    /** [id => "Nama (NIS)"] untuk kotak pencarian siswa. */
    public static function daftarPilihan(bool $aktif = false): array
    {
        $o = [];
        foreach (DB::all('SELECT id, nis, nama FROM siswa' . ($aktif ? " WHERE status = 'Aktif'" : '') . ' ORDER BY nama') as $s) {
            $o[$s['id']] = "{$s['nama']} ({$s['nis']})";
        }
        return $o;
    }

    protected function tambahan(array $d): string
    {
        $id = (int) $d['id'];
        ob_start();
        (static function (array $v): void {
            extract($v);
            require BASE . '/app/Views/siswa_tambahan.php';
        })([
            'd' => $d,
            'riwayat' => DB::all('SELECT a.nama AS tahun, k.nama AS kelas FROM riwayat_kelas r JOIN tahun_ajaran a ON a.id = r.tahun_ajaran_id JOIN kelas k ON k.id = r.kelas_id WHERE r.siswa_id = ? ORDER BY a.nama', [$id]),
            'absen' => DB::pairs('SELECT status, COUNT(*) FROM absen_siswa WHERE siswa_id = ? GROUP BY status', [$id]),
            'arsip' => Auth::bisa('persuratan') ? DB::all('SELECT id, nama, kategori, berkas FROM arsip WHERE siswa_id = ? ORDER BY tanggal DESC', [$id]) : null,
            'tagihan' => Auth::bisa('keuangan') ? TagihanController::sisaSiswa($id) : null,
        ]);
        return ob_get_clean();
    }
}
