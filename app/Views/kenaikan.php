<div class="judul"><h1>Kenaikan &amp; kelulusan</h1></div>
<form class="saring" method="get"><input type="hidden" name="p" value="kenaikan">
    <label class="isian"><span>Kelas asal</span><select name="asal" required><?= opsi($kelas, $asal, '- pilih -') ?></select></label><button class="tombol">Tampilkan siswa</button></form>
<?php if ($asal && !$siswa): ?><p class="kartu kosong">Tidak ada siswa aktif di kelas ini.</p><?php endif ?>
<?php if ($siswa): $ubah = bisa('kenaikan', true); ?>
<form method="post" action="<?= e(url('kenaikan', 'proses')) ?>" class="susun" data-konfirmasi="Proses siswa yang dicentang?">
<?= csrf() ?><input type="hidden" name="asal" value="<?= $asal ?>">
<div class="kartu tanpa-tepi gulir"><table><thead><tr><th><input type="checkbox" data-semua="siswa[]" checked aria-label="Pilih semua siswa"></th><th>NIS</th><th>Nama</th><th>L/P</th></tr></thead><tbody>
<?php foreach ($siswa as $s): ?><tr><td><input type="checkbox" name="siswa[]" value="<?= $s['id'] ?>" checked aria-label="<?= e($s['nama']) ?>"></td><td><?= e($s['nis']) ?></td><td><?= e($s['nama']) ?></td><td><?= e($s['jk']) ?></td></tr><?php endforeach ?>
</tbody></table></div>
<?php if ($ubah): ?>
<div class="kartu"><div class="kisi">
    <label class="isian"><span>Tujuan</span><select name="tujuan" required data-tampil><option value="">- pilih -</option><option value="lulus">Lulus</option><?php foreach ($kelas as $i => $n): if ($i !== $asal): ?><option value="<?= $i ?>">Kelas <?= e($n) ?></option><?php endif; endforeach ?></select><small>Siswa yang tinggal kelas cukup tidak dicentang.</small></label>
    <label class="isian" data-bila="!lulus"><span>Untuk tahun ajaran</span><select name="ta"><?= opsi($ta, '', '- pilih -') ?></select></label>
    <label class="isian" data-bila="lulus"><span>Tanggal kelulusan</span><input type="date" name="tanggal" value="<?= date('Y-m-d') ?>"></label>
</div><button class="tombol utama">Proses</button></div>
<?php endif ?>
</form>
<?php endif ?>
