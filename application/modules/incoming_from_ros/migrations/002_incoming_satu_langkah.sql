-- =====================================================================
-- Tahap 4 penerapan mockup 15 Des 2026: Incoming dari ROS satu langkah
-- Submit langsung membuat stok + jurnal (JV007 Import / JV002 Lokal) + kode incoming.
-- Finalize Incoming tidak dipakai lagi (menu disembunyikan, kode tetap ada).
-- Rollback: 002_incoming_satu_langkah.down.sql
-- =====================================================================
ALTER TABLE `tr_ros_coil`
  ADD COLUMN `lot_no`      VARCHAR(50)  NULL DEFAULT NULL COMMENT 'Nomor Lot per pack (wajib sebelum Submit)',
  ADD COLUMN `id_customer` VARCHAR(30)  NULL DEFAULT NULL COMMENT 'Customer pemesan pack (boleh kosong = stok umum)',
  ADD COLUMN `qty_sheet`   INT          NULL DEFAULT NULL COMMENT 'Qty Sheet diterima per palet',
  ADD COLUMN `sheet_note`  VARCHAR(255) NULL DEFAULT NULL COMMENT 'Alasan bila Qty Sheet di luar toleransi';

-- Hak akses melihat nilai Rupiah dan jurnal incoming (Accounting)
INSERT INTO `permissions` (`nm_permission`, `ket`, `nm_menu`, `created_on`, `created_by`) VALUES
  ('Incoming_From_ROS.Accounting', 'Lihat nilai dan jurnal', 'Incoming dari ROS', NOW(), '1');

UPDATE `menus` SET `status` = 0 WHERE `link` = 'finalize_incoming';
UPDATE `menus` SET `title` = 'Incoming Based on ROS' WHERE `link` = 'incoming_from_ros';
