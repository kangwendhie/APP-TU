<?php
$bawaan = [
    'db' => ['driver' => 'sqlite', 'database' => dirname(__DIR__) . '/storage/database.sqlite'],
    'timezone' => 'Asia/Jakarta',
    'debug' => false,
];
$berkas = getenv('APP_TU_CONFIG') ?: dirname(__DIR__) . '/config.local.php';
return is_file($berkas) ? array_replace($bawaan, require $berkas) : $bawaan;
