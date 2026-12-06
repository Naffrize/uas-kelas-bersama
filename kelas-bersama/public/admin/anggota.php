<?php
// =====================================================================
// public/admin/anggota.php — LOGIKA anggota & persetujuan (F-22..F-24)
// Tampilan (HTML): app/tampilan/admin/anggota.html (desain 27 + tab Menunggu/Disetujui; modal m10).
// Tombol Setujui / Tolak / Keluarkan dikirim ke anggota-aksi.php.
// Dipakai admin (semua mata kuliah) dan sipen (sipen/anggota.php: hanya pengajuan
// ke mata kuliah angkatan + kelasnya, lihat cakupanKelola()).
// =====================================================================

// ===== BAGIAN 1: KEAMANAN & GUARD =====
require __DIR__ . '/../../app/keamanan.php';
require __DIR__ . '/../../app/auth.php';
$pengguna = wajibPengelola();
$folder = folderKelola($pengguna); // "admin/" atau "sipen/"
$adalahSipenAnggota = $pengguna['peran'] === 'sipen';

// ===== BAGIAN 2: FILTER (GET: tab, mk, q, hal) =====
$tab = ambilGet('tab') === 'disetujui' ? 'disetujui' : 'menunggu';
$idMk = ambilId(ambilGet('mk'));
$cari = mb_substr(ambilGet('q'), 0, 100);
$daftarMk = mataKuliahKelola($pengguna); // sipen: hanya mata kuliah kelasnya
$mataKuliahPilihan = null;
$opsiMk = ['' => 'Semua mata kuliah'];
foreach ($daftarMk as $baris) {
    $opsiMk[$baris['id']] = labelMataKuliah($baris);
    if ((int) $baris['id'] === $idMk) {
        $mataKuliahPilihan = $baris;
    }
}
if ($mataKuliahPilihan === null) {
    $idMk = 0;
}

// Kondisi WHERE dari potongan SQL tetap; nilai pengguna tetap lewat tanda ?.
// Kondisi pertama = cakupan pengelola (admin: semua, sipen: angkatan + kelasnya).
[$cakupan, $parameter] = cakupanKelola($pengguna);
$kondisi = [$cakupan];
if ($idMk > 0) {
    $kondisi[] = 'p.mata_kuliah_id = ?';
    $parameter[] = $idMk;
}
if ($cari !== '') {
    $pola = '%' . addcslashes($cari, '%_\\') . '%';
    $kondisi[] = '(u.nama LIKE ? OR u.email LIKE ?)';
    array_push($parameter, $pola, $pola);
}
$where = implode(' AND ', $kondisi);

// ===== BAGIAN 3: JUMLAH PER TAB & DAFTAR =====
$jumlahTab = jalankan("SELECT p.status, COUNT(*) FROM pendaftaran p JOIN pengguna u ON u.id = p.pengguna_id
    JOIN mata_kuliah mk ON mk.id = p.mata_kuliah_id
    WHERE $where AND p.status IN ('menunggu', 'disetujui') GROUP BY p.status", $parameter)->fetchAll(PDO::FETCH_KEY_PAIR);
$paginasi = paginasi((int) ($jumlahTab[$tab] ?? 0), max(1, ambilId(ambilGet('hal'))), 15);
$daftarAnggota = jalankan("SELECT p.id, p.pengguna_id, p.status, p.diajukan, p.diputuskan, u.nama, u.email, u.foto, mk.nama AS mk_nama, mk.kode AS mk_kode, mk.warna AS mk_warna,
        mk.angkatan AS mk_angkatan, mk.kelas AS mk_kelas
    FROM pendaftaran p
    JOIN pengguna u ON u.id = p.pengguna_id
    JOIN mata_kuliah mk ON mk.id = p.mata_kuliah_id
    WHERE $where AND p.status = ?
    ORDER BY " . ($tab === 'menunggu' ? 'p.diajukan ASC, p.id ASC' : 'u.nama ASC, mk.nama ASC') . '
    LIMIT ? OFFSET ?', array_merge($parameter, [$tab, $paginasi['perHalaman'], $paginasi['offset']]))->fetchAll();

// ===== BAGIAN 4: TEKS BANNER (mata kuliah terpilih atau semua) =====
if ($mataKuliahPilihan) {
    $anggotaAktif = jumlahAnggotaDisetujui($idMk);
    $sisaTempat = max(0, (int) $mataKuliahPilihan['kapasitas'] - $anggotaAktif);
    $subjudul = $mataKuliahPilihan['nama'] . ' · ' . $anggotaAktif . ' dari ' . $mataKuliahPilihan['kapasitas'] . ' tempat terisi';
    $teksBanner = $sisaTempat . ' tempat tersedia. Kode MK ' . $mataKuliahPilihan['kode'] . '.';
} else {
    [$cakupanBanner, $parameterBanner] = cakupanKelola($pengguna);
    $anggotaAktif = (int) jalankan("SELECT COUNT(DISTINCT p.pengguna_id) FROM pendaftaran p
        JOIN mata_kuliah mk ON mk.id = p.mata_kuliah_id
        WHERE p.status = 'disetujui' AND $cakupanBanner", $parameterBanner)->fetchColumn();
    $subjudul = ($adalahSipenAnggota ? namaKelompok($pengguna['angkatan'], $pengguna['kelas']) : 'Semua mata kuliah')
        . ' · ' . count($daftarMk) . ' mata kuliah';
    $teksBanner = jumlahPengajuanMenunggu($pengguna) . ' pengajuan menunggu persetujuan di '
        . ($adalahSipenAnggota ? 'mata kuliah kelasmu.' : 'semua mata kuliah.');
}

// Parameter tautan tab & alamat kembali setelah aksi (filter tetap).
$parameterDasar = array_filter(['mk' => $idMk, 'q' => $cari], fn ($nilai) => $nilai !== '' && $nilai !== 0);
$daftarTab = [];
foreach (['menunggu' => 'Menunggu', 'disetujui' => 'Disetujui'] as $kunciTab => $labelTab) {
    $daftarTab[] = [
        'label' => $labelTab,
        'alamat' => url(tautan($folder . 'anggota.php', $parameterDasar + ['tab' => $kunciTab])),
        'aktif' => $tab === $kunciTab,
        'jumlah' => (int) ($jumlahTab[$kunciTab] ?? 0),
    ];
}
$barisAnggota = [];
foreach ($daftarAnggota as $baris) {
    $barisAnggota[] = [
        'id' => (int) $baris['id'],
        // Baris milik sipen sendiri: tanpa tombol aksi (diputuskan admin).
        'milikSendiri' => (int) $baris['pengguna_id'] === $pengguna['id'],
        'avatar' => dataAvatar($baris),
        'nama' => $baris['nama'],
        'email' => $baris['email'],
        'mkNama' => $baris['mk_nama'],
        'mkKode' => $baris['mk_kode'],
        'mkKelas' => $baris['mk_angkatan'] !== null && $baris['mk_kelas'] !== null ? $baris['mk_angkatan'] . $baris['mk_kelas'] : '',
        'mkWarna' => warnaMatkul($baris['mk_warna']),
        'tanggal' => formatTanggalIndo($tab === 'menunggu' ? $baris['diajukan'] : $baris['diputuskan']),
    ];
}

// ===== BAGIAN 5: TAMPILKAN HTML =====
tampilkanHalaman('admin/anggota', [
    'judulHalaman' => 'Anggota',
    'menuAktif' => $adalahSipenAnggota ? 'kelola-anggota' : 'anggota',
    'pengguna' => $pengguna,
    'tab' => $tab,
    'tabMenunggu' => $tab === 'menunggu',
    'cari' => $cari,
    'adaCari' => $cari !== '',
    'opsiMk' => dataOpsi($opsiMk, $idMk ?: ''),
    'daftarTab' => $daftarTab,
    'adaAnggota' => (bool) $barisAnggota,
    'daftarAnggota' => $barisAnggota,
    'anggotaAktif' => $anggotaAktif,
    'subjudul' => $subjudul,
    'teksBanner' => $teksBanner,
    'alamatIni' => tautan($folder . 'anggota.php', $parameterDasar + ['tab' => $tab] + ($paginasi['hal'] > 1 ? ['hal' => $paginasi['hal']] : [])),
    'paginasi' => dataPaginasi($paginasi, $folder . 'anggota.php', $parameterDasar + ['tab' => $tab], $tab === 'menunggu' ? 'pengajuan' : 'anggota'),
]);
