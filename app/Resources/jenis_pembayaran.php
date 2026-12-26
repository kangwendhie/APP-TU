<?php
use App\Core\DB;

$tipe = ['bulanan' => 'Bulanan (Juli s.d. Juni)', 'sekali' => 'Sekali bayar'];
return [
    'tabel' => 'jenis_pembayaran', 'satuan' => 'jenis',
    'dari' => 'jenis_pembayaran t JOIN tahun_ajaran a ON a.id = t.tahun_ajaran_id', 'pilih' => 't.*, a.nama AS tahun_ajaran',
    'urut' => 'a.nama DESC, t.nama', 'cari' => ['t.nama'],
    'kolom' => ['nama' => 'Nama', 'tahun_ajaran' => 'Tahun Ajaran', 'tipe' => ['Tipe', fn ($r) => e($tipe[$r['tipe']])], 'nominal' => ['Nominal', 'uang']],
    'isian' => [
        'nama' => ['label' => 'Nama', 'wajib' => true, 'maks' => 100, 'contoh' => 'SPP'],
        'tahun_ajaran_id' => ['label' => 'Tahun ajaran', 'tipe' => 'pilih', 'wajib' => true, 'sekali' => true, 'bawaan' => tahun_ajaran_aktif()['id'] ?? '', 'pilihan' => fn () => DB::pairs('SELECT id, nama FROM tahun_ajaran ORDER BY nama DESC')],
        'tipe' => ['label' => 'Tipe', 'tipe' => 'pilih', 'wajib' => true, 'sekali' => true, 'pilihan' => $tipe],
        'nominal' => ['label' => 'Nominal', 'tipe' => 'uang', 'wajib' => true, 'min' => 1, 'bantuan' => 'Perubahan nominal hanya berlaku untuk tagihan yang dibuat setelahnya.'],
    ],
    'periksa' => function (array $d, ?array $lama): void {
        $ada = DB::val('SELECT id FROM jenis_pembayaran WHERE nama = ? AND tahun_ajaran_id = ?', [$d['nama'], $d['tahun_ajaran_id'] ?? $lama['tahun_ajaran_id']]);
        if ($ada && (int) $ada !== (int) ($lama['id'] ?? 0)) {
            throw new App\Core\Gagal('Jenis pembayaran dengan nama itu sudah ada pada tahun ajaran tersebut.');
        }
    },
];
