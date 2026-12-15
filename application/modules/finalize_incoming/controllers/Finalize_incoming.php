<?php
defined('BASEPATH') or exit('No direct script access allowed');

/*
 * Finalize Incoming (ROS Import) - Tahap 6 rencana ROS (2026-12-11), mengikuti mockup specs/ui-mockup/finalize_incoming.html.
 * Incoming ROS yang sudah di-Submit gudang diproses di sini:
 *   Finalize -> tr_incoming + dt_incoming + stock_material per coil + qty PO + jurnal JV007, status ROS incoming 'closed'.
 *   Revisi   -> kembali ke Incoming dari ROS (status Saved) dengan catatan.
 * Finalize tidak menunggu pembayaran PIB lunas (hanya peringatan).
 * Salinan HFG sebelumnya (tabel tr_ros_header / tr_incoming_header) tersimpan di git.
 */
class Finalize_incoming extends Admin_Controller
{
    protected $viewPermission   = 'Finalize_Incoming.View';
    protected $addPermission    = 'Finalize_Incoming.Add';
    protected $managePermission = 'Finalize_Incoming.Manage';
    protected $deletePermission = 'Finalize_Incoming.Delete';

    public function __construct()
    {
        parent::__construct();
        $this->load->model('finalize_incoming/finalize_incoming_model', 'fin');
        $this->load->model('finalize_incoming/finalize_jurnal_model', 'fin_jurnal');
        date_default_timezone_set('Asia/Bangkok');
    }

    private function _json($data)
    {
        $this->output->set_content_type('application/json')->set_output(json_encode($data));
    }

    public function index()
    {
        $this->auth->restrict($this->viewPermission);
        $siap = $this->fin->db_siap();
        $this->template->set('db_siap', $siap);
        $this->template->set('jumlah', $siap ? $this->fin->count_status() : []);
        $this->template->title('Finalize Incoming (Import)');
        $this->template->render('index');
    }

    public function data_list()
    {
        $this->auth->restrict($this->viewPermission);
        $tab = $this->input->get('tab') === 'closed' ? 'closed' : 'draft';
        $can = has_permission($this->managePermission);
        $url = base_url('finalize_incoming');
        $data = [];
        foreach ($this->fin->daftar($tab) as $r) {
            $id  = htmlspecialchars($r['id']);
            $enc = rawurlencode($r['id']);
            $qr  = '<a class="btn btn-sm btn-info" target="_blank" href="' . base_url('incoming_from_ros/print_qr/' . $enc) . '" title="Print QR"><i class="fa fa-qrcode"></i></a>';
            $lihat = '<a class="btn btn-sm btn-primary" href="' . $url . '/view/' . $enc . '" title="View"><i class="fa fa-eye"></i></a> ';
            $nw  = '<div class="text-right">' . number_format((float) $r['nw'], 2) . '</div>';
            if ($tab === 'draft') {
                $btn = $lihat;
                if ($can) {
                    $btn .= '<a class="btn btn-sm btn-success" href="' . $url . '/proses/' . $enc . '"><i class="fa fa-check"></i> Finalize</a> '
                        . '<button type="button" class="btn btn-sm btn-warning btnRevisi" data-id="' . $id . '"><i class="fa fa-undo"></i> Revisi</button> ';
                }
                $pay = $r['status_payment'] === 'close' ? '<span class="label label-success">Lunas</span>' : '<span class="label label-warning">Proses Payment</span>';
                $data[] = [
                    '<b style="white-space:nowrap">' . $id . '</b>',
                    '<span style="white-space:nowrap">' . htmlspecialchars($r['no_po']) . '</span>',
                    htmlspecialchars((string) $r['nm_supplier']),
                    '<div class="text-right">' . number_format((int) $r['jml_coil']) . ((int) $r['ng'] ? ' <small class="text-red">(NG ' . (int) $r['ng'] . ')</small>' : '') . '</div>',
                    $nw,
                    ($r['submitted_date'] ? date('d M Y H:i', strtotime($r['submitted_date'])) : '-') . '<br><small>' . htmlspecialchars((string) $r['submitted_by']) . '</small>',
                    '<span class="label label-primary">Submitted</span> ' . $pay,
                    '<div style="white-space:nowrap">' . $btn . $qr . '</div>',
                ];
            } else {
                $data[] = [
                    '<b style="white-space:nowrap">' . htmlspecialchars((string) $r['no_incoming']) . '</b>',
                    '<span style="white-space:nowrap">' . $id . '</span>',
                    '<span style="white-space:nowrap">' . htmlspecialchars($r['no_po']) . '</span>',
                    htmlspecialchars((string) $r['nm_supplier']),
                    $r['tgl_incoming'] ? date('d M Y', strtotime($r['tgl_incoming'])) : '-',
                    '<div class="text-right">' . number_format((float) $r['nilai_incoming'], 2) . '</div>',
                    '<span class="label label-success">Finalized</span>',
                    '<div style="white-space:nowrap">' . $lihat . $qr . '</div>',
                ];
            }
        }
        $this->_json(['data' => $data]);
    }

    /** Halaman Finalize (mockup: modal Finalize Incoming). */
    public function proses($no_ros = '')
    {
        $this->auth->restrict($this->managePermission);
        $ros = $this->fin->get_ros($no_ros);
        if (!$ros) {
            show_404();
        }
        if ($ros['status_incoming'] !== 'submitted') {
            redirect('finalize_incoming/view/' . rawurlencode($no_ros));
        }
        $coils = $this->fin->nilai_coils($this->fin->get_coils($no_ros));
        $this->template->set('ros', $ros);
        $this->template->set('coils', $coils);
        $this->template->set('packs', $this->fin->packs($coils));
        $this->template->set('jurnal_tpl', $this->fin_jurnal->template());
        $this->template->title('Finalize Incoming - ' . $no_ros);
        $this->template->render('proses');
    }

    public function view($no_ros = '')
    {
        $this->auth->restrict($this->viewPermission);
        $ros = $this->fin->get_ros($no_ros);
        if (!$ros || !in_array($ros['status_incoming'], ['submitted', 'closed'], true)) {
            show_404();
        }
        $coils = $this->fin->nilai_coils($this->fin->get_coils($no_ros));
        $this->template->set('ros', $ros);
        $this->template->set('coils', $coils);
        $this->template->set('packs', $this->fin->packs($coils));
        $this->template->set('stok', $ros['id_data_incoming'] ? $this->fin->stok_per_gudang($ros['id_data_incoming']) : []);
        $this->template->set('jurnal', $this->fin_jurnal->get_jurnal($ros['no_jurnal_incoming']));
        $this->template->title('Incoming ' . ($ros['no_incoming'] ?: '') . ' - ' . $no_ros);
        $this->template->render('view');
    }

    public function finalize()
    {
        $this->auth->restrict($this->managePermission);
        if (!$this->fin->db_siap()) {
            $this->_json(['status' => 0, 'msg' => 'Database belum siap: migrasi finalize_incoming/migrations/001_finalize_incoming.sql belum dijalankan.']);
            return;
        }
        $ros = $this->fin->get_ros((string) $this->input->post('no_ros'));
        if (!$ros || $ros['status_incoming'] !== 'submitted') {
            $this->_json(['status' => 0, 'msg' => 'ROS tidak ditemukan atau bukan berstatus Submitted.']);
            return;
        }
        $tgl = (string) $this->input->post('tgl_incoming');
        if (!preg_match('/^\d{4}-\d{2}-\d{2}$/', $tgl) || strtotime($tgl) === false) {
            $this->_json(['status' => 0, 'msg' => 'Incoming Date wajib diisi.']);
            return;
        }
        if ($tgl > date('Y-m-d')) {
            $this->_json(['status' => 0, 'msg' => 'Incoming Date tidak boleh melebihi hari ini.']);
            return;
        }
        if ($ros['closed_date'] && $tgl < substr($ros['closed_date'], 0, 10)) {
            $this->_json(['status' => 0, 'msg' => 'Incoming Date tidak boleh sebelum tanggal Close ROS (' . date('d M Y', strtotime($ros['closed_date'])) . ').']);
            return;
        }

        $qc_in = [];
        foreach ((array) json_decode((string) $this->input->post('qc_json'), true) as $c) {
            if (isset($c['id'])) {
                $qc_in[(string) $c['id']] = ($c['status_qc'] ?? '') === 'NG' ? 'NG' : 'OK';
            }
        }

        $prep = $this->fin->siapkan($ros, $qc_in);
        if (!$prep['ok']) {
            $this->_json(['status' => 0, 'msg' => $prep['msg']]);
            return;
        }
        $pj = $this->fin_jurnal->siapkan($prep['per_mat'], $ros['id'], $ros['no_po']);
        if (!$pj['ok']) {
            $this->_json(['status' => 0, 'msg' => $pj['message']]);
            return;
        }

        $nomor = $this->fin->nomor_incoming();
        $user  = $this->auth->user_id();

        // Jurnal dulu; bila transaksi incoming gagal, jurnal dihapus lagi (acc_javh MyISAM).
        $rj = $this->fin_jurnal->simpan($pj, $nomor['id_incoming'], $tgl, $user);
        if (!$rj['ok']) {
            $this->_json(['status' => 0, 'msg' => 'Jurnal JV007 gagal: ' . $rj['message']]);
            return;
        }
        list($ok, $msg) = $this->fin->simpan($ros, $prep, $nomor, $tgl, $rj['nomor'], $user, $this->auth->user_name());
        if (!$ok) {
            $this->fin_jurnal->hapus($rj['nomor']);
            $this->_json(['status' => 0, 'msg' => $msg]);
            return;
        }

        // Akumulasi warehouse_stock dan kartu stok: sama dengan Incoming PO lokal.
        $this->load->model('incoming/Pr_model', 'inc_pr');
        $this->inc_pr->akumulasi_stock($nomor['id_incoming']);
        $this->inc_pr->kartu_stok($nomor['id_incoming']);

        $this->_json(['status' => 1, 'msg' => $msg . ' Jurnal ' . $rj['nomor'] . ' dibuat.', 'id' => $ros['id']]);
    }

    public function revisi()
    {
        $this->auth->restrict($this->managePermission);
        $ros = $this->fin->get_ros((string) $this->input->post('no_ros'));
        $note = trim((string) $this->input->post('note_rev'));
        if (!$ros) {
            $this->_json(['status' => 0, 'msg' => 'ROS tidak ditemukan.']);
            return;
        }
        if ($note === '') {
            $this->_json(['status' => 0, 'msg' => 'Catatan revisi wajib diisi.']);
            return;
        }
        list($ok, $msg) = $this->fin->revisi($ros, $note, $this->auth->user_id());
        $this->_json(['status' => $ok ? 1 : 0, 'msg' => $msg]);
    }
}
