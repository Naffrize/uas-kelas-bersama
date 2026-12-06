<?php
// =====================================================================
// public/profil.php — LOGIKA profil semua peran: admin, dosen, sipen, mahasiswa (F-05, F-06)
// Tampilan (HTML): app/tampilan/profil.html (desain 17 & 28; modal m03/m04/m05, m11, m12).
// Form dikirim ke profil-simpan.php, profil-sandi.php, dan profil-foto.php.
// =====================================================================

// ===== BAGIAN 1: KEAMANAN & GUARD =====
require __DIR__ . '/../app/keamanan.php';
require __DIR__ . '/../app/auth.php';
$pengguna = wajibLogin();
$peran = $pengguna['peran'];

// ===== BAGIAN 2: DATA PENDUKUNG (berbeda per peran) =====
if ($peran === 'admin') {
    $query = db()->prepare('SELECT COUNT(*) FROM mata_kuliah WHERE dibuat_oleh = ?');
    $query->execute([$pengguna['id']]);
    $infoMataKuliah = (int) $query->fetchColumn() . ' mata kuliah dibuat · ' . count(semuaMataKuliah()) . ' mata kuliah dikelola';
} elseif ($peran === 'dosen') {
    $namaMk = array_map('labelMataKuliah', mataKuliahDosen($pengguna['id']));
    $infoMataKuliah = $namaMk ? implode(', ', $namaMk) : 'Belum ada mata kuliah yang ditugaskan';
} else {
    $namaMk = array_column(mataKuliahDisetujui($pengguna['id']), 'nama');
    $infoMataKuliah = $namaMk ? implode(', ', $namaMk) : 'Belum ada mata kuliah yang disetujui';
}
$judulProfil = match ($peran) {
    'admin' => 'Profil admin',
    'dosen' => 'Profil dosen',
    'sipen' => 'Profil sipen',
    default => 'Profil mahasiswa',
};

// Isian lama bila validasi di profil-simpan.php / profil-sandi.php gagal.
$formLama = ambilFormLama();

// ===== BAGIAN 3: TAMPILKAN HTML =====
tampilkanHalaman('profil', [
    'judulHalaman' => $judulProfil,
    'menuAktif' => 'profil',
    'pengguna' => $pengguna,
    'labelInfoMk' => match ($peran) {
        'admin' => 'Mata kuliah',
        'dosen' => 'Mata kuliah diampu',
        default => 'Mata kuliah diikuti',
    },
    'infoMataKuliah' => $infoMataKuliah,
    // Mahasiswa & sipen: angkatan dan kelas (hanya-baca di sini; diubah lewat halaman pilih kelas).
    'kelompok' => berperanMahasiswa($pengguna) ? namaKelompok($pengguna['angkatan'], $pengguna['kelas']) : null,
    'nilaiNama' => $formLama['nama'] === 'profil' ? $formLama['nilai']['nama'] : $pengguna['nama'],
    'galatProfil' => $formLama['nama'] === 'profil' ? $formLama['galat'] : [],
    'galatSandi' => $formLama['nama'] === 'sandi' ? $formLama['galat'] : [],
    'fotoSaatIni' => urlFoto($pengguna['foto']),
    'inisialPengguna' => inisial($pengguna['nama']), // ditampilkan bila belum ada foto
]);
