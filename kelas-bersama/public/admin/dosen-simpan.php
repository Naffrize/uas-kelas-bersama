<?php
require __DIR__ . '/../../app/keamanan.php';
require __DIR__ . '/../../app/auth.php';
require_once __DIR__ . '/../../app/helper.php';

wajibAdmin();

if ($_SERVER['REQUEST_METHOD'] !== 'POST') {
    http_response_code(405);
    exit('Metode tidak diizinkan.');
}

$nama = ambilPost('nama');
$email = mb_strtolower(ambilPost('email'));
$sandi = is_string($_POST['sandi'] ?? null) ? $_POST['sandi'] : '';
$konfirmasi = is_string($_POST['konfirmasi'] ?? null) ? $_POST['konfirmasi'] : '';

if ($nama === '' || mb_strlen($nama) > 100) {
    flash('galat', 'Pembuatan akun gagal', 'Nama wajib diisi dan maksimal 100 karakter.');
    header('Location: ' . url('admin/dosen.php'));
    exit;
}

if (!filter_var($email, FILTER_VALIDATE_EMAIL) || mb_strlen($email) > 120) {
    flash('galat', 'Pembuatan akun gagal', 'Email tidak valid atau terlalu panjang.');
    header('Location: ' . url('admin/dosen.php'));
    exit;
}

if (mb_strlen($sandi) < 8 || strlen($sandi) > 72) {
    flash('galat', 'Pembuatan akun gagal', 'Kata sandi harus 8 sampai 72 karakter.');
    header('Location: ' . url('admin/dosen.php'));
    exit;
}

if (!hash_equals($sandi, $konfirmasi)) {
    flash('galat', 'Pembuatan akun gagal', 'Konfirmasi kata sandi tidak sama.');
    header('Location: ' . url('admin/dosen.php'));
    exit;
}

$cek = db()->prepare('SELECT id FROM pengguna WHERE email = ?');
$cek->execute([$email]);

if ($cek->fetch()) {
    flash('galat', 'Pembuatan akun gagal', 'Email sudah digunakan oleh akun lain.');
    header('Location: ' . url('admin/dosen.php'));
    exit;
}

try {
    $query = db()->prepare("INSERT INTO pengguna (nama, email, password_hash, peran)
        VALUES (?, ?, ?, 'dosen')");
    $query->execute([$nama, $email, password_hash($sandi, PASSWORD_DEFAULT)]);

    flash('sukses', 'Akun dosen berhasil dibuat', 'Akun dosen sudah tersimpan dan dapat ditugaskan ke mata kuliah.');
} catch (PDOException $e) {
    if ($e->getCode() === '23000') {
        flash('galat', 'Pembuatan akun gagal', 'Email sudah digunakan oleh akun lain.');
    } else {
        throw $e;
    }
}

header('Location: ' . url('admin/dosen.php'));
exit;
