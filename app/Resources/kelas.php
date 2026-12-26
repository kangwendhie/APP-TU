<?php
use App\Core\DB;

return [
    'tabel' => 'kelas', 'satuan' => 'kelas',
    'dari' => "kelas t LEFT JOIN pegawai w ON w.id = t.wali_id",
    'pilih' => "t.*, w.nama AS wali, (SELECT COUNT(*) FROM siswa s WHERE s.kelas_id = t.id AND s.status = 'Aktif') AS jumlah",
    'urut' => 't.tingkat, t.nama', 'cari' => ['t.nama', 't.jurusan', 'w.nama'],
    'kolom' => ['nama' => 'Nama Kelas', 'tingkat' => 'Tingkat', 'jurusan' => 'Jurusan', 'wali' => 'Wali Kelas', 'jumlah' => ['Siswa aktif', 'angka'], 'kapasitas' => ['Kapasitas', 'angka']],
    'isian' => [
        'nama' => ['label' => 'Nama kelas', 'wajib' => true, 'unik' => true, 'maks' => 30, 'contoh' => 'VII A'],
        'tingkat' => ['label' => 'Tingkat', 'tipe' => 'angka', 'wajib' => true, 'min' => 1, 'maksimum' => 13],
        'jurusan' => ['label' => 'Jurusan', 'maks' => 50, 'bantuan' => 'Kosongkan bila tidak ada penjurusan.'],
        'wali_id' => ['label' => 'Wali kelas', 'tipe' => 'pilih', 'pilihan' => fn () => DB::pairs("SELECT id, nama FROM pegawai WHERE status = 'Aktif' ORDER BY nama")],
        'kapasitas' => ['label' => 'Kapasitas', 'tipe' => 'angka', 'min' => 1, 'maksimum' => 1000],
    ],
];
