-- 001_spesifikasi_ekuivalen.sql
-- Modul   : master_spesifikasi + inventory_4 (Tahap 1 penerapan update mockup 15 Des 2026)
-- Tujuan  : (1) Tabel pasangan Spesifikasi Ekuivalen (dua arah, satu baris per pasangan, id_a < id_b, tidak berantai).
--           (2) Menghubungkan material lama ke Master Spesifikasi (kolom id_spesifikasi) lewat Type Alloy + nama spesifikasi,
--               supaya Material Ekuivalen otomatis bisa dihitung dari id.
-- Target  : metalsindo_live (lokal). MySQL 8.0.30. Jalankan SEKALI.
-- Pembatalan: 001_spesifikasi_ekuivalen.down.sql
-- Catatan : Tabel lama ms_material_ekuivalen (ekuivalen manual per material) TIDAK dihapus, hanya tidak dipakai lagi oleh aplikasi.
--           Kolom nm_alias (Alias Name) TIDAK dihapus; hanya disembunyikan dari form.

-- ---------------------------------------------------------------------------
-- 0. CEK SEBELUM JALAN (baca saja). Hasil yang diharapkan: ~1.279 baris akan dihubungkan, 0 baris dobel.
-- ---------------------------------------------------------------------------
-- SELECT COUNT(*) AS akan_dihubungkan
--   FROM ms_inventory_category3 m
--   JOIN ms_spesifikasi s ON s.id_category2 = m.id_category2 AND UPPER(TRIM(m.spek)) = UPPER(s.nama) AND s.deleted = 0
--  WHERE m.deleted = 0 AND (m.id_spesifikasi IS NULL OR m.id_spesifikasi = '');
--
-- SELECT m.id_category3, COUNT(*) AS jumlah_cocok            -- harus kosong (satu material hanya cocok satu spesifikasi)
--   FROM ms_inventory_category3 m
--   JOIN ms_spesifikasi s ON s.id_category2 = m.id_category2 AND UPPER(TRIM(m.spek)) = UPPER(s.nama) AND s.deleted = 0
--  WHERE m.deleted = 0 AND (m.id_spesifikasi IS NULL OR m.id_spesifikasi = '')
--  GROUP BY m.id_category3 HAVING COUNT(*) > 1;

-- ---------------------------------------------------------------------------
-- 1. Tabel pasangan Spesifikasi Ekuivalen
-- ---------------------------------------------------------------------------
CREATE TABLE IF NOT EXISTS `ms_spesifikasi_ekuivalen` (
  `id_spesifikasi_a` VARCHAR(15) NOT NULL COMMENT 'ms_spesifikasi.id_spesifikasi (yang lebih kecil)',
  `id_spesifikasi_b` VARCHAR(15) NOT NULL COMMENT 'ms_spesifikasi.id_spesifikasi (yang lebih besar)',
  `created_by`       VARCHAR(50) NULL DEFAULT NULL,
  `created_on`       DATETIME    NULL DEFAULT NULL,
  PRIMARY KEY (`id_spesifikasi_a`, `id_spesifikasi_b`),
  KEY `idx_spek_ekv_b` (`id_spesifikasi_b`)
) ENGINE=InnoDB DEFAULT CHARSET=latin1 COLLATE=latin1_swedish_ci
  COMMENT='Spesifikasi Ekuivalen (dua arah, tidak berantai). Material ekuivalen = spesifikasi ini/ekuivalennya + Thickness sama (Sheet: Width sama).';

-- ---------------------------------------------------------------------------
-- 2. Simpan nilai id_spesifikasi lama (untuk pembatalan)
-- ---------------------------------------------------------------------------
CREATE TABLE `bak_inv3_id_spesifikasi_20261215` AS
SELECT `id_category3`, `id_spesifikasi` FROM `ms_inventory_category3`;

-- ---------------------------------------------------------------------------
-- 3. Hubungkan material lama ke Master Spesifikasi
-- ---------------------------------------------------------------------------
UPDATE `ms_inventory_category3` m
  JOIN `ms_spesifikasi` s
    ON s.`id_category2` = m.`id_category2`
   AND UPPER(TRIM(m.`spek`)) = UPPER(s.`nama`)
   AND s.`deleted` = 0
   SET m.`id_spesifikasi` = s.`id_spesifikasi`
 WHERE m.`deleted` = 0
   AND (m.`id_spesifikasi` IS NULL OR m.`id_spesifikasi` = '');

-- ---------------------------------------------------------------------------
-- Cek hasil:
-- SELECT COUNT(*) total, SUM(id_spesifikasi IS NOT NULL AND id_spesifikasi <> '') terhubung
--   FROM ms_inventory_category3 WHERE deleted = 0;
-- SHOW CREATE TABLE ms_spesifikasi_ekuivalen;
