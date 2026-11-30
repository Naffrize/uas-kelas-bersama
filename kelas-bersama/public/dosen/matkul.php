<?php
require __DIR__ . '/../../app/keamanan.php';
require __DIR__ . '/../../app/auth.php';

$pengguna = wajibDosen();
$idMk = ambilId(ambilGet('id'));

$daftarMk = mataKuliahDosen((int) $pengguna['id']);
$mk = null;

foreach ($daftarMk as $baris) {
    if ((int) $baris['id'] === $idMk) {
        $mk = $baris;
        break;
    }
}

if (!$mk) {
    tidakDitemukan('Mata kuliah tidak ditemukan atau tidak ditugaskan kepada Anda.');
}

$daftarTugas = daftarTugasDosen((int) $pengguna['id'], $idMk);

$kartuTugas = array_map(function ($tugas) {
    return [
        'id' => (int) $tugas['id'],
        'judul' => $tugas['judul'],
        'deskripsi' => $tugas['deskripsi'],
        'deadline' => formatTanggalIndo($tugas['deadline']),
        'jumlahMahasiswa' => (int) $tugas['jumlah_mahasiswa'],
        'jumlahPengumpulan' => (int) $tugas['jumlah_pengumpulan'],
        'alamat' => url('dosen/pengumpulan.php?tugas=' . (int) $tugas['id']),
    ];
}, $daftarTugas);

tampilkanHalaman('dosen/matkul', [
    'judulHalaman' => $mk['nama'],
    'menuAktif' => 'matkul',
    'pengguna' => $pengguna,
    'mk' => [
        'id' => (int) $mk['id'],
        'kode' => $mk['kode'],
        'nama' => $mk['nama'],
        'deskripsi' => $mk['deskripsi'],
        'jumlahMahasiswa' => (int) $mk['jumlah_mahasiswa'],
        'jumlahTugas' => (int) $mk['jumlah_tugas'],
    ],
    'adaTugas' => (bool) $kartuTugas,
    'daftarTugas' => $kartuTugas,
]);