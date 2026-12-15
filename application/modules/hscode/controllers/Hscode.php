<?php
if (!defined('BASEPATH')) {
    exit('No direct script access allowed');
}

/*
 * Master HS Code.
 * Disalin dari aplikasi HFG lalu disesuaikan ke Metalsindo (Tahap 1 rencana ROS, 2026-12-10):
 * - negara asal dari master_country (bukan countries), view_hscode diganti tabel hscode langsung;
 * - kolom yang disimpan dibatasi (whitelist), angka kosong disimpan NULL;
 * - endpoint deleteOriginBm ditambahkan (dipanggil form untuk hapus Origin, BM, dan Requirement);
 * - write_log (fungsi HFG) hanya dipanggil bila tersedia.
 */
class Hscode extends Admin_Controller
{
    //Permission
    protected $viewPermission   = 'Hscode.View';
    protected $addPermission    = 'Hscode.Add';
    protected $managePermission = 'Hscode.Manage';
    protected $deletePermission = 'Hscode.Delete';

    // Kolom tabel hscode yang boleh diisi dari form
    private $kolom_teks  = ['local_code', 'origin_code', 'brand', 'lartas', 'ls', 'description', 'ppn', 'unit_cukai', 'uom', 'unit_bmad', 'unit_bmtp', 'status'];
    private $kolom_angka = ['bm_mfn', 'ppn_rate', 'ppn_bm', 'pph_api', 'pph_napi', 'cukai', 'kuota_internal', 'bmad', 'bmtp', 'bm_im', 'bk', 'dana_sawit', 'dhe_sda'];

    public function __construct()
    {
        parent::__construct();

        $this->load->model(array(
            'Hscode/Hscode_model'
        ));
        $this->template->title('Manage HS Code');

        date_default_timezone_set('Asia/Bangkok');
    }

    public function index()
    {
        $this->auth->restrict($this->viewPermission);
        $this->template->title('Master HS Code');
        $this->template->render('index');
    }

    public function data_side_hscode()
    {
        $this->auth->restrict($this->viewPermission);
        $this->Hscode_model->get_json_hscode();
    }

    public function add()
    {
        $this->auth->restrict($this->addPermission);

        $this->template->set([
            'countries' => $this->Hscode_model->get_countries(),
        ]);
        $this->template->title('Add HS Code');
        $this->template->render('add');
    }

    public function edit($id)
    {
        $this->auth->restrict($this->managePermission);
        $this->_render_form($id, 'edit');
    }

    public function view($id)
    {
        $this->auth->restrict($this->viewPermission);
        $this->_render_form($id, 'view');
    }

    private function _render_form($id, $mode)
    {
        $hs = $this->db->get_where('hscode', ['id' => $id])->row();
        if (!$hs) {
            show_404();
            return;
        }

        $ArrRQ = [];
        $requirements = $this->db->order_by('id', 'ASC')->get_where('hscode_requirement', ['hscode_id' => $hs->id])->result_array();
        foreach ($requirements as $rq) {
            $ArrRQ[$rq['type']][] = $rq;
        }

        $origins = $this->db->order_by('id', 'ASC')->get_where('hscode_origin', ['hscode_id' => $id])->result_array();
        foreach ($origins as &$origin) {
            $origin['details'] = $this->db->order_by('id', 'ASC')->get_where('hscode_bm_origin', ['hscode_origin_id' => $origin['id']])->result_array();
        }
        unset($origin);

        $data = [
            'hs'        => $hs,
            'def_ppn'   => $hs->ppn_rate ?? 0,
            'countries' => $this->Hscode_model->get_countries(),
            'ArrRQ'     => $ArrRQ,
            'origins'   => $origins,
            'materials' => $this->Hscode_model->get_materials_using($hs->id),
        ];
        if ($mode === 'view') {
            $data['results'] = ['mode' => 'view'];
        }

        $this->template->set($data);
        $this->template->title($mode === 'view' ? 'View HS Code' : 'Edit HS Code');
        $this->template->render('add');
    }

    public function save()
    {
        $post   = $this->input->post();
        $is_new = empty($post['id']);
        $this->auth->restrict($is_new ? $this->addPermission : $this->managePermission);

        if (trim($post['local_code'] ?? '') === '' || trim($post['origin_code'] ?? '') === '' || trim($post['description'] ?? '') === '') {
            echo json_encode(['status' => 0, 'msg' => 'Local Code, Origin Code, dan Description wajib diisi.']);
            return;
        }

        $data = [];
        foreach ($this->kolom_teks as $k) {
            if (array_key_exists($k, $post)) {
                $v = trim((string) $post[$k]);
                $data[$k] = ($v === '') ? null : $v;
            }
        }
        foreach ($this->kolom_angka as $k) {
            if (array_key_exists($k, $post)) {
                $v = str_replace(',', '', trim((string) $post[$k]));
                $data[$k] = ($v === '' || !is_numeric($v)) ? null : $v;
            }
        }
        if (empty($data['status'])) {
            $data['status'] = '1';
        }

        $data['id'] = $is_new ? $this->Hscode_model->generate_id() : $post['id'];
        $now  = date('Y-m-d H:i:s');
        $user = $this->auth->user_id();

        $this->db->trans_begin();

        if ($is_new) {
            $data['created_at'] = $data['modified_at'] = $now;
            $data['created_by'] = $data['modified_by'] = $user;
            $this->db->insert('hscode', $data);
        } else {
            // Kuota hanya bertambah lewat update_kuota, bukan dari form edit
            unset($data['kuota_internal']);
            $data['modified_at'] = $now;
            $data['modified_by'] = $user;
            $this->db->update('hscode', $data, ['id' => $data['id']]);
        }

        // BM With SKA: origin + rincian BM
        if (!empty($post['origin_bm']) && is_array($post['origin_bm'])) {
            foreach ($post['origin_bm'] as $originData) {
                if (empty($originData['country_id'])) {
                    continue;
                }
                $dataOrigin = [
                    'hscode_id' => $data['id'],
                    'origin_id' => $originData['country_id'],
                ];

                if (!empty($originData['id'])) {
                    $dataOrigin['modified_by'] = $user;
                    $dataOrigin['modified_at'] = $now;
                    $this->db->update('hscode_origin', $dataOrigin, ['id' => $originData['id'], 'hscode_id' => $data['id']]);
                    $originId = $originData['id'];
                } else {
                    $dataOrigin['created_by'] = $dataOrigin['modified_by'] = $user;
                    $dataOrigin['created_at'] = $dataOrigin['modified_at'] = $now;
                    $this->db->insert('hscode_origin', $dataOrigin);
                    $originId = $this->db->insert_id();
                }

                if (!empty($originData['details']) && is_array($originData['details'])) {
                    foreach ($originData['details'] as $detailData) {
                        $bm_value = str_replace(',', '', trim((string) ($detailData['bm_value'] ?? '')));
                        $dataDetail = [
                            'hscode_origin_id' => $originId,
                            'bm_name'          => trim((string) ($detailData['bm_name'] ?? '')),
                            'bm_value'         => ($bm_value === '' || !is_numeric($bm_value)) ? 0 : $bm_value,
                            'bm_document'      => trim((string) ($detailData['bm_document'] ?? '')),
                        ];
                        // Baris BM yang benar-benar kosong tidak disimpan
                        if ($dataDetail['bm_name'] === '' && $bm_value === '' && $dataDetail['bm_document'] === '' && empty($detailData['id'])) {
                            continue;
                        }

                        if (!empty($detailData['id'])) {
                            $dataDetail['modified_by'] = $user;
                            $dataDetail['modified_at'] = $now;
                            $this->db->update('hscode_bm_origin', $dataDetail, ['id' => $detailData['id']]);
                        } else {
                            $dataDetail['created_by'] = $dataDetail['modified_by'] = $user;
                            $dataDetail['created_at'] = $dataDetail['modified_at'] = $now;
                            $this->db->insert('hscode_bm_origin', $dataDetail);
                        }
                    }
                }
            }
        }

        // Document requirements (baris baru dan baris lama yang diedit)
        if (!empty($post['requirement']) && is_array($post['requirement'])) {
            foreach ($post['requirement'] as $rq) {
                $name = trim((string) ($rq['name'] ?? ''));
                if ($name === '' && empty($rq['id'])) {
                    continue;
                }
                $dataRq = [
                    'hscode_id'   => $data['id'],
                    'name'        => $name,
                    'description' => trim((string) ($rq['description'] ?? '')),
                    'type'        => in_array(($rq['type'] ?? ''), ['RQ1', 'RQ2']) ? $rq['type'] : 'RQ1',
                ];

                if (!empty($rq['id'])) {
                    $dataRq['modified_by'] = $user;
                    $dataRq['modified_at'] = $now;
                    $this->db->update('hscode_requirement', $dataRq, ['id' => $rq['id'], 'hscode_id' => $data['id']]);
                } else {
                    $dataRq['created_by'] = $dataRq['modified_by'] = $user;
                    $dataRq['created_at'] = $dataRq['modified_at'] = $now;
                    $this->db->insert('hscode_requirement', $dataRq);
                }
            }
        }

        if ($this->db->trans_status() === false) {
            $errorMsg = $this->db->error()['message'];
            $this->db->trans_rollback();
            $return = ['msg' => 'Failed save data HS Code. Please try again.', 'status' => 0];
            $this->_log('Save', 'Gagal simpan HS Code ' . $data['id'] . '. ' . $errorMsg, $data, 0);
        } else {
            $this->db->trans_commit();
            $return = ['msg' => 'Success Save data HS Code.', 'status' => 1];
            $this->_log('Save', 'Simpan HS Code ' . $data['id'] . ' (' . ($data['description'] ?? '') . ')', $data, 1);
        }
        echo json_encode($return);
    }

    public function update_kuota()
    {
        $this->auth->restrict($this->managePermission);
        $id = $this->input->post('id');
        $tambah_kuota = $this->input->post('tambah_kuota');

        if (empty($id) || !is_numeric($tambah_kuota) || (float) $tambah_kuota <= 0) {
            echo json_encode(['status' => 0, 'pesan' => 'Data tidak lengkap']);
            return;
        }

        $this->db->trans_begin();

        $this->db->set('kuota_internal', 'IFNULL(kuota_internal, 0) + ' . (float) $tambah_kuota, false);
        $this->db->set('modified_at', date('Y-m-d H:i:s'));
        $this->db->set('modified_by', $this->auth->user_id());
        $this->db->where('id', $id);
        $this->db->update('hscode');

        if ($this->db->trans_status() === false) {
            $this->db->trans_rollback();
            $this->_log('Update Kuota', 'Gagal tambah kuota HS ID: ' . $id, ['id' => $id, 'tambah_kuota' => $tambah_kuota], 0);
            echo json_encode(['status' => 0, 'pesan' => 'Gagal mengupdate kuota']);
        } else {
            $this->db->trans_commit();
            $this->_log('Update Kuota', 'Tambah kuota HS ID: ' . $id . ' sebesar ' . $tambah_kuota, ['id' => $id, 'tambah_kuota' => $tambah_kuota], 1);
            echo json_encode(['status' => 1, 'pesan' => 'Kuota berhasil ditambahkan']);
        }
    }

    /**
     * Hapus baris anak di form HS Code.
     * type = origin : hapus origin beserta semua BM-nya
     * type = bm     : hapus satu baris BM
     * type = rq     : hapus satu document requirement
     */
    public function deleteOriginBm()
    {
        $this->auth->restrict($this->managePermission);
        $id   = $this->input->post('id');
        $type = $this->input->post('type');

        if (empty($id) || !in_array($type, ['origin', 'bm', 'rq'])) {
            echo json_encode(['status' => '0', 'msg' => 'Data tidak lengkap']);
            return;
        }

        $this->db->trans_begin();
        if ($type === 'origin') {
            $this->db->delete('hscode_bm_origin', ['hscode_origin_id' => $id]);
            $this->db->delete('hscode_origin', ['id' => $id]);
        } elseif ($type === 'bm') {
            $this->db->delete('hscode_bm_origin', ['id' => $id]);
        } else {
            $this->db->delete('hscode_requirement', ['id' => $id]);
        }

        if ($this->db->trans_status() === false) {
            $this->db->trans_rollback();
            echo json_encode(['status' => '0', 'msg' => 'Failed delete data.']);
        } else {
            $this->db->trans_commit();
            $this->_log('Delete ' . $type, 'Hapus ' . $type . ' ID: ' . $id, ['id' => $id, 'type' => $type], 1);
            echo json_encode(['status' => '1', 'msg' => 'Data deleted.']);
        }
    }

    public function delete()
    {
        $this->auth->restrict($this->deletePermission);
        $id = $this->input->post('id');
        $data = $this->db->get_where('hscode', ['id' => $id])->row_array();

        $this->db->trans_begin();
        $this->db->update('hscode', ['status' => '0', 'deleted_at' => date('Y-m-d H:i:s'), 'deleted_by' => $this->auth->user_id()], ['id' => $id]);
        $errMsg = $this->db->error()['message'];
        if ($this->db->trans_status() === false) {
            $this->db->trans_rollback();
            $this->_log('Delete', 'Gagal delete HS Code ID: ' . $id, ['id' => $id], 0);
            $return = ['msg' => 'Failed delete data HS Codes. Please try again. ' . $errMsg, 'status' => 0];
        } else {
            $this->db->trans_commit();
            $this->_log('Delete', 'Delete HS Code ID: ' . $id . ' (' . ($data['description'] ?? '') . ')', ['id' => $id], 1);
            $return = ['msg' => 'Delete data HS Codes.', 'status' => 1];
        }
        echo json_encode($return);
    }

    // write_log() berasal dari aplikasi HFG dan belum ada di Metalsindo; dipanggil hanya bila tersedia.
    private function _log($aksi, $pesan, $payload, $status)
    {
        if (function_exists('write_log')) {
            write_log('Hscode', $aksi, $pesan, $payload, null, $status);
        }
    }
}
