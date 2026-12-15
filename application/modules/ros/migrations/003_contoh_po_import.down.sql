-- Rollback DATA CONTOH 003_contoh_po_import.sql
-- PERHATIAN: jalankan hanya sebelum PO contoh dipakai (ROS, invoice, incoming). Bila sudah dipakai, hapus transaksi turunannya dulu.

DELETE FROM `tr_top_po` WHERE `no_po` = 'P2600003';
DELETE FROM `dt_trans_po` WHERE `no_po` = 'P2600003';
DELETE FROM `tr_purchase_order` WHERE `no_po` = 'P2600003';
UPDATE `ms_inventory_category3` SET `hscode` = NULL, `nm_alias` = NULL WHERE `id_category3` IN ('I2601436', 'I2601423');
