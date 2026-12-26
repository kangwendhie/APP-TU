<?php
use App\Core\DB;

$sifat = ['Biasa' => 'Biasa', 'Penting' => 'Penting', 'Segera' => 'Segera', 'Rahasia' => 'Rahasia'];
return [
    'tabel' => 'surat_masuk', 'satuan' => 'surat', 'detail' => true,
    'urut' => 't.tahun DESC, t.no_agenda DESC', 'cari' => ['t.no_surat', 't.pengirim', 't.perihal'],
    'kolom' => ['no_agenda' => 'Agenda', 'tanggal_terima' => ['Diterima', 'tgl'], 'no_surat' => 'Nomor Surat', 'pengirim' => 'Pengirim', 'perihal' => 'Perihal', 'sifat' => 'Sifat', 'status' => ['Status', 'lencana']],
    'saring' => [
        'status' => ['Status', 't.status', ['Baru' => 'Baru', 'Didisposisi' => 'Didisposisi', 'Selesai' => 'Selesai']],
        'sifat' => ['Sifat', 't.sifat', $sifat],
    ],
    'rentang' => 't.tanggal_terima',
    'isian' => [
        'tanggal_terima' => ['label' => 'Tanggal diterima', 'tipe' => 'tanggal', 'wajib' => true, 'bawaan' => date('Y-m-d')],
        'no_surat' => ['label' => 'Nomor surat', 'wajib' => true, 'maks' => 80],
        'tanggal_surat' => ['label' => 'Tanggal surat', 'tipe' => 'tanggal', 'wajib' => true],
        'pengirim' => ['label' => 'Pengirim / instansi', 'wajib' => true, 'maks' => 150],
        'perihal' => ['label' => 'Perihal', 'wajib' => true, 'maks' => 255],
        'sifat' => ['label' => 'Sifat', 'tipe' => 'pilih', 'wajib' => true, 'bawaan' => 'Biasa', 'pilihan' => $sifat],
        'klasifikasi_id' => ['label' => 'Klasifikasi', 'tipe' => 'pilih', 'pilihan' => fn () => App\Controllers\SuratKeluarController::klasifikasi()],
        'berkas' => ['label' => 'Pindaian surat', 'tipe' => 'berkas'],
    ],
    'sebelum' => function (array $d, ?array $lama): array {
        if (!$lama) {
            $d['tahun'] = (int) substr($d['tanggal_terima'], 0, 4);
            $d['no_agenda'] = DB::nomorBerikut('surat_masuk:' . $d['tahun']);
            $d['status'] = 'Baru';
        }
        return $d;
    },
];
