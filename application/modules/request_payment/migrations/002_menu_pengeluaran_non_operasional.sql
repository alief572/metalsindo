-- Menu tambahan di bawah "Payment" dan "Approval", menyesuaikan struktur menu harapan
-- (Pengeluaran Non Operasional / Approval Non Operasional).
-- Aman dijalankan ulang: permission dan menu hanya dibuat jika belum ada.

SET @pay := (SELECT id FROM menus WHERE title = 'Payment'  AND parent_id = 0 ORDER BY id LIMIT 1);
SET @app := (SELECT id FROM menus WHERE title = 'Approval' AND parent_id = 0 ORDER BY id LIMIT 1);
SET @ic := 'fa fa-angle-right';
SET @tg := 'sametab';
SET @gm := (SELECT group_menu FROM menus WHERE id = @pay);

-- 1) Permission (View/Add/Manage/Delete) untuk menu baru
INSERT INTO permissions (nm_permission, ket, nm_menu, created_on, created_by)
SELECT CONCAT(n.p, '.', k.k), k.k, n.m, NOW(), '1'
FROM (
  SELECT 'Payment_List' p, 'Payment List' m
  UNION ALL SELECT 'Pengembalian_Expense', 'Pengembalian Expense'
  UNION ALL SELECT 'Monitoring_Lebih_Expense', 'Lebih Expense (Reimburse)'
  UNION ALL SELECT 'Mutasi_Bank', 'Mutasi Bank'
  UNION ALL SELECT 'Request_Mutasi', 'Request Mutasi'
  UNION ALL SELECT 'List_Mutasi', 'List Mutasi'
  UNION ALL SELECT 'Transaksi_Bank', 'Transaksi Bank'
  UNION ALL SELECT 'Approval_Mutasi', 'Approval Mutasi'
) n
CROSS JOIN (SELECT 'View' k UNION ALL SELECT 'Add' UNION ALL SELECT 'Manage' UNION ALL SELECT 'Delete') k
WHERE NOT EXISTS (SELECT 1 FROM permissions x WHERE x.nm_permission = CONCAT(n.p, '.', k.k));

-- 2) Menu baru di bawah Payment
INSERT INTO menus (title, link, icon, target, group_menu, parent_id, permission_id, status, `order`, created_on, created_by, pusat)
SELECT 'Payment List', 'request_payment/payment_list', @ic, @tg, @gm, @pay,
       (SELECT id_permission FROM permissions WHERE nm_permission = 'Payment_List.View'), 1, 6, NOW(), 1, 0
FROM DUAL WHERE NOT EXISTS (SELECT 1 FROM menus WHERE link = 'request_payment/payment_list');

INSERT INTO menus (title, link, icon, target, group_menu, parent_id, permission_id, status, `order`, created_on, created_by, pusat)
SELECT 'Pengembalian Expense', 'request_payment/list_return', @ic, @tg, @gm, @pay,
       (SELECT id_permission FROM permissions WHERE nm_permission = 'Pengembalian_Expense.View'), 1, 11, NOW(), 1, 0
FROM DUAL WHERE NOT EXISTS (SELECT 1 FROM menus WHERE link = 'request_payment/list_return');

INSERT INTO menus (title, link, icon, target, group_menu, parent_id, permission_id, status, `order`, created_on, created_by, pusat)
SELECT 'Lebih Expense (Reimburse)', 'expense/monitoring_lebih_expense', @ic, @tg, @gm, @pay,
       (SELECT id_permission FROM permissions WHERE nm_permission = 'Monitoring_Lebih_Expense.View'), 1, 12, NOW(), 1, 0
FROM DUAL WHERE NOT EXISTS (SELECT 1 FROM menus WHERE link = 'expense/monitoring_lebih_expense');

INSERT INTO menus (title, link, icon, target, group_menu, parent_id, permission_id, status, `order`, created_on, created_by, pusat)
SELECT 'Mutasi Bank', '#', @ic, @tg, @gm, @pay,
       (SELECT id_permission FROM permissions WHERE nm_permission = 'Mutasi_Bank.View'), 1, 13, NOW(), 1, 0
FROM DUAL WHERE NOT EXISTS (SELECT 1 FROM menus WHERE title = 'Mutasi Bank' AND parent_id = @pay);

SET @mb := (SELECT id FROM menus WHERE title = 'Mutasi Bank' AND parent_id = @pay ORDER BY id LIMIT 1);

INSERT INTO menus (title, link, icon, target, group_menu, parent_id, permission_id, status, `order`, created_on, created_by, pusat)
SELECT 'Request Mutasi', 'request_mutasi/index', @ic, @tg, @gm, @mb,
       (SELECT id_permission FROM permissions WHERE nm_permission = 'Request_Mutasi.View'), 1, 1, NOW(), 1, 0
FROM DUAL WHERE NOT EXISTS (SELECT 1 FROM menus WHERE link = 'request_mutasi/index');

INSERT INTO menus (title, link, icon, target, group_menu, parent_id, permission_id, status, `order`, created_on, created_by, pusat)
SELECT 'List Mutasi', 'request_mutasi/mutasi', @ic, @tg, @gm, @mb,
       (SELECT id_permission FROM permissions WHERE nm_permission = 'List_Mutasi.View'), 1, 2, NOW(), 1, 0
FROM DUAL WHERE NOT EXISTS (SELECT 1 FROM menus WHERE link = 'request_mutasi/mutasi');

INSERT INTO menus (title, link, icon, target, group_menu, parent_id, permission_id, status, `order`, created_on, created_by, pusat)
SELECT 'Transaksi Bank', 'request_mutasi/index_transaksi', @ic, @tg, @gm, @mb,
       (SELECT id_permission FROM permissions WHERE nm_permission = 'Transaksi_Bank.View'), 1, 3, NOW(), 1, 0
FROM DUAL WHERE NOT EXISTS (SELECT 1 FROM menus WHERE link = 'request_mutasi/index_transaksi');

-- 3) Menu baru di bawah Approval
INSERT INTO menus (title, link, icon, target, group_menu, parent_id, permission_id, status, `order`, created_on, created_by, pusat)
SELECT 'Approval Mutasi', 'request_mutasi/approval_mutasi', @ic, @tg, @gm, @app,
       (SELECT id_permission FROM permissions WHERE nm_permission = 'Approval_Mutasi.View'), 1, 12, NOW(), 1, 0
FROM DUAL WHERE NOT EXISTS (SELECT 1 FROM menus WHERE link = 'request_mutasi/approval_mutasi');

-- 4) Urutan menu Payment disamakan dengan harapan
UPDATE menus SET `order` = 1  WHERE parent_id = @pay AND link = 'expense/transport';
UPDATE menus SET `order` = 2  WHERE parent_id = @pay AND link = 'expense/transport_req';
UPDATE menus SET `order` = 3  WHERE parent_id = @pay AND link = 'expense/transport_req_all';
UPDATE menus SET `order` = 4  WHERE parent_id = @pay AND link = 'pengajuan_rutin';
UPDATE menus SET `order` = 5  WHERE parent_id = @pay AND link = 'request_payment/index';
UPDATE menus SET `order` = 6  WHERE parent_id = @pay AND link = 'request_payment/payment_list';
UPDATE menus SET `order` = 7  WHERE parent_id = @pay AND link = 'pembayaran_material/payment_list';
UPDATE menus SET `order` = 8  WHERE parent_id = @pay AND link = 'request_payment/payment_jurnal_list';
UPDATE menus SET `order` = 9  WHERE parent_id = @pay AND title = 'Kasbon'  AND link = '#';
UPDATE menus SET `order` = 10 WHERE parent_id = @pay AND title = 'Expense' AND link = '#';
