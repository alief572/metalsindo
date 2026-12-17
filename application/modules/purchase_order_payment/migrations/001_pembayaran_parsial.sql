-- =====================================================================
-- Tahap 5 penerapan mockup 15 Des 2026: Receive Invoice -> Payment parsial
-- - Receive Invoice tidak lagi membuat Request Payment otomatis; hutang diakui saat Save.
-- - Finance mengajukan pembayaran (boleh sebagian) lewat tombol Ajukan, nilai <= sisa hutang.
-- - Satu pengajuan berjalan per invoice; invoice 'paid' hanya bila lunas, 'partial' bila dibayar sebagian.
-- Rollback: 001_pembayaran_parsial.down.sql
-- =====================================================================
ALTER TABLE `tr_invoice_po`
  ADD COLUMN `jatuh_tempo` DATE NULL DEFAULT NULL COMMENT 'Jatuh tempo pembayaran invoice (default tgl + TOP)';

ALTER TABLE `request_payment`
  ADD COLUMN `nilai_valas` DECIMAL(20,2) NULL DEFAULT NULL COMMENT 'Tipe po: nilai pengajuan dalam mata uang invoice',
  ADD COLUMN `reject_by`   VARCHAR(100)  NULL DEFAULT NULL COMMENT 'Nama penolak (Checker / Management)',
  ADD COLUMN `reject_date` DATETIME      NULL DEFAULT NULL;

ALTER TABLE `payment_approve`
  ADD COLUMN `nilai_valas` DECIMAL(20,2) NULL DEFAULT NULL COMMENT 'Tipe po: nilai cicilan dalam mata uang invoice',
  ADD COLUMN `id_request`  BIGINT UNSIGNED NULL DEFAULT NULL COMMENT 'request_payment.id asal (tipe po)',
  ADD COLUMN `reject_by`   VARCHAR(100)  NULL DEFAULT NULL COMMENT 'ikut kolom request_payment (disalin saat approve)',
  ADD COLUMN `reject_date` DATETIME      NULL DEFAULT NULL;

-- Data lama: satu request = seluruh invoice
UPDATE `request_payment` r JOIN `tr_invoice_po` i ON i.id = r.no_doc
   SET r.nilai_valas = i.total_invoice WHERE r.tipe = 'po' AND r.nilai_valas IS NULL;
UPDATE `payment_approve` p JOIN `tr_invoice_po` i ON i.id = p.no_doc
   SET p.nilai_valas = i.total_invoice WHERE p.tipe = 'po' AND p.nilai_valas IS NULL;
UPDATE `payment_approve` p JOIN `request_payment` r ON r.no_doc = p.no_doc AND r.tipe = 'po'
   SET p.id_request = r.id WHERE p.tipe = 'po' AND p.id_request IS NULL;
UPDATE `tr_invoice_po` SET jatuh_tempo = invoice_date WHERE jatuh_tempo IS NULL;
