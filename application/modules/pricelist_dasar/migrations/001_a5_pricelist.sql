-- A5 Pricelist Dasar + Approval (15 Des 2026). Mockup: pricelist_dasar.html, pricelist_approval.html
CREATE TABLE IF NOT EXISTS `pc_pricelist` (
  `id`         INT AUTO_INCREMENT PRIMARY KEY,
  `no_pl`      VARCHAR(30) NOT NULL,
  `tgl`        DATE NOT NULL,
  `created_by` VARCHAR(50) DEFAULT NULL,
  `created_on` DATETIME DEFAULT NULL,
  UNIQUE KEY `uk_no_pl` (`no_pl`)
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_general_ci;

CREATE TABLE IF NOT EXISTS `pc_pricelist_line` (
  `id`          INT AUTO_INCREMENT PRIMARY KEY,
  `id_pl`       INT NOT NULL,
  `id_material` VARCHAR(20) NOT NULL,
  `bottom`      DECIMAL(18,2) NOT NULL,
  `status`      VARCHAR(10) NOT NULL DEFAULT 'DRAFT',
  `tgl_rilis`   DATE DEFAULT NULL,
  `id_apr`      INT DEFAULT NULL,
  KEY `ix_pl` (`id_pl`),
  KEY `ix_mat_status` (`id_material`, `status`)
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_general_ci;

CREATE TABLE IF NOT EXISTS `pc_pricelist_apr` (
  `id`        INT AUTO_INCREMENT PRIMARY KEY,
  `id_pl`     INT NOT NULL,
  `tgl`       DATE NOT NULL,
  `user`      VARCHAR(50) DEFAULT NULL,
  `keputusan` VARCHAR(20) NOT NULL,
  `setuju`    TEXT,
  `tolak`     TEXT,
  `catatan`   VARCHAR(500) DEFAULT NULL,
  KEY `ix_pl` (`id_pl`)
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_general_ci;
