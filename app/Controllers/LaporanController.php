<?php
declare(strict_types=1);

namespace App\Controllers;

use App\Core\Aksi;
use App\Core\DB;

final class LaporanController
{
    #[Aksi]
    public function index(): void
    {
        redirect('laporan', 'kas');
    }

    #[Aksi]
    public function kas(): void
    {
        $bulan = masukan_bulan();
        $awal = "$bulan-01";
        $akhir = date('Y-m-t', strtotime($awal));
        $saldoAwal = KasController::saldoSebelum($awal);
        $baris = DB::all('SELECT * FROM kas WHERE tanggal BETWEEN ? AND ? ORDER BY tanggal, id', [$awal, $akhir]);
        $saldo = $saldoAwal;
        $kategori = ['masuk' => [], 'keluar' => []];
        foreach ($baris as &$b) {
            $n = (int) $b['jumlah'];
            $saldo += $b['jenis'] === 'masuk' ? $n : -$n;
            $b['saldo'] = $saldo;
            $kategori[$b['jenis']][$b['kategori']] = ($kategori[$b['jenis']][$b['kategori']] ?? 0) + $n;
        }
        unset($b);
        if (masukan('csv')) {
            $csv = [[$awal, '', 'Saldo awal', '', '', $saldoAwal]];
            foreach ($baris as $b) {
                $csv[] = [$b['tanggal'], (string) $b['no_bukti'], $b['uraian'], $b['jenis'] === 'masuk' ? (int) $b['jumlah'] : '', $b['jenis'] === 'keluar' ? (int) $b['jumlah'] : '', $b['saldo']];
            }
            kirim_csv("buku-kas-$bulan", ['Tanggal', 'No. bukti', 'Uraian', 'Masuk', 'Keluar', 'Saldo'], $csv);
        }
        $this->keluar('kas', compact('bulan', 'baris', 'saldoAwal', 'saldo', 'kategori') + ['judul' => 'Laporan kas ' . periode_label($bulan)]);
    }

    #[Aksi]
    public function penerimaan(): void
    {
        $dari = masukan_tanggal('dari', date('Y-m-01'));
        $sampai = masukan_tanggal('sampai', date('Y-m-t'));
        $baris = DB::all('SELECT p.no_kuitansi, p.tanggal, p.metode, p.total, p.petugas, s.nama, s.nis FROM pembayaran p JOIN siswa s ON s.id = p.siswa_id WHERE p.batal = 0 AND p.tanggal BETWEEN ? AND ? ORDER BY p.tanggal, p.id', [$dari, $sampai]);
        $jenis = DB::pairs('SELECT j.nama, SUM(d.jumlah) FROM pembayaran_detail d JOIN pembayaran p ON p.id = d.pembayaran_id JOIN tagihan g ON g.id = d.tagihan_id JOIN jenis_pembayaran j ON j.id = g.jenis_id WHERE p.batal = 0 AND p.tanggal BETWEEN ? AND ? GROUP BY j.nama ORDER BY j.nama', [$dari, $sampai]);
        if (masukan('csv')) {
            kirim_csv("penerimaan-$dari-$sampai", ['Tanggal', 'No. kuitansi', 'NIS', 'Nama', 'Metode', 'Jumlah', 'Petugas'],
                array_map(static fn ($b) => [$b['tanggal'], $b['no_kuitansi'], $b['nis'], $b['nama'], $b['metode'], (int) $b['total'], $b['petugas']], $baris));
        }
        $this->keluar('penerimaan', compact('dari', 'sampai', 'baris', 'jenis') + ['judul' => 'Penerimaan siswa ' . tgl($dari) . ' s.d. ' . tgl($sampai)]);
    }

    #[Aksi]
    public function tunggakan(): void
    {
        $per = masukan_tanggal('per');
        $kelas = DB::pairs('SELECT id, nama FROM kelas ORDER BY tingkat, nama');
        $k = masukan_int('kelas');
        $baris = DB::all('SELECT x.siswa_id, s.nis, s.nama, s.status, s.hp_ortu, k.nama AS kelas, COUNT(*) AS lembar, SUM(x.sisa) AS sisa, MIN(x.jatuh_tempo) AS terlama
            FROM (SELECT g.siswa_id, g.jatuh_tempo, g.nominal - g.potongan - ' . TagihanController::DIBAYAR . ' AS sisa FROM tagihan g WHERE g.jatuh_tempo <= ?) x
            JOIN siswa s ON s.id = x.siswa_id LEFT JOIN kelas k ON k.id = s.kelas_id
            WHERE x.sisa > 0' . ($k ? ' AND s.kelas_id = ?' : '') . '
            GROUP BY x.siswa_id, s.nis, s.nama, s.status, s.hp_ortu, k.nama ORDER BY k.nama, s.nama', $k ? [$per, $k] : [$per]);
        if (masukan('csv')) {
            kirim_csv("tunggakan-$per", ['NIS', 'Nama', 'Kelas', 'HP orang tua', 'Jumlah tagihan', 'Sisa', 'Jatuh tempo terlama'],
                array_map(static fn ($b) => [$b['nis'], $b['nama'], (string) $b['kelas'], (string) $b['hp_ortu'], (int) $b['lembar'], (int) $b['sisa'], $b['terlama']], $baris));
        }
        $this->keluar('tunggakan', compact('per', 'kelas', 'k', 'baris') + ['judul' => 'Tunggakan per ' . tgl($per)]);
    }

    private function keluar(string $view, array $data): void
    {
        tampil("laporan/$view", $data + ['tab' => $view], masukan('cetak') ? 'cetak/layout' : 'layout');
    }
}
