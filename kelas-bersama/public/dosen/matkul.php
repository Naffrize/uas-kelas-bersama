
<?php
require __DIR__ . '/../../app/keamanan.php';
require __DIR__ . '/../../app/auth.php';

$pengguna = wajibDosen();
$daftarMk = mataKuliahDosen((int) $pengguna['id']);

$kartuMk = array_map(function ($mk) {
    return [
        'id' => (int) $mk['id'],
        'kode' => $mk['kode'],
        'nama' => $mk['nama'],
        'deskripsi' => $mk['deskripsi'],
        'jumlahMahasiswa' => (int) $mk['jumlah_mahasiswa'],
        'jumlahTugas' => (int) $mk['jumlah_tugas'],
        'alamat' => url('dosen/detail-matkul.php?id=' . (int) $mk['id']),
    ];
}, $daftarMk);

tampilkanHalaman('dosen/daftar-matkul', [
    'judulHalaman' => 'Mata kuliah',
    'menuAktif' => 'matkul',
    'pengguna' => $pengguna,
    'adaMataKuliah' => (bool) $kartuMk,
    'daftarMataKuliah' => $kartuMk,
]);
