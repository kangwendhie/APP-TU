<?php
declare(strict_types=1);

namespace App\Controllers;

use App\Core\Aksi;
use App\Core\DB;
use App\Core\Gagal;
use App\Core\HttpError;

final class TagihanController
{
    /** Jumlah yang sudah dibayar untuk tagihan g; kuitansi batal tidak dihitung. */
    public const DIBAYAR = '(SELECT COALESCE(SUM(pd.jumlah), 0) FROM pembayaran_detail pd JOIN pembayaran pb ON pb.id = pd.pembayaran_id WHERE pd.tagihan_id = g.id AND pb.batal = 0)';

    public static function untukSiswa(int $siswa): array
    {
        return DB::all('SELECT g.*, j.nama AS jenis, a.nama AS tahun, ' . self::DIBAYAR . ' AS dibayar FROM tagihan g
            JOIN jenis_pembayaran j ON j.id = g.jenis_id JOIN tahun_ajaran a ON a.id = j.tahun_ajaran_id
            WHERE g.siswa_id = ? ORDER BY g.jatuh_tempo, j.nama, g.id', [$siswa]);
    }

    public static function sisa(array $g): int
    {
        return (int) $g['nominal'] - (int) $g['potongan'] - (int) $g['dibayar'];
    }

    public static function status(array $g): string
    {
        return self::sisa($g) <= 0 ? 'Lunas' : ((int) $g['dibayar'] > 0 ? 'Sebagian' : 'Belum bayar');
    }

    public static function sisaSiswa(int $siswa): int
    {
        return array_sum(array_map(self::sisa(...), self::untukSiswa($siswa)));
    }

    public static function ringkasTunggakan(): array
    {
        $r = DB::row('SELECT COUNT(DISTINCT siswa_id) AS siswa, COALESCE(SUM(sisa), 0) AS total FROM (SELECT g.siswa_id, g.nominal - g.potongan - ' . self::DIBAYAR . ' AS sisa FROM tagihan g WHERE g.jatuh_tempo < ?) x WHERE sisa > 0', [date('Y-m-d')]);
        return array_map('intval', $r);
    }

    private function jenis(): array
    {
        $o = [];
        foreach (DB::all('SELECT j.*, a.nama AS tahun FROM jenis_pembayaran j JOIN tahun_ajaran a ON a.id = j.tahun_ajaran_id ORDER BY a.nama DESC, j.nama') as $j) {
            $o[$j['id']] = $j;
        }
        return $o;
    }

    #[Aksi]
    public function index(): void
    {
        $rekap = DB::all('SELECT j.id, j.nama, a.nama AS tahun, COUNT(*) AS lembar, SUM(x.nominal - x.potongan) AS total, SUM(x.dibayar) AS dibayar
            FROM (SELECT g.*, ' . self::DIBAYAR . ' AS dibayar FROM tagihan g) x
            JOIN jenis_pembayaran j ON j.id = x.jenis_id JOIN tahun_ajaran a ON a.id = j.tahun_ajaran_id
            GROUP BY j.id, j.nama, a.nama ORDER BY a.nama DESC, j.nama');
        tampil('tagihan', [
            'judul' => 'Tagihan', 'rekap' => $rekap, 'jenis' => $this->jenis(),
            'kelas' => DB::pairs('SELECT id, nama FROM kelas ORDER BY tingkat, nama'),
            'siswa' => bisa('tagihan', true) ? SiswaController::daftarPilihan(true) : [],
        ]);
    }

    /** Dua belas periode Juli s.d. Juni untuk tahun ajaran "2026/2027". */
    public static function periodeTahun(string $tahun): array
    {
        $o = [];
        for ($i = 0; $i < 12; $i++) {
            $o[] = date('Y-m', strtotime(substr($tahun, 0, 4) . "-07-01 +$i months"));
        }
        return $o;
    }

    #[Aksi(ubah: true, post: true)]
    public function buat(): void
    {
        $j = $this->jenis()[masukan_int('jenis')] ?? throw new Gagal('Pilih jenis pembayaran.');
        if ($j['tipe'] === 'bulanan') {
            $sah = self::periodeTahun($j['tahun']);
            [$dari, $sampai] = [masukan('dari'), masukan('sampai')];
            $periode = array_values(array_filter($sah, static fn ($x) => $x >= $dari && $x <= $sampai));
            if (!in_array($dari, $sah, true) || !in_array($sampai, $sah, true) || !$periode) {
                throw new Gagal("Bulan harus berada di tahun ajaran {$j['tahun']} dan berurutan.");
            }
            $hari = masukan_int('hari');
            if ($hari < 1 || $hari > 28) {
                throw new Gagal('Tanggal jatuh tempo bulanan harus 1 sampai 28.');
            }
            $daftar = array_map(static fn ($x) => [$x, sprintf('%s-%02d', $x, $hari)], $periode);
        } else {
            if (!tanggal_valid(masukan('jatuh_tempo'))) {
                throw new Gagal('Isi tanggal jatuh tempo.');
            }
            $daftar = [['-', masukan('jatuh_tempo')]];
        }

        [$w, $p] = match (masukan('sasaran')) {
            'semua' => ['', []],
            'kelas' => [' AND kelas_id = ?', [masukan_int('kelas')]],
            'siswa' => [' AND id = ?', [masukan_int('siswa')]],
            default => throw new Gagal('Pilih sasaran tagihan.'),
        };
        $siswa = array_column(DB::all("SELECT id FROM siswa WHERE status = 'Aktif'$w", $p), 'id');
        if (!$siswa) {
            throw new Gagal('Tidak ada siswa aktif pada sasaran itu.');
        }
        [$baru, $lewat] = DB::tx(function () use ($j, $daftar, $siswa): array {
            $ada = [];
            foreach (DB::all('SELECT siswa_id, periode FROM tagihan WHERE jenis_id = ?', [$j['id']]) as $g) {
                $ada[$g['siswa_id'] . '|' . $g['periode']] = true;
            }
            $baru = $lewat = 0;
            foreach ($siswa as $s) {
                foreach ($daftar as [$periode, $tempo]) {
                    if (isset($ada["$s|$periode"])) {
                        $lewat++;
                        continue;
                    }
                    DB::insert('tagihan', ['siswa_id' => $s, 'jenis_id' => $j['id'], 'periode' => $periode, 'nominal' => $j['nominal'], 'jatuh_tempo' => $tempo]);
                    $baru++;
                }
            }
            catat('tagihan', "{$j['nama']} {$j['tahun']}: $baru tagihan dibuat");
            return [$baru, $lewat];
        });
        flash('ok', "$baru tagihan dibuat untuk " . count($siswa) . ' siswa.' . ($lewat ? " $lewat dilewati karena sudah ada." : ''));
        redirect('tagihan');
    }

    private function satu(bool $kunci = false): array
    {
        $id = masukan_int('id');
        if ($kunci) {
            DB::val('SELECT id FROM tagihan WHERE id = ?' . DB::forUpdate(), [$id]);
        }
        return DB::row('SELECT g.*, j.nama AS jenis, s.nama AS siswa, ' . self::DIBAYAR . ' AS dibayar FROM tagihan g JOIN jenis_pembayaran j ON j.id = g.jenis_id JOIN siswa s ON s.id = g.siswa_id WHERE g.id = ?', [$id])
            ?? throw new HttpError(404, 'Tagihan tidak ditemukan.');
    }

    #[Aksi(ubah: true)]
    public function potongan(): void
    {
        tampil('potongan', ['judul' => 'Potongan tagihan', 'g' => $this->satu()]);
    }

    #[Aksi(ubah: true, post: true)]
    public function simpan_potongan(): void
    {
        $g = DB::tx(function (): array {
            $g = $this->satu(true);
            $pot = angka(masukan('potongan', '0') ?: '0');
            $maks = (int) $g['nominal'] - (int) $g['dibayar'];
            if ($pot === null || $pot > $maks) {
                throw new Gagal('Potongan harus berupa angka dan paling besar ' . rupiah($maks) . '.');
            }
            DB::update('tagihan', ['potongan' => $pot, 'ket_potongan' => mb_substr(masukan('ket'), 0, 150) ?: null], (int) $g['id']);
            catat('potongan', "{$g['siswa']}, {$g['jenis']} {$g['periode']}: " . $pot);
            return $g;
        });
        flash('ok', 'Potongan tersimpan.');
        redirect('bayar', 'index', ['siswa' => $g['siswa_id']]);
    }

    #[Aksi(ubah: true, post: true)]
    public function hapus(): void
    {
        $g = DB::tx(function (): array {
            $g = $this->satu(true);
            if (DB::val('SELECT COUNT(*) FROM pembayaran_detail WHERE tagihan_id = ?', [$g['id']])) {
                throw new Gagal('Tagihan yang pernah dibayar tidak dapat dihapus. Beri potongan bila perlu dinolkan.');
            }
            DB::delete('tagihan', (int) $g['id']);
            catat('hapus', "Tagihan {$g['siswa']}, {$g['jenis']} {$g['periode']}");
            return $g;
        });
        flash('ok', 'Tagihan dihapus.');
        redirect('bayar', 'index', ['siswa' => $g['siswa_id']]);
    }
}
