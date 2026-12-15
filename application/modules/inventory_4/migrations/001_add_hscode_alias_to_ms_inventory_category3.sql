-- 001_add_hscode_alias_to_ms_inventory_category3.sql
-- Modul   : inventory_4 / Level 4 - Material (Tahap 1 rencana ROS, 2026-12-10)
-- Tujuan  : Material menyimpan Alias Name (nama di packing list supplier, untuk mencocokkan upload packing list ROS)
--           dan HS Code (sumber BM % di ROS).
-- Target  : metalsindo_live (lokal). MySQL 8.0.30. DDL commit otomatis; jalankan SEKALI (tidak idempotent).
-- Urutan  : jalankan SETELAH hscode/migrations/001_create_hscode.sql.
-- Pembatalan: 001_add_hscode_alias_to_ms_inventory_category3.down.sql
-- Catatan : Kolom baru NULL, jadi 0 baris lama berubah. Form Level 4 baru menyimpan kedua kolom ini setelah migrasi dijalankan
--           (sebelumnya field tampil tetapi diabaikan saat simpan).

ALTER TABLE `ms_inventory_category3`
  ADD COLUMN `nm_alias` VARCHAR(255) NULL DEFAULT NULL COMMENT 'Alias Name: nama material versi supplier (Packing List ROS)' AFTER `nama`,
  ADD COLUMN `hscode`   VARCHAR(20)  NULL DEFAULT NULL COMMENT 'hscode.id' AFTER `nm_alias`,
  ADD INDEX `idx_inv3_hscode` (`hscode`);

-- Cek hasil:
-- SHOW COLUMNS FROM ms_inventory_category3 LIKE 'nm_alias';
-- SHOW COLUMNS FROM ms_inventory_category3 LIKE 'hscode';
