<section class="kartu susun"><h2>Disposisi</h2>
<?php if (!$disposisi): ?><p class="redup">Belum ada disposisi.</p><?php endif ?>
<ul class="daftar"><?php foreach ($disposisi as $x): ?>
<li><strong><?= e($x['pegawai']) ?></strong> <?= lencana($x['status']) ?><div><?= e($x['instruksi']) ?></div><small>Dari <?= e($x['oleh']) ?>, <?= e(tgl($x['dibuat'])) ?><?= $x['batas_waktu'] ? '. Batas ' . e(tgl($x['batas_waktu'])) : '' ?><?= $x['hasil'] ? '. Hasil: ' . e($x['hasil']) : '' ?></small>
<?php if ($x['status'] !== 'Selesai' && bisa('disposisi', true)): ?><form method="post" action="<?= e(url('disposisi', 'selesai', ['id' => $x['id']])) ?>" class="saring"><?= csrf() ?><input name="hasil" maxlength="255" placeholder="Hasil tindak lanjut (opsional)" aria-label="Hasil tindak lanjut"><button class="tombol kecil">Tandai selesai</button></form><?php endif ?></li>
<?php endforeach ?></ul>
<?php if (bisa('disposisi', true)): ?>
<form method="post" action="<?= e(url('disposisi', 'simpan')) ?>" class="kisi"><?= csrf() ?><input type="hidden" name="surat" value="<?= $surat['id'] ?>">
    <label class="isian"><span>Diteruskan kepada</span><select name="pegawai" required><?= opsi($pegawai, '', '- pilih -') ?></select></label>
    <label class="isian"><span>Batas waktu</span><input type="date" name="batas"></label>
    <label class="isian penuh"><span>Instruksi</span><input name="instruksi" maxlength="255" required></label>
    <div><button class="tombol utama">Tambah disposisi</button></div>
</form>
<?php endif ?>
<div class="aksi"><a class="tombol" href="<?= e(url('surat_masuk', 'lembar', ['id' => $surat['id']])) ?>">Cetak lembar disposisi</a>
<?php if ($surat['status'] === 'Baru' && bisa('surat_masuk', true)): ?><?= tombol_post(url('surat_masuk', 'selesai', ['id' => $surat['id']]), 'Selesai tanpa disposisi', 'tombol') ?><?php endif ?></div>
</section>
