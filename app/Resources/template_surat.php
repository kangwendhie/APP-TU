<?php
$subjek = ['siswa' => 'Siswa', 'pegawai' => 'Pegawai', 'umum' => 'Umum'];
return [
    'tabel' => 'template_surat', 'satuan' => 'template',
    'dari' => 'template_surat t JOIN klasifikasi k ON k.id = t.klasifikasi_id', 'pilih' => 't.*, k.kode',
    'urut' => 't.nama', 'cari' => ['t.nama', 't.judul'],
    'kolom' => ['nama' => 'Nama', 'subjek' => ['Untuk', fn ($r) => e($subjek[$r['subjek']])], 'kode' => 'Kode'],
    'isian' => [
        'nama' => ['label' => 'Nama template', 'wajib' => true, 'unik' => true, 'maks' => 100],
        'subjek' => ['label' => 'Untuk', 'tipe' => 'pilih', 'wajib' => true, 'pilihan' => $subjek],
        'klasifikasi_id' => ['label' => 'Kode klasifikasi', 'tipe' => 'pilih', 'wajib' => true, 'pilihan' => fn () => App\Controllers\SuratKeluarController::klasifikasi()],
        'judul' => ['label' => 'Judul surat', 'wajib' => true, 'maks' => 150],
        'isi' => ['label' => 'Isi', 'tipe' => 'teks', 'wajib' => true, 'baris' => 18, 'maks' => 20000,
            'bantuan' => 'Isian otomatis untuk semua: {{sekolah}} {{kepala_sekolah}} {{nip_kepala}} {{tahun_ajaran}} {{tujuan}} {{keperluan}} {{tanggal}}. Siswa: {{nama}} {{nis}} {{nisn}} {{kelas}} {{ttl}} {{jk}} {{orang_tua}} {{alamat}}. Pegawai: {{nama}} {{nip}} {{jabatan}} {{tmt}} {{ttl}} {{jk}} {{alamat}}.'],
    ],
];
