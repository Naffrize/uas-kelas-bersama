<?php
// =====================================================================
// public/dosen/dashboard.php — LOGIKA dashboard dosen
// Tampilan (HTML): app/tampilan/dosen/dashboard.html.
// Dosen hanya MEMANTAU mata kuliah yang ditugaskan admin (tabel dosen_mata_kuliah):
// jumlah mata kuliah, tugas, dan file pengumpulan dari anggota yang disetujui.
// =====================================================================

// ===== BAGIAN 1: KEAMANAN & GUARD =====
require __DIR__ . '/../../app/keamanan.php';
require __DIR__ . '/../../app/auth.php';

$pengguna = wajibDosen();

// ===== BAGIAN 2: STATISTIK =====
$daftarMk = mataKuliahDosen((int) $pengguna['id']);

$query = db()->prepare("SELECT
        COUNT(DISTINCT t.id) AS jumlah_tugas,
        COUNT(DISTINCT CASE
            WHEN tm.hasil_file IS NOT NULL THEN CONCAT(tm.tugas_id, '-', tm.pengguna_id)
        END) AS jumlah_pengumpulan
    FROM dosen_mata_kuliah dm
    JOIN tugas t ON t.mata_kuliah_id = dm.mata_kuliah_id
    LEFT JOIN tugas_mahasiswa tm ON tm.tugas_id = t.id
    LEFT JOIN pendaftaran p ON p.pengguna_id = tm.pengguna_id
        AND p.mata_kuliah_id = t.mata_kuliah_id
        AND p.status = 'disetujui'
    WHERE dm.dosen_id = ?
        AND (tm.pengguna_id IS NULL OR p.pengguna_id IS NOT NULL)");
$query->execute([$pengguna['id']]);
$statistik = $query->fetch();

// ===== BAGIAN 3: TAMPILKAN HTML =====
tampilkanHalaman('dosen/dashboard', [
    'judulHalaman' => 'Dashboard dosen',
    'menuAktif' => 'dashboard',
    'pengguna' => $pengguna,
    'salam' => salam(),
    'namaDepan' => namaDepan($pengguna['nama']),
    'kartu' => [
        'mataKuliah' => count($daftarMk),
        'tugas' => (int) $statistik['jumlah_tugas'],
        'pengumpulan' => (int) $statistik['jumlah_pengumpulan'],
    ],
    'adaMataKuliah' => (bool) $daftarMk,
    'daftarMataKuliah' => array_map(function ($mk) {
        return [
            'id' => (int) $mk['id'],
            'kode' => $mk['kode'],
            'nama' => $mk['nama'],
            'kelompok' => namaKelompok($mk['angkatan'], $mk['kelas']),
            'warna' => warnaMatkul($mk['warna']),
            'jumlahMahasiswa' => (int) $mk['jumlah_mahasiswa'],
            'jumlahTugas' => (int) $mk['jumlah_tugas'],
            'alamat' => url('dosen/detail-matkul.php?mk=' . (int) $mk['id']),
        ];
    }, $daftarMk),
]);