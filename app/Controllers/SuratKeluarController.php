<?php
declare(strict_types=1);

namespace App\Controllers;

use App\Core\Aksi;
use App\Core\Auth;
use App\Core\DB;
use App\Core\Gagal;
use App\Core\HttpError;

final class SuratKeluarController extends CrudController
{
    public static function klasifikasi(): array
    {
        $o = [];
        foreach (DB::all('SELECT id, kode, nama FROM klasifikasi ORDER BY kode') as $k) {
            $o[$k['id']] = "{$k['kode']} - {$k['nama']}";
        }
        return $o;
    }

    /** Memberi nomor surat; harus dipanggil di dalam transaksi. */
    public static function beriNomor(array $d): array
    {
        $tahun = substr($d['tanggal'], 0, 4);
        $d['nomor'] = strtr(setelan('format_nomor'), [
            '{urut}' => str_pad((string) DB::nomorBerikut("surat_keluar:$tahun"), 3, '0', STR_PAD_LEFT),
            '{kode}' => DB::val('SELECT kode FROM klasifikasi WHERE id = ?', [$d['klasifikasi_id']]),
            '{singkatan}' => setelan('singkatan'),
            '{bulan}' => romawi((int) substr($d['tanggal'], 5, 2)),
            '{tahun}' => $tahun,
        ]);
        $d['oleh'] = Auth::user()['nama'] ?? null;
        return $d;
    }

    private function template(): array
    {
        return DB::row('SELECT * FROM template_surat WHERE id = ?', [masukan_int('template')]) ?? throw new HttpError(404, 'Template tidak ditemukan.');
    }

    #[Aksi(ubah: true)]
    public function buat(): void
    {
        $t = masukan_int('template') ? $this->template() : null;
        $this->formBuat($t, []);
    }

    private function formBuat(?array $t, array $salah): void
    {
        $opsi = match ($t['subjek'] ?? '') {
            'siswa' => SiswaController::daftarPilihan(),
            'pegawai' => DB::pairs('SELECT id, nama FROM pegawai ORDER BY nama'),
            default => [],
        };
        tampil('surat_buat', ['judul' => 'Buat surat', 't' => $t, 'opsi' => $opsi, 'salah' => $salah,
            'template' => DB::pairs('SELECT id, nama FROM template_surat ORDER BY nama')]);
    }

    #[Aksi(ubah: true, post: true)]
    public function terbitkan(): void
    {
        $t = $this->template();
        $tgl = masukan('tanggal');
        $perlu = masukan('keperluan');
        $salah = [];
        if (!tanggal_valid($tgl)) {
            $salah['tanggal'] = 'Tanggal tidak valid.';
        }
        if ($perlu === '' || mb_strlen($perlu) > 2000) {
            $salah['keperluan'] = 'Wajib diisi, maksimal 2000 karakter.';
        }
        $isian = [
            'sekolah' => setelan('nama_sekolah'), 'kepala_sekolah' => setelan('kepala_sekolah', '-'), 'nip_kepala' => setelan('nip_kepala', '-'),
            'tahun_ajaran' => tahun_ajaran_aktif()['nama'] ?? '-', 'keperluan' => $perlu, 'tanggal' => $salah ? '' : tgl($tgl),
        ];
        $siswa = $pegawai = null;
        if ($t['subjek'] === 'umum') {
            $tujuan = masukan('tujuan');
            if ($tujuan === '' || mb_strlen($tujuan) > 150) {
                $salah['tujuan'] = 'Wajib diisi, maksimal 150 karakter.';
            }
        } else {
            $id = masukan_int('subjek');
            $o = $t['subjek'] === 'siswa'
                ? DB::row('SELECT s.*, k.nama AS kelas FROM siswa s LEFT JOIN kelas k ON k.id = s.kelas_id WHERE s.id = ?', [$id])
                : DB::row('SELECT * FROM pegawai WHERE id = ?', [$id]);
            if (!$o) {
                $salah['subjek'] = 'Pilih ' . $t['subjek'] . ' dari daftar.';
            }
            $tujuan = $o['nama'] ?? '';
            $t['subjek'] === 'siswa' ? $siswa = $id : $pegawai = $id;
            $isian += [
                'nama' => $o['nama'] ?? '', 'jk' => ($o['jk'] ?? '') === 'L' ? 'Laki-laki' : 'Perempuan', 'alamat' => $o['alamat'] ?? '',
                'ttl' => implode(', ', array_filter([$o['tempat_lahir'] ?? '', tgl($o['tanggal_lahir'] ?? null)])),
                'nis' => $o['nis'] ?? '', 'nisn' => $o['nisn'] ?? '', 'kelas' => $o['kelas'] ?? '',
                'orang_tua' => ($o['nama_ayah'] ?? '') ?: (($o['nama_ibu'] ?? '') ?: ($o['nama_wali'] ?? '')),
                'nip' => $o['nip'] ?? '', 'jabatan' => $o['jabatan'] ?? '', 'tmt' => tgl($o['tmt'] ?? null),
            ];
        }
        if ($salah) {
            $this->formBuat($t, $salah);
            return;
        }
        $isian['tujuan'] = $tujuan;
        $ganti = [];
        foreach ($isian as $k => $v) {
            // Alamat berbaris banyak dirapikan agar tetap satu baris data.
            $ganti['{{' . $k . '}}'] = $k === 'keperluan' ? $v : (preg_replace('/\s+/', ' ', (string) $v) ?: '-');
        }
        $id = DB::tx(function () use ($t, $tgl, $tujuan, $ganti, $siswa, $pegawai): int {
            $d = self::beriNomor(['klasifikasi_id' => $t['klasifikasi_id'], 'tanggal' => $tgl, 'tujuan' => $tujuan, 'perihal' => $t['judul'],
                'isi' => strtr($t['isi'], $ganti), 'siswa_id' => $siswa, 'pegawai_id' => $pegawai]);
            catat('tambah', "Surat {$d['nomor']}: {$t['nama']} untuk $tujuan");
            return DB::insert('surat_keluar', $d);
        });
        redirect('surat_keluar', 'cetak', ['id' => $id]);
    }

    #[Aksi]
    public function cetak(): void
    {
        $s = $this->ambil(masukan_int('id'));
        if (!$s['isi']) {
            throw new Gagal('Surat ini tidak memiliki isi untuk dicetak.');
        }
        tampil('cetak/surat', ['judul' => $s['perihal'], 's' => $s], 'cetak/layout');
    }
}
