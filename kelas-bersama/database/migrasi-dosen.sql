USE uas_kelas_bersama;

ALTER TABLE pengguna
MODIFY peran ENUM('admin', 'mahasiswa', 'dosen') NOT NULL DEFAULT 'mahasiswa';

CREATE TABLE IF NOT EXISTS dosen_mata_kuliah (
    id INT UNSIGNED NOT NULL AUTO_INCREMENT,
    dosen_id INT UNSIGNED NOT NULL,
    mata_kuliah_id INT UNSIGNED NOT NULL,
    ditugaskan DATETIME NOT NULL DEFAULT CURRENT_TIMESTAMP,
    PRIMARY KEY (id),
    UNIQUE KEY uq_dosen_mata_kuliah (dosen_id, mata_kuliah_id),
    KEY idx_dosen_mk (mata_kuliah_id),
    CONSTRAINT fk_dosen_mk_pengguna
        FOREIGN KEY (dosen_id) REFERENCES pengguna (id) ON DELETE CASCADE,
    CONSTRAINT fk_dosen_mk_matkul
        FOREIGN KEY (mata_kuliah_id) REFERENCES mata_kuliah (id) ON DELETE CASCADE
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;

