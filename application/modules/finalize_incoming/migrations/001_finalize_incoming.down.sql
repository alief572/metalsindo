-- Rollback ROS Import - Tahap 6 (001_finalize_incoming.sql)
-- PERHATIAN: hanya kolom, menu, dan permission yang dihapus.
-- Data incoming yang sudah di-Finalize (tr_incoming, dt_incoming, stock_material, jurnal) TIDAK ikut terhapus.

DELETE FROM `menus` WHERE `link` = 'finalize_incoming';
DELETE gp FROM `group_permissions` gp
  JOIN `permissions` p ON p.`id_permission` = gp.`id_permission`
  WHERE p.`nm_permission` LIKE 'Finalize_Incoming.%';
DELETE FROM `permissions` WHERE `nm_permission` LIKE 'Finalize_Incoming.%';

ALTER TABLE `tr_ros`
  DROP COLUMN `revised_date`,
  DROP COLUMN `revised_by`,
  DROP COLUMN `finalized_date`,
  DROP COLUMN `finalized_by`,
  DROP COLUMN `no_jurnal_incoming`,
  DROP COLUMN `nilai_incoming`,
  DROP COLUMN `no_incoming`,
  DROP COLUMN `id_data_incoming`;
