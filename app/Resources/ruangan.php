<?php
use App\Core\DB;

return [
    'tabel' => 'ruangan', 'satuan' => 'ruangan',
    'dari' => 'ruangan t LEFT JOIN pegawai p ON p.id = t.penanggung_jawab_id',
    'pilih' => 't.*, p.nama AS pj, (SELECT COUNT(*) FROM barang b WHERE b.ruangan_id = t.id) AS jenis_barang',
    'urut' => 't.nama', 'cari' => ['t.nama'],
    'kolom' => ['nama' => 'Ruangan', 'pj' => 'Penanggung Jawab', 'jenis_barang' => ['Jenis barang', 'angka'], 'keterangan' => 'Keterangan'],
    'isian' => [
        'nama' => ['label' => 'Nama ruangan', 'wajib' => true, 'unik' => true, 'maks' => 80],
        'penanggung_jawab_id' => ['label' => 'Penanggung jawab', 'tipe' => 'pilih', 'pilihan' => fn () => DB::pairs("SELECT id, nama FROM pegawai WHERE status = 'Aktif' ORDER BY nama")],
        'keterangan' => ['label' => 'Keterangan', 'maks' => 255],
    ],
];
