-- 001_payment_paid_no_jurnal.sql
-- Nomor jurnal BUK pembayaran (acc_japh.nomor) disimpan di tr_payment_paid.
-- Dipakai Pembayaran_material::_insert_jurnal_payment (update no_jurnal) dan tampilan jurnal pembayaran.
-- Target  : metalsindo_live (lokal). Tidak idempotent.
-- Dibuat  : 2026-12-11 (kolom dipakai di kode tetapi belum ada; error 1054 Unknown column no_jurnal).

ALTER TABLE `tr_payment_paid`
  ADD COLUMN `no_jurnal` VARCHAR(25) NULL DEFAULT NULL COMMENT 'acc_japh.nomor jurnal BUK pembayaran' AFTER `bank_charge`,
  ADD INDEX `idx_paid_no_jurnal` (`no_jurnal`);
