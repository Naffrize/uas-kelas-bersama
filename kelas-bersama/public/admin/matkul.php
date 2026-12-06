<?php
// =====================================================================
// public/admin/matkul.php — LOGIKA kelola mata kuliah (F-10..F-13)
// Tampilan (HTML): app/tampilan/admin/matkul.html (desain 26 "Kelas" → "Mata kuliah";
// modal m06 buat, m07 edit, m08 hapus, m13 tersimpan).
// Form dikirim ke matkul-simpan.php, matkul-hapus.php, dan dosen-penugasan.php (dosen pengampu).
// =====================================================================

// ===== BAGIAN 1: KEAMANAN & GUARD =====
require __DIR__ . '/../../app/keamanan.php';
require __DIR__ . '/../../app/auth.php';
$pengguna = wajibAdmin();

// ===== BAGIAN 2: FILTER KELAS (skala satu angkatan: banyak kelas, banyak kartu) =====
// GET kelompok = "25A" (angkatan + kelas), "belum" (belum dipetakan), atau kosong (semua).
$opsiKelompok = ['' => 'Semua kelas'];
foreach (db()->query('SELECT DISTINCT angkatan, kelas FROM mata_kuliah
        WHERE angkatan IS NOT NULL AND kelas IS NOT NULL ORDER BY angkatan, kelas')->fetchAll() as $baris) {
    $opsiKelompok[$baris['angkatan'] . $baris['kelas']] = namaKelompok($baris['angkatan'], $baris['kelas']);
}
$opsiKelompok['belum'] = 'Belum dipetakan';
$kelompok = ambilGet('kelompok');
if (!array_key_exists($kelompok, $opsiKelompok)) {
    $kelompok = '';
}
[$kondisiKelompok, $parameterKelompok] = match (true) {
    $kelompok === '' => ['1 = 1', []],
    $kelompok === 'belum' => ['(mk.angkatan IS NULL OR mk.kelas IS NULL)', []],
    default => ['mk.angkatan = ? AND mk.kelas = ?', [substr($kelompok, 0, 2), substr($kelompok, 2, 1)]],
};

// ===== BAGIAN 3: DAFTAR MATA KULIAH + JUMLAH ANGGOTA/PENGAJUAN/TUGAS =====
$daftarMataKuliah = jalankan("SELECT mk.id, mk.kode, mk.nama, mk.deskripsi, mk.kapasitas, mk.angkatan, mk.kelas, mk.warna,
        (SELECT COUNT(*) FROM pendaftaran p WHERE p.mata_kuliah_id = mk.id AND p.status = 'disetujui') AS jumlah_anggota,
        (SELECT COUNT(*) FROM pendaftaran p WHERE p.mata_kuliah_id = mk.id AND p.status = 'menunggu') AS jumlah_menunggu,
        (SELECT COUNT(*) FROM tugas t WHERE t.mata_kuliah_id = mk.id) AS jumlah_tugas
    FROM mata_kuliah mk
    WHERE $kondisiKelompok
    ORDER BY mk.angkatan IS NULL, mk.angkatan, mk.kelas, mk.nama", $parameterKelompok)->fetchAll();

$kartu = [];
foreach ($daftarMataKuliah as $baris) {
    $kartu[] = [
        'id' => (int) $baris['id'],
        'kode' => $baris['kode'],
        'nama' => $baris['nama'],
        'deskripsi' => $baris['deskripsi'],
        'kapasitas' => (int) $baris['kapasitas'],
        'angkatan' => $baris['angkatan'],
        'kelas' => $baris['kelas'],
        'pemetaan' => namaKelompok($baris['angkatan'], $baris['kelas'], 'Pemetaan angkatan dan kelas belum diatur'),
        'warna' => warnaMatkul($baris['warna']),
        'jumlahAnggota' => (int) $baris['jumlah_anggota'],
        'jumlahMenunggu' => (int) $baris['jumlah_menunggu'],
        'jumlahTugas' => (int) $baris['jumlah_tugas'],
        'penuh' => (int) $baris['jumlah_anggota'] >= (int) $baris['kapasitas'],
        // idMatkul ikut di setiap baris dosen untuk form "Lepas" (di dalam perulangan, {{id}} = id dosen).
        'daftarDosen' => array_map(
            fn ($dosen) => $dosen + ['idMatkul' => (int) $baris['id']],
            dosenUntukMataKuliah((int) $baris['id'])
        ),
    ];
}

// ===== BAGIAN 4: DATA MODAL FORM (buat & edit) =====
// Bila validasi di matkul-simpan.php gagal, modal yang sama dibuka lagi dengan isian lama.
$formLama = ambilFormLama();
$siapkanForm = function (string $idModal, ?array $mataKuliah) use ($formLama): array {
    $namaForm = $mataKuliah ? 'matkul-' . $mataKuliah['id'] : 'matkul-baru';
    $dariFormLama = $formLama['nama'] === $namaForm;
    $nilai = $dariFormLama ? $formLama['nilai'] : [
        'nama' => $mataKuliah['nama'] ?? '',
        'kode' => $mataKuliah['kode'] ?? '',
        'deskripsi' => $mataKuliah['deskripsi'] ?? '',
        'kapasitas' => (string) ($mataKuliah['kapasitas'] ?? 40),
        'angkatan' => $mataKuliah['angkatan'] ?? '',
        'kelas' => $mataKuliah['kelas'] ?? '',
        'warna' => $mataKuliah['warna'] ?? 'emas',
    ];
    return [
        'idModal' => $idModal,
        'mataKuliah' => $mataKuliah,
        'bukaSaatMuat' => $dariFormLama,
        'galat' => $dariFormLama ? $formLama['galat'] : [],
        'nilai' => $nilai,
        'opsiAngkatan' => dataOpsi(['' => 'Pilih angkatan'] + PILIHAN_ANGKATAN, $nilai['angkatan']),
        'opsiKelas' => dataOpsi(['' => 'Pilih kelas'] + PILIHAN_KELAS, $nilai['kelas']),
        // Pilihan warna kartu (radio bergambar bulatan warna).
        'pilihanWarna' => dataOpsi(WARNA_MATKUL, warnaMatkul($nilai['warna'] ?? 'emas')),
    ];
};
$daftarModalForm = [$siapkanForm('modal-buat-matkul', null)];
foreach ($kartu as $baris) {
    $daftarModalForm[] = $siapkanForm('modal-edit-matkul-' . $baris['id'], $baris);
}

$daftarDosenGlobal = daftarAkunDosen(); // pilihan dosen di setiap kartu

// ===== BAGIAN 5: TAMPILKAN HTML =====
tampilkanHalaman('admin/matkul', [
    'judulHalaman' => 'Mata kuliah',
    'menuAktif' => 'matkul',
    'pengguna' => $pengguna,
    'jumlahMataKuliah' => count($kartu),
    'opsiKelompok' => dataOpsi($opsiKelompok, $kelompok),
    'adaFilterKelompok' => $kelompok !== '',
    'adaMataKuliah' => (bool) $kartu,
    'daftarMataKuliah' => $kartu,
    'daftarDosenGlobal' => $daftarDosenGlobal,
    'adaDosenGlobal' => (bool) $daftarDosenGlobal,
    'daftarModalForm' => $daftarModalForm,
]);



