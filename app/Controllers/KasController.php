<?php
declare(strict_types=1);

namespace App\Controllers;

use App\Core\Aksi;
use App\Core\DB;

final class KasController extends CrudController
{
    public static function saldoSebelum(string $tgl): int
    {
        return (int) DB::val("SELECT COALESCE(SUM(CASE WHEN jenis = 'masuk' THEN jumlah ELSE -jumlah END), 0) FROM kas WHERE tanggal < ?", [$tgl]);
    }

    #[Aksi]
    public function index(): void
    {
        $saldo = (int) DB::val("SELECT COALESCE(SUM(CASE WHEN jenis = 'masuk' THEN jumlah ELSE -jumlah END), 0) FROM kas");
        $this->r['catatan'] = 'Saldo kas: ' . rupiah($saldo) . '. Pembayaran siswa masuk ke sini secara otomatis.';
        parent::index();
    }
}
