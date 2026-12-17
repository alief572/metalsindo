-- =====================================================================
-- Product Costing - Tahap A2 (15 Des 2026): Price Reference Purchase dan Price Reference Costing
-- Mockup: price_reference_purchase.html, price_reference_costing.html (assets/costing.js: addPurchase, setMasaBerlakuTipe)
--  pc_masa_berlaku : masa berlaku GLOBAL per tipe (FERROUS / NONFERROUS): 1B, 3B, SM (semester), TH (tahunan)
--  pc_prp          : riwayat Price Reference Purchase per material (Last Purchase snapshot + Costing Price)
--  pc_prc          : Price Reference Costing, diturunkan otomatis dari pc_prp (masa berlaku mengikuti baris sumbernya)
-- Rollback: 001_a2_price_reference.down.sql
-- =====================================================================
CREATE TABLE IF NOT EXISTS `pc_masa_berlaku` (
  `tipe`       VARCHAR(12) NOT NULL,
  `opsi`       VARCHAR(2) NOT NULL DEFAULT '1B',
  `updated_by` VARCHAR(50) DEFAULT NULL,
  `updated_on` DATETIME DEFAULT NULL,
  PRIMARY KEY (`tipe`)
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_general_ci;
INSERT IGNORE INTO `pc_masa_berlaku` (`tipe`, `opsi`, `updated_by`, `updated_on`) VALUES ('FERROUS', '1B', 'admin', NOW()), ('NONFERROUS', '3B', 'admin', NOW());

CREATE TABLE IF NOT EXISTS `pc_prp` (
  `id`          INT NOT NULL AUTO_INCREMENT,
  `id_material` VARCHAR(15) NOT NULL,
  `tgl`         DATE NOT NULL,
  `lp_usd`      DECIMAL(18,4) DEFAULT NULL,
  `lp_rp`       DECIMAL(18,2) DEFAULT NULL,
  `no_po`       VARCHAR(60) DEFAULT NULL,
  `cp_usd`      DECIMAL(18,4) NOT NULL,
  `kurs`        DECIMAL(18,2) NOT NULL,
  `cp_rp`       DECIMAL(18,2) NOT NULL,
  `opsi`        VARCHAR(2) NOT NULL,
  `sd`          DATE NOT NULL,
  `evidence`    VARCHAR(255) DEFAULT NULL,
  `note`        TEXT,
  `created_by`  VARCHAR(50) DEFAULT NULL,
  `created_on`  DATETIME DEFAULT NULL,
  PRIMARY KEY (`id`),
  KEY `idx_prp_mat` (`id_material`, `tgl`)
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_general_ci;

CREATE TABLE IF NOT EXISTS `pc_prc` (
  `id`          INT NOT NULL AUTO_INCREMENT,
  `id_material` VARCHAR(15) NOT NULL,
  `id_prp`      INT NOT NULL,
  `cp_usd`      DECIMAL(18,4) NOT NULL,
  `cp_rp`       DECIMAL(18,2) NOT NULL,
  `opsi`        VARCHAR(2) NOT NULL,
  `sd`          DATE NOT NULL,
  `tgl`         DATE NOT NULL,
  PRIMARY KEY (`id`),
  KEY `idx_prc_mat` (`id_material`, `tgl`),
  KEY `idx_prc_prp` (`id_prp`)
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_general_ci;

-- Contoh uji (1 Sheet + 1 Roll Non Ferrous, harga berlaku 3 bulan dari tanggal ini) supaya alur Update Costing -> Pricelist -> Penawaran bisa dites
INSERT INTO `pc_prp` (`id_material`, `tgl`, `lp_usd`, `lp_rp`, `no_po`, `cp_usd`, `kurs`, `cp_rp`, `opsi`, `sd`, `note`, `created_by`, `created_on`)
SELECT 'I2500979', '2026-12-15', NULL, NULL, NULL, 16, 18139, 16 * 18139, '3B', '2027-03-15', 'Contoh uji (seed)', 'admin', NOW() FROM DUAL
WHERE NOT EXISTS (SELECT 1 FROM `pc_prp` WHERE `id_material` = 'I2500979');
INSERT INTO `pc_prc` (`id_material`, `id_prp`, `cp_usd`, `cp_rp`, `opsi`, `sd`, `tgl`)
SELECT p.`id_material`, p.`id`, p.`cp_usd`, p.`cp_rp`, p.`opsi`, p.`sd`, p.`tgl` FROM `pc_prp` p
WHERE p.`id_material` = 'I2500979' AND NOT EXISTS (SELECT 1 FROM `pc_prc` c WHERE c.`id_prp` = p.`id`);
