-- =====================================================================
-- Product Costing - Tahap A4 (15 Des 2026): Product Costing (Update Costing), Report Costing Detail, Notifikasi lonceng
-- Mockup: product_costing.html, report_costing.html, notifikasi.html (assets/costing.js: calc, runUpdate)
--  pc_costing / pc_costing_el : hasil Update Costing terakhir per material (satu baris per material)
--  pc_notifikasi              : notifikasi lonceng per penerima (user); dibuat saat Update Costing memblokir material
-- Rollback: 002_a4_costing_notifikasi.down.sql
-- =====================================================================
CREATE TABLE IF NOT EXISTS `pc_costing` (
  `id_material`  VARCHAR(15) NOT NULL,
  `status`       VARCHAR(10) NOT NULL,
  `tgl`          DATE NOT NULL,
  `hpp`          DECIMAL(20,4) NOT NULL DEFAULT 0,
  `admin`        DECIMAL(20,4) NOT NULL DEFAULT 0,
  `cos`          DECIMAL(20,4) NOT NULL DEFAULT 0,
  `profit_pct`   DECIMAL(10,4) NOT NULL DEFAULT 0,
  `profit`       DECIMAL(20,4) NOT NULL DEFAULT 0,
  `sales`        DECIMAL(20,4) NOT NULL DEFAULT 0,
  `na_pct`       DECIMAL(10,4) NOT NULL DEFAULT 0,
  `na`           DECIMAL(20,4) NOT NULL DEFAULT 0,
  `komisi`       DECIMAL(20,4) NOT NULL DEFAULT 0,
  `bottom`       DECIMAL(20,4) NOT NULL DEFAULT 0,
  `berat`        DECIMAL(14,4) DEFAULT NULL,
  `bottom_sheet` DECIMAL(20,4) DEFAULT NULL,
  `ref_prc`      INT DEFAULT NULL,
  `ref_rate_ver` INT DEFAULT NULL,
  `ref_tipe`     VARCHAR(12) DEFAULT NULL,
  `ref_flow`     DATE DEFAULT NULL,
  `updated_by`   VARCHAR(50) DEFAULT NULL,
  PRIMARY KEY (`id_material`)
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_general_ci;

CREATE TABLE IF NOT EXISTS `pc_costing_el` (
  `id`          INT NOT NULL AUTO_INCREMENT,
  `id_material` VARCHAR(15) NOT NULL,
  `elemen`      VARCHAR(12) NOT NULL,
  `rate`        DECIMAL(20,4) DEFAULT NULL,
  `kg`          DECIMAL(20,4) DEFAULT NULL,
  PRIMARY KEY (`id`),
  KEY `idx_el_mat` (`id_material`)
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_general_ci;

CREATE TABLE IF NOT EXISTS `pc_notifikasi` (
  `id`          INT NOT NULL AUTO_INCREMENT,
  `id_user`     INT NOT NULL,
  `jenis`       VARCHAR(40) NOT NULL,
  `id_material` VARCHAR(15) DEFAULT NULL,
  `modul`       VARCHAR(60) DEFAULT NULL,
  `link`        VARCHAR(120) DEFAULT NULL,
  `pesan`       VARCHAR(500) NOT NULL,
  `dibaca`      TINYINT(1) NOT NULL DEFAULT 0,
  `tgl`         DATE NOT NULL,
  `created_on`  DATETIME DEFAULT NULL,
  PRIMARY KEY (`id`),
  KEY `idx_ntf_user` (`id_user`, `dibaca`)
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_general_ci;
