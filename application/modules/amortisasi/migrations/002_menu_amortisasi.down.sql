-- Rollback 002_menu_amortisasi.sql
DELETE FROM `menus` WHERE `link` = 'amortisasi';
DELETE gp FROM `group_permissions` gp JOIN `permissions` p ON p.`id_permission` = gp.`id_permission` WHERE p.`nm_permission` LIKE 'Amortisasi.%';
DELETE FROM `permissions` WHERE `nm_permission` LIKE 'Amortisasi.%';
