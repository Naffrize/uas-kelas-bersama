<?php
require __DIR__ . '/../../app/keamanan.php';
require __DIR__ . '/../../app/auth.php';

$pengguna = wajibDosen();
$idTugas = ambilId(ambilGet('tugas'));

if ($idTugas === 0) {
    tidakDitemukan('Tugas tidak ditemukan.');
}

$hasil = daftarHasilTugasDosen((int) $pengguna['id'], $idTugas);

$query = db()->prepare("SELECT t.id, t.judul, t.mata_kuliah_id,
        mk.kode, mk.nama AS nama_mk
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
    return [
        'nama' => $baris['mahasiswa_nama'],
        'email' => $baris['mahasiswa_email'],
        'namaFile' => $baris['hasil_nama'],
        'tanggal' => formatTanggalIndo($baris['diunggah']),
        'alamat' => url('unduh.php?jenis=hasil&tugas=' . $idTugas . '&mhs=' . (int) $baris['pengguna_id']),
    ];
}, $hasil);

tampilkanHalaman('dosen/pengumpulan', [
    'judulHalaman' => 'Pengumpulan tugas',
    'menuAktif' => 'matkul',
    'pengguna' => $pengguna,
    'tugas' => [
        'judul' => $tugas['judul'],
        'kode' => $tugas['kode'],
        'namaMk' => $tugas['nama_mk'],
    ],
    'jumlahHasil' => count($daftarHasil),
    'adaHasil' => (bool) $daftarHasil,
    'daftarHasil' => $daftarHasil,
]);