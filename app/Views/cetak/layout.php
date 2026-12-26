<!doctype html>
<html lang="id">
<head><meta charset="utf-8"><meta name="viewport" content="width=device-width, initial-scale=1"><title><?= e($judul) ?></title><link rel="stylesheet" href="assets/app.css"><script src="assets/app.js" defer></script></head>
<body class="cetak">
<div class="alat"><button type="button" class="tombol utama" data-cetak>Cetak / simpan PDF</button><button type="button" class="tombol" data-mundur>Kembali</button></div>
<main class="lembar">
<header class="kop">
    <?php if (setelan('logo')): ?><img src="<?= e(url('masuk', 'logo')) ?>" alt=""><?php endif ?>
    <div><?php if (setelan('instansi')): ?><div class="instansi"><?= e(setelan('instansi')) ?></div><?php endif ?>
    <div class="nama"><?= e(setelan('nama_sekolah')) ?></div>
    <div><?= e(implode(', ', array_filter([setelan('alamat'), setelan('kota')]))) ?></div>
    <div><?= e(implode(' | ', array_filter([setelan('npsn') ? 'NPSN ' . setelan('npsn') : '', setelan('telepon') ? 'Telp. ' . setelan('telepon') : '', setelan('email'), setelan('website')]))) ?></div></div>
</header>
<?= $isi ?>
</main></body></html>
