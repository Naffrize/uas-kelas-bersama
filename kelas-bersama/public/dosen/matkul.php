<?php
// =====================================================================
// public/dosen/matkul.php — LOGIKA daftar mata kuliah yang diampu dosen
// Tampilan (HTML): app/tampilan/dosen/daftar-matkul.html.
// ?mk=ID (dari pilihan mata kuliah di topbar) → langsung ke detail mata kuliah itu.
// =====================================================================

// ===== BAGIAN 1: KEAMANAN & GUARD =====
require __DIR__ . '/../../app/keamanan.php';
require __DIR__ . '/../../app/auth.php';
$pengguna = wajibDosen();

$idMkTopbar = ambilId(ambilGet('mk'));
if ($idMkTopbar > 0) {
    redirect303('dosen/detail-matkul.php?mk=' . $idMkTopbar);
}

// ===== BAGIAN 2: KARTU MATA KULIAH =====
$daftarMk = mataKuliahDosen((int) $pengguna['id']);

$kartuMk = array_map(function ($mk) {
    return [
        'id' => (int) $mk['id'],
        'kode' => $mk['kode'],
        'nama' => $mk['nama'],
        'deskripsi' => $mk['deskripsi'],
        'kelompok' => namaKelompok($mk['angkatan'], $mk['kelas']),
        'warna' => warnaMatkul($mk['warna']),
        'jumlahMahasiswa' => (int) $mk['jumlah_mahasiswa'],
        'jumlahTugas' => (int) $mk['jumlah_tugas'],
        'alamat' => url('dosen/detail-matkul.php?mk=' . (int) $mk['id']),
    ];
}, $daftarMk);

// ===== BAGIAN 3: TAMPILKAN HTML =====
tampilkanHalaman('dosen/daftar-matkul', [
    'judulHalaman' => 'Mata kuliah',
    'menuAktif' => 'matkul',
    'pengguna' => $pengguna,
    'adaMataKuliah' => (bool) $kartuMk,
    'daftarMataKuliah' => $kartuMk,
]);
