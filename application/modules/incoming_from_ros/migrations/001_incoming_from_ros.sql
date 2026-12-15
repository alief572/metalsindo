-- =====================================================================
-- ROS Import - Tahap 5: Incoming dari ROS (gudang)
-- Database : metalsindo_live (MySQL 8, lokal)
-- Dibuat   : 2026-12-11
-- Rollback : 001_incoming_from_ros.down.sql
--
-- Alur (mockup specs/ui-mockup/incoming_from_ros.html):
--   ROS Closed -> status_incoming 'open' -> gudang pilih gudang tujuan per pack + QC per coil
--   -> Save Draft ('saved') / Save & Submit ('submitted') -> Finalize Incoming (Tahap 6) -> 'closed'.
-- Gudang tujuan dan QC per coil disimpan di tr_ros_coil.id_gudang / status_qc (sudah ada sejak Tahap 2).
-- =====================================================================

-- 1. Kolom penerimaan gudang di tr_ros
ALTER TABLE `tr_ros`
  ADD COLUMN `tgl_incoming`   DATE         NULL DEFAULT NULL COMMENT 'Receipt date gudang'              AFTER `status_incoming`,
  ADD COLUMN `file_incoming`  VARCHAR(255) NULL DEFAULT NULL COMMENT 'Dokumen penerimaan (surat jalan / foto)' AFTER `tgl_incoming`,
  ADD COLUMN `draft_by`       VARCHAR(45)  NULL DEFAULT NULL AFTER `file_incoming`,
  ADD COLUMN `draft_date`     DATETIME     NULL DEFAULT NULL AFTER `draft_by`,
  ADD COLUMN `submitted_by`   VARCHAR(45)  NULL DEFAULT NULL AFTER `draft_date`,
  ADD COLUMN `submitted_date` DATETIME     NULL DEFAULT NULL AFTER `submitted_by`,
  ADD COLUMN `note_rev`       TEXT         NULL COMMENT 'Catatan revisi dari Finalize Incoming' AFTER `submitted_date`,
  ADD INDEX `idx_ros_incoming` (`sts`, `status_incoming`);

-- 2. Permission
INSERT INTO `permissions` (`nm_permission`, `ket`, `nm_menu`, `created_on`, `created_by`) VALUES
  ('Incoming_From_ROS.View',   'View',   'Incoming dari ROS', NOW(), '1'),
  ('Incoming_From_ROS.Add',    'Add',    'Incoming dari ROS', NOW(), '1'),
  ('Incoming_From_ROS.Manage', 'Manage', 'Incoming dari ROS', NOW(), '1'),
  ('Incoming_From_ROS.Delete', 'Delete', 'Incoming dari ROS', NOW(), '1');

-- 3. Menu: di bawah "Warehouse Material" (id 190), setelah "Incoming" (order 9)
INSERT INTO `menus` (`title`, `link`, `icon`, `target`, `group_menu`, `parent_id`, `permission_id`, `status`, `order`, `created_on`, `created_by`, `pusat`)
SELECT 'Incoming dari ROS (Import)', 'incoming_from_ros', 'fa fa-angle-right', 'sametab', 1, 190, p.`id_permission`, 1, 9, NOW(), 1, 0
FROM `permissions` p
WHERE p.`nm_permission` = 'Incoming_From_ROS.View';
