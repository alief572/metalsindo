<?php if (!defined('BASEPATH')) exit('No direct script access allowed');

/*
 * Kartu Hutang Supplier - Tahap 6 penerapan mockup 15 Des 2026 (specs/ui-mockup/kartu_hutang.html).
 * Satu baris = satu invoice Receive Invoice (tr_invoice_po). Saldo dihitung dari pengajuan / pembayaran
 * (Purchase_order_payment_model::sql_paid / sql_pend), sama dengan layar Receive Invoice.
 */
require_once APPPATH . 'modules/purchase_order_payment/models/Purchase_order_payment_model.php';

class Kartu_hutang_model extends CI_Model
{
    /** Semua invoice beserta saldo. $f: sup (id supplier), st (open|due|lunas|all). */
    public function daftar($f = [])
    {
        $rows = $this->db->query("
            SELECT inv.id, inv.no_po, inv.invoice_no, inv.invoice_date, inv.jatuh_tempo, inv.tipe, inv.src, inv.status,
                   inv.curr, inv.kurs, inv.total_invoice, inv.id_supplier, inv.nm_supplier,
                   " . Purchase_order_payment_model::sql_paid() . " AS paid,
                   " . Purchase_order_payment_model::sql_pend() . " AS pend,
                   (SELECT r.reject_reason FROM request_payment r WHERE r.tipe = 'po' AND r.no_doc = inv.id
                      AND (r.sts_reject = '1' OR r.sts_reject_manage = '1') ORDER BY r.id DESC LIMIT 1) AS reject_reason,
                   (SELECT r.reject_by FROM request_payment r WHERE r.tipe = 'po' AND r.no_doc = inv.id
                      AND (r.sts_reject = '1' OR r.sts_reject_manage = '1') ORDER BY r.id DESC LIMIT 1) AS reject_by
            FROM tr_invoice_po inv
            ORDER BY COALESCE(inv.jatuh_tempo, inv.invoice_date), inv.id")->result_array();

        $today = date('Y-m-d');
        $out = [];
        foreach ($rows as $r) {
            $r['kurs']  = strtoupper($r['curr'] ?: 'IDR') === 'IDR' ? 1 : (float) $r['kurs'];
            $r['curr']  = strtoupper($r['curr'] ?: 'IDR');
            $r['paid']  = round((float) $r['paid'], 2);
            $r['pend']  = round((float) $r['pend'], 2);
            $r['sisa']  = max(0, round((float) $r['total_invoice'] - $r['paid'], 2));
            $r['avail'] = max(0, round($r['sisa'] - $r['pend'], 2));
            $r['due']   = $r['jatuh_tempo'] ?: $r['invoice_date'];
            $r['over']  = $r['sisa'] > 0 && $r['due'] && $r['due'] < $today;
            $r['sisa_idr'] = round($r['sisa'] * $r['kurs']);

            if (!empty($f['sup']) && $r['id_supplier'] !== $f['sup']) {
                continue;
            }
            $st = $f['st'] ?? 'open';
            if ($st === 'open' && $r['sisa'] <= 0) {
                continue;
            }
            if ($st === 'due' && !$r['over']) {
                continue;
            }
            if ($st === 'lunas' && $r['sisa'] > 0) {
                continue;
            }
            $out[] = $r;
        }
        return $out;
    }

    /** Ringkasan untuk Dashboard Pembayaran: total sisa hutang dan yang lewat jatuh tempo (Rupiah, kurs invoice). */
    public function ringkasan()
    {
        $all = $this->daftar(['st' => 'open']);
        $tot = ['n' => 0, 'idr' => 0];
        $due = ['n' => 0, 'idr' => 0];
        foreach ($all as $r) {
            $tot['n']++;
            $tot['idr'] += $r['sisa_idr'];
            if ($r['over']) {
                $due['n']++;
                $due['idr'] += $r['sisa_idr'];
            }
        }
        return ['total' => $tot, 'lewat' => $due];
    }

    public function list_supplier()
    {
        return $this->db->query("SELECT DISTINCT id_supplier, nm_supplier FROM tr_invoice_po WHERE id_supplier <> '' ORDER BY nm_supplier")->result_array();
    }
}
