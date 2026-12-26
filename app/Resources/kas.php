<?php
use App\Core\Gagal;

$jenis = ['masuk' => 'Pemasukan', 'keluar' => 'Pengeluaran'];
$tolak = function (array $r): void {
    if ($r['pembayaran_id']) {
        throw new Gagal('Baris ini berasal dari kuitansi siswa. Batalkan lewat kuitansinya, bukan dari buku kas.');
    }
};
return [
    'tabel' => 'kas', 'satuan' => 'transaksi',
    'urut' => 't.tanggal DESC, t.id DESC', 'cari' => ['t.uraian', 't.kategori', 't.no_bukti'],
    'kolom' => ['tanggal' => ['Tanggal', 'tgl'], 'no_bukti' => 'No. Bukti', 'kategori' => 'Kategori', 'uraian' => 'Uraian',
        'masuk' => ['Masuk', fn ($r) => $r['jenis'] === 'masuk' ? rupiah($r['jumlah']) : '', 'kanan'],
        'keluar' => ['Keluar', fn ($r) => $r['jenis'] === 'keluar' ? rupiah($r['jumlah']) : '', 'kanan']],
    'saring' => ['jenis' => ['Jenis', 't.jenis', $jenis]],
    'rentang' => 't.tanggal',
    'terkunci' => fn (array $r): bool => (bool) $r['pembayaran_id'],
    'isian' => [
        'tanggal' => ['label' => 'Tanggal', 'tipe' => 'tanggal', 'wajib' => true, 'bawaan' => date('Y-m-d')],
        'jenis' => ['label' => 'Jenis', 'tipe' => 'pilih', 'wajib' => true, 'pilihan' => $jenis],
        'kategori' => ['label' => 'Kategori', 'wajib' => true, 'maks' => 60, 'saran' => ['Dana BOS', 'Donasi', 'Listrik, air, internet', 'ATK', 'Honor', 'Pemeliharaan', 'Kegiatan siswa', 'Konsumsi', 'Perjalanan dinas', 'Lain-lain']],
        'uraian' => ['label' => 'Uraian', 'wajib' => true, 'maks' => 255],
        'no_bukti' => ['label' => 'Nomor bukti', 'maks' => 40],
        'jumlah' => ['label' => 'Jumlah', 'tipe' => 'uang', 'wajib' => true, 'min' => 1],
    ],
    'periksa' => function (array $d, ?array $lama) use ($tolak): void {
        if ($lama) {
            $tolak($lama);
        }
    },
    'sebelum' => fn (array $d, ?array $lama): array => $lama ? $d : $d + ['petugas' => App\Core\Auth::user()['nama']],
    'sebelum_hapus' => $tolak,
];
