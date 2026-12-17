<?php if (!defined('BASEPATH')) exit('No direct script access allowed');

/*
 * Finalize Incoming (ROS Import) - Tahap 6 rencana ROS (2026-12-11).
 * Mengikuti mockup specs/ui-mockup/finalize_incoming.html; data di tabel Metalsindo:
 *   tr_ros (status_incoming submitted -> closed, id_data_incoming, no_incoming, nilai_incoming, no_jurnal_incoming, finalized_*, revised_*)
 *   tr_incoming / dt_incoming_po / dt_incoming (pola Incoming::SaveNew PO lokal)
 *   stock_material per coil (costbook = cost book ROS), dt_trans_po.berat_terima / sts_incoming
 * Coil QC NG tetap masuk stok fisik tetapi ke Gudang NCR (bukan stok bebas), sesuai catatan mockup.
 * Pengganti salinan HFG (tr_ros_header / tr_incoming_header) yang tidak ada di metalsindo_live.
 */
class Finalize_incoming_model extends BF_Model
{
    const GUDANG_NCR = 6;

    public function db_siap()
    {
        return $this->db->field_exists('no_jurnal_incoming', 'tr_ros');
    }

    public function get_ros($no_ros)
    {
        return $this->db->get_where('tr_ros', ['id' => $no_ros, 'sts' => 1])->row_array();
    }

    /** Coil + data material ROS (cost book) + PO detail + master material. */
    public function get_coils($no_ros)
    {
        return $this->db->query("
            SELECT c.*, IFNULL(NULLIF(d.nm_alias, ''), d.nm_barang) AS nm_material, d.nm_barang, d.cost_book,
                   d.total_inventory AS mat_total_inv, d.qty_packing_list, g.nama_gudang,
                   p.id_dt_po, p.width AS po_width, p.panjang AS po_panjang,
                   m.thickness, m.id_bentuk, m.density, cu.name_customer
            FROM tr_ros_coil c
            LEFT JOIN master_customers cu ON cu.id_customer = c.id_customer
            LEFT JOIN tr_ros_detail d ON d.no_ros = c.no_ros AND d.id_po_detail = c.id_po_detail
            LEFT JOIN ms_gudang g ON g.id_gudang = c.id_gudang
            LEFT JOIN dt_trans_po p ON p.id = c.id_po_detail
            LEFT JOIN ms_inventory_category3 m ON m.id_category3 = c.id_material
            WHERE c.no_ros = ?
            ORDER BY c.pack_no, c.id", [$no_ros])->result_array();
    }

    /**
     * Konversi Sheet (mockup sheetSpec/sheetHit): kg per lembar = tebal x lebar x panjang (mm) x density / 1.000.000.
     * Hasil: null bila bukan Sheet atau dimensi tidak lengkap; selain itu [kg, hitung, tol].
     */
    public static function sheet_hitung($c)
    {
        if (($c['id_bentuk'] ?? '') !== 'B2000002') {
            return null;
        }
        $th = (float) $c['thickness'];
        $w  = (float) $c['po_width'];
        $l  = (float) $c['po_panjang'];
        $d  = (float) ($c['density'] ?? 0) ?: 7.85;
        if ($th <= 0 || $w <= 0 || $l <= 0) {
            return null;
        }
        $kg = $th * $w * $l * $d / 1000000;
        $h  = (float) $c['net_weight'] / $kg;
        return ['kg' => $kg, 'hitung' => $h, 'bulat' => (int) round($h), 'tol' => max(1, round($h) * 0.01)];
    }

    /** Qty Sheet di luar toleransi (1 lembar atau 1%, mana yang lebih besar). */
    public static function sheet_luar($c)
    {
        $s = self::sheet_hitung($c);
        return $s && (int) $c['qty_sheet'] > 0 && abs((int) $c['qty_sheet'] - $s['bulat']) > $s['tol'];
    }

    /** Ringkasan per pack (sama dengan incoming_from_ros). */
    public function packs($coils)
    {
        $out = [];
        foreach ($coils as $c) {
            $k = $c['pack_no'] !== '' && $c['pack_no'] !== null ? $c['pack_no'] : '(tanpa pack)';
            if (!isset($out[$k])) {
                $out[$k] = ['pack' => $k, 'coils' => [], 'nw' => 0, 'gw' => 0, 'mats' => [], 'ng' => 0, 'gudang' => []];
            }
            $out[$k]['coils'][] = $c;
            $out[$k]['nw'] += (float) $c['net_weight'];
            $out[$k]['gw'] += (float) $c['gross_weight'];
            $out[$k]['mats'][$c['nm_material']] = 1;
            $out[$k]['ng'] += $c['status_qc'] === 'NG' ? 1 : 0;
            $out[$k]['gudang'][(string) $c['nama_gudang']] = 1;
        }
        ksort($out);
        return array_values($out);
    }

    /**
     * Nilai per coil = N.W. x cost book. Bila total N.W. material sama dengan qty ROS,
     * coil terakhir menyerap selisih pembulatan agar jumlahnya = total inventory material ROS.
     */
    public function nilai_coils($coils)
    {
        $per = [];
        foreach ($coils as $i => $c) {
            $per[$c['id_po_detail']][] = $i;
        }
        foreach ($per as $idx) {
            $sum_nw = 0;
            $sum_nilai = 0;
            foreach ($idx as $i) {
                $coils[$i]['nilai'] = round((float) $coils[$i]['net_weight'] * (float) $coils[$i]['cost_book'], 2);
                $sum_nw += (float) $coils[$i]['net_weight'];
                $sum_nilai += $coils[$i]['nilai'];
            }
            $first = $coils[$idx[0]];
            if (abs($sum_nw - (float) $first['qty_packing_list']) < 0.0001 && (float) $first['mat_total_inv'] > 0) {
                $last = end($idx);
                $coils[$last]['nilai'] = round($coils[$last]['nilai'] + (float) $first['mat_total_inv'] - $sum_nilai, 2);
            }
        }
        return $coils;
    }

    public function count_status()
    {
        $r = $this->db->query("
            SELECT SUM(status_incoming = 'submitted') AS submitted_n,
                   SUM(status_incoming = 'closed') AS closed_n,
                   (SELECT IFNULL(SUM(c.net_weight), 0) FROM tr_ros_coil c JOIN tr_ros r2 ON r2.id = c.no_ros
                    WHERE r2.sts = 1 AND r2.status_incoming = 'submitted') AS kg_tunggu
            FROM tr_ros WHERE sts = 1")->row_array();
        return array_map(function ($v) {
            return (float) $v;
        }, $r ?: []);
    }

    /** $tab: draft (submitted) | closed */
    public function daftar($tab)
    {
        $st = $tab === 'closed' ? 'closed' : 'submitted';
        return $this->db->query("
            SELECT a.id, a.no_po, a.nm_supplier, a.status_payment, a.submitted_date, a.submitted_by,
                   a.no_incoming, a.finalized_date, a.nilai_incoming, a.tgl_incoming,
                   COUNT(c.id) AS jml_coil, IFNULL(SUM(c.net_weight), 0) AS nw, IFNULL(SUM(c.status_qc = 'NG'), 0) AS ng
            FROM tr_ros a
            LEFT JOIN tr_ros_coil c ON c.no_ros = a.id
            WHERE a.sts = 1 AND a.status_incoming = ?
            GROUP BY a.id
            ORDER BY " . ($st === 'closed' ? 'a.finalized_date' : 'a.submitted_date') . " DESC", [$st])->result_array();
    }

    /** Revisi: kembali ke Incoming (Saved) dengan catatan. */
    public function revisi($ros, $note, $user)
    {
        $this->db->where(['id' => $ros['id'], 'status_incoming' => 'submitted'])->update('tr_ros', [
            'status_incoming' => 'saved',
            'note_rev'        => $note,
            'revised_by'      => $user,
            'revised_date'    => date('Y-m-d H:i:s'),
        ]);
        if ($this->db->affected_rows() !== 1) {
            return [false, 'Hanya incoming berstatus Submitted yang bisa direvisi.'];
        }
        return [true, 'ROS ' . $ros['id'] . ' dikembalikan ke Incoming untuk revisi.'];
    }

    /** Nomor incoming pola Pr_model (IC_nnn_MP_mm_yyyy / IC-nnn/MP-mm/yyyy), satu nomor urut untuk keduanya. */
    public function nomor_incoming()
    {
        $bln = date('m');
        $thn = date('Y');
        $a = $this->db->query("SELECT MAX(CAST(SUBSTRING(id_incoming, 4, 3) AS UNSIGNED)) AS n FROM tr_incoming WHERE id_incoming LIKE ?", ['IC-%/MP-' . $bln . '/' . $thn])->row();
        $b = $this->db->query("SELECT MAX(CAST(SUBSTRING(id_data, 4, 3) AS UNSIGNED)) AS n FROM tr_incoming WHERE id_data LIKE ?", ['IC\_%\_MP\_' . $bln . '\_' . $thn])->row();
        $n = max((int) ($a ? $a->n : 0), (int) ($b ? $b->n : 0)) + 1;
        return [
            'id_data'     => 'IC_' . sprintf('%03d', $n) . '_MP_' . $bln . '_' . $thn,
            'id_incoming' => 'IC-' . sprintf('%03d', $n) . '/MP-' . $bln . '/' . $thn,
        ];
    }

    /**
     * Siapkan data Finalize (tanpa menulis). $qc_in: [id_coil => OK|NG].
     * Hasil: [ok, msg, coils, per_mat, total]
     */
    public function siapkan($ros, $qc_in)
    {
        $coils = $this->get_coils($ros['id']);
        if (!$coils) {
            return ['ok' => false, 'msg' => 'ROS ini belum punya data coil.'];
        }
        foreach ($coils as $i => $c) {
            if (isset($qc_in[$c['id']])) {
                $coils[$i]['status_qc'] = $qc_in[$c['id']] === 'NG' ? 'NG' : 'OK';
            }
            if (empty($c['id_gudang'])) {
                return ['ok' => false, 'msg' => 'Pack ' . $c['pack_no'] . ' belum dipilih gudang tujuannya.'];
            }
            if (trim((string) ($c['lot_no'] ?? '')) === '') {
                return ['ok' => false, 'msg' => 'Nomor Lot pack ' . $c['pack_no'] . ' belum diisi.'];
            }
            if (self::sheet_hitung($c) && (int) $c['qty_sheet'] <= 0) {
                return ['ok' => false, 'msg' => 'Qty Sheet diterima wajib diisi untuk palet ' . $c['pack_no'] . ' / ' . $c['coil_no'] . '.'];
            }
            if (self::sheet_luar($c) && trim((string) $c['sheet_note']) === '') {
                return ['ok' => false, 'msg' => 'Qty Sheet palet ' . $c['pack_no'] . ' / ' . $c['coil_no'] . ' di luar toleransi: alasan wajib diisi.'];
            }
            if (empty($c['id_dt_po'])) {
                return ['ok' => false, 'msg' => 'Detail PO untuk coil ' . $c['coil_no'] . ' tidak ditemukan (dt_trans_po).'];
            }
            if ((float) $c['cost_book'] <= 0) {
                return ['ok' => false, 'msg' => 'Cost book material ' . $c['nm_material'] . ' masih nol. Cek perhitungan ROS.'];
            }
        }
        $coils = $this->nilai_coils($coils);
        $per_mat = [];
        $total = 0;
        foreach ($coils as $c) {
            $k = $c['id_po_detail'];
            if (!isset($per_mat[$k])) {
                $per_mat[$k] = ['id_po_detail' => $k, 'id_dt_po' => $c['id_dt_po'], 'id_material' => $c['id_material'],
                    'nm_material' => $c['nm_barang'], 'nw' => 0, 'nw_ok' => 0, 'nilai' => 0, 'nilai_fg' => 0];
            }
            $per_mat[$k]['nw'] += (float) $c['net_weight'];
            $per_mat[$k]['nw_ok'] += $c['status_qc'] === 'OK' ? (float) $c['net_weight'] : 0;
            $per_mat[$k]['nilai'] += $c['nilai'];
            // Nilai yang masuk Gudang Finish Good (id 3), dipakai jurnal JV003 (Inventory Finish Good)
            $per_mat[$k]['nilai_fg'] += ($c['status_qc'] !== 'NG' && (int) $c['id_gudang'] === 3) ? $c['nilai'] : 0;
            $total += $c['nilai'];
        }
        return ['ok' => true, 'msg' => '', 'coils' => $coils, 'per_mat' => array_values($per_mat), 'total' => round($total, 2)];
    }

    /**
     * Tulis Finalize dalam satu transaksi. $prep dari siapkan(), $nomor dari nomor_incoming().
     * Hasil: [ok, msg]
     */
    public function simpan($ros, $prep, $nomor, $tgl, $no_jurnal, $user, $nm_user)
    {
        $now     = date('Y-m-d H:i:s');
        $id_data = $nomor['id_data'];
        $no_inc  = $nomor['id_incoming'];

        $lokal = ($ros['tipe_po'] ?? 'Import') === 'Lokal';
        // Gudang header = gudang dengan berat terbanyak
        $by_g = [];
        foreach ($prep['coils'] as $c) {
            $by_g[$c['id_gudang']] = ($by_g[$c['id_gudang']] ?? 0) + (float) $c['net_weight'];
        }
        arsort($by_g);

        $header = [
            'id_data'          => $id_data,
            'id_incoming'      => $no_inc,
            'id_suplier'       => $ros['id_supplier'],
            'id_gudang'        => (string) key($by_g),
            'no_invoice'       => '',
            'pib'              => $lokal ? '' : (string) $ros['no_pengajuan_pib'],
            'keterangan'       => mb_substr('Incoming ROS ' . $ros['id'] . ($lokal ? ' (PO Lokal)' : ''), 0, 255),
            'tanggal'          => $tgl,
            'pic'              => mb_substr((string) $nm_user, 0, 255),
            'created_date'     => $now,
            'kurs'             => $lokal ? 1 : (float) $ros['kurs_pib'],
            'incoming_idr'     => $prep['total'],
            'inventory_idr'    => $prep['total'],
            'sj_supplier'      => mb_substr((string) $ros['awb_bl_number'], 0, 100),
            'no_invoice_rec_ap' => '',
            'nilai_ppn'        => 0,
            'no_faktur_pajak'  => '',
        ];

        $urut = [];
        $dt_po = [];
        foreach ($prep['per_mat'] as $i => $m) {
            $urut[$m['id_po_detail']] = $id_data . '-' . sprintf('%02d', $i + 1);
            $dt_po[] = ['id_data' => $id_data, 'id_incoming' => $no_inc, 'id_detail_incoming' => $urut[$m['id_po_detail']]];
        }

        $dt_inc = [];
        $stok = [];
        foreach ($prep['coils'] as $c) {
            $nw     = round((float) $c['net_weight'], 2);
            $lot    = trim((string) ($c['lot_no'] ?? '')) ?: ($c['internal_code'] ?: $c['coil_no']);
            $qs     = self::sheet_hitung($c) ? (int) $c['qty_sheet'] : 0;
            $ng     = $c['status_qc'] === 'NG';
            $gudang = $ng ? self::GUDANG_NCR : (int) $c['id_gudang'];
            $dt_inc[] = [
                'id_data'            => $id_data,
                'id_incoming'        => $no_inc,
                'id_detail_incoming' => $urut[$c['id_po_detail']],
                'id_dt_po'           => $c['id_dt_po'],
                'id_material'        => $c['id_material'],
                'nama_material'      => $c['nm_barang'],
                'length'             => (float) $c['po_panjang'],
                'width'              => (float) $c['po_width'],
                'weight'             => (float) $c['po_width'],
                'qty_order'          => 0,
                'qty_recive'         => (int) $c['qty_roll'],
                'tgl_datang'         => $tgl,
                'lotno'              => $lot,
                'width_recive'       => $nw,
                'id_gudang'          => (string) $gudang,
                'id_roll'            => $c['coil_no'],
                'panjang'            => (float) $c['length_m'],
                'actual_berat'       => $nw,
                'selisih'            => 0,
                'thickness'          => (float) $c['thickness'],
                'qty_sheet'          => $qs,
            ];
            $stok[] = [
                'id_category3' => $c['id_material'],
                'nama_material' => $c['nm_barang'],
                'width'        => (float) $c['po_width'],
                'length'       => (float) $c['po_panjang'],
                'id_bentuk'    => $c['id_bentuk'],
                'lotno'        => mb_substr($lot, 0, 50),
                'qty'          => (int) $c['qty_roll'],
                'weight'       => $nw,
                'totalweight'  => $nw,
                'thickness'    => (float) $c['thickness'],
                'aktif'        => 'Y',
                'id_gudang'    => (string) $gudang,
                'created_by'   => substr((string) $user, 0, 50),
                'created_on'   => $now,
                'no_po'        => $c['id_dt_po'],
                'id_incoming'  => $id_data,
                'keterangan'   => mb_substr('ROS ' . $ros['id'] . ' pack ' . $c['pack_no'] . ($ng ? ' - QC NG (tujuan awal: ' . $c['nama_gudang'] . ')' : '') . ($c['sheet_note'] ? ' - ' . $c['sheet_note'] : ''), 0, 255),
                'id_roll'      => $c['coil_no'],
                'panjang'      => (float) $c['length_m'],
                'actual_berat' => $nw,
                'selisih'      => 0,
                'sisa_spk'     => $nw,
                'no_surat'     => 'INCOMING',
                'costbook'     => round((float) $c['cost_book'], 2),
                'qty_sheet'    => $qs,
                'customer'     => $c['id_customer'] ?: null,
            ];
        }

        $this->db->trans_begin();
        $this->db->insert('tr_incoming', $header);
        $this->db->insert_batch('dt_incoming_po', $dt_po);
        $this->db->insert_batch('dt_incoming', $dt_inc);
        $this->db->insert_batch('stock_material', $stok);

        // Qty diterima PO: hanya coil QC OK (sama dengan recvToPo di mockup)
        foreach ($prep['per_mat'] as $m) {
            if ($m['nw_ok'] <= 0) {
                continue;
            }
            $po = $this->db->select('totalwidth, berat_terima')->get_where('dt_trans_po', ['id' => $m['id_po_detail']])->row();
            $terima = (float) ($po ? $po->berat_terima : 0) + $m['nw_ok'];
            $this->db->where('id', $m['id_po_detail'])->update('dt_trans_po', [
                'berat_terima' => $terima,
                'sts_incoming' => $po && $terima >= (float) $po->totalwidth ? '1' : null,
            ]);
        }

        // QC final per coil (bisa berubah di modal Finalize)
        $qc = [];
        foreach ($prep['coils'] as $c) {
            $qc[] = ['id' => $c['id'], 'status_qc' => $c['status_qc']];
        }
        $this->db->update_batch('tr_ros_coil', $qc, 'id');

        $this->db->where('id', $ros['id'])->where_in('status_incoming', ['open', 'saved', 'submitted'])->update('tr_ros', [
            'status_incoming'    => 'closed',
            'submitted_by'       => $user,
            'submitted_date'     => $now,
            'tgl_incoming'       => $tgl,
            'id_data_incoming'   => $id_data,
            'no_incoming'        => $no_inc,
            'nilai_incoming'     => $prep['total'],
            'no_jurnal_incoming' => $no_jurnal ?: null,
            'finalized_by'       => $user,
            'finalized_date'     => $now,
            'note_rev'           => null,
        ]);
        $ubah = $this->db->affected_rows();

        if ($this->db->trans_status() === false || $ubah !== 1) {
            $this->db->trans_rollback();
            return [false, 'Incoming gagal disimpan (status ROS mungkin sudah berubah).'];
        }
        $this->db->trans_commit();
        return [true, 'Incoming berhasil. Kode incoming ' . $no_inc . '.'];
    }

    /** Penambahan stok per gudang (untuk tampilan hasil). */
    public function stok_per_gudang($id_data)
    {
        return $this->db->query("
            SELECT s.id_gudang, g.nama_gudang, COUNT(*) AS coil, SUM(s.weight) AS kg, SUM(s.weight * s.costbook) AS nilai
            FROM stock_material s
            LEFT JOIN ms_gudang g ON g.id_gudang = s.id_gudang
            WHERE s.id_incoming = ?
            GROUP BY s.id_gudang, g.nama_gudang
            ORDER BY s.id_gudang", [$id_data])->result_array();
    }
}
