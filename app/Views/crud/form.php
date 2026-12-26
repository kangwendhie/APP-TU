<div class="judul"><h1><?= e($judul) ?></h1></div>
<form method="post" action="<?= e(url($p, 'simpan')) ?>" enctype="multipart/form-data" class="kartu susun">
<?= csrf() ?><input type="hidden" name="id" value="<?= (int) $id ?>">
<?php if ($salah): ?><div class="flash gagal" role="alert">Belum tersimpan. Periksa <?= count($salah) ?> isian yang ditandai.</div><?php endif ?>
<div class="kisi">
<?php foreach ($r['isian'] as $k => $f):
    if (is_string($f)): ?><h2 class="penuh"><?= e($f) ?></h2><?php continue; endif;
    $f = $isian[$k];
    $v = is_array($nilai[$k] ?? '') ? '' : (string) ($nilai[$k] ?? '');
    $wajib = !empty($f['wajib']);
    $kunci = $id && !empty($f['sekali']);
    $attr = ' name="' . e($k) . '"' . ($wajib ? ' required' : '') . (isset($salah[$k]) ? ' aria-invalid="true"' : '') . ($kunci ? ' disabled' : '') . (isset($f['contoh']) ? ' placeholder="Contoh: ' . e($f['contoh']) . '"' : '');
    $maks = ' maxlength="' . ($f['maks'] ?? 2000) . '"'; ?>
    <label class="isian<?= $f['tipe'] === 'teks' ? ' penuh' : '' ?>">
        <span><?= e($f['label']) ?><?= $wajib ? ' <b aria-hidden="true">*</b>' : '' ?></span>
        <?php switch ($f['tipe']):
            case 'teks': ?><textarea<?= $attr . $maks ?> rows="<?= $f['baris'] ?? 3 ?>"><?= e($v) ?></textarea><?php break;
            case 'pilih': ?><select<?= $attr ?>><?= opsi($opsi[$k], $v, $wajib && $v !== '' ? null : '- pilih -') ?></select><?php break;
            case 'cari': (static function ($nama, $opsi, $terpilih, $wajib) { require __DIR__ . '/../cari.php'; })($k, $opsi[$k], $v, $wajib); break;
            case 'tanggal': ?><input type="date"<?= $attr ?> value="<?= e($v) ?>"><?php break;
            case 'jam': ?><input type="time"<?= $attr ?> value="<?= e($v) ?>"><?php break;
            case 'angka': ?><input type="number" step="1"<?= $attr ?> min="<?= $f['min'] ?? 0 ?>"<?= isset($f['maksimum']) ? " max=\"$f[maksimum]\"" : '' ?> value="<?= e($v) ?>"><?php break;
            case 'uang': ?><input inputmode="numeric" data-uang<?= $attr ?> value="<?= e(angka($v) !== null ? number_format(angka($v), 0, ',', '.') : $v) ?>"><?php break;
            case 'sandi': ?><input type="password" autocomplete="new-password"<?= $attr ?>><?php break;
            case 'berkas': ?><input type="file"<?= $attr ?> accept=".<?= implode(',.', $f['jenis'] ?? ['pdf', 'jpg', 'jpeg', 'png', 'docx', 'xlsx']) ?>">
                <small>Maksimal 5 MB.</small><?php break;
            case 'email': ?><input type="email"<?= $attr . $maks ?> value="<?= e($v) ?>"><?php break;
            default: ?><input<?= $attr . $maks ?> value="<?= e($v) ?>"<?= isset($f['saran']) ? " list=\"saran-$k\"" : '' ?>><?php
                if (isset($f['saran'])): ?><datalist id="saran-<?= e($k) ?>"><?php foreach ($f['saran'] as $s): ?><option value="<?= e($s) ?>"></option><?php endforeach ?></datalist><?php endif;
        endswitch ?>
        <?php if (isset($salah[$k])): ?><small class="salah"><?= e($salah[$k]) ?></small><?php endif ?>
        <?php if (isset($f['bantuan'])): ?><small><?= e($f['bantuan']) ?></small><?php endif ?>
    </label>
    <?php if ($f['tipe'] === 'berkas' && $id && $v): ?><label class="centang"><input type="checkbox" name="hapus_<?= e($k) ?>" value="1"> Hapus berkas <?= e(mb_strtolower($f['label'])) ?> yang tersimpan</label><?php endif ?>
<?php endforeach ?>
</div>
<div class="aksi"><button class="tombol utama">Simpan</button><a class="tombol" href="<?= e($id && !empty($r['detail']) ? url($p, 'detail', ['id' => $id]) : url($p)) ?>">Batal</a></div>
</form>
