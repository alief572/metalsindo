DELETE FROM `menus` WHERE `link` = 'report_stock_value';
DELETE gp FROM `group_permissions` gp
  JOIN `permissions` p ON p.`id_permission` = gp.`id_permission`
  WHERE p.`nm_permission` = 'Report_Stock_Value.View';
DELETE FROM `permissions` WHERE `nm_permission` = 'Report_Stock_Value.View';
