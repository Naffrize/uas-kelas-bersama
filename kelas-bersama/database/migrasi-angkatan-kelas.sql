-- =====================================================================
-- Menambahkan angkatan dan kelas mahasiswa/mata kuliah ke database lama.
-- Impor satu kali lewat phpMyAdmin (tab Import). Data lama tidak dihapus.
-- =====================================================================

USE uas_kelas_bersama;

ALTER TABLE pengguna
    ADD COLUMN angkatan CHAR(2) NULL AFTER foto,
    ADD COLUMN kelas CHAR(1) NULL AFTER angkatan;

ALTER TABLE mata_kuliah
    DROP INDEX uq_mata_kuliah_kode,
    ADD COLUMN angkatan CHAR(2) NULL AFTER kapasitas,
    ADD COLUMN kelas CHAR(1) NULL AFTER angkatan,
    ADD UNIQUE INDEX uq_mata_kuliah_kelas_kode (angkatan, kelas, kode);
