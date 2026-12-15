-- 001_ros_import_tahap2.down.sql
-- Membatalkan 001_ros_import_tahap2.sql. PERHATIAN: packing list coil dan isian kolom baru ROS ikut terhapus.

DROP TABLE IF EXISTS `tr_ros_coil`;

ALTER TABLE `tr_ros_custom_pib`
  DROP INDEX `idx_roscp_ros`,
  DROP COLUMN `no_ref`;

ALTER TABLE `tr_ros_detail`
  DROP INDEX `idx_rosd_ros`,
  DROP INDEX `idx_rosd_podetail`,
  DROP COLUMN `nm_alias`, DROP COLUMN `bm_persen`, DROP COLUMN `ls_yn`, DROP COLUMN `prorate_ls`,
  DROP COLUMN `prorate_insurance`, DROP COLUMN `prorate_other`, DROP COLUMN `total_usd`, DROP COLUMN `total_rp`,
  DROP COLUMN `total_inventory`, DROP COLUMN `cost_book`,
  MODIFY COLUMN `price_unit` DECIMAL(20,2) NULL DEFAULT NULL;

ALTER TABLE `tr_ros`
  DROP INDEX `idx_ros_sts`,
  DROP INDEX `idx_ros_supplier`,
  DROP COLUMN `tgl_billing`, DROP COLUMN `gross_kg_pib`, DROP COLUMN `net_kg_pib`, DROP COLUMN `nilai_po_usd`, DROP COLUMN `nilai_pib_rp`,
  DROP COLUMN `cost_bm_kite`, DROP COLUMN `cost_bmt`, DROP COLUMN `cost_cukai`, DROP COLUMN `cost_ppnbm`,
  DROP COLUMN `no_invoice_ls`, DROP COLUMN `cost_ls`, DROP COLUMN `ppn_ls`, DROP COLUMN `pph_ls`,
  DROP COLUMN `no_insurance`, DROP COLUMN `cost_insurance`, DROP COLUMN `total_inventory`,
  DROP COLUMN `status_incoming`, DROP COLUMN `status_payment`, DROP COLUMN `closed_date`, DROP COLUMN `closed_by`,
  DROP COLUMN `modified_by`, DROP COLUMN `modified_date`;
