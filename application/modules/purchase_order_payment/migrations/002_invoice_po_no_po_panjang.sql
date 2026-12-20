-- Receive Invoice Incoming multi-Incoming: no_po menampung daftar kode Incoming dipisah koma
ALTER TABLE tr_invoice_po MODIFY no_po VARCHAR(1000) CHARACTER SET utf8mb4 COLLATE utf8mb4_general_ci NULL DEFAULT NULL;
