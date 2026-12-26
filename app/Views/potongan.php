<div class="judul"><h1>Potongan tagihan</h1></div>
<form method="post" action="<?= e(url('tagihan', 'simpan_potongan', ['id' => $g['id']])) ?>" class="kartu susun sempit"><?= csrf() ?>
<p><strong><?= e($g['siswa']) ?></strong><br><?= e($g['jenis']) ?>, <?= e(periode_label($g['periode'])) ?><br>Nominal <?= rupiah($g['nominal']) ?>, sudah dibayar <?= rupiah($g['dibayar']) ?></p>
<label class="isian"><span>Potongan</span><input name="potongan" inputmode="numeric" data-uang value="<?= number_format((int) $g['potongan'], 0, ',', '.') ?>" required></label>
<label class="isian"><span>Alasan</span><input name="ket" maxlength="150" value="<?= e($g['ket_potongan']) ?>" placeholder="Contoh: beasiswa prestasi"></label>
<div class="aksi"><button class="tombol utama">Simpan</button><a class="tombol" href="<?= e(url('bayar', 'index', ['siswa' => $g['siswa_id']])) ?>">Batal</a></div></form>
