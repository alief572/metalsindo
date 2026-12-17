ALTER TABLE `tr_invoice_po` DROP COLUMN `jatuh_tempo`;
ALTER TABLE `request_payment` DROP COLUMN `nilai_valas`, DROP COLUMN `reject_by`, DROP COLUMN `reject_date`;
ALTER TABLE `payment_approve` DROP COLUMN `nilai_valas`, DROP COLUMN `id_request`, DROP COLUMN `reject_by`, DROP COLUMN `reject_date`;
