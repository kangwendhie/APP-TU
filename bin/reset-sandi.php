<?php
declare(strict_types=1);
// Pemakaian: php bin/reset-sandi.php nama_pengguna
// Membuat kata sandi acak baru bila administrator lupa sandinya.
if (PHP_SAPI !== 'cli') {
    exit;
}
require dirname(__DIR__) . '/app/bootstrap.php';

use App\Core\DB;

$u = DB::row('SELECT id, username FROM users WHERE username = ?', [$argv[1] ?? '']);
if (!$u) {
    fwrite(STDERR, "Pengguna tidak ditemukan. Pemakaian: php bin/reset-sandi.php nama_pengguna\n");
    exit(1);
}
$sandi = bin2hex(random_bytes(6));
DB::update('users', ['password' => password_hash($sandi, PASSWORD_DEFAULT), 'aktif' => 1], (int) $u['id']);
echo "Kata sandi baru untuk {$u['username']}: $sandi\nSegera ganti setelah masuk.\n";
