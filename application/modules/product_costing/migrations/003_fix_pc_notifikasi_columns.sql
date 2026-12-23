-- =====================================================================
-- Product Costing - Fix: tambah kolom jenis & id_material ke pc_notifikasi
-- Tabel pc_notifikasi sudah ada di server tapi dibuat tanpa kolom jenis
-- dan id_material yang dibutuhkan oleh run_update() di Pc_model.
-- Rollback: 003_fix_pc_notifikasi_columns.down.sql
-- =====================================================================

-- Tambah kolom jenis (VARCHAR 40, NOT NULL default string kosong agar aman di data lama)
ALTER TABLE `pc_notifikasi`
  ADD COLUMN IF NOT EXISTS `jenis`       VARCHAR(40)  NOT NULL DEFAULT '' AFTER `id_user`,
  ADD COLUMN IF NOT EXISTS `id_material` VARCHAR(15)  DEFAULT NULL AFTER `jenis`,
  ADD COLUMN IF NOT EXISTS `created_on`  DATETIME     DEFAULT NULL AFTER `tgl`;

-- Pastikan index ada
ALTER TABLE `pc_notifikasi`
  ADD KEY IF NOT EXISTS `idx_ntf_user` (`id_user`, `dibaca`);
