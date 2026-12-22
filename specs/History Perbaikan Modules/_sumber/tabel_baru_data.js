// Data "History Tabel Baru.docx": hanya QUERY tabel baru / perubahan tabel, supaya programmer bisa menyalin ke database utama.
module.exports = [
  {
    judul: 'tr_ros: kolom no_sj_supplier (Surat Jalan Supplier ROS PO Lokal)',
    tanggal: '2026-12-20',
    query: "ALTER TABLE tr_ros ADD COLUMN no_sj_supplier TEXT NULL COMMENT 'Surat Jalan Supplier (PO Lokal), dipisah koma' AFTER keterangan;",
  },
  {
    judul: 'tr_invoice_po: no_po diperlebar (Receive Invoice Incoming banyak Incoming)',
    tanggal: '2026-12-20',
    query: "ALTER TABLE tr_invoice_po MODIFY no_po VARCHAR(1000) CHARACTER SET utf8mb4 COLLATE utf8mb4_general_ci NULL DEFAULT NULL;",
  },  {
    judul: 'tr_spk_marketing: indeks unik id_spkmarketing (cegah kode SPK kembar)',
    tanggal: '2026-12-20',
    query: "-- Jalankan HANYA bila tidak ada id_spkmarketing kembar. Cek dulu: SELECT id_spkmarketing, COUNT(*) FROM tr_spk_marketing GROUP BY id_spkmarketing HAVING COUNT(*) > 1;\nALTER TABLE tr_spk_marketing ADD UNIQUE INDEX uq_tr_spk_marketing_id (id_spkmarketing);",
  },  {
    judul: 'Report Stock Value: permission dan menu (tidak ada tabel baru, hanya data permissions dan menus)',
    tanggal: '2026-12-20',
    query: "INSERT INTO `permissions` (`nm_permission`, `ket`, `nm_menu`, `created_on`, `created_by`) VALUES ('Report_Stock_Value.View', 'View', 'Report Stock Value', NOW(), '1');\nINSERT INTO `menus` (`title`, `link`, `icon`, `target`, `group_menu`, `parent_id`, `permission_id`, `status`, `order`, `created_on`, `created_by`, `pusat`)\nSELECT 'Report Stock Value', 'report_stock_value', 'fa fa-angle-right', 'sametab', 1, 190, p.`id_permission`, 1, 12, NOW(), 1, 0 FROM `permissions` p WHERE p.`nm_permission` = 'Report_Stock_Value.View';",
  },
  {
    judul: 'users: kolom password_changed_on (kebijakan masa berlaku password)',
    tanggal: '2026-12-22',
    query: "ALTER TABLE `users` ADD COLUMN `password_changed_on` DATETIME NULL DEFAULT NULL;",
  },
  {
    judul: "child_penawaran: kolom Pricelist dirilis (Penawaran memakai Pricelist hasil Update Costing)",
    tanggal: '2026-12-15',
    query: "ALTER TABLE `child_penawaran`\n  MODIFY COLUMN `dasar_harga` VARCHAR(30) DEFAULT NULL,\n  ADD COLUMN `roundup`      DECIMAL(20,2) DEFAULT NULL AFTER `bottom`,\n  ADD COLUMN `id_pl_line`   INT DEFAULT NULL AFTER `roundup`,\n  ADD COLUMN `no_pl`        VARCHAR(30) DEFAULT NULL AFTER `id_pl_line`,\n  ADD COLUMN `di_bawah_pl`  TINYINT(1) NOT NULL DEFAULT 0 AFTER `no_pl`,\n  ADD COLUMN `qty_kg`       DECIMAL(20,2) DEFAULT NULL AFTER `qty_sheet`;",
  },
  {
    judul: "tr_penawaran: kolom Diskon dan Approval Direktur",
    tanggal: '2026-12-15',
    query: "ALTER TABLE `tr_penawaran`\n  ADD COLUMN `diskon_mode`   VARCHAR(3) DEFAULT 'pct',\n  ADD COLUMN `diskon_pct`    DECIMAL(8,2) NOT NULL DEFAULT 0,\n  ADD COLUMN `diskon_rp`     DECIMAL(20,2) NOT NULL DEFAULT 0,\n  ADD COLUMN `apv_dir_status` VARCHAR(12) DEFAULT NULL,\n  ADD COLUMN `apv_dir_snap`  VARCHAR(80) DEFAULT NULL,\n  ADD COLUMN `apv_dir_by`    VARCHAR(50) DEFAULT NULL,\n  ADD COLUMN `apv_dir_on`    DATETIME DEFAULT NULL,\n  ADD COLUMN `apv_dir_cat`   VARCHAR(500) DEFAULT NULL;",
  },
  {
    judul: "Approval Diskon Penawaran: menu (tidak ada tabel baru, hanya data menus; hak akses memakai Penawaran.Manage id 602)",
    tanggal: '2026-12-15',
    query: "INSERT INTO `menus` (`title`, `link`, `icon`, `target`, `group_menu`, `parent_id`, `permission_id`, `status`, `order`)\nSELECT 'Approval Diskon Penawaran', 'penawaran/approval_diskon', 'fa fa-angle-double-right', '_self', 1, 236, 602, 1, 4 FROM DUAL\nWHERE NOT EXISTS (SELECT 1 FROM `menus` WHERE `link` = 'penawaran/approval_diskon');",
  },
];
