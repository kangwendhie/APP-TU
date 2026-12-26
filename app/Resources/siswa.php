<?php
use App\Core\DB;
use App\Core\Gagal;

return [
    'tabel' => 'siswa', 'satuan' => 'siswa', 'detail' => true, 'impor' => true,
    'dari' => 'siswa t LEFT JOIN kelas k ON k.id = t.kelas_id', 'pilih' => 't.*, k.nama AS kelas',
    'urut' => 't.nama', 'cari' => ['t.nama', 't.nis', 't.nisn'],
    'kolom' => ['nis' => 'NIS', 'nama' => 'Nama', 'jk' => 'L/P', 'kelas' => 'Kelas', 'hp_ortu' => 'HP Orang Tua', 'status' => ['Status', 'lencana']],
    'saring' => [
        'status' => ['Status', 't.status', ['Aktif' => 'Aktif', 'Lulus' => 'Lulus', 'Pindah' => 'Pindah', 'Keluar' => 'Keluar'], 'Aktif'],
        'kelas' => ['Kelas', 't.kelas_id', fn () => DB::pairs('SELECT id, nama FROM kelas ORDER BY tingkat, nama')],
    ],
    'isian' => [
        '#1' => 'Data diri',
        'nis' => ['label' => 'NIS', 'wajib' => true, 'unik' => true, 'maks' => 20],
        'nisn' => ['label' => 'NISN', 'unik' => true, 'maks' => 20, 'pola' => '/^\d{10}$/', 'pesan' => 'NISN harus 10 angka.'],
        'nama' => ['label' => 'Nama lengkap', 'wajib' => true, 'maks' => 100],
        'nik' => ['label' => 'NIK', 'pola' => '/^\d{16}$/', 'pesan' => 'NIK harus 16 angka.'],
        'jk' => ['label' => 'Jenis kelamin', 'tipe' => 'pilih', 'wajib' => true, 'pilihan' => ['L' => 'Laki-laki', 'P' => 'Perempuan']],
        'agama' => ['label' => 'Agama', 'tipe' => 'pilih', 'pilihan' => ['Islam' => 'Islam', 'Kristen' => 'Kristen', 'Katolik' => 'Katolik', 'Hindu' => 'Hindu', 'Buddha' => 'Buddha', 'Konghucu' => 'Konghucu', 'Lainnya' => 'Lainnya']],
        'tempat_lahir' => ['label' => 'Tempat lahir', 'maks' => 60],
        'tanggal_lahir' => ['label' => 'Tanggal lahir', 'tipe' => 'tanggal'],
        'no_hp' => ['label' => 'No. HP siswa', 'maks' => 20],
        'foto' => ['label' => 'Foto', 'tipe' => 'berkas', 'jenis' => ['jpg', 'jpeg', 'png']],
        'alamat' => ['label' => 'Alamat', 'tipe' => 'teks'],
        '#2' => 'Orang tua / wali',
        'nama_ayah' => ['label' => 'Nama ayah', 'maks' => 100],
        'pekerjaan_ayah' => ['label' => 'Pekerjaan ayah', 'maks' => 60],
        'nama_ibu' => ['label' => 'Nama ibu', 'maks' => 100],
        'pekerjaan_ibu' => ['label' => 'Pekerjaan ibu', 'maks' => 60],
        'nama_wali' => ['label' => 'Nama wali', 'maks' => 100],
        'hp_ortu' => ['label' => 'No. HP orang tua/wali', 'maks' => 20],
        '#3' => 'Akademik',
        'asal_sekolah' => ['label' => 'Asal sekolah', 'maks' => 100],
        'tanggal_masuk' => ['label' => 'Tanggal masuk', 'tipe' => 'tanggal'],
        'kelas_id' => ['label' => 'Kelas', 'tipe' => 'pilih', 'pilihan' => fn () => DB::pairs('SELECT id, nama FROM kelas ORDER BY tingkat, nama')],
        'status' => ['label' => 'Status', 'tipe' => 'pilih', 'wajib' => true, 'bawaan' => 'Aktif', 'pilihan' => ['Aktif' => 'Aktif', 'Lulus' => 'Lulus', 'Pindah' => 'Pindah', 'Keluar' => 'Keluar']],
        'tanggal_keluar' => ['label' => 'Tanggal keluar', 'tipe' => 'tanggal', 'bantuan' => 'Wajib bila status bukan Aktif.'],
        'alasan_keluar' => ['label' => 'Alasan / sekolah tujuan', 'maks' => 255],
    ],
    'periksa' => function (array $d): void {
        if ($d['status'] !== 'Aktif' && !$d['tanggal_keluar']) {
            throw new Gagal('Tanggal keluar wajib diisi bila siswa berstatus ' . $d['status'] . '.');
        }
        if ($d['status'] === 'Aktif' && $d['tanggal_keluar']) {
            throw new Gagal('Kosongkan tanggal keluar bila siswa masih aktif.');
        }
    },
    'sesudah' => function (int $id, array $d): void {
        $ta = tahun_ajaran_aktif();
        if ($d['status'] === 'Aktif' && $d['kelas_id'] && $ta) {
            App\Controllers\KenaikanController::catatRiwayat($id, (int) $ta['id'], (int) $d['kelas_id']);
        }
    },
];
