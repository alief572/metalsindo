-- Rollback 001. HATI-HATI: menghapus kolom/tabel baru beserta datanya (item_status, no_item, dll).
ALTER TABLE `ms_budget_rutin` DROP COLUMN IF EXISTS `masa_berlaku`, DROP COLUMN IF EXISTS `masa_awal`, DROP COLUMN IF EXISTS `aktif`;
ALTER TABLE `tr_pengajuan_rutin_detail`
  DROP INDEX IF EXISTS `uq_no_item`, DROP INDEX IF EXISTS `idx_item_status`, DROP INDEX IF EXISTS `idx_revisi_dari`, DROP INDEX IF EXISTS `idx_id_budget`;
ALTER TABLE `tr_pengajuan_rutin_detail`
  DROP COLUMN IF EXISTS `no_item`, DROP COLUMN IF EXISTS `item_status`, DROP COLUMN IF EXISTS `item_reject_ket`,
  DROP COLUMN IF EXISTS `item_approved_by`, DROP COLUMN IF EXISTS `item_approved_date`, DROP COLUMN IF EXISTS `revisi_dari`,
  DROP COLUMN IF EXISTS `diajukan_ulang_sebagai`, DROP COLUMN IF EXISTS `closed_note`, DROP COLUMN IF EXISTS `closed_by`, DROP COLUMN IF EXISTS `closed_at`;
ALTER TABLE `tr_pengajuan_rutin`
  DROP COLUMN IF EXISTS `periode`, DROP COLUMN IF EXISTS `approved_by`, DROP COLUMN IF EXISTS `approved_date`,
  DROP COLUMN IF EXISTS `reject_by`, DROP COLUMN IF EXISTS `reject_date`;
DROP TABLE IF EXISTS `ms_periodik_counter`;