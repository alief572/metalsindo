-- Kolom tr_expense yang dipakai modul Expense (approval Finance -> Management) tetapi belum ada.
-- Definisi mengikuti database acuan hfg_dev. Hanya menambah kolom.
ALTER TABLE tr_expense
  ADD COLUMN total_kasbon DOUBLE NULL DEFAULT 0,
  ADD COLUMN sts_finance ENUM('0','1') NOT NULL DEFAULT '0',
  ADD COLUMN app_finance_date DATETIME NULL,
  ADD COLUMN reject_reason_finance TEXT NULL;
