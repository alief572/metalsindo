-- Rollback ROS Import - Tahap 5 (001_incoming_from_ros.sql)
-- PERHATIAN: tanggal terima, dokumen, dan catatan revisi incoming ROS ikut terhapus.
-- Gudang tujuan dan QC per coil (tr_ros_coil) tidak terhapus.

DELETE FROM `menus` WHERE `link` = 'incoming_from_ros';
DELETE gp FROM `group_permissions` gp
  JOIN `permissions` p ON p.`id_permission` = gp.`id_permission`
  WHERE p.`nm_permission` LIKE 'Incoming_From_ROS.%';
DELETE FROM `permissions` WHERE `nm_permission` LIKE 'Incoming_From_ROS.%';

ALTER TABLE `tr_ros`
  DROP INDEX `idx_ros_incoming`,
  DROP COLUMN `note_rev`,
  DROP COLUMN `submitted_date`,
  DROP COLUMN `submitted_by`,
  DROP COLUMN `draft_date`,
  DROP COLUMN `draft_by`,
  DROP COLUMN `file_incoming`,
  DROP COLUMN `tgl_incoming`;
