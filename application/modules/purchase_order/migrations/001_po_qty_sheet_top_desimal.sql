-- 001_po_qty_sheet_top_desimal.sql
-- Modul   : purchase_order (Tahap 2 penerapan update mockup 15 Des 2026)
-- Tujuan  : (1) dt_trans_po.qty_sheet: jumlah lembar PO Sheet (Total Weight tetap dasar nilai PO).
--           (2) tr_top_po.progress dan nilai berdesimal (TOP USD perlu desimal; sebelumnya INT).
-- Target  : metalsindo_live (lokal). Jalankan SEKALI. Pembatalan: 001_po_qty_sheet_top_desimal.down.sql

ALTER TABLE `dt_trans_po`
  ADD COLUMN `qty_sheet` DOUBLE(40,2) NULL DEFAULT NULL COMMENT 'Qty Sheet (lembar) PO Sheet' AFTER `qty`;

ALTER TABLE `tr_top_po`
  MODIFY COLUMN `progress` DECIMAL(7,2)  NOT NULL COMMENT 'Progress (%)',
  MODIFY COLUMN `nilai`    DECIMAL(20,3) NOT NULL COMMENT 'Value TOP (mata uang PO)';
