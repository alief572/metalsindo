DELETE FROM `menus` WHERE `link` = 'kartu_hutang';
DELETE gp FROM `group_permissions` gp JOIN `permissions` p ON p.`id_permission` = gp.`id_permission` WHERE p.`nm_permission` LIKE 'Kartu\_Hutang.%';
DELETE FROM `permissions` WHERE `nm_permission` LIKE 'Kartu\_Hutang.%';
