<div class="judul"><h1>Tagihan</h1></div>
<div class="kartu tanpa-tepi gulir"><table><thead><tr><th>Jenis</th><th>Tahun ajaran</th><th class="kanan">Lembar</th><th class="kanan">Total tagihan</th><th class="kanan">Dibayar</th><th class="kanan">Sisa</th></tr></thead><tbody>
<?php foreach ($rekap as $r): ?><tr><td><?= e($r['nama']) ?></td><td><?= e($r['tahun']) ?></td><td class="kanan"><?= number_format((int) $r['lembar'], 0, ',', '.') ?></td><td class="kanan"><?= rupiah($r['total']) ?></td><td class="kanan"><?= rupiah($r['dibayar']) ?></td><td class="kanan"><?= rupiah((int) $r['total'] - (int) $r['dibayar']) ?></td></tr><?php endforeach ?>
<?php if (!$rekap): ?><tr><td colspan="6" class="kosong">Belum ada tagihan.</td></tr><?php endif ?></tbody></table></div>
<?php if (bisa('tagihan', true)): ?>
<?php if (!$jenis): ?><p class="kartu">Tambahkan <a href="<?= e(url('jenis_pembayaran')) ?>">jenis pembayaran</a> dulu sebelum membuat tagihan.</p><?php else: ?>
<form method="post" action="<?= e(url('tagihan', 'buat')) ?>" class="kartu susun"><?= csrf() ?>
<h2>Buat tagihan</h2>
<div class="kisi">
<label class="isian"><span>Jenis pembayaran</span><select name="jenis" required data-tampil><option value="">- pilih -</option><?php foreach ($jenis as $j): ?><option value="<?= $j['id'] ?>" data-grup="<?= $j['tipe'] ?>" data-awal="<?= substr($j['tahun'], 0, 4) ?>-07" data-akhir="<?= substr($j['tahun'], 5, 4) ?>-06"><?= e("{$j['nama']} {$j['tahun']}") ?> (<?= rupiah($j['nominal']) ?>)</option><?php endforeach ?></select></label>
<label class="isian" data-bila="bulanan"><span>Dari bulan</span><input type="month" name="dari"></label>
<label class="isian" data-bila="bulanan"><span>Sampai bulan</span><input type="month" name="sampai"></label>
<label class="isian" data-bila="bulanan"><span>Jatuh tempo tiap tanggal</span><input type="number" name="hari" min="1" max="28" value="10"></label>
<label class="isian" data-bila="sekali"><span>Jatuh tempo</span><input type="date" name="jatuh_tempo"></label>
</div><div class="kisi">
<label class="isian"><span>Sasaran</span><select name="sasaran" data-tampil><option value="semua">Semua siswa aktif</option><option value="kelas">Satu kelas</option><option value="siswa">Satu siswa</option></select></label>
<label class="isian" data-bila="kelas"><span>Kelas</span><select name="kelas"><?= opsi($kelas, '', '- pilih -') ?></select></label>
<label class="isian" data-bila="siswa"><span>Siswa</span><?php (static function ($nama, $opsi, $terpilih, $wajib) { require __DIR__ . '/cari.php'; })('siswa', $siswa, '', false) ?></label>
</div><div><button class="tombol utama">Buat tagihan</button></div>
<small class="redup">Tagihan yang sudah ada tidak dibuat dua kali.</small></form>
<?php endif; endif ?>
