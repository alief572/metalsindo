<?php
defined('BASEPATH') or exit('No direct script access allowed');

/*
 * Incoming Based on ROS (Import dan Lokal) - mengikuti mockup specs/ui-mockup/incoming_from_ros.html.
 * Gudang tidak input ulang packing list: pack, nomor, berat tertarik dari ROS yang sudah Closed.
 * Tugas gudang: Receipt Date, gudang tujuan + Nomor Lot + Customer (opsional) per pack, status QC, Qty Sheet per palet,
 * lalu Save Draft atau Submit. Update 15 Des 2026: satu langkah, Submit langsung membuat stok, qty PO diterima,
 * jurnal (JV007 Import / JV003 Lokal), dan kode incoming. Finalize Incoming tidak dipakai lagi.
 * Salah Submit tidak dibatalkan lewat aplikasi: user membuat Berita Acara untuk diperbaiki di database.
 * Salinan HFG sebelumnya (controllers/Incoming.php dkk.) tersimpan di git.
 */
class Incoming_from_ros extends Admin_Controller
{
    protected $viewPermission   = 'Incoming_From_ROS.View';
    protected $addPermission    = 'Incoming_From_ROS.Add';
    protected $managePermission = 'Incoming_From_ROS.Manage';
    protected $deletePermission = 'Incoming_From_ROS.Delete';
    protected $accPermission    = 'Incoming_From_ROS.Accounting';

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
            'submitted' => '<span class="label label-primary">Submitted (lama)</span>',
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
            } elseif ($can && in_array($st, ['saved', 'submitted'], true)) {
                $btn .= '<a class="btn btn-sm btn-warning" href="' . $url . '/form/' . rawurlencode($r['id']) . '"><i class="fa fa-pencil"></i> Edit Draft</a> '
                    . '<a class="btn btn-sm btn-success" href="' . $url . '/form/' . rawurlencode($r['id']) . '?submit=1"><i class="fa fa-check"></i> Submit</a>';
            }
            $info = $label[$st] ?? $st;
            if ($st === 'closed' && $r['no_incoming']) {
                $info .= '<br><small><b>' . htmlspecialchars($r['no_incoming']) . '</b></small>';
            }
            if ($r['note_rev']) {
                $info .= '<br><small class="text-orange" title="' . htmlspecialchars($r['note_rev']) . '">Revisi: ' . htmlspecialchars(mb_strimwidth($r['note_rev'], 0, 45, '...')) . '</small>';
            }
            $sj = trim((string) $r['no_sj_supplier']);
            $data[] = [
                '<b style="white-space:nowrap">' . $id . '</b><br><small>' . htmlspecialchars($r['tipe_po'] ?: 'Import') . '</small>',
                '<span style="white-space:nowrap">' . htmlspecialchars($r['no_po']) . '</span>',
                $sj !== '' ? htmlspecialchars($sj) : '<span class="text-muted">-</span>',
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
        if (!in_array($ros['status_incoming'] ?: 'open', ['open', 'saved', 'submitted'], true)) {
            redirect('incoming_from_ros/view/' . rawurlencode($no_ros));
        }
        $this->template->set('ros', $ros);
        $this->template->set('coils', $this->inc->get_coils($no_ros));
        $this->template->set('gudang', $this->inc->list_gudang());
        $this->template->set('customer', $this->inc->list_customer());
        $this->template->set('auto_submit', $this->input->get('submit') === '1');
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
        $acc = has_permission($this->accPermission);
        $this->template->set('ros', $ros);
        $this->template->set('coils', $coils);
        $this->template->set('packs', $this->inc->packs($coils));
        $this->template->set('acc', $acc);
        $this->template->set('per_gudang', $this->_per_gudang($coils));
        $jurnal = [];
        if ($acc && !empty($ros['no_jurnal_incoming'])) {
            $this->load->model('finalize_incoming/finalize_jurnal_model', 'fin_jurnal');
            $jurnal = $this->fin_jurnal->get_jurnal($ros['no_jurnal_incoming']);
        }
        $this->template->set('jurnal', $jurnal);
        $this->template->title('View Incoming - ' . $no_ros . ($ros['no_incoming'] ? ' (' . $ros['no_incoming'] . ')' : ''));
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
        if (!$ros || !in_array($ros['status_incoming'] ?: 'open', ['open', 'saved', 'submitted'], true)) {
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
        if ($ros['closed_date'] && $tgl < substr($ros['closed_date'], 0, 10)) {
            $this->_json(['status' => 0, 'msg' => 'Receipt Date tidak boleh sebelum tanggal Close ROS (' . date('d M Y', strtotime($ros['closed_date'])) . ').']);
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
        list($ok, $msg) = $this->inc->simpan($ros, $tgl, $file, $coil_in, $this->auth->user_id());
        if (!$ok || $this->input->post('submit') !== '1') {
            $this->_json(['status' => $ok ? 1 : 0, 'msg' => $msg, 'id' => $no_ros]);
            return;
        }
        $r = $this->_proses($no_ros, $tgl);
        $r['id'] = $no_ros;
        if (!$r['status']) {
            $r['msg'] = 'Draft tersimpan, tetapi Submit gagal: ' . $r['msg'];
        }
        $this->_json($r);
    }

    /**
     * Submit = langkah terakhir (dulu Finalize Incoming): stok masuk per coil/palet, qty PO diterima (QC OK),
     * jurnal JV007 (Import, D Inventory RM / K In Transit) atau JV003 (Lokal, D Inventory RM / K Unbilled Purchase IDR),
     * dan kode incoming terbit sekaligus.
     */
    private function _proses($no_ros, $tgl)
    {
        $this->load->model('finalize_incoming/finalize_incoming_model', 'fin');
        $this->load->model('finalize_incoming/finalize_jurnal_model', 'fin_jurnal');
        $ros = $this->fin->get_ros($no_ros);
        $prep = $this->fin->siapkan($ros, []);
        if (!$prep['ok']) {
            return ['status' => 0, 'msg' => $prep['msg']];
        }
        $lokal = ($ros['tipe_po'] ?? 'Import') === 'Lokal';
        // DP PO harus lunas (payment DP selesai) sebelum Incoming boleh di-submit
        $this->load->model('ros/ros_model');
        $dp = $this->ros_model->dp_status($ros['no_po']);
        if ($dp['ada_dp'] && !$dp['dibayar']) {
            return ['status' => 0, 'msg' => 'DP PO ' . $ros['no_po'] . ' belum lunas (' . implode(', ', $dp['belum']) . '). Selesaikan pembayaran DP dahulu sebelum Incoming.'];
        }
        $pj = $this->fin_jurnal->siapkan($prep['per_mat'], $ros['id'], $ros['no_po'], $lokal);
        if (!$pj['ok']) {
            return ['status' => 0, 'msg' => $pj['message']];
        }
        $nomor = $this->fin->nomor_incoming();
        $user  = $this->auth->user_id();

        // Jurnal dulu; bila transaksi incoming gagal, jurnal dihapus lagi (acc_javh MyISAM).
        $rj = $this->fin_jurnal->simpan($pj, $nomor['id_incoming'], $tgl, $user);
        if (!$rj['ok']) {
            return ['status' => 0, 'msg' => 'Jurnal ' . $this->fin_jurnal->kode . ' gagal: ' . $rj['message']];
        }
        list($ok, $msg) = $this->fin->simpan($ros, $prep, $nomor, $tgl, $rj['nomor'], $user, $this->auth->user_name());
        if (!$ok) {
            $this->fin_jurnal->hapus($rj['nomor']);
            return ['status' => 0, 'msg' => $msg];
        }
        // Akumulasi warehouse_stock dan kartu stok: sama dengan Incoming PO lokal.
        $this->load->model('incoming/Pr_model', 'inc_pr');
        $this->inc_pr->akumulasi_stock($nomor['id_incoming']);
        $this->inc_pr->kartu_stok($nomor['id_incoming']);

        return ['status' => 1, 'msg' => $msg . (has_permission($this->accPermission) ? ' Jurnal ' . $rj['nomor'] . ' (' . $this->fin_jurnal->kode . ') dibuat.' : ''), 'kode' => $nomor['id_incoming']];
    }

    /** Ringkasan per gudang tujuan: pack, Kg, lembar. */
    private function _per_gudang($coils)
    {
        $out = [];
        foreach ($coils as $c) {
            $k = (string) ($c['nama_gudang'] ?: 'Belum ada gudang');
            if (!isset($out[$k])) {
                $out[$k] = ['gudang' => $k, 'packs' => [], 'nw' => 0, 'sheet' => 0];
            }
            $out[$k]['packs'][(string) $c['pack_no']] = 1;
            $out[$k]['nw'] += (float) $c['net_weight'];
            $out[$k]['sheet'] += (int) $c['qty_sheet'];
        }
        return array_values($out);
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
            // Isi QR = nomor lot (bila belum diisi, pakai kode internal)
            $coils[$i]['qr'] = $this->inc->qr_svg(trim((string) $c['lot_no']) !== '' ? trim((string) $c['lot_no']) : ($c['internal_code'] ?: $c['coil_no']));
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
