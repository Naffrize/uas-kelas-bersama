<?php
// =====================================================================
// public/dosen/detail-matkul.php — LOGIKA detail mata kuliah untuk dosen
// Tampilan (HTML): app/tampilan/dosen/matkul.html.
// ?mk=ID. Hanya mata kuliah yang ditugaskan kepada dosen ini; selain itu 404 (cegah IDOR).
// =====================================================================

// ===== BAGIAN 1: KEAMANAN & GUARD =====
require __DIR__ . '/../../app/keamanan.php';
require __DIR__ . '/../../app/auth.php';
$pengguna = wajibDosen();
// "mk" dipakai juga oleh pilihan mata kuliah di topbar; "id" = alamat lama.
$idMk = ambilId(ambilGet('mk')) ?: ambilId(ambilGet('id'));

// ===== BAGIAN 2: DATA MATA KULIAH & TUGAS =====

$daftarMk = mataKuliahDosen((int) $pengguna['id']);
$mk = null;

foreach ($daftarMk as $baris) {
    if ((int) $baris['id'] === $idMk) {
        $mk = $baris;
        break;
    }
}

if (!$mk) {
    tidakDitemukan('Mata kuliah tidak ditemukan atau tidak ditugaskan kepada Anda.');
}

$daftarTugas = daftarTugasDosen((int) $pengguna['id'], $idMk);

$kartuTugas = array_map(function ($tugas) {
    return [
        'id' => (int) $tugas['id'],
        'judul' => $tugas['judul'],
        'deskripsi' => $tugas['deskripsi'],
        'deadline' => formatTanggalIndo($tugas['deadline']),
        'jumlahMahasiswa' => (int) $tugas['jumlah_mahasiswa'],
        'jumlahPengumpulan' => (int) $tugas['jumlah_pengumpulan'],
        'alamat' => url('dosen/pengumpulan.php?tugas=' . (int) $tugas['id']),
    ];
}, $daftarTugas);

// ===== BAGIAN 3: TAMPILKAN HTML =====
tampilkanHalaman('dosen/matkul', [
    'judulHalaman' => $mk['nama'],
    'menuAktif' => 'matkul',
    'pengguna' => $pengguna,
    'mk' => [
        'id' => (int) $mk['id'],
        'kode' => $mk['kode'],
        'nama' => $mk['nama'],
        'deskripsi' => $mk['deskripsi'],
        'kelompok' => namaKelompok($mk['angkatan'], $mk['kelas']),
        'warna' => warnaMatkul($mk['warna']),
        'jumlahMahasiswa' => (int) $mk['jumlah_mahasiswa'],
        'jumlahTugas' => (int) $mk['jumlah_tugas'],
    ],
    'adaTugas' => (bool) $kartuTugas,
    'daftarTugas' => $kartuTugas,
]);