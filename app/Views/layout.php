<?php
use App\Core\Auth;

$semua = require BASE . '/app/modul.php';
$menu = [];
foreach ($semua as $k => $m) {
    if (isset($m['menu']) && Auth::bisa($m['grup'])) {
        $menu[$m['menu']][$k] = $m['label'];
    }
}
$kini = $_GET['p'] ?? 'dashboard';
$u = Auth::user();
?>
<!doctype html>
<html lang="id">
<head>
<meta charset="utf-8"><meta name="viewport" content="width=device-width, initial-scale=1">
<title><?= e($judul) ?> - <?= e(setelan('nama_sekolah')) ?></title>
<link rel="stylesheet" href="assets/app.css">
<script src="assets/app.js" defer></script>
</head>
<body>
<a class="lompat" href="#isi">Langsung ke isi</a>
<header class="atas">
    <button type="button" class="tombol-menu" id="buka-menu" aria-expanded="false" aria-controls="menu">Menu</button>
    <a class="merek" href="<?= e(url('dashboard')) ?>">
        <?php if (setelan('logo')): ?><img src="<?= e(url('masuk', 'logo')) ?>" alt=""><?php endif ?>
        <span><?= e(setelan('nama_sekolah')) ?></span>
    </a>
    <div class="akun">
        <a href="<?= e(url('akun')) ?>"><?= e($u['nama']) ?><small><?= e(Auth::PERAN[$u['peran']]) ?></small></a>
        <?= tombol_post(url('akun', 'keluar'), 'Keluar', 'tombol kecil') ?>
    </div>
</header>
<nav class="samping" id="menu" aria-label="Menu utama">
<?php foreach ($menu as $grup => $butir): ?>
    <h2><?= e($grup) ?></h2>
    <ul>
    <?php foreach ($butir as $k => $label): ?>
        <li><a href="<?= e(url($k)) ?>"<?= $k === $kini ? ' aria-current="page"' : '' ?>><?= e($label) ?></a></li>
    <?php endforeach ?>
    </ul>
<?php endforeach ?>
</nav>
<main id="isi" tabindex="-1">
<?php require __DIR__ . '/flash.php'; ?>
<?= $isi ?>
</main>
</body>
</html>
