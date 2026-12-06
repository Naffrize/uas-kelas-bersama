<?php
// =====================================================================
// public/unduh.php — satu-satunya jalan mengunduh file di storage/ (aturan keamanan no. 9)
// Diagram 9: login → ambil data → 404 bila tidak ada → periksa hak → kirim file.
//   unduh.php?jenis=lampiran&tugas=ID                 (lampiran referensi tugas)
//   unduh.php?jenis=hasil&tugas=ID&mhs=ID             (hasil kerja mahasiswa)
//   ...&mode=preview                                  (PDF/gambar dibuka di tab, bukan diunduh)
// Hak akses:
//   admin     : semua file.
//   dosen     : lampiran & hasil kerja mata kuliah yang ditugaskan kepadanya.
//   sipen     : lampiran tugas kelasnya; hasil kerja hanya miliknya sendiri.
//   mahasiswa : lampiran mata kuliah yang disetujui; hasil kerja hanya miliknya (U-13 → 403).
// =====================================================================

// ===== BAGIAN 1: KEAMANAN & GUARD =====
require __DIR__ . '/../app/keamanan.php';
require __DIR__ . '/../app/auth.php';
require __DIR__ . '/../app/upload.php';

$pengguna = wajibLogin();
$peran = $pengguna['peran'];
$adalahAdminUnduh = $peran === 'admin';
$adalahDosenUnduh = $peran === 'dosen';

$jenis = ambilGet('jenis');
$idTugas = ambilId(ambilGet('tugas'));

if (!in_array($jenis, ['lampiran', 'hasil'], true) || $idTugas === 0) {
    tidakDitemukan('File tidak ditemukan.');
}

// ===== BAGIAN 2A: LAMPIRAN TUGAS =====
if ($jenis === 'lampiran') {
    $query = db()->prepare('SELECT t.mata_kuliah_id, t.lampiran_file AS file, t.lampiran_nama AS nama, t.lampiran_mime AS mime,
            mk.angkatan, mk.kelas
        FROM tugas t JOIN mata_kuliah mk ON mk.id = t.mata_kuliah_id WHERE t.id = ?');
    $query->execute([$idTugas]);
    $data = $query->fetch();

    if (!$data || !$data['file']) {
        tidakDitemukan('File lampiran tidak ditemukan.');
    }

    // Sipen boleh membuka lampiran tugas kelasnya walau tidak mengikuti mata kuliah itu.
    $lampiranKelasSipen = $peran === 'sipen'
        && $data['angkatan'] !== null && $data['kelas'] !== null
        && $data['angkatan'] === $pengguna['angkatan'] && $data['kelas'] === $pengguna['kelas'];

    if (!$adalahAdminUnduh && !$lampiranKelasSipen) {
        if ($adalahDosenUnduh) {
            $query = db()->prepare('SELECT 1 FROM dosen_mata_kuliah WHERE dosen_id = ? AND mata_kuliah_id = ?');
            $query->execute([$pengguna['id'], $data['mata_kuliah_id']]);
        } else {
            $query = db()->prepare("SELECT 1 FROM pendaftaran WHERE pengguna_id = ? AND mata_kuliah_id = ? AND status = 'disetujui'");
            $query->execute([$pengguna['id'], $data['mata_kuliah_id']]);
        }

        if (!$query->fetchColumn()) {
            tampilkanGalat(403, 'Akses ditolak', 'Anda tidak memiliki akses ke file mata kuliah ini.');
        }
    }

// ===== BAGIAN 2B: HASIL KERJA MAHASISWA =====
} else {
    $idMahasiswa = ambilId(ambilGet('mhs'));

    if ($idMahasiswa === 0) {
        tidakDitemukan('File tidak ditemukan.');
    }

    // Mahasiswa & sipen hanya boleh mengunduh hasil kerjanya sendiri (ID dibandingkan dengan session).
    if (!$adalahAdminUnduh && !$adalahDosenUnduh && $idMahasiswa !== (int) $pengguna['id']) {
        tampilkanGalat(403, 'Akses ditolak', 'Hasil kerja hanya dapat diunduh oleh pemiliknya, dosen pengampu, dan admin.');
    }

    $query = db()->prepare('SELECT t.mata_kuliah_id, tm.hasil_file AS file, tm.hasil_nama AS nama, tm.hasil_mime AS mime
        FROM tugas_mahasiswa tm JOIN tugas t ON t.id = tm.tugas_id
        WHERE tm.tugas_id = ? AND tm.pengguna_id = ?');
    $query->execute([$idTugas, $idMahasiswa]);
    $data = $query->fetch();

    if (!$data || !$data['file']) {
        tidakDitemukan('File hasil kerja tidak ditemukan.');
    }

    // Dosen hanya boleh mengakses hasil dari mata kuliah yang ditugaskan.
    if ($adalahDosenUnduh) {
        $query = db()->prepare('SELECT 1 FROM dosen_mata_kuliah WHERE dosen_id = ? AND mata_kuliah_id = ?');
        $query->execute([$pengguna['id'], $data['mata_kuliah_id']]);

        if (!$query->fetchColumn()) {
            tampilkanGalat(403, 'Akses ditolak', 'Anda tidak ditugaskan pada mata kuliah ini.');
        }
    }

    // F-24: hasil kerja hanya dapat diakses selama pemiliknya masih anggota yang disetujui
    // (mahasiswa yang dikeluarkan kehilangan akses; dosen hanya melihat anggota aktif).
    if (!$adalahAdminUnduh) {
        $query = db()->prepare("SELECT 1 FROM pendaftaran WHERE pengguna_id = ? AND mata_kuliah_id = ? AND status = 'disetujui'");
        $query->execute([$idMahasiswa, $data['mata_kuliah_id']]);

        if (!$query->fetchColumn()) {
            tampilkanGalat(403, 'Akses ditolak', 'Mahasiswa tidak memiliki pendaftaran yang disetujui pada mata kuliah ini.');
        }
    }
}

// ===== BAGIAN 3: VALIDASI FILE FISIK =====
$path = pathFileUnggahan($jenis, $data['file']);

if ($path === null) {
    tidakDitemukan('File fisik tidak ditemukan di server.');
}

// ===== BAGIAN 4: KIRIM FILE =====
// Content-Type dari database (hasil finfo saat unggah, bukan dari nama file) + nosniff.
$mime = array_key_exists($data['mime'], MIME_DOKUMEN)
    ? $data['mime']
    : 'application/octet-stream';

$namaAscii = preg_replace('/[^A-Za-z0-9._ -]/', '_', $data['nama']) ?: 'file';

// Pratinjau hanya diperbolehkan untuk PDF dan gambar.
$modePratinjau = ambilGet('mode') === 'preview';

$bisaPratinjau = in_array($mime, [
    'application/pdf',
    'image/jpeg',
    'image/png',
    'image/webp',
], true);

// File yang tidak mendukung pratinjau tetap diunduh.
$disposisi = $modePratinjau && $bisaPratinjau
    ? 'inline'
    : 'attachment';

header('Content-Type: ' . $mime);
header('Content-Length: ' . filesize($path));
header(
    'Content-Disposition: ' . $disposisi .
    '; filename="' . $namaAscii .
    '"; filename*=UTF-8\'\'' . rawurlencode($data['nama'])
);
header('X-Content-Type-Options: nosniff');
header('Cache-Control: private, no-store');

readfile($path);
exit;