-- ROS PO Lokal: Surat Jalan Supplier (teks bebas, bisa lebih dari satu; disimpan dipisah koma)
ALTER TABLE tr_ros ADD COLUMN no_sj_supplier TEXT NULL COMMENT 'Surat Jalan Supplier (PO Lokal), dipisah koma' AFTER keterangan;
