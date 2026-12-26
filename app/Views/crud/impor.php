<div class="judul"><h1><?= e($judul) ?></h1></div>
<?php if ($salah): ?>
<div class="flash gagal" role="alert"><strong>Tidak ada data yang diimpor.</strong> Perbaiki lalu unggah ulang:
<ul><?php foreach (array_slice($salah, 0, 30) as $s): ?><li><?= e($s) ?></li><?php endforeach ?></ul>
<?php if (count($salah) > 30): ?>dan <?= count($salah) - 30 ?> kesalahan lain.<?php endif ?></div>
<?php endif ?>
<form method="post" action="<?= e(url($p, 'proses_impor')) ?>" enctype="multipart/form-data" class="kartu susun">
    <?= csrf() ?>
    <ol>
        <li>Unduh <a href="<?= e(url($p, 'contoh_impor')) ?>">contoh CSV</a> dan buka di Excel atau LibreOffice.</li>
        <li>Isi satu data per baris. Tanggal ditulis 31/12/2010 atau 2010-12-31.</li>
        <li>Simpan sebagai CSV UTF-8, lalu unggah di sini.</li>
    </ol>
    <label class="isian"><span>Berkas CSV</span><input type="file" name="csv" accept=".csv,text/csv" required></label>
    <div class="aksi"><button class="tombol utama">Impor</button><a class="tombol" href="<?= e(url($p)) ?>">Batal</a></div>
</form>
<div class="kartu tanpa-tepi gulir"><table><thead><tr><th>Kolom</th><th>Ketentuan</th></tr></thead><tbody>
<?php foreach ($kolom as $k => $f): $o = $f['pilihan'] ?? []; ?>
<tr><td><?= e($f['label']) ?></td><td><?= !empty($f['wajib']) && !isset($f['bawaan']) ? 'Wajib. ' : '' ?><?= !empty($f['unik']) ? 'Tidak boleh sama. ' : '' ?><?= is_array($o) && $o ? 'Pilihan: ' . e(implode(', ', $o)) . '. ' : ($o ? 'Nama harus sudah terdaftar di aplikasi. ' : '') ?><?= isset($f['bawaan']) ? 'Bila kosong diisi ' . e($f['bawaan']) . '.' : '' ?></td></tr>
<?php endforeach ?></tbody></table></div>
