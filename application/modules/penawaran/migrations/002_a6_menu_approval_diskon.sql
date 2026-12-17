-- Menu Approval Diskon Penawaran (Direktur) di bawah Penjualan Material; hak akses memakai Penawaran.Manage (id 602)
INSERT INTO `menus` (`title`, `link`, `icon`, `target`, `group_menu`, `parent_id`, `permission_id`, `status`, `order`)
SELECT 'Approval Diskon Penawaran', 'penawaran/approval_diskon', 'fa fa-angle-double-right', '_self', 1, 236, 602, 1, 4 FROM DUAL
WHERE NOT EXISTS (SELECT 1 FROM `menus` WHERE `link` = 'penawaran/approval_diskon');
