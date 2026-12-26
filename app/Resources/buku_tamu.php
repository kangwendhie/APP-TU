<?php
return [
    'tabel' => 'buku_tamu', 'satuan' => 'tamu', 'urut' => 't.tanggal DESC, t.jam_masuk DESC', 'cari' => ['t.nama', 't.instansi', 't.keperluan'],
    'kolom' => ['tanggal' => ['Tanggal', 'tgl'], 'jam_masuk' => 'Masuk', 'jam_keluar' => 'Keluar', 'nama' => 'Nama', 'instansi' => 'Instansi', 'keperluan' => 'Keperluan', 'bertemu' => 'Bertemu'],
    'rentang' => 't.tanggal',
    'isian' => [
        'nama' => ['label' => 'Nama tamu', 'wajib' => true, 'maks' => 100],
        'instansi' => ['label' => 'Instansi / alamat', 'maks' => 120],
        'no_hp' => ['label' => 'No. HP', 'maks' => 20],
        'bertemu' => ['label' => 'Bertemu dengan', 'maks' => 100],
        'keperluan' => ['label' => 'Keperluan', 'wajib' => true, 'maks' => 255],
        'tanggal' => ['label' => 'Tanggal', 'tipe' => 'tanggal', 'wajib' => true, 'bawaan' => date('Y-m-d')],
        'jam_masuk' => ['label' => 'Jam masuk', 'tipe' => 'jam', 'wajib' => true, 'bawaan' => date('H:i')],
        'jam_keluar' => ['label' => 'Jam keluar', 'tipe' => 'jam'],
    ],
];
