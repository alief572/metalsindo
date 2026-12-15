<?php
defined('BASEPATH') or exit('No direct script access allowed');

/*
 * Incoming dari ROS (Import) - Tahap 5 rencana ROS (2026-12-11), mengikuti mockup specs/ui-mockup/incoming_from_ros.html.
 * Gudang tidak input ulang packing list: coil, berat, pack tertarik dari ROS yang sudah Closed.
 * Tugas gudang: Receipt Date, gudang tujuan per pack/coil, status QC per coil, lalu Save Draft atau Save & Submit ke Finalize Incoming.
 * Salinan HFG sebelumnya (controllers/Incoming.php dkk.) tersimpan di git.
 */
class Incoming_from_ros extends Admin_Controller
{
    protected $viewPermission   = 'Incoming_From_ROS.View';
    protected $addPermission    = 'Incoming_From_ROS.Add';
    protected $managePermission = 'Incoming_From_ROS.Manage';
    protected $deletePermission = 'Incoming_From_ROS.Delete';

    public function __construct()
    {
        parent::__construct();
        $this->load->model('incoming_from_ros/incoming_from_ros_model', 'inc');
        date_default_timezone_set('Asia/Bangkok');
    }

    private function _json($data)
    {
        $this->output->set_content_type('application/json')->set_output(json_encode($data));
    }

    public function index()
    {
        $this->auth->restrict($this->viewPermission);
        $siap = $this->inc->db_siap();
        $this->template->set('db_siap', $siap);
        $this->template->set('jumlah', $siap ? $this->inc->count_status() : []);
        $this->template->title('Incoming dari ROS (Import)');
        $this->template->render('index');
    }

    public function data_list()
    {
        $this->auth->restrict($this->viewPermission);
        $tab = (string) $this->input->get('tab');
        $can = has_permission($this->managePermission);
        $label = [
            'open'      => '<span class="label label-default">Open</span>',
            'saved'     => '<span class="label label-warning">Saved (Draft)</span>',
            'submitted' => '<span class="label label-primary">Submitted</span>',
            'closed'    => '<span class="label label-success">Closed</span>',
        ];
        $data = [];
        foreach ($this->inc->daftar($tab) as $r) {
            $st  = $r['status_incoming'] ?: 'open';
            $id  = htmlspecialchars($r['id']);
            $url = base_url('incoming_from_ros');
            $btn = '<a class="btn btn-sm btn-primary" href="' . $url . '/view/' . rawurlencode($r['id']) . '" title="View"><i class="fa fa-eye"></i></a> ';
            if ($can && $st === 'open') {
                $btn = '<a class="btn btn-sm btn-success" href="' . $url . '/form/' . rawurlencode($r['id']) . '"><i class="fa fa-download"></i> Incoming</a> ';
            } elseif ($can && $st === 'saved') {
                $btn .= '<a class="btn btn-sm btn-warning" href="' . $url . '/form/' . rawurlencode($r['id']) . '"><i class="fa fa-pencil"></i> Edit Draft</a> '
                    . '<button type="button" class="btn btn-sm btn-success btnSubmit" data-id="' . $id . '"><i class="fa fa-send"></i> Submit</button>';
            }
            $info = $label[$st] ?? $st;
            if ($r['note_rev']) {
                $info .= '<br><small class="text-orange" title="' . htmlspecialchars($r['note_rev']) . '">Revisi: ' . htmlspecialchars(mb_strimwidth($r['note_rev'], 0, 45, '...')) . '</small>';
            }
            $data[] = [
                '<b style="white-space:nowrap">' . $id . '</b>',
                '<span style="white-space:nowrap">' . htmlspecialchars($r['no_po']) . '</span>',
                htmlspecialchars((string) $r['nm_supplier']),
                $r['closed_date'] ? date('d M Y', strtotime($r['closed_date'])) : '-',
                '<div class="text-right">' . number_format((int) $r['jml_coil']) . '</div>',
                '<div class="text-right">' . number_format((float) $r['nw'], 2) . '</div>',
                $info,
                '<div style="white-space:nowrap">' . $btn . '</div>',
            ];
        }
        $this->_json(['data' => $data]);
    }

    public function form($no_ros = '')
    {
        $this->auth->restrict($this->managePermission);
        $ros = $this->inc->get_ros($no_ros);
        if (!$ros) {
            show_404();
        }
        if (!in_array($ros['status_incoming'] ?: 'open', ['open', 'saved'], true)) {
            redirect('incoming_from_ros/view/' . rawurlencode($no_ros));
        }
        $this->template->set('ros', $ros);
        $this->template->set('coils', $this->inc->get_coils($no_ros));
        $this->template->set('gudang', $this->inc->list_gudang());
        $this->template->title(($ros['status_incoming'] === 'saved' ? 'Edit Draft Incoming' : 'Incoming Based on ROS') . ' - ' . $no_ros);
        $this->template->render('form');
    }

    public function view($no_ros = '')
    {
        $this->auth->restrict($this->viewPermission);
        $ros = $this->inc->get_ros($no_ros);
        if (!$ros) {
            show_404();
        }
        $coils = $this->inc->get_coils($no_ros);
        $this->template->set('ros', $ros);
        $this->template->set('coils', $coils);
        $this->template->set('packs', $this->inc->packs($coils));
        $this->template->title('View Incoming - ' . $no_ros);
        $this->template->render('view');
    }

    public function save()
    {
        $this->auth->restrict($this->managePermission);
        if (!$this->inc->db_siap()) {
            $this->_json(['status' => 0, 'msg' => 'Database belum siap: migrasi incoming_from_ros/migrations/001_incoming_from_ros.sql belum dijalankan.']);
            return;
        }
        $no_ros = (string) $this->input->post('no_ros');
        $ros = $this->inc->get_ros($no_ros);
        if (!$ros || !in_array($ros['status_incoming'] ?: 'open', ['open', 'saved'], true)) {
            $this->_json(['status' => 0, 'msg' => 'ROS tidak ditemukan atau sudah di-submit.']);
            return;
        }
        $tgl = (string) $this->input->post('tgl_incoming');
        if (!preg_match('/^\d{4}-\d{2}-\d{2}$/', $tgl) || strtotime($tgl) === false) {
            $this->_json(['status' => 0, 'msg' => 'Receipt Date wajib diisi.']);
            return;
        }
        if ($tgl > date('Y-m-d')) {
            $this->_json(['status' => 0, 'msg' => 'Receipt Date tidak boleh melebihi hari ini.']);
            return;
        }

        $file = null;
        if (!empty($_FILES['file_incoming']['name'])) {
            $dir = FCPATH . 'uploads/ros';
            if (!is_dir($dir)) {
                @mkdir($dir, 0775, true);
            }
            $this->load->library('upload', [
                'upload_path'   => './uploads/ros',
                'allowed_types' => 'pdf|jpg|jpeg|png|xls|xlsx|doc|docx',
                'max_size'      => 10240,
                'encrypt_name'  => true,
            ]);
            if (!$this->upload->do_upload('file_incoming')) {
                $this->_json(['status' => 0, 'msg' => 'Upload dokumen gagal: ' . strip_tags($this->upload->display_errors())]);
                return;
            }
            $file = 'uploads/ros/' . $this->upload->data('file_name');
        }

        $coil_in = [];
        $arr = json_decode((string) $this->input->post('coils_json'), true);
        foreach ((array) $arr as $c) {
            if (isset($c['id'])) {
                $coil_in[(string) $c['id']] = $c;
            }
        }
        list($ok, $msg) = $this->inc->simpan($ros, $tgl, $file, $coil_in, $this->input->post('submit') === '1', $this->auth->user_id());
        $this->_json(['status' => $ok ? 1 : 0, 'msg' => $msg, 'id' => $no_ros]);
    }

    public function submit()
    {
        $this->auth->restrict($this->managePermission);
        $ros = $this->inc->get_ros((string) $this->input->post('no_ros'));
        if (!$ros) {
            $this->_json(['status' => 0, 'msg' => 'ROS tidak ditemukan.']);
            return;
        }
        list($ok, $msg) = $this->inc->submit($ros, $this->auth->user_id());
        $this->_json(['status' => $ok ? 1 : 0, 'msg' => $msg]);
    }

    /** Label QR per coil (halaman cetak). */
    public function print_qr($no_ros = '')
    {
        $this->auth->restrict($this->viewPermission);
        $ros = $this->inc->get_ros($no_ros);
        if (!$ros) {
            show_404();
        }
        $coils = $this->inc->get_coils($no_ros);
        foreach ($coils as $i => $c) {
            $coils[$i]['qr'] = $this->inc->qr_svg($c['internal_code'] ?: $c['coil_no']);
        }
        $this->load->view('print_qr', ['ros' => $ros, 'coils' => $coils]);
    }

    /** Packing list dikelompokkan per gudang tujuan (halaman cetak). */
    public function print_pl($no_ros = '')
    {
        $this->auth->restrict($this->viewPermission);
        $ros = $this->inc->get_ros($no_ros);
        if (!$ros) {
            show_404();
        }
        $per = [];
        foreach ($this->inc->get_coils($no_ros) as $c) {
            $per[$c['nama_gudang'] ?: 'Belum ada gudang'][] = $c;
        }
        $this->load->view('print_pl', ['ros' => $ros, 'per' => $per]);
    }
}
