<?php
// =====================================================================
// public/mahasiswa/pilih-kelompok.php — langkah awal memilih angkatan lalu kelas.
// Tampilan (HTML): app/tampilan/mahasiswa/pilih-kelompok.html.
// Setelah kedua pilihan tersimpan, mahasiswa diarahkan ke katalog mata kuliah.
// ?ubah=1 → mahasiswa yang sudah memilih dapat mengganti angkatan/kelasnya.
// Sipen tidak dapat mengganti sendiri (kelas yang diurusnya ikut berubah); hubungi admin.
// =====================================================================

// ===== BAGIAN 1: KEAMANAN & GUARD =====
require __DIR__ . '/../../app/keamanan.php';
require __DIR__ . '/../../app/auth.php';
$pengguna = wajibMahasiswa(false);
$adalahSipen = $pengguna['peran'] === 'sipen';

$angkatanTerpilih = (string) ($pengguna['angkatan'] ?? '');
$kelasTerpilih = (string) ($pengguna['kelas'] ?? '');
$adaAngkatan = array_key_exists($angkatanTerpilih, PILIHAN_ANGKATAN);
$adaKelas = array_key_exists($kelasTerpilih, PILIHAN_KELAS);
$sudahLengkap = $adaAngkatan && $adaKelas;

// ===== BAGIAN 2: SIMPAN PILIHAN (POST diproses dulu, termasuk saat mengubah) =====
if ($_SERVER['REQUEST_METHOD'] === 'POST') {
    if ($adalahSipen && $sudahLengkap) {
        flash('galat', 'Kelas sipen terkunci', 'Sipen tidak dapat mengganti angkatan atau kelas sendiri. Hubungi admin.');
        redirect303('mahasiswa/matkul.php');
    }

    $aksi = ambilPost('aksi');
    if ($aksi === 'pilih-angkatan') {
        $angkatan = ambilPost('angkatan');
        if (!array_key_exists($angkatan, PILIHAN_ANGKATAN)) {
            tampilkanGalat(400, 'Pilihan tidak valid', 'Pilih angkatan yang tersedia.');
        }
        // Kelas dikosongkan: langkah berikutnya memilih kelas di angkatan ini.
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

        // Pengajuan yang masih menunggu di kelas lain dibatalkan: mata kuliah kelas lain
        // tidak bisa diikuti lagi. Keanggotaan yang sudah disetujui tetap (diurus admin/sipen).
        $query = db()->prepare("DELETE p FROM pendaftaran p
            JOIN mata_kuliah mk ON mk.id = p.mata_kuliah_id
            WHERE p.pengguna_id = ? AND p.status = 'menunggu'
              AND NOT (mk.angkatan <=> ? AND mk.kelas <=> ?)");
        $query->execute([$pengguna['id'], $angkatan, $kelas]);
        $dibatalkan = $query->rowCount();

        flash('sukses', 'Angkatan dan kelas tersimpan', namaKelompok($angkatan, $kelas)
            . ($dibatalkan > 0 ? '. ' . $dibatalkan . ' pengajuan di kelas lama dibatalkan.' : '. Pilih mata kuliah yang kamu ikuti.'));
        redirect303('mahasiswa/matkul.php');
    }

    tampilkanGalat(400, 'Permintaan tidak valid', 'Aksi pilihan tidak dikenal.');
}

// ===== BAGIAN 3: SUDAH MEMILIH & TIDAK SEDANG MENGUBAH → KATALOG =====
$ubah = ambilGet('ubah') === '1' && $sudahLengkap;
if ($sudahLengkap && !$ubah) {
    redirect303('mahasiswa/matkul.php');
}

// ===== BAGIAN 4: TAMPILKAN HTML =====
$terkunciSipen = $adalahSipen && $ubah;
tampilkanHalaman('mahasiswa/pilih-kelompok', [
    'judulHalaman' => 'Pilih angkatan dan kelas',
    'menuAktif' => 'matkul',
    'pengguna' => $pengguna,
    'mengubah' => $ubah,
    'kelompokSaatIni' => namaKelompok($angkatanTerpilih, $kelasTerpilih),
    'terkunciSipen' => $terkunciSipen,
    'opsiAngkatan' => dataOpsi(['' => 'Pilih angkatan'] + PILIHAN_ANGKATAN, $angkatanTerpilih),
    'opsiKelas' => dataOpsi(['' => 'Pilih kelas'] + PILIHAN_KELAS, $kelasTerpilih),
    'angkatanTerpilih' => $angkatanTerpilih,
    'namaAngkatan' => PILIHAN_ANGKATAN[$angkatanTerpilih] ?? '',
    'perluPilihAngkatan' => !$terkunciSipen && ($ubah || !$adaAngkatan),
    'perluPilihKelas' => !$ubah && $adaAngkatan && !$adaKelas,
]);
