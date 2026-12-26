<?php
use App\Core\DB;
use App\Core\Gagal;

return [
    'tabel' => 'peminjaman', 'satuan' => 'peminjaman',
    'dari' => 'peminjaman t JOIN barang b ON b.id = t.barang_id',
    'pilih' => "t.*, b.nama AS barang, CASE WHEN t.tanggal_kembali IS NULL THEN 'Dipinjam' ELSE 'Kembali' END AS status",
    'urut' => 't.tanggal_pinjam DESC, t.id DESC', 'cari' => ['t.peminjam', 'b.nama'],
    'kolom' => ['barang' => 'Barang', 'peminjam' => 'Peminjam', 'jumlah' => ['Jumlah', 'angka'], 'tanggal_pinjam' => ['Dipinjam', 'tgl'], 'batas_kembali' => ['Batas kembali', 'tgl'], 'tanggal_kembali' => ['Dikembalikan', 'tgl'], 'status' => ['Status', 'lencana']],
    'saring' => ['status' => ['Status', "CASE WHEN t.tanggal_kembali IS NULL THEN 'Dipinjam' ELSE 'Kembali' END", ['Dipinjam' => 'Dipinjam', 'Kembali' => 'Kembali']]],
    'isian' => [
        'barang_id' => ['label' => 'Barang', 'tipe' => 'cari', 'wajib' => true, 'pilihan' => function () {
            $o = [];
            foreach (DB::all('SELECT id, kode, nama FROM barang ORDER BY nama') as $b) {
                $o[$b['id']] = "{$b['nama']} ({$b['kode']})";
            }
            return $o;
        }],
        'peminjam' => ['label' => 'Peminjam', 'wajib' => true, 'maks' => 100],
        'jumlah' => ['label' => 'Jumlah', 'tipe' => 'angka', 'wajib' => true, 'min' => 1, 'bawaan' => 1],
        'tanggal_pinjam' => ['label' => 'Tanggal pinjam', 'tipe' => 'tanggal', 'wajib' => true, 'bawaan' => date('Y-m-d')],
        'batas_kembali' => ['label' => 'Batas kembali', 'tipe' => 'tanggal'],
        'tanggal_kembali' => ['label' => 'Tanggal dikembalikan', 'tipe' => 'tanggal', 'bantuan' => 'Isi saat barang sudah kembali.'],
        'keterangan' => ['label' => 'Keterangan', 'maks' => 255],
    ],
    'periksa' => function (array $d, ?array $lama): void {
        foreach (['batas_kembali' => 'Batas kembali', 'tanggal_kembali' => 'Tanggal dikembalikan'] as $k => $n) {
            if ($d[$k] && $d[$k] < $d['tanggal_pinjam']) {
                throw new Gagal("$n tidak boleh sebelum tanggal pinjam.");
            }
        }
        if (!$d['tanggal_kembali']) {
            $stok = (int) DB::val('SELECT jumlah FROM barang WHERE id = ?' . DB::forUpdate(), [$d['barang_id']]);
            $pinjam = (int) DB::val('SELECT COALESCE(SUM(jumlah), 0) FROM peminjaman WHERE barang_id = ? AND tanggal_kembali IS NULL AND id <> ?', [$d['barang_id'], $lama['id'] ?? 0]);
            if ($d['jumlah'] > $stok - $pinjam) {
                throw new Gagal('Barang yang tersedia tinggal ' . ($stok - $pinjam) . '.');
            }
        }
    },
];
