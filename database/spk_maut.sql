-- =====================================================================
-- Basis data : spk_maut
-- Sistem Pendukung Keputusan Pemilihan Karyawan Terbaik
-- Metode     : Multi-Attribute Utility Theory (MAUT)
-- Studi kasus: PT Sinergi Mitra Produksi
--
-- Cara import pada Laragon:
--   1. Jalankan Laragon, klik Start All
--   2. Klik Database (atau buka http://localhost/phpmyadmin)
--   3. Import berkas ini
-- =====================================================================

CREATE DATABASE IF NOT EXISTS spk_maut
    DEFAULT CHARACTER SET utf8mb4
    COLLATE utf8mb4_general_ci;
USE spk_maut;

DROP TABLE IF EXISTS penilaian;
DROP TABLE IF EXISTS alternatif;
DROP TABLE IF EXISTS kriteria;
DROP TABLE IF EXISTS users;

-- ---------------------------------------------------------------------
-- Tabel pengguna (bagian HRD)
-- ---------------------------------------------------------------------
CREATE TABLE users (
    id        INT AUTO_INCREMENT PRIMARY KEY,
    username  VARCHAR(50)  NOT NULL UNIQUE,
    password  VARCHAR(255) NOT NULL,
    nama      VARCHAR(100) NOT NULL,
    role      ENUM('super','admin') NOT NULL DEFAULT 'admin'
) ENGINE=InnoDB;

-- Username: admin   |   Password: admin123
INSERT INTO users (username, password, nama, role) VALUES
('admin', '$2y$10$SGtHBnd0nsNRkQfWmXXQnu6ZTcfg3Jn2a1ohONjjoRm/ZOkfFIL8u', 'Bagian HRD', 'super');

-- ---------------------------------------------------------------------
-- Tabel kriteria dan bobot  (Tabel 1 pada jurnal)
-- ---------------------------------------------------------------------
CREATE TABLE kriteria (
    id    INT AUTO_INCREMENT PRIMARY KEY,
    kode  VARCHAR(5)  NOT NULL UNIQUE,
    nama  VARCHAR(100) NOT NULL,
    sifat ENUM('benefit','cost') NOT NULL DEFAULT 'benefit',
    bobot DECIMAL(5,4) NOT NULL
) ENGINE=InnoDB;

INSERT INTO kriteria (id, kode, nama, sifat, bobot) VALUES
(1, 'C1', 'Kedisiplinan',       'benefit', 0.2000),
(2, 'C2', 'Produktivitas Kerja','benefit', 0.2500),
(3, 'C3', 'Kualitas Kerja',     'benefit', 0.2500),
(4, 'C4', 'Kerjasama Tim',      'benefit', 0.1500),
(5, 'C5', 'Tingkat Kehadiran',  'benefit', 0.1500);

-- ---------------------------------------------------------------------
-- Tabel alternatif / karyawan
-- ---------------------------------------------------------------------
CREATE TABLE alternatif (
    id   INT AUTO_INCREMENT PRIMARY KEY,
    kode VARCHAR(5)   NOT NULL UNIQUE,
    nama VARCHAR(100) NOT NULL
) ENGINE=InnoDB;

INSERT INTO alternatif (id, kode, nama) VALUES
(1,  'A1',  'Budi Santoso'),
(2,  'A2',  'Siti Aminah'),
(3,  'A3',  'Andi Wijaya'),
(4,  'A4',  'Rina Kurniawati'),
(5,  'A5',  'Dedi Prasetyo'),
(6,  'A6',  'Maya Lestari'),
(7,  'A7',  'Fajar Nugroho'),
(8,  'A8',  'Indah Permatasari'),
(9,  'A9',  'Rizal Hidayat'),
(10, 'A10', 'Wulan Sari');

-- ---------------------------------------------------------------------
-- Tabel penilaian  (Tabel 2 pada jurnal, skala 1-100)
-- ---------------------------------------------------------------------
CREATE TABLE penilaian (
    id            INT AUTO_INCREMENT PRIMARY KEY,
    alternatif_id INT NOT NULL,
    kriteria_id   INT NOT NULL,
    nilai         DECIMAL(6,2) NOT NULL,
    UNIQUE KEY uq_penilaian (alternatif_id, kriteria_id),
    CONSTRAINT fk_penilaian_alternatif FOREIGN KEY (alternatif_id)
        REFERENCES alternatif(id) ON DELETE CASCADE ON UPDATE CASCADE,
    CONSTRAINT fk_penilaian_kriteria FOREIGN KEY (kriteria_id)
        REFERENCES kriteria(id) ON DELETE CASCADE ON UPDATE CASCADE
) ENGINE=InnoDB;

INSERT INTO penilaian (alternatif_id, kriteria_id, nilai) VALUES
(1,1,85),(1,2,80),(1,3,82),(1,4,88),(1,5,90),
(2,1,78),(2,2,85),(2,3,80),(2,4,82),(2,5,88),
(3,1,90),(3,2,92),(3,3,88),(3,4,85),(3,5,95),
(4,1,72),(4,2,70),(4,3,75),(4,4,78),(4,5,80),
(5,1,88),(5,2,83),(5,3,85),(5,4,80),(5,5,92),
(6,1,95),(6,2,90),(6,3,93),(6,4,91),(6,5,97),
(7,1,65),(7,2,68),(7,3,70),(7,4,72),(7,5,75),
(8,1,80),(8,2,77),(8,3,79),(8,4,83),(8,5,85),
(9,1,74),(9,2,72),(9,3,76),(9,4,75),(9,5,82),
(10,1,92),(10,2,88),(10,3,90),(10,4,86),(10,5,94);

-- =====================================================================
-- Hasil yang diharapkan setelah import (sama dengan Tabel 4 jurnal):
--   Peringkat 1 : A6  Maya Lestari   U = 0,9792
--   Peringkat 2 : A3  Andi Wijaya    U = 0,8513
--   Peringkat 3 : A10 Wulan Sari     U = 0,8458
-- =====================================================================
