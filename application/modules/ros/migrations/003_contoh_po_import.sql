-- =====================================================================
-- DATA CONTOH untuk uji penuh ROS Import (Tahap 8) - BUKAN perubahan struktur
-- Database : metalsindo_live (MySQL 8, lokal). Dibuat 2026-12-11 atas permintaan user.
-- Rollback : 003_contoh_po_import.down.sql
--
-- Isi:
--   PO Import Approved P2600003 / PO-MP/26/XII/0001, supplier POONGSAN CORPORATION (IS2300013, Korea), USD, kurs PO 16.000
--     1. I2601436 COLD ROLLED-SPCC-0-0.80-None   lebar 1219, 10.000 Kg x USD 0,85 = USD  8.500 (HS 7209.17.00, BM KR AKFTA 5%)
--     2. I2601423 COPPER-C1100-1/2H-0.30-None   lebar  400,  2.000 Kg x USD 9,50 = USD 19.000 (HS 7409.11.00, BM KR AKFTA 0%)
--     Total USD 27.500, tanpa PPN (import). TOP: DP 20% = USD 5.500 (group_top 76), sisa ditagih lewat Incoming.
--   Master Material: kedua material diberi HS Code dan nama alias (sebelumnya kosong).
-- Nomor P2600003 = urutan berikutnya setelah PO Non Material P2600001-P2600002 (nomor sistem PO dipakai bersama; lihat helpers/po_nomor_helper.php).
-- =====================================================================

UPDATE `ms_inventory_category3` SET `hscode` = 'HSC26-00007', `nm_alias` = 'SPCC-SD 0.80 x 1219' WHERE `id_category3` = 'I2601436';
UPDATE `ms_inventory_category3` SET `hscode` = 'HSC26-00001', `nm_alias` = 'C1100R-1/2H 0.30 x 400' WHERE `id_category3` = 'I2601423';

INSERT INTO `tr_purchase_order`
  (`no_po`, `no_surat`, `id_suplier`, `loi`, `nominal_kurs`, `tanggal`, `expect_tanggal`, `term`, `cif`,
   `hargatotal`, `diskontotal`, `taxtotal`, `subtotal`, `status`, `created_on`, `created_by`, `note`, `matauang`)
VALUES
  ('P2600003', 'PO-MP/26/XII/0001', 'IS2300013', 'Import', 16000, '2026-12-01', '2026-12-20', 'DP 20%, sisa setelah barang diterima', 'CIF',
   27500, 0, 0, 27500, '2', NOW(), '1', 'DATA CONTOH uji ROS Import (Tahap 8)', 'usd');

INSERT INTO `dt_trans_po`
  (`no_po`, `id_dt_po`, `idpr`, `idmaterial`, `namamaterial`, `description`, `width`, `qty`, `rate_lme`, `alloyprice`, `fabcost`,
   `totalwidth`, `panjang`, `lebar`, `hargasatuan`, `diskon`, `jumlahharga`, `pajak`, `note`, `close_po`)
VALUES
  ('P2600003', 'P2600003-1', '', 'I2601436', 'ROLL COLD ROLLED-SPCC-0-0.80-None', '', 1219, 10000, 'Hari Ini', 0, 0,
   10000, 0, 0, 0.85, 0, 8500, 0, 'DATA CONTOH', 'N'),
  ('P2600003', 'P2600003-2', '', 'I2601423', 'ROLL COPPER-C1100-1/2H-0.30-None', '', 400, 2000, 'Hari Ini', 0, 0,
   2000, 0, 0, 9.50, 0, 19000, 0, 'DATA CONTOH', 'N');

INSERT INTO `tr_top_po` (`no_po`, `group_top`, `tipe_top`, `progress`, `nilai`, `keterangan`, `created_by`, `created_on`)
VALUES ('P2600003', '76', '', 20, 5500, 'DP 20% (DATA CONTOH)', '1', NOW());
