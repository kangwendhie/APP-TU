<?php
declare(strict_types=1);

if (PHP_VERSION_ID < 80100) {
    exit('Aplikasi ini membutuhkan PHP 8.1 atau lebih baru. Versi terpasang: ' . PHP_VERSION);
}

define('BASE', dirname(__DIR__));

spl_autoload_register(static function (string $class): void {
    if (str_starts_with($class, 'App\\')) {
        $file = __DIR__ . '/' . str_replace('\\', '/', substr($class, 4)) . '.php';
        if (is_file($file)) {
            require $file;
        }
    }
});

require __DIR__ . '/helpers.php';

date_default_timezone_set(config('timezone'));
mb_internal_encoding('UTF-8');
error_reporting(E_ALL);
ini_set('display_errors', config('debug') ? '1' : '0');
ini_set('log_errors', '1');

// Peringatan PHP diperlakukan sebagai kesalahan agar tidak ada data yang tersimpan setengah benar.
set_error_handler(static function (int $level, string $msg, string $file, int $line): bool {
    if (!(error_reporting() & $level)) {
        return false;
    }
    throw new ErrorException($msg, 0, $level, $file, $line);
});
