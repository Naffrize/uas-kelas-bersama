<?php
// =====================================================================
// public/dosen/pengumpulan.php — LOGIKA file pengumpulan satu tugas (dosen)
// Tampilan (HTML): app/tampilan/dosen/pengumpulan.html.
// ?tugas=ID. Hanya tugas dari mata kuliah yang ditugaskan kepada dosen ini (selain itu 404),
// dan hanya hasil kerja anggota yang pendaftarannya disetujui.
// File dibuka lewat unduh.php (PDF/gambar bisa dipratinjau di tab baru).
// =====================================================================

// ===== BAGIAN 1: KEAMANAN & GUARD =====
require __DIR__ . '/../../app/keamanan.php';
require __DIR__ . '/../../app/auth.php';
$pengguna = wajibDosen();
$idTugas = ambilId(ambilGet('tugas'));

if ($idTugas === 0) {
    tidakDitemukan('Tugas tidak ditemukan.');
}

$hasil = daftarHasilTugasDosen((int) $pengguna['id'], $idTugas);

// ===== BAGIAN 2: DATA TUGAS & HASIL KERJA =====
$query = db()->prepare("SELECT t.id, t.judul, t.mata_kuliah_id,
        mk.kode, mk.nama AS nama_mk, mk.angkatan, mk.kelas
    FROM tugas t
    JOIN mata_kuliah mk ON mk.id = t.mata_kuliah_id
    JOIN dosen_mata_kuliah dm ON dm.mata_kuliah_id = t.mata_kuliah_id
    WHERE t.id = ? AND dm.dosen_id = ?");
$query->execute([$idTugas, $pengguna['id']]);
$tugas = $query->fetch();

if (!$tugas) {
    tidakDitemukan('Tugas tidak ditemukan atau bukan tugas mata kuliah yang ditugaskan kepada Anda.');
}

$daftarHasil = array_map(function ($baris) use ($idTugas) {
    $bisaPratinjau = in_array($baris['hasil_mime'], [
        'application/pdf',
        'image/jpeg',
        'image/png',
        'image/webp',
    ], true);

    $parameterFile = 'jenis=hasil&tugas=' . $idTugas
        . '&mhs=' . (int) $baris['pengguna_id'];

    return [
        'nama' => $baris['mahasiswa_nama'],
        'email' => $baris['mahasiswa_email'],
        'namaFile' => $baris['hasil_nama'],
        'tanggal' => formatTanggalIndo($baris['diunggah']),
        'bisaPratinjau' => $bisaPratinjau,
        'alamatPratinjau' => url('unduh.php?' . $parameterFile . '&mode=preview'),
        'alamat' => url('unduh.php?' . $parameterFile),
    ];
}, $hasil);

// ===== BAGIAN 3: TAMPILKAN HTML =====
tampilkanHalaman('dosen/pengumpulan', [
    'judulHalaman' => 'Pengumpulan tugas',
    'menuAktif' => 'matkul',
    'pengguna' => $pengguna,
    'tugas' => [
        'judul' => $tugas['judul'],
        'kode' => $tugas['kode'],
        'namaMk' => $tugas['nama_mk'],
        'kelompok' => namaKelompok($tugas['angkatan'], $tugas['kelas']),
        'alamatMk' => url('dosen/detail-matkul.php?mk=' . (int) $tugas['mata_kuliah_id']),
    ],
    'jumlahHasil' => count($daftarHasil),
    'adaHasil' => (bool) $daftarHasil,
    'daftarHasil' => $daftarHasil,
]);