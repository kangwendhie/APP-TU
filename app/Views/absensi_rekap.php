<div class="judul"><h1><?= e($judul) ?></h1><div class="aksi"><a class="tombol" href="<?= e(url($p, 'rekap', ['bulan' => $bulan, 'kelas' => $k, 'csv' => 1])) ?>">Ekspor CSV</a><button type="button" class="tombol" data-cetak>Cetak</button></div></div>
<form class="saring" method="get"><input type="hidden" name="p" value="<?= e($p) ?>"><input type="hidden" name="a" value="rekap">
    <label class="isian"><span>Bulan</span><input type="month" name="bulan" value="<?= e($bulan) ?>"></label>
    <?php if ($siswa): ?><label class="isian"><span>Kelas</span><select name="kelas"><?= opsi($kelas, $k) ?></select></label><?php endif ?>
    <button class="tombol">Tampilkan</button></form>
<h2><?= $siswa ? 'Kelas ' . e($kelas[$k] ?? '-') . ', ' : '' ?><?= e(periode_label($bulan)) ?></h2>
<div class="kartu tanpa-tepi gulir"><table><thead><tr><th>Nama</th><?php foreach ($status as $n): ?><th class="kanan"><?= e($n) ?></th><?php endforeach ?><th class="kanan">Kehadiran</th></tr></thead><tbody>
<?php foreach ($orang as $o): $h = $hitung[$o['id']] ?? []; $j = array_sum($h); ?><tr><td><?= e($o['nama']) ?></td><?php foreach ($status as $s => $n): ?><td class="kanan"><?= $h[$s] ?? 0 ?></td><?php endforeach ?><td class="kanan"><?= $j ? round((($h['H'] ?? 0) + ($h['D'] ?? 0)) / $j * 100) . '%' : '-' ?></td></tr><?php endforeach ?>
<?php if (!$orang): ?><tr><td class="kosong" colspan="<?= count($status) + 2 ?>">Belum ada data.</td></tr><?php endif ?>
</tbody></table></div>
