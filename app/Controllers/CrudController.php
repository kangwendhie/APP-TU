<?php
declare(strict_types=1);

namespace App\Controllers;

use App\Core\Aksi;
use App\Core\DB;
use App\Core\Gagal;
use App\Core\HttpError;
use PDOException;
use Throwable;

/**
 * Daftar, formulir, simpan, hapus, ekspor, dan impor untuk semua modul data.
 * Perilaku tiap modul ditentukan oleh app/Resources/<modul>.php.
 */
class CrudController
{
    protected const PER_HALAMAN = 25;

    protected array $r;

    public function __construct(protected string $p)
    {
        $file = BASE . "/app/Resources/$p.php";
        if (!is_file($file)) {
            throw new HttpError(404, 'Halaman tidak ditemukan.');
        }
        $this->r = require $file;
    }

    /* ---------- Daftar ---------- */

    #[Aksi]
    public function index(): void
    {
        [$where, $params, $saring] = $this->filter();
        $dari = $this->dari();
        $total = (int) DB::val("SELECT COUNT(*) FROM $dari $where", $params);
        $halaman = max(1, (int) ceil($total / self::PER_HALAMAN));
        $hal = min(max(1, masukan_int('hal')), $halaman);
        $baris = DB::all($this->select() . " $where ORDER BY {$this->r['urut']} LIMIT " . self::PER_HALAMAN . ' OFFSET ' . (($hal - 1) * self::PER_HALAMAN), $params);
        tampil('crud/daftar', [
            'judul' => modul($this->p)['label'], 'p' => $this->p, 'r' => $this->r, 'baris' => $baris,
            'total' => $total, 'hal' => $hal, 'halaman' => $halaman, 'saring' => $saring, 'bisaUbah' => bisa($this->p, true),
        ]);
    }

    protected function dari(): string
    {
        return $this->r['dari'] ?? "{$this->r['tabel']} t";
    }

    protected function select(): string
    {
        return 'SELECT ' . ($this->r['pilih'] ?? 't.*') . ' FROM ' . $this->dari();
    }

    private function filter(): array
    {
        $w = [];
        $params = [];
        $nilai = ['cari' => masukan('cari')];
        if ($nilai['cari'] !== '') {
            $kata = '%' . strtr($nilai['cari'], ['!' => '!!', '%' => '!%', '_' => '!_']) . '%';
            $w[] = '(' . implode(' OR ', array_map(static fn ($k) => "$k LIKE ? ESCAPE '!'", $this->r['cari'])) . ')';
            array_push($params, ...array_fill(0, count($this->r['cari']), $kata));
        }
        foreach ($this->r['saring'] ?? [] as $k => $def) {
            $v = isset($_GET[$k]) ? masukan($k) : ($def[3] ?? '');
            $nilai[$k] = $v;
            if ($v !== '') {
                $w[] = "$def[1] = ?";
                $params[] = $v;
            }
        }
        if (isset($this->r['rentang'])) {
            foreach (['dari' => '>=', 'sampai' => '<='] as $k => $op) {
                $v = masukan($k);
                $nilai[$k] = tanggal_valid($v) ? $v : '';
                if ($nilai[$k]) {
                    $w[] = "{$this->r['rentang']} $op ?";
                    $params[] = $v;
                }
            }
        }
        return [$w ? 'WHERE ' . implode(' AND ', $w) : '', $params, $nilai];
    }

    #[Aksi]
    public function ekspor(): void
    {
        [$where, $params] = $this->filter();
        $kolom = [];
        foreach ($this->isian() as $k => $f) {
            if (!in_array($f['tipe'], ['berkas', 'sandi'], true)) {
                $kolom[$k] = $f + ['peta' => $this->pilihan($f)];
            }
        }
        // Nomor otomatis tidak ada di formulir tetapi perlu ikut diekspor.
        $tambahan = array_intersect_key(['nomor' => 'Nomor', 'no_agenda' => 'No. agenda'], array_filter($this->r['kolom'], 'is_string'));
        $hasil = [];
        foreach (DB::all($this->select() . " $where ORDER BY {$this->r['urut']}", $params) as $b) {
            $x = array_map(static fn ($k) => $b[$k], array_keys($tambahan));
            foreach ($kolom as $k => $f) {
                $x[] = $f['peta'] ? ($f['peta'][$b[$k] ?? ''] ?? $b[$k] ?? '') : ($b[$k] ?? '');
            }
            $hasil[] = $x;
        }
        catat('ekspor', modul($this->p)['label'] . ': ' . count($hasil) . ' baris');
        kirim_csv($this->p . '-' . date('Ymd'), [...array_values($tambahan), ...array_column($kolom, 'label')], $hasil);
    }

    /* ---------- Formulir ---------- */

    /** Definisi isian tanpa judul bagian, dengan tipe bawaan terisi. */
    protected function isian(): array
    {
        $f = array_filter($this->r['isian'], 'is_array');
        return array_map(static fn ($x) => $x + ['tipe' => 'baris', 'label' => ''], $f);
    }

    protected function pilihan(array $f): array
    {
        $o = $f['pilihan'] ?? [];
        return is_callable($o) ? $o() : $o;
    }

    protected function ambil(int $id): array
    {
        return DB::row($this->select() . ' WHERE t.id = ?', [$id]) ?? throw new HttpError(404, 'Data tidak ditemukan. Mungkin sudah dihapus.');
    }

    #[Aksi(ubah: true)]
    public function form(): void
    {
        $id = masukan_int('id');
        $lama = $id ? $this->ambil($id) : null;
        if ($lama && ($this->r['terkunci'] ?? null) && ($this->r['terkunci'])($lama)) {
            throw new Gagal('Data ini terkunci dan tidak dapat diubah.');
        }
        $nilai = $lama ?? array_map(static fn ($f) => $f['bawaan'] ?? '', $this->isian());
        if (!$lama) {
            foreach ($this->isian() as $k => $f) { // isian awal dari tautan, misalnya siswa_id
                if (isset($_GET[$k])) {
                    $nilai[$k] = masukan($k);
                }
            }
        }
        $this->tampilForm($id, $nilai, []);
    }

    private function tampilForm(int $id, array $nilai, array $salah): void
    {
        $opsi = array_map(fn ($f) => $this->pilihan($f), $this->isian());
        // Pilihan yang sudah tidak aktif tetap muncul pada data lama agar tidak hilang saat disimpan.
        foreach ($this->isian() as $k => $f) {
            if ($f['tipe'] === 'pilih' && $id && ($nilai[$k] ?? '') !== '' && $nilai[$k] !== null && !isset($opsi[$k][$nilai[$k]])) {
                $opsi[$k][$nilai[$k]] = str_ends_with($k, '_id') ? '(tersimpan sebelumnya)' : $nilai[$k];
            }
        }
        tampil('crud/form', [
            'judul' => ($id ? 'Ubah ' : 'Tambah ') . $this->r['satuan'], 'p' => $this->p, 'r' => $this->r,
            'id' => $id, 'nilai' => $nilai, 'salah' => $salah, 'opsi' => $opsi, 'isian' => $this->isian(),
        ]);
    }

    /** Memeriksa masukan. Mengembalikan [data siap simpan, pesan kesalahan per isian]. */
    protected function validasi(array $in, ?array $lama): array
    {
        $data = $salah = [];
        foreach ($this->isian() as $k => $f) {
            if ($f['tipe'] === 'berkas' || ($lama && !empty($f['sekali']))) {
                continue;
            }
            $v = $in[$k] ?? '';
            $v = is_string($v) ? ($f['tipe'] === 'sandi' ? $v : trim($v)) : '';
            if (!mb_check_encoding($v, 'UTF-8')) {
                $salah[$k] = 'Berisi karakter yang tidak dikenali.';
                continue;
            }
            if ($v === '') {
                $data[$k] = null;
                if (!empty($f['wajib'])) {
                    $salah[$k] = 'Wajib diisi.';
                }
                continue;
            }
            $data[$k] = $v;
            $err = match ($f['tipe']) {
                'tanggal' => tanggal_valid($v) ? null : 'Tanggal tidak valid.',
                'jam' => preg_match('/^([01]\d|2[0-3]):[0-5]\d$/', $v) ? null : 'Jam tidak valid.',
                'email' => filter_var($v, FILTER_VALIDATE_EMAIL) ? null : 'Alamat email tidak valid.',
                'pilih', 'cari' => isset($this->pilihan($f)[$v]) || ($lama && (string) $lama[$k] === $v) ? null : 'Pilihan tidak tersedia.',
                'angka', 'uang' => $this->bilangan($v, $f, $data[$k]),
                default => null,
            };
            $maks = $f['maks'] ?? 2000;
            if (!$err && !in_array($f['tipe'], ['angka', 'uang'], true) && mb_strlen($v) > $maks) {
                $err = "Maksimal $maks karakter.";
            }
            if (!$err && isset($f['pola']) && !preg_match($f['pola'], $v)) {
                $err = $f['pesan'];
            }
            if (!$err && !empty($f['unik'])) {
                $ada = DB::val("SELECT id FROM {$this->r['tabel']} WHERE $k = ? AND id <> ?", [$v, $lama['id'] ?? 0]);
                $err = $ada ? "$f[label] ini sudah dipakai data lain." : null;
            }
            if ($err) {
                $salah[$k] = $err;
            }
        }
        return [$data, $salah];
    }

    private function bilangan(string $v, array $f, mixed &$hasil): ?string
    {
        $n = angka($v);
        if ($n === null) {
            return 'Harus berupa angka bulat.';
        }
        $min = $f['min'] ?? 0;
        $maks = $f['maksimum'] ?? ($f['tipe'] === 'uang' ? 999_999_999_999 : 1_000_000);
        if ($n < $min || $n > $maks) {
            return 'Nilai harus antara ' . number_format($min, 0, ',', '.') . ' dan ' . number_format($maks, 0, ',', '.') . '.';
        }
        $hasil = $n;
        return null;
    }

    #[Aksi(ubah: true, post: true)]
    public function simpan(): void
    {
        $id = masukan_int('id');
        $lama = $id ? $this->ambil($id) : null;
        $berkasBaru = [];
        $buang = [];
        try {
            [$idBaru, $salah, $data] = DB::tx(function () use ($lama, &$berkasBaru, &$buang): array {
                [$data, $salah] = $this->validasi($_POST, $lama);
                if ($salah) {
                    return [0, $salah, $data];
                }
                $idBaru = $this->tulis($data, $lama, function (array $d) use ($lama, &$berkasBaru, &$buang): array {
                    foreach ($this->isian() as $k => $f) {
                        if ($f['tipe'] !== 'berkas') {
                            continue;
                        }
                        $nama = simpan_unggahan($k, $f['jenis'] ?? ['pdf', 'jpg', 'jpeg', 'png', 'docx', 'xlsx']);
                        if ($nama) {
                            $berkasBaru[] = $nama;
                        }
                        if ($nama || ($lama && masukan("hapus_$k") === '1')) {
                            $d[$k] = $nama;
                            $buang[] = $lama[$k] ?? null;
                        }
                    }
                    return $d;
                });
                catat($lama ? 'ubah' : 'tambah', modul($this->p)['label'] . ': ' . $this->sebutan($data + ($lama ?? [])));
                return [$idBaru, [], $data];
            });
        } catch (Throwable $e) {
            array_map('hapus_berkas', $berkasBaru);
            $pesan = match (true) {
                $e instanceof Gagal => $e->getMessage(),
                $e instanceof PDOException && DB::isDuplikat($e) => 'Data dengan nilai yang sama sudah ada.',
                default => throw $e,
            };
            flash('gagal', $pesan);
            $this->tampilForm($id, $_POST + ($lama ?? []), []);
            return;
        }
        if ($salah) {
            $this->tampilForm($id, $_POST + ($lama ?? []), $salah);
            return;
        }
        array_map('hapus_berkas', $buang);
        flash('ok', 'Data ' . $this->r['satuan'] . ' tersimpan.');
        !empty($this->r['detail']) ? redirect($this->p, 'detail', ['id' => $idBaru]) : redirect($this->p);
    }

    /** Aturan modul lalu tulis ke tabel; dipakai formulir dan impor. */
    private function tulis(array $data, ?array $lama, ?callable $berkas = null): int
    {
        if (isset($this->r['periksa'])) {
            ($this->r['periksa'])($data, $lama);
        }
        if ($berkas) {
            $data = $berkas($data);
        }
        if (isset($this->r['sebelum'])) {
            $data = ($this->r['sebelum'])($data, $lama);
        }
        if ($lama) {
            $id = (int) $lama['id'];
            DB::update($this->r['tabel'], $data, $id);
        } else {
            $id = DB::insert($this->r['tabel'], $data);
        }
        if (isset($this->r['sesudah'])) {
            ($this->r['sesudah'])($id, $data);
        }
        return $id;
    }

    protected function sebutan(array $d): string
    {
        foreach (['nama', 'nomor', 'judul', 'no_surat', 'uraian', 'peminjam', 'jenis'] as $k) {
            if (!empty($d[$k])) {
                return (string) $d[$k];
            }
        }
        return '#' . ($d['id'] ?? '');
    }

    #[Aksi(ubah: true, post: true)]
    public function hapus(): void
    {
        $id = masukan_int('id');
        $lama = $this->ambil($id);
        try {
            DB::tx(function () use ($id, $lama): void {
                if (isset($this->r['sebelum_hapus'])) {
                    ($this->r['sebelum_hapus'])($lama);
                }
                DB::delete($this->r['tabel'], $id);
                catat('hapus', modul($this->p)['label'] . ': ' . $this->sebutan($lama));
            });
        } catch (PDOException $e) {
            if (DB::isDipakai($e)) {
                throw new Gagal('Tidak bisa dihapus karena masih dipakai data lain (misalnya tagihan, riwayat, atau arsip).');
            }
            throw $e;
        }
        foreach ($this->isian() as $k => $f) {
            if ($f['tipe'] === 'berkas') {
                hapus_berkas($lama[$k]);
            }
        }
        flash('ok', 'Data ' . $this->r['satuan'] . ' dihapus.');
        redirect($this->p);
    }

    /* ---------- Rincian dan berkas ---------- */

    #[Aksi]
    public function detail(): void
    {
        if (empty($this->r['detail'])) {
            throw new HttpError(404, 'Halaman tidak ditemukan.');
        }
        $d = $this->ambil(masukan_int('id'));
        tampil('crud/detail', [
            'judul' => $this->sebutan($d), 'p' => $this->p, 'r' => $this->r, 'd' => $d, 'isian' => $this->isian(),
            'opsi' => array_map(fn ($f) => $this->pilihan($f), $this->isian()),
            'bisaUbah' => bisa($this->p, true), 'tambahan' => $this->tambahan($d),
        ]);
    }

    /** HTML tambahan di halaman rincian. */
    protected function tambahan(array $d): string
    {
        return '';
    }

    #[Aksi]
    public function berkas(): void
    {
        $k = masukan('kolom', 'berkas');
        if (($this->isian()[$k]['tipe'] ?? '') !== 'berkas') {
            throw new HttpError(404, 'Berkas tidak ditemukan.');
        }
        kirim_berkas($this->ambil(masukan_int('id'))[$k]);
    }

    /* ---------- Impor CSV ---------- */

    private function kolomImpor(): array
    {
        if (empty($this->r['impor'])) {
            throw new HttpError(404, 'Modul ini tidak mendukung impor.');
        }
        return array_filter($this->isian(), static fn ($f) => $f['tipe'] !== 'berkas');
    }

    #[Aksi(ubah: true)]
    public function impor(): void
    {
        tampil('crud/impor', ['judul' => 'Impor ' . $this->r['satuan'], 'p' => $this->p, 'kolom' => $this->kolomImpor(), 'salah' => []]);
    }

    #[Aksi(ubah: true)]
    public function contoh_impor(): void
    {
        kirim_csv('contoh-' . $this->p, array_column($this->kolomImpor(), 'label'), []);
    }

    #[Aksi(ubah: true, post: true)]
    public function proses_impor(): void
    {
        $kolom = $this->kolomImpor();
        $f = $_FILES['csv'] ?? null;
        if (!$f || is_array($f['error']) || $f['error'] !== UPLOAD_ERR_OK) {
            throw new Gagal('Pilih berkas CSV terlebih dahulu.');
        }
        $isi = file_get_contents($f['tmp_name']);
        if (str_contains($isi, "\0")) {
            throw new Gagal('Berkas ini bukan CSV. Di Excel pilih Simpan Sebagai, lalu "CSV UTF-8".');
        }
        $isi = preg_replace('/^\xEF\xBB\xBF/', '', $isi);
        if (!mb_check_encoding($isi, 'UTF-8')) {
            $isi = mb_convert_encoding($isi, 'UTF-8', 'Windows-1252');
        }
        $awal = strtok($isi, "\n") ?: '';
        $pisah = substr_count($awal, ';') >= substr_count($awal, ',') ? ';' : ',';
        $h = fopen('php://temp', 'r+');
        fwrite($h, $isi);
        rewind($h);

        $label = [];
        foreach ($kolom as $k => $x) {
            $label[mb_strtolower($x['label'])] = $k;
        }
        $peta = [];
        foreach (fgetcsv($h, null, $pisah, '"', '') ?: [] as $i => $n) {
            $n = mb_strtolower(trim((string) $n));
            if (isset($label[$n])) {
                $peta[$i] = $label[$n];
            }
        }
        foreach ($kolom as $k => $x) {
            if (!empty($x['wajib']) && !isset($x['bawaan']) && !in_array($k, $peta, true)) {
                throw new Gagal("Kolom \"$x[label]\" tidak ada di baris judul. Gunakan contoh CSV sebagai patokan.");
            }
        }

        $opsi = [];
        foreach ($kolom as $k => $x) {
            foreach ($this->pilihan($x) as $id => $n) {
                $opsi[$k][mb_strtolower((string) $n)] = (string) $id;
                if (!str_ends_with($k, '_id')) { // relasi hanya menerima nama, bukan id internal
                    $opsi[$k][mb_strtolower((string) $id)] ??= (string) $id;
                }
            }
        }
        $salah = [];
        $n = 0;
        try {
            DB::tx(function () use ($h, $pisah, $peta, $kolom, $opsi, &$salah, &$n): void {
                $no = 1;
                while (($b = fgetcsv($h, null, $pisah, '"', '')) !== false) {
                    $no++;
                    if (trim(implode('', array_map('strval', $b))) === '') {
                        continue;
                    }
                    $in = array_map(static fn ($x) => (string) ($x['bawaan'] ?? ''), $kolom);
                    foreach ($peta as $i => $k) {
                        $v = trim((string) ($b[$i] ?? ''));
                        $v = preg_replace("/^'(?=[=+\\-@])/", '', $v);
                        if ($v === '') {
                            continue;
                        }
                        if ($kolom[$k]['tipe'] === 'tanggal' && preg_match('#^(\d{1,2})[/-](\d{1,2})[/-](\d{4})$#', $v, $m)) {
                            $v = sprintf('%04d-%02d-%02d', $m[3], $m[2], $m[1]);
                        } elseif (isset($opsi[$k])) {
                            $v = $opsi[$k][mb_strtolower($v)] ?? '?';
                        }
                        $in[$k] = $v;
                    }
                    [$data, $err] = $this->validasi($in, null);
                    if (!$err) {
                        try {
                            $this->tulis($data, null);
                            $n++;
                        } catch (Gagal $e) {
                            $err = ['' => $e->getMessage()];
                        }
                    }
                    foreach ($err as $k => $e) {
                        $salah[] = "Baris $no" . ($k ? ", {$kolom[$k]['label']}" : '') . ": $e";
                    }
                }
                if ($salah) {
                    throw new Gagal('batal');
                }
                catat('impor', modul($this->p)['label'] . ": $n baris");
            });
        } catch (Gagal $e) {
            tampil('crud/impor', ['judul' => 'Impor ' . $this->r['satuan'], 'p' => $this->p, 'kolom' => $kolom, 'salah' => $salah ?: [$e->getMessage()]]);
            return;
        }
        if ($n === 0) {
            throw new Gagal('Berkas tidak berisi data.');
        }
        flash('ok', "$n data {$this->r['satuan']} berhasil diimpor.");
        redirect($this->p);
    }
}
