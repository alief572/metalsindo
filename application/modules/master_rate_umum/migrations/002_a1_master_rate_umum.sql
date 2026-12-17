-- =====================================================================
-- Product Costing - Tahap A1 (15 Des 2026): Master Rate Umum (mockup master_rate_umum.html)
-- Rate per tipe material (NONFERROUS / FERROUS), berversi; setiap simpan = versi baru, versi terbaru aktif.
-- Semua Rp/Kg kecuali profit dan na (%). Nilai awal v1 = contoh mockup (Rate Prod. Costing Metalsindo.jpeg), 1 contoh untuk uji.
-- Rollback: 002_a1_master_rate_umum.down.sql
-- =====================================================================
CREATE TABLE IF NOT EXISTS `pc_rate_versi` (
  `id`         INT NOT NULL AUTO_INCREMENT,
  `ver`        INT NOT NULL,
  `tgl`        DATE NOT NULL,
  `aktif`      TINYINT(1) NOT NULL DEFAULT 0,
  `created_by` VARCHAR(50) DEFAULT NULL,
  `created_on` DATETIME DEFAULT NULL,
  PRIMARY KEY (`id`),
  UNIQUE KEY `uk_ver` (`ver`)
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_general_ci;

CREATE TABLE IF NOT EXISTS `pc_rate_nilai` (
  `id`         INT NOT NULL AUTO_INCREMENT,
  `id_versi`   INT NOT NULL,
  `tipe`       VARCHAR(12) NOT NULL,
  `manpower`   DECIMAL(18,4) NOT NULL DEFAULT 0,
  `machine`    DECIMAL(18,4) NOT NULL DEFAULT 0,
  `consumable` DECIMAL(18,4) NOT NULL DEFAULT 0,
  `foh`        DECIMAL(18,4) NOT NULL DEFAULT 0,
  `waste`      DECIMAL(18,4) NOT NULL DEFAULT 0,
  `admin`      DECIMAL(18,4) NOT NULL DEFAULT 0,
  `profit`     DECIMAL(18,4) NOT NULL DEFAULT 0,
  `na`         DECIMAL(18,4) NOT NULL DEFAULT 0,
  `komisi`     DECIMAL(18,4) NOT NULL DEFAULT 0,
  PRIMARY KEY (`id`),
  UNIQUE KEY `uk_versi_tipe` (`id_versi`, `tipe`),
  CONSTRAINT `fk_pc_rate_versi` FOREIGN KEY (`id_versi`) REFERENCES `pc_rate_versi` (`id`) ON DELETE CASCADE
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_general_ci;

INSERT INTO `pc_rate_versi` (`ver`, `tgl`, `aktif`, `created_by`, `created_on`)
SELECT 1, '2026-10-01', 1, 'admin', NOW() FROM DUAL WHERE NOT EXISTS (SELECT 1 FROM `pc_rate_versi`);
SET @v1 = (SELECT `id` FROM `pc_rate_versi` WHERE `ver` = 1);
INSERT INTO `pc_rate_nilai` (`id_versi`, `tipe`, `manpower`, `machine`, `consumable`, `foh`, `waste`, `admin`, `profit`, `na`, `komisi`)
SELECT @v1, 'NONFERROUS', 689, 0, 130, 655, 4743, 2803, 0, 0, 0 FROM DUAL WHERE NOT EXISTS (SELECT 1 FROM `pc_rate_nilai` WHERE `id_versi` = @v1);
INSERT INTO `pc_rate_nilai` (`id_versi`, `tipe`, `manpower`, `machine`, `consumable`, `foh`, `waste`, `admin`, `profit`, `na`, `komisi`)
SELECT @v1, 'FERROUS', 9, 0, 2, 6, 0, 83, 0, 0, 0 FROM DUAL WHERE NOT EXISTS (SELECT 1 FROM `pc_rate_nilai` WHERE `id_versi` = @v1 AND `tipe` = 'FERROUS');
