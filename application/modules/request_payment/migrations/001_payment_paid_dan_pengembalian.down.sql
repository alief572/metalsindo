ALTER TABLE tr_payment_paid
  DROP COLUMN IF EXISTS tgl_bayar,
  DROP COLUMN IF EXISTS coa_bank,
  DROP COLUMN IF EXISTS nm_coa_bank,
  DROP COLUMN IF EXISTS supplier,
  DROP COLUMN IF EXISTS nm_supplier,
  DROP COLUMN IF EXISTS mata_uang,
  DROP COLUMN IF EXISTS kurs_payment,
  DROP COLUMN IF EXISTS payment_bank,
  DROP COLUMN IF EXISTS payment_bank_charge,
  DROP COLUMN IF EXISTS total_doc,
  DROP COLUMN IF EXISTS selisih_total,
  DROP COLUMN IF EXISTS keterangan_pembayaran,
  DROP COLUMN IF EXISTS link_doc;

ALTER TABLE tr_pengembalian_expense
  DROP COLUMN IF EXISTS status,
  DROP COLUMN IF EXISTS app_by,
  DROP COLUMN IF EXISTS app_date,
  DROP COLUMN IF EXISTS reject_by,
  DROP COLUMN IF EXISTS reject_date;
