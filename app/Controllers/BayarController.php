<?php
declare(strict_types=1);

namespace App\Controllers;

use App\Core\Aksi;
use App\Core\Auth;
use App\Core\DB;
use App\Core\Gagal;
use App\Core\HttpError;

final class BayarController
{
    public const METODE = ['Tunai' => 'Tunai', 'Transfer' => 'Transfer bank', 'QRIS' => 'QRIS'];

    #[Aksi]
    public function index(): void
    {
        $id = masukan_int('siswa');
        $s = $id ? DB::row('SELECT s.*, k.nama AS kelas FROM siswa s LEFT JOIN kelas k ON k.id = s.kelas_id WHERE s.id = ?', [$id]) : null;
        tampil('bayar', [
            'judul' => 'Pembayaran siswa', 's' => $s, 'pilihan' => SiswaController::daftarPilihan(),
            'tagihan' => $s ? TagihanController::untukSiswa($id) : [],
            'riwayat' => $s
                ? DB::all('SELECT p.*, NULL AS nama FROM pembayaran p WHERE siswa_id = ? ORDER BY id DESC', [$id])
                : DB::all('SELECT p.*, s.nama FROM pembayaran p JOIN siswa s ON s.id = p.siswa_id ORDER BY p.id DESC LIMIT 15'),
        ]);
    }

    #[Aksi(ubah: true, post: true)]
    public function simpan(): void
    {
        $siswa = DB::row('SELECT id, nama FROM siswa WHERE id = ?', [masukan_int('siswa')]) ?? throw new HttpError(404, 'Siswa tidak ditemukan.');
        $tgl = masukan('tanggal');
        $metode = masukan('metode');
        if (!tanggal_valid($tgl) || $tgl > date('Y-m-d')) {
            throw new Gagal('Tanggal bayar tidak valid atau belum terjadi.');
        }
        if (!isset(self::METODE[$metode])) {
            throw new Gagal('Pilih metode pembayaran.');
        }
        $bayar = [];
        $jumlah = masukan_larik('jumlah');
        foreach (masukan_larik('pilih') as $id) {
            $n = angka($jumlah[$id] ?? '');
            if (!$n) {
                throw new Gagal('Jumlah bayar harus berupa angka lebih dari nol.');
            }
            $bayar[(int) $id] = $n;
        }
        if (!$bayar) {
            throw new Gagal('Centang minimal satu tagihan yang dibayar.');
        }
        ksort($bayar);

        $idBayar = DB::tx(function () use ($siswa, $tgl, $metode, $bayar): int {
            $rinci = [];
            foreach ($bayar as $id => $n) {
                // Kunci dulu, baru hitung sisa, supaya dua kasir tidak menerima pembayaran yang sama.
                DB::val('SELECT id FROM tagihan WHERE id = ?' . DB::forUpdate(), [$id]);
                $g = DB::row('SELECT g.*, j.nama AS jenis, ' . TagihanController::DIBAYAR . ' AS dibayar FROM tagihan g JOIN jenis_pembayaran j ON j.id = g.jenis_id WHERE g.id = ? AND g.siswa_id = ?' . DB::forUpdate(), [$id, $siswa['id']]);
                if (!$g) {
                    throw new Gagal('Tagihan tidak ditemukan untuk siswa ini.');
                }
                $sisa = TagihanController::sisa($g);
                if ($n > $sisa) {
                    throw new Gagal("Pembayaran {$g['jenis']} " . periode_label($g['periode']) . ' melebihi sisa tagihan (' . rupiah($sisa) . ').');
                }
                $rinci[] = $g['jenis'] . ($g['periode'] === '-' ? '' : ' ' . periode_label($g['periode']));
            }
            $total = array_sum($bayar);
            $ym = str_replace('-', '', substr($tgl, 0, 7));
            $no = sprintf('KW-%s-%04d', $ym, DB::nomorBerikut("kuitansi:$ym"));
            $petugas = Auth::user()['nama'];
            $idBayar = DB::insert('pembayaran', [
                'no_kuitansi' => $no, 'siswa_id' => $siswa['id'], 'tanggal' => $tgl, 'total' => $total, 'metode' => $metode,
                'catatan' => mb_substr(masukan('catatan'), 0, 150) ?: null, 'petugas' => $petugas, 'dibuat' => date('Y-m-d H:i:s'),
            ]);
            foreach ($bayar as $id => $n) {
                DB::insert('pembayaran_detail', ['pembayaran_id' => $idBayar, 'tagihan_id' => $id, 'jumlah' => $n]);
            }
            DB::insert('kas', [
                'tanggal' => $tgl, 'jenis' => 'masuk', 'kategori' => 'Pembayaran siswa', 'no_bukti' => $no, 'jumlah' => $total,
                'uraian' => mb_substr($siswa['nama'] . ': ' . implode(', ', $rinci), 0, 255), 'pembayaran_id' => $idBayar, 'petugas' => $petugas,
            ]);
            catat('bayar', "$no {$siswa['nama']} " . $total);
            return $idBayar;
        });
        flash('ok', 'Pembayaran tersimpan.');
        redirect('bayar', 'kuitansi', ['id' => $idBayar]);
    }

    private function satu(int $id): array
    {
        return DB::row('SELECT p.*, s.nama AS siswa, s.nis, k.nama AS kelas FROM pembayaran p JOIN siswa s ON s.id = p.siswa_id LEFT JOIN kelas k ON k.id = s.kelas_id WHERE p.id = ?', [$id])
            ?? throw new HttpError(404, 'Kuitansi tidak ditemukan.');
    }

    #[Aksi]
    public function kuitansi(): void
    {
        $b = $this->satu(masukan_int('id'));
        tampil('kuitansi', ['judul' => 'Kuitansi ' . $b['no_kuitansi'], 'b' => $b, 'rinci' => $this->rinci((int) $b['id'])]);
    }

    #[Aksi]
    public function cetak(): void
    {
        $b = $this->satu(masukan_int('id'));
        tampil('cetak/kuitansi', ['judul' => 'Kuitansi ' . $b['no_kuitansi'], 'b' => $b, 'rinci' => $this->rinci((int) $b['id'])], 'cetak/layout');
    }

    private function rinci(int $id): array
    {
        return DB::all('SELECT d.jumlah, j.nama, g.periode, a.nama AS tahun FROM pembayaran_detail d JOIN tagihan g ON g.id = d.tagihan_id JOIN jenis_pembayaran j ON j.id = g.jenis_id JOIN tahun_ajaran a ON a.id = j.tahun_ajaran_id WHERE d.pembayaran_id = ? ORDER BY g.jatuh_tempo, d.id', [$id]);
    }

    /** Kuitansi tidak pernah dihapus; pembatalan dicatat sebagai kas keluar pada hari pembatalan. */
    #[Aksi(ubah: true, post: true)]
    public function batal(): void
    {
        $id = masukan_int('id');
        $alasan = masukan('alasan');
        if ($alasan === '' || mb_strlen($alasan) > 200) {
            throw new Gagal('Alasan pembatalan wajib diisi (maksimal 200 karakter).');
        }
        DB::tx(function () use ($id, $alasan): void {
            $b = $this->satu($id);
            $ubah = DB::q('UPDATE pembayaran SET batal = 1, alasan_batal = ? WHERE id = ? AND batal = 0', [$alasan, $id])->rowCount();
            if (!$ubah) {
                throw new Gagal('Kuitansi ini sudah dibatalkan.');
            }
            DB::insert('kas', [
                'tanggal' => date('Y-m-d'), 'jenis' => 'keluar', 'kategori' => 'Pembatalan kuitansi', 'no_bukti' => $b['no_kuitansi'], 'jumlah' => $b['total'],
                'uraian' => mb_substr("Pembatalan {$b['no_kuitansi']} {$b['siswa']}: $alasan", 0, 255), 'pembayaran_id' => $id, 'petugas' => Auth::user()['nama'],
            ]);
            catat('batal', "{$b['no_kuitansi']}: $alasan");
        });
        flash('ok', 'Kuitansi dibatalkan dan tagihan terbuka kembali.');
        redirect('bayar', 'kuitansi', ['id' => $id]);
    }
}
