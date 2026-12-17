-- =====================================================================
-- Tahap 6 penerapan mockup 15 Des 2026: menu Kartu Hutang Supplier
-- Sumber data: tr_invoice_po (hutang diakui saat Receive Invoice) + request_payment / payment_approve tipe po (cicilan).
-- Tabel lama tr_kartu_hutang (jurnal lama) tidak dipakai dan tidak diubah.
-- Hak akses: berikan Kartu_Hutang.View ke grup Finance, Accounting, Management lewat menu Group Permission.
-- Rollback: 001_kartu_hutang.down.sql
-- =====================================================================
INSERT INTO `permissions` (`nm_permission`, `ket`, `nm_menu`, `created_on`, `created_by`) VALUES
  ('Kartu_Hutang.View',   'View',   'Kartu Hutang', NOW(), '1'),
  ('Kartu_Hutang.Manage', 'Ajukan pembayaran', 'Kartu Hutang', NOW(), '1');

-- Menu di bawah "Payment" (id 246)
INSERT INTO `menus` (`title`, `link`, `icon`, `target`, `group_menu`, `parent_id`, `permission_id`, `status`, `order`, `created_on`, `created_by`, `pusat`)
SELECT 'Kartu Hutang', 'kartu_hutang', 'fa fa-angle-right', 'sametab', 1, 246, p.`id_permission`, 1, 5, NOW(), 1, 0
FROM `permissions` p WHERE p.`nm_permission` = 'Kartu_Hutang.View';
