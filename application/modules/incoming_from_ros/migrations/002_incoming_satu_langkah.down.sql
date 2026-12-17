ALTER TABLE `tr_ros_coil` DROP COLUMN `lot_no`, DROP COLUMN `id_customer`, DROP COLUMN `qty_sheet`, DROP COLUMN `sheet_note`;
DELETE gp FROM `group_permissions` gp JOIN `permissions` p ON p.`id_permission` = gp.`id_permission` WHERE p.`nm_permission` = 'Incoming_From_ROS.Accounting';
DELETE FROM `permissions` WHERE `nm_permission` = 'Incoming_From_ROS.Accounting';
UPDATE `menus` SET `status` = 1 WHERE `link` = 'finalize_incoming';
UPDATE `menus` SET `title` = 'Incoming dari ROS (Import)' WHERE `link` = 'incoming_from_ros';
