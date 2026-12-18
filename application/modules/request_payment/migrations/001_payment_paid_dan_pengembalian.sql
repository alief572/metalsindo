-- Kolom yang dipakai kode Payment (pembayaran_material: cancel_payment, set_jurnal)
-- dan Pengembalian Expense (request_payment: approval pengembalian) hasil port dari harapan.
-- Definisi mengikuti db_harapan. Hanya menambah kolom, aman dijalankan ulang (MariaDB IF NOT EXISTS).
ALTER TABLE tr_payment_paid
  ADD COLUMN IF NOT EXISTS tgl_bayar DATE NULL,
  ADD COLUMN IF NOT EXISTS coa_bank VARCHAR(20) NULL,
  ADD COLUMN IF NOT EXISTS nm_coa_bank VARCHAR(200) NULL,
  ADD COLUMN IF NOT EXISTS supplier VARCHAR(50) NULL,
  ADD COLUMN IF NOT EXISTS nm_supplier VARCHAR(200) NULL,
  ADD COLUMN IF NOT EXISTS mata_uang VARCHAR(10) NULL,
  ADD COLUMN IF NOT EXISTS kurs_payment DECIMAL(20,4) NOT NULL DEFAULT 0.0000,
  ADD COLUMN IF NOT EXISTS payment_bank DECIMAL(20,2) NOT NULL DEFAULT 0.00,
  ADD COLUMN IF NOT EXISTS payment_bank_charge DECIMAL(20,2) NOT NULL DEFAULT 0.00,
  ADD COLUMN IF NOT EXISTS total_doc DECIMAL(20,2) NOT NULL DEFAULT 0.00,
  ADD COLUMN IF NOT EXISTS selisih_total DECIMAL(20,2) NOT NULL DEFAULT 0.00,
  ADD COLUMN IF NOT EXISTS keterangan_pembayaran TEXT NULL,
  ADD COLUMN IF NOT EXISTS link_doc VARCHAR(255) NULL;

ALTER TABLE tr_pengembalian_expense
  ADD COLUMN IF NOT EXISTS status VARCHAR(5) NULL,
  ADD COLUMN IF NOT EXISTS app_by VARCHAR(100) NULL,
  ADD COLUMN IF NOT EXISTS app_date DATETIME NULL,
  ADD COLUMN IF NOT EXISTS reject_by VARCHAR(100) NULL,
  ADD COLUMN IF NOT EXISTS reject_date DATETIME NULL;
