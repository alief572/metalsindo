-- 003_invoice_po_no_jurnal.sql
-- Nomor jurnal otomatis Receive Invoice (JV009 DP, JV011/JV008 Incoming) disimpan di invoice.
-- Dipakai Purchase_order_payment_model::save_invoice_with_request (update no_jurnal) dan daftar invoice / pencarian.
-- Target  : metalsindo_live (lokal). Tidak idempotent. Tidak bergantung pada 002.
-- Dibuat  : 2026-12-11 (file ini disebut di kode tetapi belum pernah dibuat; error 1054 Unknown column no_jurnal).

ALTER TABLE `tr_invoice_po`
  ADD COLUMN `no_jurnal` VARCHAR(25) NULL DEFAULT NULL COMMENT 'acc_javh.nomor jurnal otomatis Receive Invoice' AFTER `id_request_payment`,
  ADD INDEX `idx_invpo_no_jurnal` (`no_jurnal`);
