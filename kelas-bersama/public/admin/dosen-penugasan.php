<?php
// =====================================================================
// public/admin/dosen-penugasan.php — tugaskan / lepas dosen pengampu mata kuliah
//   aksi=tugaskan : dosen_id + mata_kuliah_id → baris baru di dosen_mata_kuliah
//   aksi=lepas    : dosen_id + mata_kuliah_id → baris dihapus
// Dikirim dari kartu mata kuliah di admin/matkul.php.
// =====================================================================

// ===== BAGIAN 1: KEAMANAN & GUARD =====
require __DIR__ . '/../../app/keamanan.php'; // POST tanpa token CSRF → 400
require __DIR__ . '/../../app/auth.php';
wajibAdmin();
if ($_SERVER['REQUEST_METHOD'] !== 'POST') {
    redirect303('admin/matkul.php');
}

$aksi = ambilPost('aksi') === 'lepas' ? 'lepas' : 'tugaskan';
$idMatkul = ambilId(ambilPost('mata_kuliah_id'));
$idDosen = ambilId(ambilPost('dosen_id'));

// ===== BAGIAN 2: PASTIKAN MATA KULIAH & AKUN DOSEN ADA =====
$query = db()->prepare('SELECT nama FROM mata_kuliah WHERE id = ?');
$query->execute([$idMatkul]);
$mataKuliah = $query->fetch();
$query = db()->prepare("SELECT nama FROM pengguna WHERE id = ? AND peran = 'dosen'");
$query->execute([$idDosen]);
$dosen = $query->fetch();

if (!$mataKuliah || !$dosen) {
    flash('galat', 'Penugasan gagal', 'Pilih dosen dan mata kuliah yang tersedia.');
    redirect303('admin/matkul.php');
}

// ===== BAGIAN 3: SIMPAN =====
if ($aksi === 'lepas') {
    db()->prepare('DELETE FROM dosen_mata_kuliah WHERE dosen_id = ? AND mata_kuliah_id = ?')->execute([$idDosen, $idMatkul]);
    flash('sukses', 'Dosen dilepas', $dosen['nama'] . ' tidak lagi memantau ' . $mataKuliah['nama'] . '.');
} else {
    // INSERT IGNORE: penugasan yang sama dua kali tidak menimbulkan galat (UNIQUE dosen + mata kuliah).
    db()->prepare('INSERT IGNORE INTO dosen_mata_kuliah (dosen_id, mata_kuliah_id) VALUES (?, ?)')->execute([$idDosen, $idMatkul]);
    flash('sukses', 'Dosen ditugaskan', $dosen['nama'] . ' kini dapat memantau ' . $mataKuliah['nama'] . '.');
}
redirect303('admin/matkul.php');
