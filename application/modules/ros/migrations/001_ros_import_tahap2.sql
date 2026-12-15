-- 001_ros_import_tahap2.sql
-- Modul   : ros (Tahap 2 rencana ROS, 2026-12-11) — tampilan dan cara input mengikuti mockup specs/ui-mockup/new_ros.html
-- Tujuan  : Melengkapi kolom ROS (PIB, F&C 7 item, LS, Insurance, hasil nilai inventory, status) dan menyimpan packing list per coil.
-- Target  : metalsindo_live (lokal). MySQL 8.0.30. DDL commit otomatis; jalankan SEKALI (tidak idempotent).
-- Pembatalan: 001_ros_import_tahap2.down.sql
-- Data    : tr_ros, tr_ros_detail, tr_ros_custom_pib berisi 0 baris saat file ini ditulis; semua kolom baru NULL/default aman.
-- Kompatibel: kolom lama yang dibaca modul lain tetap ada (incoming: tr_ros.no_po, no_pengajuan_pib, keterangan,
--           tr_ros_detail.qty_packing_list; request_payment: tr_ros.nm_supplier).
-- Arti sts : 0 = Draft, 1 = Closed (Close ROS dibuat di Tahap 3). Arti lama "1 = Request Payment" tidak dipakai lagi.

-- 1. Header ROS
ALTER TABLE `tr_ros`
  ADD COLUMN `tgl_billing`       DATE          NULL DEFAULT NULL COMMENT 'Tanggal billing PIB' AFTER `no_biling`,
  ADD COLUMN `gross_kg_pib`      DECIMAL(20,4) NULL DEFAULT NULL COMMENT 'Total Gross KG PIB' AFTER `tgl_billing`,
  ADD COLUMN `net_kg_pib`        DECIMAL(20,4) NULL DEFAULT NULL COMMENT 'Total Net KG PIB' AFTER `gross_kg_pib`,
  ADD COLUMN `nilai_po_usd`      DECIMAL(20,4) NULL DEFAULT NULL COMMENT 'PO Value (mata uang PO) = sum Kg x harga' AFTER `net_kg_pib`,
  ADD COLUMN `nilai_pib_rp`      DECIMAL(20,2) NULL DEFAULT NULL COMMENT 'PO PIB Value (Rp) = nilai_po_usd x kurs_pib' AFTER `nilai_po_usd`,
  ADD COLUMN `cost_bm_kite`      DECIMAL(20,2) NOT NULL DEFAULT 0.00 COMMENT 'F&C: BM Kite' AFTER `cost_bm`,
  ADD COLUMN `cost_bmt`          DECIMAL(20,2) NOT NULL DEFAULT 0.00 COMMENT 'F&C: BMT' AFTER `cost_bm_kite`,
  ADD COLUMN `cost_cukai`        DECIMAL(20,2) NOT NULL DEFAULT 0.00 COMMENT 'F&C: Excise Duty' AFTER `cost_bmt`,
  ADD COLUMN `cost_ppnbm`        DECIMAL(20,2) NOT NULL DEFAULT 0.00 COMMENT 'F&C: PPnBM' AFTER `cost_ppn`,
  ADD COLUMN `no_invoice_ls`     VARCHAR(100)  NULL DEFAULT NULL COMMENT 'No. Invoice LS (surveyor)' AFTER `freight_cost`,
  ADD COLUMN `cost_ls`           DECIMAL(20,2) NOT NULL DEFAULT 0.00 COMMENT 'LS Cost' AFTER `no_invoice_ls`,
  ADD COLUMN `ppn_ls`            DECIMAL(20,2) NOT NULL DEFAULT 0.00 COMMENT 'PPN LS' AFTER `cost_ls`,
  ADD COLUMN `pph_ls`            DECIMAL(20,2) NOT NULL DEFAULT 0.00 COMMENT 'PPH LS (mengurangi)' AFTER `ppn_ls`,
  ADD COLUMN `no_insurance`      VARCHAR(100)  NULL DEFAULT NULL COMMENT 'No. Insurance' AFTER `pph_ls`,
  ADD COLUMN `cost_insurance`    DECIMAL(20,2) NOT NULL DEFAULT 0.00 COMMENT 'Insurance Value' AFTER `no_insurance`,
  ADD COLUMN `total_inventory`   DECIMAL(20,2) NULL DEFAULT NULL COMMENT 'Total Inventory Value (Rp), hasil hitung' AFTER `cost_insurance`,
  ADD COLUMN `status_incoming`   VARCHAR(20)   NULL DEFAULT NULL COMMENT 'NULL | open | saved | submitted | closed (Tahap 5-6)' AFTER `sts`,
  ADD COLUMN `status_payment`    VARCHAR(20)   NULL DEFAULT NULL COMMENT 'NULL | proses_payment | close (Tahap 4)' AFTER `status_incoming`,
  ADD COLUMN `closed_date`       DATETIME      NULL DEFAULT NULL COMMENT 'Tanggal Close ROS (Tahap 3)' AFTER `status_payment`,
  ADD COLUMN `closed_by`         VARCHAR(45)   NULL DEFAULT NULL AFTER `closed_date`,
  ADD COLUMN `modified_by`       VARCHAR(45)   NULL DEFAULT NULL AFTER `created_date`,
  ADD COLUMN `modified_date`     DATETIME      NULL DEFAULT NULL AFTER `modified_by`,
  ADD INDEX `idx_ros_sts` (`sts`),
  ADD INDEX `idx_ros_supplier` (`id_supplier`);

-- 2. Detail ROS per material
ALTER TABLE `tr_ros_detail`
  MODIFY COLUMN `price_unit`     DECIMAL(20,6) NULL DEFAULT NULL COMMENT 'Harga per Kg (mata uang PO)',
  ADD COLUMN `nm_alias`          VARCHAR(255)  NULL DEFAULT NULL COMMENT 'Alias Name material (ms_inventory_category3.nm_alias)' AFTER `nm_barang`,
  ADD COLUMN `bm_persen`         DECIMAL(10,2) NOT NULL DEFAULT 0.00 COMMENT 'BM % dari HS Code material' AFTER `nilai_bm`,
  ADD COLUMN `ls_yn`             CHAR(1)       NOT NULL DEFAULT 'N' COMMENT 'Material dibebani LS: Y / N' AFTER `bm_persen`,
  ADD COLUMN `prorate_ls`        DECIMAL(20,2) NOT NULL DEFAULT 0.00 AFTER `ls_yn`,
  ADD COLUMN `prorate_insurance` DECIMAL(20,2) NOT NULL DEFAULT 0.00 AFTER `nilai_freight`,
  ADD COLUMN `prorate_other`     DECIMAL(20,2) NOT NULL DEFAULT 0.00 AFTER `prorate_insurance`,
  ADD COLUMN `total_usd`         DECIMAL(20,4) NOT NULL DEFAULT 0.0000 COMMENT 'Kg x harga (mata uang PO)' AFTER `prorate_other`,
  ADD COLUMN `total_rp`          DECIMAL(20,2) NOT NULL DEFAULT 0.00 COMMENT 'total_usd x kurs PIB' AFTER `total_usd`,
  ADD COLUMN `total_inventory`   DECIMAL(20,2) NOT NULL DEFAULT 0.00 COMMENT 'total_rp + BM + LS + forwarding + insurance + other' AFTER `total_rp`,
  ADD COLUMN `cost_book`         DECIMAL(20,4) NOT NULL DEFAULT 0.0000 COMMENT 'total_inventory / Kg (Rp/Kg)' AFTER `total_inventory`,
  ADD INDEX `idx_rosd_ros` (`no_ros`),
  ADD INDEX `idx_rosd_podetail` (`id_po_detail`);

-- 3. Other Costs
ALTER TABLE `tr_ros_custom_pib`
  ADD COLUMN `no_ref` VARCHAR(100) NULL DEFAULT NULL COMMENT 'No. Ref biaya lain' AFTER `no_ros`,
  ADD INDEX `idx_roscp_ros` (`no_ros`);

-- 4. Packing list per coil (baru)
CREATE TABLE `tr_ros_coil` (
  `id`             BIGINT UNSIGNED NOT NULL AUTO_INCREMENT,
  `no_ros`         VARCHAR(255) CHARACTER SET latin1 COLLATE latin1_swedish_ci NOT NULL COMMENT 'tr_ros.id',
  `id_po_detail`   VARCHAR(100) CHARACTER SET latin1 COLLATE latin1_swedish_ci NOT NULL COMMENT 'dt_trans_po.id (sama dengan tr_ros_detail.id_po_detail)',
  `id_material`    VARCHAR(100) CHARACTER SET latin1 COLLATE latin1_swedish_ci NULL COMMENT 'ms_inventory_category3.id_category3',
  `coil_no`        VARCHAR(100) NOT NULL COMMENT 'COIL NO. dari packing list supplier',
  `nm_alias`       VARCHAR(255) NULL COMMENT 'Alias Name di baris Excel',
  `original_name`  VARCHAR(255) NULL COMMENT 'Original Name di baris Excel',
  `internal_code`  VARCHAR(150) NULL COMMENT 'Kode internal: inisial supplier - coil no - urutan',
  `net_weight`     DECIMAL(20,4) NOT NULL DEFAULT 0.0000 COMMENT 'N.W. (Kg)',
  `gross_weight`   DECIMAL(20,4) NOT NULL DEFAULT 0.0000 COMMENT 'G.W. (Kg)',
  `length_m`       DECIMAL(20,4) NOT NULL DEFAULT 0.0000 COMMENT 'Length (M)',
  `bpm`            VARCHAR(50)  NULL,
  `qty_roll`       INT NOT NULL DEFAULT 1 COMMENT 'Qty Roll baris asal Excel (>1 = dipecah baby coil)',
  `pack_no`        VARCHAR(20)  NULL COMMENT 'Kode pack, mis. PK-01',
  `is_baby`        TINYINT(1) NOT NULL DEFAULT 0,
  `parent_coil_no` VARCHAR(100) NULL COMMENT 'Coil induk bila baby coil',
  `id_gudang`      INT NULL DEFAULT NULL COMMENT 'ms_gudang.id_gudang, diisi di Incoming (Tahap 5)',
  `status_qc`      VARCHAR(5) NOT NULL DEFAULT 'OK' COMMENT 'OK | NG, diisi di Incoming (Tahap 5)',
  `created_by`     VARCHAR(45) NULL,
  `created_date`   DATETIME NULL,
  PRIMARY KEY (`id`),
  KEY `idx_coil_ros` (`no_ros`),
  KEY `idx_coil_podetail` (`id_po_detail`),
  KEY `idx_coil_pack` (`no_ros`, `pack_no`)
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_general_ci
  COMMENT='ROS - packing list per coil';

-- Cek hasil:
-- SHOW COLUMNS FROM tr_ros; SHOW COLUMNS FROM tr_ros_detail; SHOW COLUMNS FROM tr_ros_custom_pib; SHOW COLUMNS FROM tr_ros_coil;
