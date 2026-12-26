<div class="judul"><h1>Akun saya</h1></div>
<form method="post" action="<?= e(url('akun', 'sandi')) ?>" class="kartu susun sempit">
    <?= csrf() ?>
    <p><strong><?= e($u['nama']) ?></strong><br><span class="redup"><?= e($u['username']) ?>, <?= e(App\Core\Auth::PERAN[$u['peran']]) ?></span></p>
    <h2>Ganti kata sandi</h2>
    <label class="isian"><span>Kata sandi lama</span><input type="password" name="lama" autocomplete="current-password" required></label>
    <label class="isian"><span>Kata sandi baru</span><input type="password" name="baru" minlength="8" autocomplete="new-password" required></label>
    <label class="isian"><span>Ulangi kata sandi baru</span><input type="password" name="ulang" minlength="8" autocomplete="new-password" required></label>
    <div><button class="tombol utama">Ganti kata sandi</button></div>
</form>
