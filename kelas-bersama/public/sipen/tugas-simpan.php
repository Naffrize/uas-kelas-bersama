<?php
// =====================================================================
// public/sipen/tugas-simpan.php — simpan tugas kelas (khusus SIPEN)
// Sipen = mahasiswa pengurus kelas yang ditunjuk admin. Halaman ini memakai logika
// yang SAMA dengan public/admin/tugas-simpan.php agar kode tidak disalin dua kali:
//   - wajibPengelola() hanya menerima peran sipen bila dibuka lewat folder sipen/,
//   - cakupanKelola() membatasi semua data ke angkatan + kelas sipen.
// =====================================================================
require __DIR__ . '/../admin/tugas-simpan.php';
