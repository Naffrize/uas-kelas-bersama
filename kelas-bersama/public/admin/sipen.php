<?php
// =====================================================================
// public/admin/sipen.php — LOGIKA kelola sipen (mahasiswa pengurus kelas)
// Tampilan (HTML): app/tampilan/admin/sipen.html.
// Admin menunjuk mahasiswa yang sudah memilih angkatan & kelas menjadi sipen,
// atau mencabutnya kembali menjadi mahasiswa biasa (form ke sipen-aksi.php).
// Sipen mengelola tugas & persetujuan anggota HANYA untuk angkatan + kelasnya.
// =====================================================================

// ===== BAGIAN 1: KEAMANAN & GUARD =====
require __DIR__ . '/../../app/keamanan.php';
require __DIR__ . '/../../app/auth.php';
$pengguna = wajibAdmin();

// ===== BAGIAN 2: DAFTAR SIPEN =====
$daftarSipen = db()->query("SELECT id, nama, email, foto, angkatan, kelas FROM pengguna
    WHERE peran = 'sipen'
    ORDER BY angkatan, kelas, nama")->fetchAll();

$barisSipen = [];
foreach ($daftarSipen as $baris) {
    $barisSipen[] = [
        'id' => (int) $baris['id'],
        'nama' => $baris['nama'],
        'email' => $baris['email'],
        'avatar' => dataAvatar($baris),
        'kelompok' => namaKelompok($baris['angkatan'], $baris['kelas']),
    ];
}

// ===== BAGIAN 3: KELAS YANG PUNYA MATA KULIAH TETAPI BELUM PUNYA SIPEN =====
$kelasTanpaSipen = db()->query("SELECT mk.angkatan, mk.kelas, COUNT(*) AS jumlah_mk
    FROM mata_kuliah mk
    WHERE mk.angkatan IS NOT NULL AND mk.kelas IS NOT NULL
      AND NOT EXISTS (SELECT 1 FROM pengguna s
          WHERE s.peran = 'sipen' AND s.angkatan = mk.angkatan AND s.kelas = mk.kelas)
    GROUP BY mk.angkatan, mk.kelas
    ORDER BY mk.angkatan, mk.kelas")->fetchAll();

$formLama = ambilFormLama();

// ===== BAGIAN 4: TAMPILKAN HTML =====
tampilkanHalaman('admin/sipen', [
    'judulHalaman' => 'Sipen kelas',
    'menuAktif' => 'sipen',
    'pengguna' => $pengguna,
    'jumlahSipen' => count($barisSipen),
    'adaSipen' => (bool) $barisSipen,
    'daftarSipen' => $barisSipen,
    'adaKelasTanpaSipen' => (bool) $kelasTanpaSipen,
    'kelasTanpaSipen' => array_map(fn ($baris) => [
        'kelompok' => namaKelompok($baris['angkatan'], $baris['kelas']),
        'jumlahMk' => (int) $baris['jumlah_mk'],
    ], $kelasTanpaSipen),
    'nilaiEmail' => $formLama['nama'] === 'sipen' ? $formLama['nilai']['email'] : '',
    'galat' => $formLama['nama'] === 'sipen' ? $formLama['galat'] : [],
]);
