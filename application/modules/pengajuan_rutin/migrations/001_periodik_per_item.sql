-- Pengajuan Pembayaran Periodik per item (porting dari harapan: periodik_per_item_tahap1.sql + periodik_masa_berlaku_tahap3.sql)
-- Target: metalsindo_dev (MariaDB 10.4). Idempotent: aman dijalankan ulang. Hanya ADD.
-- item_status = approval pengajuan; kolom `status` (siklus pembayaran, dibaca request_payment/expense) TIDAK disentuh.

CREATE TABLE IF NOT EXISTS `ms_periodik_counter` (
  `kode`    VARCHAR(5)   NOT NULL COMMENT 'BP atau PI',
  `periode` VARCHAR(6)   NOT NULL COMMENT 'YYMM untuk BP, YYYY untuk PI',
  `last_no` INT UNSIGNED NOT NULL DEFAULT 0,
  PRIMARY KEY (`kode`, `periode`)
) ENGINE=InnoDB DEFAULT CHARSET=latin1;

ALTER TABLE `tr_pengajuan_rutin`
  ADD COLUMN IF NOT EXISTS `periode` CHAR(7) NULL DEFAULT NULL COMMENT 'Periode pembayaran YYYY-MM' AFTER `tanggal_doc`,
  ADD COLUMN IF NOT EXISTS `approved_by`   VARCHAR(10) NULL DEFAULT NULL,
  ADD COLUMN IF NOT EXISTS `approved_date` DATETIME    NULL DEFAULT NULL,
  ADD COLUMN IF NOT EXISTS `reject_by`     VARCHAR(10) NULL DEFAULT NULL,
  ADD COLUMN IF NOT EXISTS `reject_date`   DATETIME    NULL DEFAULT NULL;

ALTER TABLE `tr_pengajuan_rutin_detail`
  ADD COLUMN IF NOT EXISTS `no_item` VARCHAR(30) NULL DEFAULT NULL COMMENT 'Nomor item, format PI-YYYY-NNNNN' AFTER `no_doc`,
  ADD COLUMN IF NOT EXISTS `item_status` TINYINT(1) NOT NULL DEFAULT 0 COMMENT '0 menunggu, 1 approved, 2 proses finance, 8 ditolak approver, 9 ditolak RP. BUKAN kolom status.',
  ADD COLUMN IF NOT EXISTS `item_reject_ket` TEXT NULL DEFAULT NULL,
  ADD COLUMN IF NOT EXISTS `item_approved_by` VARCHAR(100) NULL DEFAULT NULL,
  ADD COLUMN IF NOT EXISTS `item_approved_date` DATETIME NULL DEFAULT NULL,
  ADD COLUMN IF NOT EXISTS `revisi_dari` VARCHAR(30) NULL DEFAULT NULL COMMENT 'no_item yang direvisi oleh item ini',
  ADD COLUMN IF NOT EXISTS `diajukan_ulang_sebagai` VARCHAR(30) NULL DEFAULT NULL COMMENT 'no_item pengganti bila ditolak lalu diajukan ulang',
  ADD COLUMN IF NOT EXISTS `closed_note` TEXT NULL DEFAULT NULL COMMENT 'Alasan tidak diajukan ulang',
  ADD COLUMN IF NOT EXISTS `closed_by` VARCHAR(100) NULL DEFAULT NULL,
  ADD COLUMN IF NOT EXISTS `closed_at` DATETIME NULL DEFAULT NULL;

ALTER TABLE `tr_pengajuan_rutin_detail`
  ADD UNIQUE KEY IF NOT EXISTS `uq_no_item` (`no_item`),
  ADD KEY IF NOT EXISTS `idx_item_status` (`item_status`),
  ADD KEY IF NOT EXISTS `idx_revisi_dari` (`revisi_dari`),
  ADD KEY IF NOT EXISTS `idx_id_budget` (`id_budget`);

ALTER TABLE `ms_budget_rutin`
  ADD COLUMN IF NOT EXISTS `masa_berlaku` INT UNSIGNED NOT NULL DEFAULT 0 COMMENT '0 = Selalu, n = Terbatas n kali',
  ADD COLUMN IF NOT EXISTS `masa_awal` INT UNSIGNED NOT NULL DEFAULT 0 COMMENT 'Sudah dibayar sebelum dicatat di sistem',
  ADD COLUMN IF NOT EXISTS `aktif` TINYINT(1) NOT NULL DEFAULT 1;

-- Backfill data lama (hanya baris yang belum terisi; item_status hanya untuk baris yang masih default 0 dan header sudah diputuskan).
UPDATE `tr_pengajuan_rutin` SET `periode` = DATE_FORMAT(`tanggal_doc`, '%Y-%m') WHERE `periode` IS NULL;
UPDATE `tr_pengajuan_rutin_detail` d
JOIN `tr_pengajuan_rutin` h ON h.no_doc = d.no_doc
SET d.`item_status` = CASE
      WHEN h.`status` = 9     THEN 9
      WHEN h.`sts_reject` = 1 THEN 8
      WHEN h.`status` = 2     THEN 2
      WHEN h.`status` = 1     THEN 1
      ELSE 0
    END,
    d.`item_reject_ket` = IF(h.`status` = 9 OR h.`sts_reject` = 1, h.`reject_ket`, NULL)
WHERE d.`item_status` = 0 AND d.`item_approved_date` IS NULL AND d.`no_item` IS NULL;