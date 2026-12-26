<div class="judul"><h1>Buat surat dari template</h1></div>
<form class="saring" method="get"><input type="hidden" name="p" value="surat_keluar"><input type="hidden" name="a" value="buat">
<label class="isian"><span>Template</span><select name="template" required><?= opsi($template, $t['id'] ?? '', '- pilih -') ?></select></label><button class="tombol">Pilih</button></form>
<?php if ($t): $tanda = static fn ($k) => isset($salah[$k]) ? '<small class="salah">' . e($salah[$k]) . '</small>' : ''; ?>
<form method="post" action="<?= e(url('surat_keluar', 'terbitkan', ['template' => $t['id']])) ?>" class="kartu susun"><?= csrf() ?>
<h2><?= e($t['nama']) ?></h2>
<div class="kisi">
<?php if ($t['subjek'] === 'umum'): ?><label class="isian"><span>Ditujukan kepada</span><input name="tujuan" maxlength="150" value="<?= e(masukan('tujuan')) ?>" required><?= $tanda('tujuan') ?></label>
<?php else: ?><label class="isian"><span><?= $t['subjek'] === 'siswa' ? 'Siswa' : 'Pegawai' ?></span><?php (static function ($nama, $opsi, $terpilih, $wajib) { require __DIR__ . '/cari.php'; })('subjek', $opsi, masukan('subjek'), true) ?><?= $tanda('subjek') ?></label><?php endif ?>
<label class="isian"><span>Tanggal surat</span><input type="date" name="tanggal" value="<?= e(masukan('tanggal', date('Y-m-d'))) ?>" required><?= $tanda('tanggal') ?></label>
<label class="isian penuh"><span>Keperluan / isi khusus</span><textarea name="keperluan" rows="4" maxlength="2000" required><?= e(masukan('keperluan')) ?></textarea><small>Menggantikan {{keperluan}} pada template. Untuk hari, waktu, dan tempat, tulis per baris: "Hari : Senin, 5 Januari 2027".</small><?= $tanda('keperluan') ?></label>
</div><div><button class="tombol utama">Terbitkan surat</button></div></form>
<details class="kartu"><summary>Lihat isi template</summary><pre class="gulir"><?= e($t['isi']) ?></pre></details>
<?php endif ?>
