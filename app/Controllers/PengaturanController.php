<?php
declare(strict_types=1);

namespace App\Controllers;

use App\Core\Aksi;
use App\Core\DB;
use App\Core\Gagal;

final class PengaturanController
{
    /** kunci => [label, bantuan] */
    public const ISIAN = [
        'nama_sekolah' => ['Nama sekolah', ''],
        'instansi' => ['Dinas / yayasan', 'Baris pertama kop surat.'],
        'npsn' => ['NPSN', ''],
        'alamat' => ['Alamat', ''],
        'kota' => ['Kota / kabupaten', 'Dipakai pada tempat dan tanggal surat.'],
        'telepon' => ['Telepon', ''],
        'email' => ['Email', ''],
        'website' => ['Situs web', ''],
        'kepala_sekolah' => ['Nama kepala sekolah', ''],
        'nip_kepala' => ['NIP kepala sekolah', ''],
        'bendahara' => ['Nama bendahara', ''],
        'nip_bendahara' => ['NIP bendahara', ''],
        'singkatan' => ['Singkatan sekolah', 'Dipakai pada nomor surat.'],
        'format_nomor' => ['Format nomor surat', 'Gunakan {urut} {kode} {singkatan} {bulan} {tahun}.'],
    ];

    #[Aksi]
    public function index(): void
    {
        tampil('pengaturan', ['judul' => 'Profil sekolah']);
    }

    #[Aksi(ubah: true, post: true)]
    public function simpan(): void
    {
        if (masukan('nama_sekolah') === '') {
            throw new Gagal('Nama sekolah wajib diisi.');
        }
        $f = masukan('format_nomor');
        if (!str_contains($f, '{urut}') || !str_contains($f, '{tahun}') || mb_strlen($f) > 60) {
            throw new Gagal('Format nomor surat harus memuat {urut} dan {tahun} (maksimal 60 karakter) agar nomor tidak kembar.');
        }
        $logo = simpan_unggahan('logo', ['jpg', 'jpeg', 'png']);
        $lama = setelan('logo');
        DB::tx(function () use ($logo): void {
            foreach (array_keys(self::ISIAN) as $k) {
                simpan_setelan($k, mb_substr(masukan($k), 0, 255));
            }
            if ($logo) {
                simpan_setelan('logo', $logo);
            }
            catat('ubah', 'Profil sekolah');
        });
        if ($logo) {
            hapus_berkas($lama);
        }
        flash('ok', 'Profil sekolah tersimpan.');
        redirect('pengaturan');
    }
}
