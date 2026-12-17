<?php
defined('BASEPATH') or exit('No direct script access allowed');

/*
 * Flow Process & Cycletime - Product Costing Tahap A3 (15 Des 2026), mockup specs/ui-mockup/flow_process.html.
 * Proses per material: Cost Centre, Nama Proses, Cycletime (menit/Kg), Man Power, Machine (Asset kategori Machine).
 * Informasi saja; tidak ikut menghitung costing.
 */
class Flow_process extends Admin_Controller
{
    protected $viewPermission   = 'Flow_Process.View';
    protected $managePermission = 'Flow_Process.Manage';

    public function __construct()
    {
        parent::__construct();
        $this->load->model('flow_process/flow_process_model', 'fp');
        date_default_timezone_set('Asia/Bangkok');
    }

    private function _json($d)
    {
        $this->output->set_content_type('application/json')->set_output(json_encode($d));
    }

    public function index()
    {
        $this->auth->restrict($this->viewPermission);
        $this->template->set('rows', $this->fp->daftar());
        $this->template->set('tanpa', has_permission($this->managePermission) ? $this->fp->material_tanpa_flow() : []);
        $this->template->set('can_manage', has_permission($this->managePermission));
        $this->template->title('Flow Process & Cycletime');
        $this->template->render('index');
    }

    public function lihat()
    {
        $this->auth->restrict($this->viewPermission);
        $id = (string) $this->input->post('id');
        $m = $this->fp->material($id);
        $this->_json(['status' => $m ? 1 : 0, 'nama' => $m ? $m['nama'] : '', 'rows' => $m ? $this->fp->rows($id) : []]);
    }

    public function edit($id = '')
    {
        $this->auth->restrict($this->managePermission);
        $m = $this->fp->material(urldecode($id));
        if (!$m) {
            show_404();
        }
        $this->template->set('m', $m);
        $this->template->set('rows', $this->fp->rows($m['id']));
        $this->template->set('mesin', $this->fp->mesin());
        $this->template->title('Flow Process');
        $this->template->render('form');
    }

    public function simpan()
    {
        $this->auth->restrict($this->managePermission);
        list($ok, $pesan) = $this->fp->simpan((string) $this->input->post('id'), (array) $this->input->post('rows'), $this->auth->user_name() ?: 'admin');
        if ($ok && function_exists('history')) {
            history('Save Flow Process ' . $this->input->post('id'));
        }
        $this->_json(['status' => $ok ? 1 : 0, 'pesan' => $pesan]);
    }
}
