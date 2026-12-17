-- =====================================================================
-- Product Costing - Tahap A0 (15 Des 2026): permission dan menu untuk seluruh modul baru, menu lama disembunyikan.
-- Mockup: price_reference_purchase, price_reference_costing, master_rate_umum, flow_process, product_costing,
--         report_costing, notifikasi, pricelist_dasar, pricelist_approval.
-- Menu lama yang digantikan hanya DISEMBUNYIKAN (status 0), data dan kode tidak dihapus:
--   157 Price Reference (price_ref), 172 Master Rate Non Ferrous, 199 Master Rate Ferrous, 196 Pricelist, 135 Set Bottom Price.
-- Hak akses: berikan lewat Group Permission (admin otomatis boleh).
-- Rollback: 001_a0_menu_dan_permission.down.sql
-- =====================================================================
INSERT INTO `permissions` (`nm_permission`, `ket`, `nm_menu`, `created_on`, `created_by`) VALUES
  ('Price_Reference_Costing.View',     'View',                         'Price Reference Costing', NOW(), '1'),
  ('Price_Reference_Costing.Manage',   'Update harga (penerima notifikasi kedaluwarsa)', 'Price Reference Costing', NOW(), '1'),
  ('Master_Rate_Umum.View',    'View',                         'Master Rate Umum', NOW(), '1'),
  ('Master_Rate_Umum.Manage',  'Ubah (versi baru)',            'Master Rate Umum', NOW(), '1'),
  ('Flow_Process.View',        'View',                         'Flow Process', NOW(), '1'),
  ('Flow_Process.Manage',     'Ubah Flow Process',            'Flow Process', NOW(), '1'),
  ('Product_Costing.View',    'View',                         'Product Costing', NOW(), '1'),
  ('Product_Costing.Manage',  'Update Costing',               'Product Costing', NOW(), '1'),
  ('Report_Costing.View',     'View',                         'Report Costing Detail', NOW(), '1'),
  ('Notifikasi_Costing.View', 'View',                         'Notifikasi Costing', NOW(), '1'),
  ('Pricelist_Dasar.View',    'View',                         'Pricelist Dasar', NOW(), '1'),
  ('Pricelist_Dasar.Manage',  'Buat dan ajukan pricelist',    'Pricelist Dasar', NOW(), '1'),
  ('Pricelist_Dasar.Approve', 'Setujui / tolak pricelist (Management)', 'Pricelist Dasar', NOW(), '1');

-- Menu induk "Product Costing" (sidebar utama)
INSERT INTO `menus` (`title`, `link`, `icon`, `target`, `group_menu`, `parent_id`, `permission_id`, `status`, `order`, `created_on`, `created_by`, `pusat`)
SELECT 'Product Costing', '#', 'fa fa-calculator', '', 1, 0, p.`id_permission`, 1, 8, NOW(), 1, 0
FROM `permissions` p WHERE p.`nm_permission` = 'Product_Costing.View';
SET @pid = LAST_INSERT_ID();

INSERT INTO `menus` (`title`, `link`, `icon`, `target`, `group_menu`, `parent_id`, `permission_id`, `status`, `order`, `created_on`, `created_by`, `pusat`)
SELECT t.title, t.link, 'fa fa-angle-right', 'sametab', 1, @pid, p.`id_permission`, 1, t.ord, NOW(), 1, 0
FROM (
  SELECT 'Price Reference Purchase' AS title, 'price_reference_purchase' AS link, 'Price_Reference_Costing.View' AS perm, 1 AS ord
  UNION ALL SELECT 'Price Reference Costing', 'price_reference_costing', 'Price_Reference_Costing.View', 2
  UNION ALL SELECT 'Master Rate Umum',        'master_rate_umum',        'Master_Rate_Umum.View', 3
  UNION ALL SELECT 'Flow Process',            'flow_process',            'Flow_Process.View', 4
  UNION ALL SELECT 'Product Costing',         'product_costing',         'Product_Costing.View', 5
  UNION ALL SELECT 'Report Costing Detail',   'report_costing',          'Report_Costing.View', 6
  UNION ALL SELECT 'Notifikasi Costing',      'notifikasi_costing',      'Notifikasi_Costing.View', 7
  UNION ALL SELECT 'Pricelist',               'pricelist_dasar',         'Pricelist_Dasar.View', 8
  UNION ALL SELECT 'Approval Pricelist',      'pricelist_dasar/approval', 'Pricelist_Dasar.Approve', 9
) t JOIN `permissions` p ON p.`nm_permission` = t.perm;

-- Sembunyikan menu lama yang digantikan
UPDATE `menus` SET `status` = 0 WHERE `id` IN (157, 172, 199, 196, 135) AND `link` IN ('price_ref', 'master_rate', 'masterrate_ferrous', 'pricelist', 'set_bottom_price');
