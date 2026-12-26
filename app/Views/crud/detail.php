<div class="judul">
    <h1><?= e($judul) ?></h1>
    <div class="aksi">
        <a class="tombol" href="<?= e(url($p)) ?>">Kembali ke daftar</a>
        <button type="button" class="tombol" data-cetak>Cetak</button>
        <?php if ($bisaUbah): ?><a class="tombol utama" href="<?= e(url($p, 'form', ['id' => $d['id']])) ?>">Ubah</a><?php endif ?>
    </div>
</div>
<div class="kartu">
<?php if (!empty($d['foto'])): ?><img class="foto" src="<?= e(url($p, 'berkas', ['id' => $d['id'], 'kolom' => 'foto'])) ?>" alt="Foto <?= e($judul) ?>"><?php endif ?>
<dl class="rincian">
<?php if (isset($d['no_agenda'])): ?><dt>Nomor agenda</dt><dd><?= e($d['no_agenda']) ?> / <?= e($d['tahun']) ?></dd><dt>Status</dt><dd><?= lencana($d['status']) ?></dd><?php endif ?>
<?php foreach ($r['isian'] as $k => $f):
    if (is_string($f)): ?><h2><?= e($f) ?></h2><?php continue; endif;
    $f = $isian[$k]; $v = $d[$k];
    if ($k === 'foto') { continue; } ?>
    <dt><?= e($f['label']) ?></dt>
    <dd><?php if ($v === null || $v === '') { echo '<span class="redup">-</span>'; }
        elseif ($k === 'status') { echo lencana($v); }
        elseif ($f['tipe'] === 'tanggal') { echo e(tgl($v)); }
        elseif ($f['tipe'] === 'berkas') { echo '<a href="' . e(url($p, 'berkas', ['id' => $d['id'], 'kolom' => $k])) . '" target="_blank" rel="noopener">Buka berkas</a>'; }
        elseif ($opsi[$k]) { echo e($opsi[$k][$v] ?? $v); }
        else { echo nl2br(e($v)); } ?></dd>
<?php endforeach ?>
</dl>
</div>
<?= $tambahan ?>
