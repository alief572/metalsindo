-- 001_create_hscode.down.sql
-- Membatalkan 001_create_hscode.sql. PERHATIAN: semua data HS Code ikut terhapus.
-- Jalankan inventory_4/migrations/001_*.down.sql lebih dulu bila kolom ms_inventory_category3.hscode juga mau dihapus.

DELETE FROM `menus` WHERE `link` = 'hscode';
DELETE gp FROM `group_permissions` gp
  JOIN `permissions` p ON p.`id_permission` = gp.`id_permission`
  WHERE p.`nm_permission` LIKE 'Hscode.%';
DELETE FROM `permissions` WHERE `nm_permission` LIKE 'Hscode.%';
DROP TABLE IF EXISTS `hscode_requirement`;
DROP TABLE IF EXISTS `hscode_bm_origin`;
DROP TABLE IF EXISTS `hscode_origin`;
DROP TABLE IF EXISTS `hscode`;
