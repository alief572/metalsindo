-- Penawaran kini memakai hasil Update Costing langsung; menu Pricelist Dasar dan Approval Pricelist disembunyikan (status 0). Untuk menampilkan lagi: set status = 1.
UPDATE `menus` SET `status` = 0 WHERE `link` IN ('pricelist_dasar', 'pricelist_dasar/approval');
