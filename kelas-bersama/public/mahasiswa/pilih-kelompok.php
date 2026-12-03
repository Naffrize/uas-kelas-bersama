<?php
// =====================================================================
// public/mahasiswa/pilih-kelompok.php — langkah awal memilih angkatan lalu kelas.
// Setelah kedua pilihan tersimpan, mahasiswa diarahkan ke katalog mata kuliah.
// =====================================================================

require __DIR__ . '/../../app/keamanan.php';
require __DIR__ . '/../../app/auth.php';
$pengguna = wajibMahasiswa(false);
$ubah = ambilGet('ubah') === '1';

$angkatanTerpilih = (string) ($pengguna['angkatan'] ?? '');
$kelasTerpilih = (string) ($pengguna['kelas'] ?? '');
$adaAngkatan = array_key_exists($angkatanTerpilih, PILIHAN_ANGKATAN);
$adaKelas = array_key_exists($kelasTerpilih, PILIHAN_KELAS);

if ($adaAngkatan && $adaKelas && !$ubah) {
    redirect303('mahasiswa/matkul.php');
}

if ($_SERVER['REQUEST_METHOD'] === 'POST') {
    $aksi = ambilPost('aksi');
    if ($aksi === 'pilih-angkatan') {
        $angkatan = ambilPost('angkatan');
        if (!array_key_exists($angkatan, PILIHAN_ANGKATAN)) {
            tampilkanGalat(400, 'Pilihan tidak valid', 'Pilih angkatan yang tersedia.');
        }
        $query = db()->prepare('UPDATE pengguna SET angkatan = ?, kelas = NULL WHERE id = ?');
        $query->execute([$angkatan, $pengguna['id']]);
        redirect303('mahasiswa/pilih-kelompok.php');
    }

    if ($aksi === 'pilih-kelas') {
        $angkatan = ambilPost('angkatan');
        $kelas = ambilPost('kelas');
        if ($angkatan !== $angkatanTerpilih
            || !array_key_exists($angkatan, PILIHAN_ANGKATAN)
            || !array_key_exists($kelas, PILIHAN_KELAS)) {
            tampilkanGalat(400, 'Pilihan tidak valid', 'Pilih kelas yang tersedia untuk angkatan yang dipilih.');
        }
        $query = db()->prepare('UPDATE pengguna SET kelas = ? WHERE id = ?');
        $query->execute([$kelas, $pengguna['id']]);
        redirect303('mahasiswa/matkul.php');
    }

    tampilkanGalat(400, 'Permintaan tidak valid', 'Aksi pilihan tidak dikenal.');
}

tampilkanHalaman('mahasiswa/pilih-kelompok', [
    'judulHalaman' => 'Pilih angkatan dan kelas',
    'menuAktif' => 'matkul',
    'pengguna' => $pengguna,
    'opsiAngkatan' => dataOpsi(['' => 'Pilih angkatan'] + PILIHAN_ANGKATAN, $angkatanTerpilih),
    'opsiKelas' => dataOpsi(['' => 'Pilih kelas'] + PILIHAN_KELAS, $kelasTerpilih),
    'angkatanTerpilih' => $angkatanTerpilih,
    'namaAngkatan' => PILIHAN_ANGKATAN[$angkatanTerpilih] ?? '',
    'perluPilihAngkatan' => $ubah || !$adaAngkatan,
    'perluPilihKelas' => $adaAngkatan && !$ubah && !$adaKelas,
]);
