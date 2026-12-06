<?php
// =====================================================================
// public/index.php — pintu masuk aplikasi
// Belum login → BERANDA (landing page: penjelasan & alasan website, tombol Masuk/Daftar).
// Sudah login  → mahasiswa tanpa kelas ke pilih-kelompok.php; selainnya ke dashboard peran.
// Tampilan (HTML): app/tampilan/beranda.html.
// (Pemeriksaan instalasi tetap tersedia di cek-koneksi.php, khusus localhost.)
// =====================================================================
require __DIR__ . '/../app/keamanan.php';
require __DIR__ . '/../app/auth.php';

$pengguna = penggunaSaatIni() ?? masukDariCookieIngat();
if ($pengguna !== null) {
    redirect303(halamanAwalPengguna($pengguna));
}

tampilkanHalaman('beranda', [
    'judulHalaman' => 'Beranda',
    'tataLetak' => 'tamu',   // tanpa sidebar; angka ringkasPanel dari database disiapkan otomatis
    'diBeranda' => true,
]);
