-- Report Stock Value (20 Des 2026): hanya permission dan menu, tidak ada tabel baru.
-- Jalankan sekali. Menu: di bawah "Warehouse Material" (id 190), setelah "Report Incoming" (order 11).
INSERT INTO `permissions` (`nm_permission`, `ket`, `nm_menu`, `created_on`, `created_by`) VALUES
  ('Report_Stock_Value.View', 'View', 'Report Stock Value', NOW(), '1');

INSERT INTO `menus` (`title`, `link`, `icon`, `target`, `group_menu`, `parent_id`, `permission_id`, `status`, `order`, `created_on`, `created_by`, `pusat`)
SELECT 'Report Stock Value', 'report_stock_value', 'fa fa-angle-right', 'sametab', 1, 190, p.`id_permission`, 1, 12, NOW(), 1, 0
FROM `permissions` p
WHERE p.`nm_permission` = 'Report_Stock_Value.View';
