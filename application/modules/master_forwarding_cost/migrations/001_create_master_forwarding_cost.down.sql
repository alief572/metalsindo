-- 001_create_master_forwarding_cost.down.sql
-- Membatalkan 001_create_master_forwarding_cost.sql. PERHATIAN: tarif yang sudah diisi ikut terhapus.

DELETE FROM `menus` WHERE `link` = 'master_forwarding_cost';
DELETE gp FROM `group_permissions` gp
  JOIN `permissions` p ON p.`id_permission` = gp.`id_permission`
  WHERE p.`nm_permission` LIKE 'Master_forwarding_cost.%';
DELETE FROM `permissions` WHERE `nm_permission` LIKE 'Master_forwarding_cost.%';
DROP TABLE IF EXISTS `master_forwarding_cost`;
