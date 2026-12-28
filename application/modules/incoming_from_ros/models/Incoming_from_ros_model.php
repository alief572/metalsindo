<?php if (!defined('BASEPATH')) exit('No direct script access allowed');

/*
 * Incoming dari ROS (gudang) - Tahap 5 rencana ROS (2026-12-11).
 * Mengikuti mockup specs/ui-mockup/incoming_from_ros.html; data di tabel Metalsindo:
 *   tr_ros (status_incoming open/saved/submitted/closed, tgl_incoming, file_incoming, draft_*, submitted_*, note_rev)
 *   tr_ros_coil (id_gudang = gudang tujuan, status_qc = OK/NG)
 * Pengganti modul salinan HFG (tr_ros_header / tr_ros_material_coil / warehouse) yang tidak ada di metalsindo_live.
 */
class Incoming_from_ros_model extends BF_Model
{
    // Gudang tujuan coil import (ms_gudang): Raw Material dan Finish Good, sama dengan mockup (MAT / FG)
    public $gudang_ids = [1, 3];

    public function db_siap()
    {
        return $this->db->field_exists('tgl_incoming', 'tr_ros') && $this->db->table_exists('tr_ros_coil');
    }

    public function list_gudang()
    {
        return $this->db->select('id_gudang, nama_gudang')
            ->where_in('id_gudang', $this->gudang_ids)
            ->order_by('id_gudang', 'ASC')
            ->get('ms_gudang')->result_array();
    }

    public function get_ros($no_ros)
    {
        return $this->db->get_where('tr_ros', ['id' => $no_ros, 'sts' => 1])->row_array();
    }

    /** Customer aktif untuk pilihan Customer per pack (boleh kosong = stok umum). */
    public function list_customer()
    {
        return $this->db->select('id_customer, name_customer')
            ->where("IFNULL(activation, 'aktif') = 'aktif'", null, false)
            ->order_by('name_customer', 'ASC')
            ->get('master_customers')->result_array();
    }

    /** Coil ROS + nama material + gudang + customer + data hitung Sheet (tebal, lebar, panjang, density). */
    public function get_coils($no_ros)
    {
        $rows = $this->db->query("
            SELECT c.*, d.nm_barang AS nm_material, d.cost_book, g.nama_gudang, cu.name_customer,
                   p.width AS po_width, p.panjang AS po_panjang, m.thickness, m.id_bentuk, m.density
            FROM tr_ros_coil c
            LEFT JOIN tr_ros_detail d ON d.no_ros = c.no_ros AND d.id_po_detail = c.id_po_detail
            LEFT JOIN ms_gudang g ON g.id_gudang = c.id_gudang
            LEFT JOIN master_customers cu ON cu.id_customer = c.id_customer
            LEFT JOIN dt_trans_po p ON p.id = c.id_po_detail
            LEFT JOIN ms_inventory_category3 m ON m.id_category3 = c.id_material
            WHERE c.no_ros = ?
            ORDER BY c.pack_no, c.id", [$no_ros])->result_array();
        require_once APPPATH . 'modules/finalize_incoming/models/Finalize_incoming_model.php';
        foreach ($rows as $i => $c) {
            $rows[$i]['sheet'] = Finalize_incoming_model::sheet_hitung($c);
        }
        return $rows;
    }

    /** Ringkasan per pack (mockup summary()). */
    public function packs($coils)
    {
        $out = [];
        foreach ($coils as $c) {
            $k = $c['pack_no'] !== '' && $c['pack_no'] !== null ? $c['pack_no'] : '(tanpa pack)';
            if (!isset($out[$k])) {
                $out[$k] = ['pack' => $k, 'coils' => [], 'nw' => 0, 'gw' => 0, 'mats' => [], 'ng' => 0, 'gudang' => [], 'lot' => (string) $c['lot_no'], 'cust' => (string) $c['name_customer'], 'sheet' => 0];
            }
            $out[$k]['coils'][] = $c;
            $out[$k]['nw'] += (float) $c['net_weight'];
            $out[$k]['gw'] += (float) $c['gross_weight'];
            $out[$k]['mats'][$c['nm_material']] = 1;
            $out[$k]['ng'] += $c['status_qc'] === 'NG' ? 1 : 0;
            $out[$k]['gudang'][(string) $c['nama_gudang']] = 1;
            $out[$k]['sheet'] += (int) $c['qty_sheet'];
        }
        ksort($out);
        return array_values($out);
    }

    public function count_status()
    {
        $r = $this->db->query("
            SELECT SUM(IFNULL(status_incoming, 'open') = 'open') AS open_n,
                   SUM(status_incoming = 'saved') AS saved_n,
                   SUM(status_incoming = 'submitted') AS submitted_n,
                   SUM(status_incoming = 'closed') AS closed_n,
                   (SELECT IFNULL(SUM(c.net_weight), 0) FROM tr_ros_coil c JOIN tr_ros r2 ON r2.id = c.no_ros
                    WHERE r2.sts = 1 AND IFNULL(r2.status_incoming, 'open') IN ('open', 'saved')) AS kg_tunggu
            FROM tr_ros WHERE sts = 1")->row_array();
        return array_map(function ($v) {
            return (float) $v;
        }, $r ?: []);
    }

    /** Daftar ROS Closed untuk gudang. $tab: proses (open/saved) | submitted | closed */
    public function daftar($tab)
    {
        $where = [
            'proses'    => "IFNULL(a.status_incoming, 'open') IN ('open', 'saved', 'submitted')",
            'closed'    => "a.status_incoming = 'closed'",
        ][$tab] ?? "IFNULL(a.status_incoming, 'open') IN ('open', 'saved')";
        return $this->db->query("
            SELECT a.id, a.no_po, a.nm_supplier, a.closed_date, a.status_incoming, a.tgl_incoming, a.note_rev, a.submitted_date, a.tipe_po, a.no_incoming,
                   a.no_sj_supplier,
                   COUNT(c.id) AS jml_coil, IFNULL(SUM(c.net_weight), 0) AS nw, SUM(c.id_gudang IS NULL OR c.id_gudang = 0) AS tanpa_gudang
            FROM tr_ros a
            LEFT JOIN tr_ros_coil c ON c.no_ros = a.id
            WHERE a.sts = 1 AND $where
            GROUP BY a.id
            ORDER BY a.closed_date DESC")->result_array();
    }

    /**
     * Simpan isian gudang sebagai draft (status saved). $coil_in: [id_coil => [id_gudang, status_qc, lot_no, id_customer, qty_sheet, sheet_note]].
     * Submit (stok + jurnal + kode incoming) diproses controller sesudah draft tersimpan.
     * Hasil: [ok, msg]
     */
    public function simpan($ros, $tgl, $file, $coil_in, $user)
    {
        $coils = $this->get_coils($ros['id']);
        if (!$coils) {
            return [false, 'ROS ini belum punya data coil.'];
        }
        $gudang_ok = array_map('strval', $this->gudang_ids);
        $upd = [];
        foreach ($coils as $c) {
            $in = $coil_in[$c['id']] ?? null;
            $g  = $in ? (string) ($in['id_gudang'] ?? '') : '';
            $qc = $in && ($in['status_qc'] ?? '') === 'NG' ? 'NG' : 'OK';
            if (!in_array($g, $gudang_ok, true)) {
                return [false, 'Semua coil harus dipilih gudang tujuannya (coil ' . $c['coil_no'] . ' belum).'];
            }
            $qs = isset($in['qty_sheet']) && $in['qty_sheet'] !== '' && $in['qty_sheet'] !== null ? max(0, (int) round((float) $in['qty_sheet'])) : null;
            $upd[] = [
                'id'          => $c['id'],
                'id_gudang'   => (int) $g,
                'status_qc'   => $qc,
                'lot_no'      => mb_substr(trim((string) ($in['lot_no'] ?? '')), 0, 50) ?: null,
                'id_customer' => mb_substr(trim((string) ($in['id_customer'] ?? '')), 0, 30) ?: null,
                'qty_sheet'   => $c['sheet'] ? $qs : null,
                'sheet_note'  => $c['sheet'] ? (mb_substr(trim((string) ($in['sheet_note'] ?? '')), 0, 255) ?: null) : null,
            ];
            if ($c['sheet'] && array_key_exists('qty_sheet_do', (array) $in)) {
                $do = $in['qty_sheet_do'];
                $upd[count($upd) - 1]['qty_sheet_do'] = $do === '' || $do === null ? null : max(0, (int) round((float) $do));
            }
        }

        $now = date('Y-m-d H:i:s');
        $h = [
            'tgl_incoming'    => $tgl,
            'status_incoming' => 'saved',
            'draft_by'        => $user,
            'draft_date'      => $now,
        ];
        if ($file !== null) {
            $h['file_incoming'] = $file;
        }

        $this->db->trans_begin();
        foreach ($upd as $u) {
            $this->db->where('id', $u['id'])->update('tr_ros_coil', $u);
        }
        $this->db->where('id', $ros['id'])->where_in('status_incoming', ['open', 'saved'])->update('tr_ros', $h);
        $ubah = $this->db->affected_rows();
        if ($this->db->trans_status() === false || $ubah !== 1) {
            $this->db->trans_rollback();
            return [false, 'Gagal menyimpan (status incoming ROS mungkin sudah berubah).'];
        }
        $this->db->trans_commit();
        return [true, 'Draft incoming ROS ' . $ros['id'] . ' tersimpan. Stok dan jurnal belum terbentuk sampai Submit.'];
    }

    /** Matriks QR (0/1) dari pembuat QR bawaan TCPDF di assets/html2pdf. */
    public function qr_svg($teks, $ukuran = 110)
    {
        static $loaded = false;
        if (!$loaded) {
            require_once FCPATH . 'assets/html2pdf/html2pdf/_tcpdf_5.0.002/qrcode.php';
            $loaded = true;
        }
        $q = new QRcode((string) $teks, 'M');
        $a = $q->getBarcodeArray();
        $n = (int) $a['num_cols'];
        $pad = 2;
        $dim = $n + 2 * $pad;
        $path = '';
        foreach ($a['bcode'] as $y => $row) {
            foreach ($row as $x => $bit) {
                if ($bit) {
                    $path .= 'M' . ($x + $pad) . ' ' . ($y + $pad) . 'h1v1h-1z';
                }
            }
        }
        return '<svg xmlns="http://www.w3.org/2000/svg" width="' . $ukuran . '" height="' . $ukuran . '" viewBox="0 0 ' . $dim . ' ' . $dim . '" shape-rendering="crispEdges">'
            . '<rect width="100%" height="100%" fill="#fff"/><path d="' . $path . '" fill="#000"/></svg>';
    }
}
