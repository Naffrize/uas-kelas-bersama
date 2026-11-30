<?php
require __DIR__ . '/../../app/keamanan.php';
require __DIR__ . '/../../app/auth.php';
require_once __DIR__ . '/../../app/helper.php';

wajibAdmin();

if ($_SERVER['REQUEST_METHOD'] !== 'POST') {
    http_response_code(405);
    exit('Metode tidak diizinkan.');
}


$idMatkul = ambilId(ambilPost('mata_kuliah_id'));
$idDosen = ambilId(ambilPost('dosen_id'));

if (!$idMatkul || !$idDosen) {
    flash('galat', 'Penugasan gagal', 'Data mata kuliah atau dosen tidak valid.');
    header('Location: ' . url('admin/matkul.php'));
    exit;
}

$pdo = db();

$cekMatkul = $pdo->prepare("SELECT id FROM mata_kuliah WHERE id = ?");
$cekMatkul->execute([$idMatkul]);

$cekDosen = $pdo->prepare("SELECT id FROM pengguna WHERE id = ? AND peran = 'dosen'");
$cekDosen->execute([$idDosen]);

if (!$cekMatkul->fetch() || !$cekDosen->fetch()) {
    flash('galat', 'Penugasan gagal', 'Mata kuliah atau akun dosen tidak ditemukan.');
    header('Location: ' . url('admin/matkul.php'));
    exit;
}

try {
    $query = $pdo->prepare("INSERT INTO dosen_mata_kuliah (dosen_id, mata_kuliah_id)
        VALUES (?, ?)
        ON DUPLICATE KEY UPDATE dosen_id = VALUES(dosen_id)");
    $query->execute([$idDosen, $idMatkul]);

    flash('sukses', 'Penugasan berhasil', 'Dosen berhasil ditugaskan.');
} catch (PDOException $e) {
    flash('galat', 'Penugasan gagal', 'Penugasan dosen gagal disimpan.');
}

header('Location: ' . url('admin/matkul.php'));
exit;


