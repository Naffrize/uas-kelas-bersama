<?php
require __DIR__ . '/../../app/keamanan.php';
require __DIR__ . '/../../app/auth.php';
require_once __DIR__ . '/../../app/helper.php';

$pengguna = wajibAdmin();

$daftarDosen = db()->query("SELECT id, nama, email, dibuat
    FROM pengguna
    WHERE peran = 'dosen'
    ORDER BY nama ASC")->fetchAll();

tampilkanHalaman('admin/dosen', [
    'judulHalaman' => 'Kelola akun dosen',
    'menuAktif' => 'dosen',
    'pengguna' => $pengguna,
    'daftarDosen' => $daftarDosen,
    'adaDosen' => (bool) $daftarDosen,
    'jumlahDosen' => count($daftarDosen),
]);
