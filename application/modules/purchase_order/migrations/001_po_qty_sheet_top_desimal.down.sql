-- Pembatalan 001_po_qty_sheet_top_desimal.sql (desimal TOP akan terpotong)
ALTER TABLE `dt_trans_po` DROP COLUMN `qty_sheet`;
ALTER TABLE `tr_top_po`
  MODIFY COLUMN `progress` INT NOT NULL,
  MODIFY COLUMN `nilai`    INT NOT NULL;
