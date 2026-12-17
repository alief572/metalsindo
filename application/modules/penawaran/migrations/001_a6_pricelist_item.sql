-- A6 Penawaran memakai Pricelist dirilis (15 Des 2026). Mockup: penawaran.html, pen.js
ALTER TABLE `child_penawaran`
  MODIFY COLUMN `dasar_harga` VARCHAR(30) DEFAULT NULL,
  ADD COLUMN `roundup`      DECIMAL(20,2) DEFAULT NULL AFTER `bottom`,
  ADD COLUMN `id_pl_line`   INT DEFAULT NULL AFTER `roundup`,
  ADD COLUMN `no_pl`        VARCHAR(30) DEFAULT NULL AFTER `id_pl_line`,
  ADD COLUMN `di_bawah_pl`  TINYINT(1) NOT NULL DEFAULT 0 AFTER `no_pl`,
  ADD COLUMN `qty_kg`       DECIMAL(20,2) DEFAULT NULL AFTER `qty_sheet`;

ALTER TABLE `tr_penawaran`
  ADD COLUMN `diskon_mode`   VARCHAR(3) DEFAULT 'pct',
  ADD COLUMN `diskon_pct`    DECIMAL(8,2) NOT NULL DEFAULT 0,
  ADD COLUMN `diskon_rp`     DECIMAL(20,2) NOT NULL DEFAULT 0,
  ADD COLUMN `apv_dir_status` VARCHAR(12) DEFAULT NULL,
  ADD COLUMN `apv_dir_snap`  VARCHAR(80) DEFAULT NULL,
  ADD COLUMN `apv_dir_by`    VARCHAR(50) DEFAULT NULL,
  ADD COLUMN `apv_dir_on`    DATETIME DEFAULT NULL,
  ADD COLUMN `apv_dir_cat`   VARCHAR(500) DEFAULT NULL;
