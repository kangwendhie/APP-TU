<div class="judul"><h1>Cadangan data</h1></div>
<div class="kartu susun sempit"><p>Unduh salinan lengkap database, lalu simpan di luar komputer server. Lakukan paling tidak seminggu sekali.</p>
<p><?= $sqlite ? 'Untuk memulihkan, ganti berkas storage/database.sqlite dengan salinan ini.' : 'Untuk memulihkan, impor berkas .sql ini lewat phpMyAdmin. Isi tabel yang ada akan digantikan.' ?></p>
<p>Berkas unggahan (pindaian surat, arsip, foto) tidak termasuk. Salin folder <code>storage/uploads</code> secara terpisah.</p>
<?= tombol_post(url('cadangan', 'unduh'), 'Unduh cadangan', 'tombol utama') ?></div>
