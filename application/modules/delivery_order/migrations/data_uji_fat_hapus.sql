-- Hapus bahan contoh FAT (termasuk SPK Produksi, LHP, stok, dan Delivery Order uji yang terbentuk dari SPK TESTFAT01)
DELETE FROM dt_delivery_order_child WHERE id_delivery_order IN (SELECT id_delivery_order FROM tr_delivery_order WHERE no_spk_marketing = 'MKT-SPK/26/XII/TEST-FAT');
DELETE FROM tr_delivery_order WHERE no_spk_marketing = 'MKT-SPK/26/XII/TEST-FAT';
DELETE FROM stock_material WHERE lotno LIKE 'TEST-FAT-%' OR no_surat = 'MKT-SPK/26/XII/TEST-FAT';
DELETE FROM dt_spkmarketing WHERE id_spkmarketing = 'TESTFAT01';
DELETE FROM tr_spk_marketing WHERE id_spkmarketing = 'TESTFAT01';
DELETE FROM child_penawaran WHERE no_penawaran = 'TESTFAT01';
