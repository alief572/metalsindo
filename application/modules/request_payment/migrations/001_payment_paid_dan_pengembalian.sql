-- Kolom yang dipakai kode Payment (pembayaran_material: cancel_payment, set_jurnal)
-- dan Pengembalian Expense (request_payment: approval pengembalian) hasil port dari harapan.
-- Definisi mengikuti db_harapan. Hanya menambah kolom, sintaks MySQL dan MariaDB; JALANKAN SEKALI (error "Duplicate column" bila kolom sudah ada).
ALTER TABLE tr_payment_paid
  ADD COLUMN tgl_bayar DATE NULL,
  ADD COLUMN coa_bank VARCHAR(20) NULL,
  ADD COLUMN nm_coa_bank VARCHAR(200) NULL,
  ADD COLUMN supplier VARCHAR(50) NULL,
  ADD COLUMN nm_supplier VARCHAR(200) NULL,
  ADD COLUMN mata_uang VARCHAR(10) NULL,
  ADD COLUMN kurs_payment DECIMAL(20,4) NOT NULL DEFAULT 0.0000,
  ADD COLUMN payment_bank DECIMAL(20,2) NOT NULL DEFAULT 0.00,
  ADD COLUMN payment_bank_charge DECIMAL(20,2) NOT NULL DEFAULT 0.00,
  ADD COLUMN total_doc DECIMAL(20,2) NOT NULL DEFAULT 0.00,
  ADD COLUMN selisih_total DECIMAL(20,2) NOT NULL DEFAULT 0.00,
  ADD COLUMN keterangan_pembayaran TEXT NULL,
  ADD COLUMN link_doc VARCHAR(255) NULL;

ALTER TABLE tr_pengembalian_expense
  ADD COLUMN status VARCHAR(5) NULL,
  ADD COLUMN app_by VARCHAR(100) NULL,
  ADD COLUMN app_date DATETIME NULL,
  ADD COLUMN reject_by VARCHAR(100) NULL,
  ADD COLUMN reject_date DATETIME NULL;
