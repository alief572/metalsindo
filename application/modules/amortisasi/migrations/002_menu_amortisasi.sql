-- =====================================================================
-- Menu + permission Amortisasi (idempotent, aman dijalankan ulang).
-- Penempatan sama dengan harapan: di bawah "Master Assets" (menus.id 165, anak dari Master Data),
-- setelah "Depreciation" (order 3). Harapan tidak punya menu terpisah untuk Log Jurnal
-- (diakses dari tombol "Log Jurnal" di halaman Amortisasi, route amortisasi/log_jurnal).
-- Hak akses: berikan Amortisasi.* ke grup terkait lewat menu Group Permission.
-- Rollback: 002_menu_amortisasi.down.sql
-- =====================================================================

INSERT INTO `permissions` (`nm_permission`, `ket`, `nm_menu`, `created_on`, `created_by`)
SELECT 'Amortisasi.View', 'View', 'Amortisasi', NOW(), '1' FROM DUAL
WHERE NOT EXISTS (SELECT 1 FROM `permissions` WHERE `nm_permission` = 'Amortisasi.View');

INSERT INTO `permissions` (`nm_permission`, `ket`, `nm_menu`, `created_on`, `created_by`)
SELECT 'Amortisasi.Add', 'Add', 'Amortisasi', NOW(), '1' FROM DUAL
WHERE NOT EXISTS (SELECT 1 FROM `permissions` WHERE `nm_permission` = 'Amortisasi.Add');

INSERT INTO `permissions` (`nm_permission`, `ket`, `nm_menu`, `created_on`, `created_by`)
SELECT 'Amortisasi.Manage', 'Manage', 'Amortisasi', NOW(), '1' FROM DUAL
WHERE NOT EXISTS (SELECT 1 FROM `permissions` WHERE `nm_permission` = 'Amortisasi.Manage');

INSERT INTO `permissions` (`nm_permission`, `ket`, `nm_menu`, `created_on`, `created_by`)
SELECT 'Amortisasi.Delete', 'Delete', 'Amortisasi', NOW(), '1' FROM DUAL
WHERE NOT EXISTS (SELECT 1 FROM `permissions` WHERE `nm_permission` = 'Amortisasi.Delete');

INSERT INTO `menus` (`title`, `link`, `icon`, `target`, `group_menu`, `parent_id`, `permission_id`, `status`, `order`, `created_on`, `created_by`, `pusat`)
SELECT 'Amortisasi', 'amortisasi', 'fa fa-angle-right', 'sametab', 1, 165, p.`id_permission`, 1, 4, NOW(), 1, 0
FROM `permissions` p
WHERE p.`nm_permission` = 'Amortisasi.View'
  AND EXISTS (SELECT 1 FROM (SELECT `id` FROM `menus` WHERE `id` = 165) m)
  AND NOT EXISTS (SELECT 1 FROM (SELECT `id` FROM `menus` WHERE `link` = 'amortisasi') x)
LIMIT 1;
