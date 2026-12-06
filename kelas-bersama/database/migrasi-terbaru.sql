-- =====================================================================
-- Kelas Bersama — memperbarui database LAMA ke struktur terbaru
--
-- Impor lewat phpMyAdmin (tab Import) bila database uas_kelas_bersama sudah ada
-- dari versi sebelumnya. Data dan akun yang sudah ada TIDAK dihapus.
-- Tidak perlu bila database dibuat ulang dari schema.sql terbaru.
--
-- AMAN DIIMPOR BERULANG KALI dan dari versi mana pun, karena memakai
-- "IF NOT EXISTS" / "IF EXISTS" (fitur MariaDB bawaan XAMPP). Isinya:
--   1. kolom warna mata kuliah
--   2. angkatan & kelas untuk mahasiswa dan mata kuliah (skala satu angkatan)
--   3. peran dosen + tabel dosen_mata_kuliah
--   4. peran sipen (mahasiswa pengurus kelas)
-- =====================================================================

USE uas_kelas_bersama;

-- 1. Warna mata kuliah --------------------------------------------------
ALTER TABLE mata_kuliah
    ADD COLUMN IF NOT EXISTS warna ENUM('emas','navy','hijau','toska','biru','plum','terakota','abu')
        NOT NULL DEFAULT 'emas' AFTER kapasitas;

-- 2. Angkatan & kelas ---------------------------------------------------
ALTER TABLE pengguna
    ADD COLUMN IF NOT EXISTS angkatan CHAR(2) NULL AFTER foto,
    ADD COLUMN IF NOT EXISTS kelas CHAR(1) NULL AFTER angkatan;

-- Kode mata kuliah kini cukup unik di dalam satu angkatan + kelas
-- (Pemrograman Web kelas D dan kelas B boleh sama-sama berkode IF-PWEB).
ALTER TABLE mata_kuliah
    ADD COLUMN IF NOT EXISTS angkatan CHAR(2) NULL AFTER kapasitas,
    ADD COLUMN IF NOT EXISTS kelas CHAR(1) NULL AFTER angkatan,
    DROP INDEX IF EXISTS uq_mata_kuliah_kode,
    ADD UNIQUE INDEX IF NOT EXISTS uq_mata_kuliah_kelas_kode (angkatan, kelas, kode);

-- 3 & 4. Peran dosen dan sipen -------------------------------------------
ALTER TABLE pengguna
    MODIFY peran ENUM('admin', 'mahasiswa', 'sipen', 'dosen') NOT NULL DEFAULT 'mahasiswa';

CREATE TABLE IF NOT EXISTS dosen_mata_kuliah (
    id             INT UNSIGNED NOT NULL AUTO_INCREMENT,
    dosen_id       INT UNSIGNED NOT NULL,
    mata_kuliah_id INT UNSIGNED NOT NULL,
    ditugaskan     DATETIME     NOT NULL DEFAULT CURRENT_TIMESTAMP,
    PRIMARY KEY (id),
    UNIQUE KEY uq_dosen_mata_kuliah (dosen_id, mata_kuliah_id),
    KEY idx_dosen_mk (mata_kuliah_id),
    CONSTRAINT fk_dosen_mk_pengguna FOREIGN KEY (dosen_id)
        REFERENCES pengguna (id) ON DELETE CASCADE,
    CONSTRAINT fk_dosen_mk_matkul FOREIGN KEY (mata_kuliah_id)
        REFERENCES mata_kuliah (id) ON DELETE CASCADE
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci
  COMMENT='Dosen pengampu tiap mata kuliah';
