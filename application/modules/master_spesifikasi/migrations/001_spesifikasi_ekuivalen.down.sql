-- 001_spesifikasi_ekuivalen.down.sql  (pembatalan 001_spesifikasi_ekuivalen.sql)
-- Mengembalikan id_spesifikasi material ke nilai sebelum migrasi, lalu menghapus tabel ekuivalen.
-- PERHATIAN: pasangan Spesifikasi Ekuivalen yang sudah diisi user ikut hilang.

UPDATE `ms_inventory_category3` m
  JOIN `bak_inv3_id_spesifikasi_20261215` b ON b.`id_category3` = m.`id_category3`
   SET m.`id_spesifikasi` = b.`id_spesifikasi`;

DROP TABLE IF EXISTS `ms_spesifikasi_ekuivalen`;
-- Tabel cadangan dihapus manual setelah yakin: DROP TABLE `bak_inv3_id_spesifikasi_20261215`;
