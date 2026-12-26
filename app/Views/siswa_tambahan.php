<div class="dua">
<?php if ($tagihan !== null): ?>
<section class="kartu"><h2>Keuangan</h2><p>Sisa tagihan: <strong><?= rupiah($tagihan) ?></strong></p><a class="tombol" href="<?= e(url('bayar', 'index', ['siswa' => $d['id']])) ?>">Lihat tagihan dan pembayaran</a></section>
<?php endif ?>
<section class="kartu"><h2>Riwayat kelas</h2>
    <?php if (!$riwayat): ?><p class="redup">Belum ada riwayat.</p><?php endif ?>
    <ul class="daftar"><?php foreach ($riwayat as $r): ?><li><?= e($r['tahun']) ?>: <?= e($r['kelas']) ?></li><?php endforeach ?></ul></section>
<section class="kartu"><h2>Kehadiran</h2><p><?php foreach (['H' => 'Hadir', 'S' => 'Sakit', 'I' => 'Izin', 'A' => 'Alpa'] as $k => $n): ?><?= $n ?> <strong><?= (int) ($absen[$k] ?? 0) ?></strong>&ensp;<?php endforeach ?></p></section>
<?php if ($arsip !== null): ?>
<section class="kartu"><h2>Dokumen</h2>
    <?php if (!$arsip): ?><p class="redup">Belum ada dokumen.</p><?php endif ?>
    <ul class="daftar"><?php foreach ($arsip as $a): ?><li><?php if ($a['berkas']): ?><a href="<?= e(url('arsip', 'berkas', ['id' => $a['id']])) ?>" target="_blank" rel="noopener"><?= e($a['nama']) ?></a><?php else: ?><?= e($a['nama']) ?><?php endif ?><small><?= e($a['kategori']) ?></small></li><?php endforeach ?></ul>
    <?php if (bisa('arsip', true)): ?><a class="tombol" href="<?= e(url('arsip', 'form', ['siswa_id' => $d['id']])) ?>">Tambah dokumen</a><?php endif ?></section>
<?php endif ?>
</div>
