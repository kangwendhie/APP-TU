<?php
declare(strict_types=1);

namespace App\Controllers;

use App\Core\Aksi;
use App\Core\Auth;
use App\Core\DB;
use App\Core\Gagal;

final class AkunController
{
    #[Aksi]
    public function index(): void
    {
        tampil('akun', ['judul' => 'Akun saya', 'u' => Auth::user()]);
    }

    #[Aksi(post: true)]
    public function sandi(): void
    {
        $u = Auth::user();
        $baru = (string) ($_POST['baru'] ?? '');
        if (!password_verify((string) ($_POST['lama'] ?? ''), $u['password'])) {
            throw new Gagal('Kata sandi lama salah.');
        }
        if (mb_strlen($baru) < 8) {
            throw new Gagal('Kata sandi baru minimal 8 karakter.');
        }
        if ($baru !== ($_POST['ulang'] ?? '')) {
            throw new Gagal('Ulangan kata sandi tidak sama.');
        }
        $u['password'] = password_hash($baru, PASSWORD_DEFAULT);
        DB::update('users', ['password' => $u['password']], (int) $u['id']);
        Auth::masuk($u);
        catat('ubah', 'Mengganti kata sandi sendiri');
        flash('ok', 'Kata sandi diganti.');
        redirect('akun');
    }

    #[Aksi(post: true)]
    public function keluar(): void
    {
        Auth::keluar();
        redirect('masuk');
    }
}
