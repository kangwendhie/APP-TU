<div class="judul"><h1>Profil sekolah</h1></div>
<form method="post" action="<?= e(url('pengaturan', 'simpan')) ?>" enctype="multipart/form-data" class="kartu susun"><?= csrf() ?>
<p class="redup">Data ini dipakai pada kop surat, kuitansi, dan laporan.</p><div class="kisi">
<?php foreach (App\Controllers\PengaturanController::ISIAN as $k => [$label, $bantuan]): ?><label class="isian"><span><?= e($label) ?></span><input name="<?= $k ?>" maxlength="255" value="<?= e(setelan($k)) ?>"<?= $k === 'nama_sekolah' || $k === 'format_nomor' ? ' required' : '' ?>><?php if ($bantuan): ?><small><?= e($bantuan) ?></small><?php endif ?></label><?php endforeach ?>
<label class="isian"><span>Logo</span><?php if (setelan('logo')): ?><img class="logo-kecil" src="<?= e(url('masuk', 'logo')) ?>" alt="Logo saat ini"><?php endif ?><input type="file" name="logo" accept=".jpg,.jpeg,.png"><small>JPG atau PNG, maksimal 5 MB.</small></label>
</div><div><button class="tombol utama">Simpan</button></div></form>
