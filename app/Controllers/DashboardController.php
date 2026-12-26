<?php
declare(strict_types=1);

namespace App\Controllers;

use App\Core\Aksi;
use App\Core\DB;

final class DashboardController
{
    #[Aksi]
    public function index(): void
    {
        $hari = date('Y-m-d');
        $bulan = date('Y-m');
        $d = ['judul' => 'Dasbor', 'ubin' => [], 'grafik' => null, 'surat' => null];

        $siswa = DB::pairs("SELECT jk, COUNT(*) FROM siswa WHERE status = 'Aktif' GROUP BY jk");
        $d['ubin'][] = ['Siswa aktif', number_format(array_sum($siswa), 0, ',', '.'), ($siswa['L'] ?? 0) . ' laki-laki, ' . ($siswa['P'] ?? 0) . ' perempuan', url('siswa')];

        if (bisa('pegawai')) {
            $peg = DB::pairs("SELECT jenis, COUNT(*) FROM pegawai WHERE status = 'Aktif' GROUP BY jenis");
            $d['ubin'][] = ['Guru dan pegawai', (string) array_sum($peg), ($peg['Guru'] ?? 0) . ' guru, ' . ($peg['Tenaga Kependidikan'] ?? 0) . ' tendik', url('pegawai')];
        }
        if (bisa('bayar')) {
            $terima = (int) DB::val('SELECT COALESCE(SUM(total), 0) FROM pembayaran WHERE batal = 0 AND tanggal BETWEEN ? AND ?', ["$bulan-01", date('Y-m-t')]);
            $d['ubin'][] = ['Pembayaran bulan ini', rupiah($terima), 'dari siswa, ' . periode_label($bulan), url('laporan', 'penerimaan')];
            $t = TagihanController::ringkasTunggakan();
            $d['ubin'][] = ['Tunggakan', rupiah($t['total']), $t['siswa'] . ' siswa melewati jatuh tempo', url('laporan', 'tunggakan')];

            $awal = date('Y-m', strtotime(date('Y-m-01') . ' -5 months'));
            $rekap = [];
            foreach (DB::all('SELECT substr(tanggal, 1, 7) AS bln, jenis, SUM(jumlah) AS jumlah FROM kas WHERE tanggal >= ? AND tanggal <= ? GROUP BY substr(tanggal, 1, 7), jenis', ["$awal-01", date('Y-m-t')]) as $b) {
                $rekap[$b['bln']][$b['jenis']] = (int) $b['jumlah'];
            }
            for ($i = 0; $i < 6; $i++) {
                $b = date('Y-m', strtotime("$awal-01 +$i months"));
                $d['grafik'][$b] = ['masuk' => $rekap[$b]['masuk'] ?? 0, 'keluar' => $rekap[$b]['keluar'] ?? 0];
            }
        }
        if (bisa('surat_masuk')) {
            $d['surat'] = DB::all("SELECT id, pengirim, perihal, tanggal_terima, status FROM surat_masuk WHERE status <> 'Selesai' ORDER BY tanggal_terima DESC, id DESC LIMIT 5");
        }
        $d['agenda'] = DB::all('SELECT * FROM agenda WHERE selesai >= ? ORDER BY mulai LIMIT 5', [$hari]);
        $d['atk'] = DB::all("SELECT * FROM (SELECT a.nama, a.satuan, a.stok_minimum, (SELECT COALESCE(SUM(CASE WHEN m.jenis = 'masuk' THEN m.jumlah ELSE -m.jumlah END), 0) FROM atk_mutasi m WHERE m.atk_id = a.id) AS stok FROM atk a) x WHERE stok <= stok_minimum ORDER BY nama LIMIT 5");
        $d['terlambat'] = DB::all('SELECT p.peminjam, b.nama, p.batas_kembali FROM peminjaman p JOIN barang b ON b.id = p.barang_id WHERE p.tanggal_kembali IS NULL AND p.batas_kembali < ? ORDER BY p.batas_kembali LIMIT 5', [$hari]);
        tampil('dashboard', $d);
    }
}
