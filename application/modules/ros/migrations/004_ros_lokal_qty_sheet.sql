-- Tahap 3 penerapan mockup 15 Des 2026: ROS jalur PO Lokal + Qty Sheet di packing list
ALTER TABLE tr_ros ADD COLUMN tipe_po VARCHAR(10) NOT NULL DEFAULT 'Import' AFTER no_po;
ALTER TABLE tr_ros_coil ADD COLUMN qty_sheet_do DOUBLE NULL DEFAULT NULL;
