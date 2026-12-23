<?php
defined('BASEPATH') or exit('No direct script access allowed');

/*
 * Price Reference Purchase - Product Costing Tahap A2 (15 Des 2026), mockup specs/ui-mockup/price_reference_purchase.html.
 * Harga acuan pembelian per material (Master Material Level 4), dikelompokkan per tipe Ferrous / Non Ferrous.
 * Last Purchase otomatis dari PO yang sudah incoming; Costing Price diinput (harus > Last Purchase).
 * Setiap simpan menurunkan Price Reference Costing otomatis.
 */
class Price_reference_purchase extends Admin_Controller
{
    protected $viewPermission   = 'Price_Reference_Costing.View';
    protected $managePermission = 'Price_Reference_Costing.Manage';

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
        $this->template->set('kurs', $this->pc->kurs_now());
        $this->template->set('mb', $this->pc->masa_berlaku());
        $this->template->set('opsi', Pc_model::$OPSI);
        $this->template->set('tipe', Pc_model::$TIPE);
        $this->template->set('can_manage', has_permission($this->managePermission));
        $this->template->title('Price Reference Purchase');
        $this->template->render('index');
    }

    public function data($tipe = '')
    {
        $this->auth->restrict($this->viewPermission);
        if (!isset(Pc_model::$TIPE[$tipe])) {
            return $this->_json(['rows' => []]);
        }
        $out = [];
        foreach ($this->pc->daftar_prp($tipe) as $r) {
            $d = $r['d'];
            $out[] = [
                'id' => $r['id'], 'nama' => $r['nama'], 'bentuk' => $r['bentuk'], 'maker' => $r['maker_t'],
                'lp' => $d && $d['lp_usd'] !== null ? (float) $d['lp_usd'] : null,
                'cp' => $d ? (float) $d['cp_usd'] : null, 'cp_rp' => $d ? (float) $d['cp_rp'] : null,
                'sd' => $d ? $d['sd'] : null, 'ked' => $r['kedaluwarsa'],
            ];
        }
        $this->_json(['rows' => $out]);
    }

    public function riwayat()
    {
        $this->auth->restrict($this->viewPermission);
        $m = $this->pc->material((string) $this->input->post('id'));
        if (!$m) {
            return $this->_json(['status' => 0, 'pesan' => 'Material tidak ditemukan.']);
        }
        $this->_json(['status' => 1, 'm' => ['nama' => $m['nama'], 'bentuk' => $m['bentuk'], 'maker' => $m['maker_t'], 'tipe' => Pc_model::$TIPE[$m['tipe']]],
            'rows' => $this->pc->riwayat_prp($m['id']), 'opsi' => array_map(function ($o) { return $o[0]; }, Pc_model::$OPSI)]);
    }

    public function form()
    {
        $this->auth->restrict($this->managePermission);
        $m = $this->pc->material((string) $this->input->post('id'));
        if (!$m) {
            return $this->_json(['status' => 0, 'pesan' => 'Material tidak ditemukan.']);
        }
        $riw = $this->pc->riwayat_prp($m['id']);
        $opsi = $this->pc->masa_berlaku()[$m['tipe']] ?? '1B';
        $kurs_semua = $this->pc->kurs_semua();
        $this->_json(['status' => 1, 'm' => ['id' => $m['id'], 'nama' => $m['nama'], 'bentuk' => $m['bentuk'], 'maker' => $m['maker_t'], 'tipe' => Pc_model::$TIPE[$m['tipe']]],
            'cur' => $riw ? $riw[0] : null, 'lp' => $this->pc->last_po($m['id']), 'kurs' => $kurs_semua['spot'],
            'kurs_semua' => $kurs_semua, 'opsi' => Pc_model::opsi_label($opsi), 'book' => $this->pc->bookprice($m['id']),
            'lme' => $this->pc->lme_material($m['id'])]);
    }

    public function simpan()
    {
        $this->auth->restrict($this->managePermission);
        $evidence = null;
        if (!empty($_FILES['evidence']['name'])) {
            $dir = './uploads/price_reference/';
            if (!is_dir($dir)) {
                mkdir($dir, 0755, true);
            }
            $this->load->library('upload');
            $this->upload->initialize(['upload_path' => $dir, 'allowed_types' => 'pdf|jpg|jpeg|png|xls|xlsx|doc|docx', 'max_size' => 10240, 'encrypt_name' => true]);
            if (!$this->upload->do_upload('evidence')) {
                return $this->_json(['status' => 0, 'pesan' => strip_tags($this->upload->display_errors('', ''))]);
            }
            $evidence = 'uploads/price_reference/' . $this->upload->data('file_name');
        }
        $id_material = (string) $this->input->post('id');
        list($ok, $pesan) = $this->pc->simpan_prp($id_material, str_replace(',', '', (string) $this->input->post('cp')),
            (string) $this->input->post('note'), $evidence, $this->auth->user_name() ?: 'admin');
        if ($ok) {
            if (function_exists('history')) {
                history('Update Price Reference Purchase ' . $id_material);
            }
            $m = $this->pc->material($id_material);
            $nm = $m ? $m['nama'] : $id_material;
            $penerima = $this->pc->penerima_notif();
            $now = date('Y-m-d H:i:s');
            $tgl = date('Y-m-d');
            foreach ($penerima as $uid) {
                $this->db->insert('pc_notifikasi', [
                    'id_user'    => $uid,
                    'jenis'      => 'PRICE_REF_UPDATE',
                    'id_material'=> $id_material,
                    'modul'      => 'Price Reference',
                    'link'       => 'price_reference_purchase',
                    'pesan'      => 'Price Reference Costing ' . $nm . ' diperbarui. Jalankan Update Costing untuk menghitung ulang.',
                    'dibaca'     => 0,
                    'tgl'        => $tgl,
                    'created_on' => $now,
                ]);
            }
        }
        $this->_json(['status' => $ok ? 1 : 0, 'pesan' => $pesan]);
    }

    public function set_masa()
    {
        $this->auth->restrict($this->managePermission);
        $tipe = (string) $this->input->post('tipe');
        $opsi = (string) $this->input->post('opsi');
        $n = $this->pc->set_masa_berlaku($tipe, $opsi, $this->auth->user_name() ?: 'admin');
        if ($n < 0) {
            return $this->_json(['status' => 0, 'pesan' => 'Tipe atau masa berlaku tidak valid.']);
        }
        $this->_json(['status' => 1, 'pesan' => 'Masa berlaku ' . Pc_model::$TIPE[$tipe] . ' diubah menjadi ' . Pc_model::opsi_label($opsi) . ' untuk ' . $n . ' material. Berlaku s/d dihitung ulang dan Price Reference Costing ikut diperbarui.']);
    }
}
