-- Struktur untuk fitur yang diport dari modul expense harapan:
--  * Expense Report berdasarkan Kasbon (expense/create_report, save report_mode=1)
--  * kolom tr_expense.id_po (ada di db_harapan, belum ada di metalsindo)
-- Hanya menambah kolom / tabel. Rollback: 002_expense_report_kasbon.down.sql

ALTER TABLE tr_expense
  ADD COLUMN id_po VARCHAR(100) NULL DEFAULT NULL,
  ADD COLUMN keterangan_kurang_bayar TEXT NULL DEFAULT NULL;

-- Penanda baris expense hasil form Expense Report kasbon
-- (id_pr_detail = tr_pr_detail_kasbon.id_detail, no_pr = tr_pr_detail_kasbon.no_pr)
ALTER TABLE tr_expense_detail
  ADD COLUMN id_pr_detail VARCHAR(45) NULL DEFAULT NULL,
  ADD COLUMN no_pr VARCHAR(45) NULL DEFAULT NULL,
  ADD KEY idx_tr_expense_detail_no_doc_pr (no_doc, id_pr_detail);

-- Lampiran bon / bukti per item realisasi (multi file)
CREATE TABLE IF NOT EXISTS tr_expense_detail_file (
  id INT(11) NOT NULL AUTO_INCREMENT,
  no_doc VARCHAR(50) NOT NULL,
  id_detail BIGINT(20) NOT NULL,
  doc_file VARCHAR(255) NOT NULL,
  created_by VARCHAR(50) NULL DEFAULT NULL,
  created_on DATETIME NULL DEFAULT CURRENT_TIMESTAMP,
  PRIMARY KEY (id),
  KEY idx_tr_expense_detail_file_doc (no_doc, id_detail)
) ENGINE=InnoDB DEFAULT CHARSET=latin1;
