<!doctype html>
<html lang="id">
<head>
<meta charset="utf-8"><meta name="viewport" content="width=device-width, initial-scale=1">
<title>Galat <?= (int) $status ?></title>
<link rel="stylesheet" href="assets/app.css">
</head>
<body class="polos">
<main class="kotak-tengah kartu">
<h1><?= $status === 404 ? 'Tidak ditemukan' : ($status === 403 ? 'Akses ditolak' : 'Permintaan gagal') ?></h1>
<p><?= e($pesan) ?></p>
<?php if ($detail): ?><pre class="gulir"><?= e($detail) ?></pre><?php endif ?>
<p><a class="tombol utama" href="index.php">Ke halaman utama</a></p>
</main>
</body>
</html>
