<?php
declare(strict_types=1);

namespace App\Controllers;

use App\Core\Aksi;
use App\Core\DB;
use App\Core\Gagal;

/** Dipakai modul absen_siswa dan absen_pegawai. */
final class AbsensiController
{
    private const STATUS = [
        'absen_siswa' => ['H' => 'Hadir', 'S' => 'Sakit', 'I' => 'Izin', 'A' => 'Alpa'],
        'absen_pegawai' => ['H' => 'Hadir', 'S' => 'Sakit', 'I' => 'Izin', 'C' => 'Cuti', 'D' => 'Dinas luar', 'A' => 'Alpa'],
    ];

    private bool $siswa;
    private string $fk;

    public function __construct(private string $p)
    {
        $this->siswa = $p === 'absen_siswa';
        $this->fk = $this->siswa ? 'siswa_id' : 'pegawai_id';
    }

    private function orang(int $kelas): array
    {
        return $this->siswa
            ? DB::all("SELECT id, nama, nis AS nomor FROM siswa WHERE status = 'Aktif' AND kelas_id = ? ORDER BY nama", [$kelas])
            : DB::all("SELECT id, nama, jabatan AS nomor FROM pegawai WHERE status = 'Aktif' ORDER BY nama");
    }

    private function kelas(): array
    {
        return $this->siswa ? DB::pairs('SELECT id, nama FROM kelas ORDER BY tingkat, nama') : [];
    }

    #[Aksi]
    public function index(): void
    {
        $tgl = masukan_tanggal('tanggal');
        $kelas = $this->kelas();
        $k = masukan_int('kelas') ?: (int) array_key_first($kelas);
        $isi = [];
        foreach (DB::all("SELECT * FROM {$this->p} WHERE tanggal = ?", [$tgl]) as $b) {
            $isi[$b[$this->fk]] = $b;
        }
        $cuti = $this->siswa ? [] : DB::pairs("SELECT pegawai_id, jenis FROM cuti WHERE status = 'Disetujui' AND mulai <= ? AND selesai >= ?", [$tgl, $tgl]);
        tampil('absensi', [
            'judul' => modul($this->p)['label'], 'p' => $this->p, 'tgl' => $tgl, 'kelas' => $kelas, 'k' => $k,
            'orang' => $this->orang($k), 'isi' => $isi, 'cuti' => $cuti, 'status' => self::STATUS[$this->p],
        ]);
    }

    #[Aksi(ubah: true, post: true)]
    public function simpan(): void
    {
        $tgl = masukan('tanggal');
        $k = masukan_int('kelas');
        if (!tanggal_valid($tgl) || $tgl > date('Y-m-d')) {
            throw new Gagal('Tanggal absensi tidak valid atau belum terjadi.');
        }
        $status = masukan_larik('status');
        $ket = masukan_larik('ket');
        $n = DB::tx(function () use ($tgl, $k, $status, $ket): int {
            $n = 0;
            foreach ($this->orang($k) as $o) {
                $s = $status[$o['id']] ?? '';
                if (!isset(self::STATUS[$this->p][$s])) {
                    continue;
                }
                $data = ['status' => $s, 'keterangan' => mb_substr(trim($ket[$o['id']] ?? ''), 0, 150) ?: null];
                $id = DB::val("SELECT id FROM {$this->p} WHERE {$this->fk} = ? AND tanggal = ?", [$o['id'], $tgl]);
                $id ? DB::update($this->p, $data, (int) $id) : DB::insert($this->p, $data + [$this->fk => $o['id'], 'tanggal' => $tgl]);
                $n++;
            }
            catat('absensi', modul($this->p)['label'] . " $tgl: $n orang");
            return $n;
        });
        flash($n ? 'ok' : 'gagal', $n ? "Absensi $n orang tersimpan." : 'Belum ada status yang dipilih.');
        redirect($this->p, 'index', ['tanggal' => $tgl] + ($this->siswa ? ['kelas' => $k] : []));
    }

    #[Aksi]
    public function rekap(): void
    {
        $bulan = masukan_bulan();
        $kelas = $this->kelas();
        $k = masukan_int('kelas') ?: (int) array_key_first($kelas);
        $hitung = [];
        $akhir = date('Y-m-t', strtotime("$bulan-01"));
        foreach (DB::all("SELECT {$this->fk} AS id, status, COUNT(*) AS n FROM {$this->p} WHERE tanggal BETWEEN ? AND ? GROUP BY {$this->fk}, status", ["$bulan-01", $akhir]) as $b) {
            $hitung[$b['id']][$b['status']] = (int) $b['n'];
        }
        $status = self::STATUS[$this->p];
        $orang = $this->orang($k);
        if (masukan('csv')) {
            kirim_csv("rekap-{$this->p}-$bulan", ['Nama', $this->siswa ? 'NIS' : 'Jabatan', ...array_values($status)],
                array_map(static fn ($o) => [$o['nama'], (string) $o['nomor'], ...array_map(static fn ($s) => $hitung[$o['id']][$s] ?? 0, array_keys($status))], $orang));
        }
        tampil('absensi_rekap', compact('bulan', 'kelas', 'k', 'hitung', 'status', 'orang') + ['judul' => 'Rekap ' . mb_strtolower(modul($this->p)['label']), 'p' => $this->p, 'siswa' => $this->siswa]);
    }
}
