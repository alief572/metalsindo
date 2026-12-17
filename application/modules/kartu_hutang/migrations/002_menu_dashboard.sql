-- 15 Des 2026: Kartu Hutang menjadi "Dashboard Hutang" di bawah Dashboard (menu Dashboard ditulis di Menu_generator, bukan di tabel menus)
-- Menu Dashboard Accounting (accounting) juga di sana, butuh permission Accounting.View.
-- Menu "Receive Invoice Non Material" diganti "Receiving Invoice All PO".
DELETE FROM `menus` WHERE `link` = 'kartu_hutang';
UPDATE `menus` SET `title` = 'Receiving Invoice All PO' WHERE `id` = 333 AND `link` = 'purchase_order_payment';
INSERT INTO `permissions` (`nm_permission`, `ket`, `nm_menu`, `created_on`, `created_by`)
SELECT 'Accounting.View', 'View', 'Dashboard Accounting', NOW(), '1' FROM DUAL
WHERE NOT EXISTS (SELECT 1 FROM `permissions` WHERE `nm_permission` = 'Accounting.View');
