<?php
return [
    'tabel' => 'agenda', 'satuan' => 'agenda', 'urut' => 't.mulai DESC', 'cari' => ['t.judul', 't.tempat'],
    'kolom' => ['judul' => 'Kegiatan', 'mulai' => ['Mulai', 'tgl'], 'selesai' => ['Selesai', 'tgl'], 'tempat' => 'Tempat', 'keterangan' => 'Keterangan'],
    'rentang' => 't.mulai',
    'isian' => [
        'judul' => ['label' => 'Nama kegiatan', 'wajib' => true, 'maks' => 150],
        'tempat' => ['label' => 'Tempat', 'maks' => 100],
        'mulai' => ['label' => 'Mulai', 'tipe' => 'tanggal', 'wajib' => true],
        'selesai' => ['label' => 'Selesai', 'tipe' => 'tanggal', 'wajib' => true],
        'keterangan' => ['label' => 'Keterangan', 'tipe' => 'teks'],
    ],
    'periksa' => function (array $d): void {
        if ($d['selesai'] < $d['mulai']) {
            throw new App\Core\Gagal('Tanggal selesai tidak boleh sebelum tanggal mulai.');
        }
    },
];
