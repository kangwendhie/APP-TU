<form method="post" action="<?= e(url('masuk', 'proses')) ?>" class="kartu susun">
    <?= csrf() ?>
    <?php if (setelan('logo')): ?><img class="logo-masuk" src="<?= e(url('masuk', 'logo')) ?>" alt=""><?php endif ?>
    <div><h1><?= e(setelan('nama_sekolah')) ?></h1><p class="redup">Aplikasi Tata Usaha</p></div>
    <?php if ($salah): ?><div class="flash gagal" role="alert"><?= e($salah) ?></div><?php endif ?>
    <label class="isian"><span>Nama pengguna</span><input name="username" value="<?= e(masukan('username')) ?>" autocomplete="username" autocapitalize="none" required autofocus></label>
    <label class="isian"><span>Kata sandi</span><input type="password" name="password" autocomplete="current-password" required></label>
    <button class="tombol utama">Masuk</button>
</form>
