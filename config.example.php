<?php
// Salin menjadi config.local.php lalu sesuaikan. Tanpa berkas itu aplikasi memakai SQLite.
return [
    'db' => [
        'driver'   => 'mysql',      // 'mysql' (MySQL/MariaDB) atau 'sqlite'
        'host'     => '127.0.0.1',
        'port'     => 3306,
        'database' => 'app_tu',     // buat dulu database kosong ini di phpMyAdmin
        'username' => 'root',
        'password' => '',
    ],
    'timezone' => 'Asia/Jakarta',   // Asia/Makassar (WITA) atau Asia/Jayapura (WIT)
    'debug'    => false,            // true hanya saat pengembangan
];
