<?php
declare(strict_types=1);

namespace App\Controllers;

use App\Core\Aksi;
use App\Core\Auth;
use App\Core\DB;

final class AuthController
{
    private const BATAS = 5;
    private const JEDA_MENIT = 10;

    #[Aksi]
    public function index(): void
    {
        if (Auth::user()) {
            redirect('dashboard');
        }
        $this->form('');
    }

    private function form(string $salah): void
    {
        tampil('masuk', ['judul' => 'Masuk', 'salah' => $salah], 'layout_polos');
    }

    /** Logo sekolah, tampil juga di halaman masuk. */
    #[Aksi]
    public function logo(): void
    {
        kirim_berkas(setelan('logo'));
    }

    #[Aksi(post: true)]
    public function proses(): void
    {
        $nama = mb_substr(mb_strtolower(masukan('username')), 0, 50);
        $ip = $_SERVER['REMOTE_ADDR'] ?? '';
        $sejak = date('Y-m-d H:i:s', time() - self::JEDA_MENIT * 60);
        DB::q('DELETE FROM percobaan_login WHERE waktu < ?', [$sejak]);
        if ((int) DB::val('SELECT COUNT(*) FROM percobaan_login WHERE username = ? AND ip = ?', [$nama, $ip]) >= self::BATAS) {
            $this->form('Terlalu banyak percobaan gagal. Coba lagi dalam ' . self::JEDA_MENIT . ' menit.');
            return;
        }
        $u = DB::row('SELECT * FROM users WHERE username = ? AND aktif = 1', [$nama]);
        // Hash pembanding membuat waktu respons sama untuk nama pengguna yang tidak ada.
        $hash = $u['password'] ?? '$2y$10$usesomesillystringfore7hnbRJHxXVLeakoG8K30oukPsA.ztMG';
        if (!password_verify((string) ($_POST['password'] ?? ''), $hash) || !$u) {
            DB::insert('percobaan_login', ['username' => $nama, 'ip' => $ip, 'waktu' => date('Y-m-d H:i:s')]);
            $this->form('Nama pengguna atau kata sandi salah.');
            return;
        }
        DB::q('DELETE FROM percobaan_login WHERE username = ? AND ip = ?', [$nama, $ip]);
        DB::update('users', ['login_terakhir' => date('Y-m-d H:i:s')], (int) $u['id']);
        Auth::masuk($u);
        catat('masuk', $u['username']);
        redirect('dashboard');
    }
}
