<?php require __DIR__ . '/_tab.php'; if (!$cetak): ?>
<form class="saring" method="get"><input type="hidden" name="p" value="laporan"><input type="hidden" name="a" value="tunggakan"><label class="isian"><span>Jatuh tempo sampai</span><input type="date" name="per" value="<?= e($per) ?>"></label><label class="isian"><span>Kelas</span><select name="kelas"><?= opsi($kelas, $k, 'Semua') ?></select></label><button class="tombol">Tampilkan</button></form>
<?php endif ?>
<h2 class="judul-laporan"><?= e($judul) ?><?= $k && isset($kelas[$k]) ? ', kelas ' . e($kelas[$k]) : '' ?></h2>
<div class="kartu tanpa-tepi gulir"><table><thead><tr><th>NIS</th><th>Nama</th><th>Kelas</th><th>HP orang tua</th><th class="kanan">Tagihan</th><th>Terlama</th><th class="kanan">Sisa</th></tr></thead><tbody>
<?php foreach ($baris as $b): ?><tr><td><?= e($b['nis']) ?></td><td><?= $cetak ? e($b['nama']) : '<a href="' . e(url('bayar', 'index', ['siswa' => $b['siswa_id']])) . '">' . e($b['nama']) . '</a>' ?><?= $b['status'] !== 'Aktif' ? ' (' . e($b['status']) . ')' : '' ?></td><td><?= e($b['kelas']) ?></td><td><?= e($b['hp_ortu']) ?></td><td class="kanan"><?= (int) $b['lembar'] ?></td><td class="rapat"><?= e(tgl($b['terlama'], true)) ?></td><td class="kanan"><?= rupiah($b['sisa']) ?></td></tr><?php endforeach ?>
<?php if (!$baris): ?><tr><td colspan="7" class="kosong">Tidak ada tunggakan.</td></tr><?php endif ?></tbody>
<tfoot><tr><th colspan="6">Total <?= count($baris) ?> siswa</th><th class="kanan"><?= rupiah(array_sum(array_map(static fn ($b) => (int) $b['sisa'], $baris))) ?></th></tr></tfoot></table></div>
<?php require __DIR__ . '/_ttd.php';
