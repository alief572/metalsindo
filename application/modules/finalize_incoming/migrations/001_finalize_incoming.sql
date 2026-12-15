-- =====================================================================
-- ROS Import - Tahap 6: Finalize Incoming
-- Database : metalsindo_live (MySQL 8, lokal)
-- Dibuat   : 2026-12-11
-- Rollback : 001_finalize_incoming.down.sql
--
-- Alur (mockup specs/ui-mockup/finalize_incoming.html):
--   Incoming ROS 'submitted' -> Finalize: tr_incoming + dt_incoming + stock_material per coil,
--   dt_trans_po.berat_terima naik, jurnal JV007 (D Inventory RM / K In Transit) -> status_incoming 'closed'.
--   Revisi: kembali ke 'saved' + note_rev.
-- =====================================================================

-- 1. Kolom hasil Finalize di tr_ros
ALTER TABLE `tr_ros`
  ADD COLUMN `id_data_incoming`   VARCHAR(50)   NULL DEFAULT NULL COMMENT 'tr_incoming.id_data hasil Finalize'      AFTER `note_rev`,
  ADD COLUMN `no_incoming`        VARCHAR(50)   NULL DEFAULT NULL COMMENT 'tr_incoming.id_incoming hasil Finalize'  AFTER `id_data_incoming`,
  ADD COLUMN `nilai_incoming`     DECIMAL(20,2) NOT NULL DEFAULT 0 COMMENT 'Nilai persediaan masuk (Rp)'           AFTER `no_incoming`,
  ADD COLUMN `no_jurnal_incoming` VARCHAR(25)   NULL DEFAULT NULL COMMENT 'Nomor jurnal JV007 saat Finalize'        AFTER `nilai_incoming`,
  ADD COLUMN `finalized_by`       VARCHAR(45)   NULL DEFAULT NULL AFTER `no_jurnal_incoming`,
  ADD COLUMN `finalized_date`     DATETIME      NULL DEFAULT NULL AFTER `finalized_by`,
  ADD COLUMN `revised_by`         VARCHAR(45)   NULL DEFAULT NULL AFTER `finalized_date`,
  ADD COLUMN `revised_date`       DATETIME      NULL DEFAULT NULL AFTER `revised_by`;

-- 2. Permission
INSERT INTO `permissions` (`nm_permission`, `ket`, `nm_menu`, `created_on`, `created_by`) VALUES
  ('Finalize_Incoming.View',   'View',   'Finalize Incoming', NOW(), '1'),
  ('Finalize_Incoming.Add',    'Add',    'Finalize Incoming', NOW(), '1'),
  ('Finalize_Incoming.Manage', 'Manage', 'Finalize Incoming', NOW(), '1'),
  ('Finalize_Incoming.Delete', 'Delete', 'Finalize Incoming', NOW(), '1');

-- 3. Menu: di bawah "Warehouse Material" (id 190), setelah "Incoming dari ROS (Import)" (order 9)
INSERT INTO `menus` (`title`, `link`, `icon`, `target`, `group_menu`, `parent_id`, `permission_id`, `status`, `order`, `created_on`, `created_by`, `pusat`)
SELECT 'Finalize Incoming (Import)', 'finalize_incoming', 'fa fa-angle-right', 'sametab', 1, 190, p.`id_permission`, 1, 9, NOW(), 1, 0
FROM `permissions` p
WHERE p.`nm_permission` = 'Finalize_Incoming.View';
