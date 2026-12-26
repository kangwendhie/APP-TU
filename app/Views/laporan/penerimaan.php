<?php require __DIR__ . '/_tab.php'; if (!$cetak): ?>
<form class="saring" method="get"><input type="hidden" name="p" value="laporan"><input type="hidden" name="a" value="penerimaan"><label class="isian"><span>Dari</span><input type="date" name="dari" value="<?= e($dari) ?>"></label><label class="isian"><span>Sampai</span><input type="date" name="sampai" value="<?= e($sampai) ?>"></label><button class="tombol">Tampilkan</button></form>
<?php endif ?>
<h2 class="judul-laporan"><?= e($judul) ?></h2>
<section class="kartu"><h2>Per jenis pembayaran</h2><table><tbody><?php foreach ($jenis as $k => $v): ?><tr><td><?= e($k) ?></td><td class="kanan"><?= rupiah($v) ?></td></tr><?php endforeach ?></tbody><tfoot><tr><th>Total</th><th class="kanan"><?= rupiah(array_sum(array_map('intval', $jenis))) ?></th></tr></tfoot></table></section>
<div class="kartu tanpa-tepi gulir"><table><thead><tr><th>Tanggal</th><th>No. kuitansi</th><th>NIS</th><th>Nama</th><th>Metode</th><th class="kanan">Jumlah</th></tr></thead><tbody>
<?php foreach ($baris as $b): ?><tr><td class="rapat"><?= e(tgl($b['tanggal'], true)) ?></td><td class="rapat"><?= e($b['no_kuitansi']) ?></td><td><?= e($b['nis']) ?></td><td><?= e($b['nama']) ?></td><td><?= e($b['metode']) ?></td><td class="kanan"><?= rupiah($b['total']) ?></td></tr><?php endforeach ?>
<?php if (!$baris): ?><tr><td colspan="6" class="kosong">Tidak ada penerimaan pada rentang ini.</td></tr><?php endif ?></tbody></table></div>
<?php require __DIR__ . '/_ttd.php';
