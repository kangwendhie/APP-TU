<?php
declare(strict_types=1);

namespace App\Controllers;

use App\Core\Aksi;
use App\Core\Auth;
use App\Core\DB;
use App\Core\Gagal;
use App\Core\HttpError;

final class DisposisiController
{
    public static function untuk(int $surat): array
    {
        return DB::all('SELECT d.*, p.nama AS pegawai FROM disposisi d JOIN pegawai p ON p.id = d.pegawai_id WHERE d.surat_masuk_id = ? ORDER BY d.id', [$surat]);
    }

    #[Aksi]
    public function index(): void
    {
        $status = isset($_GET['status']) ? masukan('status') : 'Berjalan';
        $status = in_array($status, ['', 'Berjalan', 'Selesai'], true) ? $status : '';
        tampil('disposisi', [
            'judul' => 'Disposisi', 'status' => $status,
            'baris' => DB::all('SELECT d.*, p.nama AS pegawai, s.no_surat, s.perihal, s.pengirim FROM disposisi d JOIN pegawai p ON p.id = d.pegawai_id JOIN surat_masuk s ON s.id = d.surat_masuk_id'
                . ($status ? ' WHERE d.status = ?' : '') . ' ORDER BY d.id DESC LIMIT 200', $status ? [$status] : []),
        ]);
    }

    #[Aksi(ubah: true, post: true)]
    public function simpan(): void
    {
        $surat = DB::row('SELECT * FROM surat_masuk WHERE id = ?', [masukan_int('surat')]) ?? throw new HttpError(404, 'Surat tidak ditemukan.');
        $peg = DB::val("SELECT nama FROM pegawai WHERE id = ? AND status = 'Aktif'", [masukan_int('pegawai')]);
        $instruksi = masukan('instruksi');
        $batas = masukan('batas');
        if (!$peg || $instruksi === '' || mb_strlen($instruksi) > 255) {
            throw new Gagal('Pilih penerima dan isi instruksi (maksimal 255 karakter).');
        }
        if ($batas !== '' && !tanggal_valid($batas)) {
            throw new Gagal('Batas waktu tidak valid.');
        }
        DB::tx(function () use ($surat, $peg, $instruksi, $batas): void {
            DB::insert('disposisi', [
                'surat_masuk_id' => $surat['id'], 'pegawai_id' => masukan_int('pegawai'), 'instruksi' => $instruksi,
                'batas_waktu' => $batas ?: null, 'status' => 'Berjalan', 'oleh' => Auth::user()['nama'], 'dibuat' => date('Y-m-d H:i:s'),
            ]);
            DB::update('surat_masuk', ['status' => 'Didisposisi'], (int) $surat['id']);
            catat('disposisi', "{$surat['no_surat']} ke $peg");
        });
        flash('ok', "Disposisi ke $peg tersimpan.");
        redirect('surat_masuk', 'detail', ['id' => $surat['id']]);
    }

    #[Aksi(ubah: true, post: true)]
    public function selesai(): void
    {
        $d = DB::row('SELECT * FROM disposisi WHERE id = ?', [masukan_int('id')]) ?? throw new HttpError(404, 'Disposisi tidak ditemukan.');
        DB::tx(function () use ($d): void {
            DB::update('disposisi', ['status' => 'Selesai', 'hasil' => mb_substr(masukan('hasil'), 0, 255) ?: null], (int) $d['id']);
            // Surat selesai begitu semua disposisinya selesai.
            if ((int) DB::val("SELECT COUNT(*) FROM disposisi WHERE surat_masuk_id = ? AND status <> 'Selesai'", [$d['surat_masuk_id']]) === 0) {
                DB::update('surat_masuk', ['status' => 'Selesai'], (int) $d['surat_masuk_id']);
            }
            catat('disposisi', "Disposisi #{$d['id']} selesai");
        });
        flash('ok', 'Disposisi ditandai selesai.');
        kembali();
    }
}
