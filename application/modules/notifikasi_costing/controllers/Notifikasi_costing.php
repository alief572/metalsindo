<?php
defined('BASEPATH') or exit('No direct script access allowed');

/* Notifikasi Costing + lonceng header (A4, 15 Des 2026) - mockup notifikasi.html */
class Notifikasi_costing extends Admin_Controller
{
    protected $viewPermission = 'Notifikasi_Costing.View';

    public function __construct()
    {
        parent::__construct();
        date_default_timezone_set('Asia/Bangkok');
    }

    private function _uid()
    {
        $s = $this->session->userdata('app_session');
        return (int) ($s['id_user'] ?? 0);
    }

    private function _json($d)
    {
        $this->output->set_content_type('application/json')->set_output(json_encode($d));
    }

    public function index()
    {
        $this->auth->restrict($this->viewPermission);
        $rows = $this->db->order_by('id', 'DESC')->get_where('pc_notifikasi', ['id_user' => $this->_uid()])->result_array();
        $this->template->set('rows', $rows);
        $this->template->title('Notifikasi');
        $this->template->render('index');
    }

    /** Untuk lonceng: hanya butuh login */
    public function bell()
    {
        $u = $this->_uid();
        $n = (int) $this->db->where(['id_user' => $u, 'dibaca' => 0])->count_all_results('pc_notifikasi');
        $rows = $this->db->select('id, pesan, tgl, dibaca, link')->order_by('id', 'DESC')->limit(5)->get_where('pc_notifikasi', ['id_user' => $u])->result_array();
        $this->_json(['n' => $n, 'rows' => $rows]);
    }

    public function baca($id = 0)
    {
        $this->db->update('pc_notifikasi', ['dibaca' => 1], ['id' => (int) $id, 'id_user' => $this->_uid()]);
        $this->_json(['status' => 1]);
    }

    public function baca_semua()
    {
        $this->db->update('pc_notifikasi', ['dibaca' => 1], ['id_user' => $this->_uid()]);
        $this->_json(['status' => 1]);
    }
}
