<?php
// =====================================================================
// public/admin/dosen-simpan.php — buat akun dosen baru (khusus admin)
// Validasi sama dengan registrasi mahasiswa (F-01): nama ≤100, email valid & unik ≤120,
// kata sandi 8–72 karakter + konfirmasi. Peran selalu 'dosen'.
// Gagal → isian (tanpa kata sandi) & pesan galat tampil lagi di admin/dosen.php.
// =====================================================================

// ===== BAGIAN 1: KEAMANAN & GUARD =====
require __DIR__ . '/../../app/keamanan.php'; // POST tanpa token CSRF → 400
require __DIR__ . '/../../app/auth.php';
wajibAdmin();
if ($_SERVER['REQUEST_METHOD'] !== 'POST') {
    redirect303('admin/dosen.php');
}

// ===== BAGIAN 2: BACA & VALIDASI ISIAN =====
$nilai = [
    'nama' => ambilPost('nama'),
    'email' => mb_strtolower(ambilPost('email')),
];
$sandi = is_string($_POST['sandi'] ?? null) ? $_POST['sandi'] : '';           // kata sandi tidak di-trim
$konfirmasi = is_string($_POST['konfirmasi'] ?? null) ? $_POST['konfirmasi'] : '';

$galat = [];
if ($nilai['nama'] === '' || mb_strlen($nilai['nama']) > 100) {
    $galat['nama'] = 'Nama wajib diisi, maksimal 100 karakter.';
}
if (!filter_var($nilai['email'], FILTER_VALIDATE_EMAIL) || mb_strlen($nilai['email']) > 120) {
    $galat['email'] = 'Masukkan email yang valid, maksimal 120 karakter.';
}
if (mb_strlen($sandi) < 8 || strlen($sandi) > 72) {
    $galat['sandi'] = 'Kata sandi harus 8–72 karakter.';
} elseif (!hash_equals($sandi, $konfirmasi)) {
    $galat['konfirmasi'] = 'Konfirmasi kata sandi tidak sama.';
}
if (!isset($galat['email'])) {
    $query = db()->prepare('SELECT id FROM pengguna WHERE email = ?');
    $query->execute([$nilai['email']]);
    if ($query->fetch()) {
        $galat['email'] = 'Email sudah digunakan oleh akun lain.';
    }
}
if ($galat) {
    simpanFormLama('dosen', $nilai, $galat);
    redirect303('admin/dosen.php');
}

// ===== BAGIAN 3: SIMPAN AKUN (peran selalu dosen) =====
try {
    $query = db()->prepare("INSERT INTO pengguna (nama, email, password_hash, peran) VALUES (?, ?, ?, 'dosen')");
    $query->execute([$nilai['nama'], $nilai['email'], password_hash($sandi, PASSWORD_DEFAULT)]);
} catch (PDOException $e) {
    if ($e->getCode() !== '23000') {
        throw $e;
    }
    // Email didaftarkan bersamaan oleh proses lain (UNIQUE di database).
    simpanFormLama('dosen', $nilai, ['email' => 'Email sudah digunakan oleh akun lain.']);
    redirect303('admin/dosen.php');
}

flash('sukses', 'Akun dosen dibuat', $nilai['nama'] . ' dapat masuk dan ditugaskan ke mata kuliah di halaman Mata kuliah.');
redirect303('admin/dosen.php');
