<div class="judul"><h1>Dasbor</h1><p class="redup"><?= e(tgl(date('Y-m-d'))) ?></p></div>
<div class="ubin">
<?php foreach ($ubin as [$label, $nilai, $ket, $tautan]): ?>
    <a class="kartu" href="<?= e($tautan) ?>"><span><?= e($label) ?></span><strong><?= e($nilai) ?></strong><small><?= e($ket) ?></small></a>
<?php endforeach ?>
</div>
<?php if ($grafik):
    $maks = max(1, ...array_map(static fn ($g) => max($g), array_values($grafik)));
    $pangkat = 10 ** (strlen((string) $maks) - 1);
    $atas = $maks; // dibulatkan ke 1/2/5 x 10^n agar label sumbu bulat
    foreach ([1, 2, 5, 10] as $x) { if ($x * $pangkat >= $maks) { $atas = $x * $pangkat; break; } }
    $ringkas = static fn (int|float $n) => $n >= 1e9 ? rtrim(rtrim(number_format($n / 1e9, 1, ',', '.'), '0'), ',') . ' M' : ($n >= 1e6 ? rtrim(rtrim(number_format($n / 1e6, 1, ',', '.'), '0'), ',') . ' jt' : ($n >= 1e3 ? rtrim(rtrim(number_format($n / 1e3, 1, ',', '.'), '0'), ',') . ' rb' : (string) $n));
    $kolom = static function (float $x, int $n) use ($atas): string {
        $t = round(180 * $n / $atas, 1);
        if ($t <= 0) { return ''; }
        $r = min(4, $t); $y = 190 - $t;
        return "M$x,190V" . ($y + $r) . "q0,-$r $r,-{$r}h" . (22 - 2 * $r) . "q$r,0 $r,{$r}V190Z";
    }; ?>
<section class="kartu">
    <h2>Arus kas 6 bulan terakhir</h2>
    <div class="legenda"><span><i class="masuk"></i>Masuk</span><span><i class="keluar"></i>Keluar</span></div>
    <?php if (max(array_map('max', array_values($grafik))) === 0): ?><p class="kosong">Belum ada transaksi kas.</p><?php else: ?>
    <div class="grafik" data-grafik>
        <svg viewBox="0 0 640 220" role="img" aria-label="Diagram batang kas masuk dan keluar per bulan. Angka lengkap ada di tabel di bawahnya.">
            <?php for ($i = 0; $i <= 2; $i++): $y = 190 - 90 * $i; ?>
            <line x1="56" x2="636" y1="<?= $y ?>" y2="<?= $y ?>" class="garis"/><text x="50" y="<?= $y + 4 ?>" text-anchor="end"><?= e($ringkas($atas * $i / 2)) ?></text>
            <?php endfor ?>
            <?php $i = 0; foreach ($grafik as $b => $g): $x = 56 + 96.6 * $i++; $tip = periode_label($b) . "\nMasuk: " . rupiah($g['masuk']) . "\nKeluar: " . rupiah($g['keluar']); ?>
            <g tabindex="0" data-tip="<?= e($tip) ?>"><rect x="<?= $x ?>" y="0" width="96.6" height="212" class="sasaran"/>
                <path class="masuk" d="<?= $kolom($x + 25.3, $g['masuk']) ?>"/><path class="keluar" d="<?= $kolom($x + 49.3, $g['keluar']) ?>"/>
                <text x="<?= $x + 48.3 ?>" y="210" text-anchor="middle"><?= e(mb_substr(BULAN[(int) substr($b, 5)], 0, 3)) ?></text></g>
            <?php endforeach ?>
        </svg>
        <div class="tip" hidden></div>
    </div>
    <details><summary>Lihat angka dalam tabel</summary>
    <table><thead><tr><th>Bulan</th><th class="kanan">Masuk</th><th class="kanan">Keluar</th></tr></thead><tbody>
    <?php foreach ($grafik as $b => $g): ?><tr><td><?= e(periode_label($b)) ?></td><td class="kanan"><?= rupiah($g['masuk']) ?></td><td class="kanan"><?= rupiah($g['keluar']) ?></td></tr><?php endforeach ?>
    </tbody></table></details>
    <?php endif ?>
</section>
<?php endif ?>
<div class="dua">
<?php if ($surat !== null): ?>
<section class="kartu"><h2>Surat masuk belum selesai</h2>
    <?php if (!$surat): ?><p class="redup">Semua surat masuk sudah ditindaklanjuti.</p><?php endif ?>
    <ul class="daftar"><?php foreach ($surat as $s): ?><li><a href="<?= e(url('surat_masuk', 'detail', ['id' => $s['id']])) ?>"><?= e($s['perihal']) ?></a> <?= lencana($s['status']) ?><small><?= e($s['pengirim']) ?>, diterima <?= e(tgl($s['tanggal_terima'])) ?></small></li><?php endforeach ?></ul>
</section>
<?php endif ?>
<section class="kartu"><h2>Agenda terdekat</h2>
    <?php if (!$agenda): ?><p class="redup">Belum ada agenda.</p><?php endif ?>
    <ul class="daftar"><?php foreach ($agenda as $s): ?><li><?= e($s['judul']) ?><small><?= e(tgl($s['mulai'])) ?><?= $s['selesai'] !== $s['mulai'] ? ' s.d. ' . e(tgl($s['selesai'])) : '' ?><?= $s['tempat'] ? ', ' . e($s['tempat']) : '' ?></small></li><?php endforeach ?></ul>
</section>
<?php if ($atk): ?>
<section class="kartu"><h2>ATK perlu diisi ulang</h2>
    <ul class="daftar"><?php foreach ($atk as $s): ?><li><?= e($s['nama']) ?><small>Sisa <?= (int) $s['stok'] ?> <?= e($s['satuan']) ?>, minimum <?= (int) $s['stok_minimum'] ?></small></li><?php endforeach ?></ul>
</section>
<?php endif ?>
<?php if ($terlambat): ?>
<section class="kartu"><h2>Barang terlambat kembali</h2>
    <ul class="daftar"><?php foreach ($terlambat as $s): ?><li><?= e($s['nama']) ?><small><?= e($s['peminjam']) ?>, batas <?= e(tgl($s['batas_kembali'])) ?></small></li><?php endforeach ?></ul>
</section>
<?php endif ?>
</div>
