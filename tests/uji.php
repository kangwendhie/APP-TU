<?php
declare(strict_types=1);
/**
 * Uji alur lengkap lewat HTTP dengan database sementara.
 *   php tests/uji.php                                   (SQLite)
 *   UJI_MYSQL="host|port|db|user|sandi" php tests/uji.php   (database MySQL KOSONG khusus uji)
 */
if (PHP_SAPI !== 'cli') { exit; }
$dasar = dirname(__DIR__);
$tmp = sys_get_temp_dir() . '/uji-tu-' . getmypid();
mkdir($tmp);
if ($m = getenv('UJI_MYSQL')) {
    [$h, $port, $db, $us, $pw] = explode('|', $m);
    $cfg = ['driver' => 'mysql', 'host' => $h, 'port' => (int) $port, 'database' => $db, 'username' => $us, 'password' => $pw];
    $pdo = new PDO("mysql:host=$h;port=$port;dbname=$db", $us, $pw);
} else {
    $cfg = ['driver' => 'sqlite', 'database' => "$tmp/uji.sqlite"];
}
file_put_contents("$tmp/config.php", '<?php return ' . var_export(['db' => $cfg], true) . ';');
$alamat = '127.0.0.1:' . random_int(20000, 40000);
$server = proc_open([PHP_BINARY, '-S', $alamat, '-t', "$dasar/public"], [1 => ['file', "$tmp/log", 'a'], 2 => ['file', "$tmp/log", 'a']], $pipa, $dasar, ['APP_TU_CONFIG' => "$tmp/config.php", 'PATH' => getenv('PATH'), 'PHP_CLI_SERVER_WORKERS' => '4']);
register_shutdown_function(static function () use ($server): void { proc_terminate($server, 2); });
usleep(700_000);
$pdo ??= new PDO("sqlite:$tmp/uji.sqlite");
$pdo->setAttribute(PDO::ATTR_ERRMODE, PDO::ERRMODE_EXCEPTION);

$gagal = 0; $n = 0;
function cek(string $nama, bool $ok, string $info = ''): void
{
    global $gagal, $n;
    $n++;
    if (!$ok) { $gagal++; echo "GAGAL  $nama  $info\n"; }
}
function minta(string $q, ?array $post = null, string $sesi = 'admin', bool $ikuti = true, bool $token = true): array
{
    global $alamat, $tmp;
    static $tok = [];
    $c = curl_init("http://$alamat/index.php?$q");
    curl_setopt_array($c, [CURLOPT_RETURNTRANSFER => true, CURLOPT_COOKIEJAR => "$tmp/$sesi", CURLOPT_COOKIEFILE => "$tmp/$sesi", CURLOPT_FOLLOWLOCATION => $ikuti, CURLOPT_PROXY => '', CURLOPT_REFERER => "http://$alamat/index.php?p=akun"]);
    if ($post !== null) {
        if ($token) { $post['_token'] = $tok[$sesi] ?? ''; }
        $ada = array_filter($post, static fn ($v) => $v instanceof CURLFile);
        curl_setopt($c, CURLOPT_POSTFIELDS, $ada ? $post : http_build_query($post));
        curl_setopt($c, CURLOPT_POSTREDIR, 0);
    }
    $isi = (string) curl_exec($c);
    $kode = curl_getinfo($c, CURLINFO_HTTP_CODE);
    if (preg_match('/name="_token" value="(\w+)"/', $isi, $x)) { $tok[$sesi] = $x[1]; }
    return [$kode, $isi];
}
function nilai(string $sql): mixed { global $pdo; return $pdo->query($sql)->fetchColumn(); }
function ada(array $r, string $teks): bool { return $r[0] === 200 && str_contains(str_replace("\u{00A0}", ' ', $r[1]), $teks); }
function csv(string $isi): CURLFile { global $tmp; $f = "$tmp/" . uniqid() . '.csv'; file_put_contents($f, $isi); return new CURLFile($f, 'text/csv', 'a.csv'); }
$ini = date('Y-m-d');

// Pemasangan dan masuk
cek('halaman pasang', ada(minta('p=siswa'), 'Pasang Aplikasi'));
$adm = ['sekolah' => 'SMP <b>Uji</b>', 'nama' => 'Admin', 'username' => 'admin', 'password' => 'rahasia123', 'password2' => 'beda', 'contoh' => '1'];
cek('sandi beda ditolak', ada(minta('p=pasang&a=simpan', $adm), 'Tidak sama'));
$adm['password2'] = 'rahasia123';
cek('pasang', ada(minta('p=pasang&a=simpan', $adm), 'Pemasangan selesai'));
cek('nama sekolah di-escape', ada(minta('p=masuk'), 'SMP &lt;b&gt;Uji'));
cek('perlu masuk', ada(minta('p=siswa'), 'Kata sandi'));
cek('sandi salah', ada(minta('p=masuk&a=proses', ['username' => 'admin', 'password' => 'x']), 'salah'));
cek('masuk', ada(minta('p=masuk&a=proses', ['username' => 'admin', 'password' => 'rahasia123']), 'Dasbor'));
cek('pasang tertutup', !str_contains(minta('p=pasang')[1], 'Pasang Aplikasi'));

// Semua halaman terbuka tanpa galat
$modul = ['dashboard', 'siswa', 'kelas', 'kenaikan', 'absen_siswa', 'tahun_ajaran', 'pegawai', 'absen_pegawai', 'cuti', 'surat_masuk', 'disposisi', 'surat_keluar', 'template_surat', 'klasifikasi', 'arsip', 'bayar', 'tagihan', 'jenis_pembayaran', 'kas', 'laporan', 'barang', 'peminjaman', 'atk', 'atk_mutasi', 'ruangan', 'buku_tamu', 'agenda', 'pengaturan', 'pengguna', 'log', 'cadangan', 'akun'];
foreach ($modul as $p) {
    cek("buka $p", minta("p=$p")[0] === 200);
    if (is_file("$dasar/app/Resources/$p.php")) {
        cek("form $p", minta("p=$p&a=form")[0] === 200);
        cek("cari $p", minta("p=$p&cari=a%25_!%27")[0] === 200);
        cek("ekspor $p", minta("p=$p&a=ekspor")[0] === 200);
        $t = $p === "pengguna" ? "users" : $p;
        $id = nilai("SELECT MAX(id) FROM $t");
        if ($id) { cek("ubah $p", minta("p=$p&a=form&id=$id&x=1")[0] === 200); }
    }
}
foreach (['p=absen_siswa&a=rekap', 'p=absen_pegawai&a=rekap', 'p=kenaikan&asal=1', 'p=laporan&a=kas&cetak=1', 'p=laporan&a=penerimaan&cetak=1', 'p=laporan&a=tunggakan&cetak=1', 'p=laporan&a=kas&csv=1', 'p=laporan&a=penerimaan&csv=1', 'p=laporan&a=tunggakan&csv=1', 'p=siswa&a=impor', 'p=siswa&a=contoh_impor', 'p=bayar&siswa=1', 'p=bayar&a=cetak&id=1', 'p=siswa&a=detail&id=1', 'p=pegawai&a=detail&id=1', 'p=surat_masuk&a=detail&id=1', 'p=surat_masuk&a=lembar&id=1'] as $q) {
    cek($q, minta($q)[0] === 200);
}

// Keamanan dasar
cek('tanpa token ditolak', minta('p=kelas&a=simpan', ['nama' => 'X', 'tingkat' => 1], token: false)[0] === 419);
cek('GET ke aksi simpan ditolak', minta('p=kelas&a=simpan')[0] === 405);
cek('method internal tertutup', minta('p=siswa&a=daftarPilihan')[0] === 404 && minta('p=siswa&a=__construct')[0] === 404);

// Siswa: validasi, simpan, riwayat, escape
$s = ['nis' => '9001', 'nama' => '<script>x</script>', 'jk' => 'L', 'kelas_id' => 1, 'status' => 'Aktif', 'nisn' => '123'];
cek('nisn salah', ada(minta('p=siswa&a=simpan', $s), 'NISN harus 10 angka'));
$s['nisn'] = '0123456789';
$r = minta('p=siswa&a=simpan', $s);
cek('siswa tersimpan dan di-escape', ada($r, '&lt;script&gt;x') && !str_contains($r[1], '<script>x'));
$sid = (int) nilai("SELECT id FROM siswa WHERE nis = '9001'");
cek('riwayat kelas tercatat', (int) nilai("SELECT COUNT(*) FROM riwayat_kelas WHERE siswa_id = $sid") === 1);
cek('nis kembar', ada(minta('p=siswa&a=simpan', $s), 'sudah dipakai'));
cek('keluar tanpa tanggal', ada(minta('p=siswa&a=simpan', ['id' => $sid, 'status' => 'Pindah'] + $s), 'Tanggal keluar wajib'));

// Impor semua-atau-tidak
$j = (int) nilai('SELECT COUNT(*) FROM siswa');
cek('impor salah dibatalkan', ada(minta('p=siswa&a=proses_impor', ['csv' => csv("NIS;Nama lengkap;Jenis kelamin;Kelas;Tanggal lahir\n9101;Ani;Perempuan;VII A;31/12/2012\n9101;Budi;L;TIDAK ADA;31/02/2012\n")]), 'Baris 3'));
cek('impor salah tidak tersimpan', (int) nilai('SELECT COUNT(*) FROM siswa') === $j);
cek('impor benar', ada(minta('p=siswa&a=proses_impor', ['csv' => csv("\xEF\xBB\xBFNIS;Nama lengkap;Jenis kelamin;Kelas;Tanggal lahir\r\n9101;Ani;Perempuan;VII A;31/12/2012\r\n9102;Budi;L;;\r\n")]), '2 data siswa'));
cek('tanggal impor', nilai("SELECT tanggal_lahir FROM siswa WHERE nis = '9101'") === '2012-12-31');

// Tagihan dan pembayaran
$spp = (int) nilai("SELECT id FROM jenis_pembayaran WHERE nama = 'SPP'");
$ta = (string) nilai('SELECT nama FROM tahun_ajaran WHERE aktif = 1');
$th = substr($ta, 0, 4);
$buat = ['jenis' => $spp, 'dari' => "$th-07", 'sampai' => "$th-08", 'hari' => 10, 'sasaran' => 'siswa', 'siswa' => $sid];
cek('buat tagihan', ada(minta('p=tagihan&a=buat', $buat), '2 tagihan dibuat'));
cek('tagihan tidak ganda', ada(minta('p=tagihan&a=buat', ['sasaran' => 'siswa', 'sampai' => "$th-09"] + $buat), '1 tagihan dibuat'));
cek('bulan di luar tahun ajaran', ada(minta('p=tagihan&a=buat', ['dari' => "$th-06"] + $buat), 'tahun ajaran') && (int) nilai("SELECT COUNT(*) FROM tagihan WHERE siswa_id = $sid") === 3);
$g = $pdo->query("SELECT id FROM tagihan WHERE siswa_id = $sid ORDER BY periode")->fetchAll(PDO::FETCH_COLUMN);
$kas = "SELECT SUM(CASE WHEN jenis = 'masuk' THEN jumlah ELSE -jumlah END) FROM kas";
$k0 = (int) nilai($kas);
$bayar = ['siswa' => $sid, 'tanggal' => $ini, 'metode' => 'Tunai', 'pilih' => [$g[0], $g[1]], 'jumlah' => [$g[0] => '150.000', $g[1] => '50.000']];
$r = minta('p=bayar&a=simpan', $bayar);
cek('bayar', ada($r, 'Pembayaran tersimpan') && ada($r, 'Rp 200.000'));
cek('kas bertambah', (int) nilai($kas) === $k0 + 200000);
cek('lebih bayar ditolak', ada(minta('p=bayar&a=simpan', ['pilih' => [$g[1]], 'jumlah' => [$g[1] => '100.001']] + $bayar), 'melebihi') || (int) nilai($kas) === $k0 + 200000);
minta('p=bayar&a=simpan', ['siswa' => 1, 'pilih' => [$g[2]], 'jumlah' => [$g[2] => '1000']] + $bayar);
minta('p=bayar&a=simpan', ['pilih' => [$g[2]], 'jumlah' => [$g[2] => '-5']] + $bayar);
cek('siswa lain dan nilai minus ditolak', (int) nilai($kas) === $k0 + 200000);
minta("p=tagihan&a=simpan_potongan&id=$g[1]", ['potongan' => '100.001']);
cek('potongan berlebih ditolak', (int) nilai("SELECT potongan FROM tagihan WHERE id = $g[1]") === 0);
minta("p=tagihan&a=simpan_potongan&id=$g[1]", ['potongan' => '100.000', 'ket' => 'beasiswa']);
cek('potongan melunasi', ada(minta("p=bayar&siswa=$sid"), 'Total sisa tagihan: <strong>Rp 150.000'));
$bid = (int) nilai("SELECT MAX(id) FROM pembayaran WHERE siswa_id = $sid");
cek('cetak kuitansi terbilang', ada(minta("p=bayar&a=cetak&id=$bid"), 'Dua ratus ribu rupiah'));
$kid = (int) nilai("SELECT id FROM kas WHERE pembayaran_id = $bid");
minta('p=kas&a=hapus&id=' . $kid, []);
cek('kas kuitansi terkunci', (int) nilai("SELECT COUNT(*) FROM kas WHERE id = $kid") === 1);
minta("p=bayar&a=batal&id=$bid", ['alasan' => 'salah input']);
minta("p=bayar&a=batal&id=$bid", ['alasan' => 'dua kali']);
cek('batal mengembalikan kas sekali', (int) nilai($kas) === $k0);
cek('tagihan terbuka lagi', ada(minta("p=bayar&siswa=$sid"), 'Total sisa tagihan: <strong>Rp 350.000'));
minta("p=siswa&a=hapus&id=$sid", []);
cek('siswa bertagihan tidak terhapus', (int) nilai("SELECT COUNT(*) FROM siswa WHERE id = $sid") === 1);
$k = (int) nilai($kas);
cek('saldo laporan = saldo kas', ada(minta('p=laporan&a=kas&bulan=' . date('Y-m')), 'Rp ' . number_format($k, 0, ',', '.')) || $k < 0);

// Bayar bersamaan: hanya satu yang boleh diterima
$mh = curl_multi_init(); $cs = [];
foreach ([1, 2, 3, 4] as $i) { // sesi terpisah, karena satu sesi selalu diproses bergiliran
    minta('p=masuk', null, "kasir$i");
    preg_match('/name="_token" value="(\w+)"/', minta('p=masuk&a=proses', ['username' => 'admin', 'password' => 'rahasia123'], "kasir$i")[1], $x);
    $c = curl_init("http://$alamat/index.php?p=bayar&a=simpan");
    curl_setopt_array($c, [CURLOPT_RETURNTRANSFER => true, CURLOPT_COOKIEFILE => "$tmp/kasir$i", CURLOPT_PROXY => '', CURLOPT_POSTFIELDS => http_build_query(['_token' => $x[1], 'pilih' => [$g[2]], 'jumlah' => [$g[2] => '150000']] + $bayar)]);
    curl_multi_add_handle($mh, $c); $cs[] = $c;
}
do { curl_multi_exec($mh, $jalan); curl_multi_select($mh); } while ($jalan);
cek('bayar serentak hanya sekali', (int) nilai("SELECT COUNT(*) FROM pembayaran_detail WHERE tagihan_id = $g[2]") === 1);

// Surat
$tpl = (int) nilai("SELECT id FROM template_surat WHERE nama = 'Surat Keterangan Siswa Aktif'");
$r = minta("p=surat_keluar&a=terbitkan&template=$tpl", ['subjek' => 1, 'tanggal' => "$th-08-01", 'keperluan' => 'beasiswa']);
cek('surat terbit', ada($r, "001/422/SCH/VIII/$th") && ada($r, 'beasiswa') && !str_contains($r[1], '{{'));
cek('nomor surat berlanjut', ada(minta("p=surat_keluar&a=terbitkan&template=$tpl", ['subjek' => 2, 'tanggal' => "$th-08-02", 'keperluan' => 'lomba']), "002/422/SCH/VIII/$th"));
$sm = (int) nilai('SELECT MAX(id) FROM surat_masuk');
cek('disposisi', ada(minta('p=disposisi&a=simpan', ['surat' => $sm, 'pegawai' => 2, 'instruksi' => 'Tindak lanjuti']), 'Didisposisi'));
minta('p=disposisi&a=selesai&id=' . nilai('SELECT MAX(id) FROM disposisi'), ['hasil' => 'ok']);
cek('surat selesai otomatis', nilai("SELECT status FROM surat_masuk WHERE id = $sm") === 'Selesai');

// Unggahan
$pdf = "$tmp/a.pdf"; file_put_contents($pdf, "%PDF-1.4\n1 0 obj<<>>endobj\ntrailer<<>>\n%%EOF");
$ph = "$tmp/a.php"; file_put_contents($ph, '<?php echo 1;');
$ar = ['nama' => 'KK', 'kategori' => 'Kartu Keluarga', 'siswa_id' => '1', 'tanggal' => $ini];
minta('p=arsip&a=simpan', $ar + ['berkas' => new CURLFile($ph, 'application/pdf', 'x.pdf')]);
cek('php menyamar pdf ditolak', (int) nilai('SELECT COUNT(*) FROM arsip') === 0);
minta('p=arsip&a=simpan', $ar + ['berkas' => new CURLFile($pdf, 'application/pdf', 'x.pdf')]);
$aid = (int) nilai('SELECT MAX(id) FROM arsip');
$file = $aid ? nilai("SELECT berkas FROM arsip WHERE id = $aid") : '';
cek('unggah dan buka pdf', $file && str_starts_with(minta("p=arsip&a=berkas&id=$aid")[1], '%PDF'));
minta("p=arsip&a=hapus&id=$aid", []);
cek('berkas ikut terhapus', $file && !is_file("$dasar/storage/uploads/$file"));

// Absensi, stok, peminjaman, kenaikan
$sis = (int) nilai("SELECT MIN(id) FROM siswa WHERE kelas_id = 1");
minta('p=absen_siswa&a=simpan', ['tanggal' => $ini, 'kelas' => 1, 'status' => [$sis => 'S']]);
minta('p=absen_siswa&a=simpan', ['tanggal' => $ini, 'kelas' => 1, 'status' => [$sis => 'I']]);
cek('absensi ditimpa', nilai("SELECT status FROM absen_siswa WHERE siswa_id = $sis") === 'I');
minta('p=atk_mutasi&a=simpan', ['atk_id' => 2, 'tanggal' => $ini, 'jenis' => 'keluar', 'jumlah' => 3]);
cek('stok tidak minus', (int) nilai('SELECT COUNT(*) FROM atk_mutasi WHERE atk_id = 2') === 1);
minta('p=peminjaman&a=simpan', ['barang_id' => 2, 'peminjam' => 'A', 'jumlah' => 2, 'tanggal_pinjam' => $ini]);
minta('p=peminjaman&a=simpan', ['barang_id' => 2, 'peminjam' => 'B', 'jumlah' => 2, 'tanggal_pinjam' => $ini]);
cek('pinjam tidak melebihi stok', (int) nilai('SELECT SUM(jumlah) FROM peminjaman') === 2);
$n9 = $pdo->query("SELECT id FROM siswa WHERE kelas_id = 4 AND status = 'Aktif'")->fetchAll(PDO::FETCH_COLUMN);
minta('p=kenaikan&a=proses', ['asal' => 4, 'siswa' => $n9, 'tujuan' => 'lulus', 'tanggal' => $ini]);
cek('kelulusan', (int) nilai("SELECT COUNT(*) FROM siswa WHERE status = 'Lulus'") === count($n9));
minta('p=tahun_ajaran&a=simpan', ['nama' => ($th + 1) . '/' . ($th + 2), 'aktif' => '1']);
cek('satu tahun ajaran aktif', (int) nilai('SELECT SUM(aktif) FROM tahun_ajaran') === 1);

// Hak akses
foreach (['tu', 'bendahara', 'kepsek'] as $p) {
    minta('p=pengguna&a=simpan', ['nama' => $p, 'username' => "staf-$p", 'peran' => $p, 'aktif' => '1', 'password' => 'rahasia123']);
    minta('p=masuk', null, $p);
    cek("masuk $p", ada(minta('p=masuk&a=proses', ['username' => "staf-$p", 'password' => 'rahasia123'], $p), 'Dasbor'));
    cek("$p tidak ke pengguna", minta('p=pengguna', null, $p)[0] === 403);
    foreach (['siswa', 'bayar', 'laporan&a=kas', 'barang'] as $q) { cek("$p buka $q", minta("p=$q", null, $p)[0] === 200); }
}
cek('tu tidak bisa membayar', minta('p=bayar&a=simpan', $bayar, 'tu')[0] === 403);
cek('bendahara tidak bisa ubah siswa', minta('p=siswa&a=simpan', $s, 'bendahara')[0] === 403);
cek('bendahara tidak lihat surat', minta('p=surat_masuk', null, 'bendahara')[0] === 403);
cek('kepsek bisa disposisi', minta('p=disposisi&a=simpan', ['surat' => 1, 'pegawai' => 2, 'instruksi' => 'x'], 'kepsek')[0] === 200);
cek('kepsek tidak bisa hapus siswa', minta('p=siswa&a=hapus&id=1', [], 'kepsek')[0] === 403);
minta('p=pengguna&a=simpan', ['id' => 1, 'nama' => 'Admin', 'username' => 'admin', 'peran' => 'tu', 'aktif' => '1']);
cek('admin terakhir terjaga', nilai('SELECT peran FROM users WHERE id = 1') === 'admin');
minta('p=pengguna&a=simpan', ['id' => nilai("SELECT id FROM users WHERE username = 'staf-tu'"), 'nama' => 'tu', 'username' => 'staf-tu', 'peran' => 'tu', 'aktif' => '0']);
cek('akun nonaktif langsung keluar', ada(minta('p=siswa', null, 'tu'), 'Kata sandi'));
cek('hash sandi tidak bocor', !str_contains(minta('p=pengguna&a=ekspor')[1], '$2y$'));
for ($i = 0; $i < 6; $i++) { $r = minta('p=masuk&a=proses', ['username' => 'staf-kepsek', 'password' => 'salah'], 'lain'); if (!$i) { $r = minta('p=masuk', null, 'lain'); } }
cek('percobaan masuk dibatasi', ada($r, 'Terlalu banyak') || ada(minta('p=masuk&a=proses', ['username' => 'staf-kepsek', 'password' => 'salah'], 'lain'), 'Terlalu banyak'));

$c = minta('p=cadangan&a=unduh', []);
cek('cadangan', $c[0] === 200 && (str_starts_with($c[1], 'SQLite format 3') || str_contains($c[1], 'CREATE TABLE')));
file_put_contents("$tmp/cadangan", $c[1]);

$log = (string) file_get_contents("$tmp/log");
cek('tidak ada galat PHP', !preg_match('/PHP (Fatal|Warning|Notice|Deprecated)|Exception|TypeError|\[500\]/', $log), "lihat $tmp/log");
echo $gagal ? "\n$gagal dari $n pemeriksaan gagal. Berkas: $tmp\n" : "Semua $n pemeriksaan lolos. Berkas: $tmp\n";
exit($gagal ? 1 : 0);
