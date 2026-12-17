-- =====================================================================
-- Product Costing - Tahap A3 (15 Des 2026): Flow Process per material (mockup flow_process.html)
-- Tanpa versi (hanya waktu update terakhir). Cycletime menit/Kg; Cycletime dan Man Power hanya informasi (tidak masuk hitungan costing).
-- Machine = Master Asset kategori Machine (asset.category = 1).
-- Rollback: 001_a3_flow_process.down.sql
-- =====================================================================
CREATE TABLE IF NOT EXISTS `pc_flow` (
  `id_material` VARCHAR(15) NOT NULL,
  `updated_on`  DATE NOT NULL,
  `updated_by`  VARCHAR(50) DEFAULT NULL,
  PRIMARY KEY (`id_material`)
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_general_ci;

CREATE TABLE IF NOT EXISTS `pc_flow_detail` (
  `id`          INT NOT NULL AUTO_INCREMENT,
  `id_material` VARCHAR(15) NOT NULL,
  `no`          INT NOT NULL,
  `cost_center` VARCHAR(100) DEFAULT NULL,
  `proses`      VARCHAR(255) NOT NULL,
  `cycletime`   DECIMAL(18,6) NOT NULL DEFAULT 0,
  `man_power`   INT NOT NULL DEFAULT 1,
  `kd_asset`    VARCHAR(25) DEFAULT NULL,
  PRIMARY KEY (`id`),
  KEY `idx_flow_mat` (`id_material`)
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_general_ci;

INSERT INTO `pc_flow` (`id_material`, `updated_on`, `updated_by`) SELECT 'I2500979', '2026-12-15', 'admin' FROM DUAL WHERE NOT EXISTS (SELECT 1 FROM `pc_flow` WHERE `id_material` = 'I2500979');
INSERT INTO `pc_flow_detail` (`id_material`, `no`, `cost_center`, `proses`, `cycletime`, `man_power`, `kd_asset`)
SELECT 'I2500979', 1, 'Slitting', 'Setting mesin dan unpack coil', 0.04, 2, NULL FROM DUAL WHERE NOT EXISTS (SELECT 1 FROM `pc_flow_detail` WHERE `id_material` = 'I2500979');
INSERT INTO `pc_flow_detail` (`id_material`, `no`, `cost_center`, `proses`, `cycletime`, `man_power`, `kd_asset`)
SELECT 'I2500979', 2, 'Slitting', 'Proses Slitting', 0.003, 1, NULL FROM DUAL WHERE (SELECT COUNT(*) FROM `pc_flow_detail` WHERE `id_material` = 'I2500979') = 1;
