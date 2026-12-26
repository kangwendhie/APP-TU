# Aplikasi Tata Usaha Sekolah

Aplikasi web untuk administrasi tata usaha sekolah. Dibuat dengan PHP murni (8.1 atau lebih baru) tanpa framework dan tanpa pustaka luar, sehingga bisa berjalan di XAMPP, hosting biasa, atau server lokal sekolah tanpa internet.

## Modul

| Kelompok | Isi |
|---|---|
| Kesiswaan | Data siswa, kelas, kenaikan dan kelulusan, absensi dan rekap, tahun ajaran, impor/ekspor CSV |
| Kepegawaian | Guru dan pegawai, absensi, cuti dan izin |
| Persuratan | Surat masuk, disposisi, surat keluar bernomor otomatis, surat dari template siap cetak, arsip dokumen |
| Keuangan | Jenis pembayaran, tagihan massal, pembayaran dan kuitansi, potongan, buku kas, laporan kas/penerimaan/tunggakan |
| Sarana prasarana | Inventaris, ruangan, peminjaman, persediaan ATK |
| Umum | Buku tamu, agenda kegiatan |
| Sistem | Profil sekolah dan kop surat, pengguna, log aktivitas, cadangan database |

## Pemasangan

### Mencoba cepat

```bash
php -S localhost:8000 -t public
```

Buka http://localhost:8000 dan isi formulir pemasangan. Tanpa konfigurasi apa pun data disimpan di SQLite (`storage/database.sqlite`).

### XAMPP atau hosting dengan MySQL/MariaDB

1. Salin folder ini ke `htdocs/app-tu` (atau `public_html`).
2. Buat database kosong, misalnya `app_tu`, lewat phpMyAdmin.
3. Salin `config.example.php` menjadi `config.local.php`, lalu isi nama database, pengguna, dan kata sandinya.
4. Pastikan folder `storage` bisa ditulis oleh web server.
5. Buka http://localhost/app-tu. **Segera selesaikan formulir pemasangan**, karena pengisi pertama menjadi administrator.

Ekstensi PHP yang dibutuhkan: `pdo_mysql` atau `pdo_sqlite`, `mbstring`, `fileinfo`.

**Penting untuk server sungguhan:** arahkan document root ke folder `public/`. Bila tidak bisa, Apache harus mengizinkan `.htaccess` (`AllowOverride All`) agar database dan berkas unggahan tidak dapat diakses langsung. Di Nginx, document root wajib `public/`. Gunakan HTTPS bila diakses dari luar jaringan sekolah.

## Urutan pengisian awal

1. Profil Sekolah: kop, logo, nama kepala sekolah, dan format nomor surat.
2. Guru & Pegawai, lalu Kelas.
3. Data Siswa, bisa lewat Impor CSV.
4. Jenis Pembayaran, lalu buat Tagihan.
5. Pengguna untuk tiap petugas.

## Hak akses

| | Administrator | Staf TU | Bendahara | Kepala Sekolah |
|---|---|---|---|---|
| Kesiswaan | ubah | ubah | lihat | lihat |
| Kepegawaian | ubah | ubah | - | lihat |
| Persuratan | ubah | ubah | - | lihat |
| Disposisi | ubah | ubah | - | ubah |
| Keuangan | ubah | lihat | ubah | lihat |
| Sarana prasarana, Umum | ubah | ubah | lihat | lihat |
| Sistem | ubah | - | - | - |

Hak ini diatur di `app/Core/Auth.php`.

## Hal yang perlu diketahui

- Kuitansi tidak bisa dihapus, hanya dibatalkan. Pembatalan dicatat sebagai kas keluar pada hari itu.
- Cadangan database tidak memuat berkas unggahan. Salin juga folder `storage/uploads`.
- Lupa kata sandi administrator: `php bin/reset-sandi.php nama_pengguna`.

## Pengembangan

- `app/Resources/` berisi definisi tiap modul data (kolom, isian, aturan). Modul sederhana cukup ditambah di sini, di `app/modul.php`, dan di `database/skema.php`.
- `app/Controllers/` berisi modul dengan alur khusus. Hanya method beratribut `#[Aksi]` yang bisa dibuka lewat URL.

```bash
php tests/uji.php
```

Uji berjalan dengan database sementara. Untuk MySQL, sediakan database kosong khusus uji lalu setel `UJI_MYSQL="host|port|database|pengguna|sandi"`.
