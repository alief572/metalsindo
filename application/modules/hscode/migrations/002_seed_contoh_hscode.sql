-- 002_seed_contoh_hscode.sql
-- Modul   : hscode (Tahap 1 rencana ROS)
-- Tujuan  : DATA CONTOH Master HS Code, diambil dari mockup specs/ui-mockup/assets/mock.js (seed.hs), untuk uji ROS.
--           Kode HS dan tarif adalah CONTOH; sesuaikan dengan BTKI yang berlaku sebelum dipakai sungguhan.
-- Negara  : kode 3 huruf di mockup diubah ke master_country.id_country (2 huruf): KOR->KR, JPN->JP, THA->TH, MYS->MY, CHN->CN.
-- Syarat  : 001_create_hscode.sql sudah dijalankan. Jalankan sekali.
-- Pembatalan: 002_seed_contoh_hscode.down.sql (hapus HSC26-00001 s.d. HSC26-00007 beserta origin dan BM-nya).

INSERT INTO `hscode` (`id`, `local_code`, `origin_code`, `brand`, `lartas`, `ls`, `description`, `bm_mfn`, `ppn`, `ppn_rate`, `ppn_bm`, `pph_api`, `pph_napi`,
  `cukai`, `unit_cukai`, `uom`, `kuota_internal`, `bmad`, `unit_bmad`, `bmtp`, `unit_bmtp`, `bm_im`, `bk`, `dana_sawit`, `dhe_sda`, `status`, `created_at`, `created_by`, `modified_at`, `modified_by`) VALUES
  ('HSC26-00001', '7409.11.00', '7409.11', 'Copper Strip',          NULL, 'N', 'Pelat, lembaran dan strip tembaga murni, dalam gulungan',                                5.00, 'Y', 11.00, 0, 2.50, 7.50, NULL, 'kg', 'KGS', NULL, 0, 'percent', NULL, 'percent', NULL, NULL, NULL, NULL, '1', NOW(), '1', NOW(), '1'),
  ('HSC26-00002', '7409.21.00', '7409.21', 'Brass Strip',           NULL, 'N', 'Pelat, lembaran dan strip paduan tembaga-seng (kuningan), dalam gulungan',               5.00, 'Y', 11.00, 0, 2.50, 7.50, NULL, 'kg', 'KGS', NULL, 0, 'percent', NULL, 'percent', NULL, NULL, NULL, NULL, '1', NOW(), '1', NOW(), '1'),
  ('HSC26-00003', '7409.31.00', '7409.31', 'Phosphor Bronze Strip', NULL, 'N', 'Pelat, lembaran dan strip paduan tembaga-timah (perunggu), dalam gulungan',              5.00, 'Y', 11.00, 0, 2.50, 7.50, NULL, 'kg', 'KGS', NULL, 0, 'percent', NULL, 'percent', NULL, NULL, NULL, NULL, '1', NOW(), '1', NOW(), '1'),
  ('HSC26-00004', '7220.20.90', '7220.20', 'Stainless Steel Strip', NULL, 'N', 'Produk canai datar baja tahan karat, lebar < 600 mm, canai dingin',                     10.00, 'Y', 11.00, 0, 2.50, 7.50, NULL, 'kg', 'KGS', NULL, 0, 'percent', NULL, 'percent', NULL, NULL, NULL, NULL, '1', NOW(), '1', NOW(), '1'),
  ('HSC26-00005', '7606.11.00', '7606.11', 'Aluminium Strip',       NULL, 'N', 'Pelat, lembaran dan strip aluminium tidak dipadu, segi empat',                         10.00, 'Y', 11.00, 0, 2.50, 7.50, NULL, 'kg', 'KGS', NULL, 0, 'percent', NULL, 'percent', NULL, NULL, NULL, NULL, '1', NOW(), '1', NOW(), '1'),
  ('HSC26-00006', '7208.39.90', '7208.39', 'Hot Rolled Coil',       NULL, 'N', 'Produk canai datar besi/baja bukan paduan, canai panas, dalam gulungan',               12.50, 'Y', 11.00, 0, 2.50, 7.50, NULL, 'kg', 'KGS', NULL, 0, 'percent', NULL, 'percent', NULL, NULL, NULL, NULL, '1', NOW(), '1', NOW(), '1'),
  ('HSC26-00007', '7209.17.00', '7209.17', 'Cold Rolled Coil',      NULL, 'N', 'Produk canai datar besi/baja bukan paduan, canai dingin, dalam gulungan',              12.50, 'Y', 11.00, 0, 2.50, 7.50, NULL, 'kg', 'KGS', NULL, 0, 'percent', NULL, 'percent', NULL, NULL, NULL, NULL, '1', NOW(), '1', NOW(), '1');

-- BM With SKA. Urutan insert penting: ROS memakai Origin PERTAMA dan BM PERTAMA.
-- HSC26-00001: Korea (AKFTA 0%), Japan (IJEPA 0%)
INSERT INTO `hscode_origin` (`hscode_id`, `origin_id`, `created_at`, `created_by`, `modified_at`, `modified_by`) VALUES ('HSC26-00001', 'KR', NOW(), '1', NOW(), '1');
INSERT INTO `hscode_bm_origin` (`hscode_origin_id`, `bm_name`, `bm_value`, `bm_document`, `created_at`, `created_by`, `modified_at`, `modified_by`) VALUES (LAST_INSERT_ID(), 'AKFTA', 0, 'Form AK', NOW(), '1', NOW(), '1');
INSERT INTO `hscode_origin` (`hscode_id`, `origin_id`, `created_at`, `created_by`, `modified_at`, `modified_by`) VALUES ('HSC26-00001', 'JP', NOW(), '1', NOW(), '1');
INSERT INTO `hscode_bm_origin` (`hscode_origin_id`, `bm_name`, `bm_value`, `bm_document`, `created_at`, `created_by`, `modified_at`, `modified_by`) VALUES (LAST_INSERT_ID(), 'IJEPA', 0, 'Form IJEPA', NOW(), '1', NOW(), '1');

-- HSC26-00002: Thailand (ATIGA 0%)
INSERT INTO `hscode_origin` (`hscode_id`, `origin_id`, `created_at`, `created_by`, `modified_at`, `modified_by`) VALUES ('HSC26-00002', 'TH', NOW(), '1', NOW(), '1');
INSERT INTO `hscode_bm_origin` (`hscode_origin_id`, `bm_name`, `bm_value`, `bm_document`, `created_at`, `created_by`, `modified_at`, `modified_by`) VALUES (LAST_INSERT_ID(), 'ATIGA', 0, 'Form D', NOW(), '1', NOW(), '1');

-- HSC26-00003: Thailand (ATIGA 0%)
INSERT INTO `hscode_origin` (`hscode_id`, `origin_id`, `created_at`, `created_by`, `modified_at`, `modified_by`) VALUES ('HSC26-00003', 'TH', NOW(), '1', NOW(), '1');
INSERT INTO `hscode_bm_origin` (`hscode_origin_id`, `bm_name`, `bm_value`, `bm_document`, `created_at`, `created_by`, `modified_at`, `modified_by`) VALUES (LAST_INSERT_ID(), 'ATIGA', 0, 'Form D', NOW(), '1', NOW(), '1');

-- HSC26-00004: Malaysia (ATIGA 0%), China (ACFTA 5%)
INSERT INTO `hscode_origin` (`hscode_id`, `origin_id`, `created_at`, `created_by`, `modified_at`, `modified_by`) VALUES ('HSC26-00004', 'MY', NOW(), '1', NOW(), '1');
INSERT INTO `hscode_bm_origin` (`hscode_origin_id`, `bm_name`, `bm_value`, `bm_document`, `created_at`, `created_by`, `modified_at`, `modified_by`) VALUES (LAST_INSERT_ID(), 'ATIGA', 0, 'Form D', NOW(), '1', NOW(), '1');
INSERT INTO `hscode_origin` (`hscode_id`, `origin_id`, `created_at`, `created_by`, `modified_at`, `modified_by`) VALUES ('HSC26-00004', 'CN', NOW(), '1', NOW(), '1');
INSERT INTO `hscode_bm_origin` (`hscode_origin_id`, `bm_name`, `bm_value`, `bm_document`, `created_at`, `created_by`, `modified_at`, `modified_by`) VALUES (LAST_INSERT_ID(), 'ACFTA', 5, 'Form E', NOW(), '1', NOW(), '1');

-- HSC26-00005: tanpa BM With SKA (contoh: BM di ROS = 0%)

-- HSC26-00006: Korea (AKFTA 5%)
INSERT INTO `hscode_origin` (`hscode_id`, `origin_id`, `created_at`, `created_by`, `modified_at`, `modified_by`) VALUES ('HSC26-00006', 'KR', NOW(), '1', NOW(), '1');
INSERT INTO `hscode_bm_origin` (`hscode_origin_id`, `bm_name`, `bm_value`, `bm_document`, `created_at`, `created_by`, `modified_at`, `modified_by`) VALUES (LAST_INSERT_ID(), 'AKFTA', 5, 'Form AK', NOW(), '1', NOW(), '1');

-- HSC26-00007: Korea (AKFTA 5%)
INSERT INTO `hscode_origin` (`hscode_id`, `origin_id`, `created_at`, `created_by`, `modified_at`, `modified_by`) VALUES ('HSC26-00007', 'KR', NOW(), '1', NOW(), '1');
INSERT INTO `hscode_bm_origin` (`hscode_origin_id`, `bm_name`, `bm_value`, `bm_document`, `created_at`, `created_by`, `modified_at`, `modified_by`) VALUES (LAST_INSERT_ID(), 'AKFTA', 5, 'Form AK', NOW(), '1', NOW(), '1');
