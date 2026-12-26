<?php
return [
    'tabel' => 'klasifikasi', 'satuan' => 'kode', 'urut' => 't.kode', 'cari' => ['t.kode', 't.nama'],
    'kolom' => ['kode' => 'Kode', 'nama' => 'Uraian'],
    'isian' => [
        'kode' => ['label' => 'Kode', 'wajib' => true, 'unik' => true, 'maks' => 20],
        'nama' => ['label' => 'Uraian', 'wajib' => true, 'maks' => 100],
    ],
];
