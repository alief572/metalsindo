<?php
defined('BASEPATH') or exit('No direct script access allowed');

/*
 * Kartu Hutang Supplier - Tahap 6 penerapan mockup 15 Des 2026 (specs/ui-mockup/kartu_hutang.html).
 * Per supplier: hutang, sudah dibayar, sedang diajukan, sisa, jatuh tempo, riwayat cicilan (termasuk alasan reject
 * dan nama penolak), Export Excel, dan tombol Ajukan (boleh sebagian). Akses: Finance, Accounting, Management.
 */
class Kartu_hutang extends Admin_Controller
{
    protected $viewPermission   = 'Kartu_Hutang.View';
    protected $managePermission = 'Kartu_Hutang.Manage';

    public function __construct()
    {
        parent::__construct();
        $this->load->model('kartu_hutang/kartu_hutang_model', 'kh');
        $this->load->model('purchase_order_payment/Purchase_order_payment_model', 'pop_model');
        date_default_timezone_set('Asia/Bangkok');
    }

    private function _json($d)
    {
        $this->output->set_content_type('application/json')->set_output(json_encode($d));
    }

    private function _filter()
    {
        $st = (string) $this->input->get_post('st');
        return ['sup' => (string) $this->input->get_post('sup'), 'st' => in_array($st, ['open', 'due', 'lunas', 'all'], true) ? $st : 'open'];
    }

    public function index()
    {
        $this->auth->restrict($this->viewPermission);
        $this->template->set('supplier', $this->kh->list_supplier());
        $this->template->set('st_awal', $this->input->get('st') === 'due' ? 'due' : 'open');
        $this->template->set('can_ajukan', has_permission($this->managePermission));
        $this->template->title('Kartu Hutang Supplier');
        $this->template->render('index');
    }

    public function data()
    {
        $this->auth->restrict($this->viewPermission);
        $rows = $this->kh->daftar($this->_filter());
        $sum = ['hutang' => 0, 'paid' => 0, 'pend' => 0, 'sisa' => 0, 'lewat' => 0, 'n' => count($rows)];
        foreach ($rows as $r) {
            $k = $r['kurs'];
            $sum['hutang'] += round($r['total_invoice'] * $k);
            $sum['paid']   += round($r['paid'] * $k);
            $sum['pend']   += round($r['pend'] * $k);
            $sum['sisa']   += $r['sisa_idr'];
            $sum['lewat']  += $r['over'] ? $r['sisa_idr'] : 0;
        }
        $this->_json(['rows' => $rows, 'sum' => $sum, 'can_ajukan' => has_permission($this->managePermission)]);
    }

    /** Modal riwayat cicilan satu invoice. */
    public function riwayat()
    {
        $this->auth->restrict($this->viewPermission);
        $id  = (string) $this->input->post('id');
        $inv = $this->db->get_where('tr_invoice_po', ['id' => $id])->row_array();
        if (!$inv) {
            echo '<div class="alert alert-danger">Invoice tidak ditemukan.</div>';
            return;
        }
        $this->load->view('kartu_hutang/riwayat', [
            'inv' => $inv,
            'bal' => $this->pop_model->inv_bal($id),
            'riwayat' => $this->pop_model->riwayat($id),
        ]);
    }

    public function form_ajukan()
    {
        $this->auth->restrict($this->managePermission);
        $id  = (string) $this->input->post('id');
        $inv = $this->db->get_where('tr_invoice_po', ['id' => $id])->row_array();
        if (!$inv) {
            $this->_json(['status' => 0, 'pesan' => 'Invoice tidak ditemukan.']);
            return;
        }
        $b = $this->pop_model->inv_bal($id);
        if ($b['pend'] > 0) {
            $this->_json(['status' => 0, 'pesan' => 'Masih ada pengajuan yang berjalan untuk invoice ini. Tunggu sampai dibayar atau ditolak.']);
            return;
        }
        if ($b['avail'] <= 0) {
            $this->_json(['status' => 0, 'pesan' => 'Invoice ini sudah lunas.']);
            return;
        }
        $this->_json(['status' => 1, 'bal' => $b, 'inv' => [
            'id' => $inv['id'], 'supplier' => $inv['nm_supplier'], 'no_invoice' => $inv['invoice_no'], 'cur' => $inv['curr'] ?: 'IDR',
            'kurs' => (float) $inv['kurs'], 'tipe' => $inv['tipe'], 'no_po' => $inv['no_po'], 'jatuh_tempo' => $inv['jatuh_tempo'] ?: $inv['invoice_date'],
        ]]);
    }

    public function save_ajukan()
    {
        $this->auth->restrict($this->managePermission);
        $id  = (string) $this->input->post('id');
        $inv = $this->db->get_where('tr_invoice_po', ['id' => $id])->row_array();
        $tgl = (string) $this->input->post('tgl_bayar');
        $kep = trim((string) $this->input->post('keperluan'));
        if (!$inv || !preg_match('/^\d{4}-\d{2}-\d{2}$/', $tgl) || $kep === '') {
            $this->_json(['status' => 0, 'pesan' => 'Data pengajuan belum lengkap.']);
            return;
        }
        $user = $this->db->get_where('users', ['id_user' => $this->auth->user_id()])->row_array();
        list($ok, $msg) = $this->pop_model->ajukan($inv, (float) str_replace(',', '', (string) $this->input->post('nilai')), $tgl, $kep,
            $this->auth->user_id(), $this->auth->user_name(), $user['nm_lengkap'] ?? '');
        $this->_json(['status' => $ok ? 1 : 0, 'pesan' => $msg]);
    }

    /** Ringkasan untuk kartu Dashboard Pembayaran. */
    public function ringkasan()
    {
        $this->_json($this->kh->ringkasan());
    }

    public function export()
    {
        $this->auth->restrict($this->viewPermission);
        $f = $this->_filter();
        $rows = $this->kh->daftar($f);

        $this->load->library('PHPExcel');
        $xl = new PHPExcel();
        $sh = $xl->getActiveSheet();
        $sh->setTitle('Kartu Hutang');
        $sh->setCellValue('A1', 'Kartu Hutang Supplier');
        $sh->setCellValue('A2', 'Per ' . date('d-m-Y') . ' | Status: ' . ['open' => 'Belum lunas', 'due' => 'Lewat jatuh tempo', 'lunas' => 'Lunas', 'all' => 'Semua'][$f['st']]);
        $sh->getStyle('A1')->getFont()->setBold(true)->setSize(14);
        $head = ['Supplier', 'ID Invoice', 'No. Invoice', 'Tipe', 'No. PO / Incoming', 'Tgl Invoice', 'Jatuh Tempo', 'Mata Uang', 'Hutang', 'Sudah Dibayar', 'Sedang Diajukan', 'Sisa', 'Sisa (Rp)', 'Lewat Tempo', 'Reject Terakhir'];
        foreach ($head as $i => $h) {
            $sh->setCellValueByColumnAndRow($i, 4, $h);
        }
        $sh->getStyle('A4:O4')->getFont()->setBold(true);
        $n = 5;
        foreach ($rows as $r) {
            $v = [$r['nm_supplier'], $r['id'], $r['invoice_no'], $r['tipe'], $r['no_po'], $r['invoice_date'], $r['due'], $r['curr'],
                (float) $r['total_invoice'], $r['paid'], $r['pend'], $r['sisa'], $r['sisa_idr'], $r['over'] ? 'Ya' : '',
                $r['reject_reason'] ? $r['reject_reason'] . ($r['reject_by'] ? ' (' . $r['reject_by'] . ')' : '') : ''];
            foreach ($v as $i => $x) {
                if (is_float($x) || is_int($x)) {
                    $sh->setCellValueExplicitByColumnAndRow($i, $n, $x, PHPExcel_Cell_DataType::TYPE_NUMERIC);
                } else {
                    $sh->setCellValueExplicitByColumnAndRow($i, $n, (string) $x, PHPExcel_Cell_DataType::TYPE_STRING);
                }
            }
            $n++;
        }
        if ($n > 5) {
            $sh->getStyle('I5:M' . ($n - 1))->getNumberFormat()->setFormatCode('#,##0.00');
            $sh->getStyle('A4:O' . ($n - 1))->getBorders()->getAllBorders()->setBorderStyle(PHPExcel_Style_Border::BORDER_THIN);
        }
        foreach (range('A', 'O') as $c) {
            $sh->getColumnDimension($c)->setAutoSize(true);
        }
        $writer = PHPExcel_IOFactory::createWriter($xl, 'Excel2007');
        if (ob_get_length()) {
            ob_end_clean();
        }
        header('Content-Type: application/vnd.openxmlformats-officedocument.spreadsheetml.sheet');
        header('Content-Disposition: attachment;filename="Kartu_Hutang_' . date('Ymd_His') . '.xlsx"');
        header('Cache-Control: max-age=0');
        $writer->save('php://output');
        exit;
    }
}
