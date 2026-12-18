DROP TABLE IF EXISTS tr_expense_detail_file;

ALTER TABLE tr_expense_detail
  DROP KEY idx_tr_expense_detail_no_doc_pr,
  DROP COLUMN id_pr_detail,
  DROP COLUMN no_pr;

ALTER TABLE tr_expense
  DROP COLUMN id_po,
  DROP COLUMN keterangan_kurang_bayar;
