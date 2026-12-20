<?php
defined('BASEPATH') or exit('No direct script access allowed');

/*
 * ROS (Receive of Shipment) - PO Material Import.
 * Tahap 2 rencana ROS (2026-12-11): ditulis ulang mengikuti mockup specs/ui-mockup/new_ros.html.
 * Satu ROS untuk satu PO; satu PO boleh punya beberapa ROS (pengiriman bertahap).
 * Close ROS + jurnal (Tahap 3) dan pembayaran PIB per komponen (Tahap 4) belum di sini.
 * Kode lama tersimpan di git (commit 1aa21465).
 */
class Ros extends Admin_Controller
{
    //Permission
    protected $viewPermission   = 'ROS.View';
    protected $addPermission    = 'ROS.Add';
    protected $managePermission = 'ROS.Manage';
    protected $deletePermission = 'ROS.Delete';

    // Kolom header PIB / LS / Insurance / dokumen yang diisi dari form (teks)
    private $kolom_teks = [
        'no_pengajuan_pib', 'no_biling', 'no_invoice_ls', 'no_insurance', 'awb_bl_number', 'keterangan',
    ];
    private $kolom_tanggal = ['tgl_billing', 'awb_bl_date', 'eta_warehouse', 'ata_pod'];

    public function __construct()
    {
        parent::__construct();

        $this->load->model(array('ros/ros_model'));
        date_default_timezone_set('Asia/Bangkok');
    }

    /** Migrasi Tahap 2 (ros/migrations/001_ros_import_tahap2.sql) sudah dijalankan? */
    private function _db_siap()
    {
        return $this->db->table_exists('tr_ros_coil')
            && $this->db->field_exists('total_inventory', 'tr_ros_detail')
            && $this->db->field_exists('cost_ls', 'tr_ros');
    }

    private function _json($data)
    {
        $this->output->set_content_type('application/json')->set_output(json_encode($data));
    }

    private function _num($v)
    {
        // Format aplikasi: koma = pemisah ribuan, titik = desimal
        return (float) str_replace(',', '', (string) $v);
    }

    /** Inisial supplier untuk kode internal coil, mis. "Posco International Corp" -> "PI" */
    private function _inisial($nama)
    {
        $out = '';
        foreach (preg_split('/[^A-Za-z]+/', (string) $nama) as $kata) {
            if (strlen($kata) > 2 && !preg_match('/^(ltd|corp|inc|pte|co)$/i', $kata)) {
                $out .= strtoupper($kata[0]);
            }
        }
        return substr($out, 0, 5) ?: 'SUP';
    }

    /* ================================================================ halaman */

    public function index()
    {
        $this->auth->restrict($this->viewPermission);

        $this->template->set('db_siap', $this->_db_siap());
        $this->template->set('jumlah', $this->ros_model->count_by_sts());
        $this->template->title('ROS');
        $this->template->render('index');
    }

    public function data_side_ros()
    {
        $this->auth->restrict($this->viewPermission);
        $this->ros_model->data_side_ros();
    }

    public function add()
    {
        $this->auth->restrict($this->addPermission);
        $this->_form(null);
    }

    public function edit($no_ros = '')
    {
        $this->auth->restrict($this->managePermission);
        $ros = $this->ros_model->get_ros($no_ros);
        if (!$ros) {
            show_404();
        }
        if ((int) $ros['sts'] !== 0) {
            $this->session->set_flashdata('message', 'ROS ' . $no_ros . ' sudah Closed dan tidak bisa diedit.');
            redirect('ros/view/' . $no_ros);
        }
        $this->_form($ros);
    }

    private function _form($ros)
    {
        $siap = $this->_db_siap();
        $data = [
            'db_siap'       => $siap,
            'ros'           => $ros,
            'list_supplier' => $this->ros_model->list_supplier_import($ros ? (string) $ros['id_supplier'] : ''),
            'fc_items'      => $this->ros_model->fc_items,
            'details'       => [],
            'others'        => [],
            'coils'         => [],
        ];
        if ($ros) {
            $data['details'] = $this->ros_model->get_details($ros['id']);
            $data['others']  = $this->ros_model->get_others($ros['id']);
            $data['coils']   = $this->ros_model->get_coils($ros['id']);
        }
        foreach ($data as $k => $v) {
            $this->template->set($k, $v);
        }
        $this->template->title($ros ? 'Edit ROS' : 'Add ROS');
        $this->template->render('add');
    }

    public function view($no_ros = '')
    {
        $this->auth->restrict($this->viewPermission);
        $ros = $this->ros_model->get_ros($no_ros);
        if (!$ros) {
            show_404();
        }
        $details = $this->ros_model->get_details($no_ros);
        $others  = $this->ros_model->get_others($no_ros);
        $coils   = $this->ros_model->get_coils($no_ros);

        // Lengkapi HS Code untuk tampilan (BM % yang dipakai tetap yang tersimpan)
        foreach ($details as $i => $d) {
            $bm = $this->ros_model->bm_persen($d['id_barang']);
            $details[$i]['hs'] = $bm['hs'];
        }

        $this->template->set('db_siap', $this->_db_siap());
        $this->template->set('ros', $ros);
        $this->template->set('details', $details);
        $this->template->set('others', $others);
        $this->template->set('coils', $coils);
        $this->template->set('fc_items', $this->ros_model->fc_items);
        $this->template->set('dp', $this->ros_model->dp_status($ros['no_po']));
        $this->load->model('ros/ros_jurnal_model');
        $this->template->set('jurnal', $this->ros_jurnal_model->get_jurnal($ros['no_jurnal'] ?? ''));
        $this->template->set('pembayaran', (int) $ros['sts'] === 1 ? $this->ros_model->pembayaran_ros($ros) : []);
        $this->template->title('View ROS');
        $this->template->render('view');
    }

    /* =================================================================== AJAX */

    /** Daftar PO Import Approved milik supplier (yang masih ada sisa Kg). */
    public function get_po_by_supplier()
    {
        $this->auth->restrict($this->viewPermission);
        $id_supplier = $this->input->post('id_supplier');
        $keep        = (string) $this->input->post('keep_no_po');
        $no_ros      = (string) $this->input->post('no_ros');

        $list = [];
        foreach ($this->ros_model->list_po_import($id_supplier, $keep, $no_ros) as $po) {
            $list[] = [
                'no_surat' => $po['no_surat'],
                'text'     => $po['no_surat'] . ' [' . $po['loi'] . ']  (' . date('d M Y', strtotime($po['tanggal'])) . ' - sisa ' . number_format($po['sisa_kg'], 2) . ' Kg)',
            ];
        }
        $this->_json(['status' => 1, 'list' => $list]);
    }

    /** Material PO + status DP + tarif forwarding, untuk mengisi form. */
    public function get_po_materials()
    {
        $this->auth->restrict($this->viewPermission);
        $no_surat = (string) $this->input->post('no_po');
        $no_ros   = (string) $this->input->post('no_ros');

        $po = $this->ros_model->get_po($no_surat);
        if (!$po) {
            $this->_json(['status' => 0, 'msg' => 'PO tidak ditemukan.']);
            return;
        }
        $lokal = $po['loi'] === 'Lokal';
        $this->_json([
            'status'    => 1,
            'loi'       => $po['loi'],
            'currency'  => $po['matauang'],
            'dp'        => $this->ros_model->dp_status($no_surat),
            // Lokal: Forwarding Cost tidak dibebankan (dikonfirmasi user 11 Des 2026)
            'fwd_rate'  => $lokal ? 0 : $this->ros_model->fwd_rate('import'),
            'materials' => $this->ros_model->po_materials($no_surat, $no_ros),
        ]);
    }

    /** Template Excel packing list: baris kosong sebanyak jumlah coil per material. */
    public function download_template()
    {
        $this->auth->restrict($this->viewPermission);
        $no_surat = (string) $this->input->get('no_po');
        $cc       = (array) $this->input->get('cc');
        $mats     = $this->ros_model->po_materials($no_surat, (string) $this->input->get('no_ros'));
        if (!$mats) {
            show_error('PO tidak ditemukan atau tidak punya material.', 404);
        }

        $po_t  = $this->ros_model->get_po($no_surat);
        $lokal = $po_t && $po_t['loi'] === 'Lokal';
        $this->load->library('PHPExcel');
        $xl = new PHPExcel();
        $sh = $xl->getActiveSheet();
        $sh->setTitle('Packing List');
        // Satu nama material (Original Name), tanpa Alias Name (keputusan 14 Des 2026). Qty Sheet = jumlah lembar di DO supplier (Sheet).
        // PO Lokal: tanpa kolom Qty Sheet (diinput saat Incoming). Import: Qty Sheet tetap ada. Kolom Pack bernama Pack/Pallet.
        $head = ['COIL NO.', 'Original Name', "N.W.\n(KGS)", "G.W.\n(KGS)", "LENGTH\n(M)", 'BPM', "Qty\nRoll", 'Pack/Pallet'];
        $lebar = [20, 40, 12, 12, 12, 10, 12, 14];
        if (!$lokal) {
            $head[]  = "Qty\nSheet";
            $lebar[] = 12;
        }
        $akhir = $lokal ? 'H' : 'I';
        foreach ($head as $i => $h) {
            $kol = PHPExcel_Cell::stringFromColumnIndex($i);
            $sh->setCellValue($kol . '1', $h);
            $sh->getColumnDimension($kol)->setWidth($lebar[$i]);
        }
        $sh->getStyle('A1:' . $akhir . '1')->getFont()->setBold(true);
        $sh->getStyle('A1:' . $akhir . '1')->getAlignment()->setWrapText(true);
        $sh->getStyle('A1:' . $akhir . '1')->getFill()->setFillType(PHPExcel_Style_Fill::FILL_SOLID)->getStartColor()->setRGB('D9E1F2');
        $sh->getRowDimension(1)->setRowHeight(30);

        $baris = 2;
        $n_mat = count($mats);
        foreach ($mats as $i => $m) {
            $n = max(1, min(500, (int) ($cc[$m['id_po_detail']] ?? 1)));
            for ($c = 0; $c < $n; $c++) {
                $sh->setCellValueExplicit('B' . $baris, $m['nm_barang'], PHPExcel_Cell_DataType::TYPE_STRING);
                $baris++;
            }
            if ($i < $n_mat - 1) {
                $baris++; // baris kosong pemisah antar material
            }
        }

        $nama = 'Template_Packing_List_' . preg_replace('/[^A-Za-z0-9_-]/', '_', $no_surat) . '_' . date('Ymd_His') . '.xlsx';
        header('Content-Type: application/vnd.openxmlformats-officedocument.spreadsheetml.sheet');
        header('Content-Disposition: attachment;filename="' . $nama . '"');
        header('Cache-Control: max-age=0');
        PHPExcel_IOFactory::createWriter($xl, 'Excel2007')->save('php://output');
        exit;
    }

    /**
     * Baca Excel packing list -> daftar coil untuk direview di layar (belum disimpan ke database).
     * Qty Roll > 1 menghasilkan mother coil + baby coil; yang disimpan hanya baby / coil biasa.
     */
    public function parse_packing_list()
    {
        $this->auth->restrict($this->viewPermission);
        $no_surat = (string) $this->input->post('no_po');
        $no_ros   = (string) $this->input->post('no_ros');
        $existing = (int) $this->input->post('existing_coil_count');

        $po = $this->ros_model->get_po($no_surat);
        if (!$po) {
            $this->_json(['status' => 0, 'msg' => 'Pilih PO terlebih dahulu.']);
            return;
        }
        if (empty($_FILES['packing_list']['tmp_name']) || !is_uploaded_file($_FILES['packing_list']['tmp_name'])) {
            $this->_json(['status' => 0, 'msg' => 'File packing list belum dipilih.']);
            return;
        }
        $ext = strtolower(pathinfo($_FILES['packing_list']['name'], PATHINFO_EXTENSION));
        if (!in_array($ext, ['xlsx', 'xls'], true)) {
            $this->_json(['status' => 0, 'msg' => 'File harus Excel (.xlsx / .xls).']);
            return;
        }

        $supplier = $this->db->select('name_suplier')->get_where('master_supplier', ['id_suplier' => $po['id_suplier']])->row();
        $inisial  = $this->_inisial($supplier ? $supplier->name_suplier : '');
        $mats     = $this->ros_model->po_materials($no_surat, $no_ros);

        set_time_limit(0);
        ini_set('memory_limit', '512M');
        $this->load->library('PHPExcel');
        try {
            $file   = $_FILES['packing_list']['tmp_name'];
            $reader = PHPExcel_IOFactory::createReaderForFile($file);
            $reader->setReadDataOnly(true);
            $sheet  = $reader->load($file)->getActiveSheet();
        } catch (Exception $e) {
            $this->_json(['status' => 0, 'msg' => 'Gagal membaca file Excel: ' . $e->getMessage()]);
            return;
        }

        $rows  = $sheet->toArray(null, true, false, false);
        $lokal = $po['loi'] === 'Lokal';
        // Kolom dibaca dari judulnya (template baru tanpa Alias Name; file lama dengan Alias Name tetap terbaca).
        $col   = ['coil' => 0, 'alias' => -1, 'nm' => 1, 'nw' => 2, 'gw' => 3, 'len' => 4, 'bpm' => 5, 'qty' => 6, 'pack' => 7, 'sheet' => 8];
        $judul = ['coil' => 'coil no', 'alias' => 'alias', 'nm' => 'original name', 'nw' => 'n.w', 'gw' => 'g.w', 'len' => 'length', 'bpm' => 'bpm', 'qty' => 'roll', 'pack' => 'pack', 'sheet' => 'sheet'];
        if ($lokal) {
            // PO Lokal: Qty Sheet tidak ada di template (diinput saat Incoming)
            $col['sheet'] = -1;
            unset($judul['sheet']);
        }
        $start = 1;
        for ($i = 0; $i < min(count($rows), 10); $i++) {
            $hd = array_map(function ($v) {
                return strtolower(str_replace(["\r", "\n"], ' ', (string) $v));
            }, (array) $rows[$i]);
            $cari = function ($t) use ($hd) {
                foreach ($hd as $j => $h) {
                    if (strpos($h, $t) !== false) {
                        return $j;
                    }
                }
                return -1;
            };
            if ($cari('coil no') < 0) {
                continue;
            }
            foreach ($judul as $k => $t) {
                $col[$k] = $cari($t);
            }
            $start = $i + 1;
            break;
        }
        $sel = function ($x, $k) use ($col) {
            return $col[$k] >= 0 ? ($x[$col[$k]] ?? '') : '';
        };

        $cocok = function ($nama) use ($mats) {
            $l = strtolower(trim((string) $nama));
            if ($l === '') {
                return null;
            }
            foreach ($mats as $m) {
                if (strtolower(trim($m['nm_barang'])) === $l) {
                    return $m;
                }
            }
            foreach ($mats as $m) {
                if ($m['nm_alias'] !== '' && strtolower(trim($m['nm_alias'])) === $l) {
                    return $m;
                }
            }
            return null;
        };

        $auto = $existing;
        $counter = $existing + 1;
        $out = [];
        for ($k = $start; $k < count($rows); $k++) {
            $x     = $rows[$k];
            $coil  = trim((string) $sel($x, 'coil'));
            $alias = trim((string) $sel($x, 'alias'));
            $nm    = trim((string) $sel($x, 'nm'));
            if (strtolower($coil) === 'total' || stripos($coil, 'error') !== false) {
                continue;
            }
            if ($alias === '' && $nm === '') {
                continue;
            }
            $nw   = $this->_num($sel($x, 'nw'));
            if ($coil === '') {
                // Lokal: Coil No. boleh kosong dan tetap kosong (20 Des 2026, tidak diberi nomor otomatis);
                // baris tanpa N.W. diabaikan. Import wajib Coil No.
                if (!$lokal || $nw <= 0) {
                    continue;
                }
            }
            $gw   = $this->_num($sel($x, 'gw'));
            $qs   = (int) round($this->_num($sel($x, 'sheet')));
            // Sheet: 1 baris packing list = 1 palet (tidak dipecah menjadi baby coil).
            $qr   = $qs > 0 ? 1 : max(1, (int) $sel($x, 'qty'));
            $pack = trim((string) $sel($x, 'pack'));
            $m    = $cocok($nm) ?: $cocok($alias);
            $base = [
                'nm_alias'      => $alias,
                'original_name' => $nm,
                'length_m'      => $this->_num($sel($x, 'len')),
                'bpm'           => trim((string) $sel($x, 'bpm')),
                'pack_no'       => $pack === '' ? '' : 'PK-' . str_pad((string) (int) $pack, 2, '0', STR_PAD_LEFT),
                'qty_sheet_do'  => $qs > 0 ? $qs : null,
                'id_po_detail'  => $m ? $m['id_po_detail'] : '',
                'id_material'   => $m ? $m['id_material'] : '',
                'match'         => $m ? $m['nm_barang'] : '',
            ];
            if ($qr > 1) {
                $out[] = $base + ['coil_no' => $coil, 'parent_coil_no' => '', 'is_baby' => 0, 'is_mother' => 1, 'qty_roll' => $qr,
                    'net_weight' => $nw, 'gross_weight' => $gw, 'internal_code' => $inisial . ($coil === '' ? '' : '-' . $coil) . '-' . sprintf('%03d', $counter++)];
                for ($bc = 1; $bc <= $qr; $bc++) {
                    $bn = $coil . '-' . sprintf('%02d', $bc);
                    $out[] = $base + ['coil_no' => $bn, 'parent_coil_no' => $coil, 'is_baby' => 1, 'is_mother' => 0, 'qty_roll' => 1,
                        'net_weight' => round($nw / $qr, 4), 'gross_weight' => round($gw / $qr, 4), 'internal_code' => $inisial . '-' . $bn . '-' . sprintf('%03d', $counter++)];
                }
            } else {
                $out[] = $base + ['coil_no' => $coil, 'parent_coil_no' => '', 'is_baby' => 0, 'is_mother' => 0, 'qty_roll' => 1,
                    'net_weight' => $nw, 'gross_weight' => $gw, 'internal_code' => $inisial . ($coil === '' ? '' : '-' . $coil) . '-' . sprintf('%03d', $counter++)];
            }
        }

        if (!$out) {
            $this->_json(['status' => 0, 'msg' => 'Tidak ada data coil yang terbaca dari file. Pastikan memakai template dari tombol Download Template.']);
            return;
        }
        $this->_json(['status' => 1, 'file' => $_FILES['packing_list']['name'], 'coils' => $out]);
    }

    /* ================================================================== simpan */

    public function save_ros()
    {
        $no_ros = trim((string) $this->input->post('id'));
        $this->auth->restrict($no_ros === '' ? $this->addPermission : $this->managePermission);

        if (!$this->_db_siap()) {
            $this->_json(['status' => 0, 'msg' => 'Database belum siap: migrasi ROS Tahap 2 (ros/migrations/001_ros_import_tahap2.sql) belum dijalankan.']);
            return;
        }

        $lama = null;
        if ($no_ros !== '') {
            $lama = $this->ros_model->get_ros($no_ros);
            if (!$lama) {
                $this->_json(['status' => 0, 'msg' => 'ROS tidak ditemukan.']);
                return;
            }
            if ((int) $lama['sts'] !== 0) {
                $this->_json(['status' => 0, 'msg' => 'ROS sudah Closed dan tidak bisa diubah.']);
                return;
            }
        }

        // ---------- PO & supplier
        $no_surat = (string) $this->input->post('no_po');
        $po = $this->ros_model->get_po($no_surat);
        if (!$po || !in_array($po['loi'], ['Import', 'Lokal'], true) || (string) $po['status'] !== '2') {
            $this->_json(['status' => 0, 'msg' => 'Pilih PO Material Import atau Lokal yang sudah Approved.']);
            return;
        }
        $lokal = $po['loi'] === 'Lokal';
        if ($po['id_suplier'] !== (string) $this->input->post('id_supplier')) {
            $this->_json(['status' => 0, 'msg' => 'PO tidak sesuai dengan supplier yang dipilih.']);
            return;
        }
        $dp = $this->ros_model->dp_status($no_surat);
        if ($dp['ada_dp'] && !$dp['dibayar']) {
            $this->_json(['status' => 0, 'msg' => 'PO ' . $no_surat . ' punya term DP yang belum lunas (' . implode(', ', $dp['belum']) . '). DP harus lunas sebelum ROS.']);
            return;
        }

        // ---------- header angka (Lokal: tanpa PIB, kurs 1)
        $kurs = $lokal ? 1 : $this->_num($this->input->post('kurs_pib'));
        $net  = $this->_num($this->input->post('net_kg_pib'));
        if ($lokal) {
            // tidak ada PIB, LS, Insurance, Others, F&C
        } elseif ($kurs <= 0) {
            $this->_json(['status' => 0, 'msg' => 'PIB Exchange Rate wajib diisi.']);
            return;
        }
        if (!$lokal && $net <= 0) {
            $this->_json(['status' => 0, 'msg' => 'Total Net KG PIB wajib diisi.']);
            return;
        }
        $fc_in = (array) $this->input->post('fc');
        $fc = [];
        foreach (array_keys($this->ros_model->fc_items) as $k) {
            $fc[$k] = $lokal ? 0 : $this->_num($fc_in[$k] ?? 0);
        }
        $h = [
            'kurs_pib'       => $kurs,
            'cost_ls'        => $lokal ? 0 : $this->_num($this->input->post('cost_ls')),
            'ppn_ls'         => $lokal ? 0 : $this->_num($this->input->post('ppn_ls')),
            'pph_ls'         => $lokal ? 0 : $this->_num($this->input->post('pph_ls')),
            'cost_insurance' => $lokal ? 0 : $this->_num($this->input->post('cost_insurance')),
            'fwd_rate'       => $lokal ? 0 : $this->ros_model->fwd_rate('import'),
            'fc'             => $fc,
        ];

        // ---------- coil packing list (opsional saat draft)
        $coils = json_decode((string) $this->input->post('coils_json'), true);
        $coils = is_array($coils) ? $coils : [];
        $kg_coil = [];
        foreach ($coils as $c) {
            $id = (string) ($c['id_po_detail'] ?? '');
            $kg_coil[$id] = ($kg_coil[$id] ?? 0) + (float) ($c['net_weight'] ?? 0);
        }

        // ---------- Surat Jalan Supplier (PO Lokal): wajib minimal satu bila packing list sudah ada; disimpan dipisah koma
        $sj_list = [];
        if ($lokal) {
            foreach ((array) $this->input->post('sj') as $s) {
                $s = trim(str_replace(',', ' ', (string) $s));
                if ($s !== '' && !in_array($s, $sj_list, true)) {
                    $sj_list[] = $s;
                }
            }
            if ($coils && !$sj_list) {
                $this->_json(['status' => 0, 'msg' => 'Surat Jalan Supplier wajib diisi minimal satu (PO Lokal) setelah packing list diupload.']);
                return;
            }
        }
        $sj_txt = implode(', ', $sj_list);

        // ---------- material: dari data PO di server, Kg & LS dari form
        $mat_in = (array) $this->input->post('mats');
        $mats = [];
        foreach ($this->ros_model->po_materials($no_surat, $no_ros) as $m) {
            $id = $m['id_po_detail'];
            $kg = isset($kg_coil[$id]) ? round($kg_coil[$id], 4) : $this->_num($mat_in[$id]['kg'] ?? 0);
            if ($kg <= 0) {
                continue;
            }
            if ($kg > $m['sisa_kg'] + 0.01) {
                $this->_json(['status' => 0, 'msg' => 'Kg ' . ($m['nm_alias'] ?: $m['nm_barang']) . ' (' . number_format($kg, 2) . ') melebihi sisa PO (' . number_format($m['sisa_kg'], 2) . ' Kg).']);
                return;
            }
            $m['kg']    = $kg;
            $m['ls_yn'] = (!$lokal && ($mat_in[$id]['ls_yn'] ?? 'N') === 'Y') ? 'Y' : 'N';
            if ($lokal) {
                $m['bm_persen'] = 0;
            }
            $mats[] = $m;
        }
        if (!$mats) {
            $this->_json(['status' => 0, 'msg' => 'Isi Kg Unit minimal untuk satu material.']);
            return;
        }
        $ids_ok = array_column($mats, 'id_po_detail');
        foreach ($coils as $c) {
            if (!in_array((string) ($c['id_po_detail'] ?? ''), $ids_ok, true)) {
                $this->_json(['status' => 0, 'msg' => 'Coil ' . ($c['coil_no'] ?? '') . ' tidak cocok dengan material PO. Upload ulang packing list.']);
                return;
            }
        }

        $others = [];
        foreach ($lokal ? [] : (array) $this->input->post('others') as $o) {
            $nilai = $this->_num($o['nilai'] ?? 0);
            $ket   = trim((string) ($o['ket'] ?? ''));
            if ($nilai == 0 && $ket === '') {
                continue;
            }
            $others[] = ['no_ref' => trim((string) ($o['no_ref'] ?? '')), 'ket' => $ket, 'nilai' => $nilai];
        }

        $hasil = $this->ros_model->hitung($h, $mats, $others);

        // ---------- upload dokumen PIB
        $link_doc = $lama ? $lama['link_doc'] : '';
        if (!empty($_FILES['upload_pib']['name'])) {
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
            if (!$this->upload->do_upload('upload_pib')) {
                $this->_json(['status' => 0, 'msg' => 'Upload Doc PIB gagal: ' . strip_tags($this->upload->display_errors())]);
                return;
            }
            $link_doc = 'uploads/ros/' . $this->upload->data('file_name');
        }

        $user = $this->auth->user_id();
        $now  = date('Y-m-d H:i:s');
        $supplier = $this->db->select('name_suplier')->get_where('master_supplier', ['id_suplier' => $po['id_suplier']])->row();

        $header = [
            'no_sj_supplier' => $sj_txt,
            'no_po'          => $no_surat,
            'tipe_po'        => $lokal ? 'Lokal' : 'Import',
            'id_supplier'    => $po['id_suplier'],
            'nm_supplier'    => $supplier ? $supplier->name_suplier : '',
            'link_doc'       => $link_doc,
            'kurs_pib'       => $kurs,
            'gross_kg_pib'   => $this->_num($this->input->post('gross_kg_pib')),
            'net_kg_pib'     => $net,
            'nilai_po_usd'   => $hasil['tot']['usd'],
            'nilai_pib_rp'   => $hasil['tot']['rp'],
            'cost_ls'        => $h['cost_ls'],
            'ppn_ls'         => $h['ppn_ls'],
            'pph_ls'         => $h['pph_ls'],
            'cost_insurance' => $h['cost_insurance'],
            'freight_cost'   => $hasil['tot']['fwd'],
            'total_inventory' => $hasil['tot']['inv'],
        ] + $fc;
        foreach ($this->kolom_teks as $k) {
            $header[$k] = trim((string) $this->input->post($k));
        }
        foreach ($this->kolom_tanggal as $k) {
            $v = trim((string) $this->input->post($k));
            $header[$k] = preg_match('/^\d{4}-\d{2}-\d{2}$/', $v) ? $v : null;
        }

        $this->db->trans_begin();

        if ($lama) {
            $header['modified_by']   = $user;
            $header['modified_date'] = $now;
            $this->db->update('tr_ros', $header, ['id' => $no_ros]);
        } else {
            $no_ros = $this->ros_model->generate_no_ros();
            $header['id']           = $no_ros;
            $header['sts']          = 0;
            $header['created_by']   = $user;
            $header['created_date'] = $now;
            $this->db->insert('tr_ros', $header);
        }

        $this->db->delete('tr_ros_detail', ['no_ros' => $no_ros]);
        foreach ($hasil['mats'] as $m) {
            $this->db->insert('tr_ros_detail', [
                'tipe_po'           => $lokal ? 'Lokal' : 'Import',
                'no_po'             => $no_surat,
                'no_ros'            => $no_ros,
                'id_po_detail'      => $m['id_po_detail'],
                'id_barang'         => $m['id_material'],
                'nm_barang'         => $m['nm_barang'],
                'nm_alias'          => $m['nm_alias'],
                'currency'          => $po['matauang'],
                'price_unit'        => $m['price_unit'],
                'qty_po'            => $m['po_kg'],
                'in_qty'            => $m['used_kg'],
                'sisa_qty'          => $m['sisa_kg'] - $m['kg'],
                'qty_packing_list'  => $m['kg'],
                'bm_persen'         => $m['bm_persen'],
                'ls_yn'             => $m['ls_yn'],
                'total_usd'         => $m['total_usd'],
                'total_rp'          => $m['total_rp'],
                'nilai_bm'          => $m['nilai_bm'],
                'prorate_ls'        => $m['prorate_ls'],
                'nilai_freight'     => $m['nilai_freight'],
                'prorate_insurance' => $m['prorate_insurance'],
                'prorate_other'     => $m['prorate_other'],
                'total_inventory'   => $m['total_inventory'],
                'cost_book'         => $m['cost_book'],
                'created_by'        => $user,
                'created_on'        => $now,
            ]);
        }

        $this->db->delete('tr_ros_custom_pib', ['no_ros' => $no_ros]);
        foreach ($others as $o) {
            $this->db->insert('tr_ros_custom_pib', [
                'no_ros'             => $no_ros,
                'no_ref'             => $o['no_ref'],
                'nm_item_pembiayaan' => $o['ket'],
                'nilai_cost'         => $o['nilai'],
                'created_by'         => $user,
                'created_date'       => $now,
            ]);
        }

        $this->db->delete('tr_ros_coil', ['no_ros' => $no_ros]);
        $mat_by_id = array_column($mats, null, 'id_po_detail');
        foreach ($coils as $c) {
            $m = $mat_by_id[(string) $c['id_po_detail']];
            $this->db->insert('tr_ros_coil', [
                'no_ros'         => $no_ros,
                'id_po_detail'   => $m['id_po_detail'],
                'id_material'    => $m['id_material'],
                'coil_no'        => substr(trim((string) ($c['coil_no'] ?? '')), 0, 100),
                'nm_alias'       => trim((string) ($c['nm_alias'] ?? '')),
                'original_name'  => trim((string) ($c['original_name'] ?? '')),
                'internal_code'  => trim((string) ($c['internal_code'] ?? '')),
                'net_weight'     => (float) ($c['net_weight'] ?? 0),
                'gross_weight'   => (float) ($c['gross_weight'] ?? 0),
                'length_m'       => (float) ($c['length_m'] ?? 0),
                'bpm'            => trim((string) ($c['bpm'] ?? '')),
                'qty_roll'       => max(1, (int) ($c['qty_roll'] ?? 1)),
                'pack_no'        => trim((string) ($c['pack_no'] ?? '')),
                'qty_sheet_do'   => isset($c['qty_sheet_do']) && (float) $c['qty_sheet_do'] > 0 ? (float) $c['qty_sheet_do'] : null,
                'is_baby'        => empty($c['is_baby']) ? 0 : 1,
                'parent_coil_no' => trim((string) ($c['parent_coil_no'] ?? '')) ?: null,
                'created_by'     => $user,
                'created_date'   => $now,
            ]);
        }

        if ($this->db->trans_status() === false) {
            $this->db->trans_rollback();
            $this->_json(['status' => 0, 'msg' => 'Gagal menyimpan ROS. Silakan coba lagi.']);
            return;
        }
        $this->db->trans_commit();
        $this->_json(['status' => 1, 'msg' => 'ROS ' . $no_ros . ' tersimpan sebagai Draft.', 'id' => $no_ros]);
    }

    /* ============================================================== Close ROS */

    /**
     * Cek kesiapan Close + hitung ulang + susun jurnal JV006 (belum menulis apa pun).
     * Hasil: [hasil, dp, jurnal, err[]]
     */
    private function _siapkan_close($no_ros)
    {
        $this->load->model('ros/ros_jurnal_model');
        $err = [];
        if (!$this->db->field_exists('no_jurnal', 'tr_ros')) {
            return ['err' => ['Database belum siap: migrasi ROS Tahap 3 (ros/migrations/002_ros_close_jurnal.sql) belum dijalankan.']];
        }
        $hasil = $this->ros_model->hitung_ros($no_ros);
        if (!$hasil) {
            return ['err' => ['ROS tidak ditemukan.']];
        }
        $ros = $hasil['ros'];
        if ((int) $ros['sts'] !== 0) {
            return ['err' => ['ROS sudah Closed.']];
        }
        $lokal = $this->ros_model->is_lokal($ros);
        $err = $hasil['err'];
        if (!$lokal && (float) $ros['kurs_pib'] <= 0) {
            $err[] = 'PIB Exchange Rate belum diisi.';
        }
        if (!$hasil['mats']) {
            $err[] = 'ROS belum punya material.';
        }

        if ($lokal && trim((string) ($ros['no_sj_supplier'] ?? '')) === '') {
            $err[] = 'Surat Jalan Supplier belum diisi (wajib minimal satu untuk PO Lokal). Edit ROS dan isi Surat Jalan Supplier.';
        }

        // Packing list wajib dan total N.W. coil per material = Kg Unit ROS
        $coils = $this->ros_model->get_coils($no_ros);
        if (!$coils) {
            $err[] = 'Packing list (coil) belum di-upload. Upload packing list sebelum Close ROS.';
        } else {
            $nw = [];
            foreach ($coils as $c) {
                $nw[$c['id_po_detail']] = ($nw[$c['id_po_detail']] ?? 0) + (float) $c['net_weight'];
            }
            foreach ($hasil['mats'] as $m) {
                if (abs(($nw[$m['id_po_detail']] ?? 0) - $m['kg']) > 0.01) {
                    $err[] = 'Total N.W. coil ' . ($m['nm_alias'] ?: $m['nm_barang']) . ' (' . number_format($nw[$m['id_po_detail']] ?? 0, 2) . ') tidak sama dengan Kg Unit ROS (' . number_format($m['kg'], 2) . ').';
                }
            }
        }

        $dp = $this->ros_model->dp_status($ros['no_po']);
        if ($dp['ada_dp'] && !$dp['dibayar']) {
            $err[] = 'DP PO ' . $ros['no_po'] . ' belum lunas (' . implode(', ', $dp['belum']) . ').';
        }

        if ($lokal) {
            // Lokal: tanpa jurnal ROS (tidak lewat In Transit); jurnal JV003 dibuat saat Submit Incoming.
            $jurnal = ['ok' => true, 'lokal' => true, 'lines' => [], 'message' => ''];
        } else {
            $jurnal = $this->ros_jurnal_model->siapkan($hasil, $dp);
            if (!$jurnal['ok']) {
                $err[] = 'Jurnal: ' . $jurnal['message'];
            }
        }
        return ['hasil' => $hasil, 'dp' => $dp, 'jurnal' => $jurnal, 'coils' => $coils, 'err' => $err, 'lokal' => $lokal];
    }

    /** Isi modal Close ROS (HTML): ringkasan nilai, pratinjau jurnal JV006, daftar masalah. */
    public function close_preview($no_ros = '')
    {
        $this->auth->restrict($this->managePermission);
        $p = $this->_siapkan_close($no_ros);
        $p['no_ros'] = $no_ros;
        $p['fc_items'] = $this->ros_model->fc_items;
        $this->load->view('close_preview', $p);
    }

    public function close_ros()
    {
        $this->auth->restrict($this->managePermission);
        $no_ros = (string) $this->input->post('no_ros');
        $tgl    = (string) $this->input->post('tgl_jurnal');
        if (!preg_match('/^\d{4}-\d{2}-\d{2}$/', $tgl) || strtotime($tgl) === false) {
            $this->_json(['status' => 0, 'msg' => 'Tanggal jurnal tidak valid.']);
            return;
        }
        if ($tgl > date('Y-m-d')) {
            $this->_json(['status' => 0, 'msg' => 'Tanggal jurnal tidak boleh melebihi hari ini.']);
            return;
        }

        $p = $this->_siapkan_close($no_ros);
        if (!empty($p['err'])) {
            $this->_json(['status' => 0, 'msg' => implode("\n", $p['err'])]);
            return;
        }

        $user = $this->auth->user_id();
        // Jurnal ditulis dulu (acc_javh MyISAM tidak ikut transaksi); bila update ROS gagal, jurnal dihapus lagi.
        // Lokal: tidak ada jurnal dan tidak ada pembayaran PIB.
        $res = $p['lokal'] ? ['ok' => true, 'nomor' => null] : $this->ros_jurnal_model->simpan($p['jurnal'], $no_ros, $tgl, $user);
        if (!$res['ok']) {
            $this->_json(['status' => 0, 'msg' => 'Jurnal gagal dibuat: ' . $res['message']]);
            return;
        }

        $this->db->trans_begin();
        $this->ros_model->simpan_hasil($no_ros, $p['hasil']);
        $this->db->where(['id' => $no_ros, 'sts' => 0])->update('tr_ros', [
            'sts'             => 1,
            'status_incoming' => 'open',
            'status_payment'  => $p['lokal'] ? 'close' : 'proses_payment',
            'closed_date'     => date('Y-m-d H:i:s'),
            'closed_by'       => $user,
            'no_jurnal'       => $res['nomor'],
            'modified_by'     => $user,
            'modified_date'   => date('Y-m-d H:i:s'),
        ]);
        $ubah = $this->db->affected_rows();
        if ($this->db->trans_status() === false || $ubah !== 1) {
            $this->db->trans_rollback();
            if ($res['nomor']) {
                $this->ros_jurnal_model->hapus($res['nomor']);
            }
            $this->_json(['status' => 0, 'msg' => 'Gagal menutup ROS (mungkin sudah di-Close dari layar lain). Jurnal dibatalkan.']);
            return;
        }
        $this->db->trans_commit();
        $this->_json(['status' => 1, 'msg' => $p['lokal']
            ? 'ROS ' . $no_ros . ' (Lokal) Closed. Packing list siap untuk Incoming; jurnal JV003 dibuat saat Submit Incoming.'
            : 'ROS ' . $no_ros . ' Closed. Jurnal ' . $res['nomor'] . ' (JV006) dibuat; packing list siap untuk Incoming.']);
    }

    /* ===================================================== Pembayaran PIB (Tahap 4) */

    /** Baris tab Payment Process (JSON untuk DataTables). */
    public function data_payment()
    {
        $this->auth->restrict($this->viewPermission);
        $can = has_permission($this->managePermission);
        $rows = $this->ros_model->daftar_pembayaran();
        $sum = ['belum' => [0, 0], 'diajukan' => [0, 0], 'lunas' => [0, 0]];
        $data = [];
        $warna = ['belum' => 'default', 'ditolak' => 'danger', 'menunggu' => 'warning', 'proses' => 'info', 'lunas' => 'success'];
        foreach ($rows as $r) {
            $g = $r['status'] === 'lunas' ? 'lunas' : ($r['status'] === 'belum' ? 'belum' : 'diajukan');
            $sum[$g][0]++;
            $sum[$g][1] += $r['nominal'];
            $aksi = '-';
            if ($r['status'] === 'belum' && $can) {
                $aksi = '<button type="button" class="btn btn-sm btn-primary btnAjukan" data-ros="' . htmlspecialchars($r['ros']['id']) . '" data-kode="' . htmlspecialchars($r['kode']) . '"'
                    . ' data-ket="' . htmlspecialchars($r['ket']) . '" data-nominal="' . $r['nominal'] . '" data-billing="' . htmlspecialchars((string) $r['ros']['no_biling']) . '">Ajukan</button>';
            } elseif ($r['exp']) {
                $aksi = '<small>' . htmlspecialchars($r['no_doc']) . '</small>';
            }
            $data[] = [
                '<b style="white-space:nowrap">' . htmlspecialchars($r['ros']['id']) . '</b>',
                '<span style="white-space:nowrap">' . htmlspecialchars($r['ros']['no_po']) . '</span>',
                htmlspecialchars((string) $r['ros']['nm_supplier']),
                '<span class="label label-primary">' . htmlspecialchars($r['jenis']) . '</span>',
                htmlspecialchars($r['ket']),
                '<div class="text-right">' . number_format($r['nominal']) . '</div>',
                '<span class="label label-' . $warna[$r['status']] . '">' . htmlspecialchars($r['label']) . '</span>',
                '<div class="text-center">' . $aksi . '</div>',
            ];
        }
        $this->_json(['data' => $data, 'sum' => $sum]);
    }

    /**
     * Ajukan satu komponen pembayaran PIB: membuat tr_expense (exp_pib = 1) + tr_expense_detail berisi akun per baris,
     * lalu muncul di Request Payment (alur Checker -> Management -> Payment yang sudah ada).
     */
    public function ajukan_payment()
    {
        $this->auth->restrict($this->managePermission);
        $no_ros = (string) $this->input->post('no_ros');
        $kode   = (string) $this->input->post('kode');
        $bank   = trim((string) $this->input->post('bank_id'));
        $accno  = trim((string) $this->input->post('accnumber'));
        $accnm  = trim((string) $this->input->post('accname'));

        if ($bank === '' || $accno === '' || $accnm === '') {
            $this->_json(['status' => 0, 'msg' => 'Bank, No. Rekening / Billing, dan Atas Nama wajib diisi.']);
            return;
        }
        $ros = $this->ros_model->get_ros($no_ros);
        if (!$ros || (int) $ros['sts'] !== 1) {
            $this->_json(['status' => 0, 'msg' => 'Pembayaran PIB hanya untuk ROS yang sudah Closed.']);
            return;
        }
        $komp = null;
        foreach ($this->ros_model->komponen_bayar($ros) as $c) {
            if ($c['kode'] === $kode) {
                $komp = $c;
            }
        }
        if (!$komp) {
            $this->_json(['status' => 0, 'msg' => 'Komponen pembayaran tidak ditemukan.']);
            return;
        }
        if ($this->db->where('no_doc', $komp['no_doc'])->count_all_results('tr_expense') > 0) {
            $this->_json(['status' => 0, 'msg' => 'Komponen ini sudah diajukan (' . $komp['no_doc'] . ').']);
            return;
        }
        foreach ($komp['detail'] as $d) {
            if ($d['coa'] === '') {
                $this->_json(['status' => 0, 'msg' => 'Akun untuk ' . $d['deskripsi'] . ' belum ada di Master Jurnal (BUK004 / JV006).']);
                return;
            }
        }

        $user = $this->db->select('nm_lengkap')->get_where('users', ['id_user' => $this->auth->user_id()])->row();
        $nama = $user ? $user->nm_lengkap : (string) $this->auth->user_name();
        $now  = date('Y-m-d H:i:s');
        $info = mb_substr($komp['ket'] . ' - ' . $ros['id'] . ' (PO ' . $ros['no_po'] . ', PIB ' . $ros['no_pengajuan_pib'] . ')', 0, 250);

        $this->db->trans_begin();
        $this->db->insert('tr_expense', [
            'no_doc'      => $komp['no_doc'],
            'tgl_doc'     => date('Y-m-d'),
            'departement' => '6',
            'nama'        => mb_substr($nama, 0, 50),
            'approval'    => mb_substr($nama, 0, 50),
            'status'      => 1,
            'created_by'  => mb_substr($nama, 0, 20),
            'created_on'  => $now,
            'approved_by' => mb_substr($nama, 0, 20),
            'approved_on' => $now,
            'jumlah'      => $komp['nominal'],
            'informasi'   => $info,
            'bank_id'     => mb_substr($bank, 0, 50),
            'accnumber'   => mb_substr($accno, 0, 100),
            'accname'     => mb_substr($accnm, 0, 100),
            'exp_pib'     => '1',
        ]);
        foreach ($komp['detail'] as $d) {
            $this->db->insert('tr_expense_detail', [
                'tanggal'     => date('Y-m-d'),
                'no_doc'      => $komp['no_doc'],
                'deskripsi'   => $d['deskripsi'],
                'qty'         => 1,
                'harga'       => $d['nilai'],
                'total_harga' => $d['nilai'],
                'keterangan'  => mb_substr($d['deskripsi'] . ' - ' . $ros['id'] . ' PO ' . $ros['no_po'], 0, 2000),
                'status'      => 0,
                'expense'     => $d['nilai'],
                'coa'         => $d['coa'],
                'created_by'  => mb_substr($nama, 0, 20),
                'created_on'  => $now,
            ]);
        }
        if ($this->db->trans_status() === false) {
            $this->db->trans_rollback();
            $this->_json(['status' => 0, 'msg' => 'Gagal mengajukan pembayaran.']);
            return;
        }
        $this->db->trans_commit();
        $this->_json(['status' => 1, 'msg' => $komp['ket'] . ' (Rp ' . number_format($komp['nominal']) . ') diajukan sebagai ' . $komp['no_doc'] . '. Lanjutkan di menu Request Payment.']);
    }

    public function del_ros()
    {
        $this->auth->restrict($this->deletePermission);
        $no_ros = (string) $this->input->post('no_ros');
        $ros = $this->ros_model->get_ros($no_ros);
        if (!$ros) {
            $this->_json(['status' => 0, 'msg' => 'ROS tidak ditemukan.']);
            return;
        }
        if ((int) $ros['sts'] !== 0) {
            $this->_json(['status' => 0, 'msg' => 'ROS yang sudah Closed tidak bisa dihapus.']);
            return;
        }

        $this->db->trans_begin();
        $this->db->delete('tr_ros_detail', ['no_ros' => $no_ros]);
        $this->db->delete('tr_ros_custom_pib', ['no_ros' => $no_ros]);
        if ($this->db->table_exists('tr_ros_coil')) {
            $this->db->delete('tr_ros_coil', ['no_ros' => $no_ros]);
        }
        $this->db->delete('tr_ros', ['id' => $no_ros]);
        if ($this->db->trans_status() === false) {
            $this->db->trans_rollback();
            $this->_json(['status' => 0, 'msg' => 'Gagal menghapus ROS.']);
            return;
        }
        $this->db->trans_commit();
        if ($ros['link_doc'] && strpos($ros['link_doc'], 'uploads/ros/') === 0 && is_file(FCPATH . $ros['link_doc'])) {
            @unlink(FCPATH . $ros['link_doc']);
        }
        $this->_json(['status' => 1, 'msg' => 'ROS ' . $no_ros . ' dihapus.']);
    }
}
