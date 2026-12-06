<?php
// =====================================================================
// public/admin/tugas-form.php — LOGIKA form tambah & edit tugas (?id= untuk edit)
// F-30, F-31. Tampilan (HTML): app/tampilan/admin/tugas-form.html
// (desain 24-tambah-tugas-admin, 25-edit-tugas-admin; modal m01 & m02).
// Form dikirim ke tugas-simpan.php; bila validasi gagal, isian tampil kembali.
// Dipakai admin (pilih angkatan → kelas → mata kuliah) dan sipen (sipen/tugas-form.php:
// angkatan & kelas otomatis kelasnya sendiri, tidak bisa diganti).
// =====================================================================

// ===== BAGIAN 1: KEAMANAN & GUARD =====
require __DIR__ . '/../../app/keamanan.php';
require __DIR__ . '/../../app/auth.php';
$pengguna = wajibPengelola();
$folder = folderKelola($pengguna); // "admin/" atau "sipen/"
$adalahSipenForm = $pengguna['peran'] === 'sipen';

// ===== BAGIAN 2: DATA TUGAS (mode edit; tugas di luar cakupan sipen → 404) =====
$idTugas = ambilId(ambilGet('id'));
$tugas = null;
if ($idTugas > 0) {
    $tugas = tugasUntukPengelola($idTugas, $pengguna);
    if ($tugas === null) {
        tidakDitemukan('Tugas yang ingin diedit tidak ditemukan.');
    }
}
$modeEdit = $tugas !== null;
$ubahKelompok = !$adalahSipenForm && $modeEdit && ambilGet('ubah_kelompok') === '1';
$idMkAwal = (int) ($tugas['mata_kuliah_id'] ?? (ambilId(ambilGet('mk')) ?: 0));
$kelompokAwal = null;
if ($idMkAwal > 0) {
    $query = db()->prepare('SELECT angkatan, kelas FROM mata_kuliah WHERE id = ?');
    $query->execute([$idMkAwal]);
    $kelompokAwal = $query->fetch() ?: null;
}

// ===== BAGIAN 3: NILAI AWAL (dari database, atau isian lama bila validasi gagal) =====
$formLama = ambilFormLama();
$dariFormLama = $formLama['nama'] === ($modeEdit ? 'tugas-' . $idTugas : 'tugas-baru');
$nilai = $dariFormLama ? $formLama['nilai'] : [
    'judul' => $tugas['judul'] ?? '',
    'mata_kuliah_id' => (string) ($tugas['mata_kuliah_id'] ?? (ambilId(ambilGet('mk')) ?: '')),
    'deskripsi' => $tugas['deskripsi'] ?? '',
    'persiapan' => $tugas['persiapan'] ?? '',
    'tanggal' => $modeEdit ? date('Y-m-d', strtotime($tugas['deadline'])) : '',
    'waktu' => $modeEdit ? date('H:i', strtotime($tugas['deadline'])) : '23:59',
    // Tugas baru dari "Tambah tugas" di daftar yang difilter (?mk=): kelompok ikut mata kuliah itu.
    'angkatan' => ($modeEdit && !$ubahKelompok) || ambilGet('angkatan') === '' ? ($kelompokAwal['angkatan'] ?? '') : ambilGet('angkatan'),
    'kelas' => ($modeEdit && !$ubahKelompok) || ambilGet('angkatan') === '' ? ($kelompokAwal['kelas'] ?? '') : ambilGet('kelas'),
    'ubah_kelompok' => $ubahKelompok ? '1' : '0',
];
$galat = $dariFormLama ? $formLama['galat'] : [];
$nilai['angkatan'] = $nilai['angkatan'] ?? '';
$nilai['kelas'] = $nilai['kelas'] ?? '';
$nilai['ubah_kelompok'] = $nilai['ubah_kelompok'] ?? ($ubahKelompok ? '1' : '0');
$ubahKelompok = !$adalahSipenForm && $modeEdit && $nilai['ubah_kelompok'] === '1';
$bisaPilihKelompok = !$adalahSipenForm && (!$modeEdit || $ubahKelompok);
// Sipen tidak memilih kelompok: selalu angkatan & kelasnya sendiri.
if ($adalahSipenForm) {
    $nilai['angkatan'] = (string) $pengguna['angkatan'];
    $nilai['kelas'] = (string) $pengguna['kelas'];
}

$angkatanTerpilih = (string) ($nilai['angkatan'] ?? '');
$kelasTerpilih = (string) ($nilai['kelas'] ?? '');
$adaAngkatan = array_key_exists($angkatanTerpilih, PILIHAN_ANGKATAN);
$adaKelas = array_key_exists($kelasTerpilih, PILIHAN_KELAS);
$adaKelompok = $adaAngkatan && $adaKelas;
$daftarMk = [];
if ($adaKelompok) {
    $query = db()->prepare('SELECT id, kode, nama FROM mata_kuliah WHERE angkatan = ? AND kelas = ? ORDER BY nama');
    $query->execute([$angkatanTerpilih, $kelasTerpilih]);
    $daftarMk = $query->fetchAll();
}

$opsiMk = ['' => 'Pilih mata kuliah'];
foreach ($daftarMk as $baris) {
    $opsiMk[$baris['id']] = $baris['nama'] . ' (' . $baris['kode'] . ')';
}
$semuaMataKuliah = mataKuliahKelola($pengguna);

// ===== BAGIAN 4: TAMPILKAN HTML =====
tampilkanHalaman('admin/tugas-form', [
    'judulHalaman' => $modeEdit ? 'Edit tugas' : 'Tambah tugas',
    'menuAktif' => $adalahSipenForm ? 'kelola-tugas' : 'tugas',
    'pengguna' => $pengguna,
    'modeEdit' => $modeEdit,
    'tugas' => $tugas,
    'adaSemuaMataKuliah' => (bool) $semuaMataKuliah,
    'adaKelompok' => $adaKelompok,
    'bisaPilihKelompok' => $bisaPilihKelompok,
    'tampilkanPemilihKelompok' => $bisaPilihKelompok && !$adaKelompok,
    'perluPilihAngkatan' => $bisaPilihKelompok && !$adaAngkatan,
    'perluPilihKelas' => $bisaPilihKelompok && $adaAngkatan && !$adaKelas,
    'kelompokBelumDipetakan' => $modeEdit && !$adaKelompok && !$bisaPilihKelompok,
    'opsiAngkatan' => dataOpsi(['' => 'Pilih angkatan'] + PILIHAN_ANGKATAN, $angkatanTerpilih),
    'opsiKelas' => dataOpsi(['' => 'Pilih kelas'] + PILIHAN_KELAS, $kelasTerpilih),
    'angkatanTerpilih' => $angkatanTerpilih,
    'namaAngkatan' => PILIHAN_ANGKATAN[$angkatanTerpilih] ?? '',
    'kelasTerpilih' => $kelasTerpilih,
    'adaMataKuliah' => (bool) $daftarMk,
    'opsiMk' => dataOpsi($opsiMk, $nilai['mata_kuliah_id']),
    'nilai' => $nilai,
    'galat' => $galat,
    'adaGalat' => (bool) $galat,
    'alamatBatal' => $modeEdit ? url($folder . 'tugas-detail.php?id=' . $idTugas) : url($folder . 'tugas.php'),
    // Lampiran yang sudah ada (mode edit): bisa dihapus atau diganti.
    'lampiranSaatIni' => $modeEdit && $tugas['lampiran_file'] ? [
        'jenis' => labelJenisFile($tugas['lampiran_mime']),
        'nama' => $tugas['lampiran_nama'],
        'ukuran' => formatUkuran($tugas['lampiran_ukuran']),
    ] : null,
]);
