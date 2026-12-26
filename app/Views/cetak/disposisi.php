<h1 class="judul-surat">LEMBAR DISPOSISI</h1>
<table class="kotak"><tbody>
<tr><th>Nomor agenda</th><td><?= e($s['no_agenda']) ?> / <?= e($s['tahun']) ?></td><th>Diterima</th><td><?= e(tgl($s['tanggal_terima'])) ?></td></tr>
<tr><th>Nomor surat</th><td><?= e($s['no_surat']) ?></td><th>Tanggal surat</th><td><?= e(tgl($s['tanggal_surat'])) ?></td></tr>
<tr><th>Pengirim</th><td><?= e($s['pengirim']) ?></td><th>Sifat</th><td><?= e($s['sifat']) ?></td></tr>
<tr><th>Perihal</th><td colspan="3"><?= e($s['perihal']) ?></td></tr></tbody></table>
<table class="kotak"><thead><tr><th>Diteruskan kepada</th><th>Instruksi</th><th>Batas waktu</th><th>Paraf</th></tr></thead><tbody>
<?php foreach ($disposisi as $d): ?><tr class="tinggi"><td><?= e($d['pegawai']) ?></td><td><?= e($d['instruksi']) ?></td><td><?= e(tgl($d['batas_waktu'])) ?></td><td></td></tr><?php endforeach ?>
<?php for ($i = count($disposisi); $i < 4; $i++): ?><tr class="tinggi"><td></td><td></td><td></td><td></td></tr><?php endfor ?></tbody></table>
