<?php
defined('BASEPATH') or exit('No direct script access allowed');

/* Pricelist Dasar + Approval (A5, 15 Des 2026) - mockup pricelist_dasar.html, pricelist_approval.html */
class Pricelist_dasar extends Admin_Controller
{
    protected $viewPermission    = 'Pricelist_Dasar.View';
    protected $managePermission  = 'Pricelist_Dasar.Manage';
    protected $approvePermission = 'Pricelist_Dasar.Approve';

    public function __construct()
    {
        parent::__construct();
        $this->load->model('pricelist_dasar/pricelist_model', 'pl');
        date_default_timezone_set('Asia/Bangkok');
    }

    private function _user()
    {
        return (string) $this->session->userdata('nm_lengkap') ?: (string) $this->session->userdata('id_user');
    }

    public function index()
    {
        $this->auth->restrict($this->viewPermission);
        $this->template->set('rows', $this->pl->daftar((string) $this->input->get('tipe')));
        $this->template->set('ftipe', (string) $this->input->get('tipe'));
        $this->template->set('can_manage', has_permission($this->managePermission));
        $this->template->title('Pricelist Dasar');
        $this->template->render('index');
    }

    public function buat()
    {
        $this->auth->restrict($this->managePermission);
        list($ok, $skip) = $this->pl->pilihan();
        $this->template->set('ok', $ok);
        $this->template->set('skip', $skip);
        $this->template->title('Buat Pricelist');
        $this->template->render('buat');
    }

    public function simpan()
    {
        $this->auth->restrict($this->managePermission);
        $mids = (array) $this->input->post('m');
        if (!$mids) {
            $this->session->set_flashdata('pl_err', 'Pilih minimal satu material.');
            redirect('pricelist_dasar/buat');
        }
        $id = $this->pl->buat($mids, $this->_user());
        redirect($id ? 'pricelist_dasar/detail/' . $id : 'pricelist_dasar');
    }

    public function detail($id = 0)
    {
        $this->auth->restrict($this->viewPermission);
        $p = $this->pl->get($id);
        if (!$p) {
            redirect('pricelist_dasar');
        }
        $this->template->set('p', $p);
        $ids = [];
        foreach ($p['appr'] as $a) {
            $ids = array_merge($ids, array_filter(explode(',', $a['setuju'])), array_filter(explode(',', $a['tolak'])));
        }
        $this->template->set('nm', $this->pl->nama_material(array_unique($ids)));
        $this->template->set('can_manage', has_permission($this->managePermission));
        $this->template->title('Detail Pricelist');
        $this->template->render('detail');
    }

    public function ajukan($id = 0)
    {
        $this->auth->restrict($this->managePermission);
        $this->pl->ajukan($id);
        redirect('pricelist_dasar/detail/' . (int) $id);
    }

    public function approval()
    {
        $this->auth->restrict($this->approvePermission);
        $this->template->set('rows', $this->pl->antrean());
        $this->template->title('Approval Pricelist');
        $this->template->render('approval');
    }

    public function periksa($id = 0)
    {
        $this->auth->restrict($this->approvePermission);
        $p = $this->pl->get($id);
        if (!$p) {
            redirect('pricelist_dasar/approval');
        }
        $p['lines'] = array_values(array_filter($p['lines'], function ($l) { return $l['status'] === 'DIAJUKAN'; }));
        foreach ($p['lines'] as &$l) {
            $r = $this->pl->dirilis_pl($l['id_material']);
            $l['saat_ini'] = $r ? $r['bottom'] : null;
        }
        $this->template->set('p', $p);
        $this->template->title('Periksa Pricelist');
        $this->template->render('periksa');
    }

    public function keputusan($id = 0)
    {
        $this->auth->restrict($this->approvePermission);
        $dec = [];
        foreach ((array) $this->input->post('semua') as $mid) {
            $dec[$mid] = false;
        }
        foreach ((array) $this->input->post('s') as $mid) {
            $dec[$mid] = true;
        }
        $this->pl->putuskan($id, $dec, (string) $this->input->post('cat'), $this->_user());
        redirect('pricelist_dasar/approval');
    }
}
