-- Hapus data uji Delivery ekuivalen (termasuk Delivery Order uji yang dibuat dari SPK TESTEKV01)
DELETE FROM dt_delivery_order_child WHERE id_delivery_order IN (SELECT id_delivery_order FROM tr_delivery_order WHERE no_spk_marketing = 'MKT-SPK/26/XII/TEST-EKV');
DELETE FROM tr_delivery_order WHERE no_spk_marketing = 'MKT-SPK/26/XII/TEST-EKV';
DELETE FROM stock_material WHERE lotno LIKE 'TEST-EKV-%';
DELETE FROM dt_spkmarketing WHERE id_spkmarketing = 'TESTEKV01';
DELETE FROM tr_spk_marketing WHERE id_spkmarketing = 'TESTEKV01';
DELETE FROM child_penawaran WHERE no_penawaran = 'TESTEKV01';
