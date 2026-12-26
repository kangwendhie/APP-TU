<?php
/** Data contoh fiktif. Dijalankan di dalam transaksi pemasangan. */
use App\Controllers\KenaikanController;
use App\Controllers\TagihanController;
use App\Core\DB;

return static function (): void {
    foreach (['instansi' => 'YAYASAN CONTOH PENDIDIKAN', 'npsn' => '00000000', 'alamat' => 'Jl. Contoh No. 1', 'kota' => 'Kota Contoh', 'telepon' => '(000) 000000',
        'email' => 'tu@sekolah.example', 'kepala_sekolah' => 'Rahmat Hidayat, M.Pd.', 'nip_kepala' => '-', 'bendahara' => 'Sri Wahyuni, S.E.', 'nip_bendahara' => '-'] as $k => $v) {
        simpan_setelan($k, $v);
    }
    $ta = tahun_ajaran_aktif();
    $hari = static fn (string $geser): string => date('Y-m-d', strtotime($geser));

    $pegawai = [];
    foreach ([
        ['Rahmat Hidayat, M.Pd.', 'L', 'Guru', 'Kepala Sekolah', 'GTY/PTY'], ['Dewi Lestari, S.Pd.', 'P', 'Guru', 'Bahasa Indonesia', 'GTY/PTY'],
        ['Agus Salim, S.Pd.', 'L', 'Guru', 'Matematika', 'PPPK'], ['Nur Aini, S.Si.', 'P', 'Guru', 'IPA', 'PNS'],
        ['Sri Wahyuni, S.E.', 'P', 'Tenaga Kependidikan', 'Bendahara', 'GTY/PTY'], ['Budi Santoso', 'L', 'Tenaga Kependidikan', 'Staf Tata Usaha', 'Honorer'],
    ] as $i => [$n, $jk, $jenis, $jab, $st]) {
        $pegawai[] = DB::insert('pegawai', ['nama' => $n, 'jk' => $jk, 'jenis' => $jenis, 'jabatan' => $jab, 'status_kepegawaian' => $st, 'tmt' => (2012 + $i) . '-07-01', 'status' => 'Aktif']);
    }
    $kelas = [];
    foreach ([['VII A', 7], ['VII B', 7], ['VIII A', 8], ['IX A', 9]] as $i => [$n, $t]) {
        $kelas[] = DB::insert('kelas', ['nama' => $n, 'tingkat' => $t, 'wali_id' => $pegawai[1 + $i % 3], 'kapasitas' => 32]);
    }

    $depan = ['Ahmad', 'Aisyah', 'Bagus', 'Citra', 'Dimas', 'Eka', 'Fajar', 'Gita', 'Hendra', 'Indah', 'Joko', 'Kartika', 'Lukman', 'Maya', 'Naufal', 'Olivia'];
    $belakang = ['Pratama', 'Wulandari', 'Saputra', 'Maharani', 'Nugroho', 'Permata', 'Ramadhan', 'Anggraini'];
    $siswa = [];
    for ($i = 0; $i < 40; $i++) {
        $k = $kelas[$i % 4];
        $id = DB::insert('siswa', [
            'nis' => (string) (24001 + $i), 'nama' => $depan[$i % 16] . ' ' . $belakang[($i * 3 + intdiv($i, 16)) % 8], 'jk' => $i % 2 ? 'P' : 'L',
            'tempat_lahir' => 'Kota Contoh', 'tanggal_lahir' => (2013 - intdiv($i % 4, 2)) . sprintf('-%02d-%02d', $i % 12 + 1, $i % 27 + 1), 'agama' => 'Islam',
            'alamat' => 'Jl. Contoh No. ' . ($i + 2), 'nama_ayah' => 'Bapak ' . $belakang[$i % 8], 'nama_ibu' => 'Ibu ' . $belakang[($i + 3) % 8],
            'tanggal_masuk' => substr($ta['nama'], 0, 4) . '-07-15', 'kelas_id' => $k, 'status' => 'Aktif',
        ]);
        KenaikanController::catatRiwayat($id, (int) $ta['id'], $k);
        $siswa[] = $id;
    }

    // SPP setahun; sebagian siswa sudah membayar beberapa bulan pertama yang telah lewat.
    $spp = DB::insert('jenis_pembayaran', ['nama' => 'SPP', 'tipe' => 'bulanan', 'nominal' => 150000, 'tahun_ajaran_id' => $ta['id']]);
    DB::insert('jenis_pembayaran', ['nama' => 'Seragam', 'tipe' => 'sekali', 'nominal' => 450000, 'tahun_ajaran_id' => $ta['id']]);
    foreach (TagihanController::periodeTahun($ta['nama']) as $periode) {
        $tgl = "$periode-05";
        foreach ($siswa as $i => $s) {
            $g = DB::insert('tagihan', ['siswa_id' => $s, 'jenis_id' => $spp, 'periode' => $periode, 'nominal' => 150000, 'jatuh_tempo' => "$periode-10"]);
            if ($tgl > date('Y-m-d') || ($i % 5 === 0 && $periode >= date('Y-m', strtotime(date('Y-m-01') . ' -1 month')))) {
                continue;
            }
            $ym = str_replace('-', '', $periode);
            $no = sprintf('KW-%s-%04d', $ym, DB::nomorBerikut("kuitansi:$ym"));
            $b = DB::insert('pembayaran', ['no_kuitansi' => $no, 'siswa_id' => $s, 'tanggal' => $tgl, 'total' => 150000, 'metode' => 'Tunai', 'petugas' => 'Sri Wahyuni, S.E.', 'dibuat' => "$tgl 08:00:00"]);
            DB::insert('pembayaran_detail', ['pembayaran_id' => $b, 'tagihan_id' => $g, 'jumlah' => 150000]);
            DB::insert('kas', ['tanggal' => $tgl, 'jenis' => 'masuk', 'kategori' => 'Pembayaran siswa', 'uraian' => 'SPP ' . periode_label($periode), 'no_bukti' => $no, 'jumlah' => 150000, 'pembayaran_id' => $b, 'petugas' => 'Sri Wahyuni, S.E.']);
        }
        if ($tgl <= date('Y-m-d')) {
            foreach ([['Listrik, air, internet', 'Tagihan listrik dan internet', 1250000], ['Honor', 'Honor pembina ekstrakurikuler', 1800000 + 100000 * ((int) substr($periode, 5) % 4)]] as [$kat, $ur, $jml]) {
                DB::insert('kas', ['tanggal' => $tgl, 'jenis' => 'keluar', 'kategori' => $kat, 'uraian' => $ur, 'jumlah' => $jml, 'petugas' => 'Sri Wahyuni, S.E.']);
            }
        }
    }

    foreach ([['Dinas Pendidikan', 'Undangan rapat koordinasi kepala sekolah', 'Penting', '-3 days'], ['Puskesmas Contoh', 'Jadwal pemeriksaan kesehatan siswa', 'Biasa', '-1 day']] as $i => [$dari, $hal, $sifat, $g]) {
        $t = $hari($g);
        $th = (int) substr($t, 0, 4);
        DB::insert('surat_masuk', ['no_agenda' => DB::nomorBerikut("surat_masuk:$th"), 'tahun' => $th, 'tanggal_terima' => $t, 'tanggal_surat' => $t, 'no_surat' => '00' . ($i + 1) . "/CTH/$th", 'pengirim' => $dari, 'perihal' => $hal, 'sifat' => $sifat, 'status' => 'Baru']);
    }

    $ruang = [];
    foreach (['Ruang Tata Usaha', 'Lab Komputer', 'Perpustakaan'] as $n) {
        $ruang[] = DB::insert('ruangan', ['nama' => $n, 'penanggung_jawab_id' => $pegawai[5]]);
    }
    foreach ([['TIK-001', 'Komputer desktop', 'Komputer & TIK', 1, 20, 'Baik', 6500000], ['TIK-002', 'Proyektor', 'Elektronik', 0, 3, 'Baik', 5200000], ['MBL-001', 'Meja baca', 'Mebel', 2, 8, 'Rusak ringan', 750000]] as [$k, $n, $kat, $r, $j, $kon, $h]) {
        DB::insert('barang', ['kode' => $k, 'nama' => $n, 'kategori' => $kat, 'ruangan_id' => $ruang[$r], 'jumlah' => $j, 'satuan' => 'unit', 'kondisi' => $kon, 'harga' => $h, 'sumber_dana' => 'BOS']);
    }
    foreach ([['Kertas A4', 'rim', 5, 12], ['Tinta printer hitam', 'botol', 3, 2]] as [$n, $s, $min, $j]) {
        $a = DB::insert('atk', ['nama' => $n, 'satuan' => $s, 'stok_minimum' => $min]);
        DB::insert('atk_mutasi', ['atk_id' => $a, 'tanggal' => $hari('-7 days'), 'jenis' => 'masuk', 'jumlah' => $j, 'keterangan' => 'Stok awal']);
    }
    DB::insert('agenda', ['judul' => 'Rapat dewan guru', 'mulai' => $hari('+4 days'), 'selesai' => $hari('+4 days'), 'tempat' => 'Ruang guru']);
    DB::insert('buku_tamu', ['tanggal' => $hari('-1 day'), 'nama' => 'Tamu Contoh', 'instansi' => 'Penerbit Contoh', 'keperluan' => 'Penawaran buku', 'bertemu' => 'Tata Usaha', 'jam_masuk' => '09:15']);
};
