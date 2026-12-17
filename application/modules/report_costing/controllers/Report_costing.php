<?php
defined('BASEPATH') or exit('No direct script access allowed');

/* Report Costing Detail (A4, 15 Des 2026) - mockup specs/ui-mockup/report_costing.html */
class Report_costing extends Admin_Controller
{
    protected $viewPermission = 'Report_Costing.View';

    public function __construct()
    {
        parent::__construct();
        $this->load->model('product_costing/pc_model', 'pc');
    }

    public function index()
    {
        $this->auth->restrict($this->viewPermission);
        $this->template->set('mats', $this->pc->material_berhitung());
        $this->template->title('Report Costing Detail');
        $this->template->render('index');
    }

    public function rincian()
    {
        $this->auth->restrict($this->viewPermission);
        $this->output->set_content_type('application/json')->set_output(json_encode($this->pc->rincian((string) $this->input->post('id')) ?: ['m' => null]));
    }
}
