<?php
if (!defined('BASEPATH')) exit('No direct script access allowed');
// v2 - raw SQL queries - opcache bust
/**
 * Purchase Order Payment — Receive Invoice terpadu
 *
 * Menggabungkan:
 *  - purchase_order_payment lama (DP/Progress/Incoming Non Material)
 *  - receive_invoice_ap (Incoming Material dari tr_incoming)
 *
 * Data lama di tr_receive_invoice_ap_header dibiarkan, tidak disentuh.
 * Request Payment baru memakai tipe='po', muncul di panel
 * "Pembayaran Invoice PO" di request_payment/list_approve_checker.
 */
class Purchase_order_payment extends Admin_Controller
{
    protected $viewPermission   = 'Receive_Invoice_Non_Material.View';
    protected $addPermission    = 'Receive_Invoice_Non_Material.Add';
    protected $managePermission = 'Receive_Invoice_Non_Material.Manage';
    protected $deletePermission = 'Receive_Invoice_Non_Material.Delete';

    protected $gl;

    public function __construct()
    {
        parent::__construct();
        $this->load->library(['upload', 'Image_lib']);
        $this->load->model([
            'Purchase_order_payment/Purchase_order_payment_model',
            'Purchase_order_payment/Pr_model',
            'Purchase_order_payment/Jurnal_model',
        ]);
        $this->template->title('Receive Invoice');
        $this->template->page_icon('fa fa-file-text-o');
        date_default_timezone_set('Asia/Bangkok');
        $this->gl = $this->db; // tabel accounting sekarang acc_* di database default
    }

    // ─────────────────────────────────────────────────────────
    // INDEX — halaman utama (4 panel radio)
    // ─────────────────────────────────────────────────────────

    public function index()
    {
        $this->auth->restrict($this->viewPermission);
        $this->template->title('Receive Invoice');
        $this->template->render('index_incoming');
    }

    // ─────────────────────────────────────────────────────────
    // AJAX: render panel berdasarkan radio (checkbx)
    // ─────────────────────────────────────────────────────────

    public function checkbx()
    {
        // Pastikan tidak ada browser cache untuk AJAX ini
        $this->output->set_header('Cache-Control: no-store, no-cache, must-revalidate, max-age=0');
        $this->output->set_header('Pragma: no-cache');

        $val = $this->input->post('checkbx');

        $list_supplier = $this->db->get('master_supplier')->result();
        $this->template->set('list_supplier', $list_supplier);

        switch ($val) {
            case 'dp':
                $list = $this->Purchase_order_payment_model->get_dp_list();
                $this->template->set('list_po', $list);
                $this->template->render('list_dp');
                break;

            case 'pro':
                $list = $this->Purchase_order_payment_model->get_progress_list();
                $this->template->set('list_po', $list);
                $this->template->render('list_pro');
                break;

            case 'inc':
                // Incoming belum di-invoice: gabungan Material + Non Material
                $list_mat = $this->Purchase_order_payment_model->get_incoming_material_pending();
                $list_nm  = $this->Purchase_order_payment_model->get_incoming_nm_pending();
                $this->template->set('list_inc_mat', $list_mat);
                $this->template->set('list_inc_nm',  $list_nm);
                $this->template->render('list_inc');
                break;

            case 'all':
                $this->template->render('list_invoice');
                break;

            default:
                $list = $this->Purchase_order_payment_model->get_dp_list();
                $this->template->set('list_po', $list);
                $this->template->render('list_dp');
        }
    }

    // ─────────────────────────────────────────────────────────
    // AJAX: filter supplier pada panel DP / Progress
    // ─────────────────────────────────────────────────────────

    public function search_dp()
    {
        $this->auth->restrict($this->viewPermission);
        $draw        = (int) $this->input->post('draw');
        $kode_supp   = $this->input->post('kode_supplier');

        $list = $this->Purchase_order_payment_model->get_dp_list($kode_supp);

        $data = [];
        $no   = 1;
        foreach ($list as $item) {
            $status_label = $this->_invoice_status_label($item['id_invoice'], $item['status_invoice']);
            $no_pi        = $item['id_invoice'] ?: '-';
            $no_inv       = $item['no_invoice_lama'] ?: '-';
            $no_pay       = $item['no_payment'] ?: '-';

            $ket = $item['persen_top'] . '% - ' . ($item['ket_top'] ?: 'DP');
            $ket .= ' (' . number_format($item['nilai_top'], 0, ',', '.') . ')';

            $action = '';
            if (!$item['id_invoice']) {
                // belum di-invoice
                $action .= '<button type="button" class="btn btn-sm btn-success req_app"
                    data-no_po="' . $item['no_surat'] . '"
                    data-id_top="' . $item['id_top'] . '"
                    data-tipe="dp"
                    data-src="' . $item['src'] . '"
                    data-nm_supplier="' . htmlspecialchars($item['nm_supplier']) . '"
                    data-persen_top="' . $item['persen_top'] . '"
                    data-nilai_top="' . $item['nilai_top'] . '"
                    data-matauang="' . $item['matauang'] . '"
                    data-nominal_kurs="' . $item['nominal_kurs'] . '">
                    <i class="fa fa-file-text"></i> Receive Invoice</button>';
            } else {
                $action .= '<button type="button" class="btn btn-sm btn-warning view_invoice"
                    data-id="' . $item['id_invoice'] . '">
                    <i class="fa fa-eye"></i></button> ';
                if (in_array($item['status_invoice'], ['open', 'partial', 'rejected'], true)) {
                    $action .= '<button type="button" class="btn btn-sm btn-success ajukan_invoice" data-id="' . $item['id_invoice'] . '" title="Ajukan Pembayaran (boleh sebagian)">
                        <i class="fa fa-money"></i> Ajukan</button> ';
                }
                if (in_array($item['status_invoice'], ['waiting_checker', 'draft', 'rejected', 'open'])) {
                    $action .= '<button type="button" class="btn btn-sm btn-primary edit_invoice"
                        data-id="' . $item['id_invoice'] . '">
                        <i class="fa fa-pencil"></i></button> ';
                    if ($item['status_invoice'] !== 'rejected') {
                        $action .= '<button type="button" class="btn btn-sm btn-danger del_invoice"
                            data-id="' . $item['id_invoice'] . '">
                            <i class="fa fa-trash"></i></button>';
                    }
                }
            }

            $data[] = [
                'no'                  => $no++,
                'no_po'               => $item['no_surat'],
                'no_purchase_invoice' => $no_pi,
                'no_invoice'          => $no_inv,
                'no_payment'          => $no_pay,
                'nm_supplier'         => $item['nm_supplier'],
                'tanggal'             => date('d-m-Y', strtotime($item['tanggal'])),
                'keterangan'          => $ket,
                'status'              => $status_label,
                'action'              => $action,
            ];
        }

        $this->_dt_out($draw, $data);
    }

    /**
     * Keluaran DataTables serverSide untuk daftar yang dimuat penuh: terapkan kotak pencarian
     * (cari di semua kolom teks, mis. nomor PO) dan halaman (start/length), lalu nomor ulang.
     */
    private function _dt_out($draw, array $data)
    {
        $total = count($data);
        $q     = trim((string) ($this->input->post('search')['value'] ?? ''));
        if ($q !== '') {
            $data = array_values(array_filter($data, function ($row) use ($q) {
                foreach ($row as $k => $v) {
                    if ($k === 'action' || $k === 'no') {
                        continue;
                    }
                    if (stripos(strip_tags((string) $v), $q) !== false) {
                        return true;
                    }
                }
                return false;
            }));
        }
        $filtered = count($data);
        $start    = max(0, (int) $this->input->post('start'));
        $length   = (int) $this->input->post('length');
        if ($length > 0) {
            $data = array_slice($data, $start, $length);
        }
        $no = $start + 1;
        foreach ($data as &$row) {
            $row['no'] = $no++;
        }
        unset($row);
        echo json_encode([
            'draw'            => $draw,
            'recordsTotal'    => $total,
            'recordsFiltered' => $filtered,
            'data'            => $data,
        ]);
    }

    public function search_progress()
    {
        $this->auth->restrict($this->viewPermission);
        $draw      = (int) $this->input->post('draw');
        $kode_supp = $this->input->post('kode_supplier');

        $list = $this->Purchase_order_payment_model->get_progress_list($kode_supp);

        $data = [];
        $no   = 1;
        foreach ($list as $item) {
            $status_label = $this->_invoice_status_label($item['id_invoice'], $item['status_invoice']);
            $no_pi        = $item['id_invoice'] ?: '-';
            $no_inv       = $item['no_invoice_lama'] ?: '-';
            $no_pay       = $item['no_payment'] ?: '-';

            $ket = $item['persen_top'] . '% - ' . ($item['ket_top'] ?: 'Progress');
            $ket .= ' (' . number_format($item['nilai_top'], 0, ',', '.') . ')';

            $action = '';
            if (!$item['id_invoice']) {
                $action .= '<button type="button" class="btn btn-sm btn-success req_app"
                    data-no_po="' . $item['no_surat'] . '"
                    data-id_top="' . $item['id_top'] . '"
                    data-tipe="pro"
                    data-nm_supplier="' . htmlspecialchars($item['nm_supplier']) . '"
                    data-persen_top="' . $item['persen_top'] . '"
                    data-nilai_top="' . $item['nilai_top'] . '"
                    data-matauang="' . $item['matauang'] . '"
                    data-nominal_kurs="' . $item['nominal_kurs'] . '">
                    <i class="fa fa-file-text"></i> Receive Invoice</button>';
            } else {
                $action .= '<button type="button" class="btn btn-sm btn-warning view_invoice"
                    data-id="' . $item['id_invoice'] . '">
                    <i class="fa fa-eye"></i></button> ';
                if (in_array($item['status_invoice'], ['open', 'partial', 'rejected'], true)) {
                    $action .= '<button type="button" class="btn btn-sm btn-success ajukan_invoice" data-id="' . $item['id_invoice'] . '" title="Ajukan Pembayaran (boleh sebagian)">
                        <i class="fa fa-money"></i> Ajukan</button> ';
                }
                if (in_array($item['status_invoice'], ['waiting_checker', 'draft', 'rejected', 'open'])) {
                    $action .= '<button type="button" class="btn btn-sm btn-primary edit_invoice"
                        data-id="' . $item['id_invoice'] . '">
                        <i class="fa fa-pencil"></i></button> ';
                    if ($item['status_invoice'] !== 'rejected') {
                        $action .= '<button type="button" class="btn btn-sm btn-danger del_invoice"
                            data-id="' . $item['id_invoice'] . '">
                            <i class="fa fa-trash"></i></button>';
                    }
                }
            }

            $data[] = [
                'no'                  => $no++,
                'no_po'               => $item['no_surat'],
                'no_purchase_invoice' => $no_pi,
                'no_invoice'          => $no_inv,
                'no_payment'          => $no_pay,
                'nm_supplier'         => $item['nm_supplier'],
                'tanggal'             => date('d-m-Y', strtotime($item['tanggal'])),
                'keterangan'          => $ket,
                'status'              => $status_label,
                'action'              => $action,
            ];
        }

        $this->_dt_out($draw, $data);
    }

    // ─────────────────────────────────────────────────────────
    // AJAX: DataTable server-side untuk Daftar Invoice
    // ─────────────────────────────────────────────────────────

    public function get_invoice_list()
    {
        $this->auth->restrict($this->viewPermission);
        $draw   = (int) $this->input->post('draw');
        $start  = (int) $this->input->post('start');
        $length = (int) $this->input->post('length');
        $search = $this->input->post('search');
        $term   = is_array($search) ? trim($search['value']) : '';
        $tipe   = $this->input->post('filter_tipe') ?: '';
        $status = $this->input->post('filter_status') ?: '';

        $result = $this->Purchase_order_payment_model->get_invoice_list($tipe, $status, $start, $length, $term);

        $data = [];
        $no   = $start + 1;
        foreach ($result['rows'] as $item) {
            $status_label = $this->_invoice_status_label($item['id'], $item['status']);
            $no_pay       = $item['no_payment'] ?: '-';

            $src_label = $item['src'] === 'mat'
                ? '<span class="label label-primary">MATERIAL</span>'
                : '<span class="label label-success">NON MATERIAL</span>';

            $action = '<button type="button" class="btn btn-xs btn-warning view_invoice" data-id="' . $item['id'] . '">
                <i class="fa fa-eye"></i></button>';

            $paid = round((float) $item['paid'], 2);
            $pend = round((float) $item['pend'], 2);
            $sisa = max(0, round((float) $item['total_invoice'] - $paid, 2));
            if ($sisa - $pend > 0 && $pend <= 0) {
                $action .= ' <button type="button" class="btn btn-xs btn-success ajukan_invoice" data-id="' . $item['id'] . '" title="Ajukan Pembayaran (boleh sebagian)">
                    <i class="fa fa-money"></i> Ajukan</button>';
            }
            if (in_array($item['status'], ['waiting_checker', 'draft', 'open'])) {
                $action .= ' <button type="button" class="btn btn-xs btn-primary edit_invoice" data-id="' . $item['id'] . '">
                    <i class="fa fa-pencil"></i></button>';
                $action .= ' <button type="button" class="btn btn-xs btn-danger del_invoice" data-id="' . $item['id'] . '">
                    <i class="fa fa-trash"></i></button>';
            } elseif ($item['status'] === 'rejected' && $paid <= 0) {
                $action .= ' <button type="button" class="btn btn-xs btn-danger edit_invoice" data-id="' . $item['id'] . '">
                    <i class="fa fa-pencil"></i> Perbaiki</button>';
            }

            $data[] = [
                'no'                  => $no++,
                'no_po'               => $item['no_po'],
                'no_purchase_invoice' => $item['id'],
                'no_invoice'          => $item['invoice_no'] ?: '-',
                'no_payment'          => $no_pay,
                'no_jurnal'           => $item['no_jurnal'] ?: '-',
                'nm_supplier'         => $item['nm_supplier'],
                'tipe'                => $item['tipe'] . ' ' . $src_label,
                'tgl_invoice'         => $item['invoice_date'] ? date('d-m-Y', strtotime($item['invoice_date'])) : '-',
                'nilai_invoice'       => number_format($item['total_invoice'], 2, ',', '.')
                    . ($paid > 0 || $pend > 0 ? '<br><small>Dibayar ' . number_format($paid, 2, ',', '.') . ($pend > 0 ? ' &middot; diajukan ' . number_format($pend, 2, ',', '.') : '') . '</small>' : '')
                    . '<br><small><b>Sisa ' . number_format($sisa, 2, ',', '.') . '</b></small>'
                    . (!empty($item['jatuh_tempo']) ? '<br><small' . ($sisa > 0 && $item['jatuh_tempo'] < date('Y-m-d') ? ' class="text-red">Jatuh tempo ' . date('d-m-Y', strtotime($item['jatuh_tempo'])) . ' (lewat)' : '>Jatuh tempo ' . date('d-m-Y', strtotime($item['jatuh_tempo']))) . '</small>' : ''),
                'status'              => $status_label,
                'action'              => $action,
            ];
        }

        echo json_encode([
            'draw'            => $draw,
            'recordsTotal'    => $result['total'],
            'recordsFiltered' => $result['total'],
            'data'            => $data,
        ]);
    }

    // ─────────────────────────────────────────────────────────
    // AJAX: form Receive Invoice DP / Progress (render HTML)
    // ─────────────────────────────────────────────────────────

    public function req_app()
    {
        $no_surat  = $this->input->post('no_po');
        $id_top    = $this->input->post('id_top');
        $tipe      = $this->input->post('tipe');   // 'dp' atau 'pro'
        $src       = $this->input->post('src') === 'mat' ? 'mat' : 'nm';   // PO Material / Non Material

        $tbl_po       = ($src === 'mat') ? 'tr_purchase_order' : 'tr_purchase_order_non_material';
        $get_po       = $this->db->get_where($tbl_po, ['no_surat' => $no_surat])->row_array();
        if (empty($get_po)) {
            echo '<div class="alert alert-danger">PO ' . htmlspecialchars((string) $no_surat) . ' tidak ditemukan.</div>';
            return;
        }
        $get_top      = $this->db->get_where('tr_top_po', ['id' => $id_top])->row_array();
        $get_supplier = $this->db->get_where('master_supplier', ['id_suplier' => $get_po['id_suplier']])->row_array();
        $get_currency = $this->db->get('mata_uang')->result_array();

        // Kalkulasi nilai termin
        $nilai_top    = (float) $get_top['nilai'];
        $persen_top   = (float) $get_top['progress'];
        $cur          = strtoupper($get_po['matauang'] ?: 'IDR');
        $kurs         = ($cur === 'IDR') ? 1 : (float) $get_po['nominal_kurs'];
        if ($cur !== 'IDR' && $kurs <= 0) {
            foreach ($get_currency as $mc) {
                if (strtoupper(trim((string) ($mc['kode'] ?? ''))) === $cur && (float) ($mc['kurs'] ?? 0) > 0) {
                    $kurs = (float) $mc['kurs'];
                    break;
                }
            }
        }

        // DPP (dasar pajak) & PPn otomatis. Yang dibayar ke supplier = nilai + PPn, bukan DPP + PPn
        $dpp = round($nilai_top * 11 / 12, 2);
        $ppn = round($dpp * 0.12, 2);
        $inv = round($nilai_top + $ppn, 2);

        // PO Material Import: tanpa PPN (PPN impor dibayar lewat PIB)
        $imp = ($src === 'mat') && $this->Purchase_order_payment_model->po_import($no_surat);
        if ($imp) {
            $dpp = $nilai_top;
            $ppn = 0;
            $inv = $nilai_top;
        }
        $this->template->set('imp', $imp);

        // Ledger posisi tagihan PO ini
        $ledger = $this->Purchase_order_payment_model->get_po_ledger($no_surat, $src);

        $this->template->set('src',           $src);
        $this->template->set('data_po',       $get_po);
        $this->template->set('get_top',       $get_top);
        $this->template->set('get_supplier',  $get_supplier);
        $this->template->set('list_currency', $get_currency);
        $this->template->set('id_top',        $id_top);
        $this->template->set('tipe',          $tipe);
        $this->template->set('nilai_top',     $nilai_top);
        $this->template->set('persen_top',    $persen_top);
        $this->template->set('dpp',           $dpp);
        $this->template->set('ppn',           $ppn);
        $this->template->set('inv',           $inv);
        $this->template->set('cur',           $cur);
        $this->template->set('kurs',          $kurs);
        $this->template->set('ledger',        $ledger);
        $hari = $this->Purchase_order_payment_model->top_hari($get_top['tipe_top'] ?? 0);
        $this->template->set('top_hari',      $hari);
        $this->template->set('due_default',   date('Y-m-d', strtotime('+' . $hari . ' days')));

        $view = ($tipe === 'dp') ? 'add' : 'add_pro';
        $this->template->render($view);
    }

    // ─────────────────────────────────────────────────────────
    // AJAX: form Receive Invoice Incoming Material
    // ─────────────────────────────────────────────────────────

    public function req_inc_app()
    {
        $id_incoming = $this->input->post('id_incoming');
        $src         = $this->input->post('src');   // 'mat' atau 'nm'

        if ($src === 'mat') {
            $get_inc    = $this->db->get_where('tr_incoming', ['id_incoming' => $id_incoming])->row_array();
            $nilai      = $this->Purchase_order_payment_model->calc_incoming_material_value($id_incoming);
            $no_po      = $this->Purchase_order_payment_model->get_no_po_by_incoming($id_incoming);
            $get_supp   = $this->db->get_where('master_supplier', ['id_suplier' => $get_inc['id_suplier']])->row_array();

            // Persen DP sudah dibayar (dari tr_invoice_po tipe='DP' untuk PO ini)
            $sql_dp = "SELECT COALESCE(SUM(persen_dp),0) AS persen_dp_paid
                       FROM tr_invoice_po
                       WHERE tipe='DP' AND src='mat'
                         AND no_po LIKE " . $this->db->escape('%' . $no_po . '%') . "";
            $pot_dp_pct = (float) ($this->db->query($sql_dp)->row_array()['persen_dp_paid'] ?? 0);

            $pot_dp   = round($nilai * $pot_dp_pct / 100, 2);
            $net      = round($nilai - $pot_dp, 2);
            $dpp      = round($net * 11 / 12, 2);
            $ppn      = round($dpp * 0.12, 2);
            $inv      = round($net + $ppn, 2);

            // PO Material Import: invoice supplier luar negeri tanpa PPN (PPN impor sudah lewat PIB)
            $ros = $this->Purchase_order_payment_model->ros_by_incoming($id_incoming);
            $imp = $ros || $this->Purchase_order_payment_model->incoming_po_import($id_incoming);
            if ($imp) {
                $dpp = $net;
                $ppn = 0;
                $inv = $net;
            }
            $this->template->set('ros',         $ros);
            $this->template->set('imp',         $imp);

            $this->template->set('inc',         $get_inc);
            $this->template->set('nm_supplier', $get_supp['name_suplier'] ?? '');
            $this->template->set('no_po',       $no_po);
            $this->template->set('nilai',       $nilai);
            $this->template->set('pot_dp',      $pot_dp);
            $this->template->set('net',         $net);
            $this->template->set('dpp',         $dpp);
            $this->template->set('ppn',         $ppn);
            $this->template->set('inv',         $inv);
            $po_kurs = $this->Purchase_order_payment_model->get_po_kurs_incoming($id_incoming, 'mat');
            $this->template->set('cur',         $po_kurs['curr']);
            $this->template->set('kurs_po',     $po_kurs['kurs']);
            $this->template->set('src',         'mat');
            $this->_set_due($no_po, 'mat');
            $this->template->render('add_inc');
        } else {
            // Non Material (Incoming Departemen / Incoming Asset: warehouse_adjustment, kode TRS...)
            $get_inc    = $this->db->where('kode_trans', $id_incoming)
                ->where_in('category', ['incoming non rutin', 'incoming asset'])
                ->get('warehouse_adjustment')->row_array();
            if (empty($get_inc)) {
                echo '<div class="alert alert-danger">Data incoming ' . htmlspecialchars($id_incoming) . ' tidak ditemukan.</div>';
                return;
            }
            // no_ipp = no_surat PO Non Material
            $get_po     = $this->db->get_where('tr_purchase_order_non_material', ['no_surat' => $get_inc['no_ipp']])->row_array();
            $get_supp   = $this->db->get_where('master_supplier', ['id_suplier' => $get_po['id_suplier'] ?? ''])->row_array();
            $get_inc['id_suplier'] = $get_po['id_suplier'] ?? '';

            // Nilai = qty diterima × harga satuan PO
            $sql_inc = "SELECT COALESCE(SUM(b.hargasatuan * COALESCE(a.check_qty_oke, a.qty_oke, 0)),0) AS nilai
                        FROM warehouse_adjustment_detail a
                        LEFT JOIN dt_trans_po_non_material b ON b.id = a.id_po_detail
                        WHERE a.kode_trans = " . $this->db->escape($id_incoming);
            $nilai = (float) ($this->db->query($sql_inc)->row_array()['nilai'] ?? 0);

            // Potongan DP proporsional
            $sql_pot = "SELECT COALESCE(SUM(persen_dp),0) AS persen_dp_paid
                        FROM tr_invoice_po
                        WHERE no_po = " . $this->db->escape($get_po['no_surat'] ?? '') . "
                          AND tipe='DP' AND src='nm'";
            $pot_dp_pct = (float) ($this->db->query($sql_pot)->row_array()['persen_dp_paid'] ?? 0);

            $pot_dp = round($nilai * $pot_dp_pct / 100, 2);
            $net    = round($nilai - $pot_dp, 2);
            $dpp    = round($net * 11 / 12, 2);
            $ppn    = round($dpp * 0.12, 2);
            $inv    = round($net + $ppn, 2);

            $this->template->set('inc',         $get_inc);
            $this->template->set('nm_supplier', $get_supp['name_suplier'] ?? '');
            $this->template->set('no_po',       $get_po['no_surat'] ?? $get_inc['no_ipp']);
            $this->template->set('nilai',       $nilai);
            $this->template->set('pot_dp',      $pot_dp);
            $this->template->set('net',         $net);
            $this->template->set('dpp',         $dpp);
            $this->template->set('ppn',         $ppn);
            $this->template->set('inv',         $inv);
            $po_kurs = $this->Purchase_order_payment_model->get_po_kurs_incoming($id_incoming, 'nm');
            $this->template->set('cur',         $po_kurs['curr']);
            $this->template->set('kurs_po',     $po_kurs['kurs']);
            $this->template->set('src',         'nm');
            $this->_set_due($get_po['no_surat'] ?? '', 'nm');
            $this->template->render('add_inc');
        }
    }

    // ─────────────────────────────────────────────────────────
    // Receive Invoice Incoming: form Add, banyak Incoming (20 Des 2026)
    // ─────────────────────────────────────────────────────────

    /** Form Add (modal): pilih supplier + jenis, isi info invoice, Add Incoming dari banyak PO. */
    public function add_inc_multi()
    {
        $this->template->set('list_supplier', $this->db->where('(deleted IS NULL OR deleted = 0)', null, false)->order_by('name_suplier', 'asc')->get('master_supplier')->result());
        $this->template->set('due_default', date('Y-m-d'));
        $this->template->render('add_inc_multi');
    }

    /** JSON: Incoming yang belum di-invoice untuk satu supplier + jenis (mat / nm), lengkap dengan hitungan dan status DP. */
    public function inc_candidates()
    {
        $src  = $this->input->post('src') === 'mat' ? 'mat' : 'nm';
        $supp = (string) $this->input->post('id_supplier');
        if ($supp === '') {
            echo json_encode(['status' => 0, 'pesan' => 'Pilih supplier dulu.']);
            return;
        }
        $m    = $this->Purchase_order_payment_model;
        $list = $src === 'mat' ? $m->get_incoming_material_pending($supp) : $m->get_incoming_nm_pending($supp);
        $out  = [];
        foreach ($list as $r) {
            $h = $m->inc_hitung($r['id_incoming'], $src);
            if (!$h) {
                continue;
            }
            $h['top_hari'] = $this->_top_hari_po($h['po_key'], $src);
            $h['category'] = $r['category'] ?? '';
            $out[] = $h;
        }
        echo json_encode(['status' => 1, 'data' => $out]);
    }

    private function _top_hari_po($no_surat, $src)
    {
        $tbl = $src === 'mat' ? 'tr_purchase_order' : 'tr_purchase_order_non_material';
        $row = $this->db->query("SELECT t.tipe_top FROM tr_top_po t JOIN $tbl p ON p.no_po = t.no_po
                                 WHERE (p.no_po = ? OR p.no_surat = ?) AND t.group_top <> '76' ORDER BY t.id LIMIT 1", [$no_surat, $no_surat])->row_array();
        return $this->Purchase_order_payment_model->top_hari($row['tipe_top'] ?? 0);
    }

    /** Simpan satu invoice untuk banyak Incoming. Semua nilai dihitung ulang di server. */
    private function _save_inc_multi($post, $link_doc)
    {
        $m   = $this->Purchase_order_payment_model;
        $src = ($post['src'] ?? '') === 'mat' ? 'mat' : 'nm';
        $ids = array_values(array_unique(array_filter((array) ($post['ids'] ?? []), 'strlen')));
        $err = function ($t) { echo json_encode(['status' => 0, 'pesan' => $t]); };
        if (!$ids) {
            return $err('Add minimal satu Incoming.');
        }
        $jt = (string) ($post['jatuh_tempo'] ?? '');
        if (!preg_match('/^\d{4}-\d{2}-\d{2}$/', $jt)) {
            return $err('Jatuh Tempo wajib diisi.');
        }
        $rows = [];
        foreach ($ids as $id) {
            $h = $m->inc_hitung($id, $src);
            if (!$h) {
                return $err('Incoming ' . $id . ' tidak ditemukan.');
            }
            $pending = $src === 'mat'
                ? $this->db->where('id_incoming', $id)->group_start()->where('rec_ap', 0)->or_where('rec_ap IS NULL', null, false)->group_end()->count_all_results('tr_incoming')
                : $this->db->query("SELECT COUNT(*) c FROM tr_invoice_po x WHERE x.tipe='Incoming' AND x.src='nm' AND FIND_IN_SET(?, REPLACE(x.no_po,' ',''))", [$id])->row()->c == 0;
            if (!$pending) {
                return $err('Incoming ' . $id . ' sudah di-invoice.');
            }
            $rows[] = $h;
        }
        $f = $rows[0];
        $ada_dp = false;
        $po_set = [];
        foreach ($rows as $h) {
            if ($h['id_supplier'] !== $f['id_supplier']) {
                return $err('Semua Incoming dalam satu invoice harus dari supplier yang sama.');
            }
            if ($h['cur'] !== $f['cur']) {
                return $err('Mata uang Incoming harus sama dalam satu invoice.');
            }
            if ($h['imp'] !== $f['imp']) {
                return $err('Incoming Import dan Lokal tidak boleh digabung dalam satu invoice.');
            }
            if ($h['ada_dp'] && !$h['dp_lunas']) {
                return $err('DP untuk PO ' . $h['dp_belum'] . ' belum lunas. Selesaikan payment DP dulu.');
            }
            $ada_dp = $ada_dp || $h['ada_dp'];
            $po_set[$h['po']] = true;
        }
        if ($ada_dp && count($po_set) > 1) {
            return $err('Ada Incoming dari PO ber-DP: invoice hanya boleh untuk Incoming dari satu PO yang sama.');
        }
        $cur  = $f['cur'];
        $kurs = 1;
        if ($cur !== 'IDR') {
            $kurs = (float) str_replace(',', '', $post['kurs'] ?? 0);
            if ($kurs <= 0) {
                return $err('Kurs invoice wajib diisi.');
            }
        }
        $net = $dpp = $ppn = $tot = 0;
        foreach ($rows as $h) {
            $net += $h['net'];
            $dpp += $h['dpp'];
            $ppn += $h['ppn'];
            $tot += $h['inv'];
        }
        $sup = $f['nm_supplier'];
        $invoice = [
            'id'                   => $m->generate_id_invoice(),
            'no_po'                => implode(', ', $ids),
            'curr'                 => $cur,
            'invoice_date'         => $post['invoice_date'],
            'invoice_date_real'    => $post['invoice_date_real'] ?? $post['invoice_date'],
            'invoice_no'           => $post['nomor_invoice'],
            'no_faktur_pajak'      => $post['nomor_faktur_pajak'] ?? '',
            'tanggal_faktur_pajak' => ($post['tanggal_faktur_pajak'] ?? '') ?: null,
            'value_dp'             => round($net, 2),
            'total_pembelian'      => round($net, 2),
            'total_invoice'        => round($tot, 2),
            'nilai_ppn'            => round($ppn, 2),
            'nilai_disc'           => 0,
            'dpp'                  => round($dpp, 2),
            'ppn_amount'           => round($ppn, 2),
            'persen_dp'            => 0,
            'id_top'               => null,
            'bank'                 => $post['bank'] ?? '',
            'no_bank'              => $post['no_bank'] ?? '',
            'nm_acc_bank'          => $post['nm_acc_bank'] ?? '',
            'kurs'                 => $kurs,
            'link_doc'             => $link_doc,
            'notes'                => $post['notes'] ?? '',
            'id_supplier'          => $f['id_supplier'],
            'nm_supplier'          => $sup,
            'tipe'                 => 'Incoming',
            'src'                  => $src,
            'status'               => 'open',
            'jatuh_tempo'          => $jt,
            'id_request_payment'   => null,
            'created_by'           => $this->auth->user_id(),
            'created_date'         => date('Y-m-d H:i:s'),
        ];
        $result = $m->save_invoice_with_request($invoice);
        echo json_encode(['status' => $result['status'] ? 1 : 0, 'pesan' => $result['pesan']]);
    }

    // ─────────────────────────────────────────────────────────
    // AJAX: view detail invoice
    // ─────────────────────────────────────────────────────────

    public function view_invoice_detail()
    {
        $id  = $this->input->post('id');
        $inv = $this->Purchase_order_payment_model->get_invoice_by_id($id);
        if (empty($inv)) {
            echo json_encode(['status' => 0, 'pesan' => 'Invoice tidak ditemukan.']);
            return;
        }
        // Render HTML via template
        $this->template->set('invoice', $inv);
        $this->template->set('jurnal', $this->Purchase_order_payment_model->get_jurnal_invoice($inv));
        $this->template->set('bal', $this->Purchase_order_payment_model->inv_bal($id));
        $this->template->set('riwayat', $this->Purchase_order_payment_model->riwayat($id));
        $this->template->render('view');
    }

    // ─────────────────────────────────────────────────────────
    // AJAX: get data invoice untuk modal edit (JSON)
    // ─────────────────────────────────────────────────────────

    public function get_invoice_for_edit()
    {
        $id  = $this->input->post('id');
        $inv = $this->Purchase_order_payment_model->get_invoice_by_id($id);
        if (empty($inv)) {
            echo json_encode(['status' => 0, 'pesan' => 'Invoice tidak ditemukan.']);
            return;
        }
        if (!$this->_bisa_edit($inv)) {
            echo json_encode(['status' => 0, 'pesan' => 'Invoice tidak dapat diedit: sudah ada pembayaran atau pengajuan sudah lewat Checker.']);
            return;
        }
        echo json_encode(['status' => 1, 'data' => $inv]);
    }

    // ─────────────────────────────────────────────────────────
    // SAVE INVOICE BARU (DP / Progress / Incoming)
    // ─────────────────────────────────────────────────────────

    public function save_invoice()
    {
        $this->auth->restrict($this->addPermission);

        // Upload invoice
        $config = [
            'upload_path'   => './uploads/invoice/',
            'allowed_types' => '*',
            'max_size'      => 102400,
            'encrypt_name'  => true,
            'remove_spaces' => true,
        ];
        if (!is_dir('./uploads/invoice/')) {
            mkdir('./uploads/invoice/', 0755, true);
        }
        $this->load->library('upload', $config);
        $this->upload->initialize($config);

        $link_doc = '';
        if ($this->upload->do_upload('upload_invoice')) {
            $link_doc = 'uploads/invoice/' . $this->upload->data('file_name');
        }

        $post       = $this->input->post();
        if (($post['tipe_req'] ?? '') === 'inc' && !empty($post['ids'])) {
            $this->_save_inc_multi($post, $link_doc);
            return;
        }
        $tipe_req   = $post['tipe_req'];       // 'dp', 'pro', 'inc'
        $src        = $post['src'] ?? 'nm';    // 'nm' atau 'mat'
        $no_surat   = $post['nomor_po'];        // no_surat PO atau id_incoming (inc)
        $cur        = strtoupper(trim((string) ($post['currency'] ?? ''))) ?: 'IDR'; // kosong = IDR (kurs 1)
        $kurs       = ($cur === 'IDR') ? 1 : (float) str_replace(',', '', $post['kurs'] ?? 0);
        if ($cur !== 'IDR' && $kurs <= 0) {
            echo json_encode(['status' => 0, 'pesan' => 'Kurs invoice wajib diisi lebih dari 0.']);
            return;
        }

        // Nilai invoice sudah dihitung di front-end, kita re-kalkulasi untuk keamanan
        $nilai = (float) str_replace(',', '', $post['nilai_net'] ?? 0);
        $dpp   = round($nilai * 11 / 12, 2);
        $ppn   = round($dpp * 0.12, 2);
        $total = round($nilai + $ppn, 2);
        // PO Material Import ditagih tanpa PPN (DP, Progress, Incoming)
        $mdl = $this->Purchase_order_payment_model;
        $imp = $src === 'mat' && ($tipe_req === 'inc'
            ? ($mdl->ros_by_incoming($no_surat) || $mdl->incoming_po_import($no_surat))
            : $mdl->po_import($no_surat));
        if ($imp) {
            $dpp   = round($nilai, 2);
            $ppn   = 0;
            $total = $dpp;
        }

        // Dapatkan supplier
        $id_supplier  = $post['id_supplier'] ?? '';
        $nm_supplier  = $post['nm_supplier'] ?? '';

        $tipe_inv = '';
        if ($tipe_req === 'dp')  $tipe_inv = 'DP';
        if ($tipe_req === 'pro') $tipe_inv = 'Progress';
        if ($tipe_req === 'inc') $tipe_inv = 'Incoming';

        $id_invoice = $this->Purchase_order_payment_model->generate_id_invoice();
        $jt = (string) ($post['jatuh_tempo'] ?? '');
        if (!preg_match('/^\d{4}-\d{2}-\d{2}$/', $jt)) {
            echo json_encode(['status' => 0, 'pesan' => 'Jatuh Tempo wajib diisi.']);
            return;
        }

        $invoice = [
            'id'                   => $id_invoice,
            'no_po'                => $no_surat,
            'curr'                 => $cur,
            'invoice_date'         => $post['invoice_date'],
            'invoice_date_real'    => $post['invoice_date_real'] ?? $post['invoice_date'],
            'invoice_no'           => $post['nomor_invoice'],
            'no_faktur_pajak'      => $post['nomor_faktur_pajak'] ?? '',
            'tanggal_faktur_pajak' => $post['tanggal_faktur_pajak'] ?? null,
            'value_dp'             => $nilai,
            'total_pembelian'      => $nilai,
            'total_invoice'        => $total,
            'nilai_ppn'            => $ppn,
            'nilai_disc'           => 0,
            'dpp'                  => $dpp,
            'ppn_amount'           => $ppn,
            'persen_dp'            => $post['persen_top'] ?? 0,
            'id_top'               => $post['id_top'] ?? null,
            'bank'                 => $post['bank'] ?? '',
            'no_bank'              => $post['no_bank'] ?? '',
            'nm_acc_bank'          => $post['nm_acc_bank'] ?? '',
            'kurs'                 => $kurs,
            'link_doc'             => $link_doc,
            'notes'                => $post['notes'] ?? '',
            'id_supplier'          => $id_supplier,
            'nm_supplier'          => $nm_supplier,
            'tipe'                 => $tipe_inv,
            'src'                  => $src,
            'status'               => 'open',
            'jatuh_tempo'          => $jt,
            'id_request_payment'   => null,
            'created_by'           => $this->auth->user_id(),
            'created_date'         => date('Y-m-d H:i:s'),
        ];

        // Update 15 Des 2026: tanpa Request Payment otomatis (diajukan lewat tombol Ajukan, boleh sebagian)
        $result = $this->Purchase_order_payment_model->save_invoice_with_request($invoice);

        echo json_encode([
            'status' => $result['status'] ? 1 : 0,
            'pesan'  => $result['pesan'],
        ]);
    }

    // ─────────────────────────────────────────────────────────
    // AJAX: edit invoice (hanya field non-finansial)
    // ─────────────────────────────────────────────────────────

    public function update_invoice()
    {
        $this->auth->restrict($this->managePermission);

        $id  = $this->input->post('id');
        $inv = $this->Purchase_order_payment_model->get_invoice_by_id($id);

        if (empty($inv)) {
            echo json_encode(['status' => 0, 'pesan' => 'Invoice tidak ditemukan.']);
            return;
        }
        if (!$this->_bisa_edit($inv)) {
            echo json_encode(['status' => 0, 'pesan' => 'Invoice tidak dapat diedit: sudah ada pembayaran atau pengajuan sudah lewat Checker.']);
            return;
        }

        $post = $this->input->post();

        // Upload ulang jika ada file baru
        $link_doc = $inv['link_doc'];
        $config   = ['upload_path' => './uploads/invoice/', 'allowed_types' => '*', 'encrypt_name' => true];
        if (!is_dir('./uploads/invoice/')) mkdir('./uploads/invoice/', 0755, true);
        $this->load->library('upload', $config);
        $this->upload->initialize($config);
        if ($this->upload->do_upload('upload_invoice')) {
            $link_doc = 'uploads/invoice/' . $this->upload->data('file_name');
        }

        $data_update = [
            'invoice_date'         => $post['invoice_date'],
            'invoice_date_real'    => $post['invoice_date_real'] ?? $post['invoice_date'],
            'invoice_no'           => $post['nomor_invoice'],
            'no_faktur_pajak'      => $post['nomor_faktur_pajak'] ?? '',
            'tanggal_faktur_pajak' => $post['tanggal_faktur_pajak'] ?? null,
            'bank'                 => $post['bank'] ?? '',
            'no_bank'              => $post['no_bank'] ?? '',
            'nm_acc_bank'          => $post['nm_acc_bank'] ?? '',
            'notes'                => $post['notes'] ?? '',
            'link_doc'             => $link_doc,
        ];
        if (preg_match('/^\d{4}-\d{2}-\d{2}$/', (string) ($post['jatuh_tempo'] ?? ''))) {
            $data_update['jatuh_tempo'] = $post['jatuh_tempo'];
        }

        // Pengajuan yang masih Waiting Checker ikut memakai No. Invoice baru. Pengajuan yang ditolak tetap sebagai riwayat;
        // sesudah diperbaiki, Finance mengajukan ulang lewat tombol Ajukan.
        $aktif = $this->Purchase_order_payment_model->req_aktif($id);
        if ($aktif) {
            $this->db->update('request_payment', ['no_invoice' => $post['nomor_invoice']], ['id' => $aktif['id']]);
        }
        $ok = $this->Purchase_order_payment_model->update_invoice($id, $data_update, []);

        echo json_encode([
            'status' => $ok ? 1 : 0,
            'pesan'  => $ok ? 'Invoice berhasil diperbarui.' : 'Gagal memperbarui invoice.',
        ]);
    }

    /** Boleh edit: belum ada pembayaran / pengajuan yang lewat Checker (pengajuan belum ada, ditolak, atau Waiting Checker). */
    private function _bisa_edit($inv)
    {
        $m = $this->Purchase_order_payment_model;
        $b = $m->inv_bal($inv['id']);
        if (!$b || $b['paid'] > 0) {
            return false;
        }
        $aktif = $m->req_aktif($inv['id']);
        if ($aktif && !empty($aktif['app_checker'])) {
            return false;
        }
        return $this->db->where(['tipe' => 'po', 'no_doc' => $inv['id']])->count_all_results('payment_approve') === 0;
    }

    /** Default jatuh tempo = hari ini + hari TOP PO (baris TOP selain Uang Muka). */
    private function _set_due($no_po, $src)
    {
        $tbl = $src === 'mat' ? 'tr_purchase_order' : 'tr_purchase_order_non_material';
        $row = $this->db->query("SELECT t.tipe_top FROM tr_top_po t JOIN $tbl p ON p.no_po = t.no_po
                                 WHERE (p.no_po = ? OR p.no_surat = ?) AND t.group_top <> '76' ORDER BY t.id LIMIT 1", [$no_po, $no_po])->row_array();
        $hari = $this->Purchase_order_payment_model->top_hari($row['tipe_top'] ?? 0);
        $this->template->set('top_hari', $hari);
        $this->template->set('due_default', date('Y-m-d', strtotime('+' . $hari . ' days')));
    }

    // ─────────────────────────────────────────────────────────
    // AJAX: Ajukan Pembayaran (boleh sebagian) - update mockup 15 Des 2026
    // ─────────────────────────────────────────────────────────

    /** Data untuk modal Ajukan: posisi hutang + jatuh tempo. */
    public function form_ajukan()
    {
        $this->auth->restrict($this->viewPermission);
        $id  = (string) $this->input->post('id');
        $inv = $this->Purchase_order_payment_model->get_invoice_by_id($id);
        if (empty($inv)) {
            echo json_encode(['status' => 0, 'pesan' => 'Invoice tidak ditemukan.']);
            return;
        }
        $b = $this->Purchase_order_payment_model->inv_bal($id);
        if ($b['pend'] > 0) {
            echo json_encode(['status' => 0, 'pesan' => 'Masih ada pengajuan yang berjalan untuk invoice ini. Tunggu sampai dibayar atau ditolak.']);
            return;
        }
        if ($b['avail'] <= 0) {
            echo json_encode(['status' => 0, 'pesan' => 'Invoice ini sudah lunas.']);
            return;
        }
        echo json_encode(['status' => 1, 'inv' => [
            'id' => $inv['id'], 'supplier' => $inv['nm_supplier'], 'no_invoice' => $inv['invoice_no'], 'cur' => $inv['curr'] ?: 'IDR',
            'kurs' => (float) $inv['kurs'], 'tipe' => $inv['tipe'], 'no_po' => $inv['no_po'], 'jatuh_tempo' => $inv['jatuh_tempo'] ?: $inv['invoice_date'],
        ], 'bal' => $b]);
    }

    public function save_ajukan()
    {
        $this->auth->restrict($this->viewPermission);
        $id  = (string) $this->input->post('id');
        $inv = $this->db->get_where('tr_invoice_po', ['id' => $id])->row_array();
        if (empty($inv)) {
            echo json_encode(['status' => 0, 'pesan' => 'Invoice tidak ditemukan.']);
            return;
        }
        $tgl = (string) $this->input->post('tgl_bayar');
        if (!preg_match('/^\d{4}-\d{2}-\d{2}$/', $tgl)) {
            echo json_encode(['status' => 0, 'pesan' => 'Tanggal Rencana Bayar wajib diisi.']);
            return;
        }
        $kep = trim((string) $this->input->post('keperluan'));
        if ($kep === '') {
            echo json_encode(['status' => 0, 'pesan' => 'Keperluan wajib diisi.']);
            return;
        }
        $nilai = (float) str_replace(',', '', (string) $this->input->post('nilai'));
        $user  = $this->db->get_where('users', ['id_user' => $this->auth->user_id()])->row_array();
        list($ok, $msg) = $this->Purchase_order_payment_model->ajukan($inv, $nilai, $tgl, $kep, $this->auth->user_id(), $this->auth->user_name(), $user['nm_lengkap'] ?? '');
        echo json_encode(['status' => $ok ? 1 : 0, 'pesan' => $msg]);
    }

    // ─────────────────────────────────────────────────────────
    // AJAX: hapus invoice
    // ─────────────────────────────────────────────────────────

    public function delete_invoice()
    {
        $this->auth->restrict($this->managePermission);
        $id     = $this->input->post('id');
        $result = $this->Purchase_order_payment_model->delete_invoice($id);
        echo json_encode([
            'status' => $result['status'] ? 1 : 0,
            'pesan'  => $result['pesan'],
        ]);
    }

    // ─────────────────────────────────────────────────────────
    // AJAX: get posisi tagihan / detail PO
    // ─────────────────────────────────────────────────────────

    public function get_po_detail()
    {
        $no_surat = $this->input->post('no_surat');
        $src      = $this->input->post('src') ?: 'nm';

        if ($src === 'nm') {
            $po = $this->db->get_where('tr_purchase_order_non_material', ['no_surat' => $no_surat])->row_array();
        } else {
            $po = $this->db->get_where('tr_purchase_order', ['no_surat' => $no_surat])->row_array();
        }

        $ledger = $this->Purchase_order_payment_model->get_po_ledger($no_surat, $src);

        echo json_encode(['po' => $po, 'ledger' => $ledger]);
    }

    // ─────────────────────────────────────────────────────────
    // HELPER INTERNAL
    // ─────────────────────────────────────────────────────────

    private function _invoice_status_label($id_invoice, $status)
    {
        if (empty($id_invoice)) {
            return '<span class="label label-warning">Belum di-invoice</span>';
        }
        $map = [
            'draft'               => '<span class="label label-default">Draft</span>',
            'open'                => '<span class="label label-warning">Belum diajukan</span>',
            'partial'             => '<span class="label label-info">Dibayar Sebagian</span>',
            'waiting_payment'     => '<span class="label label-warning">Menunggu Pembayaran</span>',
            'waiting_checker'     => '<span class="label label-info">Waiting Checker</span>',
            'waiting_management'  => '<span class="label label-primary">Waiting Management</span>',
            'paid'                => '<span class="label label-success">Lunas</span>',
            'rejected'            => '<span class="label label-danger">Request Ditolak</span>',
        ];
        return $map[$status] ?? '<span class="label label-default">' . htmlspecialchars($status) . '</span>';
    }

    // ─────────────────────────────────────────────────────────
    // METHOD LAMA — backward compat (dipertahankan)
    // ─────────────────────────────────────────────────────────

    /**
     * view() lama untuk modal DP/Progress dari data lama.
     */
    public function view()
    {
        $id   = $this->input->post('id');
        $tipe = $this->input->post('tipe');

        $get_invoice = $this->db->get_where('tr_invoice_po', ['id' => $id])->row_array();
        $id_top      = $get_invoice['id_top'];
        $get_top     = $this->db->get_where('tr_top_po', ['id' => $id_top])->row_array();

        $this->template->set('data_invoice', $get_invoice);
        $this->template->set('nilai_ppn',    $get_invoice['nilai_ppn']);
        $this->template->set('nilai_disc',   $get_invoice['nilai_disc']);
        $this->template->set('nilai_top',    $get_top['nilai'] ?? 0);

        if ($tipe === 'dp')  $this->template->render('view');
        elseif ($tipe === 'pro') $this->template->render('view_pro');
        else $this->template->render('view_ret');
    }

    public function view_inc()
    {
        $id          = $this->input->post('id');
        $get_invoice = $this->db->get_where('tr_invoice_po', ['id' => $id])->row_array();
        $this->template->set('data_invoice', $get_invoice);
        $this->template->set('no_incoming',  explode(',', str_replace(', ', ',', $get_invoice['no_po'])));
        $this->template->render('view_inc');
    }

    public function list_pro_inv()
    {
        $no_po  = $this->input->post('no_po');
        $id_top = $this->input->post('id_top');
        $tipe   = $this->input->post('tipe');

        $get_invoices = $this->db->get_where('tr_invoice_po', ['no_po' => $no_po, 'id_top' => $id_top])->result();
        $this->template->set('list_invoices', $get_invoices);
        $this->template->set('no_po',  $no_po);
        $this->template->set('id_top', $id_top);
        $this->template->set('tipe',   $tipe);
        $this->template->render('list_pro_inv');
    }
}
