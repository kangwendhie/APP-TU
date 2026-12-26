<?php $q = array_filter($_GET, static fn ($v, $k) => is_string($v) && !in_array($k, ['p', 'a', 'hal'], true), ARRAY_FILTER_USE_BOTH); ?>
<div class="judul">
    <h1><?= e($judul) ?></h1>
    <div class="aksi">
        <a class="tombol" href="<?= e(url($p, 'ekspor', $q)) ?>">Ekspor CSV</a>
        <?php if ($p === 'atk'): ?><a class="tombol" href="<?= e(url('atk_mutasi')) ?>">Keluar masuk</a><?php endif ?>
        <?php if ($bisaUbah): ?>
            <?php if (!empty($r['impor'])): ?><a class="tombol" href="<?= e(url($p, 'impor')) ?>">Impor CSV</a><?php endif ?>
            <?php foreach ($r['tombol_atas'] ?? [] as [$aksi, $label]): ?><a class="tombol" href="<?= e(url($p, $aksi)) ?>"><?= e($label) ?></a><?php endforeach ?>
            <a class="tombol utama" href="<?= e(url($p, 'form')) ?>">Tambah <?= e($r['satuan']) ?></a>
        <?php endif ?>
    </div>
</div>
<?php if (isset($r['catatan'])): ?><p class="redup"><?= e($r['catatan']) ?></p><?php endif ?>
<form class="saring" method="get">
    <input type="hidden" name="p" value="<?= e($p) ?>">
    <label class="isian"><span>Cari</span><input type="search" name="cari" value="<?= e($saring['cari']) ?>"></label>
    <?php foreach ($r['saring'] ?? [] as $k => $def): ?>
    <label class="isian"><span><?= e($def[0]) ?></span><select name="<?= e($k) ?>"><?= opsi(is_callable($def[2]) ? $def[2]() : $def[2], $saring[$k], 'Semua') ?></select></label>
    <?php endforeach ?>
    <?php if (isset($r['rentang'])): ?>
    <label class="isian"><span>Dari tanggal</span><input type="date" name="dari" value="<?= e($saring['dari']) ?>"></label>
    <label class="isian"><span>Sampai tanggal</span><input type="date" name="sampai" value="<?= e($saring['sampai']) ?>"></label>
    <?php endif ?>
    <button class="tombol">Terapkan</button>
</form>
<div class="kartu tanpa-tepi gulir">
<table>
    <thead><tr>
    <?php foreach ($r['kolom'] as $k): $k = (array) $k; ?><th<?= in_array($k[1] ?? '', ['angka', 'uang'], true) || isset($k[2]) ? ' class="kanan"' : '' ?>><?= e($k[0]) ?></th><?php endforeach ?>
    <th><span class="khusus-pembaca">Aksi</span></th></tr></thead>
    <tbody>
    <?php foreach ($baris as $b): $i = 0; ?>
    <tr>
        <?php foreach ($r['kolom'] as $k => $def): $def = (array) $def; $f = $def[1] ?? null;
            $v = match (true) {
                $f === 'tgl' => e(tgl($b[$k], true)),
                $f === 'uang' => $b[$k] === null ? '' : rupiah($b[$k]),
                $f === 'angka' => $b[$k] === null ? '' : number_format((int) $b[$k], 0, ',', '.'),
                $f === 'lencana' => lencana($b[$k]),
                $f instanceof Closure => $f($b),
                default => e($b[$k]),
            };
            $kelas = in_array($f, ['angka', 'uang'], true) || isset($def[2]) ? 'kanan' : ($f === 'tgl' ? 'rapat' : '');
            if ($k === 'nama' && !empty($r['detail']) || $k === 'no_surat') { $v = '<a href="' . e(url($p, 'detail', ['id' => $b['id']])) . '">' . $v . '</a>'; } ?>
        <td<?= $kelas ? " class=\"$kelas\"" : '' ?>><?= $v ?></td>
        <?php endforeach ?>
        <td class="kanan rapat">
            <?= isset($r['tombol_baris']) ? $r['tombol_baris']($b) : '' ?>
            <?php if (!empty($b['berkas'])): ?><a class="tombol kecil" href="<?= e(url($p, 'berkas', ['id' => $b['id']])) ?>" target="_blank" rel="noopener">Berkas</a><?php endif ?>
            <?php if ($bisaUbah && !(isset($r['terkunci']) && $r['terkunci']($b))): ?>
            <a class="tombol kecil" href="<?= e(url($p, 'form', ['id' => $b['id']])) ?>">Ubah</a>
            <?= tombol_post(url($p, 'hapus', ['id' => $b['id']]), 'Hapus', 'tombol kecil bahaya', 'Hapus data ini? Tindakan ini tidak bisa dibatalkan.') ?>
            <?php endif ?>
        </td>
    </tr>
    <?php endforeach ?>
    <?php if (!$baris): ?><tr><td class="kosong" colspan="<?= count($r['kolom']) + 1 ?>"><?= array_filter($saring) ? 'Tidak ada data yang cocok dengan saringan.' : 'Belum ada data ' . e($r['satuan']) . '.' ?></td></tr><?php endif ?>
    </tbody>
</table>
</div>
<div class="halaman">
    <span class="redup"><?= number_format($total, 0, ',', '.') ?> data</span>
    <?php if ($halaman > 1): ?>
    <nav aria-label="Halaman">
        <?php if ($hal > 1): ?><a class="tombol kecil" href="<?= e(url($p, 'index', $q + ['hal' => $hal - 1])) ?>">Sebelumnya</a><?php endif ?>
        <span>Halaman <?= $hal ?> dari <?= $halaman ?></span>
        <?php if ($hal < $halaman): ?><a class="tombol kecil" href="<?= e(url($p, 'index', $q + ['hal' => $hal + 1])) ?>">Berikutnya</a><?php endif ?>
    </nav>
    <?php endif ?>
</div>
