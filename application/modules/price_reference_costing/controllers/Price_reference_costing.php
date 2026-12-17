<?php
defined('BASEPATH') or exit('No direct script access allowed');

/*
 * Price Reference Costing - Product Costing Tahap A2 (15 Des 2026), mockup specs/ui-mockup/price_reference_costing.html.
 * Halaman baca saja: diturunkan otomatis dari Costing Price Purchase; masa berlaku mengikuti baris Purchase sumbernya.
 */
class Price_reference_costing extends Admin_Controller
{
    protected $viewPermission = 'Price_Reference_Costing.View';

    public function __construct()
    {
        parent::__construct();
        $this->load->model('product_costing/pc_model', 'pc');
        date_default_timezone_set('Asia/Bangkok');
    }

    private function _json($d)
    {
        $this->output->set_content_type('application/json')->set_output(json_encode($d));
    }

    public function index()
    {
        $this->auth->restrict($this->viewPermission);
        $this->template->set('rows', $this->pc->daftar_prc());
        $this->template->set('opsi', array_map(function ($o) { return $o[0]; }, Pc_model::$OPSI));
        $this->template->set('tipe', Pc_model::$TIPE);
        $this->template->title('Price Reference Costing');
        $this->template->render('index');
    }

    public function riwayat()
    {
        $this->auth->restrict($this->viewPermission);
        $m = $this->pc->material((string) $this->input->post('id'));
        $this->_json(['status' => $m ? 1 : 0, 'nama' => $m ? $m['nama'] : '', 'rows' => $m ? $this->pc->riwayat_prc($m['id']) : [], 'opsi' => array_map(function ($o) { return $o[0]; }, Pc_model::$OPSI)]);
    }
}
