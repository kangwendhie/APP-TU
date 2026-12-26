<?php
use App\Core\DB;
use App\Core\Gagal;

$jenis = ['Cuti tahunan', 'Cuti sakit', 'Cuti melahirkan', 'Cuti alasan penting', 'Cuti besar', 'Izin'];
$status = ['Diajukan' => 'Diajukan', 'Disetujui' => 'Disetujui', 'Ditolak' => 'Ditolak'];
return [
    'tabel' => 'cuti', 'satuan' => 'cuti',
    'dari' => 'cuti t JOIN pegawai p ON p.id = t.pegawai_id', 'pilih' => 't.*, p.nama AS pegawai',
    'urut' => 't.mulai DESC, t.id DESC', 'cari' => ['p.nama', 't.alasan'],
    'kolom' => ['pegawai' => 'Pegawai', 'jenis' => 'Jenis', 'mulai' => ['Mulai', 'tgl'], 'selesai' => ['Selesai', 'tgl'],
        'lama' => ['Lama (hari)', fn ($r) => (string) ((new DateTime($r['mulai']))->diff(new DateTime($r['selesai']))->days + 1)],
        'alasan' => 'Alasan', 'status' => ['Status', 'lencana']],
    'saring' => ['status' => ['Status', 't.status', $status]],
    'isian' => [
        'pegawai_id' => ['label' => 'Pegawai', 'tipe' => 'pilih', 'wajib' => true, 'pilihan' => fn () => DB::pairs("SELECT id, nama FROM pegawai WHERE status = 'Aktif' ORDER BY nama")],
        'jenis' => ['label' => 'Jenis', 'tipe' => 'pilih', 'wajib' => true, 'pilihan' => array_combine($jenis, $jenis)],
        'mulai' => ['label' => 'Mulai', 'tipe' => 'tanggal', 'wajib' => true],
        'selesai' => ['label' => 'Selesai', 'tipe' => 'tanggal', 'wajib' => true],
        'alasan' => ['label' => 'Alasan', 'maks' => 255],
        'status' => ['label' => 'Status', 'tipe' => 'pilih', 'wajib' => true, 'bawaan' => 'Diajukan', 'pilihan' => $status, 'bantuan' => 'Cuti yang disetujui otomatis terisi di absensi pegawai.'],
    ],
    'periksa' => function (array $d): void {
        if ($d['selesai'] < $d['mulai']) {
            throw new Gagal('Tanggal selesai tidak boleh sebelum tanggal mulai.');
        }
    },
];
