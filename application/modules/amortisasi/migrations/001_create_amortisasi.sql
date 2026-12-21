-- =====================================================================
-- Modul Amortisasi (biaya dibayar dimuka), port dari harapan.
-- DDL diambil dari db_harapan (SHOW CREATE TABLE), tanpa AUTO_INCREMENT=n.
-- Jurnal ditulis ke acc_javh (header) + acc_jurnal (detail, tipe JV, jenis_trans 'amortisasi').
-- Rollback: 001_create_amortisasi.down.sql
-- =====================================================================

CREATE TABLE IF NOT EXISTS `amortisasi` (
  `id` int(11) NOT NULL AUTO_INCREMENT,
  `kode` varchar(30) NOT NULL COMMENT 'Kode unik item, auto-generate',
  `nama_item` varchar(200) NOT NULL COMMENT 'Nama kontrak/item, misal: Sewa Kantor Lantai 2',
  `total_debit` decimal(18,2) NOT NULL DEFAULT 0.00 COMMENT 'Total nilai yang akan diamortisasi',
  `tgl_mulai` date NOT NULL COMMENT 'Tanggal mulai kontrak',
  `tgl_selesai` date NOT NULL COMMENT 'Tanggal selesai kontrak',
  `coa_kredit` varchar(20) NOT NULL COMMENT 'Akun Neraca (Biaya Dibayar Dimuka) - Kredit saat amortisasi',
  `nm_coa_kredit` varchar(100) NOT NULL,
  `coa_debit` varchar(20) NOT NULL COMMENT 'Akun Beban - Debit saat amortisasi',
  `nm_coa_debit` varchar(100) NOT NULL,
  `kdcab` varchar(10) NOT NULL DEFAULT '101',
  `status` enum('active','completed','terminated') NOT NULL DEFAULT 'active',
  `keterangan` text DEFAULT NULL,
  `created_by` varchar(50) NOT NULL,
  `created_on` datetime NOT NULL,
  `updated_by` varchar(50) DEFAULT NULL,
  `updated_on` datetime DEFAULT NULL,
  PRIMARY KEY (`id`),
  UNIQUE KEY `uk_kode` (`kode`)
) ENGINE=InnoDB DEFAULT CHARSET=utf8 COLLATE=utf8_general_ci COMMENT='Master kontrak amortisasi / biaya dibayar dimuka';

CREATE TABLE IF NOT EXISTS `amortisasi_schedule` (
  `id` int(11) NOT NULL AUTO_INCREMENT,
  `amortisasi_id` int(11) NOT NULL,
  `bulan` char(2) NOT NULL COMMENT '01-12',
  `tahun` char(4) NOT NULL,
  `nilai_amort` decimal(18,2) NOT NULL DEFAULT 0.00 COMMENT 'Nilai amortisasi bulan ini (pro-rata untuk bln pertama)',
  `saldo_awal` decimal(18,2) NOT NULL DEFAULT 0.00 COMMENT 'Saldo sebelum amortisasi bulan ini',
  `saldo_akhir` decimal(18,2) NOT NULL DEFAULT 0.00 COMMENT 'Saldo setelah amortisasi bulan ini',
  `flag` enum('N','Y') NOT NULL DEFAULT 'N' COMMENT 'N=Belum dijurnal, Y=Sudah dijurnal',
  `nomor_jurnal` varchar(30) DEFAULT NULL COMMENT 'Nomor jurnal saat diposting',
  PRIMARY KEY (`id`),
  KEY `idx_amortisasi_id` (`amortisasi_id`),
  KEY `idx_bulan_tahun` (`bulan`,`tahun`),
  CONSTRAINT `fk_schedule_amortisasi` FOREIGN KEY (`amortisasi_id`) REFERENCES `amortisasi` (`id`)
) ENGINE=InnoDB DEFAULT CHARSET=utf8 COLLATE=utf8_general_ci COMMENT='Jadwal amortisasi bulanan';

CREATE TABLE IF NOT EXISTS `amortisasi_log` (
  `id` int(11) NOT NULL AUTO_INCREMENT,
  `amortisasi_id` int(11) NOT NULL,
  `tanggal` datetime NOT NULL,
  `bulan` char(2) NOT NULL,
  `tahun` char(4) NOT NULL,
  `ket` varchar(100) NOT NULL COMMENT 'SUCCESS / FAILED / BATAL / TERMINATED',
  `jurnal_by` varchar(50) NOT NULL,
  `kdcab` varchar(10) NOT NULL,
  PRIMARY KEY (`id`),
  KEY `idx_log_amortisasi_id` (`amortisasi_id`)
) ENGINE=InnoDB DEFAULT CHARSET=utf8 COLLATE=utf8_general_ci COMMENT='Log proses jurnal amortisasi';
