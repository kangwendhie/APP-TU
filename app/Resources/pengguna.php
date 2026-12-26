<?php
use App\Core\Auth;
use App\Core\DB;
use App\Core\Gagal;

$adminLain = fn (int $id): bool => (int) DB::val("SELECT COUNT(*) FROM users WHERE peran = 'admin' AND aktif = 1 AND id <> ?", [$id]) > 0;
return [
    'tabel' => 'users', 'satuan' => 'pengguna', 'pilih' => 't.id, t.nama, t.username, t.peran, t.aktif, t.login_terakhir',
    'urut' => 't.nama', 'cari' => ['t.nama', 't.username'],
    'kolom' => ['nama' => 'Nama', 'username' => 'Nama pengguna', 'peran' => ['Peran', fn ($r) => e(Auth::PERAN[$r['peran']])], 'aktif' => ['Status', fn ($r) => lencana($r['aktif'] ? 'Aktif' : 'Nonaktif')], 'login_terakhir' => 'Masuk terakhir'],
    'isian' => [
        'nama' => ['label' => 'Nama', 'wajib' => true, 'maks' => 100],
        'username' => ['label' => 'Nama pengguna', 'wajib' => true, 'unik' => true, 'maks' => 50, 'pola' => '/^[a-z0-9._-]{3,50}$/', 'pesan' => 'Nama pengguna 3-50 karakter: huruf kecil, angka, titik, garis.'],
        'peran' => ['label' => 'Peran', 'tipe' => 'pilih', 'wajib' => true, 'pilihan' => Auth::PERAN],
        'aktif' => ['label' => 'Status', 'tipe' => 'pilih', 'wajib' => true, 'bawaan' => '1', 'pilihan' => ['1' => 'Aktif', '0' => 'Nonaktif']],
        'password' => ['label' => 'Kata sandi', 'tipe' => 'sandi', 'bantuan' => 'Minimal 8 karakter. Saat mengubah pengguna, kosongkan bila tidak diganti.'],
    ],
    'periksa' => function (array $d, ?array $lama) use ($adminLain): void {
        if (!$lama && !$d['password']) {
            throw new Gagal('Kata sandi wajib diisi untuk pengguna baru.');
        }
        if ($d['password'] && mb_strlen($d['password']) < 8) {
            throw new Gagal('Kata sandi minimal 8 karakter.');
        }
        if ($lama && ($d['peran'] !== 'admin' || !(int) $d['aktif']) && !$adminLain((int) $lama['id'])) {
            throw new Gagal('Harus ada minimal satu administrator aktif.');
        }
    },
    'sebelum' => function (array $d): array {
        if ($d['password']) {
            $d['password'] = password_hash($d['password'], PASSWORD_DEFAULT);
        } else {
            unset($d['password']);
        }
        return $d;
    },
    'sebelum_hapus' => function (array $r) use ($adminLain): void {
        if ((int) $r['id'] === Auth::id()) {
            throw new Gagal('Anda tidak dapat menghapus akun sendiri.');
        }
        if (!$adminLain((int) $r['id'])) {
            throw new Gagal('Harus ada minimal satu administrator aktif.');
        }
    },
];
