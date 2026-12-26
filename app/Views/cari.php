<?php /** Kotak pencarian pilihan. Butuh $nama, $opsi, $terpilih, $wajib. */ ?>
<input list="daftar-<?= e($nama) ?>" data-cari="<?= e($nama) ?>" value="<?= e($opsi[$terpilih ?? ''] ?? '') ?>" placeholder="Ketik untuk mencari" autocomplete="off"<?= $wajib ? ' required' : '' ?>>
<input type="hidden" name="<?= e($nama) ?>" value="<?= e($terpilih) ?>">
<datalist id="daftar-<?= e($nama) ?>"><?php foreach ($opsi as $id => $n): ?><option data-id="<?= e($id) ?>" value="<?= e($n) ?>"></option><?php endforeach ?></datalist>
