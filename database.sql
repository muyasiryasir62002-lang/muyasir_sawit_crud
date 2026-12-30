CREATE DATABASE IF NOT EXISTS muyasir_sawit_crud
  CHARACTER SET utf8mb4 COLLATE utf8mb4_unicode_ci;
USE muyasir_sawit_crud;

CREATE TABLE IF NOT EXISTS data_sawit (
  id_sawit INT UNSIGNED AUTO_INCREMENT PRIMARY KEY,
  nama_pemilik VARCHAR(100) NOT NULL,
  nama_kebun VARCHAR(100) NOT NULL,
  kode_blok VARCHAR(30) NOT NULL,
  tanggal_panen DATE NOT NULL,
  jumlah_tbs_kg DECIMAL(12,2) NOT NULL,
  tanggal_jual DATE DEFAULT NULL,
  pembeli VARCHAR(100) DEFAULT NULL,
  berat_kg DECIMAL(12,2) NOT NULL DEFAULT 0,
  harga_per_kg DECIMAL(12,2) NOT NULL DEFAULT 0
) ENGINE=InnoDB;

-- Dua data contoh dari proyek awal. INSERT IGNORE mencegah duplikasi ID.
INSERT IGNORE INTO data_sawit
(id_sawit, nama_pemilik, nama_kebun, kode_blok, tanggal_panen, jumlah_tbs_kg,
 tanggal_jual, pembeli, berat_kg, harga_per_kg) VALUES
(1,'Budi Santoso','Kebun Sejahtera','A-01','2026-12-15',2500,'2026-12-18','PKS Tani Jaya',2000,2800),
(2,'Siti Aminah','Kebun Makmur','B-01','2026-12-20',1800,'2026-12-22','PKS Makmur',1500,2750);
