-- 001_add_hscode_alias_to_ms_inventory_category3.down.sql
-- Membatalkan 001_add_hscode_alias_to_ms_inventory_category3.sql. PERHATIAN: isi Alias Name dan HS Code material ikut terhapus.

ALTER TABLE `ms_inventory_category3`
  DROP INDEX `idx_inv3_hscode`,
  DROP COLUMN `hscode`,
  DROP COLUMN `nm_alias`;
