<?php
use App\Controllers\SuratKeluarController;

return [
    'tabel' => 'surat_keluar', 'satuan' => 'surat',
    'urut' => 't.tanggal DESC, t.id DESC', 'cari' => ['t.nomor', 't.tujuan', 't.perihal'],
    'kolom' => ['tanggal' => ['Tanggal', 'tgl'], 'nomor' => 'Nomor', 'tujuan' => 'Tujuan', 'perihal' => 'Perihal', 'oleh' => 'Dibuat oleh'],
    'rentang' => 't.tanggal',
    'tombol_atas' => [['buat', 'Buat dari template']],
    'tombol_baris' => fn (array $r) => $r['isi'] ? '<a class="tombol kecil" href="' . e(url('surat_keluar', 'cetak', ['id' => $r['id']])) . '">Cetak</a>' : '',
    'isian' => [
        'klasifikasi_id' => ['label' => 'Kode klasifikasi', 'tipe' => 'pilih', 'wajib' => true, 'pilihan' => fn () => SuratKeluarController::klasifikasi(), 'sekali' => true, 'bantuan' => 'Nomor surat dibuat otomatis saat disimpan.'],
        'tanggal' => ['label' => 'Tanggal surat', 'tipe' => 'tanggal', 'wajib' => true, 'bawaan' => date('Y-m-d'), 'sekali' => true],
        'tujuan' => ['label' => 'Tujuan', 'wajib' => true, 'maks' => 150],
        'perihal' => ['label' => 'Perihal / judul', 'wajib' => true, 'maks' => 255],
        'isi' => ['label' => 'Isi surat', 'tipe' => 'teks', 'baris' => 14, 'maks' => 20000, 'bantuan' => 'Opsional. Bila diisi, surat bisa dicetak dengan kop. Baris "Label : isi" dicetak sejajar seperti tabel.'],
        'berkas' => ['label' => 'Arsip berkas', 'tipe' => 'berkas'],
    ],
    'sebelum' => fn (array $d, ?array $lama): array => $lama ? $d : SuratKeluarController::beriNomor($d),
];
