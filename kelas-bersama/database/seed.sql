-- =====================================================================
-- Kelas Bersama — data contoh (seed)
-- Impor SETELAH database/schema.sql.
--
-- Skala satu angkatan: setiap mata kuliah dipetakan ke satu angkatan + kelas.
-- Seed ini berisi 4 mata kuliah untuk Angkatan 25 kelas D (kelas utama data demo)
-- dan kelas B (contoh kelas lain). Kodenya sama, karena kode cukup unik di dalam
-- satu kelas. TANPA akun:
--   - akun admin dibuat lewat: php tools/buat-admin.php
--   - akun mahasiswa dibuat lewat halaman registrasi
--   - akun dosen dibuat admin; sipen ditunjuk admin dari akun mahasiswa
-- dibuat_oleh = NULL menandakan data berasal dari seed, bukan dari admin.
--
-- AMAN DIGABUNG & dijalankan ulang: mata kuliah yang sudah ada (kode + angkatan +
-- kelas sama) tidak digandakan dan tidak dihapus; hanya nama & deskripsinya
-- diperbarui (kapasitas, warna, tugas, dan anggotanya tidak disentuh).
-- =====================================================================

USE uas_kelas_bersama;

INSERT INTO mata_kuliah (kode, nama, deskripsi, kapasitas, angkatan, kelas, warna, dibuat_oleh) VALUES
    ('IF-RPL',      'Rekayasa Perangkat Lunak',
     'Analisis kebutuhan, perancangan, implementasi, dan pengujian perangkat lunak secara terstruktur.',
     40, '25', 'D', 'hijau', NULL),
    ('IF-BASDAT',   'Basis Data',
     'Perancangan ERD, normalisasi, dan query SQL untuk mengelola data aplikasi.',
     40, '25', 'D', 'biru', NULL),
    ('IF-STRUKDAT', 'Struktur Data',
     'Array, linked list, stack, queue, tree, dan graph beserta penerapannya.',
     40, '25', 'D', 'terakota', NULL),
    ('IF-PWEB',     'Pemrograman Web',
     'Membangun aplikasi web dengan HTML, CSS, PHP, dan MySQL yang aman.',
     40, '25', 'D', 'emas', NULL),
    ('IF-RPL',      'Rekayasa Perangkat Lunak',
     'Analisis kebutuhan, perancangan, implementasi, dan pengujian perangkat lunak secara terstruktur.',
     40, '25', 'B', 'hijau', NULL),
    ('IF-BASDAT',   'Basis Data',
     'Perancangan ERD, normalisasi, dan query SQL untuk mengelola data aplikasi.',
     40, '25', 'B', 'biru', NULL),
    ('IF-STRUKDAT', 'Struktur Data',
     'Array, linked list, stack, queue, tree, dan graph beserta penerapannya.',
     40, '25', 'B', 'terakota', NULL),
    ('IF-PWEB',     'Pemrograman Web',
     'Membangun aplikasi web dengan HTML, CSS, PHP, dan MySQL yang aman.',
     40, '25', 'B', 'emas', NULL)
ON DUPLICATE KEY UPDATE
    nama      = VALUES(nama),
    deskripsi = VALUES(deskripsi);
