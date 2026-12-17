-- DATA UJI Delivery ekuivalen (15 Des 2026). Semua baris bertanda TESTEKV01 / TEST-EKV. Hapus dengan data_uji_ekuivalen_hapus.sql
-- Kasus: SPK minta A = I2200299 (HOT ROLLED-JSH270C-PO-0-1.6-None); stok A hanya 4.000 Kg; material ekuivalen D = I2601295 (HOT ROLLED-JSH270C-OD-0-1.60-None) 6.000 Kg (2 lot).
SET NAMES utf8mb4 COLLATE utf8mb4_general_ci;
SET @A = 'I2200299';
SET @D = 'I2601295';
SET @SPK = 'TESTEKV01';
SET @NOSURAT = 'MKT-SPK/26/XII/TEST-EKV';

-- 1. Item penawaran (child_penawaran) sebagai acuan baris SPK
DROP TEMPORARY TABLE IF EXISTS t_cp;
CREATE TEMPORARY TABLE t_cp AS SELECT * FROM child_penawaran WHERE id_category3 IS NOT NULL ORDER BY id_child_penawaran DESC LIMIT 1;
ALTER TABLE t_cp MODIFY id_child_penawaran INT NULL;
UPDATE t_cp SET id_child_penawaran = NULL, no_penawaran = @SPK, id_category3 = @A, id_bentuk = 'B2000001', bentuk_material = 'ROLL', thickness = 1.6, width = '1219', length = 0, keterangan = 'TEST-EKV', harga_penawaran_cust = 10000, harga_penawaran = 10000;
INSERT INTO child_penawaran SELECT * FROM t_cp;
SET @CP = LAST_INSERT_ID();

-- 2. SPK Marketing
DROP TEMPORARY TABLE IF EXISTS t_spk;
CREATE TEMPORARY TABLE t_spk AS SELECT * FROM tr_spk_marketing WHERE type = 'reguler' ORDER BY created_on DESC LIMIT 1;
UPDATE t_spk SET id_spkmarketing = @SPK, no_surat = @NOSURAT, no_penawaran = @SPK, no_po = 'PO-TEST-EKV', sample = 'TEST-EKV', status_approve = '1', note = 'Data uji ekuivalen', status_revisi = 0, total_discount = 0;
INSERT INTO tr_spk_marketing SELECT * FROM t_spk;

-- 3. Baris SPK: material A, deal, OPN
DROP TEMPORARY TABLE IF EXISTS t_dt;
CREATE TEMPORARY TABLE t_dt AS SELECT * FROM dt_spkmarketing WHERE type = 'reguler' ORDER BY id DESC LIMIT 1;
ALTER TABLE t_dt MODIFY id INT NULL;
UPDATE t_dt SET id = NULL, id_dt_spkmarketing = CONCAT(@SPK, '-1'), id_spkmarketing = @SPK, id_material = @A, no_alloy = (SELECT nama FROM ms_inventory_category3 WHERE id_category3 = @A), thickness = 1.6, width = 1219, qty_produk = 10000, weight = 10000, total_weight = 10000,
  harga_deal = 10000, harga_penawaran = 10000, total_harga = 100000000, id_child_penawaran = @CP, deal = '1', status_do = 'OPN', close_do = 'N', approved = '1', status_lanjutan = '2', keterangan = 'TEST-EKV', length = 0, part_number = 'TEST-EKV', deleted = NULL;
INSERT INTO dt_spkmarketing SELECT * FROM t_dt;

-- 4. Stok Finish Good gudang 3 tertaut SPK: 1 lot A (4.000 Kg) + 2 lot D (3.000 Kg), no_surat = no. SPK
DROP TEMPORARY TABLE IF EXISTS t_st;
CREATE TEMPORARY TABLE t_st AS SELECT * FROM stock_material WHERE id_gudang = '3' AND status_do = 'OPN' AND aktif = 'Y' ORDER BY id_stock DESC LIMIT 1;
ALTER TABLE t_st MODIFY id_stock INT NULL;
UPDATE t_st SET id_stock = NULL, id_gudang = '3', status_do = 'OPN', aktif = 'Y', deleted = 0, booking = 0, delivery_book = 0, no_kirim = NULL, total_kirim = NULL, no_surat = @NOSURAT, customer = (SELECT nama_customer FROM tr_spk_marketing WHERE id_spkmarketing = @SPK),
  width = 1219, length = 0, thickness = 1.6, qty = 1, id_bentuk = 'B2000001';
UPDATE t_st SET id_category3 = @A, nama_material = (SELECT nama FROM ms_inventory_category3 WHERE id_category3 = @A), lotno = 'TEST-EKV-A-001', weight = 4000, totalweight = 4000, sisa_spk = 4000;
INSERT INTO stock_material SELECT * FROM t_st;
UPDATE t_st SET id_category3 = @D, nama_material = (SELECT nama FROM ms_inventory_category3 WHERE id_category3 = @D), lotno = 'TEST-EKV-D-001', weight = 3000, totalweight = 3000, sisa_spk = 3000;
INSERT INTO stock_material SELECT * FROM t_st;
UPDATE t_st SET lotno = 'TEST-EKV-D-002';
INSERT INTO stock_material SELECT * FROM t_st;

SELECT 'OK' hasil, @CP id_child_penawaran;
