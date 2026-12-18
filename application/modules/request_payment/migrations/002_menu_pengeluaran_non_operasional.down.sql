-- Menghapus menu dan permission yang dibuat oleh 002_menu_pengeluaran_non_operasional.sql.
-- Urutan menu lama (Payment) tidak dikembalikan.
DELETE FROM menus WHERE link IN (
  'request_payment/payment_list', 'request_payment/list_return', 'expense/monitoring_lebih_expense',
  'request_mutasi/index', 'request_mutasi/mutasi', 'request_mutasi/index_transaksi', 'request_mutasi/approval_mutasi'
);
DELETE FROM menus WHERE title = 'Mutasi Bank' AND link = '#';

DELETE gp FROM group_permissions gp JOIN permissions p ON p.id_permission = gp.id_permission
WHERE p.nm_permission REGEXP '^(Payment_List|Pengembalian_Expense|Monitoring_Lebih_Expense|Mutasi_Bank|Request_Mutasi|List_Mutasi|Transaksi_Bank|Approval_Mutasi)\\.';
DELETE up FROM user_permissions up JOIN permissions p ON p.id_permission = up.id_permission
WHERE p.nm_permission REGEXP '^(Payment_List|Pengembalian_Expense|Monitoring_Lebih_Expense|Mutasi_Bank|Request_Mutasi|List_Mutasi|Transaksi_Bank|Approval_Mutasi)\\.';
DELETE FROM permissions
WHERE nm_permission REGEXP '^(Payment_List|Pengembalian_Expense|Monitoring_Lebih_Expense|Mutasi_Bank|Request_Mutasi|List_Mutasi|Transaksi_Bank|Approval_Mutasi)\\.';
