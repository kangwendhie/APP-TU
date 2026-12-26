<?php foreach ($_SESSION['flash'] ?? [] as [$jenis, $pesan]): ?>
<div class="flash <?= e($jenis) ?>" role="<?= $jenis === 'ok' ? 'status' : 'alert' ?>"><?= e($pesan) ?></div>
<?php endforeach; unset($_SESSION['flash']); ?>
