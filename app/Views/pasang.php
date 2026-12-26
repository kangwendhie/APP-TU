<form method="post" action="<?= e(url('pasang', 'simpan')) ?>" class="kartu susun">
    <?= csrf() ?>
    <div><h1>Pasang Aplikasi Tata Usaha</h1><p class="redup">Database: <?= e($driver) ?>. Akun di bawah menjadi administrator pertama.</p></div>
    <?php foreach ([
        'sekolah' => ['Nama sekolah', 'text', 'organization'], 'nama' => ['Nama administrator', 'text', 'name'],
        'username' => ['Nama pengguna', 'text', 'username'], 'password' => ['Kata sandi (minimal 8 karakter)', 'password', 'new-password'],
        'password2' => ['Ulangi kata sandi', 'password', 'new-password']] as $k => [$label, $tipe, $auto]): ?>
    <label class="isian"><span><?= e($label) ?></span>
        <input type="<?= $tipe ?>" name="<?= $k ?>" autocomplete="<?= $auto ?>" value="<?= $tipe === 'password' ? '' : e(masukan($k)) ?>" required<?= isset($salah[$k]) ? ' aria-invalid="true"' : '' ?>>
        <?php if (isset($salah[$k])): ?><small class="salah"><?= e($salah[$k]) ?></small><?php endif ?>
    </label>
    <?php endforeach ?>
    <label class="centang"><input type="checkbox" name="contoh" value="1"<?= masukan('contoh') ? ' checked' : '' ?>> Isi dengan data contoh untuk dicoba</label>
    <button class="tombol utama">Pasang</button>
</form>
