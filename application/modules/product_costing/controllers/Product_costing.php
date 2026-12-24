<?php
defined('BASEPATH') or exit('No direct script access allowed');

/* Product Costing (A4, 15 Des 2026) - mockup specs/ui-mockup/product_costing.html. Tombol Update Costing menghitung semua material. */
class Product_costing extends Admin_Controller
{
    protected $viewPermission   = 'Product_Costing.View';
    protected $managePermission = 'Product_Costing.Manage';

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
        $this->template->set('can_manage', has_permission($this->managePermission));
        $this->template->set('tipe', Pc_model::$TIPE);
        $this->template->title('Product Costing');
        $this->template->render('index');
    }

    public function data()
    {
        $this->auth->restrict($this->viewPermission);
        $this->_json(['data' => $this->pc->daftar_costing((string) $this->input->post('tipe'))]);
    }

    public function update()
    {
        $this->auth->restrict($this->managePermission);
        $s = $this->pc->run_update((int) $this->session->userdata('id_user'));
        $this->_json($s === null ? ['status' => 0, 'msg' => 'Update Costing gagal disimpan.'] : ['status' => 1, 'sum' => $s]);
    }

    public function rincian()
    {
        $this->auth->restrict($this->viewPermission);
        $this->_json($this->pc->rincian((string) $this->input->post('id')) ?: ['m' => null]);
    }
}
