<?php
use App\Core\DB;

$samakan = fn (array $a) => array_combine($a, $a);
$kategori = $samakan(['Mebel', 'Elektronik', 'Komputer & TIK', 'Alat laboratorium', 'Alat olahraga', 'Buku', 'Kendaraan', 'Lainnya']);
$kondisi = $samakan(['Baik', 'Rusak ringan', 'Rusak berat']);
$ruang = fn () => DB::pairs('SELECT id, nama FROM ruangan ORDER BY nama');
return [
    'tabel' => 'barang', 'satuan' => 'barang', 'impor' => true,
    'dari' => 'barang t LEFT JOIN ruangan r ON r.id = t.ruangan_id', 'pilih' => 't.*, r.nama AS ruangan',
    'urut' => 't.nama', 'cari' => ['t.kode', 't.nama', 't.merk'],
    'kolom' => ['kode' => 'Kode', 'nama' => 'Nama', 'kategori' => 'Kategori', 'ruangan' => 'Ruangan', 'jumlah' => ['Jumlah', 'angka'], 'satuan' => 'Satuan', 'kondisi' => ['Kondisi', 'lencana'], 'harga' => ['Harga satuan', 'uang']],
    'saring' => ['kondisi' => ['Kondisi', 't.kondisi', $kondisi], 'kategori' => ['Kategori', 't.kategori', $kategori], 'ruangan' => ['Ruangan', 't.ruangan_id', $ruang]],
    'isian' => [
        'kode' => ['label' => 'Kode barang', 'wajib' => true, 'unik' => true, 'maks' => 40],
        'nama' => ['label' => 'Nama barang', 'wajib' => true, 'maks' => 120],
        'kategori' => ['label' => 'Kategori', 'tipe' => 'pilih', 'wajib' => true, 'pilihan' => $kategori],
        'merk' => ['label' => 'Merek / tipe', 'maks' => 80],
        'ruangan_id' => ['label' => 'Ruangan', 'tipe' => 'pilih', 'pilihan' => $ruang],
        'jumlah' => ['label' => 'Jumlah', 'tipe' => 'angka', 'wajib' => true, 'min' => 1, 'bawaan' => 1],
        'satuan' => ['label' => 'Satuan', 'wajib' => true, 'maks' => 20, 'bawaan' => 'unit'],
        'kondisi' => ['label' => 'Kondisi', 'tipe' => 'pilih', 'wajib' => true, 'bawaan' => 'Baik', 'pilihan' => $kondisi, 'bantuan' => 'Barang sejenis dengan kondisi berbeda dicatat dengan kode terpisah.'],
        'tahun' => ['label' => 'Tahun perolehan', 'tipe' => 'angka', 'min' => 1945, 'maksimum' => (int) date('Y') + 1],
        'sumber_dana' => ['label' => 'Sumber dana', 'maks' => 40, 'saran' => ['BOS', 'APBD', 'APBN', 'Komite', 'Yayasan', 'Hibah']],
        'harga' => ['label' => 'Harga satuan', 'tipe' => 'uang'],
        'keterangan' => ['label' => 'Keterangan', 'maks' => 255],
    ],
    'periksa' => function (array $d, ?array $lama): void {
        if ($lama) {
            $pinjam = (int) DB::val('SELECT COALESCE(SUM(jumlah), 0) FROM peminjaman WHERE barang_id = ? AND tanggal_kembali IS NULL', [$lama['id']]);
            if ($d['jumlah'] < $pinjam) {
                throw new App\Core\Gagal("Jumlah tidak boleh kurang dari yang sedang dipinjam ($pinjam).");
            }
        }
    },
];
