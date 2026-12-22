-- ALTER semua tabel yang diupdate (dari History Tabel Baru). Jalankan berurutan di database utama.
-- Dibuat 2026-12-22 dari _sumber/tabel_baru_data.js

-- 1. tr_ros: kolom no_sj_supplier (Surat Jalan Supplier ROS PO Lokal) (2026-12-20)
ALTER TABLE tr_ros ADD COLUMN no_sj_supplier TEXT NULL COMMENT 'Surat Jalan Supplier (PO Lokal), dipisah koma' AFTER keterangan;

-- 2. tr_invoice_po: no_po diperlebar (Receive Invoice Incoming banyak Incoming) (2026-12-20)
ALTER TABLE tr_invoice_po MODIFY no_po VARCHAR(1000) CHARACTER SET utf8mb4 COLLATE utf8mb4_general_ci NULL DEFAULT NULL;

-- 3. tr_spk_marketing: indeks unik id_spkmarketing (cegah kode SPK kembar) (2026-12-20)
-- Jalankan HANYA bila tidak ada id_spkmarketing kembar. Cek dulu: SELECT id_spkmarketing, COUNT(*) FROM tr_spk_marketing GROUP BY id_spkmarketing HAVING COUNT(*) > 1;
ALTER TABLE tr_spk_marketing ADD UNIQUE INDEX uq_tr_spk_marketing_id (id_spkmarketing);

-- 4. Report Stock Value: permission dan menu (tidak ada tabel baru, hanya data permissions dan menus) (2026-12-20)
INSERT INTO `permissions` (`nm_permission`, `ket`, `nm_menu`, `created_on`, `created_by`) VALUES ('Report_Stock_Value.View', 'View', 'Report Stock Value', NOW(), '1');
INSERT INTO `menus` (`title`, `link`, `icon`, `target`, `group_menu`, `parent_id`, `permission_id`, `status`, `order`, `created_on`, `created_by`, `pusat`)
SELECT 'Report Stock Value', 'report_stock_value', 'fa fa-angle-right', 'sametab', 1, 190, p.`id_permission`, 1, 12, NOW(), 1, 0 FROM `permissions` p WHERE p.`nm_permission` = 'Report_Stock_Value.View';

-- 5. users: kolom password_changed_on (kebijakan masa berlaku password) (2026-12-22)
ALTER TABLE `users` ADD COLUMN `password_changed_on` DATETIME NULL DEFAULT NULL;

-- 6. child_penawaran: kolom Pricelist dirilis (Penawaran memakai Pricelist hasil Update Costing) (2026-12-15)
ALTER TABLE `child_penawaran`
  MODIFY COLUMN `dasar_harga` VARCHAR(30) DEFAULT NULL,
  ADD COLUMN `roundup`      DECIMAL(20,2) DEFAULT NULL AFTER `bottom`,
  ADD COLUMN `id_pl_line`   INT DEFAULT NULL AFTER `roundup`,
  ADD COLUMN `no_pl`        VARCHAR(30) DEFAULT NULL AFTER `id_pl_line`,
  ADD COLUMN `di_bawah_pl`  TINYINT(1) NOT NULL DEFAULT 0 AFTER `no_pl`,
  ADD COLUMN `qty_kg`       DECIMAL(20,2) DEFAULT NULL AFTER `qty_sheet`;

-- 7. tr_penawaran: kolom Diskon dan Approval Direktur (2026-12-15)
ALTER TABLE `tr_penawaran`
  ADD COLUMN `diskon_mode`   VARCHAR(3) DEFAULT 'pct',
  ADD COLUMN `diskon_pct`    DECIMAL(8,2) NOT NULL DEFAULT 0,
  ADD COLUMN `diskon_rp`     DECIMAL(20,2) NOT NULL DEFAULT 0,
  ADD COLUMN `apv_dir_status` VARCHAR(12) DEFAULT NULL,
  ADD COLUMN `apv_dir_snap`  VARCHAR(80) DEFAULT NULL,
  ADD COLUMN `apv_dir_by`    VARCHAR(50) DEFAULT NULL,
  ADD COLUMN `apv_dir_on`    DATETIME DEFAULT NULL,
  ADD COLUMN `apv_dir_cat`   VARCHAR(500) DEFAULT NULL;

-- 8. Approval Diskon Penawaran: menu (tidak ada tabel baru, hanya data menus; hak akses memakai Penawaran.Manage id 602) (2026-12-15)
INSERT INTO `menus` (`title`, `link`, `icon`, `target`, `group_menu`, `parent_id`, `permission_id`, `status`, `order`)
SELECT 'Approval Diskon Penawaran', 'penawaran/approval_diskon', 'fa fa-angle-double-right', '_self', 1, 236, 602, 1, 4 FROM DUAL
WHERE NOT EXISTS (SELECT 1 FROM `menus` WHERE `link` = 'penawaran/approval_diskon');

