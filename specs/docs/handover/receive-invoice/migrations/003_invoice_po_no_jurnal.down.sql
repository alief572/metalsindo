-- 003_invoice_po_no_jurnal.down.sql
-- Membatalkan 003. Nomor jurnal yang sudah tersimpan di invoice ikut hilang (jurnalnya sendiri tetap ada,
-- masih bisa dicari lewat acc_jurnal.no_reff = id invoice). Cadangkan tr_invoice_po terlebih dahulu.

ALTER TABLE `tr_invoice_po`
  DROP INDEX `idx_invpo_no_jurnal`,
  DROP COLUMN `no_jurnal`;
