<?php if (!defined('BASEPATH')) exit('No direct script access allowed');

/*
 * Model ROS (Receive of Shipment) untuk PO Material Import.
 * Tahap 2 rencana ROS (2026-12-11): tampilan dan cara input mengikuti mockup specs/ui-mockup/new_ros.html,
 * data di tabel Metalsindo (tr_ros, tr_ros_detail, tr_ros_custom_pib, tr_ros_coil).
 * sts: 0 = Draft, 1 = Closed (Close ROS di Tahap 3).
 */
class Ros_model extends BF_Model
{
    // F&C Estimation: kolom tr_ros => label (urutan sesuai mockup)
    public $fc_items = [
        'cost_bm'      => 'BM',
        'cost_bm_kite' => 'BM Kite',
        'cost_bmt'     => 'BMT',
        'cost_cukai'   => 'Excise Duty',
        'cost_ppn'     => 'PPN',
        'cost_ppnbm'   => 'PPnBM',
        'cost_pph'     => 'PPH Import',
    ];

    public function __construct()
    {
        parent::__construct();
    }

    /* ---------------------------------------------------------------- nomor */

    function generate_no_ros()
    {
        // Format lama dipertahankan: ROS-mm-yy + 6 digit, mis. ROS-12-26000001
        $prefix = 'ROS-' . date('m-y');
        $row = $this->db->query("SELECT MAX(id) AS max_id FROM tr_ros WHERE id LIKE " . $this->db->escape($prefix . '%'))->row();
        $urutan = $row && $row->max_id ? (int) substr($row->max_id, strlen($prefix)) : 0;
        return $prefix . sprintf('%06d', $urutan + 1);
    }

    /* --------------------------------------------------------------- master */

    /**
     * Supplier untuk ROS: punya PO Material Import ATAU Lokal yang Approved
     * (keputusan 11 Des 2026: PO Lokal juga lewat ROS, hanya upload packing list).
     * $keep: supplier ROS yang sedang diedit tetap ikut.
     */
    public function list_supplier_import($keep = '')
    {
        $this->db->select('s.id_suplier, s.name_suplier')
            ->from('master_supplier s')
            ->where('s.deleted', 0)
            ->group_start()
                ->where("s.id_suplier IN (SELECT id_suplier FROM tr_purchase_order WHERE status = '2' AND loi IN ('Import','Lokal'))", null, false);
        if ($keep !== '') {
            $this->db->or_where('s.id_suplier', $keep);
        }
        return $this->db->group_end()->order_by('s.name_suplier', 'ASC')->get()->result();
    }

    /** PO Lokal? ($po = baris tr_purchase_order atau tr_ros yang punya tipe_po). */
    public function is_lokal($row)
    {
        if (!$row) {
            return false;
        }
        if (isset($row['tipe_po']) && $row['tipe_po'] !== '') {
            return $row['tipe_po'] === 'Lokal';
        }
        if (isset($row['loi'])) {
            return $row['loi'] === 'Lokal';
        }
        $po = isset($row['no_po']) ? $this->get_po($row['no_po']) : null;
        return $po && $po['loi'] === 'Lokal';
    }

    /** Tarif forwarding Rp/Kg dari Master Forwarding Cost; 0 bila belum diisi. */
    public function fwd_rate($tipe = 'import')
    {
        if (!$this->db->table_exists('master_forwarding_cost')) {
            return 0;
        }
        $row = $this->db->select('value_cost')->get_where('master_forwarding_cost', ['tipe' => strtolower($tipe), 'is_delete' => '0'])->row();
        return $row ? (float) $row->value_cost : 0;
    }

    /** BM % material dari HS Code (baris BM pertama pada Origin pertama). */
    public function bm_persen($id_material)
    {
        if (!$this->db->table_exists('hscode') || !$this->db->field_exists('hscode', 'ms_inventory_category3')) {
            return ['bm' => 0, 'hs' => '', 'hs_desc' => '', 'sumber' => 'HS Code belum tersedia'];
        }
        $row = $this->db->query("
            SELECT h.id, h.local_code, h.description,
                (SELECT b.bm_value FROM hscode_origin o JOIN hscode_bm_origin b ON b.hscode_origin_id = o.id
                 WHERE o.hscode_id = h.id ORDER BY o.id, b.id LIMIT 1) AS bm,
                (SELECT CONCAT(o.origin_id, ' - ', b.bm_name) FROM hscode_origin o JOIN hscode_bm_origin b ON b.hscode_origin_id = o.id
                 WHERE o.hscode_id = h.id ORDER BY o.id, b.id LIMIT 1) AS sumber
            FROM ms_inventory_category3 m
            JOIN hscode h ON h.id = m.hscode AND h.status = '1'
            WHERE m.id_category3 = " . $this->db->escape($id_material) . "
            LIMIT 1")->row();
        if (!$row) {
            return ['bm' => 0, 'hs' => '', 'hs_desc' => '', 'sumber' => 'Material belum punya HS Code'];
        }
        return [
            'bm'      => $row->bm === null ? 0 : (float) $row->bm,
            'hs'      => $row->local_code,
            'hs_desc' => $row->description,
            'sumber'  => $row->bm === null ? 'HS Code tanpa BM With SKA' : $row->sumber,
        ];
    }

    /* ------------------------------------------------------------------ PO */

    /**
     * PO Material Import Approved milik supplier yang masih punya sisa Kg untuk di-ROS.
     * $keep_no_surat: PO milik ROS yang sedang diedit tetap ikut.
     */
    public function list_po_import($id_supplier, $keep_no_surat = '', $no_ros = '')
    {
        $pos = $this->db->select('no_po, no_surat, matauang, tanggal, loi')
            ->from('tr_purchase_order')
            ->where('id_suplier', $id_supplier)
            ->where_in('loi', ['Import', 'Lokal'])
            ->where('status', '2')
            ->order_by('no_surat', 'DESC')
            ->get()->result_array();

        $out = [];
        foreach ($pos as $po) {
            $sisa = 0;
            foreach ($this->po_materials($po['no_surat'], $no_ros) as $m) {
                $sisa += $m['sisa_kg'];
            }
            if ($sisa > 0.0001 || $po['no_surat'] === $keep_no_surat) {
                $po['sisa_kg'] = $sisa;
                $out[] = $po;
            }
        }
        return $out;
    }

    public function get_po($no_surat)
    {
        return $this->db->get_where('tr_purchase_order', ['no_surat' => $no_surat])->row_array();
    }

    /**
     * Material PO + Kg yang sudah dipakai ROS lain + sisa.
     * Item yang sudah Close PO (dt_trans_po.close_po = Y) tidak ditampilkan, kecuali sudah ada di ROS ini.
     */
    public function po_materials($no_surat, $no_ros = '')
    {
        $po = $this->get_po($no_surat);
        if (!$po) {
            return [];
        }
        $alias_col = $this->db->field_exists('nm_alias', 'ms_inventory_category3') ? 'c.nm_alias' : "''";

        $rows = $this->db->query("
            SELECT a.id, a.idmaterial, a.namamaterial, a.width, a.totalwidth, a.hargasatuan, a.close_po,
                   $alias_col AS nm_alias, c.nama AS nama_material, c.id_bentuk, c.total_weight AS berat_sheet,
                   IFNULL((SELECT SUM(d.qty_packing_list) FROM tr_ros_detail d
                           WHERE d.id_po_detail = a.id AND d.no_ros <> " . $this->db->escape((string) $no_ros) . "), 0) AS used_kg,
                   (SELECT COUNT(*) FROM tr_ros_detail d2
                    WHERE d2.id_po_detail = a.id AND d2.no_ros = " . $this->db->escape((string) $no_ros) . ") AS in_this_ros
            FROM dt_trans_po a
            LEFT JOIN ms_inventory_category3 c ON c.id_category3 = a.idmaterial
            WHERE a.no_po = " . $this->db->escape($po['no_po']) . "
            ORDER BY a.id ASC")->result_array();

        $out = [];
        foreach ($rows as $r) {
            if ($r['close_po'] === 'Y' && !(int) $r['in_this_ros']) {
                continue;
            }
            $po_kg = (float) $r['totalwidth'];
            $bm = $this->bm_persen($r['idmaterial']);
            $out[] = [
                'id_po_detail' => (string) $r['id'],
                'id_material'  => $r['idmaterial'],
                'nm_barang'    => $r['namamaterial'],
                'nm_alias'     => $r['nm_alias'] ?: '',
                'id_bentuk'    => (string) $r['id_bentuk'],
                'berat_sheet'  => (float) $r['berat_sheet'],
                'width'        => (float) $r['width'],
                'po_kg'        => $po_kg,
                'used_kg'      => (float) $r['used_kg'],
                'sisa_kg'      => max(0, $po_kg - (float) $r['used_kg']),
                'price_unit'   => (float) $r['hargasatuan'],
                'bm_persen'    => $bm['bm'],
                'hs'           => $bm['hs'],
                'hs_desc'      => $bm['hs_desc'],
                'bm_sumber'    => $bm['sumber'],
            ];
        }
        return $out;
    }

    /**
     * Status DP PO. Term Uang Muka = tr_top_po group_top 76 (boleh lebih dari satu baris, keputusan 15 Des 2026).
     * DP harus LUNAS: setiap termin DP punya invoice DP berstatus paid (status paid baru diberikan
     * setelah seluruh cicilan dibayar, lihat purchase_order_payment). Nilai = jumlah semua termin;
     * kurs = rata-rata tertimbang kurs invoice DP (untuk jurnal ROS / selisih kurs).
     */
    public function dp_status($no_surat)
    {
        $po = $this->get_po($no_surat);
        $res = ['ada_dp' => false, 'persen' => 0, 'nilai' => 0, 'dibayar' => true, 'invoice' => '', 'kurs' => 0, 'belum' => []];
        if (!$po) {
            return $res;
        }
        $tops = $this->db->order_by('id', 'asc')->get_where('tr_top_po', ['no_po' => $po['no_po'], 'group_top' => '76'])->result_array();
        if (!$tops) {
            return $res;
        }
        $res['ada_dp'] = true;
        $inv_ids = [];
        $kurs_x_nilai = 0;
        foreach ($tops as $i => $top) {
            $res['persen'] += (float) $top['progress'];
            $res['nilai']  += (float) $top['nilai'];
            $inv = $this->db->select('id, status, kurs')
                ->from('tr_invoice_po')
                ->where('id_top', $top['id'])
                ->where('tipe', 'DP')
                ->where('status', 'paid')
                ->get()->row_array();
            if (!$inv) {
                $res['dibayar'] = false;
                $res['belum'][] = 'DP ' . ($i + 1) . ' (' . number_format((float) $top['progress'], 2) . '%)';
                continue;
            }
            $inv_ids[] = $inv['id'];
            $kurs_x_nilai += (float) $inv['kurs'] * (float) $top['nilai'];
        }
        $res['invoice'] = implode(', ', $inv_ids);
        $res['kurs']    = $res['nilai'] > 0 ? $kurs_x_nilai / $res['nilai'] : 0;
        return $res;
    }

    /**
     * Hitung ulang ROS dari data tersimpan memakai master terbaru (BM % HS Code, tarif forwarding, harga PO),
     * dipakai saat Close ROS. Hasil = hitung() + ros, others, err (daftar masalah).
     */
    public function hitung_ros($no_ros)
    {
        $ros = $this->get_ros($no_ros);
        if (!$ros) {
            return null;
        }
        $po_mats = [];
        foreach ($this->po_materials($ros['no_po'], $no_ros) as $m) {
            $po_mats[$m['id_po_detail']] = $m;
        }
        $err  = [];
        $mats = [];
        foreach ($this->get_details($no_ros) as $d) {
            $m = $po_mats[(string) $d['id_po_detail']] ?? null;
            if (!$m) {
                $err[] = 'Detail PO ' . $d['nm_barang'] . ' tidak ditemukan lagi di PO ' . $ros['no_po'] . '.';
                continue;
            }
            $m['kg']    = (float) $d['qty_packing_list'];
            $m['ls_yn'] = ($d['ls_yn'] ?? 'N') === 'Y' ? 'Y' : 'N';
            if ($m['kg'] > $m['sisa_kg'] + 0.01) {
                $err[] = 'Kg ' . ($m['nm_alias'] ?: $m['nm_barang']) . ' (' . number_format($m['kg'], 2) . ') melebihi sisa PO (' . number_format($m['sisa_kg'], 2) . ' Kg).';
            }
            $mats[] = $m;
        }
        $others = [];
        foreach ($this->get_others($no_ros) as $o) {
            $others[] = ['nilai' => (float) $o['nilai_cost']];
        }
        $fc = [];
        foreach (array_keys($this->fc_items) as $k) {
            $fc[$k] = (float) ($ros[$k] ?? 0);
        }
        if ($this->is_lokal($ros)) {
            // Lokal: harga PO sudah Rupiah; tanpa BM, LS, Insurance, Others, Forwarding (JV002 tidak punya akun biaya).
            foreach ($mats as $i => $m) {
                $mats[$i]['bm_persen'] = 0;
                $mats[$i]['ls_yn'] = 'N';
            }
            $hasil = $this->hitung(['kurs_pib' => 1, 'cost_ls' => 0, 'ppn_ls' => 0, 'pph_ls' => 0, 'cost_insurance' => 0, 'fwd_rate' => 0, 'fc' => []], $mats, []);
        } else {
            $hasil = $this->hitung([
                'kurs_pib'       => (float) $ros['kurs_pib'],
                'cost_ls'        => (float) $ros['cost_ls'],
                'ppn_ls'         => (float) $ros['ppn_ls'],
                'pph_ls'         => (float) $ros['pph_ls'],
                'cost_insurance' => (float) $ros['cost_insurance'],
                'fwd_rate'       => $this->fwd_rate('import'),
                'fc'             => $fc,
            ], $mats, $others);
        }
        $hasil['ros'] = $ros;
        $hasil['err'] = $err;
        return $hasil;
    }

    /** Simpan angka hasil hitung_ros() ke tr_ros_detail dan tr_ros (dipanggil di dalam transaksi). */
    public function simpan_hasil($no_ros, $hasil)
    {
        foreach ($hasil['mats'] as $m) {
            $this->db->where(['no_ros' => $no_ros, 'id_po_detail' => $m['id_po_detail']])->update('tr_ros_detail', [
                'price_unit'        => $m['price_unit'],
                'bm_persen'         => $m['bm_persen'],
                'total_usd'         => $m['total_usd'],
                'total_rp'          => $m['total_rp'],
                'nilai_bm'          => $m['nilai_bm'],
                'prorate_ls'        => $m['prorate_ls'],
                'nilai_freight'     => $m['nilai_freight'],
                'prorate_insurance' => $m['prorate_insurance'],
                'prorate_other'     => $m['prorate_other'],
                'total_inventory'   => $m['total_inventory'],
                'cost_book'         => $m['cost_book'],
            ]);
        }
        $this->db->where('id', $no_ros)->update('tr_ros', [
            'nilai_po_usd'    => $hasil['tot']['usd'],
            'nilai_pib_rp'    => $hasil['tot']['rp'],
            'freight_cost'    => $hasil['tot']['fwd'],
            'total_inventory' => $hasil['tot']['inv'],
        ]);
    }

    /* ------------------------------------------------------------- hitung */

    /**
     * Perhitungan nilai inventory (sama dengan calc() di mockup assets/ros.js):
     *  total_usd = Kg x harga; total_rp = total_usd x kurs; BM = total_rp x BM%;
     *  LS total = LS + PPN LS - PPH LS, diprorata per Kg hanya ke material LS = Y;
     *  Forwarding = tarif x Kg; Insurance dan Other diprorata per Kg ke semua material;
     *  Total Inventory = total_rp + BM + LS + Forwarding + Insurance + Other; Cost Book = Total Inventory / Kg.
     * $h: kurs_pib, cost_ls, ppn_ls, pph_ls, cost_insurance, fwd_rate, fc (array 7 item)
     * $mats: [kg, price_unit, bm_persen, ls_yn, ...]; $others: [nilai, ...]
     */
    public function hitung($h, $mats, $others)
    {
        $kurs   = (float) $h['kurs_pib'];
        $kg_tot = 0;
        $kg_ls  = 0;
        foreach ($mats as $m) {
            $kg_tot += (float) $m['kg'];
            if (($m['ls_yn'] ?? 'N') === 'Y') {
                $kg_ls += (float) $m['kg'];
            }
        }
        $ls_tot = (float) $h['cost_ls'] + (float) $h['ppn_ls'] - (float) $h['pph_ls'];
        $ins    = (float) $h['cost_insurance'];
        $oth    = 0;
        foreach ($others as $o) {
            $oth += (float) $o['nilai'];
        }
        $fwd_rate = (float) $h['fwd_rate'];

        $tot = ['kg' => 0, 'usd' => 0, 'rp' => 0, 'bm' => 0, 'ls' => 0, 'fwd' => 0, 'ins' => 0, 'oth' => 0, 'inv' => 0];
        foreach ($mats as $i => $m) {
            $kg  = (float) $m['kg'];
            $usd = $kg * (float) $m['price_unit'];
            $rp  = $usd * $kurs;
            $bm  = $rp * (float) $m['bm_persen'] / 100;
            $pls = ($kg_ls > 0 && ($m['ls_yn'] ?? 'N') === 'Y') ? $ls_tot * $kg / $kg_ls : 0;
            $fwd = $fwd_rate * $kg;
            $pin = $kg_tot > 0 ? $ins * $kg / $kg_tot : 0;
            $pot = $kg_tot > 0 ? $oth * $kg / $kg_tot : 0;
            $inv = $rp + $bm + $pls + $fwd + $pin + $pot;

            $mats[$i]['total_usd']         = $usd;
            $mats[$i]['total_rp']          = $rp;
            $mats[$i]['nilai_bm']          = $bm;
            $mats[$i]['prorate_ls']        = $pls;
            $mats[$i]['nilai_freight']     = $fwd;
            $mats[$i]['prorate_insurance'] = $pin;
            $mats[$i]['prorate_other']     = $pot;
            $mats[$i]['total_inventory']   = $inv;
            $mats[$i]['cost_book']         = $kg > 0 ? $inv / $kg : 0;

            $tot['kg']  += $kg;
            $tot['usd'] += $usd;
            $tot['rp']  += $rp;
            $tot['bm']  += $bm;
            $tot['ls']  += $pls;
            $tot['fwd'] += $fwd;
            $tot['ins'] += $pin;
            $tot['oth'] += $pot;
            $tot['inv'] += $inv;
        }

        $fc = 0;
        foreach (array_keys($this->fc_items) as $k) {
            $fc += (float) ($h['fc'][$k] ?? 0);
        }

        return ['mats' => $mats, 'tot' => $tot, 'ls_tot' => $ls_tot, 'oth' => $oth, 'fc' => $fc];
    }

    /* -------------------------------------------------------------- baca */

    public function get_ros($id)
    {
        return $this->db->get_where('tr_ros', ['id' => $id])->row_array();
    }

    public function get_details($id)
    {
        return $this->db->order_by('id', 'ASC')->get_where('tr_ros_detail', ['no_ros' => $id])->result_array();
    }

    public function get_others($id)
    {
        return $this->db->order_by('id', 'ASC')->get_where('tr_ros_custom_pib', ['no_ros' => $id])->result_array();
    }

    public function get_coils($id)
    {
        if (!$this->db->table_exists('tr_ros_coil')) {
            return [];
        }
        return $this->db->order_by('id', 'ASC')->get_where('tr_ros_coil', ['no_ros' => $id])->result_array();
    }

    /* --------------------------------------------------------- DataTables */

    public function data_side_ros()
    {
        $ENABLE_MANAGE = has_permission('ROS.Manage');
        $ENABLE_VIEW   = has_permission('ROS.View');
        $ENABLE_DELETE = has_permission('ROS.Delete');

        $req    = $_REQUEST;
        $sts    = (isset($req['sts']) && $req['sts'] === '1') ? '1' : '0';
        $search = $this->db->escape_like_str(isset($req['search']['value']) ? $req['search']['value'] : '');
        $start  = isset($req['start']) ? (int) $req['start'] : 0;
        $length = isset($req['length']) ? (int) $req['length'] : 10;
        if ($length < 1) {
            $length = 10;
        }
        $has_coil = $this->db->table_exists('tr_ros_coil');
        $coil_sql = $has_coil ? "(SELECT COUNT(*) FROM tr_ros_coil c WHERE c.no_ros = a.id)" : "0";
        $pib_sql  = $this->db->field_exists('nilai_pib_rp', 'tr_ros') ? "a.nilai_pib_rp" : "0";

        $where = "a.sts = '$sts' AND (a.id LIKE '%$search%' OR a.no_po LIKE '%$search%' OR a.nm_supplier LIKE '%$search%' OR a.no_pengajuan_pib LIKE '%$search%')";
        $total    = $this->db->query("SELECT COUNT(*) n FROM tr_ros a WHERE a.sts = '$sts'")->row()->n;
        $filtered = $this->db->query("SELECT COUNT(*) n FROM tr_ros a WHERE $where")->row()->n;

        $rows = $this->db->query("
            SELECT a.*, $coil_sql AS jml_coil,
                   IFNULL($pib_sql, 0) AS nilai_pib
            FROM tr_ros a
            WHERE $where
            ORDER BY a.created_date DESC
            LIMIT $start, $length")->result_array();

        $data = [];
        $no = $start;
        foreach ($rows as $r) {
            $no++;
            $btn = '';
            if ($ENABLE_VIEW) {
                $btn .= '<a href="' . base_url('ros/view/' . $r['id']) . '" class="btn btn-sm btn-primary" title="View"><i class="fa fa-eye"></i></a> ';
            }
            if ($sts === '0' && $ENABLE_MANAGE) {
                $btn .= '<a href="' . base_url('ros/edit/' . $r['id']) . '" class="btn btn-sm btn-success" title="Edit"><i class="fa fa-pencil"></i></a> ';
            }
            if ($sts === '0' && $ENABLE_DELETE) {
                $btn .= '<a href="javascript:void(0)" class="btn btn-sm btn-danger del_ros" data-no_ros="' . $r['id'] . '" title="Delete"><i class="fa fa-trash"></i></a>';
            }

            if ($sts === '0') {
                $status = '<span class="label label-warning">Draft</span>';
            } else {
                $map_inc = ['open' => 'Open', 'saved' => 'Saved (Draft)', 'submitted' => 'Submitted', 'closed' => 'Closed'];
                $status = '<span class="label label-success">Closed</span>'
                    . '<br><small>Incoming: ' . ($map_inc[$r['status_incoming'] ?? ''] ?? '-') . '</small>'
                    . ($lok ? '' : '<br><small>Payment: ' . (($r['status_payment'] ?? '') === 'close' ? 'Close' : (($r['status_payment'] ?? '') === 'proses_payment' ? 'Proses Payment' : '-')) . '</small>');
            }

            $lok = (($r['tipe_po'] ?? '') === 'Lokal');
            $data[] = [
                '<div class="text-center">' . $no . '</div>',
                '<b style="white-space:nowrap">' . htmlspecialchars($r['id']) . '</b>'
                    . '<br>' . ($lok ? '<span class="label label-default">Lokal</span>' : '<span class="label label-primary">Import</span>'),
                '<span style="white-space:nowrap">' . htmlspecialchars($r['no_po']) . '</span>',
                htmlspecialchars((string) $r['nm_supplier']),
                htmlspecialchars((string) $r['no_pengajuan_pib']),
                '<div class="text-right">' . number_format((int) $r['jml_coil']) . '</div>',
                '<div class="text-right">' . number_format((float) $r['nilai_pib'], 0) . '</div>',
                '<div class="text-center">' . $status . '</div>',
                '<div class="text-center" style="white-space:nowrap">' . $btn . '</div>',
            ];
        }

        echo json_encode([
            'draw'            => isset($req['draw']) ? intval($req['draw']) : 0,
            'recordsTotal'    => intval($total),
            'recordsFiltered' => intval($filtered),
            'data'            => $data,
        ]);
    }

    /* ======================================================= Pembayaran PIB (Tahap 4) */

    // Item F&C -> parameter template BUK004 "Pembayaran PIB Pembelian import"
    // (p1 Prepaid VAT, p2 Prepaid Tax Art. 22 Import, p3 Accrued Tax Import Duty)
    private $fc_param = [
        'cost_bm' => 3, 'cost_bm_kite' => 3, 'cost_bmt' => 3, 'cost_cukai' => 3, 'cost_ppnbm' => 3,
        'cost_ppn' => 1, 'cost_pph' => 2,
    ];

    /** No. perkiraan dari Master Jurnal (acc_master_oto_jurnal_detail). */
    public function coa_tpl($kode, $param)
    {
        $row = $this->db->select('no_perkiraan')
            ->get_where('acc_master_oto_jurnal_detail', ['kode_master_jurnal' => $kode, 'parameter_no' => (string) $param])->row();
        return $row ? $row->no_perkiraan : '';
    }

    /**
     * Komponen pembayaran PIB satu ROS (mengikuti genPayments di mockup):
     * BM / pajak impor (total F&C), LS (LS + PPN - PPH), Insurance, dan tiap Other Cost.
     * no_doc = nomor ROS + '/' + kode; dipakai sebagai tr_expense.no_doc (exp_pib = 1).
     * LS, Insurance, Other memakai akun JV006 p1 (Inventory In Transit) SEMENTARA: akun final menyusul dari user.
     */
    public function komponen_bayar($ros)
    {
        if ($this->is_lokal($ros)) {
            return []; // Lokal: tidak ada biaya PIB yang dibayar lewat ROS
        }
        $coa_transit = $this->coa_tpl('JV006', 1);
        $out = [];

        $det = [];
        foreach ($this->fc_items as $k => $label) {
            $nilai = round((float) ($ros[$k] ?? 0));
            if ($nilai > 0) {
                $det[] = ['deskripsi' => $label, 'nilai' => $nilai, 'coa' => $this->coa_tpl('BUK004', $this->fc_param[$k])];
            }
        }
        if ($det) {
            $out[] = ['kode' => 'BM', 'jenis' => 'BM / Pajak Impor', 'ket' => 'Pembayaran BM dan Pajak Impor (F&C)', 'detail' => $det];
        }

        $ls = round((float) ($ros['cost_ls'] ?? 0) + (float) ($ros['ppn_ls'] ?? 0) - (float) ($ros['pph_ls'] ?? 0));
        if ($ls > 0) {
            $out[] = ['kode' => 'LS', 'jenis' => 'LS', 'ket' => 'Pembayaran LS (Surveyor)' . ($ros['no_invoice_ls'] ? ' Inv. ' . $ros['no_invoice_ls'] : ''),
                'detail' => [['deskripsi' => 'LS Cost + PPN - PPH', 'nilai' => $ls, 'coa' => $coa_transit]]];
        }
        $ins = round((float) ($ros['cost_insurance'] ?? 0));
        if ($ins > 0) {
            $out[] = ['kode' => 'INS', 'jenis' => 'Insurance', 'ket' => 'Pembayaran Insurance' . ($ros['no_insurance'] ? ' No. ' . $ros['no_insurance'] : ''),
                'detail' => [['deskripsi' => 'Insurance', 'nilai' => $ins, 'coa' => $coa_transit]]];
        }
        foreach ($this->get_others($ros['id']) as $o) {
            $nilai = round((float) $o['nilai_cost']);
            if ($nilai > 0) {
                $ket = $o['nm_item_pembiayaan'] ?: 'Other Cost';
                $out[] = ['kode' => 'OTH-' . $o['id'], 'jenis' => 'Other', 'ket' => $ket . (($o['no_ref'] ?? '') ? ' Ref. ' . $o['no_ref'] : ''),
                    'detail' => [['deskripsi' => $ket, 'nilai' => $nilai, 'coa' => $coa_transit]]];
            }
        }
        foreach ($out as $i => $c) {
            $out[$i]['no_doc']  = $ros['id'] . '/' . $c['kode'];
            $out[$i]['nominal'] = array_sum(array_column($c['detail'], 'nilai'));
        }
        return $out;
    }

    /**
     * Status satu pengajuan PIB dari Request Payment:
     * belum (belum diajukan), menunggu (ada di Request Payment, belum di-request), proses (menunggu Checker / Management / Payment),
     * ditolak, lunas (semua baris tr_expense_detail status 2 = sudah dibayar).
     */
    public function status_bayar($no_doc)
    {
        $exp = $this->db->get_where('tr_expense', ['no_doc' => $no_doc, 'exp_pib' => '1'])->row_array();
        if (!$exp) {
            return ['status' => 'belum', 'label' => 'Belum Diajukan', 'exp' => null];
        }
        $n_all  = $this->db->where('no_doc', $no_doc)->count_all_results('tr_expense_detail');
        $n_paid = $this->db->where(['no_doc' => $no_doc, 'status' => 2])->count_all_results('tr_expense_detail');
        if ($n_all > 0 && $n_all === $n_paid) {
            return ['status' => 'lunas', 'label' => 'Lunas', 'exp' => $exp];
        }
        if ((int) $exp['sts_reject'] === 1 || (int) $exp['sts_reject_manage'] === 1) {
            return ['status' => 'ditolak', 'label' => 'Ditolak' . ($exp['reject_reason'] ? ': ' . $exp['reject_reason'] : ''), 'exp' => $exp];
        }
        if ((int) $exp['status'] === 1) {
            return ['status' => 'menunggu', 'label' => 'Menunggu Request Payment', 'exp' => $exp];
        }
        return ['status' => 'proses', 'label' => 'Proses Approval / Payment', 'exp' => $exp];
    }

    /** Komponen + status untuk satu ROS Closed; sekaligus menyesuaikan tr_ros.status_payment. */
    public function pembayaran_ros($ros)
    {
        $rows = [];
        $lunas = 0;
        foreach ($this->komponen_bayar($ros) as $c) {
            $s = $this->status_bayar($c['no_doc']);
            $c['status'] = $s['status'];
            $c['label']  = $s['label'];
            $c['exp']    = $s['exp'];
            if ($s['status'] === 'lunas') {
                $lunas++;
            }
            $rows[] = $c;
        }
        if ((int) $ros['sts'] === 1) {
            $baru = ($rows && $lunas === count($rows)) || !$rows ? 'close' : 'proses_payment';
            if (($ros['status_payment'] ?? '') !== $baru) {
                $this->db->update('tr_ros', ['status_payment' => $baru], ['id' => $ros['id']]);
            }
        }
        return $rows;
    }

    /** Semua baris pembayaran PIB dari ROS Closed (tab Payment Process). */
    public function daftar_pembayaran()
    {
        $out = [];
        $list = $this->db->order_by('closed_date', 'DESC')->get_where('tr_ros', ['sts' => 1])->result_array();
        foreach ($list as $ros) {
            foreach ($this->pembayaran_ros($ros) as $c) {
                $c['ros'] = $ros;
                $out[] = $c;
            }
        }
        $urut = ['belum' => 0, 'ditolak' => 1, 'menunggu' => 2, 'proses' => 3, 'lunas' => 4];
        usort($out, function ($a, $b) use ($urut) {
            return $urut[$a['status']] <=> $urut[$b['status']];
        });
        return $out;
    }

    public function count_by_sts()
    {
        $r = $this->db->query("SELECT SUM(sts = 0) draft, SUM(sts = 1) closed FROM tr_ros")->row();
        return ['draft' => (int) ($r->draft ?? 0), 'closed' => (int) ($r->closed ?? 0)];
    }
}
