-- Rollback 001_create_amortisasi.sql. Data amortisasi ikut terhapus; jurnal di acc_javh/acc_jurnal (jenis_trans 'amortisasi') tidak disentuh.
DROP TABLE IF EXISTS `amortisasi_log`;
DROP TABLE IF EXISTS `amortisasi_schedule`;
DROP TABLE IF EXISTS `amortisasi`;
