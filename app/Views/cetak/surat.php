<h1 class="judul-surat"><?= e($s['perihal']) ?></h1><p class="nomor">Nomor: <?= e($s['nomor']) ?></p>
<?php
// Paragraf dipisah baris kosong; baris berurutan "Label : isi" menjadi tabel sejajar.
foreach (preg_split('/\R{2,}/', trim($s['isi'])) as $par) {
    $tabel = false;
    $teks = [];
    $tutup = static function () use (&$teks): void {
        if ($teks) { echo '<p>' . implode('<br>', $teks) . '</p>'; $teks = []; }
    };
    foreach (preg_split('/\R/', $par) as $b) {
        if (preg_match('/^\s*([^:]{1,40}?)\s+:\s+(.*)$/u', $b, $m)) {
            $tutup();
            if (!$tabel) { echo '<table class="data-surat">'; $tabel = true; }
            echo '<tr><td>' . e($m[1]) . '</td><td>:</td><td>' . e($m[2]) . '</td></tr>';
        } else {
            if ($tabel) { echo '</table>'; $tabel = false; }
            $teks[] = e($b);
        }
    }
    if ($tabel) { echo '</table>'; }
    $tutup();
}
?>
<div class="ttd"><div></div><div><?= e(implode(', ', array_filter([setelan('kota'), tgl($s['tanggal'])]))) ?><br>Kepala Sekolah,<div class="ruang"></div><strong><?= e(setelan('kepala_sekolah', '........................')) ?></strong><br>NIP <?= e(setelan('nip_kepala', '-')) ?></div></div>
