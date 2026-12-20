<?php defined('BASEPATH') or exit('No direct script access allowed');

/**
 * Report Stock Value: nilai persediaan Gudang Raw Material dan Gudang Finish Good.
 * Penerapan mockup specs/ui-mockup/report_stock_value.html (20 Des 2026).
 */
class Report_stock_value extends Admin_Controller
{
    protected $viewPermission = 'Report_Stock_Value.View';

    public function __construct()
    {
        parent::__construct();
        date_default_timezone_set('Asia/Bangkok');
        $this->load->model('report_stock_value/Report_stock_value_model', 'rsv');
        $this->template->title('Report Stock Value');
        $this->template->page_icon('fa fa-line-chart');
    }

    public function index()
    {
        $this->auth->restrict($this->viewPermission);
        $this->template->render('index');
    }

    private function json($data)
    {
        $this->output->set_content_type('application/json')->set_output(json_encode($data));
    }

    private function gudang()
    {
        $g = strtoupper((string) $this->input->post('gudang'));
        return isset(Report_stock_value_model::GUDANG[$g]) ? $g : '';
    }

    private function tgl($key)
    {
        $d = (string) $this->input->post($key);
        return preg_match('/^\d{4}-\d{2}-\d{2}$/', $d) ? $d : '';
    }

    /** Tab Gudang Raw Material / Finish Good: stok saat ini. */
    public function data_live()
    {
        $this->auth->restrict($this->viewPermission);
        $g = $this->gudang() ?: 'RAW';
        $this->json(['status' => 1, 'data' => $this->rsv->agregat($g, trim((string) $this->input->post('q')))]);
    }

    /** Tab History Per Days: stok sampai (as of) tanggal. */
    public function data_asof()
    {
        $this->auth->restrict($this->viewPermission);
        $d = $this->tgl('tgl');
        if ($d === '' || $d > date('Y-m-d')) {
            $this->json(['status' => 0, 'pesan' => 'Pilih tanggal (tidak boleh melebihi hari ini).']);
            return;
        }
        $q = trim((string) $this->input->post('q'));
        $g = $this->gudang();
        $rows = [];
        foreach ($g ? [$g] : ['RAW', 'FG'] as $k) {
            $rows = array_merge($rows, $this->rsv->agregat($k, $q, $d));
        }
        $this->json(['status' => 1, 'data' => $rows]);
    }

    /** Tab History Periode: Saldo Awal, Masuk, Keluar, Saldo Akhir. */
    public function data_periode()
    {
        $this->auth->restrict($this->viewPermission);
        $f = $this->tgl('dari');
        $t = $this->tgl('sampai');
        if ($f === '' || $t === '') {
            $this->json(['status' => 0, 'pesan' => 'Dari Tanggal dan Sampai Tanggal wajib diisi.']);
            return;
        }
        if ($f > $t) {
            $this->json(['status' => 0, 'pesan' => 'Dari Tanggal tidak boleh melebihi Sampai Tanggal.']);
            return;
        }
        if ($t > date('Y-m-d')) {
            $this->json(['status' => 0, 'pesan' => 'Sampai Tanggal tidak boleh melebihi hari ini.']);
            return;
        }
        $q = trim((string) $this->input->post('q'));
        $g = $this->gudang();
        $rows = [];
        foreach ($g ? [$g] : ['RAW', 'FG'] as $k) {
            $rows = array_merge($rows, $this->rsv->periode($f, $t, $k, $q));
        }
        $this->json(['status' => 1, 'data' => $rows]);
    }

    /** Modal Detail Roll. */
    public function detail_roll()
    {
        $this->auth->restrict($this->viewPermission);
        $sd = $this->tgl('tgl') ?: null;
        $this->json(['status' => 1, 'data' => $this->rsv->detail_roll((string) $this->input->post('idm'), $this->gudang() ?: 'RAW', $sd)]);
    }

    /** Modal History Stok (per transaksi masuk). */
    public function history()
    {
        $this->auth->restrict($this->viewPermission);
        $this->json(['status' => 1, 'data' => $this->rsv->history((string) $this->input->post('idm'), $this->gudang() ?: 'RAW')]);
    }

    /** Detail coil satu transaksi (klik No. Transaksi). */
    public function detail_transaksi()
    {
        $this->auth->restrict($this->viewPermission);
        $this->json(['status' => 1, 'data' => $this->rsv->detail_transaksi(
            (string) $this->input->post('idm'), $this->gudang() ?: 'RAW', (string) $this->input->post('tgl'), (string) $this->input->post('ref'))]);
    }

    /** Modal Detail periode satu material. */
    public function periode_detail()
    {
        $this->auth->restrict($this->viewPermission);
        $f = $this->tgl('dari');
        $t = $this->tgl('sampai');
        $this->json(['status' => 1, 'data' => $this->rsv->periode_detail((string) $this->input->post('idm'), $this->gudang() ?: 'RAW', $f, $t)]);
    }

    /** Download Excel (.xlsx) 2 sheet: Stock Value (ringkasan) + Detail Pack-Pallet (per pack/pallet beserta jumlah lembar). Tab RAW / FG / ASOF. */
    public function export_excel()
    {
        $this->auth->restrict($this->viewPermission);
        $tab = strtoupper((string) $this->input->post('tab'));
        $q = trim((string) $this->input->post('q'));
        $g = $this->gudang();
        $tgl = null;
        if ($tab === 'ASOF') {
            $tgl = $this->tgl('tgl');
            if ($tgl === '' || $tgl > date('Y-m-d')) {
                show_error('Pilih tanggal (tidak boleh melebihi hari ini).', 400);
            }
            $kodes = $g ? [$g] : ['RAW', 'FG'];
            $judul = 'Stock Value per ' . $tgl;
        } else {
            $g = $tab === 'FG' ? 'FG' : 'RAW';
            $kodes = [$g];
            $judul = 'Stock Value ' . ($g === 'FG' ? 'Finish Good' : 'Raw Material') . ' per ' . date('Y-m-d');
        }
        $ringkas = $detail = [];
        foreach ($kodes as $k) {
            $ringkas = array_merge($ringkas, $this->rsv->agregat($k, $q, $tgl));
            $detail = array_merge($detail, $this->rsv->detail_semua($k, $q, $tgl));
        }
        $ng = Report_stock_value_model::NAMA;
        require_once APPPATH . 'libraries/PHPExcel.php';
        PHPExcel_Settings::setCacheStorageMethod(PHPExcel_CachedObjectStorageFactory::cache_to_phpTemp, ['memoryCacheSize' => '64MB']);
        $book = new PHPExcel();
        try {
            $hdr = function ($sh, $row, $cols) {
                foreach ($cols as $i => $t) {
                    $sh->setCellValueExplicit(PHPExcel_Cell::stringFromColumnIndex($i) . $row, $t, PHPExcel_Cell_DataType::TYPE_STRING);
                }
                $rng = 'A' . $row . ':' . PHPExcel_Cell::stringFromColumnIndex(count($cols) - 1) . $row;
                $sh->getStyle($rng)->getFont()->setBold(true)->getColor()->setRGB('FFFFFF');
                $sh->getStyle($rng)->getFill()->setFillType(PHPExcel_Style_Fill::FILL_SOLID)->getStartColor()->setRGB('195472');
            };
            $txt = PHPExcel_Cell_DataType::TYPE_STRING;

            $s1 = $book->getActiveSheet();
            $s1->setTitle('Stock Value');
            $s1->setCellValueExplicit('A1', $judul . ($q !== '' ? ' | Pencarian: ' . $q : ''), $txt);
            $s1->getStyle('A1')->getFont()->setBold(true);
            $hdr($s1, 3, ['No', 'Material Code', 'Material Name', 'Warehouse', 'Bentuk', 'Pack/Pallet', 'Jumlah Lembar', 'Qty Stock (Kg)', 'Purchase Price (Avg)', 'Total Value']);
            $r = 4; $no = 1;
            foreach ($ringkas as $x) {
                $s1->setCellValue('A' . $r, $no++);
                $s1->setCellValueExplicit('B' . $r, $x['idm'], $txt);
                $s1->setCellValueExplicit('C' . $r, $x['nm'], $txt);
                $s1->setCellValueExplicit('D' . $r, $ng[$x['gudang']] ?? $x['gudang'], $txt);
                $s1->setCellValueExplicit('E' . $r, $x['bentuk'], $txt);
                $s1->setCellValue('F' . $r, $x['roll']);
                $s1->setCellValue('G' . $r, $x['lembar']);
                $s1->setCellValue('H' . $r, $x['qty']);
                $s1->setCellValue('I' . $r, $x['avg']);
                $s1->setCellValue('J' . $r, $x['nilai']);
                $r++;
            }
            $s1->setCellValue('C' . $r, 'Grand Total');
            $s1->setCellValue('F' . $r, array_sum(array_column($ringkas, 'roll')));
            $s1->setCellValue('G' . $r, array_sum(array_column($ringkas, 'lembar')));
            $s1->setCellValue('H' . $r, array_sum(array_column($ringkas, 'qty')));
            $s1->setCellValue('J' . $r, array_sum(array_column($ringkas, 'nilai')));
            $s1->getStyle('A' . $r . ':J' . $r)->getFont()->setBold(true);
            $s1->getStyle('H4:J' . $r)->getNumberFormat()->setFormatCode('#,##0.00');
            $s1->getStyle('F4:G' . $r)->getNumberFormat()->setFormatCode('#,##0');

            $s2 = $book->createSheet();
            $s2->setTitle('Detail Pack-Pallet');
            $s2->setCellValueExplicit('A1', 'Detail per Pack/Pallet - ' . $judul, $txt);
            $s2->getStyle('A1')->getFont()->setBold(true);
            $hdr($s2, 3, ['No', 'Material Code', 'Material Name', 'Warehouse', 'Tgl Masuk', 'No. Transaksi', 'Pack/Pallet', 'Lot', 'No. Coil', 'Jumlah Lembar', 'Net Weight (Kg)', 'Length (M)', 'Value']);
            $r = 4; $no = 1;
            foreach ($detail as $x) {
                $s2->setCellValue('A' . $r, $no++);
                $cells = ['B' => $x['idm'], 'C' => $x['nm'], 'D' => $ng[$x['gudang']] ?? $x['gudang'], 'E' => $x['tgl'], 'F' => $x['ref'], 'G' => $x['pack'], 'H' => $x['lot'], 'I' => $x['coil']];
                foreach ($cells as $col => $val) {
                    $s2->setCellValueExplicit($col . $r, (string) $val, $txt);
                }
                $s2->setCellValue('J' . $r, $x['sheet']);
                $s2->setCellValue('K' . $r, $x['qty']);
                $s2->setCellValue('L' . $r, $x['len']);
                $s2->setCellValue('M' . $r, $x['nilai']);
                $r++;
            }
            $s2->setCellValue('C' . $r, 'Grand Total');
            $s2->setCellValue('J' . $r, array_sum(array_column($detail, 'sheet')));
            $s2->setCellValue('K' . $r, array_sum(array_column($detail, 'qty')));
            $s2->setCellValue('M' . $r, array_sum(array_column($detail, 'nilai')));
            $s2->getStyle('A' . $r . ':M' . $r)->getFont()->setBold(true);
            $s2->getStyle('K4:M' . $r)->getNumberFormat()->setFormatCode('#,##0.00');
            $s2->getStyle('J4:J' . $r)->getNumberFormat()->setFormatCode('#,##0');
            foreach ([$s1, $s2] as $sh) {
                for ($i = 0; $i < 13; $i++) {
                    $sh->getColumnDimensionByColumn($i)->setAutoSize(true);
                }
            }
            $book->setActiveSheetIndex(0);
            $file = preg_replace('/[^\w\-]+/', '_', $judul) . '.xlsx';
            while (ob_get_level()) { ob_end_clean(); }
            header('Content-Type: application/vnd.openxmlformats-officedocument.spreadsheetml.sheet');
            header('Content-Disposition: attachment; filename="' . $file . '"');
            header('Cache-Control: max-age=0');
            PHPExcel_IOFactory::createWriter($book, 'Excel2007')->save('php://output');
        } finally {
            $book->disconnectWorksheets();
        }
        exit;
    }

    /** Download Excel (.xlsx) 2 sheet untuk tab History Periode: mutasi per material + detail pack/pallet pembentuk Saldo Akhir. */
    public function export_periode()
    {
        $this->auth->restrict($this->viewPermission);
        $f = $this->tgl('dari');
        $t = $this->tgl('sampai');
        if ($f === '' || $t === '' || $f > $t || $t > date('Y-m-d')) {
            show_error('Periode tidak valid.', 400);
        }
        $q = trim((string) $this->input->post('q'));
        $g = $this->gudang();
        $ringkas = $detail = [];
        foreach ($g ? [$g] : ['RAW', 'FG'] as $k) {
            $ringkas = array_merge($ringkas, $this->rsv->periode($f, $t, $k, $q));
            $detail = array_merge($detail, $this->rsv->detail_semua($k, $q, $t));
        }
        $ng = Report_stock_value_model::NAMA;
        $judul = 'Stock Value Periode ' . $f . ' sd ' . $t;
        require_once APPPATH . 'libraries/PHPExcel.php';
        PHPExcel_Settings::setCacheStorageMethod(PHPExcel_CachedObjectStorageFactory::cache_to_phpTemp, ['memoryCacheSize' => '64MB']);
        $book = new PHPExcel();
        try {
            $txt = PHPExcel_Cell_DataType::TYPE_STRING;
            $hdr = function ($sh, $row, $cols) use ($txt) {
                foreach ($cols as $i => $c) {
                    $sh->setCellValueExplicit(PHPExcel_Cell::stringFromColumnIndex($i) . $row, $c, $txt);
                }
                $rng = 'A' . $row . ':' . PHPExcel_Cell::stringFromColumnIndex(count($cols) - 1) . $row;
                $sh->getStyle($rng)->getFont()->setBold(true)->getColor()->setRGB('FFFFFF');
                $sh->getStyle($rng)->getFill()->setFillType(PHPExcel_Style_Fill::FILL_SOLID)->getStartColor()->setRGB('195472');
            };
            $s1 = $book->getActiveSheet();
            $s1->setTitle('Stock Value Periode');
            $s1->setCellValueExplicit('A1', $judul . ($q !== '' ? ' | Pencarian: ' . $q : ''), $txt);
            $s1->getStyle('A1')->getFont()->setBold(true);
            $hdr($s1, 3, ['No', 'Material Code', 'Material Name', 'Warehouse', 'Pack/Pallet', 'Jumlah Lembar',
                'Saldo Awal Qty (Kg)', 'Saldo Awal Value', 'Masuk Qty (Kg)', 'Masuk Value', 'Keluar Qty (Kg)', 'Keluar Value',
                'Saldo Akhir Qty (Kg)', 'Saldo Akhir Value', 'Price (Avg)']);
            $r = 4; $no = 1;
            foreach ($ringkas as $x) {
                $s1->setCellValue('A' . $r, $no++);
                $s1->setCellValueExplicit('B' . $r, $x['idm'], $txt);
                $s1->setCellValueExplicit('C' . $r, $x['nm'], $txt);
                $s1->setCellValueExplicit('D' . $r, $ng[$x['gudang']] ?? $x['gudang'], $txt);
                $vals = [$x['roll'], $x['lembar'], $x['aq'], $x['av'], $x['mq'], $x['mv'], $x['kq'], $x['kv'], $x['zq'], $x['zv'], $x['avg']];
                foreach ($vals as $i => $v) {
                    $s1->setCellValue(PHPExcel_Cell::stringFromColumnIndex(4 + $i) . $r, $v);
                }
                $r++;
            }
            $s1->setCellValue('C' . $r, 'Grand Total');
            foreach (['E' => 'roll', 'F' => 'lembar', 'G' => 'aq', 'H' => 'av', 'I' => 'mq', 'J' => 'mv', 'K' => 'kq', 'L' => 'kv', 'M' => 'zq', 'N' => 'zv'] as $col => $key) {
                $s1->setCellValue($col . $r, array_sum(array_column($ringkas, $key)));
            }
            $s1->getStyle('A' . $r . ':O' . $r)->getFont()->setBold(true);
            $s1->getStyle('G4:O' . $r)->getNumberFormat()->setFormatCode('#,##0.00');
            $s1->getStyle('E4:F' . $r)->getNumberFormat()->setFormatCode('#,##0');

            $s2 = $book->createSheet();
            $s2->setTitle('Detail Pack-Pallet');
            $s2->setCellValueExplicit('A1', 'Detail per Pack/Pallet pembentuk Saldo Akhir (' . $t . ') - ' . $judul, $txt);
            $s2->getStyle('A1')->getFont()->setBold(true);
            $hdr($s2, 3, ['No', 'Material Code', 'Material Name', 'Warehouse', 'Posisi', 'Tgl Masuk', 'No. Transaksi', 'Pack/Pallet', 'Lot', 'No. Coil', 'Jumlah Lembar', 'Net Weight (Kg)', 'Length (M)', 'Value']);
            $r = 4; $no = 1;
            foreach ($detail as $x) {
                $s2->setCellValue('A' . $r, $no++);
                $cells = ['B' => $x['idm'], 'C' => $x['nm'], 'D' => $ng[$x['gudang']] ?? $x['gudang'], 'E' => $x['tgl'] < $f ? 'Saldo Awal' : 'Masuk Periode',
                    'F' => $x['tgl'], 'G' => $x['ref'], 'H' => $x['pack'], 'I' => $x['lot'], 'J' => $x['coil']];
                foreach ($cells as $col => $val) {
                    $s2->setCellValueExplicit($col . $r, (string) $val, $txt);
                }
                $s2->setCellValue('K' . $r, $x['sheet']);
                $s2->setCellValue('L' . $r, $x['qty']);
                $s2->setCellValue('M' . $r, $x['len']);
                $s2->setCellValue('N' . $r, $x['nilai']);
                $r++;
            }
            $s2->setCellValue('C' . $r, 'Grand Total');
            $s2->setCellValue('K' . $r, array_sum(array_column($detail, 'sheet')));
            $s2->setCellValue('L' . $r, array_sum(array_column($detail, 'qty')));
            $s2->setCellValue('N' . $r, array_sum(array_column($detail, 'nilai')));
            $s2->getStyle('A' . $r . ':N' . $r)->getFont()->setBold(true);
            $s2->getStyle('L4:N' . $r)->getNumberFormat()->setFormatCode('#,##0.00');
            $s2->getStyle('K4:K' . $r)->getNumberFormat()->setFormatCode('#,##0');
            foreach ([$s1, $s2] as $sh) {
                for ($i = 0; $i < 15; $i++) {
                    $sh->getColumnDimensionByColumn($i)->setAutoSize(true);
                }
            }
            $book->setActiveSheetIndex(0);
            while (ob_get_level()) { ob_end_clean(); }
            header('Content-Type: application/vnd.openxmlformats-officedocument.spreadsheetml.sheet');
            header('Content-Disposition: attachment; filename="' . preg_replace('/[^\w\-]+/', '_', $judul) . '.xlsx"');
            header('Cache-Control: max-age=0');
            PHPExcel_IOFactory::createWriter($book, 'Excel2007')->save('php://output');
        } finally {
            $book->disconnectWorksheets();
        }
        exit;
    }
}
