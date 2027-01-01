<?php

if (!defined('BASEPATH')) {
    exit('No direct script access allowed');
}

/*
 * @author Ichsan
 * @copyright Copyright (c) 2019, Ichsan
 *
 * This is controller for Master Supplier
 */

class Control_do extends Admin_Controller
{
    //Permission
    protected $viewPermission     = 'Control_DO.View';
    protected $addPermission      = 'Control_DO.Add';
    protected $managePermission = 'Control_DO.Manage';
    protected $deletePermission = 'Control_DO.Delete';

    public function __construct()
    {
        parent::__construct();
        $this->load->library(array('Mpdf', 'upload', 'Image_lib'));
        $this->load->model(array(
            'control_do/control_do_model',
        ));
        $this->template->title('Control DO');
        $this->template->page_icon('fa fa-building-o');

        date_default_timezone_set('Asia/Bangkok');
    }

    public function index()
    {
        $this->auth->restrict($this->viewPermission);
        $session = $this->session->userdata('app_session');

        $get_list_spk_marketing = $this->control_do_model->get_list_spk_marketing();
        $get_list_customer = $this->control_do_model->get_list_customer();
        $get_list_do = $this->control_do_model->get_list_do();

        $data = [
            'list_spk_marketing' => $get_list_spk_marketing,
            'list_customer' => $get_list_customer,
            'list_do' => $get_list_do
        ];

        $this->template->set($data);
        $this->template->page_icon('fa fa-users');
        $this->template->title('Control DO');
        $this->template->render('index');
    }

    public function modal_detail()
    {
        $id = $this->uri->segment(3);

        $detail = $this->db->get_where('dt_incoming', array('id_dt_po' => $id))->result_array();
        $data = [
            'detail' => $detail
        ];
        $this->template->set('results', $data);
        $this->template->title('Detail');
        $this->template->render('detail');
    }

    public function close_do()
    {
        $id_po = $this->input->post('id_po');

        $data = [
            'close_do' => 'Y',
            'status_do' => 'CLS',
            'close_on' => date('Y-m-d H:i:s'),
            'close_by' => $this->auth->user_id()
        ];

        $this->db->trans_begin();
        $this->db->where('id_dt_spkmarketing', $id_po)->update("dt_spkmarketing", $data);
        $this->db->trans_complete();

        if ($this->db->trans_status() === FALSE) {
            $this->db->trans_rollback();
            $status    = array(
                'pesan'        => 'Failed Process Data. Try Again ...',
                'status'    => 0
            );
        } else {
            $this->db->trans_commit();
            $status    = array(
                'pesan'        => 'Success Process Data. Thanks ...',
                'status'    => 1
            );
        }
        echo json_encode($status);
    }

    public function confirm_do()
    {
        $id = $this->input->post('id');

        $get_do_header = $this->db->get_where('tr_delivery_order', ['id_delivery_order' => $id])->row();
        $check_sheet_mat = $this->control_do_model->check_sheet_mat($id);

        $this->db->select('a.*');
        $this->db->from('dt_delivery_order_child a');
        $this->db->where('a.id_delivery_order', $id);
        $get_do_detail = $this->db->get()->result();

        $data = [
            'do_header' => $get_do_header,
            'do_detail' => $get_do_detail,
            'type_sheet' => $check_sheet_mat
        ];

        $this->load->view('confirm_do', $data);
    }

    public function confirm_do_scrap()
    {
        $id = $this->input->post('id');

        $get_do_header = $this->db->get_where('tr_delivery_order', ['id_delivery_order' => $id])->row();

        $this->db->select('a.*');
        $this->db->from('dt_delivery_order_child_scrap a');
        $this->db->where('a.id_delivery_order', $id);
        $get_do_detail = $this->db->get()->result();

        $this->db->select('COUNT(a.id) as jum_sheet');
        $this->db->from('dt_delivery_order_child_scrap a');
        $this->db->join('ms_inventory_category3 b', 'b.id_category3 = a.id_material');
        $this->db->where('a.id_delivery_order', $id);
        $this->db->where('b.id_bentuk', 'B2000002');
        $get_jum_sheet = $this->db->get()->row();

        $type_sheet = (!empty($get_jum_sheet->jum_sheet)) ? $get_jum_sheet->jum_sheet : 0;

        $arr_qty_sheet = [];
        foreach ($get_do_detail as $item_do_detail) {
            $arr_qty_sheet[$item_do_detail->id] = $this->control_do_model->stock_sheet($item_do_detail->id_stock);
        }

        $data = [
            'do_header' => $get_do_header,
            'do_detail' => $get_do_detail,
            'jum_sheet' => $type_sheet,
            'qty_sheet' => $arr_qty_sheet
        ];

        $this->load->view('confirm_do_scrap', $data);
    }

    public function save_confirm_data()
    {
        // Pastikan request adalah POST
        if (!$this->input->is_ajax_request()) {
            exit('No direct script access allowed');
        }

        $post = $this->input->post();
        $do_detail = $this->control_do_model->do_detail($post['id_do']);

        $itemsJurnal = [];
        $no_j = 0;
        foreach ($do_detail as $item_do_detail) {
            $no_j++;
            if (!isset($post['detail'][$no_j])) continue;
            $itemsJurnal[] = [
                'id_stock'    => $item_do_detail->id_stock,
                'id_material' => $item_do_detail->id_material,
                'nm_material' => $item_do_detail->nm_material,
                'qty_in'      => (float) str_replace(',', '', $post['detail'][$no_j]['qty_in']),
            ];
        }

        $this->load->model('control_do/Control_do_jurnal_model');
        $prepJurnal = $this->Control_do_jurnal_model->siapkan($post['id_do'], $itemsJurnal);
        if (!$prepJurnal['ok']) {
            echo json_encode(['status' => 0, 'msg' => $prepJurnal['message']]);
            return;
        }

        $this->db->trans_begin();

        try {
            $no = 0;
            foreach ($do_detail as $item_do_detail) {
                $no++;

                // Skip jika data detail tidak dikirim dari form
                if (!isset($post['detail'][$no])) continue;

                $d = $post['detail'][$no];
                $qty_in = (float) str_replace(',', '', $d['qty_in']);
                $qty_in_sheet = 0;
                if (isset($d['qty_in_sheet'])) {
                    $qty_in_sheet = (float) str_replace(',', '', $d['qty_in_sheet']);
                }
                $qty_fg = (float) str_replace(',', '', $d['qty_fg']);
                $qty_fg_sheet = 0;
                if (isset($d['qty_fg_sheet'])) {
                    $qty_fg_sheet = (float) str_replace(',', '', $d['qty_fg_sheet']);
                }
                $qty_ng = (float) str_replace(',', '', $d['qty_ng']);
                $qty_ng_sheet = 0;
                if (isset($d['qty_ng_sheet'])) {
                    $qty_ng_sheet = (float) str_replace(',', '', $d['qty_ng_sheet']);
                }

                $qty_do_sheet = 0;
                if (isset($d['qty_do_sheet'])) {
                    $qty_do_sheet = (float) str_replace(',', '', $d['qty_do_sheet']);
                }

                // Ambil data stock sekali saja (sebagai array agar konsisten)
                $get_stock = $this->db->get_where('stock_material', ['id_stock' => $item_do_detail->id_stock])->row_array();

                if (!$get_stock) {
                    throw new Exception("Data stock tidak ditemukan untuk ID: " . $item_do_detail->id_stock);
                }

                if ($get_stock['qty_sheet'] > 0 && ($qty_ng > 0 || $qty_fg > 0)) {
                    $this->db->select('a.total_weight');
                    $this->db->from('ms_inventory_category3 a');
                    $this->db->where('a.id_category3', $get_stock['id_category3']);
                    $get_material = $this->db->get()->row();
                    $total_weight = $get_material->total_weight;

                    $qty_sheet = $qty_in_sheet;

                    $this->db->update('stock_material', ['qty_sheet' => $qty_sheet], ['id_stock' => $item_do_detail->id_stock]);
                }

                // 1. Insert ke dt_do_confirm
                $arr_do_confirm = [
                    'id_detail_do' => $item_do_detail->id,
                    'qty_do'       => $item_do_detail->weight_mat,
                    'qty_in'       => $qty_in,
                    'qty_fg'       => $qty_fg,
                    'qty_ng'       => $qty_ng,
                    'qty_do_sheet' => $qty_do_sheet,
                    'qty_in_sheet' => $qty_in_sheet,
                    'qty_fg_sheet' => $qty_fg_sheet,
                    'qty_ng_sheet' => $qty_ng_sheet,
                    'created_by'   => $this->auth->user_id(),
                    'created_at'   => date('Y-m-d H:i:s')
                ];
                $this->db->insert('dt_do_confirm', $arr_do_confirm);

                // 2. Update dt_delivery_order_child (Akumulasi Qty)
                $arr_do_in_ng = [
                    'qty_in' => ($item_do_detail->qty_in + $qty_in),
                    'qty_fg' => ($item_do_detail->qty_fg + $qty_fg),
                    'qty_ng' => ($item_do_detail->qty_ng + $qty_ng),
                    'qty_in_sheet' => ($item_do_detail->qty_in_sheet + $qty_in_sheet),
                    'qty_fg_sheet' => ($item_do_detail->qty_fg_sheet + $qty_fg_sheet),
                    'qty_ng_sheet' => ($item_do_detail->qty_ng_sheet + $qty_ng_sheet)
                ];
                $this->db->update('dt_delivery_order_child', $arr_do_in_ng, ['id' => $item_do_detail->id]);

                // 3. Helper function untuk insert stock baru (FG & NG)
                $this->_insert_new_stock($get_stock, $qty_fg, $qty_fg_sheet, '3'); // Gudang FG
                $this->_insert_new_stock($get_stock, $qty_ng, $qty_ng_sheet, '6'); // Gudang NG

                // 4. Update Stock Lama (Mark as CLS/Deleted)
                $arr_stock_update = [
                    'status_do'   => 'CLS',
                    'sisa_spk'    => ($get_stock['sisa_spk'] - $qty_in),
                    'total_kirim' => $qty_in,
                    'deleted'     => '1',
                    'aktif'       => 'N',
                    'no_kirim'    => $item_do_detail->id_delivery_order
                ];
                $this->db->update('stock_material', $arr_stock_update, ['id_stock' => $item_do_detail->id_stock]);
            }

            // 5. Update Header DO
            $this->db->update('tr_delivery_order', [
                'status_approve' => '1',
                'status_date'    => date('Y-m-d H:i:s'),
                'status_by'      => $this->auth->user_id()
            ], ['id_delivery_order' => $post['id_do']]);

            // Cek Transaksi
            if ($this->db->trans_status() === FALSE) {
                $this->db->trans_rollback();
                $response = ['status' => 0, 'msg' => 'Gagal konfirmasi DO. Silahkan coba lagi.'];
            } else {
                $this->db->trans_commit();
                $response = ['status' => 1, 'msg' => 'DO Berhasil Dikonfirmasi!'];

                $this->control_do_model->kartu_stock($post['id_do']);

                if (!empty($prepJurnal) && empty($prepJurnal['skip'])) {
                    $resJurnal = $this->Control_do_jurnal_model->simpan($prepJurnal, $this->auth->user_id());
                    if (!$resJurnal['ok']) {
                        log_message('error', 'Jurnal JV025 Confirm DO ' . $post['id_do'] . ': ' . $resJurnal['message']);
                        $response['msg'] = 'DO Berhasil Dikonfirmasi, tetapi jurnal JV025 gagal dibuat: ' . $resJurnal['message'];
                    } elseif ($resJurnal['nomor'] !== '') {
                        $response['msg'] = 'DO Berhasil Dikonfirmasi! Jurnal ' . $resJurnal['nomor'] . ' dibuat.';
                    }
                }
            }
        } catch (Exception $e) {
            $this->db->trans_rollback();
            $response = ['status' => 0, 'msg' => $e->getMessage()];
        }

        echo json_encode($response);
    }

    /**
     * Helper private function untuk mengurangi duplikasi code insert stock
     */
    private function _insert_new_stock($base_stock, $qty, $qty_sheet = 0, $gudang_id)
    {
        if ($qty <= 0) return;

        // $data = $base_stock;
        // unset($data['id_stock']); // Hapus ID lama agar auto-increment

        $data['id_category3'] = $base_stock['id_category3'];
        $data['nama_material'] = $base_stock['nama_material'];
        $data['width'] = $base_stock['width'];
        $data['length'] = $base_stock['length'];
        $data['id_bentuk'] = $base_stock['id_bentuk'];
        $data['lotno'] = $base_stock['lotno'];
        $data['weight'] = $qty;
        $data['no_po'] = $base_stock['no_po'];
        $data['id_incoming'] = $base_stock['id_incoming'];
        $data['lot_slitting'] = $base_stock['lot_slitting'];
        $data['sisa_potongan'] = $base_stock['sisa_potongan'];
        $data['detail_potongan'] = $base_stock['detail_potongan'];
        $data['keterangan'] = $base_stock['keterangan'];
        $data['id_roll'] = $base_stock['id_roll'];
        $data['panjang'] = $base_stock['panjang'];
        $data['actual_berat'] = $base_stock['actual_berat'];
        $data['no_surat'] = $base_stock['no_surat'];
        $data['customer'] = $base_stock['customer'];
        $data['costbook'] = $base_stock['costbook'];
        $data['id_dt_spkmarketing'] = $base_stock['id_dt_spkmarketing'];
        $data['harga_deal'] = $base_stock['harga_deal'];
        $data['tipe_material'] = $base_stock['tipe_material'];
        $data['thickness'] = $base_stock['thickness'];
        $data['qty']        = 1;
        $data['sisa_spk']   = $qty;
        $data['totalweight'] = $qty;
        $data['id_gudang']  = $gudang_id;
        $data['status_do']  = 'OPN';
        $data['aktif']      = 'Y';
        $data['qty_sheet']  = $qty_sheet;
        $data['created_by'] = $this->auth->user_id();
        $data['created_on'] = date('Y-m-d H:i:s');

        return $this->db->insert('stock_material', $data);
    }

    public function save_confirm_data_scrap()
    {
        if (!$this->input->is_ajax_request()) {
            exit('No direct script access allowed');
        }

        $post = $this->input->post();
        $do_detail = $this->control_do_model->do_detail_scrap($post['id_do']);

        $this->db->trans_begin();

        try {
            $no = 0;
            foreach ($do_detail as $item_do_detail) {
                $no++;

                if (!isset($post['detail'][$no])) continue;

                $d = $post['detail'][$no];
                $qty_in = (float) str_replace(',', '', $d['qty_in']);
                $qty_in_sheet = 0;
                if (isset($d['qty_in_sheet'])) {
                    $qty_in_sheet = (float) str_replace(',', '', $d['qty_in_sheet']);
                }
                $qty_fg = (float) str_replace(',', '', $d['qty_fg']);
                $qty_fg_sheet = 0;
                if (isset($d['qty_fg_sheet'])) {
                    $qty_fg_sheet = (float) str_replace(',', '', $d['qty_fg_sheet']);
                }
                $qty_ng = (float) str_replace(',', '', $d['qty_ng']);
                $qty_ng_sheet = 0;
                if (isset($d['qty_ng_sheet'])) {
                    $qty_ng_sheet = (float) str_replace(',', '', $d['qty_ng_sheet']);
                }

                // Ambil data stock (sebagai array untuk konsistensi)
                $get_stock = $this->db->get_where('stock_material', ['id_stock' => $item_do_detail->id_stock])->row_array();

                if (!$get_stock) {
                    throw new Exception("Data stock tidak ditemukan untuk ID: " . $item_do_detail->id_stock);
                }

                if ($get_stock['qty_sheet'] > 0 && ($qty_ng > 0 || $qty_fg > 0)) {
                    $this->db->select('a.total_weight');
                    $this->db->from('ms_inventory_category3 a');
                    $this->db->where('a.id_category3', $get_stock['id_category3']);
                    $get_material = $this->db->get()->row();
                    $total_weight = $get_material->total_weight;

                    $qty_sheet = $qty_in_sheet;

                    $this->db->update('stock_material', ['qty_sheet' => $qty_sheet], ['id_stock' => $item_do_detail->id_stock]);
                }

                // 1. Insert ke dt_do_confirm_scrap
                $arr_do_confirm = [
                    'id_detail_do' => $item_do_detail->id,
                    'qty_do'       => $item_do_detail->weight_mat,
                    'qty_in'       => $qty_in,
                    'qty_in_sheet' => $qty_in_sheet,
                    'qty_fg'       => $qty_fg,
                    'qty_fg_sheet' => $qty_fg_sheet,
                    'qty_ng'       => $qty_ng,
                    'qty_ng_sheet' => $qty_ng_sheet,
                    'created_by'   => $this->auth->user_id(),
                    'created_at'   => date('Y-m-d H:i:s')
                ];
                $this->db->insert('dt_do_confirm_scrap', $arr_do_confirm);

                // 2. Update dt_delivery_order_child_scrap
                $arr_do_in_ng = [
                    'qty_in' => ($item_do_detail->qty_in + $qty_in),
                    'qty_in_sheet' => ($item_do_detail->qty_in_sheet + $qty_in_sheet),
                    'qty_fg' => ($item_do_detail->qty_fg + $qty_fg),
                    'qty_fg_sheet' => ($item_do_detail->qty_fg_sheet + $qty_fg_sheet),
                    'qty_ng' => ($item_do_detail->qty_ng + $qty_ng),
                    'qty_ng_sheet' => ($item_do_detail->qty_ng_sheet + $qty_ng_sheet)
                ];
                $this->db->update('dt_delivery_order_child_scrap', $arr_do_in_ng, ['id' => $item_do_detail->id]);

                // 3. Insert stock baru (Reuse helper function di bawah)
                $this->_process_stock_scrap($get_stock, $qty_fg, $qty_fg_sheet, '3'); // Gudang FG
                $this->_process_stock_scrap($get_stock, $qty_ng, $qty_ng_sheet, '6'); // Gudang NG

                // 4. Update Stock Lama (Mark as CLS)
                $arr_stock_old = [
                    'status_do'   => 'CLS',
                    'sisa_spk'    => ($get_stock['sisa_spk'] - $qty_in),
                    'total_kirim' => $qty_in,
                    'deleted'     => '1',
                    'aktif'       => 'N',
                    'no_kirim'    => $item_do_detail->id_delivery_order
                ];
                $this->db->update('stock_material', $arr_stock_old, ['id_stock' => $item_do_detail->id_stock]);
            }

            // 5. Update Header DO
            $this->db->update('tr_delivery_order', [
                'status_approve' => '1',
                'status_date'    => date('Y-m-d H:i:s'),
                'status_by'      => $this->auth->user_id()
            ], ['id_delivery_order' => $post['id_do']]);

            if ($this->db->trans_status() === FALSE) {
                $this->db->trans_rollback();
                $response = ['status' => 0, 'msg' => 'Gagal konfirmasi Scrap.'];
            } else {
                $this->db->trans_commit();
                $response = ['status' => 1, 'msg' => 'Scrap DO has been Confirmed!'];
            }
        } catch (Exception $e) {
            $this->db->trans_rollback();
            $response = ['status' => 0, 'msg' => $e->getMessage()];
        }

        echo json_encode($response);
    }

    /**
     * Helper untuk insert stock baru agar DRY (Don't Repeat Yourself)
     */
    private function _process_stock_scrap($base_stock, $qty, $qty_sheet, $gudang_id)
    {
        if ($qty <= 0) return;

        $new_stock = $base_stock;
        unset($new_stock['id_stock']); // ID baru auto-increment

        $new_stock['qty']        = $qty;
        $new_stock['sisa_spk']   = $qty;
        $new_stock['id_gudang']  = $gudang_id;
        $new_stock['status_do']  = 'OPN';
        $new_stock['aktif']      = 'Y';
        $new_stock['qty_sheet']  = $qty_sheet;
        $new_stock['created_by'] = $this->auth->user_id();
        $new_stock['created_on'] = date('Y-m-d H:i:s');

        return $this->db->insert('stock_material', $new_stock);
    }

    public function download_excel()
    {
        $this->auth->restrict($this->viewPermission);

        // Pakai filter & query yang sama persis dengan grid (get_data_control_do)
        $this->_filter_control_do($this->_get_filter_params('get'));
        $this->db->select('a.*, b.name_customer');
        $this->db->group_by('a.id_delivery_order');
        $this->db->order_by('a.id_delivery_order', 'desc');
        $get_data_control_do = $this->db->get()->result();

        // Total per DO (sama dengan yang tampil di grid)
        $arr_totals = [];
        foreach ($get_data_control_do as $do_item) {
            $arr_totals[$do_item->id_delivery_order] = $this->control_do_model->get_total_do($do_item->id_delivery_order);
        }

        $data = [
            'data_control_do' => $get_data_control_do,
            'arr_totals' => $arr_totals
        ];
        $this->load->view('download_excel', $data);
    }

    public function download_excel_scrap()
    {
        $this->auth->restrict($this->viewPermission);

        $tahun = $this->input->get('tahun', true);
        $bulan = $this->input->get('bulan', true);
        $no_do = $this->input->get('no_do', true);
        $no_spk = $this->input->get('no_spk', true);
        $customer = $this->input->get('customer', true);

        $this->db->select('a.*, c.name_customer');
        $this->db->from('tr_delivery_order a');
        $this->db->join('dt_delivery_order_child_scrap b', 'b.id_delivery_order = a.id_delivery_order');
        $this->db->join('master_customers c', 'c.id_customer = a.id_customer', 'left');
        $this->db->where('a.deleted', null);
        $this->db->where('a.close_do', null);
        if (!empty($tahun)) {
            $this->db->where('YEAR(a.tgl_delivery_order)', $tahun);
        }
        if (!empty($bulan)) {
            $this->db->where('MONTH(a.tgl_delivery_order)', $bulan);
        }
        if (!empty($no_do)) {
            $this->db->where('a.no_surat', $no_do);
        }
        if (!empty($no_spk)) {
            $this->db->where('a.no_spk_marketing', $no_spk);
        }
        if (!empty($customer)) {
            $this->db->where('a.id_customer', $customer);
        }
        $search = $this->input->get('search', true);
        if (!empty($search)) {
            $this->db->group_start();
            $this->db->like('a.tgl_delivery_order', $search, 'both');
            $this->db->or_like('a.no_surat', $search, 'both');
            $this->db->or_like('a.no_spk_marketing', $search, 'both');
            $this->db->or_like('c.name_customer', $search, 'both');
            $this->db->group_end();
        }
        $this->db->group_by('a.id_delivery_order');
        $get_data_control_do = $this->db->get()->result();

        $arr_totals = [];
        foreach ($get_data_control_do as $do_item) {
            $arr_totals[$do_item->id_delivery_order] = $this->control_do_model->get_total_do_scrap($do_item->id_delivery_order);
        }

        $data = [
            'data_control_do' => $get_data_control_do,
            'arr_totals' => $arr_totals
        ];
        $this->load->view('download_excel_scrap', $data);
    }

    /**
     * Ambil parameter filter dari request (POST untuk grid, GET untuk download)
     */
    private function _get_filter_params($method = 'post')
    {
        $search = $this->input->$method('search', true);
        if (is_array($search)) {
            $search = isset($search['value']) ? $search['value'] : null;
        }

        return [
            'tahun'    => $this->input->$method('tahun', true),
            'bulan'    => $this->input->$method('bulan', true),
            'no_do'    => $this->input->$method('no_do', true),
            'no_spk'   => $this->input->$method('no_spk', true),
            'customer' => $this->input->$method('customer', true),
            'search'   => $search
        ];
    }

    private function _filter_control_do($params = null)
    {
        if ($params === null) {
            $params = $this->_get_filter_params('post');
        }
        $tahun       = $params['tahun'];
        $bulan       = $params['bulan'];
        $no_do       = $params['no_do'];
        $no_spk      = $params['no_spk'];
        $customer    = $params['customer'];
        $searchValue = $params['search'];

        $this->db->from('tr_delivery_order a');
        $this->db->join('master_customers b', 'b.id_customer = a.id_customer');
        $this->db->where('a.deleted', null);
        $this->db->where('a.close_do', null);

        if (!empty($tahun))    $this->db->where('YEAR(a.tgl_delivery_order)', $tahun);
        if (!empty($bulan))    $this->db->where('MONTH(a.tgl_delivery_order)', $bulan);
        if (!empty($no_do))    $this->db->where('a.no_surat', $no_do);
        if (!empty($no_spk))   $this->db->where('a.no_spk_marketing', $no_spk);
        if (!empty($customer)) $this->db->where('a.id_customer', $customer);

        if (!empty($searchValue)) {
            $this->db->group_start();
            $this->db->like('a.tgl_delivery_order', $searchValue);
            $this->db->or_like('a.no_surat', $searchValue);
            $this->db->or_like('a.no_spk_marketing', $searchValue);
            $this->db->or_like('b.name_customer', $searchValue);
            $this->db->group_end();
        }
    }

    public function get_data_control_do()
    {
        $draw   = intval($this->input->post('draw', true));
        $length = $this->input->post('length', true);
        $start  = $this->input->post('start', true);

        // 1. Hitung Total Filtered
        $this->_filter_control_do();
        $this->db->group_by('a.id_delivery_order');
        $count_filter = $this->db->get()->num_rows();

        // 2. Hitung Total All (Tanpa Filter Search)
        // Opsional: Jika recordsTotal ingin benar-benar data tanpa filter search
        $this->db->where('deleted', null)->where('close_do', null);
        $count_all = $this->db->count_all_results('tr_delivery_order');

        // 3. Ambil Data Real
        $this->_filter_control_do();
        $this->db->select('a.*, b.name_customer');
        $this->db->group_by('a.id_delivery_order');
        $this->db->order_by('a.id_delivery_order', 'desc');
        $this->db->limit($length, $start);
        $get_data = $this->db->get()->result();

        $hasil = array(); // PHP 5.6 aman pakai array() atau []
        $no = $start;

        foreach ($get_data as $item) {
            $no++;

            // Cek status detail DO
            $get_do_detail = $this->db->get_where('dt_delivery_order_child', array(
                'id_delivery_order' => $item->id_delivery_order,
                'qty_in <=' => 0,
                'qty_fg <=' => 0,
                'qty_ng <=' => 0
            ))->num_rows();

            $total = $this->control_do_model->get_total_do($item->id_delivery_order);

            // Fallback untuk PHP 5.6 (karena belum ada ??)
            $q_order   = isset($total->total_do) ? $total->total_do : 0;
            $q_sheet   = isset($total->total_sheet) ? $total->total_sheet : 0;
            $q_deliv   = isset($total->total_delivered) ? $total->total_delivered : 0;
            $q_deliv_s = isset($total->total_delivered_sheet) ? $total->total_delivered_sheet : 0;
            $q_fg      = isset($total->total_fg) ? $total->total_fg : 0;
            $q_fg_s    = isset($total->total_fg_sheet) ? $total->total_fg_sheet : 0;
            $q_ng      = isset($total->total_ng) ? $total->total_ng : 0;
            $q_ng_s    = isset($total->total_ng_sheet) ? $total->total_ng_sheet : 0;

            // Logika Button
            $btn = '<button type="button" class="btn btn-sm btn-info view_control_do" data-id="' . $item->id_delivery_order . '"><i class="fa fa-eye"></i></button>';
            if (has_permission($this->managePermission) && $get_do_detail > 0) {
                $btn = '<button type="button" class="btn btn-sm btn-success confirm_do" data-id="' . $item->id_delivery_order . '" title="Confirm DO"><i class="fa fa-check"></i></button>';
            }

            $hasil[] = array(
                'no'                 => $no,
                'tanggal_do'         => date('d F Y', strtotime($item->tgl_delivery_order)),
                'no_do'              => $item->no_surat,
                'spk_marketing'      => $item->no_spk_marketing,
                'customer'           => $item->name_customer,
                'qty_order'          => number_format($q_order, 2),
                'qty_order_sheet'    => number_format($q_sheet, 2),
                'qty_delivery'       => number_format($q_deliv, 2),
                'qty_delivery_sheet' => number_format($q_deliv_s, 2),
                'qty_fg'             => number_format($q_fg, 2),
                'qty_fg_sheet'       => number_format($q_fg_s, 2),
                'qty_ng'             => number_format($q_ng, 2),
                'qty_ng_sheet'       => number_format($q_ng_s, 2),
                'balance'            => number_format($q_ng, 2),
                'option'             => $btn
            );
        }

        echo json_encode(array(
            'draw'            => $draw,
            'recordsTotal'    => $count_all,
            'recordsFiltered' => $count_filter,
            'data'            => $hasil
        ));
    }

    public function get_data_control_do_scrap()
    {
        $draw = intval($this->input->post('draw', true));
        $length = $this->input->post('length', true);
        $start = $this->input->post('start', true);
        $search = $this->input->post('search', true)['value'];

        $tahun = $this->input->post('tahun', true);
        $bulan = $this->input->post('bulan', true);
        $no_do = $this->input->post('no_do', true);
        $no_spk = $this->input->post('no_spk', true);
        $customer = $this->input->post('customer', true);

        $this->db->select('a.id_delivery_order');
        $this->db->from('tr_delivery_order a');
        $this->db->join('dt_delivery_order_child_scrap b', 'b.id_delivery_order = a.id_delivery_order');
        $this->db->join('master_customers c', 'c.id_customer = a.id_customer', 'left');
        // $this->db->join('tr_invoice d', 'd.no_do = a.no_surat', 'left');
        $this->db->where('a.deleted', null);
        $this->db->where('a.close_do', null);
        // $this->db->where('d.no_invoice', null);
        if (!empty($tahun)) {
            $this->db->where('YEAR(a.tgl_delivery_order)', $tahun);
        }
        if (!empty($bulan)) {
            $this->db->where('MONTH(a.tgl_delivery_order)', $bulan);
        }
        if (!empty($no_do)) {
            $this->db->where('a.no_surat', $no_do);
        }
        if (!empty($no_spk)) {
            $this->db->where('a.no_spk_marketing', $no_spk);
        }
        if (!empty($customer)) {
            $this->db->where('a.id_customer', $customer);
        }
        $this->db->group_by('a.id_delivery_order');
        $count_all = $this->db->get()->num_rows();

        $this->db->select('a.id_delivery_order');
        $this->db->from('tr_delivery_order a');
        $this->db->join('dt_delivery_order_child_scrap b', 'b.id_delivery_order = a.id_delivery_order');
        $this->db->join('master_customers c', 'c.id_customer = a.id_customer', 'left');
        // $this->db->join('tr_invoice d', 'd.no_do = a.no_surat', 'left');
        $this->db->where('a.deleted', null);
        $this->db->where('a.close_do', null);
        // $this->db->where('d.no_invoice', null);

        if (!empty($tahun)) {
            $this->db->where('YEAR(a.tgl_delivery_order)', $tahun);
        }
        if (!empty($bulan)) {
            $this->db->where('MONTH(a.tgl_delivery_order)', $bulan);
        }
        if (!empty($no_do)) {
            $this->db->where('a.no_surat', $no_do);
        }
        if (!empty($no_spk)) {
            $this->db->where('a.no_spk_marketing', $no_spk);
        }
        if (!empty($customer)) {
            $this->db->where('a.id_customer', $customer);
        }

        if (!empty($search)) {
            $this->db->group_start();
            $this->db->like('a.tgl_delivery_order', $search, 'both');
            $this->db->or_like('a.no_surat', $search, 'both');
            $this->db->or_like('a.no_spk_marketing', $search, 'both');
            $this->db->or_like('c.name_customer', $search, 'both');
            $this->db->group_end();
        }
        $this->db->group_by('a.id_delivery_order');

        $count_filter = $this->db->get()->num_rows();

        $this->db->select('a.*, c.name_customer');
        $this->db->from('tr_delivery_order a');
        $this->db->join('dt_delivery_order_child_scrap b', 'b.id_delivery_order = a.id_delivery_order');
        $this->db->join('master_customers c', 'c.id_customer = a.id_customer', 'left');
        // $this->db->join('tr_invoice d', 'd.no_do = a.no_surat', 'left');
        $this->db->where('a.deleted', null);
        $this->db->where('a.close_do', null);
        // $this->db->where('d.no_invoice', null);

        if (!empty($tahun)) {
            $this->db->where('YEAR(a.tgl_delivery_order)', $tahun);
        }
        if (!empty($bulan)) {
            $this->db->where('MONTH(a.tgl_delivery_order)', $bulan);
        }
        if (!empty($no_do)) {
            $this->db->where('a.no_surat', $no_do);
        }
        if (!empty($no_spk)) {
            $this->db->where('a.no_spk_marketing', $no_spk);
        }
        if (!empty($customer)) {
            $this->db->where('a.id_customer', $customer);
        }

        if (!empty($search)) {
            $this->db->group_start();
            $this->db->like('a.tgl_delivery_order', $search, 'both');
            $this->db->or_like('a.no_surat', $search, 'both');
            $this->db->or_like('a.no_spk_marketing', $search, 'both');
            $this->db->or_like('c.name_customer', $search, 'both');
            $this->db->group_end();
        }
        $this->db->group_by('a.id_delivery_order');
        $this->db->limit($length, $start);

        $get_data = $this->db->get()->result();

        $no = (0 + $start);
        $hasil = [];

        foreach ($get_data as $item) :
            $no++;

            $this->db->select('a.id');
            $this->db->from('dt_delivery_order_child_scrap a');
            $this->db->where('a.id_delivery_order', $item->id_delivery_order);
            $this->db->where('a.qty_in <=', 0);
            $this->db->where('a.qty_fg <=', 0);
            $this->db->where('a.qty_ng <=', 0);
            $get_do_detail = $this->db->get()->num_rows();

            $get_total = $this->control_do_model->get_total_do_scrap($item->id_delivery_order);

            $total_do = (!empty($get_total->total_do)) ? $get_total->total_do : 0;
            $total_do_sheet = (!empty($get_total->total_sheet)) ? $get_total->total_sheet : 0;
            $total_delivered = (!empty($get_total->total_delivered)) ? $get_total->total_delivered : 0;
            $total_delivered_sheet = (!empty($get_total->total_delivered_sheet)) ? $get_total->total_delivered_sheet : 0;
            $total_fg = (!empty($get_total->total_fg)) ? $get_total->total_fg : 0;
            $total_fg_sheet = (!empty($get_total->total_fg_sheet)) ? $get_total->total_fg_sheet : 0;
            $total_ng = (!empty($get_total->total_ng)) ? $get_total->total_ng : 0;
            $total_ng_sheet = (!empty($get_total->total_ng_sheet)) ? $get_total->total_ng_sheet : 0;


            if (has_permission($this->managePermission) && $get_do_detail > 0) {
                $btn_confirm = '<button type="button" class="btn btn-sm btn-success confirm_do_scrap" data-id="' . $item->id_delivery_order . '" title="Confirm DO" ><i class="fa fa-check"></i></button>';
            } else {
                $btn_confirm = '<button type="button" class="btn btn-sm btn-info view_control_do_scrap" data-id="' . $item->id_delivery_order . '"><i class="fa fa-eye"></i></button>';
            }

            $hasil[] = [
                'no' => $no,
                'tanggal_do' => date('d F Y', strtotime($item->tgl_delivery_order)),
                'no_do' => $item->no_surat,
                'spk_marketing' => $item->no_spk_marketing,
                'customer' => $item->name_customer,
                'qty_order' => number_format($total_do, 2),
                'qty_order_sheet' => number_format($total_do_sheet, 2),
                'qty_delivery' => number_format($total_delivered, 2),
                'qty_delivery_sheet' => number_format($total_delivered_sheet, 2),
                'qty_fg' => number_format($total_fg, 2),
                'qty_fg_sheet' => number_format($total_fg_sheet, 2),
                'qty_ng' => number_format($total_ng, 2),
                'qty_ng_sheet' => number_format($total_ng_sheet, 2),
                'option' => $btn_confirm
            ];
        endforeach;

        $response = [
            'draw' => $draw,
            'recordsTotal' => $count_all,
            'recordsFiltered' => $count_filter,
            'data' => $hasil
        ];

        echo json_encode($response);
    }

    public function view_control_do()
    {
        $id = $this->input->get('id', true);

        $get_do_detail = $this->control_do_model->do_detail($id);
        $type_sheet = $this->control_do_model->check_sheet_mat($id);

        $data = [
            'do_detail' => $get_do_detail,
            'type_sheet' => $type_sheet
        ];

        $this->template->set($data);
        $this->template->render('view_confirm_do');
    }

    public function view_control_do_scrap()
    {
        $id = $this->input->get('id', true);

        $get_do_header = $this->db->get_where('tr_delivery_order', ['id_delivery_order' => $id])->row();

        $this->db->select('a.*');
        $this->db->from('dt_delivery_order_child_scrap a');
        $this->db->where('a.id_delivery_order', $id);
        $get_do_detail = $this->db->get()->result();

        $this->db->select('COUNT(a.id) as jum_sheet');
        $this->db->from('dt_delivery_order_child_scrap a');
        $this->db->join('ms_inventory_category3 b', 'b.id_category3 = a.id_material');
        $this->db->where('a.id_delivery_order', $id);
        $this->db->where('b.id_bentuk', 'B2000002');
        $get_jum_sheet = $this->db->get()->row();

        $type_sheet = (!empty($get_jum_sheet->jum_sheet)) ? $get_jum_sheet->jum_sheet : 0;

        $arr_qty_sheet = [];
        foreach ($get_do_detail as $item_do_detail) {
            $arr_qty_sheet[$item_do_detail->id] = $this->control_do_model->stock_sheet($item_do_detail->id_stock);
        }

        $data = [
            'do_header' => $get_do_header,
            'do_detail' => $get_do_detail,
            'jum_sheet' => $type_sheet,
            'qty_sheet' => $arr_qty_sheet
        ];

        $this->template->set($data);
        $this->template->render('view_confirm_do_scrap');
    }
}
