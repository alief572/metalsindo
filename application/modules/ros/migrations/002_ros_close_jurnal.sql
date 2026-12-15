-- =====================================================================
-- ROS Import - Tahap 3: Close ROS + Jurnal ROS
-- Database : metalsindo_live (MySQL 8, lokal)
-- Dibuat   : 2026-12-11
-- Rollback : 002_ros_close_jurnal.down.sql
--
-- tr_ros.no_jurnal : nomor jurnal (acc_javh.nomor) yang dibuat saat Close ROS.
-- Jurnal memakai template JV006 di Accounting > Master Jurnal apa adanya (keputusan user 2026-12-11);
-- tidak ada perubahan pada acc_master_oto_jurnal_detail.
-- =====================================================================

ALTER TABLE `tr_ros`
  ADD COLUMN `no_jurnal` VARCHAR(25) NULL DEFAULT NULL COMMENT 'Nomor jurnal JV006 saat Close ROS' AFTER `closed_by`;
