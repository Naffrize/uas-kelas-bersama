<?php
// =====================================================================
// public/admin/sipen-aksi.php — tunjuk / cabut sipen (khusus admin)
//   aksi=tunjuk + email : mahasiswa (sudah memilih angkatan & kelas) → sipen
//   aksi=cabut  + id    : sipen → mahasiswa biasa
// Peran hanya berpindah antara mahasiswa ↔ sipen; akun admin & dosen tidak tersentuh.
// Pendaftaran, progres, dan hasil kerja sipen tetap miliknya (sipen tetap mahasiswa).
// =====================================================================

// ===== BAGIAN 1: KEAMANAN & GUARD =====
require __DIR__ . '/../../app/keamanan.php'; // POST tanpa token CSRF → 400
require __DIR__ . '/../../app/auth.php';
$pengguna = wajibAdmin();
if ($_SERVER['REQUEST_METHOD'] !== 'POST') {
    redirect303('admin/sipen.php');
}

$aksi = ambilPost('aksi');

// ===== BAGIAN 2: TUNJUK SIPEN =====
if ($aksi === 'tunjuk') {
    $email = mb_strtolower(ambilPost('email'));
    $query = db()->prepare('SELECT id, nama, peran, angkatan, kelas FROM pengguna WHERE email = ?');
    $query->execute([$email]);
    $akun = $query->fetch();

    $galat = match (true) {
        !filter_var($email, FILTER_VALIDATE_EMAIL) => 'Masukkan email yang valid.',
        !$akun => 'Tidak ada akun dengan email ini. Mahasiswa perlu mendaftar terlebih dulu.',
        $akun['peran'] === 'sipen' => $akun['nama'] . ' sudah menjadi sipen.',
        $akun['peran'] !== 'mahasiswa' => 'Hanya akun mahasiswa yang dapat dijadikan sipen.',
        mahasiswaPerluPilihKelompok($akun) => $akun['nama'] . ' belum memilih angkatan dan kelas.',
        default => '',
    };
    if ($galat !== '') {
        simpanFormLama('sipen', ['email' => $email], ['email' => $galat]);
        redirect303('admin/sipen.php');
    }

    // WHERE peran = 'mahasiswa' mencegah perubahan ganda bila dua admin menekan bersamaan.
    $ubah = db()->prepare("UPDATE pengguna SET peran = 'sipen' WHERE id = ? AND peran = 'mahasiswa'");
    $ubah->execute([$akun['id']]);
    flash('sukses', $akun['nama'] . ' kini sipen', 'Dapat mengelola tugas dan anggota ' . namaKelompok($akun['angkatan'], $akun['kelas']) . '.');
    redirect303('admin/sipen.php');
}

// ===== BAGIAN 3: CABUT SIPEN =====
if ($aksi === 'cabut') {
    $idSipen = ambilId(ambilPost('id'));
    $query = db()->prepare("SELECT id, nama FROM pengguna WHERE id = ? AND peran = 'sipen'");
    $query->execute([$idSipen]);
    $akun = $query->fetch();
    if (!$akun) {
        tidakDitemukan('Sipen tidak ditemukan atau sudah dicabut.');
    }
    db()->prepare("UPDATE pengguna SET peran = 'mahasiswa' WHERE id = ? AND peran = 'sipen'")->execute([$idSipen]);
    flash('sukses', 'Peran sipen dicabut', $akun['nama'] . ' kembali menjadi mahasiswa biasa. Tugas yang pernah dibuatnya tetap ada.');
    redirect303('admin/sipen.php');
}

tampilkanGalat(400, 'Permintaan tidak valid', 'Aksi tidak dikenal.');
