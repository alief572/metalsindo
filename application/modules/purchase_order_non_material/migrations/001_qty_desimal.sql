-- Qty PO Non Material boleh desimal (keputusan client 15 Des 2026: incoming bisa 0,5 dari 1 lot)
ALTER TABLE dt_trans_po_non_material
  MODIFY qty DOUBLE NULL,
  MODIFY qty_in DOUBLE NOT NULL,
  MODIFY qty_recive DOUBLE NULL,
  MODIFY qty_terima DOUBLE NULL;
