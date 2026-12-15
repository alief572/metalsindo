-- Rollback ROS Import - Tahap 3 (002_ros_close_jurnal.sql)
-- Catatan: jurnal yang sudah dibuat saat Close ROS (acc_javh / acc_jurnal) TIDAK ikut dihapus.

ALTER TABLE `tr_ros` DROP COLUMN `no_jurnal`;
