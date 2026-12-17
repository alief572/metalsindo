<?php
defined('BASEPATH') or exit('No direct script access allowed');

/*
 * Master Rate Umum - Product Costing Tahap A1 (15 Des 2026), mockup specs/ui-mockup/master_rate_umum.html.
 * Rate Man Power, Machine, Consumable, FOH, Waste, Admin, Profit, Negotiation Allowance, Commission per tipe
 * (Non Ferrous / Ferrous), berversi.
 */
class Master_rate_umum extends Admin_Controller
{
    protected $viewPermission   = 'Master_Rate_Umum.View';
    protected $managePermission = 'Master_Rate_Umum.Manage';

    public function __construct()
    {
        parent::__construct();
        $this->load->model('master_rate_umum/master_rate_umum_model', 'mru');
        date_default_timezone_set('Asia/Bangkok');
    }

    public function index()
    {
        $this->auth->restrict($this->viewPermission);
        $this->template->set('versi', $this->mru->semua_versi());
        $this->template->set('el', Master_rate_umum_model::$EL);
        $this->template->set('tipe', Master_rate_umum_model::$TIPE);
        $this->template->set('can_manage', has_permission($this->managePermission));
        $this->template->title('Master Rate Umum');
        $this->template->render('index');
    }

    public function simpan()
    {
        $this->auth->restrict($this->managePermission);
        $user = $this->auth->user_name() ?: 'admin';
        list($ok, $pesan, $ver) = $this->mru->simpan((array) $this->input->post('rate'), $user);
        if ($ok && function_exists('history')) {
            history('Save Master Rate Umum v' . $ver);
        }
        $this->output->set_content_type('application/json')->set_output(json_encode(['status' => $ok ? 1 : 0, 'pesan' => $pesan]));
    }
}
