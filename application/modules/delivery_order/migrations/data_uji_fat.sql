-- BAHAN CONTOH FAT Produksi sampai Delivery (material ekuivalen) - 15 Des 2026. Bertanda TESTFAT01 / TEST-FAT. Hapus: data_uji_fat_hapus.sql
SET NAMES utf8mb4 COLLATE utf8mb4_general_ci;
SET @A = 'I2200299';
SET @D = 'I2601295';
SET @SPK = 'TESTFAT01';
SET @NOSURAT = 'MKT-SPK/26/XII/TEST-FAT';

DROP TEMPORARY TABLE IF EXISTS t_cp;
CREATE TEMPORARY TABLE t_cp AS SELECT * FROM child_penawaran WHERE id_category3 IS NOT NULL ORDER BY id_child_penawaran DESC LIMIT 1;
ALTER TABLE t_cp MODIFY id_child_penawaran INT NULL;
UPDATE t_cp SET id_child_penawaran = NULL, no_penawaran = @SPK, id_category3 = @A, id_bentuk = 'B2000001', bentuk_material = 'ROLL', thickness = 1.6, width = '305', length = 0, keterangan = 'TEST-FAT', harga_penawaran_cust = 10000, harga_penawaran = 10000;
INSERT INTO child_penawaran SELECT * FROM t_cp;
SET @CP = LAST_INSERT_ID();

DROP TEMPORARY TABLE IF EXISTS t_spk;
CREATE TEMPORARY TABLE t_spk AS SELECT * FROM tr_spk_marketing WHERE type = 'reguler' ORDER BY created_on DESC LIMIT 1;
UPDATE t_spk SET id_spkmarketing = @SPK, no_surat = @NOSURAT, no_penawaran = @SPK, no_po = 'PO-TEST-FAT', sample = 'TEST-FAT', status_approve = '1', note = 'Bahan contoh FAT ekuivalen', status_revisi = 0, total_discount = 0;
INSERT INTO tr_spk_marketing SELECT * FROM t_spk;

DROP TEMPORARY TABLE IF EXISTS t_dt;
CREATE TEMPORARY TABLE t_dt AS SELECT * FROM dt_spkmarketing WHERE type = 'reguler' ORDER BY id DESC LIMIT 1;
ALTER TABLE t_dt MODIFY id INT NULL;
UPDATE t_dt SET id = NULL, id_dt_spkmarketing = CONCAT(@SPK, '-1'), id_spkmarketing = @SPK, id_material = @A, no_alloy = (SELECT nama FROM ms_inventory_category3 WHERE id_category3 = @A), thickness = 1.6, width = 305, qty_produk = 10000, weight = 10000, total_weight = 10000,
  harga_deal = 10000, harga_penawaran = 10000, total_harga = 100000000, id_child_penawaran = @CP, deal = '1', status_do = 'OPN', close_do = 'N', approved = '1', status_lanjutan = '2', keterangan = 'TEST-FAT', length = 0, part_number = 'TEST-FAT', deleted = NULL;
INSERT INTO dt_spkmarketing SELECT * FROM t_dt;

-- Bahan baku ekuivalen D: 1 coil induk di gudang 1 (Raw Material), 10.000 Kg, lebar 1.220 mm
DROP TEMPORARY TABLE IF EXISTS t_st;
CREATE TEMPORARY TABLE t_st AS SELECT * FROM stock_material WHERE id_gudang = '1' AND aktif = 'Y' ORDER BY id_stock DESC LIMIT 1;
ALTER TABLE t_st MODIFY id_stock INT NULL;
UPDATE t_st SET id_stock = NULL, id_category3 = @D, nama_material = (SELECT nama FROM ms_inventory_category3 WHERE id_category3 = @D), lotno = 'TEST-FAT-COIL-D-001', id_bentuk = 'B2000001', width = 1220, length = 0, thickness = 1.6,
  qty = 1, weight = 10000, totalweight = 10000, sisa_spk = 10000, booking = 0, delivery_book = 0, aktif = 'Y', id_gudang = '1', deleted = 0, on_proses = NULL, no_surat = NULL, customer = NULL, no_kirim = NULL, total_kirim = NULL, detail_potongan = NULL, status_do = 'OPN', keterangan = 'TEST-FAT';
INSERT INTO stock_material SELECT * FROM t_st;
SELECT 'OK' hasil, @CP id_child_penawaran;
