-- Qty PO Non Material kembali bilangan bulat (nilai desimal akan dibulatkan) (keputusan client 15 Des 2026: incoming bisa 0,5 dari 1 lot)
ALTER TABLE dt_trans_po_non_material
  MODIFY qty INT NULL,
  MODIFY qty_in INT NOT NULL,
  MODIFY qty_recive INT NULL,
  MODIFY qty_terima INT NULL;
