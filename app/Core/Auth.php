<?php
declare(strict_types=1);

namespace App\Core;

final class Auth
{
    public const PERAN = [
        'admin' => 'Administrator',
        'tu' => 'Staf Tata Usaha',
        'bendahara' => 'Bendahara',
        'kepsek' => 'Kepala Sekolah',
    ];

    /** Hak per kelompok modul: '' tidak ada, 'r' lihat, 'w' lihat dan ubah. */
    private const HAK = [
        'dashboard'    => ['tu' => 'r', 'bendahara' => 'r', 'kepsek' => 'r'],
        'akademik'     => ['tu' => 'w', 'bendahara' => 'r', 'kepsek' => 'r'],
        'kepegawaian'  => ['tu' => 'w', 'bendahara' => '',  'kepsek' => 'r'],
        'persuratan'   => ['tu' => 'w', 'bendahara' => '',  'kepsek' => 'r'],
        'disposisi'    => ['tu' => 'w', 'bendahara' => '',  'kepsek' => 'w'],
        'keuangan'     => ['tu' => 'r', 'bendahara' => 'w', 'kepsek' => 'r'],
        'sarpras'      => ['tu' => 'w', 'bendahara' => 'r', 'kepsek' => 'r'],
        'umum'         => ['tu' => 'w', 'bendahara' => 'r', 'kepsek' => 'r'],
        'sistem'       => [],
    ];

    private static ?array $user = null;

    public static function user(): ?array
    {
        if (self::$user === null && isset($_SESSION['uid'])) {
            // Dibaca ulang tiap permintaan agar penonaktifan dan perubahan peran langsung berlaku.
            $u = DB::row('SELECT * FROM users WHERE id = ? AND aktif = 1', [$_SESSION['uid']]);
            if ($u && hash_equals($_SESSION['sidik'] ?? '', self::sidik($u))) {
                self::$user = $u;
            } else {
                unset($_SESSION['uid'], $_SESSION['sidik']);
            }
        }
        return self::$user;
    }

    public static function id(): ?int
    {
        $u = self::user();
        return $u ? (int) $u['id'] : null;
    }

    public static function bisa(string $grup, bool $ubah = false): bool
    {
        $peran = self::user()['peran'] ?? null;
        if ($peran === null) {
            return false;
        }
        $hak = $peran === 'admin' ? 'w' : (self::HAK[$grup][$peran] ?? '');
        return $ubah ? $hak === 'w' : $hak !== '';
    }

    public static function masuk(array $u): void
    {
        session_regenerate_id(true);
        $_SESSION['uid'] = (int) $u['id'];
        $_SESSION['sidik'] = self::sidik($u);
        self::$user = $u;
    }

    public static function keluar(): void
    {
        $_SESSION = [];
        session_regenerate_id(true);
        self::$user = null;
    }

    /** Berubah saat sandi diganti, sehingga sesi lama di perangkat lain ikut berakhir. */
    private static function sidik(array $u): string
    {
        return hash('sha256', $u['password']);
    }
}
