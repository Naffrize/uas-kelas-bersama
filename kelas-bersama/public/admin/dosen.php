<?php
// =====================================================================
// public/admin/dosen.php — LOGIKA kelola akun dosen (khusus admin)
// Tampilan (HTML): app/tampilan/admin/dosen.html.
// Admin membuat akun dosen (form ke dosen-simpan.php); penugasan dosen ke mata kuliah
// dilakukan di halaman Mata kuliah (dosen-penugasan.php). Dosen hanya memantau.
// =====================================================================

// ===== BAGIAN 1: KEAMANAN & GUARD =====
require __DIR__ . '/../../app/keamanan.php';
require __DIR__ . '/../../app/auth.php';
$pengguna = wajibAdmin();

// ===== BAGIAN 2: DAFTAR DOSEN + JUMLAH MATA KULIAH YANG DIAMPU =====
$daftarDosen = db()->query("SELECT u.id, u.nama, u.email, u.dibuat,
        (SELECT COUNT(*) FROM dosen_mata_kuliah dm WHERE dm.dosen_id = u.id) AS jumlah_mk
    FROM pengguna u
    WHERE u.peran = 'dosen'
    ORDER BY u.nama ASC")->fetchAll();

$barisDosen = [];
foreach ($daftarDosen as $baris) {
    $barisDosen[] = [
        'nama' => $baris['nama'],
        'email' => $baris['email'],
        'jumlahMk' => (int) $baris['jumlah_mk'],
        'dibuat' => formatTanggalPendek($baris['dibuat']),
    ];
}

// Isian lama bila validasi di dosen-simpan.php gagal (kata sandi tidak pernah disimpan).
$formLama = ambilFormLama();
$dariFormLama = $formLama['nama'] === 'dosen';

// ===== BAGIAN 3: TAMPILKAN HTML =====
tampilkanHalaman('admin/dosen', [
    'judulHalaman' => 'Kelola akun dosen',
    'menuAktif' => 'dosen',
    'pengguna' => $pengguna,
    'daftarDosen' => $barisDosen,
    'adaDosen' => (bool) $barisDosen,
    'jumlahDosen' => count($barisDosen),
    'nilai' => $dariFormLama ? $formLama['nilai'] : ['nama' => '', 'email' => ''],
    'galat' => $dariFormLama ? $formLama['galat'] : [],
    'adaGalat' => $dariFormLama && $formLama['galat'],
]);
