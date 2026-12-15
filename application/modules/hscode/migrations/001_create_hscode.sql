-- 001_create_hscode.sql
-- Modul   : hscode (Tahap 1 rencana ROS, 2026-12-10)
-- Tujuan  : Master HS Code: tarif pajak impor, BM With SKA per negara asal, dokumen Lartas.
--           ROS mengambil BM % dari baris BM pertama pada Origin pertama HS Code material (Hscode_model::get_bm_persen).
-- Target  : metalsindo_live (lokal). MySQL 8.0.30. DDL commit otomatis; jalankan SEKALI (tidak idempotent).
-- Pembatalan: 001_create_hscode.down.sql
-- Catatan : Negara asal memakai master_country.id_country (latin1). Kolom kunci yang di-join ke tabel lama
--           (hscode.id, hscode_origin.origin_id) dibuat latin1_swedish_ci agar collation sama.

-- 1. Header HS Code (kolom = field form hscode/views/add.php)
CREATE TABLE `hscode` (
  `id`             VARCHAR(20) CHARACTER SET latin1 COLLATE latin1_swedish_ci NOT NULL COMMENT 'HSC + yy + - + 5 digit, mis. HSC26-00001',
  `local_code`     VARCHAR(50)  NOT NULL,
  `origin_code`    VARCHAR(50)  NOT NULL,
  `brand`          TEXT NULL COMMENT 'Label di form: Type',
  `lartas`         VARCHAR(255) NULL,
  `ls`             CHAR(1) NULL COMMENT 'Y = Aktif, N = Non Aktif',
  `description`    TEXT NOT NULL,
  `bm_mfn`         DECIMAL(10,2) NULL COMMENT '%',
  `ppn`            CHAR(1) NULL COMMENT 'Y / N',
  `ppn_rate`       DECIMAL(10,2) NULL COMMENT '%',
  `ppn_bm`         DECIMAL(10,2) NULL COMMENT '%',
  `pph_api`        DECIMAL(10,2) NULL COMMENT '%',
  `pph_napi`       DECIMAL(10,2) NULL COMMENT '%',
  `cukai`          DECIMAL(20,2) NULL,
  `unit_cukai`     VARCHAR(10) NULL COMMENT 'kg | m | rp | percent',
  `uom`            VARCHAR(50) NULL,
  `kuota_internal` DECIMAL(20,2) NULL COMMENT 'Sisa kuota; bertambah lewat tombol Add kuota',
  `bmad`           DECIMAL(20,2) NULL,
  `unit_bmad`      VARCHAR(10) NULL,
  `bmtp`           DECIMAL(20,2) NULL,
  `unit_bmtp`      VARCHAR(10) NULL,
  `bm_im`          DECIMAL(10,2) NULL COMMENT '%',
  `bk`             DECIMAL(10,2) NULL COMMENT '%',
  `dana_sawit`     DECIMAL(10,2) NULL COMMENT '%',
  `dhe_sda`        DECIMAL(10,2) NULL COMMENT '%',
  `status`         CHAR(1) NOT NULL DEFAULT '1' COMMENT '1 = Aktif, 0 = Non Aktif / dihapus',
  `created_at`     DATETIME NULL,
  `created_by`     VARCHAR(45) NULL,
  `modified_at`    DATETIME NULL,
  `modified_by`    VARCHAR(45) NULL,
  `deleted_at`     DATETIME NULL,
  `deleted_by`     VARCHAR(45) NULL,
  PRIMARY KEY (`id`),
  KEY `idx_hscode_local` (`local_code`),
  KEY `idx_hscode_status` (`status`)
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_general_ci
  COMMENT='Master HS Code';

-- 2. BM With SKA: negara asal per HS Code
CREATE TABLE `hscode_origin` (
  `id`          INT NOT NULL AUTO_INCREMENT,
  `hscode_id`   VARCHAR(20) CHARACTER SET latin1 COLLATE latin1_swedish_ci NOT NULL COMMENT 'hscode.id',
  `origin_id`   VARCHAR(10) CHARACTER SET latin1 COLLATE latin1_swedish_ci NOT NULL COMMENT 'master_country.id_country',
  `created_at`  DATETIME NULL,
  `created_by`  VARCHAR(45) NULL,
  `modified_at` DATETIME NULL,
  `modified_by` VARCHAR(45) NULL,
  PRIMARY KEY (`id`),
  KEY `idx_origin_hscode` (`hscode_id`),
  KEY `idx_origin_country` (`origin_id`)
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_general_ci
  COMMENT='HS Code - negara asal (BM With SKA)';

-- 3. BM With SKA: rincian BM per negara asal
CREATE TABLE `hscode_bm_origin` (
  `id`               INT NOT NULL AUTO_INCREMENT,
  `hscode_origin_id` INT NOT NULL COMMENT 'hscode_origin.id',
  `bm_name`          VARCHAR(255) NULL,
  `bm_value`         DECIMAL(10,2) NOT NULL DEFAULT 0.00 COMMENT 'BM %',
  `bm_document`      VARCHAR(255) NULL,
  `created_at`       DATETIME NULL,
  `created_by`       VARCHAR(45) NULL,
  `modified_at`      DATETIME NULL,
  `modified_by`      VARCHAR(45) NULL,
  PRIMARY KEY (`id`),
  KEY `idx_bm_origin` (`hscode_origin_id`)
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_general_ci
  COMMENT='HS Code - rincian BM per negara asal';

-- 4. Document requirements (RQ1 = Lartas Border, RQ2 = Post Border)
CREATE TABLE `hscode_requirement` (
  `id`          INT NOT NULL AUTO_INCREMENT,
  `hscode_id`   VARCHAR(20) CHARACTER SET latin1 COLLATE latin1_swedish_ci NOT NULL COMMENT 'hscode.id',
  `type`        VARCHAR(5) NOT NULL COMMENT 'RQ1 | RQ2',
  `name`        VARCHAR(255) NULL,
  `description` TEXT NULL,
  `created_at`  DATETIME NULL,
  `created_by`  VARCHAR(45) NULL,
  `modified_at` DATETIME NULL,
  `modified_by` VARCHAR(45) NULL,
  PRIMARY KEY (`id`),
  KEY `idx_rq_hscode` (`hscode_id`, `type`)
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_general_ci
  COMMENT='HS Code - dokumen persyaratan impor';

-- 5. Hak akses (nama sesuai controller Hscode)
INSERT INTO `permissions` (`nm_permission`, `ket`, `nm_menu`, `created_on`, `created_by`) VALUES
  ('Hscode.View',   'View',   'Master HS Code', NOW(), '1'),
  ('Hscode.Add',    'Add',    'Master HS Code', NOW(), '1'),
  ('Hscode.Manage', 'Manage', 'Master HS Code', NOW(), '1'),
  ('Hscode.Delete', 'Delete', 'Master HS Code', NOW(), '1');

-- 6. Menu: di bawah "Master Material" (id 143), setelah Master Spesifikasi (order 9)
INSERT INTO `menus` (`title`, `link`, `icon`, `target`, `group_menu`, `parent_id`, `permission_id`, `status`, `order`, `created_on`, `created_by`, `pusat`)
SELECT 'Master HS Code', 'hscode', 'fa fa-angle-right', 'sametab', 1, 143, p.`id_permission`, 1, 10, NOW(), 1, 0
FROM `permissions` p
WHERE p.`nm_permission` = 'Hscode.View';

-- Cek hasil:
-- SHOW TABLES LIKE 'hscode%';
-- SELECT id, title, link, parent_id, permission_id FROM menus WHERE link = 'hscode';
