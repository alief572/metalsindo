-- Delivery material ekuivalen (15 Des 2026). Dokumen ke customer tetap nama material SPK (A); material aktual (D) dicatat terpisah.
ALTER TABLE `dt_delivery_order_child`
  ADD COLUMN `id_material_aktual` VARCHAR(255) DEFAULT NULL,
  ADD COLUMN `nm_material_aktual` VARCHAR(255) DEFAULT NULL,
  ADD COLUMN `is_ekuivalen`       TINYINT(1) NOT NULL DEFAULT 0;
