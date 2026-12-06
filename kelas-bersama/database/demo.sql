-- =====================================================================
-- Kelas Bersama — data DEMO untuk presentasi (ROADMAP Fase 9)
-- Impor SETELAH schema.sql dan seed.sql (butuh mata kuliah contoh Angkatan 25 kelas D & B).
--
-- JANGAN diimpor di server publik: kata sandi akun demo tercantum di README.
--   Admin     : admin@demo.kelasbersama.test  / admin12345
--   Dosen     : dosen@demo.kelasbersama.test  / dosen12345
--   Sipen     : aditya@demo.kelasbersama.test / mahasiswa123  (pengurus Angkatan 25 kelas D)
--   Mahasiswa : nadia@demo.kelasbersama.test  / mahasiswa123
--               (salsabila, raka, dimas — kelas D; intan — kelas B; sandi sama)
--
-- AMAN DIGABUNG dengan database yang sudah berisi data (termasuk data demo versi lama):
-- file ini TIDAK MENGHAPUS apa pun. Akun, pendaftaran, tugas, progres, dan dosen pengampu
-- hanya ditambahkan bila belum ada; yang sudah ada dibiarkan (kata sandi, kelas, progres,
-- dan unggahan tidak ditimpa). Karena itu file ini juga aman diimpor berulang kali.
-- Deadline tugas dihitung dari tanggal impor PERTAMA. Untuk demo yang benar-benar baru,
-- impor ulang schema.sql → seed.sql → demo.sql (menghapus semua data).
-- Tidak ada file unggahan di data demo (file asli tidak ikut di-commit).
-- =====================================================================

USE uas_kelas_bersama;
SET time_zone = '+08:00'; -- WITA, sama dengan aplikasi

-- ---------------------------------------------------------------------
-- 1. Akun demo (hash bcrypt dari password_hash())
--    Aditya = sipen (mahasiswa pengurus kelas 25-D), tetap punya progres pribadi.
--    Dosen hanya memantau mata kuliah yang ditugaskan kepadanya (bagian 5).
--    Akun yang sudah ada: hanya angkatan/kelas yang masih kosong yang diisi, dan
--    Aditya dinaikkan menjadi sipen bila masih mahasiswa biasa.
-- ---------------------------------------------------------------------
INSERT INTO pengguna (nama, email, password_hash, peran, angkatan, kelas) VALUES
    ('Rizky Pratama',   'admin@demo.kelasbersama.test',     '$2y$10$GFkBldW9H55raDTG7Yj3jeyZ9LQHog21tB/ALu0LZbOGdFqP1lX9q', 'admin',     NULL, NULL),
    ('Hendra Wijaya',   'dosen@demo.kelasbersama.test',     '$2y$10$.20qtdKSGhErz/RL1x14veXuhNuZVX37dwPcjbwdRgdK0VCrO10rO', 'dosen',     NULL, NULL),
    ('Nadia Putri',     'nadia@demo.kelasbersama.test',     '$2y$10$V.bW7hp6HnG/.oG3nTZqeOhG/gcQ20aMv2fVULvf7WSpNXl9nkVV6', 'mahasiswa', '25', 'D'),
    ('Aditya Nugraha',  'aditya@demo.kelasbersama.test',    '$2y$10$V.bW7hp6HnG/.oG3nTZqeOhG/gcQ20aMv2fVULvf7WSpNXl9nkVV6', 'sipen',     '25', 'D'),
    ('Salsabila Zahra', 'salsabila@demo.kelasbersama.test', '$2y$10$V.bW7hp6HnG/.oG3nTZqeOhG/gcQ20aMv2fVULvf7WSpNXl9nkVV6', 'mahasiswa', '25', 'D'),
    ('Raka Pratama',    'raka@demo.kelasbersama.test',      '$2y$10$V.bW7hp6HnG/.oG3nTZqeOhG/gcQ20aMv2fVULvf7WSpNXl9nkVV6', 'mahasiswa', '25', 'D'),
    ('Dimas Saputra',   'dimas@demo.kelasbersama.test',     '$2y$10$V.bW7hp6HnG/.oG3nTZqeOhG/gcQ20aMv2fVULvf7WSpNXl9nkVV6', 'mahasiswa', '25', 'D'),
    ('Intan Maharani',  'intan@demo.kelasbersama.test',     '$2y$10$V.bW7hp6HnG/.oG3nTZqeOhG/gcQ20aMv2fVULvf7WSpNXl9nkVV6', 'mahasiswa', '25', 'B')
ON DUPLICATE KEY UPDATE
    angkatan = COALESCE(angkatan, VALUES(angkatan)),
    kelas    = COALESCE(kelas, VALUES(kelas)),
    peran    = IF(peran = 'mahasiswa' AND VALUES(peran) = 'sipen', 'sipen', peran);

SET @admin    = (SELECT id FROM pengguna WHERE email = 'admin@demo.kelasbersama.test');
SET @dosen    = (SELECT id FROM pengguna WHERE email = 'dosen@demo.kelasbersama.test');
SET @nadia    = (SELECT id FROM pengguna WHERE email = 'nadia@demo.kelasbersama.test');
SET @aditya   = (SELECT id FROM pengguna WHERE email = 'aditya@demo.kelasbersama.test');
SET @salsa    = (SELECT id FROM pengguna WHERE email = 'salsabila@demo.kelasbersama.test');
SET @raka     = (SELECT id FROM pengguna WHERE email = 'raka@demo.kelasbersama.test');
SET @dimas    = (SELECT id FROM pengguna WHERE email = 'dimas@demo.kelasbersama.test');

-- Mata kuliah Angkatan 25 kelas D (kelas utama: Nadia dkk.) dan kelas B (contoh kelas lain).
SET @rpl      = (SELECT id FROM mata_kuliah WHERE kode = 'IF-RPL'      AND angkatan = '25' AND kelas = 'D');
SET @basdat   = (SELECT id FROM mata_kuliah WHERE kode = 'IF-BASDAT'   AND angkatan = '25' AND kelas = 'D');
SET @strukdat = (SELECT id FROM mata_kuliah WHERE kode = 'IF-STRUKDAT' AND angkatan = '25' AND kelas = 'D');
SET @pweb     = (SELECT id FROM mata_kuliah WHERE kode = 'IF-PWEB'     AND angkatan = '25' AND kelas = 'D');
SET @pweb_b   = (SELECT id FROM mata_kuliah WHERE kode = 'IF-PWEB'     AND angkatan = '25' AND kelas = 'B');

-- ---------------------------------------------------------------------
-- 2. Pendaftaran dengan berbagai status (menunggu, disetujui, ditolak, dikeluarkan)
--    Mata kuliah dicari dari KODE + KELAS AKUN mahasiswanya, sehingga pengajuan selalu
--    cocok dengan kelasnya. Intan (kelas B) hanya punya pengajuan menunggu → contoh
--    empty state dashboard (F-25). INSERT IGNORE: pendaftaran yang sudah ada dibiarkan.
--    Kolom jam: berapa jam lalu diajukan / diputuskan (NULL = belum diputuskan).
-- ---------------------------------------------------------------------
INSERT IGNORE INTO pendaftaran (pengguna_id, mata_kuliah_id, status, diajukan, diputuskan, diputuskan_oleh)
SELECT u.id, mk.id, d.status,
       NOW() - INTERVAL d.jam_ajukan HOUR,
       IF(d.jam_putus IS NULL, NULL, NOW() - INTERVAL d.jam_putus HOUR),
       IF(d.jam_putus IS NULL, NULL, @admin)
FROM (
    SELECT 'nadia' AS akun, 'IF-RPL' AS kode, 'disetujui' AS status, 336 AS jam_ajukan, 312 AS jam_putus
    UNION ALL SELECT 'nadia',     'IF-BASDAT',   'disetujui',   336, 312
    UNION ALL SELECT 'nadia',     'IF-PWEB',     'disetujui',   288, 288
    UNION ALL SELECT 'nadia',     'IF-STRUKDAT', 'menunggu',     24, NULL
    UNION ALL SELECT 'aditya',    'IF-PWEB',     'disetujui',   312, 288
    UNION ALL SELECT 'aditya',    'IF-RPL',      'disetujui',   312, 288
    UNION ALL SELECT 'aditya',    'IF-BASDAT',   'disetujui',   312, 288
    UNION ALL SELECT 'aditya',    'IF-STRUKDAT', 'disetujui',   312, 264
    UNION ALL SELECT 'salsabila', 'IF-RPL',      'disetujui',   240, 216
    UNION ALL SELECT 'salsabila', 'IF-PWEB',     'menunggu',     48, NULL
    UNION ALL SELECT 'raka',      'IF-BASDAT',   'disetujui',   264, 240
    UNION ALL SELECT 'raka',      'IF-STRUKDAT', 'ditolak',     144, 120
    UNION ALL SELECT 'dimas',     'IF-PWEB',     'menunggu',      3, NULL
    UNION ALL SELECT 'dimas',     'IF-RPL',      'dikeluarkan', 288, 48
    UNION ALL SELECT 'intan',     'IF-RPL',      'menunggu',      5, NULL
) d
JOIN pengguna u ON u.email = CONCAT(d.akun, '@demo.kelasbersama.test')
JOIN mata_kuliah mk ON mk.kode = d.kode AND mk.angkatan = u.angkatan AND mk.kelas = u.kelas;

-- ---------------------------------------------------------------------
-- 3. Sepuluh tugas kelas 25-D (dua sudah lewat deadline, satu deadline hari ini)
--    Kolom persiapan: satu poin per baris (\n). Tugas dengan judul yang sama di
--    mata kuliah yang sama tidak ditambahkan lagi (aman digabung & diulang).
-- ---------------------------------------------------------------------
INSERT INTO tugas (mata_kuliah_id, judul, deskripsi, persiapan, deadline, dibuat_oleh, dibuat)
SELECT d.mk, d.judul, d.deskripsi, d.persiapan, d.deadline, d.pembuat, d.dibuat
FROM (
    SELECT @rpl AS mk, 'Analisis kebutuhan sistem' AS judul,
        'Susun analisis kebutuhan untuk aplikasi perpustakaan kampus. Identifikasi kebutuhan fungsional, nonfungsional, dan aktor utama.' AS deskripsi,
        'Daftar kebutuhan pengguna\nDiagram use case dan skenario\nRingkasan hasil diskusi kelompok' AS persiapan,
        TIMESTAMP(CURDATE(), '23:59:00') AS deadline, @admin AS pembuat, NOW() - INTERVAL 2 DAY AS dibuat
    UNION ALL SELECT @basdat, 'Normalisasi basis data',
        'Normalisasikan skema basis data perpustakaan hingga bentuk normal ketiga. Jelaskan dependensi fungsional pada setiap tahap.',
        'Skema awal dan dependensi fungsional\nTahapan 1NF, 2NF, dan 3NF\nRingkasan perubahan skema',
        TIMESTAMP(CURDATE() + INTERVAL 1 DAY, '23:59:00'), @admin, NOW() - INTERVAL 2 DAY
    UNION ALL SELECT @strukdat, 'Implementasi linked list',
        'Implementasikan single linked list dengan operasi tambah, hapus, dan cari. Sertakan analisis kompleksitas setiap operasi.',
        'Kode program dengan komentar\nTangkapan layar hasil uji\nTabel kompleksitas waktu',
        TIMESTAMP(CURDATE() - INTERVAL 2 DAY, '23:59:00'), @admin, NOW() - INTERVAL 9 DAY
    UNION ALL SELECT @rpl, 'Diagram arsitektur aplikasi',
        'Gambarkan arsitektur aplikasi perpustakaan: lapisan presentasi, logika bisnis, dan data, beserta alur permintaan utama.',
        'Diagram komponen\nPenjelasan tiap lapisan',
        TIMESTAMP(CURDATE() + INTERVAL 3 DAY, '23:59:00'), @admin, NOW() - INTERVAL 1 DAY
    UNION ALL SELECT @basdat, 'Query JOIN dan agregasi',
        'Tulis sepuluh query SQL yang memakai JOIN, GROUP BY, dan HAVING untuk basis data perpustakaan.',
        'File .sql berisi sepuluh query\nHasil eksekusi setiap query',
        TIMESTAMP(CURDATE() + INTERVAL 5 DAY, '23:59:00'), @admin, NOW() - INTERVAL 1 DAY
    UNION ALL SELECT @pweb, 'Form login dengan session',
        'Buat halaman login PHP dengan password_hash, session_regenerate_id, dan token CSRF seperti jobsheet P09.',
        'Kode login.php dan logout.php\nTangkapan layar uji login gagal dan berhasil',
        TIMESTAMP(CURDATE() + INTERVAL 4 DAY, '21:00:00'), @admin, NOW() - INTERVAL 3 DAY
    UNION ALL SELECT @pweb, 'Upload foto profil aman',
        'Tambahkan fitur upload foto profil dengan validasi finfo, batas ukuran, dan nama file acak seperti jobsheet P10.',
        'Kode upload\n.htaccess folder uploads\nHasil uji file palsu',
        TIMESTAMP(CURDATE() + INTERVAL 9 DAY, '23:59:00'), @aditya, NOW()
    UNION ALL SELECT @rpl, 'Rencana pengujian (test plan)',
        'Susun rencana pengujian black-box untuk fitur peminjaman buku, lengkap dengan skenario positif dan negatif.',
        'Tabel skenario uji\nData uji\nHasil yang diharapkan',
        TIMESTAMP(CURDATE() + INTERVAL 12 DAY, '23:59:00'), @admin, NOW()
    UNION ALL SELECT @strukdat, 'Stack dan queue',
        'Implementasikan stack dan queue berbasis array, lalu bandingkan dengan versi linked list.',
        'Kode program\nTabel perbandingan',
        TIMESTAMP(CURDATE() + INTERVAL 6 DAY, '23:59:00'), @admin, NOW() - INTERVAL 1 DAY
    UNION ALL SELECT @basdat, 'ERD sistem akademik',
        'Rancang ERD sistem akademik sederhana: mahasiswa, mata kuliah, dosen, dan KRS.',
        'Gambar ERD\nPenjelasan relasi dan kardinalitas',
        TIMESTAMP(CURDATE() - INTERVAL 4 DAY, '23:59:00'), @admin, NOW() - INTERVAL 12 DAY
) d
WHERE d.mk IS NOT NULL
  AND NOT EXISTS (SELECT 1 FROM tugas t WHERE t.mata_kuliah_id = d.mk AND t.judul = d.judul);

SET @t_analisis    = (SELECT MIN(id) FROM tugas WHERE mata_kuliah_id = @rpl    AND judul = 'Analisis kebutuhan sistem');
SET @t_normalisasi = (SELECT MIN(id) FROM tugas WHERE mata_kuliah_id = @basdat AND judul = 'Normalisasi basis data');
SET @t_linkedlist  = (SELECT MIN(id) FROM tugas WHERE mata_kuliah_id = @strukdat AND judul = 'Implementasi linked list');
SET @t_arsitektur  = (SELECT MIN(id) FROM tugas WHERE mata_kuliah_id = @rpl    AND judul = 'Diagram arsitektur aplikasi');
SET @t_query       = (SELECT MIN(id) FROM tugas WHERE mata_kuliah_id = @basdat AND judul = 'Query JOIN dan agregasi');
SET @t_login       = (SELECT MIN(id) FROM tugas WHERE mata_kuliah_id = @pweb   AND judul = 'Form login dengan session');
SET @t_erd         = (SELECT MIN(id) FROM tugas WHERE mata_kuliah_id = @basdat AND judul = 'ERD sistem akademik');

-- ---------------------------------------------------------------------
-- 4. Progres pribadi (tanpa baris = belum mulai)
--    Progres Dimas tetap tersimpan walau ia dikeluarkan dari RPL (F-24).
--    INSERT IGNORE: progres & unggahan yang sudah ada tidak ditimpa.
-- ---------------------------------------------------------------------
INSERT IGNORE INTO tugas_mahasiswa (tugas_id, pengguna_id, status) VALUES
    (@t_analisis,    @nadia,  'dikerjakan'),
    (@t_normalisasi, @nadia,  'selesai'),
    (@t_arsitektur,  @nadia,  'selesai'),
    (@t_login,       @nadia,  'dikerjakan'),
    (@t_erd,         @nadia,  'selesai'),
    (@t_analisis,    @aditya, 'selesai'),
    (@t_normalisasi, @aditya, 'dikerjakan'),
    (@t_linkedlist,  @aditya, 'selesai'),
    (@t_analisis,    @salsa,  'selesai'),
    (@t_arsitektur,  @salsa,  'dikerjakan'),
    (@t_normalisasi, @raka,   'selesai'),
    (@t_query,       @raka,   'dikerjakan'),
    (@t_erd,         @raka,   'selesai'),
    (@t_analisis,    @dimas,  'selesai');

-- ---------------------------------------------------------------------
-- 5. Dosen pengampu: Hendra memantau RPL dan Pemrograman Web kelas D,
--    serta Pemrograman Web kelas B. Penugasan yang sudah ada dibiarkan.
-- ---------------------------------------------------------------------
INSERT IGNORE INTO dosen_mata_kuliah (dosen_id, mata_kuliah_id)
SELECT @dosen, mk.id FROM mata_kuliah mk WHERE mk.id IN (@rpl, @pweb, @pweb_b);
