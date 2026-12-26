<?php
declare(strict_types=1);

namespace App\Controllers;

use App\Core\Aksi;
use App\Core\DB;
use App\Core\Gagal;
use App\Core\Pemasang;

final class PasangController
{
    #[Aksi]
    public function index(): void
    {
        $this->form([]);
    }

    private function form(array $salah): void
    {
        tampil('pasang', ['judul' => 'Pemasangan', 'salah' => $salah, 'driver' => DB::isSqlite() ? 'SQLite' : 'MySQL/MariaDB'], 'layout_polos');
    }

    #[Aksi(post: true)]
    public function simpan(): void
    {
        $salah = [];
        foreach (['sekolah', 'nama'] as $k) {
            if (masukan($k) === '' || mb_strlen(masukan($k)) > 100) {
                $salah[$k] = 'Wajib diisi, maksimal 100 karakter.';
            }
        }
        if (!preg_match('/^[a-z0-9._-]{3,50}$/', masukan('username'))) {
            $salah['username'] = '3-50 karakter: huruf kecil, angka, titik, garis.';
        }
        $sandi = (string) ($_POST['password'] ?? '');
        if (mb_strlen($sandi) < 8) {
            $salah['password'] = 'Minimal 8 karakter.';
        } elseif ($sandi !== ($_POST['password2'] ?? '')) {
            $salah['password2'] = 'Tidak sama dengan kata sandi di atas.';
        }
        if ($salah) {
            $this->form($salah);
            return;
        }
        Pemasang::pasang(masukan('sekolah'), masukan('nama'), masukan('username'), $sandi, masukan('contoh') === '1');
        flash('ok', 'Pemasangan selesai. Silakan masuk.');
        redirect('masuk');
    }
}
