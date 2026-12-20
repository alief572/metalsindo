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
];
