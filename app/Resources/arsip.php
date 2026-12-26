<?php
use App\Core\DB;

$kategori = ['Ijazah', 'SKHUN / Transkrip', 'Rapor', 'Kartu Keluarga', 'Akta Kelahiran', 'KTP', 'SK Pegawai', 'Sertifikat', 'Akreditasi', 'Perjanjian', 'Lainnya'];
$kategori = array_combine($kategori, $kategori);
return [
    'tabel' => 'arsip', 'satuan' => 'dokumen',
    'dari' => 'arsip t LEFT JOIN siswa s ON s.id = t.siswa_id LEFT JOIN pegawai p ON p.id = t.pegawai_id',
    'pilih' => 't.*, COALESCE(s.nama, p.nama) AS pemilik',
    'urut' => 't.tanggal DESC, t.id DESC', 'cari' => ['t.nama', 's.nama', 'p.nama', 't.lokasi'],
    'kolom' => ['nama' => 'Dokumen', 'kategori' => 'Kategori', 'pemilik' => 'Pemilik', 'tanggal' => ['Tanggal', 'tgl'], 'lokasi' => 'Lokasi Fisik'],
    'saring' => ['kategori' => ['Kategori', 't.kategori', $kategori]],
    'isian' => [
        'nama' => ['label' => 'Nama dokumen', 'wajib' => true, 'maks' => 150],
        'kategori' => ['label' => 'Kategori', 'tipe' => 'pilih', 'wajib' => true, 'pilihan' => $kategori],
        'siswa_id' => ['label' => 'Milik siswa', 'tipe' => 'cari', 'pilihan' => fn () => App\Controllers\SiswaController::daftarPilihan()],
        'pegawai_id' => ['label' => 'Milik pegawai', 'tipe' => 'pilih', 'pilihan' => fn () => DB::pairs('SELECT id, nama FROM pegawai ORDER BY nama')],
        'tanggal' => ['label' => 'Tanggal dokumen', 'tipe' => 'tanggal', 'wajib' => true, 'bawaan' => date('Y-m-d')],
        'lokasi' => ['label' => 'Lokasi fisik', 'maks' => 100, 'contoh' => 'Lemari 2, map biru'],
        'berkas' => ['label' => 'Berkas', 'tipe' => 'berkas'],
        'keterangan' => ['label' => 'Keterangan', 'maks' => 255],
    ],
    'periksa' => function (array $d): void {
        if ($d['siswa_id'] && $d['pegawai_id']) {
            throw new App\Core\Gagal('Pilih salah satu pemilik: siswa atau pegawai.');
        }
    },
];
