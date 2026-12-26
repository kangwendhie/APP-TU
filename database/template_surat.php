<?php
// [nama, subjek, kode klasifikasi, judul, isi]
$kepala = "Yang bertanda tangan di bawah ini:\n\nNama : {{kepala_sekolah}}\nNIP : {{nip_kepala}}\nJabatan : Kepala {{sekolah}}\n\n";
$siswa = "Nama : {{nama}}\nNIS / NISN : {{nis}} / {{nisn}}\nTempat, tanggal lahir : {{ttl}}\nJenis kelamin : {{jk}}\nKelas : {{kelas}}\nNama orang tua/wali : {{orang_tua}}\nAlamat : {{alamat}}\n\n";
$pegawai = "Nama : {{nama}}\nNIP : {{nip}}\nJabatan : {{jabatan}}\n\n";
$tutup = "Demikian surat ini dibuat dengan sebenarnya agar dapat dipergunakan sebagaimana mestinya.";
return [
    ['Surat Keterangan Siswa Aktif', 'siswa', '422', 'SURAT KETERANGAN SISWA AKTIF',
        $kepala . "menerangkan bahwa:\n\n" . $siswa . "adalah benar siswa aktif {{sekolah}} pada tahun pelajaran {{tahun_ajaran}}. Surat keterangan ini diberikan untuk keperluan {{keperluan}}.\n\n" . $tutup],
    ['Surat Keterangan Pindah Sekolah', 'siswa', '422', 'SURAT KETERANGAN PINDAH SEKOLAH',
        $kepala . "menerangkan bahwa:\n\n" . $siswa . "telah mengajukan permohonan pindah dari {{sekolah}} dengan alasan/tujuan {{keperluan}}, dan permohonan tersebut telah kami setujui.\n\n" . $tutup],
    ['Surat Keterangan Kelakuan Baik', 'siswa', '422', 'SURAT KETERANGAN KELAKUAN BAIK',
        $kepala . "menerangkan bahwa:\n\n" . $siswa . "selama menjadi siswa {{sekolah}} berkelakuan baik dan tidak pernah terlibat pelanggaran berat tata tertib sekolah. Surat ini diberikan untuk keperluan {{keperluan}}.\n\n" . $tutup],
    ['Surat Keterangan Lulus', 'siswa', '422', 'SURAT KETERANGAN LULUS',
        $kepala . "menerangkan bahwa:\n\n" . $siswa . "telah menyelesaikan seluruh program pembelajaran dan dinyatakan LULUS dari {{sekolah}}. Surat ini diberikan untuk keperluan {{keperluan}} dan berlaku sampai ijazah diterbitkan.\n\n" . $tutup],
    ['Surat Panggilan Orang Tua', 'siswa', '005', 'SURAT PANGGILAN ORANG TUA/WALI',
        "Kepada Yth.\nBapak/Ibu {{orang_tua}}\nOrang tua/wali dari {{nama}} (kelas {{kelas}})\ndi tempat\n\nDengan hormat,\n\nMengharap kehadiran Bapak/Ibu di {{sekolah}} pada:\n\n{{keperluan}}\n\nMengingat pentingnya hal tersebut, kami mohon Bapak/Ibu hadir tepat waktu. Atas perhatian dan kerja samanya kami ucapkan terima kasih."],
    ['Surat Tugas', 'pegawai', '800', 'SURAT TUGAS',
        $kepala . "memberikan tugas kepada:\n\n" . $pegawai . "untuk melaksanakan {{keperluan}}.\n\nDemikian surat tugas ini dibuat untuk dilaksanakan dengan penuh tanggung jawab."],
    ['Surat Keterangan Aktif Mengajar/Bekerja', 'pegawai', '800', 'SURAT KETERANGAN AKTIF BEKERJA',
        $kepala . "menerangkan bahwa:\n\n" . $pegawai . "adalah benar pegawai aktif di {{sekolah}} sejak {{tmt}}. Surat ini diberikan untuk keperluan {{keperluan}}.\n\n" . $tutup],
    ['Surat Undangan', 'umum', '005', 'SURAT UNDANGAN',
        "Kepada Yth.\n{{tujuan}}\ndi tempat\n\nDengan hormat,\n\nKami mengundang Bapak/Ibu untuk hadir pada:\n\n{{keperluan}}\n\nAtas perhatian dan kehadiran Bapak/Ibu, kami ucapkan terima kasih."],
];
