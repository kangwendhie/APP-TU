<?php
declare(strict_types=1);

namespace App\Controllers;

use App\Core\Aksi;
use App\Core\DB;

final class LogController
{
    #[Aksi]
    public function index(): void
    {
        $tgl = masukan_tanggal('tanggal');
        tampil('log', ['judul' => 'Log aktivitas', 'tgl' => $tgl,
            'baris' => DB::all('SELECT * FROM log_aktivitas WHERE waktu BETWEEN ? AND ? ORDER BY id DESC LIMIT 500', ["$tgl 00:00:00", "$tgl 23:59:59"])]);
    }
}
