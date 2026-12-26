<?php
use App\Core\DB;
use App\Core\Gagal;

return [
    'tabel' => 'tahun_ajaran', 'satuan' => 'tahun ajaran', 'urut' => 't.nama DESC', 'cari' => ['t.nama'],
    'kolom' => ['nama' => 'Tahun Ajaran', 'aktif' => ['Status', fn ($r) => $r['aktif'] ? lencana('Aktif') : '']],
    'isian' => [
        'nama' => ['label' => 'Tahun ajaran', 'wajib' => true, 'unik' => true, 'maks' => 9, 'contoh' => '2026/2027'],
        'aktif' => ['label' => 'Status', 'tipe' => 'pilih', 'wajib' => true, 'pilihan' => ['0' => 'Tidak aktif', '1' => 'Aktif (dipakai saat ini)']],
    ],
    'periksa' => function (array $d, ?array $lama): void {
        if (!preg_match('#^(\d{4})/(\d{4})$#', $d['nama'], $m) || (int) $m[2] !== (int) $m[1] + 1) {
            throw new Gagal('Tahun ajaran harus berbentuk 2026/2027.');
        }
        if ($lama && $lama['aktif'] && !$d['aktif']) {
            throw new Gagal('Harus ada satu tahun ajaran aktif. Aktifkan tahun ajaran lain, yang ini otomatis nonaktif.');
        }
    },
    'sesudah' => function (int $id, array $d): void {
        if ($d['aktif']) {
            DB::q('UPDATE tahun_ajaran SET aktif = 0 WHERE id <> ?', [$id]);
        }
    },
    'sebelum_hapus' => function (array $r): void {
        if ($r['aktif']) {
            throw new Gagal('Tahun ajaran aktif tidak dapat dihapus.');
        }
    },
];
