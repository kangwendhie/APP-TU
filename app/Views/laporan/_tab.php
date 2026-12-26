<?php $cetak = (bool) masukan('cetak'); $q = array_diff_key(array_filter($_GET, 'is_string'), ['p' => 1, 'a' => 1]); if (!$cetak): ?>
<div class="judul"><h1>Laporan keuangan</h1><div class="aksi"><a class="tombol" href="<?= e(url('laporan', $tab, $q + ['csv' => 1])) ?>">Ekspor CSV</a><a class="tombol" href="<?= e(url('laporan', $tab, $q + ['cetak' => 1])) ?>">Versi cetak</a></div></div>
<nav class="tab" aria-label="Jenis laporan"><?php foreach (['kas' => 'Buku kas', 'penerimaan' => 'Penerimaan siswa', 'tunggakan' => 'Tunggakan'] as $k => $n): ?><a href="<?= e(url('laporan', $k)) ?>"<?= $k === $tab ? ' aria-current="page"' : '' ?>><?= $n ?></a><?php endforeach ?></nav>
<?php endif ?>
