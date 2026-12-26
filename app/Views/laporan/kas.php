<?php require __DIR__ . '/_tab.php'; if (!$cetak): ?>
<form class="saring" method="get"><input type="hidden" name="p" value="laporan"><input type="hidden" name="a" value="kas"><label class="isian"><span>Bulan</span><input type="month" name="bulan" value="<?= e($bulan) ?>"></label><button class="tombol">Tampilkan</button></form>
<?php endif ?>
<h2 class="judul-laporan"><?= e($judul) ?></h2>
<div class="kartu tanpa-tepi gulir"><table><thead><tr><th>Tanggal</th><th>No. bukti</th><th>Uraian</th><th class="kanan">Masuk</th><th class="kanan">Keluar</th><th class="kanan">Saldo</th></tr></thead><tbody>
<tr><td></td><td></td><td>Saldo awal</td><td></td><td></td><td class="kanan"><?= rupiah($saldoAwal) ?></td></tr>
<?php foreach ($baris as $b): ?><tr><td class="rapat"><?= e(tgl($b['tanggal'], true)) ?></td><td class="rapat"><?= e($b['no_bukti']) ?></td><td><?= e($b['uraian']) ?></td><td class="kanan"><?= $b['jenis'] === 'masuk' ? rupiah($b['jumlah']) : '' ?></td><td class="kanan"><?= $b['jenis'] === 'keluar' ? rupiah($b['jumlah']) : '' ?></td><td class="kanan"><?= rupiah($b['saldo']) ?></td></tr><?php endforeach ?>
</tbody><tfoot><tr><th colspan="3">Jumlah dan saldo akhir</th><th class="kanan"><?= rupiah(array_sum($kategori['masuk'])) ?></th><th class="kanan"><?= rupiah(array_sum($kategori['keluar'])) ?></th><th class="kanan"><?= rupiah($saldo) ?></th></tr></tfoot></table></div>
<div class="dua"><?php foreach (['masuk' => 'Pemasukan per kategori', 'keluar' => 'Pengeluaran per kategori'] as $j => $n): ?><section class="kartu"><h2><?= $n ?></h2><table><tbody><?php foreach ($kategori[$j] as $k => $v): ?><tr><td><?= e($k) ?></td><td class="kanan"><?= rupiah($v) ?></td></tr><?php endforeach ?><?php if (!$kategori[$j]): ?><tr><td class="redup">Tidak ada.</td></tr><?php endif ?></tbody></table></section><?php endforeach ?></div>
<?php require __DIR__ . '/_ttd.php';
