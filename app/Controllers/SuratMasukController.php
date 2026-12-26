<?php
declare(strict_types=1);

namespace App\Controllers;

use App\Core\Aksi;
use App\Core\DB;

final class SuratMasukController extends CrudController
{
    protected function tambahan(array $d): string
    {
        ob_start();
        (static function (array $v): void {
            extract($v);
            require BASE . '/app/Views/disposisi_surat.php';
        })(['surat' => $d, 'disposisi' => DisposisiController::untuk((int) $d['id']), 'pegawai' => DB::pairs("SELECT id, nama FROM pegawai WHERE status = 'Aktif' ORDER BY nama")]);
        return ob_get_clean();
    }

    #[Aksi(ubah: true, post: true)]
    public function selesai(): void
    {
        $s = $this->ambil(masukan_int('id'));
        DB::update('surat_masuk', ['status' => 'Selesai'], (int) $s['id']);
        catat('ubah', "Surat masuk {$s['no_surat']} selesai");
        flash('ok', 'Surat ditandai selesai.');
        redirect('surat_masuk', 'detail', ['id' => $s['id']]);
    }

    #[Aksi]
    public function lembar(): void
    {
        $s = $this->ambil(masukan_int('id'));
        tampil('cetak/disposisi', ['judul' => 'Lembar disposisi', 's' => $s, 'disposisi' => DisposisiController::untuk((int) $s['id'])], 'cetak/layout');
    }
}
