<div class="judul"><h1>Log aktivitas</h1></div>
<form class="saring" method="get"><input type="hidden" name="p" value="log"><label class="isian"><span>Tanggal</span><input type="date" name="tanggal" value="<?= e($tgl) ?>"></label><button class="tombol">Tampilkan</button></form>
<div class="kartu tanpa-tepi gulir"><table><thead><tr><th>Waktu</th><th>Pengguna</th><th>Aksi</th><th>Keterangan</th><th>IP</th></tr></thead><tbody>
<?php foreach ($baris as $b): ?><tr><td><?= e(substr($b['waktu'], 11)) ?></td><td><?= e($b['nama_user']) ?></td><td><?= e($b['aksi']) ?></td><td><?= e($b['keterangan']) ?></td><td><?= e($b['ip']) ?></td></tr><?php endforeach ?>
<?php if (!$baris): ?><tr><td colspan="5" class="kosong">Tidak ada aktivitas pada tanggal ini.</td></tr><?php endif ?></tbody></table></div>
<?php if (count($baris) === 500): ?><p class="redup">Hanya 500 aktivitas terakhir yang ditampilkan.</p><?php endif ?>
