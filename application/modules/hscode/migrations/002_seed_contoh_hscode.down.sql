-- 002_seed_contoh_hscode.down.sql
-- Menghapus DATA CONTOH dari 002_seed_contoh_hscode.sql (HSC26-00001 s.d. HSC26-00007).
-- Material yang sudah memilih HS Code contoh dikosongkan HS Code-nya agar tidak menunjuk ke data yang hilang.

UPDATE `ms_inventory_category3` SET `hscode` = NULL
WHERE `hscode` IN ('HSC26-00001','HSC26-00002','HSC26-00003','HSC26-00004','HSC26-00005','HSC26-00006','HSC26-00007');

DELETE b FROM `hscode_bm_origin` b
  JOIN `hscode_origin` o ON o.`id` = b.`hscode_origin_id`
  WHERE o.`hscode_id` IN ('HSC26-00001','HSC26-00002','HSC26-00003','HSC26-00004','HSC26-00005','HSC26-00006','HSC26-00007');
DELETE FROM `hscode_origin`      WHERE `hscode_id` IN ('HSC26-00001','HSC26-00002','HSC26-00003','HSC26-00004','HSC26-00005','HSC26-00006','HSC26-00007');
DELETE FROM `hscode_requirement` WHERE `hscode_id` IN ('HSC26-00001','HSC26-00002','HSC26-00003','HSC26-00004','HSC26-00005','HSC26-00006','HSC26-00007');
DELETE FROM `hscode`             WHERE `id`        IN ('HSC26-00001','HSC26-00002','HSC26-00003','HSC26-00004','HSC26-00005','HSC26-00006','HSC26-00007');
