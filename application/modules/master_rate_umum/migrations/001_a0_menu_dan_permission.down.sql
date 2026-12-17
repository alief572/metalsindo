UPDATE `menus` SET `status` = 1 WHERE `id` IN (157, 172, 199, 196, 135);
DELETE FROM `menus` WHERE `parent_id` IN (SELECT id FROM (SELECT id FROM `menus` WHERE `title` = 'Product Costing' AND `parent_id` = 0 AND `link` = '#') x);
DELETE FROM `menus` WHERE `title` = 'Product Costing' AND `parent_id` = 0 AND `link` = '#';
DELETE FROM `permissions` WHERE `nm_permission` IN ('Price_Reference_Costing.View','Price_Reference_Costing.Manage','Master_Rate_Umum.View','Master_Rate_Umum.Manage','Flow_Process.View','Flow_Process.Manage','Product_Costing.View','Product_Costing.Manage','Report_Costing.View','Notifikasi_Costing.View','Pricelist_Dasar.View','Pricelist_Dasar.Manage','Pricelist_Dasar.Approve');
