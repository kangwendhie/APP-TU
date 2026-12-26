<?php $ubah = bisa($p, true) && $tgl <= date('Y-m-d'); ?>
<div class="judul"><h1><?= e($judul) ?></h1><div class="aksi"><a class="tombol" href="<?= e(url($p, 'rekap', ['bulan' => substr($tgl, 0, 7)] + ($kelas ? ['kelas' => $k] : []))) ?>">Rekap bulanan</a></div></div>
<form class="saring" method="get"><input type="hidden" name="p" value="<?= e($p) ?>">
    <label class="isian"><span>Tanggal</span><input type="date" name="tanggal" value="<?= e($tgl) ?>" max="<?= date('Y-m-d') ?>"></label>
    <?php if ($p === 'absen_siswa'): ?><label class="isian"><span>Kelas</span><select name="kelas"><?= opsi($kelas, $k) ?></select></label><?php endif ?>
    <button class="tombol">Tampilkan</button></form>
<?php if (!$orang): ?><p class="kartu kosong">Tidak ada data aktif untuk diabsen.</p><?php else: ?>
<p class="redup"><?= array_intersect_key($isi, array_column($orang, null, 'id')) ? 'Absensi tanggal ini sudah pernah disimpan. Perubahan akan menimpa yang lama.' : 'Absensi tanggal ini belum disimpan.' ?></p>
<form method="post" action="<?= e(url($p, 'simpan')) ?>" class="susun">
<?= csrf() ?><input type="hidden" name="tanggal" value="<?= e($tgl) ?>"><input type="hidden" name="kelas" value="<?= $k ?>">
<div class="kartu tanpa-tepi gulir"><table><thead><tr><th>Nama</th><?php foreach ($status as $n): ?><th class="tengah"><?= e($n) ?></th><?php endforeach ?><th>Keterangan</th></tr></thead><tbody>
<?php foreach ($orang as $o): $kini = $isi[$o['id']]['status'] ?? (isset($cuti[$o['id']]) ? 'C' : 'H'); ?>
<tr><td><?= e($o['nama']) ?><small class="redup blok"><?= e($o['nomor']) ?></small></td>
<?php foreach ($status as $s => $n): ?><td class="tengah"><label class="radio"><input type="radio" name="status[<?= $o['id'] ?>]" value="<?= $s ?>"<?= $s === $kini ? ' checked' : '' ?><?= $ubah ? '' : ' disabled' ?>><span class="khusus-pembaca"><?= e("{$o['nama']}: $n") ?></span></label></td><?php endforeach ?>
<td><input name="ket[<?= $o['id'] ?>]" maxlength="150" value="<?= e($isi[$o['id']]['keterangan'] ?? $cuti[$o['id']] ?? '') ?>" aria-label="Keterangan <?= e($o['nama']) ?>"<?= $ubah ? '' : ' disabled' ?>></td></tr>
<?php endforeach ?></tbody></table></div>
<?php if ($ubah): ?><div><button class="tombol utama">Simpan absensi</button></div><?php endif ?>
</form><?php endif ?>
