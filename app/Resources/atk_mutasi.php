<?php
use App\Core\DB;
use App\Core\Gagal;

$jenis = ['masuk' => 'Masuk', 'keluar' => 'Keluar'];
// Baris yang sedang diubah/dihapus dikeluarkan dari hitungan, lalu stok hasil akhirnya tidak boleh minus.
$stok = function (int $atk, int $kecuali): int {
    DB::val('SELECT id FROM atk WHERE id = ?' . DB::forUpdate(), [$atk]);
    return (int) DB::val("SELECT COALESCE(SUM(CASE WHEN jenis = 'masuk' THEN jumlah ELSE -jumlah END), 0) FROM atk_mutasi WHERE atk_id = ? AND id <> ?", [$atk, $kecuali]);
};
return [
    'tabel' => 'atk_mutasi', 'satuan' => 'mutasi',
    'dari' => 'atk_mutasi t JOIN atk a ON a.id = t.atk_id', 'pilih' => 't.*, a.nama AS atk, a.satuan',
    'urut' => 't.tanggal DESC, t.id DESC', 'cari' => ['a.nama', 't.keterangan'],
    'kolom' => ['tanggal' => ['Tanggal', 'tgl'], 'atk' => 'ATK', 'jenis' => ['Jenis', fn ($r) => e($jenis[$r['jenis']])], 'jumlah' => ['Jumlah', 'angka'], 'satuan' => 'Satuan', 'keterangan' => 'Keterangan'],
    'saring' => ['jenis' => ['Jenis', 't.jenis', $jenis]], 'rentang' => 't.tanggal',
    'isian' => [
        'atk_id' => ['label' => 'ATK', 'tipe' => 'pilih', 'wajib' => true, 'sekali' => true, 'pilihan' => fn () => DB::pairs('SELECT id, nama FROM atk ORDER BY nama')],
        'tanggal' => ['label' => 'Tanggal', 'tipe' => 'tanggal', 'wajib' => true, 'bawaan' => date('Y-m-d')],
        'jenis' => ['label' => 'Jenis', 'tipe' => 'pilih', 'wajib' => true, 'pilihan' => $jenis],
        'jumlah' => ['label' => 'Jumlah', 'tipe' => 'angka', 'wajib' => true, 'min' => 1],
        'keterangan' => ['label' => 'Keterangan', 'maks' => 150, 'contoh' => 'Diambil oleh guru kelas VII'],
    ],
    'periksa' => function (array $d, ?array $lama) use ($stok): void {
        $sisa = $stok((int) ($d['atk_id'] ?? $lama['atk_id']), (int) ($lama['id'] ?? 0));
        if ($sisa + ($d['jenis'] === 'masuk' ? $d['jumlah'] : -$d['jumlah']) < 0) {
            throw new Gagal("Stok tidak mencukupi. Stok tersedia: $sisa.");
        }
    },
    'sebelum_hapus' => function (array $r) use ($stok): void {
        if ($stok((int) $r['atk_id'], (int) $r['id']) < 0) {
            throw new Gagal('Tidak bisa dihapus karena stok akan menjadi minus.');
        }
    },
];
