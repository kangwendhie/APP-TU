<?php
$stok = "(SELECT COALESCE(SUM(CASE WHEN m.jenis = 'masuk' THEN m.jumlah ELSE -m.jumlah END), 0) FROM atk_mutasi m WHERE m.atk_id = t.id)";
return [
    'tabel' => 'atk', 'satuan' => 'jenis ATK', 'pilih' => "t.*, $stok AS stok",
    'urut' => 't.nama', 'cari' => ['t.nama'],
    'kolom' => ['nama' => 'Nama', 'stok' => ['Stok', 'angka'], 'satuan' => 'Satuan', 'stok_minimum' => ['Stok minimum', 'angka'],
        'ket' => ['Keterangan', fn ($r) => (int) $r['stok'] <= 0 ? lencana('Habis') : ((int) $r['stok'] <= (int) $r['stok_minimum'] ? lencana('Menipis') : '')]],
    'isian' => [
        'nama' => ['label' => 'Nama', 'wajib' => true, 'unik' => true, 'maks' => 100],
        'satuan' => ['label' => 'Satuan', 'wajib' => true, 'maks' => 20, 'contoh' => 'rim'],
        'stok_minimum' => ['label' => 'Stok minimum', 'tipe' => 'angka', 'wajib' => true, 'min' => 0, 'bawaan' => 0, 'bantuan' => 'Stok diisi lewat menu Keluar Masuk ATK.'],
    ],
];
