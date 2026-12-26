<h1 class="judul-surat">KUITANSI PEMBAYARAN</h1><p class="nomor">Nomor: <?= e($b['no_kuitansi']) ?></p>
<?php if ($b['batal']): ?><p class="cap-batal">BATAL: <?= e($b['alasan_batal']) ?></p><?php endif ?>
<table class="data-surat"><tr><td>Diterima dari</td><td>:</td><td><?= e($b['siswa']) ?> (NIS <?= e($b['nis']) ?>)<?= $b['kelas'] ? ', kelas ' . e($b['kelas']) : '' ?></td></tr>
<tr><td>Terbilang</td><td>:</td><td><em><?= e(ucfirst(terbilang((int) $b['total']))) ?> rupiah</em></td></tr>
<tr><td>Metode</td><td>:</td><td><?= e(App\Controllers\BayarController::METODE[$b['metode']]) ?><?= $b['catatan'] ? ' (' . e($b['catatan']) . ')' : '' ?></td></tr></table>
<table class="kotak"><thead><tr><th>Untuk pembayaran</th><th>Tahun ajaran</th><th class="kanan">Jumlah</th></tr></thead><tbody><?php foreach ($rinci as $r): ?><tr><td><?= e($r['nama']) ?><?= $r['periode'] === '-' ? '' : ' ' . e(periode_label($r['periode'])) ?></td><td><?= e($r['tahun']) ?></td><td class="kanan"><?= rupiah($r['jumlah']) ?></td></tr><?php endforeach ?></tbody>
<tfoot><tr><th colspan="2">Total</th><th class="kanan"><?= rupiah($b['total']) ?></th></tr></tfoot></table>
<div class="ttd"><div><br>Penyetor<div class="ruang"></div>........................</div><div><?= e(implode(', ', array_filter([setelan('kota'), tgl($b['tanggal'])]))) ?><br>Penerima<div class="ruang"></div><strong><?= e($b['petugas']) ?></strong></div></div>
