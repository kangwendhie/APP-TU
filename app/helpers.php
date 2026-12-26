<?php
declare(strict_types=1);

use App\Core\Auth;
use App\Core\DB;
use App\Core\Gagal;

const BULAN = [1 => 'Januari', 'Februari', 'Maret', 'April', 'Mei', 'Juni', 'Juli', 'Agustus', 'September', 'Oktober', 'November', 'Desember'];

function config(string $kunci): mixed
{
    static $c;
    $c ??= require __DIR__ . '/config.php';
    return $c[$kunci] ?? null;
}

function e(mixed $v): string
{
    return htmlspecialchars((string) $v, ENT_QUOTES | ENT_SUBSTITUTE, 'UTF-8');
}

/* ---------- URL dan alur ---------- */

function url(string $p, string $a = 'index', array $q = []): string
{
    return 'index.php?' . http_build_query(['p' => $p] + ($a === 'index' ? [] : ['a' => $a]) + $q);
}

function redirect(string $p, string $a = 'index', array $q = []): never
{
    header('Location: ' . url($p, $a, $q));
    exit;
}

/** Kembali ke halaman asal bila masih di aplikasi ini. */
function kembali(): never
{
    $ref = $_SERVER['HTTP_REFERER'] ?? '';
    $q = parse_url($ref, PHP_URL_QUERY);
    $sama = parse_url($ref, PHP_URL_HOST) === parse_url('http://' . ($_SERVER['HTTP_HOST'] ?? ''), PHP_URL_HOST);
    // Pada GET yang gagal, kembali ke halaman yang sama akan berputar terus.
    $putaran = $q === ($_SERVER['QUERY_STRING'] ?? '') && ($_SERVER['REQUEST_METHOD'] ?? '') === 'GET';
    header('Location: index.php' . ($sama && $q && !$putaran ? '?' . $q : ''));
    exit;
}

function flash(string $jenis, string $pesan): void
{
    $_SESSION['flash'][] = [$jenis, $pesan];
}

function csrf_token(): string
{
    return $_SESSION['csrf'] ??= bin2hex(random_bytes(32));
}

function csrf(): string
{
    return '<input type="hidden" name="_token" value="' . csrf_token() . '">';
}

/* ---------- Masukan ---------- */

function masukan(string $k, string $bawaan = ''): string
{
    $v = $_POST[$k] ?? $_GET[$k] ?? $bawaan;
    return is_string($v) ? trim($v) : $bawaan;
}

function masukan_int(string $k): int
{
    return (int) masukan($k, '0');
}

function masukan_larik(string $k): array
{
    $v = $_POST[$k] ?? [];
    return is_array($v) ? array_filter($v, 'is_string') : [];
}

/** "Rp 1.250.000", "1.250.000", dan "1250000" menjadi 1250000; null bila bukan bilangan bulat. */
function angka(string $v): ?int
{
    $v = preg_replace('/^Rp\.?\s*/i', '', trim($v));
    if (!preg_match('/^(\d{1,15}|\d{1,3}(\.\d{3}){1,4})$/', $v)) {
        return null;
    }
    return (int) str_replace('.', '', $v);
}

function tanggal_valid(string $v): bool
{
    $d = DateTimeImmutable::createFromFormat('!Y-m-d', $v);
    return $d && $d->format('Y-m-d') === $v;
}

function periode_valid(string $v): bool
{
    return (bool) preg_match('/^\d{4}-(0[1-9]|1[0-2])$/', $v);
}

function masukan_tanggal(string $k, ?string $bawaan = null): string
{
    $v = masukan($k);
    return tanggal_valid($v) ? $v : ($bawaan ?? date('Y-m-d'));
}

function masukan_bulan(string $k = 'bulan'): string
{
    $v = masukan($k);
    return periode_valid($v) ? $v : date('Y-m');
}

/* ---------- Format ---------- */

function rupiah(mixed $n): string
{
    $n = (int) $n;
    return ($n < 0 ? '-' : '') . 'Rp' . "\u{00A0}" . number_format(abs($n), 0, ',', '.');
}

function tgl(?string $v, bool $singkat = false): string
{
    if (!$v) {
        return '';
    }
    $d = new DateTimeImmutable($v);
    $b = BULAN[(int) $d->format('n')];
    return $d->format('j') . ' ' . ($singkat ? mb_substr($b, 0, 3) : $b) . ' ' . $d->format('Y');
}

function periode_label(string $v): string
{
    return periode_valid($v) ? BULAN[(int) substr($v, 5)] . ' ' . substr($v, 0, 4) : 'Sekali bayar';
}

function romawi(int $bulan): string
{
    return ['', 'I', 'II', 'III', 'IV', 'V', 'VI', 'VII', 'VIII', 'IX', 'X', 'XI', 'XII'][$bulan];
}

function terbilang(int $n): string
{
    $s = ['', 'satu', 'dua', 'tiga', 'empat', 'lima', 'enam', 'tujuh', 'delapan', 'sembilan', 'sepuluh', 'sebelas'];
    $hasil = match (true) {
        $n < 0 => 'minus ' . terbilang(-$n),
        $n < 12 => $s[$n],
        $n < 20 => terbilang($n - 10) . ' belas',
        $n < 100 => terbilang(intdiv($n, 10)) . ' puluh ' . $s[$n % 10],
        $n < 200 => 'seratus ' . terbilang($n - 100),
        $n < 1000 => terbilang(intdiv($n, 100)) . ' ratus ' . terbilang($n % 100),
        $n < 2000 => 'seribu ' . terbilang($n - 1000),
        $n < 1_000_000 => terbilang(intdiv($n, 1000)) . ' ribu ' . terbilang($n % 1000),
        $n < 1_000_000_000 => terbilang(intdiv($n, 1_000_000)) . ' juta ' . terbilang($n % 1_000_000),
        $n < 1_000_000_000_000 => terbilang(intdiv($n, 1_000_000_000)) . ' miliar ' . terbilang($n % 1_000_000_000),
        default => terbilang(intdiv($n, 1_000_000_000_000)) . ' triliun ' . terbilang($n % 1_000_000_000_000),
    };
    return trim(preg_replace('/\s+/', ' ', $hasil));
}

/* ---------- Pengaturan, modul, log ---------- */

function setelan(string $kunci, string $bawaan = ''): string
{
    static $semua;
    $semua ??= DB::pairs('SELECT kunci, nilai FROM pengaturan');
    return (string) ($semua[$kunci] ?? $bawaan);
}

function simpan_setelan(string $kunci, string $nilai): void
{
    DB::q('DELETE FROM pengaturan WHERE kunci = ?', [$kunci]);
    DB::insert('pengaturan', ['kunci' => $kunci, 'nilai' => $nilai]);
}

function modul(string $p): ?array
{
    static $m;
    $m ??= require __DIR__ . '/modul.php';
    return $m[$p] ?? null;
}

function bisa(string $p, bool $ubah = false): bool
{
    $grup = modul($p)['grup'] ?? null;
    return $grup !== null && Auth::bisa($grup, $ubah);
}

function catat(string $aksi, string $keterangan): void
{
    DB::insert('log_aktivitas', [
        'nama_user' => Auth::user()['nama'] ?? '-',
        'aksi' => $aksi,
        'keterangan' => mb_substr($keterangan, 0, 250),
        'ip' => $_SERVER['REMOTE_ADDR'] ?? 'cli',
        'waktu' => date('Y-m-d H:i:s'),
    ]);
}

function tahun_ajaran_aktif(): ?array
{
    return DB::row('SELECT * FROM tahun_ajaran WHERE aktif = 1');
}

/* ---------- Tampilan ---------- */

function tampil(string $view, array $data = [], string $layout = 'layout'): void
{
    $isi = (static function () use ($view, $data): string {
        extract($data, EXTR_SKIP);
        ob_start();
        require BASE . "/app/Views/$view.php";
        return ob_get_clean();
    })();
    $judul = $data['judul'] ?? 'Aplikasi Tata Usaha';
    require BASE . "/app/Views/$layout.php";
}

/** Tombol yang mengirim POST. */
function tombol_post(string $url, string $label, string $kelas = 'tombol kecil', string $konfirmasi = ''): string
{
    $k = $konfirmasi ? ' data-konfirmasi="' . e($konfirmasi) . '"' : '';
    return '<form method="post" action="' . e($url) . '" class="sebaris"' . $k . '>' . csrf()
        . '<button class="' . e($kelas) . '">' . e($label) . '</button></form>';
}

function opsi(array $pilihan, mixed $terpilih, ?string $kosong = null): string
{
    $h = $kosong === null ? '' : '<option value="">' . e($kosong) . '</option>';
    foreach ($pilihan as $k => $v) {
        $h .= '<option value="' . e($k) . '"' . ((string) $k === (string) $terpilih ? ' selected' : '') . '>' . e($v) . '</option>';
    }
    return $h;
}

/** Status selalu tampil dengan teks; warna hanya penguat. */
function lencana(?string $v): string
{
    $kelas = match ($v) {
        'Aktif', 'Lunas', 'Baik', 'Disetujui', 'Selesai', 'Kembali', 'Sah' => 'ok',
        'Belum lunas', 'Rusak ringan', 'Diajukan', 'Berjalan', 'Baru', 'Dipinjam', 'Didisposisi', 'Sebagian', 'Menipis' => 'awas',
        'Keluar', 'Rusak berat', 'Ditolak', 'Batal', 'Belum bayar', 'Nonaktif', 'Habis' => 'bahaya',
        default => 'netral',
    };
    return $v === null || $v === '' ? '' : '<span class="lencana ' . $kelas . '">' . e($v) . '</span>';
}

/* ---------- CSV ---------- */

function kirim_csv(string $nama, array $kepala, iterable $baris): never
{
    while (ob_get_level()) {
        ob_end_clean();
    }
    header('Content-Type: text/csv; charset=utf-8');
    header('Content-Disposition: attachment; filename="' . $nama . '.csv"');
    $f = fopen('php://output', 'w');
    fwrite($f, "\xEF\xBB\xBF"); // BOM agar Excel membaca UTF-8
    fputcsv($f, $kepala, ';', '"', '');
    foreach ($baris as $b) {
        // Teks yang diawali tanda rumus dinetralkan supaya tidak dijalankan Excel.
        fputcsv($f, array_map(static fn ($v) => is_string($v) && preg_match('/^[=+\-@\t\r]/', $v) ? "'" . $v : $v, $b), ';', '"', '');
    }
    exit;
}

/* ---------- Berkas ---------- */

const JENIS_BERKAS = [
    'pdf' => ['application/pdf'],
    'jpg' => ['image/jpeg'],
    'jpeg' => ['image/jpeg'],
    'png' => ['image/png'],
    'docx' => ['application/vnd.openxmlformats-officedocument.wordprocessingml.document', 'application/zip', 'application/octet-stream'],
    'xlsx' => ['application/vnd.openxmlformats-officedocument.spreadsheetml.sheet', 'application/zip', 'application/octet-stream'],
];

/** Menyimpan unggahan dan mengembalikan nama acaknya, atau null bila tidak ada berkas. */
function simpan_unggahan(string $kolom, array $boleh = ['pdf', 'jpg', 'jpeg', 'png', 'docx', 'xlsx']): ?string
{
    $f = $_FILES[$kolom] ?? null;
    if (!$f || is_array($f['error']) || $f['error'] === UPLOAD_ERR_NO_FILE) {
        return null;
    }
    if (in_array($f['error'], [UPLOAD_ERR_INI_SIZE, UPLOAD_ERR_FORM_SIZE], true) || $f['size'] > 5 * 1024 * 1024) {
        throw new Gagal('Ukuran berkas melebihi batas (maksimal 5 MB, atau batas server ' . ini_get('upload_max_filesize') . ').');
    }
    if ($f['error'] !== UPLOAD_ERR_OK) {
        throw new Gagal('Berkas gagal diunggah. Coba lagi.');
    }
    $ext = strtolower(pathinfo($f['name'], PATHINFO_EXTENSION));
    $mime = (new finfo(FILEINFO_MIME_TYPE))->file($f['tmp_name']);
    if (!in_array($ext, $boleh, true) || !in_array($mime, JENIS_BERKAS[$ext], true)) {
        throw new Gagal('Jenis berkas tidak didukung. Gunakan: ' . implode(', ', $boleh) . '.');
    }
    $nama = bin2hex(random_bytes(16)) . '.' . $ext;
    if (!move_uploaded_file($f['tmp_name'], BASE . '/storage/uploads/' . $nama)) {
        throw new Gagal('Berkas gagal disimpan. Pastikan folder storage/uploads dapat ditulis.');
    }
    return $nama;
}

function hapus_berkas(?string $nama): void
{
    $path = BASE . '/storage/uploads/' . basename((string) $nama);
    if ($nama && is_file($path)) {
        unlink($path);
    }
}

function kirim_berkas(?string $nama): never
{
    $path = BASE . '/storage/uploads/' . basename((string) $nama);
    if (!$nama || !is_file($path)) {
        throw new App\Core\HttpError(404, 'Berkas tidak ditemukan.');
    }
    $ext = pathinfo($path, PATHINFO_EXTENSION);
    while (ob_get_level()) {
        ob_end_clean();
    }
    header('Content-Type: ' . JENIS_BERKAS[$ext][0]);
    header('Content-Length: ' . filesize($path));
    header('Content-Disposition: ' . (in_array($ext, ['docx', 'xlsx'], true) ? 'attachment' : 'inline') . '; filename="' . basename($path) . '"');
    readfile($path);
    exit;
}
