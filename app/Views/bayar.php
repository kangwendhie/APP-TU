<?php use App\Controllers\TagihanController as T; use App\Controllers\BayarController as B; $ubah = bisa('bayar', true); ?>
<div class="judul"><h1>Pembayaran siswa</h1></div>
<form class="saring" method="get"><input type="hidden" name="p" value="bayar">
<label class="isian lebar"><span>Siswa (nama atau NIS)</span><?php (static function ($nama, $opsi, $terpilih, $wajib) { require __DIR__ . '/cari.php'; })('siswa', $pilihan, $s['id'] ?? '', true) ?></label><button class="tombol">Buka</button></form>
<?php if ($s): $buka = array_filter($tagihan, static fn ($g) => T::sisa($g) > 0); ?>
<p><strong><?= e($s['nama']) ?></strong>, <?= e($s['nis']) ?><?= $s['kelas'] ? ', kelas ' . e($s['kelas']) : '' ?> <?= lencana($s['status']) ?>. Total sisa tagihan: <strong><?= rupiah(array_sum(array_map(T::sisa(...), $buka))) ?></strong></p>
<form method="post" action="<?= e(url('bayar', 'simpan')) ?>" class="susun" id="form-bayar"><?= csrf() ?><input type="hidden" name="siswa" value="<?= $s['id'] ?>">
<?php if ($ubah && $buka): // tombol bawaan untuk tombol Enter, agar tidak mengenai "Hapus" pertama ?><button class="khusus-pembaca" tabindex="-1" aria-hidden="true">Simpan</button><?php endif ?>
<div class="kartu tanpa-tepi gulir"><table><thead><tr><?= $ubah ? '<th><span class="khusus-pembaca">Pilih</span></th>' : '' ?><th>Tagihan</th><th>Jatuh tempo</th><th class="kanan">Tagihan</th><th class="kanan">Sisa</th><th>Status</th><?= $ubah ? '<th>Dibayar sekarang</th><th></th>' : '' ?></tr></thead><tbody>
<?php foreach ($tagihan as $g): $sisa = T::sisa($g); $n = $g['jenis'] . ($g['periode'] === '-' ? '' : ' ' . periode_label($g['periode'])); ?>
<tr><?php if ($ubah): ?><td><?php if ($sisa > 0): ?><input type="checkbox" name="pilih[]" value="<?= $g['id'] ?>" aria-label="Bayar <?= e($n) ?>"><?php endif ?></td><?php endif ?>
<td><?= e($n) ?><small class="redup blok"><?= e($g['tahun']) ?><?= $g['potongan'] ? ', potongan ' . rupiah($g['potongan']) . ($g['ket_potongan'] ? ' (' . e($g['ket_potongan']) . ')' : '') : '' ?></small></td>
<td class="rapat"><?= e(tgl($g['jatuh_tempo'], true)) ?></td><td class="kanan"><?= rupiah((int) $g['nominal'] - (int) $g['potongan']) ?></td><td class="kanan"><?= rupiah($sisa) ?></td><td><?= lencana(T::status($g)) ?></td>
<?php if ($ubah): ?><td><?php if ($sisa > 0): ?><input class="uang" name="jumlah[<?= $g['id'] ?>]" data-uang data-bayar inputmode="numeric" value="<?= number_format($sisa, 0, ',', '.') ?>" aria-label="Jumlah bayar <?= e($n) ?>"><?php endif ?></td>
<td class="kanan rapat"><a class="tombol kecil" href="<?= e(url('tagihan', 'potongan', ['id' => $g['id']])) ?>">Potongan</a>
<?php if (!(int) $g['dibayar']): ?><button class="tombol kecil bahaya" formnovalidate formaction="<?= e(url('tagihan', 'hapus', ['id' => $g['id']])) ?>" data-konfirmasi="Hapus tagihan <?= e($n) ?>?">Hapus</button><?php endif ?></td><?php endif ?></tr>
<?php endforeach ?>
<?php if (!$tagihan): ?><tr><td colspan="8" class="kosong">Siswa ini belum memiliki tagihan.</td></tr><?php endif ?></tbody></table></div>
<?php if ($ubah && $buka): ?><div class="kartu"><div class="kisi">
<label class="isian"><span>Tanggal bayar</span><input type="date" name="tanggal" value="<?= date('Y-m-d') ?>" max="<?= date('Y-m-d') ?>" required></label>
<label class="isian"><span>Metode</span><select name="metode"><?= opsi(B::METODE, 'Tunai') ?></select></label>
<label class="isian"><span>Catatan</span><input name="catatan" maxlength="150"></label></div>
<div class="aksi"><button class="tombol utama">Simpan pembayaran</button><span aria-live="polite">Total: <strong id="total-bayar">Rp 0</strong></span></div></div><?php endif ?>
</form>
<?php endif ?>
<h2><?= $s ? 'Riwayat kuitansi' : 'Kuitansi terbaru' ?></h2>
<div class="kartu tanpa-tepi gulir"><table><thead><tr><th>Nomor</th><th>Tanggal</th><?= $s ? '' : '<th>Siswa</th>' ?><th>Metode</th><th class="kanan">Total</th><th>Status</th></tr></thead><tbody>
<?php foreach ($riwayat as $b): ?><tr><td><a href="<?= e(url('bayar', 'kuitansi', ['id' => $b['id']])) ?>"><?= e($b['no_kuitansi']) ?></a></td><td class="rapat"><?= e(tgl($b['tanggal'], true)) ?></td><?= $s ? '' : '<td>' . e($b['nama']) . '</td>' ?><td><?= e(B::METODE[$b['metode']]) ?></td><td class="kanan"><?= rupiah($b['total']) ?></td><td><?= lencana($b['batal'] ? 'Batal' : 'Sah') ?></td></tr><?php endforeach ?>
<?php if (!$riwayat): ?><tr><td colspan="6" class="kosong">Belum ada pembayaran.</td></tr><?php endif ?></tbody></table></div>
