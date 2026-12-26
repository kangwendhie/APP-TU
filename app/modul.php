<?php
/**
 * Daftar modul: kunci = nilai ?p= di URL.
 * grup menentukan hak akses (lihat App\Core\Auth), menu menentukan kelompok di bilah samping.
 * Modul tanpa controller memakai CrudController dengan definisi di app/Resources/<kunci>.php.
 */
use App\Controllers as C;

return [
    'pasang' => ['controller' => C\PasangController::class, 'grup' => null],
    'masuk' => ['controller' => C\AuthController::class, 'grup' => null],
    'akun' => ['controller' => C\AkunController::class, 'grup' => null],

    'dashboard' => ['controller' => C\DashboardController::class, 'grup' => 'dashboard', 'menu' => 'Utama', 'label' => 'Dasbor'],

    'siswa' => ['controller' => C\SiswaController::class, 'grup' => 'akademik', 'menu' => 'Kesiswaan', 'label' => 'Data Siswa'],
    'kelas' => ['grup' => 'akademik', 'menu' => 'Kesiswaan', 'label' => 'Kelas'],
    'kenaikan' => ['controller' => C\KenaikanController::class, 'grup' => 'akademik', 'menu' => 'Kesiswaan', 'label' => 'Kenaikan & Kelulusan'],
    'absen_siswa' => ['controller' => C\AbsensiController::class, 'grup' => 'akademik', 'menu' => 'Kesiswaan', 'label' => 'Absensi Siswa'],
    'tahun_ajaran' => ['grup' => 'akademik', 'menu' => 'Kesiswaan', 'label' => 'Tahun Ajaran'],

    'pegawai' => ['grup' => 'kepegawaian', 'menu' => 'Kepegawaian', 'label' => 'Guru & Pegawai'],
    'absen_pegawai' => ['controller' => C\AbsensiController::class, 'grup' => 'kepegawaian', 'menu' => 'Kepegawaian', 'label' => 'Absensi Pegawai'],
    'cuti' => ['grup' => 'kepegawaian', 'menu' => 'Kepegawaian', 'label' => 'Cuti & Izin'],

    'surat_masuk' => ['controller' => C\SuratMasukController::class, 'grup' => 'persuratan', 'menu' => 'Persuratan', 'label' => 'Surat Masuk'],
    'disposisi' => ['controller' => C\DisposisiController::class, 'grup' => 'disposisi', 'menu' => 'Persuratan', 'label' => 'Disposisi'],
    'surat_keluar' => ['controller' => C\SuratKeluarController::class, 'grup' => 'persuratan', 'menu' => 'Persuratan', 'label' => 'Surat Keluar'],
    'template_surat' => ['grup' => 'persuratan', 'menu' => 'Persuratan', 'label' => 'Template Surat'],
    'klasifikasi' => ['grup' => 'persuratan', 'menu' => 'Persuratan', 'label' => 'Kode Klasifikasi'],
    'arsip' => ['grup' => 'persuratan', 'menu' => 'Persuratan', 'label' => 'Arsip Dokumen'],

    'bayar' => ['controller' => C\BayarController::class, 'grup' => 'keuangan', 'menu' => 'Keuangan', 'label' => 'Pembayaran Siswa'],
    'tagihan' => ['controller' => C\TagihanController::class, 'grup' => 'keuangan', 'menu' => 'Keuangan', 'label' => 'Tagihan'],
    'jenis_pembayaran' => ['grup' => 'keuangan', 'menu' => 'Keuangan', 'label' => 'Jenis Pembayaran'],
    'kas' => ['controller' => C\KasController::class, 'grup' => 'keuangan', 'menu' => 'Keuangan', 'label' => 'Buku Kas'],
    'laporan' => ['controller' => C\LaporanController::class, 'grup' => 'keuangan', 'menu' => 'Keuangan', 'label' => 'Laporan Keuangan'],

    'barang' => ['grup' => 'sarpras', 'menu' => 'Sarana Prasarana', 'label' => 'Inventaris Barang'],
    'peminjaman' => ['grup' => 'sarpras', 'menu' => 'Sarana Prasarana', 'label' => 'Peminjaman'],
    'atk' => ['grup' => 'sarpras', 'menu' => 'Sarana Prasarana', 'label' => 'Persediaan ATK'],
    'atk_mutasi' => ['grup' => 'sarpras', 'menu' => 'Sarana Prasarana', 'label' => 'Keluar Masuk ATK'],
    'ruangan' => ['grup' => 'sarpras', 'menu' => 'Sarana Prasarana', 'label' => 'Ruangan'],

    'buku_tamu' => ['grup' => 'umum', 'menu' => 'Umum', 'label' => 'Buku Tamu'],
    'agenda' => ['grup' => 'umum', 'menu' => 'Umum', 'label' => 'Agenda Kegiatan'],

    'pengaturan' => ['controller' => C\PengaturanController::class, 'grup' => 'sistem', 'menu' => 'Sistem', 'label' => 'Profil Sekolah'],
    'pengguna' => ['grup' => 'sistem', 'menu' => 'Sistem', 'label' => 'Pengguna'],
    'log' => ['controller' => C\LogController::class, 'grup' => 'sistem', 'menu' => 'Sistem', 'label' => 'Log Aktivitas'],
    'cadangan' => ['controller' => C\CadanganController::class, 'grup' => 'sistem', 'menu' => 'Sistem', 'label' => 'Cadangan Data'],
];
