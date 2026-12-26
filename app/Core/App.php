<?php
declare(strict_types=1);

namespace App\Core;

use App\Controllers\AuthController;
use App\Controllers\CrudController;
use PDOException;
use ReflectionMethod;
use Throwable;

final class App
{
    public static function run(): void
    {
        ob_start();
        try {
            self::sesi();
            self::header();
            self::route();
        } catch (Throwable $e) {
            self::gagal($e);
        }
    }

    private static function sesi(): void
    {
        session_name('APPTU');
        session_set_cookie_params([
            'httponly' => true,
            'samesite' => 'Lax',
            'secure' => ($_SERVER['HTTPS'] ?? 'off') !== 'off' && !empty($_SERVER['HTTPS']),
        ]);
        ini_set('session.use_strict_mode', '1');
        session_start();
    }

    private static function header(): void
    {
        header('X-Content-Type-Options: nosniff');
        header('X-Frame-Options: SAMEORIGIN');
        header('Referrer-Policy: same-origin');
        header("Content-Security-Policy: default-src 'self'; style-src 'self' 'unsafe-inline'; img-src 'self' data:; frame-ancestors 'self'; form-action 'self'; base-uri 'self'; object-src 'none'");
        header('Cache-Control: no-store');
    }

    private static function route(): void
    {
        $p = self::nama($_GET['p'] ?? 'dashboard');
        $a = self::nama($_GET['a'] ?? 'index');

        if (!DB::terpasang()) {
            if ($p !== 'pasang') {
                redirect('pasang');
            }
        } elseif ($p === 'pasang') {
            redirect('dashboard');
        }

        $publik = in_array($p, ['pasang', 'masuk'], true);
        if (!$publik && !Auth::user()) {
            redirect('masuk');
        }

        $modul = modul($p) ?? throw new HttpError(404, 'Halaman tidak ditemukan.');
        $ctrl = $modul['controller'] ?? CrudController::class;
        if (!method_exists($ctrl, $a)) {
            throw new HttpError(404, 'Halaman tidak ditemukan.');
        }
        $attr = (new ReflectionMethod($ctrl, $a))->getAttributes(Aksi::class)[0] ?? null;
        if (!$attr) {
            throw new HttpError(404, 'Halaman tidak ditemukan.');
        }
        $aksi = $attr->newInstance();
        $post = $_SERVER['REQUEST_METHOD'] === 'POST';

        if ($aksi->post !== $post) {
            throw new HttpError(405, 'Permintaan tidak sesuai. Ulangi dari halaman sebelumnya.');
        }
        if ($post) {
            // Unggahan yang melampaui post_max_size membuat $_POST kosong; beri pesan yang tepat.
            if (!$_POST && (int) ($_SERVER['CONTENT_LENGTH'] ?? 0) > 0) {
                throw new HttpError(413, 'Berkas terlalu besar untuk server ini (batas ' . ini_get('post_max_size') . ').');
            }
            $token = $_POST['_token'] ?? '';
            if (!is_string($token) || !hash_equals(csrf_token(), $token)) {
                throw new HttpError(419, 'Sesi formulir sudah berakhir. Muat ulang halaman lalu coba lagi.');
            }
        }
        if (!$publik && $modul['grup'] !== null && !Auth::bisa($modul['grup'], $aksi->ubah)) {
            throw new HttpError(403, 'Anda tidak memiliki akses ke bagian ini.');
        }

        (new $ctrl($p))->$a();
    }

    private static function nama(mixed $v): string
    {
        return is_string($v) && preg_match('/^[a-z_]{1,40}$/', $v) ? $v : 'tidak_ada';
    }

    private static function gagal(Throwable $e): void
    {
        while (ob_get_level()) {
            ob_end_clean();
        }
        if ($e instanceof Gagal) {
            flash('gagal', $e->getMessage());
            kembali();
        }
        $status = 500;
        $pesan = 'Terjadi kesalahan pada aplikasi. Perubahan terakhir tidak disimpan.';
        if ($e instanceof HttpError) {
            $status = $e->getCode();
            $pesan = $e->getMessage();
        } else {
            error_log((string) $e);
            if ($e instanceof PDOException && $e->getTrace() && !self::dbHidup()) {
                $pesan = 'Database tidak dapat dihubungi. Periksa pengaturan di config.local.php dan pastikan server database berjalan.';
            }
        }
        http_response_code($status);
        header_remove('Content-Disposition');
        header('Content-Type: text/html; charset=utf-8');
        $detail = config('debug') ? (string) $e : null;
        require BASE . '/app/Views/galat.php';
    }

    private static function dbHidup(): bool
    {
        try {
            DB::val('SELECT 1');
            return true;
        } catch (Throwable) {
            return false;
        }
    }
}
