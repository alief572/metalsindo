-- Cek dulu, hasilnya harus kosong:
-- SELECT id_spkmarketing, COUNT(*) FROM tr_spk_marketing GROUP BY id_spkmarketing HAVING COUNT(*) > 1;
ALTER TABLE tr_spk_marketing ADD UNIQUE INDEX uq_tr_spk_marketing_id (id_spkmarketing);
