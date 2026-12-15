-- 001_payment_paid_no_jurnal.down.sql
-- Membatalkan 001. Nomor jurnal di pembayaran ikut hilang (jurnal tetap ada, dicari lewat acc_japh.no_reff).
-- Cadangkan tr_payment_paid terlebih dahulu.

ALTER TABLE `tr_payment_paid`
  DROP INDEX `idx_paid_no_jurnal`,
  DROP COLUMN `no_jurnal`;
