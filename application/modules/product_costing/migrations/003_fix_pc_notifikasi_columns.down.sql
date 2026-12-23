-- Rollback 003
ALTER TABLE `pc_notifikasi`
  DROP COLUMN IF EXISTS `jenis`,
  DROP COLUMN IF EXISTS `id_material`,
  DROP COLUMN IF EXISTS `created_on`;
