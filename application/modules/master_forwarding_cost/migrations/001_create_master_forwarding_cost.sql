-- 001_create_master_forwarding_cost.sql
-- Modul   : master_forwarding_cost (Tahap 1 rencana ROS, 2026-12-10)
-- Tujuan  : Tarif forwarding Rp/Kg per tipe PO (import / lokal). ROS: Forwarding Cost per material = value_cost x Kg.
-- Target  : metalsindo_live (lokal). MySQL 8.0.30. DDL commit otomatis; jalankan SEKALI (tidak idempotent).
-- Pembatalan: 001_create_master_forwarding_cost.down.sql
-- Catatan : Tarif tidak di-seed. Isi lewat menu Master Forwarding Cost setelah migrasi dijalankan.

-- 1. Tabel
CREATE TABLE `master_forwarding_cost` (
  `id`          INT NOT NULL AUTO_INCREMENT,
  `tipe`        VARCHAR(10)   NOT NULL COMMENT 'import | lokal (satu tarif aktif per tipe)',
  `value_cost`  DECIMAL(20,2) NOT NULL DEFAULT 0.00 COMMENT 'Tarif Rp per Kg',
  `remark`      TEXT NULL,
  `create_by`   VARCHAR(100) NULL,
  `create_date` DATETIME NULL,
  `update_by`   VARCHAR(100) NULL,
  `update_date` DATETIME NULL,
  `is_delete`   CHAR(1) NOT NULL DEFAULT '0' COMMENT '0 = aktif, 1 = dihapus',
  PRIMARY KEY (`id`),
  KEY `idx_fwd_tipe` (`tipe`, `is_delete`)
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_general_ci
  COMMENT='Master tarif Forwarding Cost (Rp/Kg) untuk ROS';

-- 2. Hak akses (nama sesuai controller Master_forwarding_cost)
INSERT INTO `permissions` (`nm_permission`, `ket`, `nm_menu`, `created_on`, `created_by`) VALUES
  ('Master_forwarding_cost.View',   'View',   'Master Forwarding Cost', NOW(), '1'),
  ('Master_forwarding_cost.Add',    'Add',    'Master Forwarding Cost', NOW(), '1'),
  ('Master_forwarding_cost.Manage', 'Manage', 'Master Forwarding Cost', NOW(), '1'),
  ('Master_forwarding_cost.Delete', 'Delete', 'Master Forwarding Cost', NOW(), '1');

-- 3. Menu: di bawah "Master Price Reference" (id 155), setelah Master Profit (order 8)
INSERT INTO `menus` (`title`, `link`, `icon`, `target`, `group_menu`, `parent_id`, `permission_id`, `status`, `order`, `created_on`, `created_by`, `pusat`)
SELECT 'Master Forwarding Cost', 'master_forwarding_cost', 'fa fa-angle-right', 'sametab', 1, 155, p.`id_permission`, 1, 9, NOW(), 1, 0
FROM `permissions` p
WHERE p.`nm_permission` = 'Master_forwarding_cost.View';

-- Cek hasil:
-- SELECT * FROM master_forwarding_cost;
-- SELECT id, title, link, parent_id, permission_id FROM menus WHERE link = 'master_forwarding_cost';
