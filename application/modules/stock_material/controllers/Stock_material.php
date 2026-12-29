<?php

if (!defined('BASEPATH')) {
	exit('No direct script access allowed');
}

/*
 * @author Ichsan
 * @copyright Copyright (c) 2019, Ichsan
 *
 * This is controller for Master Supplier
 */

class Stock_material extends Admin_Controller
{
	//Permission
	protected $viewPermission 	= 'Warehouse_material.View';
	protected $addPermission  	= 'Warehouse_material.Add';
	protected $managePermission = 'Warehouse_material.Manage';
	protected $deletePermission = 'Warehouse_material.Delete';

	public function __construct()
	{
		parent::__construct();

		$this->load->library(array('Mpdf', 'upload', 'Image_lib'));
		$this->load->model(array(
			'stock_material/Inventory_4_model',
			'stock_material/Serverside_model',
			'Aktifitas/aktifitas_model',
		));
		$this->template->title('Manage Data Supplier');
		$this->template->page_icon('fa fa-building-o');

		date_default_timezone_set('Asia/Bangkok');
	}
	public function index_before()
	{
		$id_bentuk = $this->uri->segment(3);
		$this->auth->restrict($this->viewPermission);
		$session = $this->session->userdata('app_session');
		$this->template->page_icon('fa fa-users');
		$deleted = '0';
		$data = $this->Inventory_4_model->get_data_category3();
		$this->template->set('results', $data);
		$this->template->title('Stock Material');
		$this->template->render('index');
	}
	public function index()
	{
		$id_bentuk = $this->uri->segment(3);
		$this->auth->restrict($this->viewPermission);
		$session = $this->session->userdata('app_session');
		$this->template->page_icon('fa fa-users');
		$deleted = '0';
		$this->template->title('Stock Material');
		$this->template->render('index2');
	}

	public function data_side_material()
	{
		$this->Serverside_model->getDataJSON();
	}

	public function data_side_material_grw()
	{
		$this->auth->restrict($this->viewPermission);
		if ((string)$this->input->post('gudang') === '1') {
			$this->load->model('stock_material/Stock_raw_material_model', 'raw_stock');
			try {
				$result = $this->raw_stock->table($this->input->post(null, false));
			} catch (InvalidArgumentException $e) {
				$this->output->set_status_header(400)->set_content_type('application/json')
					->set_output(json_encode(array('error'=>$e->getMessage())));
				return;
			}
			$this->output->set_content_type('application/json')->set_output(json_encode($result));
			return;
		}
		$this->Serverside_model->getDataJSON_GRW();
	}

	public function export_raw_material()
	{
		$this->auth->restrict($this->viewPermission);
		$this->load->model('stock_material/Stock_raw_material_model', 'raw_stock');
		try {
			$filters = $this->raw_stock->filters($this->input->get(null, false));
			$meta = $this->raw_stock->resolve($filters);
			if (!$meta['available']) {
				show_error('Snapshot stok tanggal '.$filters['stock_date'].' belum tersedia.', 404);
				return;
			}
		} catch (InvalidArgumentException $e) {
			show_error(htmlspecialchars($e->getMessage(), ENT_QUOTES, 'UTF-8'), 400);
			return;
		}
		require_once APPPATH.'libraries/PHPExcel.php';
		require_once dirname(__DIR__).'/libraries/Stock_raw_material_excel.php';
		$exporter = new Stock_raw_material_excel();
		$direction = $this->input->get('direction') === 'desc' ? 'desc' : 'asc';
		$book = $exporter->build($this->raw_stock, $filters, $meta, $direction);
		header('Content-Type: application/vnd.openxmlformats-officedocument.spreadsheetml.sheet');
		header('Content-Disposition: attachment; filename="Stock_Raw_Material_'.$filters['stock_date'].'.xlsx"');
		header('Cache-Control: max-age=0');
		try {
			$writer = PHPExcel_IOFactory::createWriter($book, 'Excel2007');
			$writer->setUseDiskCaching(true, sys_get_temp_dir());
			$writer->save('php://output');
		} finally { $book->disconnectWorksheets(); }
	}

	public function data_side_material_booking()
	{
		$this->Serverside_model->getDataJSON_booking();
	}

	/**
	 * Definisi kolom template upload stok = field tabel stock_material yang boleh diisi upload.
	 * Field sistem (id_stock, created_by/on, modified_by/on, deleted, deleted_by, deleted_date) diisi otomatis.
	 * Format tiap entri: field => array(label_header, tipe, wajib).
	 * Tipe: material|gudang|customer|text|num|num_pos|enum_do|enum_aktif.
	 */
	private function _stock_upload_fields()
	{
		return array(
			'id_stock'           => array('id_stock', 'system', false),
			'id_category3'       => array('id_category3', 'material', true),
			'nama_material'      => array('nama_material', 'text', false),
			'width'              => array('width', 'num', false),
			'length'             => array('length', 'num', false),
			'id_bentuk'          => array('id_bentuk', 'text', false),
			'lotno'              => array('lotno', 'text', true),
			'qty'                => array('qty', 'num_pos', true),
			'weight'             => array('weight', 'num_pos', true),
			'totalweight'        => array('totalweight', 'num', false),
			'booking'            => array('booking', 'num', false),
			'thickness'          => array('thickness', 'num', false),
			'aktif'              => array('aktif', 'enum_aktif', false),
			'id_gudang'          => array('id_gudang', 'gudang', true),
			'created_by'         => array('created_by', 'system', false),
			'created_on'         => array('created_on', 'system', false),
			'modified_by'        => array('modified_by', 'system', false),
			'modified_on'        => array('modified_on', 'system', false),
			'deleted'            => array('deleted', 'system', false),
			'deleted_by'         => array('deleted_by', 'system', false),
			'deleted_date'       => array('deleted_date', 'system', false),
			'no_po'              => array('no_po', 'text', false),
			'id_incoming'        => array('id_incoming', 'text', false),
			'lot_slitting'       => array('lot_slitting', 'text', false),
			'sisa_potongan'      => array('sisa_potongan', 'num', false),
			'detail_potongan'    => array('detail_potongan', 'text', false),
			'keterangan'         => array('keterangan', 'text', false),
			'id_roll'            => array('id_roll', 'text', false),
			'panjang'            => array('panjang', 'num', false),
			'actual_berat'       => array('actual_berat', 'num', false),
			'selisih'            => array('selisih', 'num', false),
			'sisa_spk'           => array('sisa_spk', 'num', false),
			'no_surat'           => array('no_surat', 'text', false),
			'customer'           => array('customer', 'customer', false),
			'delivery_book'      => array('delivery_book', 'num', false),
			'status_do'          => array('status_do', 'enum_do', false),
			'total_kirim'        => array('total_kirim', 'num', false),
			'no_kirim'           => array('no_kirim', 'text', false),
			'costbook'           => array('costbook', 'num', false),
			'on_proses'          => array('on_proses', 'text', false),
			'id_dt_spkmarketing' => array('id_dt_spkmarketing', 'text', false),
			'harga_deal'         => array('harga_deal', 'num', false),
			'tipe_material'      => array('tipe_material', 'text', false),
			'qty_sheet'          => array('qty_sheet', 'num', false)
		);
	}

	/**
	 * Download template Excel untuk upload stok stock_material.
	 * Sheet "Stok" = baris input upload (header = nama field tabel stock_material);
	 * sheet "Gudang", "Material", "Customer" = referensi ID yang valid.
	 */
	public function template_stock()
	{
		$this->auth->restrict($this->addPermission);
		require_once APPPATH . 'libraries/PHPExcel.php';

		$fields = $this->_stock_upload_fields();
		$book = new PHPExcel();

		$sheet = $book->setActiveSheetIndex(0);
		$sheet->setTitle('Stok');
		$sheet->setCellValueExplicit('A1', 'Isi mulai baris 3. Nama kolom header (baris 2) dipakai untuk pemetaan, jangan diubah. Kolom tebal wajib diisi. Kolom berlatar HIJAU = field yang terisi pada baris stok nyata; kolom lain cukup dikosongkan. Kolom sistem (id_stock, created_, modified_, deleted_) hanya referensi dan diabaikan saat upload. Baris CONTOH dilewati otomatis.', 's');
		/* Kolom hijau: field yang berisi nilai pada contoh baris INSERT stock_material.
		   Field sistem (id_stock, created_by, created_on, modified_by, modified_on,
		   deleted, deleted_by, deleted_date) dikecualikan dari template. */
		$green = array(
			'id_category3' => true, 'nama_material' => true, 'width' => true, 'id_bentuk' => true,
			'lotno' => true, 'qty' => true, 'weight' => true, 'totalweight' => true,
			'thickness' => true, 'id_gudang' => true, 'detail_potongan' => true,
			'sisa_spk' => true, 'no_surat' => true
		);
		$greenStyle = array(
			'fill' => array(
				'type'  => PHPExcel_Style_Fill::FILL_SOLID,
				'color' => array('rgb' => 'C6EFCE')
			)
		);
		$c = 0;
		foreach ($fields as $field => $def) {
			$col = PHPExcel_Cell::stringFromColumnIndex($c);
			$sheet->setCellValueExplicit($col . '2', $def[0], 's');
			$sheet->getStyle($col . '2')->getFont()->setBold($def[2]);
			if (isset($green[$field])) {
				$sheet->getStyle($col . '2')->applyFromArray($greenStyle);
				$sheet->getStyle($col . '3')->applyFromArray($greenStyle);
			}
			$sheet->getColumnDimension($col)->setWidth(20);
			$c++;
		}
		$contoh = array(
			'id_category3' => 'I2000032',
			'lotno'        => 'LOT-CONTOH-001',
			'width'        => 400.00,
			'thickness'    => 0.50,
			'qty'          => 1,
			'weight'       => 1023.80,
			'id_gudang'    => '2',
			'keterangan'   => 'CONTOH — hapus baris ini sebelum upload'
		);
		$c = 0;
		foreach ($fields as $field => $def) {
			$col = PHPExcel_Cell::stringFromColumnIndex($c);
			if (isset($contoh[$field])) {
				if (is_string($contoh[$field])) {
					$sheet->setCellValueExplicit($col . '3', $contoh[$field], 's');
				} else {
					$sheet->setCellValue($col . '3', $contoh[$field]);
				}
			}
			$c++;
		}

		$gudang = $this->db->order_by('id_gudang', 'ASC')->get('ms_gudang')->result();
		$sheetG = $book->createSheet(1);
		$sheetG->setTitle('Gudang');
		$sheetG->setCellValueExplicit('A1', 'id_gudang', 's');
		$sheetG->setCellValueExplicit('B1', 'nama_gudang', 's');
		$sheetG->getStyle('A1')->getFont()->setBold(true);
		$sheetG->getStyle('B1')->getFont()->setBold(true);
		$r = 2;
		foreach ($gudang as $g) {
			$sheetG->setCellValueExplicit('A' . $r, (string) $g->id_gudang, 's');
			$sheetG->setCellValueExplicit('B' . $r, (string) $g->nama_gudang, 's');
			$r++;
		}
		$sheetG->getColumnDimension('A')->setWidth(14);
		$sheetG->getColumnDimension('B')->setWidth(34);

		$material = $this->db->select('id_category3, nama, id_bentuk, thickness')
			->where('deleted', '0')->order_by('id_category3', 'ASC')
			->get('ms_inventory_category3')->result();
		$sheetM = $book->createSheet(2);
		$sheetM->setTitle('Material');
		$sheetM->setCellValueExplicit('A1', 'id_category3', 's');
		$sheetM->setCellValueExplicit('B1', 'nama_material', 's');
		$sheetM->setCellValueExplicit('C1', 'id_bentuk', 's');
		$sheetM->setCellValueExplicit('D1', 'thickness', 's');
		foreach (array('A', 'B', 'C', 'D') as $colM) {
			$sheetM->getStyle($colM . '1')->getFont()->setBold(true);
			$sheetM->getColumnDimension($colM)->setWidth(26);
		}
		$r = 2;
		foreach ($material as $m) {
			$sheetM->setCellValueExplicit('A' . $r, (string) $m->id_category3, 's');
			$sheetM->setCellValueExplicit('B' . $r, (string) $m->nama, 's');
			$sheetM->setCellValueExplicit('C' . $r, (string) $m->id_bentuk, 's');
			$sheetM->setCellValueExplicit('D' . $r, (string) $m->thickness, 's');
			$r++;
		}

		$customer = $this->db->select('id_customer, name_customer')
			->order_by('id_customer', 'ASC')->get('master_customers')->result();
		$sheetC = $book->createSheet(3);
		$sheetC->setTitle('Customer');
		$sheetC->setCellValueExplicit('A1', 'customer', 's');
		$sheetC->setCellValueExplicit('B1', 'name_customer', 's');
		$sheetC->getStyle('A1')->getFont()->setBold(true);
		$sheetC->getStyle('B1')->getFont()->setBold(true);
		$r = 2;
		foreach ($customer as $cu) {
			$sheetC->setCellValueExplicit('A' . $r, (string) $cu->id_customer, 's');
			$sheetC->setCellValueExplicit('B' . $r, (string) $cu->name_customer, 's');
			$r++;
		}
		$sheetC->getColumnDimension('A')->setWidth(16);
		$sheetC->getColumnDimension('B')->setWidth(40);

		header('Content-Type: application/vnd.openxmlformats-officedocument.spreadsheetml.sheet');
		header('Content-Disposition: attachment; filename="Template_Upload_Stock_Material.xlsx"');
		header('Cache-Control: max-age=0');
		try {
			$writer = PHPExcel_IOFactory::createWriter($book, 'Excel2007');
			$writer->save('php://output');
		} finally {
			$book->disconnectWorksheets();
		}
	}

	/**
	 * Proses upload template stok. Pemetaan kolom dibaca dari baris header (baris 2)
	 * sheet Stok, jadi urutan kolom bebas dan template versi lama tetap terbaca.
	 * Baris tervalidasi dimasukkan ke stock_material; satu baris invalid membatalkan seluruh upload.
	 */
	public function upload_stock()
	{
		$this->auth->restrict($this->addPermission);
		$this->output->set_content_type('application/json');

		if (empty($_FILES['file_stok']) || !is_array($_FILES['file_stok'])) {
			echo json_encode(array('status' => 0, 'pesan' => 'File upload tidak ditemukan.'));
			return;
		}
		$file = $_FILES['file_stok'];
		if ((string) $file['error'] !== '0') {
			echo json_encode(array('status' => 0, 'pesan' => 'Upload gagal (kode ' . $file['error'] . ').'));
			return;
		}
		if ((int) $file['size'] > 8 * 1024 * 1024) {
			echo json_encode(array('status' => 0, 'pesan' => 'Ukuran file maksimal 8 MB.'));
			return;
		}
		$ext = strtolower(pathinfo((string) $file['name'], PATHINFO_EXTENSION));
		if (!in_array($ext, array('xlsx', 'xls', 'csv'), true)) {
			echo json_encode(array('status' => 0, 'pesan' => 'Format file harus .xlsx, .xls, atau .csv.'));
			return;
		}

		$tmp = tempnam(sys_get_temp_dir(), 'stokup') . '.' . $ext;
		if (!move_uploaded_file($file['tmp_name'], $tmp)) {
			echo json_encode(array('status' => 0, 'pesan' => 'Gagal membaca file upload.'));
			return;
		}

		require_once APPPATH . 'libraries/PHPExcel.php';
		$book = null;
		try {
			$book = PHPExcel_IOFactory::load($tmp);
			$sheet = $book->getSheetByName('Stok');
			if ($sheet === null) {
				$sheet = $book->getActiveSheet();
			}
			$lastRow = (int) $sheet->getHighestDataRow();
			$lastCol = PHPExcel_Cell::columnIndexFromString($sheet->getHighestDataColumn()) - 1;

			$fields = $this->_stock_upload_fields();
			$alias = array(
				'id material'        => 'id_category3',
				'nama material'      => 'nama_material',
				'lot number'         => 'lotno',
				'berat satuan (kg)'   => 'weight',
				'gudang (id)'        => 'id_gudang'
			);

			$headerField = array();
			$seen = array();
			for ($c = 0; $c <= $lastCol; $c++) {
				$h = strtolower(trim((string) $sheet->getCellByColumnAndRow($c, 2)->getValue()));
				if ($h === '') {
					continue;
				}
				$f = null;
				if (isset($fields[$h])) {
					$f = $h;
				} elseif (isset($alias[$h])) {
					$f = $alias[$h];
				}
				if ($f !== null && !isset($seen[$f])) {
					$headerField[$c] = $f;
					$seen[$f] = true;
				}
			}
			$missing = array();
			foreach ($fields as $field => $def) {
				if ($def[2] && !isset($seen[$field])) {
					$missing[] = $def[0];
				}
			}
			if (!empty($missing)) {
				echo json_encode(array('status' => 0, 'pesan' => 'Kolom wajib tidak ditemukan pada baris header sheet Stok: ' . implode(', ', $missing) . '.'));
				return;
			}

			$gudangMap = array();
			foreach ($this->db->get('ms_gudang')->result() as $g) {
				$gudangMap[trim((string) $g->id_gudang)] = true;
			}
			$materialMap = array();
			foreach ($this->db->select('id_category3, nama, id_bentuk, thickness')
				->where('deleted', '0')->get('ms_inventory_category3')->result() as $m) {
				$materialMap[trim((string) $m->id_category3)] = $m;
			}
			$customerMap = array();
			foreach ($this->db->select('id_customer')->get('master_customers')->result() as $cu) {
				$customerMap[trim((string) $cu->id_customer)] = true;
			}

			$errors = array();
			$rows = array();
			for ($r = 3; $r <= $lastRow; $r++) {
				$val = array();
				foreach ($fields as $field => $def) {
					$val[$field] = '';
				}
				foreach ($headerField as $c => $f) {
					$raw = $sheet->getCellByColumnAndRow($c, $r)->getValue();
					$val[$f] = ($raw === null) ? '' : trim((string) $raw);
				}

				if ($val['id_category3'] === '' && $val['lotno'] === '' && $val['qty'] === '') {
					continue;
				}
				if (stripos($val['id_category3'] . ' ' . $val['lotno'] . ' ' . $val['keterangan'], 'contoh') !== false) {
					continue;
				}
				if (!isset($materialMap[$val['id_category3']])) {
					$errors[] = 'Baris ' . $r . ': id_category3 "' . $val['id_category3'] . '" tidak dikenal.';
					if (count($errors) >= 10) break;
					continue;
				}
				if ($val['lotno'] === '') {
					$errors[] = 'Baris ' . $r . ': lotno wajib diisi.';
					if (count($errors) >= 10) break;
					continue;
				}
				if (!is_numeric($val['qty']) || (float) $val['qty'] <= 0) {
					$errors[] = 'Baris ' . $r . ': qty harus angka > 0.';
					if (count($errors) >= 10) break;
					continue;
				}
				if (!is_numeric($val['weight']) || (float) $val['weight'] <= 0) {
					$errors[] = 'Baris ' . $r . ': weight (berat satuan) harus angka > 0.';
					if (count($errors) >= 10) break;
					continue;
				}
				if (!isset($gudangMap[$val['id_gudang']])) {
					$errors[] = 'Baris ' . $r . ': id_gudang "' . $val['id_gudang'] . '" tidak dikenal.';
					if (count($errors) >= 10) break;
					continue;
				}
				if ($val['customer'] !== '' && !isset($customerMap[$val['customer']])) {
					$errors[] = 'Baris ' . $r . ': customer "' . $val['customer'] . '" tidak dikenal.';
					if (count($errors) >= 10) break;
					continue;
				}
				if ($val['status_do'] !== '' && !in_array(strtoupper($val['status_do']), array('OPN', 'CLS'), true)) {
					$errors[] = 'Baris ' . $r . ': status_do harus OPN atau CLS.';
					if (count($errors) >= 10) break;
					continue;
				}
				if ($val['aktif'] !== '' && !in_array(strtoupper($val['aktif']), array('Y', 'N'), true)) {
					$errors[] = 'Baris ' . $r . ': aktif harus Y atau N.';
					if (count($errors) >= 10) break;
					continue;
				}

				$master = $materialMap[$val['id_category3']];
				$row = array();
				foreach ($fields as $field => $def) {
					if ($def[1] === 'system') {
						continue;
					}
					$v = $val[$field];
					switch ($def[1]) {
						case 'num':
						case 'num_pos':
							$row[$field] = ($v !== '' && is_numeric($v)) ? (float) $v : null;
							break;
						case 'enum_do':
							$row[$field] = ($v !== '') ? strtoupper($v) : 'OPN';
							break;
						case 'enum_aktif':
							$row[$field] = ($v !== '') ? strtoupper($v) : 'Y';
							break;
						default:
							$row[$field] = ($v !== '') ? $v : null;
							break;
					}
				}
				$row['qty']     = (float) $val['qty'];
				$row['weight']  = (float) $val['weight'];
				$row['id_gudang'] = $val['id_gudang'];
				$row['nama_material'] = ($val['nama_material'] !== '') ? $val['nama_material'] : (string) $master->nama;
				$row['id_bentuk']     = ($val['id_bentuk'] !== '') ? $val['id_bentuk'] : (string) $master->id_bentuk;
				$row['thickness']     = ($val['thickness'] !== '' && is_numeric($val['thickness'])) ? (float) $val['thickness'] : $master->thickness;
				$row['totalweight']   = ($val['totalweight'] !== '' && is_numeric($val['totalweight'])) ? (float) $val['totalweight'] : (float) $val['qty'] * (float) $val['weight'];
				$row['sisa_spk']      = ($val['sisa_spk'] !== '' && is_numeric($val['sisa_spk'])) ? (float) $val['sisa_spk'] : (float) $val['weight'];
				$row['no_surat']      = ($val['no_surat'] !== '') ? $val['no_surat'] : 'upload';
				$row['created_on']    = date('Y-m-d H:i:s');
				$row['created_by']    = $this->auth->user_id();
				$row['deleted']       = 0;
				$rows[] = $row;
			}

			if (!empty($errors)) {
				echo json_encode(array('status' => 0, 'pesan' => 'Validasi gagal, tidak ada data disimpan:<br>- ' . implode('<br>- ', $errors)));
				return;
			}
			if (empty($rows)) {
				echo json_encode(array('status' => 0, 'pesan' => 'Tidak ada baris stok yang terbaca pada sheet Stok.'));
				return;
			}

			$this->db->trans_begin();
			foreach ($rows as $row) {
				$this->db->insert('stock_material', $row);
			}
			if ($this->db->trans_status() === FALSE) {
				$this->db->trans_rollback();
				echo json_encode(array('status' => 0, 'pesan' => 'Gagal menyimpan ke database. Upload dibatalkan.'));
				return;
			}
			$this->db->trans_commit();
			echo json_encode(array('status' => 1, 'pesan' => 'Upload berhasil: ' . count($rows) . ' baris stok ditambahkan.', 'inserted' => count($rows)));
		} catch (Exception $e) {
			echo json_encode(array('status' => 0, 'pesan' => 'Gagal membaca file: ' . $e->getMessage()));
			return;
		} finally {
			if ($book !== null) {
				@$book->disconnectWorksheets();
			}
			@unlink($tmp);
		}
	}

	public function data_warehouse_date()
	{
		$this->auth->restrict($this->viewPermission);
		$this->load->model('stock_material/Warehouse_stock_date_model', 'dated_warehouse');
		try {
			$result=$this->dated_warehouse->table($this->input->post(null,false));
		} catch (InvalidArgumentException $e) {
			$this->output->set_status_header(400)->set_content_type('application/json')->set_output(json_encode(array('error'=>$e->getMessage())));
			return;
		}
		$this->output->set_content_type('application/json')->set_output(json_encode($result));
	}

	public function export_warehouse_date()
	{
		$this->auth->restrict($this->viewPermission);
		$this->load->model('stock_material/Warehouse_stock_date_model', 'dated_warehouse');
		try {
			$filters=$this->dated_warehouse->filters($this->input->get(null,false));
			$meta=$this->dated_warehouse->resolve($filters);
			if (!$meta['available']) {
				show_error('Snapshot stok tanggal '.$filters['stock_date'].' belum tersedia.',404);
				return;
			}
		} catch (InvalidArgumentException $e) {
			show_error(htmlspecialchars($e->getMessage(),ENT_QUOTES,'UTF-8'),400);
			return;
		}
		require_once APPPATH.'libraries/PHPExcel.php';
		require_once dirname(__DIR__).'/libraries/Warehouse_stock_date_excel.php';
		$exporter=new Warehouse_stock_date_excel();
		$direction=$this->input->get('direction')==='desc' ? 'desc' : 'asc';
		$book=$exporter->build($this->dated_warehouse,$filters,$meta,$direction);
		header('Content-Type: application/vnd.openxmlformats-officedocument.spreadsheetml.sheet');
		header('Content-Disposition: attachment; filename="Stock_Gudang_'.$filters['gudang'].'_'.$filters['stock_date'].'.xlsx"');
		header('Cache-Control: max-age=0');
		try {
			$writer=PHPExcel_IOFactory::createWriter($book,'Excel2007');
			$writer->setUseDiskCaching(true,sys_get_temp_dir());
			$writer->save('php://output');
		} finally { $book->disconnectWorksheets(); }
	}


	public function detail()
	{
		$id_category3 = $this->uri->segment(3);
		$this->auth->restrict($this->viewPermission);
		$session = $this->session->userdata('app_session');
		$this->template->page_icon('fa fa-users');
		$data = $this->Inventory_4_model->dapat_stock($id_category3);
		$this->template->set('results', $data);
		$this->template->title('Stock Material');
		$this->template->render('list');
	}

	public function GudangRawMaterial()
	{
		$id_gudang = '1';
		$this->auth->restrict($this->viewPermission);
		$session = $this->session->userdata('app_session');
		$this->template->page_icon('fa fa-users');
		// $gudang = $this->Inventory_4_model->PerGudang($id_gudang);
		// $jumlah = $this->Inventory_4_model->SumPerGudang($id_gudang);
		// $data = [
		// 	'gudang' => $gudang,
		// 	'jumlah' => $jumlah,
		// ];
		// $this->template->set('results', $data);
		$this->template->title('Stock Raw Material');
		$this->template->render('gudang_raw_material');
		// $this->template->render('gudang');
	}
	public function GudangWIP()
	{
		$id_gudang = '2';
		$this->auth->restrict($this->viewPermission);
		$session = $this->session->userdata('app_session');
		$this->template->page_icon('fa fa-users');
		// $gudang = $this->Inventory_4_model->PerGudang($id_gudang);
		// $jumlah = $this->Inventory_4_model->SumPerGudang($id_gudang);
		// $data = [
		// 	'gudang' => $gudang,
		// 	'jumlah' => $jumlah,
		// ];
		// $this->template->set('results', $data);
		$this->template->title('Stock Material WIP');
		$this->template->render('gudang_wip');
	}

	public function GudangFinishGood()
	{
		$id_gudang = '3';
		$this->auth->restrict($this->viewPermission);
		$session = $this->session->userdata('app_session');
		$this->template->page_icon('fa fa-users');
		$this->template->title('Stock Material FG');
		$this->template->render('gudang_fg');
	}

	public function perbooking()
	{
		$id_gudang = '3';
		$this->auth->restrict($this->viewPermission);
		$session = $this->session->userdata('app_session');
		$this->template->page_icon('fa fa-users');
		// $gudang = $this->Inventory_4_model->PerGudang($id_gudang);
		// $jumlah = $this->Inventory_4_model->SumPerGudang($id_gudang);
		// $data = [
		// 	'gudang' => $gudang,
		// 	'jumlah' => $jumlah,
		// ];
		// $this->template->set('results', $data);
		$this->template->title('Stock Booking');
		$this->template->render('perbooking');
	}

	public function GudangScrap()
	{
		$id_gudang = '4';
		$this->auth->restrict($this->viewPermission);
		$session = $this->session->userdata('app_session');
		$this->template->page_icon('fa fa-users');
		$gudang = $this->Inventory_4_model->PerGudang($id_gudang);
		$jumlah = $this->Inventory_4_model->SumPerGudang($id_gudang);
		$data = [
			'gudang' => $gudang,
			'jumlah' => $jumlah,
		];
		$this->template->set('results', $data);
		$this->template->title('Stock Material Scrap');
		$this->template->render('gudang_scrap');
	}
	public function GudangSubcont()
	{
		$id_gudang = '5';
		$this->auth->restrict($this->viewPermission);
		$session = $this->session->userdata('app_session');
		$this->template->page_icon('fa fa-users');
		$gudang = $this->Inventory_4_model->PerGudang($id_gudang);
		$jumlah = $this->Inventory_4_model->SumPerGudang($id_gudang);
		$data = [
			'gudang' => $gudang,
			'jumlah' => $jumlah,
		];
		$this->template->set('results', $data);
		$this->template->title('Stock Material SubCont');
		$this->template->render('gudang_subcont');
	}

	public function editInventory($id)
	{
		$this->auth->restrict($this->viewPermission);
		$session = $this->session->userdata('app_session');
		$this->template->page_icon('fa fa-pencil');
		$deleted = '0';
		$inven = $this->Inventory_4_model->getedit($id);
		$komposisiold = $this->Inventory_4_model->get_data('child_inven_compotition', 'id_category3', $id);
		$komposisi = $this->Inventory_4_model->kompos($id);
		$dimensiold = $this->Inventory_4_model->get_data('child_inven_dimensi', 'id_category3', $id);
		$dimensi = $this->Inventory_4_model->dimensy($id);
		$supl = $this->Inventory_4_model->supl($id);
		$inventory_1 = $this->Inventory_4_model->get_data('ms_inventory_type', 'deleted', $deleted);
		$inventory_2 = $this->Inventory_4_model->get_data('ms_inventory_category1', 'deleted', $deleted);
		$inventory_3 = $this->Inventory_4_model->get_data('ms_inventory_category2', 'deleted', $deleted);
		$maker = $this->Inventory_4_model->get_data('negara');
		$id_bentuk = $this->Inventory_4_model->get_data('ms_bentuk');
		$id_supplier = $this->Inventory_4_model->get_data('master_supplier');
		$id_surface = $this->Inventory_4_model->get_data('ms_surface');
		$dt_suplier = $this->Inventory_4_model->get_data('child_inven_suplier', 'id_category3', $id);
		$data = [
			'inventory_1' => $inventory_1,
			'inventory_2' => $inventory_2,
			'inventory_3' => $inventory_3,
			'komposisi' => $komposisi,
			'dimensi' => $dimensi,
			'id_bentuk' => $id_bentuk,
			'inven' => $inven,
			'maker' => $maker,
			'supl' => $supl,
			'id_surface' => $id_surface,
			'id_supplier' => $id_supplier,
			'dt_suplier' => $dt_suplier
		];
		$this->template->set('results', $data);
		$this->template->title('Add Inventory');
		$this->template->render('edit_inventory');
	}
	public function copyInventory($id)
	{
		$this->auth->restrict($this->viewPermission);
		$session = $this->session->userdata('app_session');
		$this->template->page_icon('fa fa-pencil');
		$deleted = '0';
		$inven = $this->Inventory_4_model->getedit($id);
		$komposisiold = $this->Inventory_4_model->get_data('child_inven_compotition', 'id_category3', $id);
		$komposisi = $this->Inventory_4_model->kompos($id);
		$dimensiold = $this->Inventory_4_model->get_data('child_inven_dimensi', 'id_category3', $id);
		$dimensi = $this->Inventory_4_model->dimensy($id);
		$supl = $this->Inventory_4_model->supl($id);
		$inventory_1 = $this->Inventory_4_model->get_data('ms_inventory_type', 'deleted', $deleted);
		$inventory_2 = $this->Inventory_4_model->get_data('ms_inventory_category1', 'deleted', $deleted);
		$inventory_3 = $this->Inventory_4_model->get_data('ms_inventory_category2', 'deleted', $deleted);
		$maker = $this->Inventory_4_model->get_data('negara');
		$id_bentuk = $this->Inventory_4_model->get_data('ms_bentuk');
		$id_supplier = $this->Inventory_4_model->get_data('master_supplier');
		$id_surface = $this->Inventory_4_model->get_data('ms_surface');
		$dt_suplier = $this->Inventory_4_model->get_data('child_inven_suplier', 'id_category3', $id);
		$data = [
			'inventory_1' => $inventory_1,
			'inventory_2' => $inventory_2,
			'inventory_3' => $inventory_3,
			'komposisi' => $komposisi,
			'dimensi' => $dimensi,
			'id_bentuk' => $id_bentuk,
			'inven' => $inven,
			'maker' => $maker,
			'supl' => $supl,
			'id_surface' => $id_surface,
			'id_supplier' => $id_supplier,
			'dt_suplier' => $dt_suplier
		];
		$this->template->set('results', $data);
		$this->template->title('Add Inventory');
		$this->template->render('copy_inventory');
	}
	public function viewInventory($id)
	{
		$this->auth->restrict($this->viewPermission);
		$session = $this->session->userdata('app_session');
		$this->template->page_icon('fa fa-pencil');
		$deleted = '0';
		$inven = $this->Inventory_4_model->getedit($id);
		$komposisiold = $this->Inventory_4_model->get_data('child_inven_compotition', 'id_category3', $id);
		$komposisi = $this->Inventory_4_model->kompos($id);
		$dimensiold = $this->Inventory_4_model->get_data('child_inven_dimensi', 'id_category3', $id);
		$dimensi = $this->Inventory_4_model->dimensy($id);
		$supl = $this->Inventory_4_model->supl($id);
		$inventory_1 = $this->Inventory_4_model->get_data('ms_inventory_type', 'deleted', $deleted);
		$inventory_2 = $this->Inventory_4_model->get_data('ms_inventory_category1', 'deleted', $deleted);
		$inventory_3 = $this->Inventory_4_model->get_data('ms_inventory_category2', 'deleted', $deleted);
		$maker = $this->Inventory_4_model->get_data('negara');
		$id_bentuk = $this->Inventory_4_model->get_data('ms_bentuk');
		$id_supplier = $this->Inventory_4_model->get_data('master_supplier');
		$id_surface = $this->Inventory_4_model->get_data('ms_surface');
		$dt_suplier = $this->Inventory_4_model->get_data('child_inven_suplier', 'id_category3', $id);
		$data = [
			'inventory_1' => $inventory_1,
			'inventory_2' => $inventory_2,
			'inventory_3' => $inventory_3,
			'komposisi' => $komposisi,
			'dimensi' => $dimensi,
			'id_bentuk' => $id_bentuk,
			'inven' => $inven,
			'maker' => $maker,
			'supl' => $supl,
			'id_surface' => $id_surface,
			'id_supplier' => $id_supplier,
			'dt_suplier' => $dt_suplier
		];
		$this->template->set('results', $data);
		$this->template->title('Add Inventory');
		$this->template->render('view_inventory');
	}
	public function viewBentuk($id)
	{
		$this->auth->restrict($this->viewPermission);
		$id 	= $this->input->post('id');
		$bentuk = $this->db->get_where('ms_bentuk', array('id_bentuk' => $id))->result();
		$dimensi = $this->Bentuk_model->getDimensi($id);
		$data = [
			'bentuk' => $bentuk,
			'dimensi' => $dimensi,
		];
		$this->template->set('results', $data);
		$this->template->render('view_bentuk');
	}


	public function addInventory($id)
	{
		$id_data 	= $this->input->post('id');
		$this->auth->restrict($this->viewPermission);
		$session = $this->session->userdata('app_session');
		$this->template->page_icon('fa fa-pencil');
		$deleted = '0';
		$inventory_1 = $this->Inventory_4_model->get_data('ms_inventory_type', 'deleted', $deleted);
		$maker = $this->Inventory_4_model->get_data('negara');
		$dimensi = $this->Inventory_4_model->get_data('ms_dimensi', 'id_bentuk', $id_data);
		$id_bentuk = $this->Inventory_4_model->get_data('ms_bentuk', 'id_bentuk', $id_data);
		$id_supplier = $this->Inventory_4_model->get_data('master_supplier', 'deleted', $deleted);
		$id_surface = $this->Inventory_4_model->get_data('ms_surface');
		$data = [
			'inventory_1' => $inventory_1,
			'id_bentuk' => $id_bentuk,
			'dimensi' => $dimensi,
			'maker' => $maker,
			'id_surface' => $id_surface,
			'id_supplier' => $id_supplier
		];
		$this->template->set('results', $data);
		$this->template->title('Add Inventory');
		$this->template->render('add_inventory');
	}

	public function AddStock($id)
	{
		$id_category3 = $this->uri->segment(3);
		$id_data 	= $this->input->post('id');
		$this->auth->restrict($this->viewPermission);
		$session = $this->session->userdata('app_session');
		$this->template->page_icon('fa fa-pencil');
		$inventory_3 = $this->Inventory_4_model->GetMaterial($id_category3);
		$gudang = $this->Inventory_4_model->get_data('ms_gudang');
		$data = [
			'inventory_3' => $inventory_3,
			'gudang' => $gudang
		];
		$this->template->set('results', $data);
		$this->template->title('Add Stock');
		$this->template->render('AddStock');
	}

	public function EditStock($id)
	{
		$id_category3 = $this->uri->segment(3);
		$id_data 	= $this->input->post('id');
		$this->auth->restrict($this->viewPermission);
		$session = $this->session->userdata('app_session');
		$this->template->page_icon('fa fa-pencil');
		$inventory_3 = $this->Inventory_4_model->GetMaterial($id_category3);
		$gudang = $this->Inventory_4_model->get_data('ms_gudang');
		$data = [
			'inventory_3' => $inventory_3,
			'gudang' => $gudang
		];
		$this->template->set('results', $data);
		$this->template->title('Add Stock');
		$this->template->render('EditStock');
	}

	public function delDetail()
	{
		$this->auth->restrict($this->deletePermission);
		$id = $this->input->post('id');
		// print_r($id);
		// exit();
		$data = [
			'deleted' 		=> '1',
			'deleted_by' 	=> $this->auth->user_id()
		];

		$this->db->trans_begin();
		$this->db->where('id_dimensi', $id)->update("ms_dimensi", $data);

		if ($this->db->trans_status() === FALSE) {
			$this->db->trans_rollback();
			$status	= array(
				'pesan'		=> 'Gagal Save Item. Thanks ...',
				'status'	=> 0
			);
		} else {
			$this->db->trans_commit();
			$status	= array(
				'pesan'		=> 'Success Save Item. Thanks ...',
				'status'	=> 1
			);
		}

		echo json_encode($status);
	}
	public function PrintHeader($kategori = null)
	{
		ob_clean();
		ob_start();
		$this->auth->restrict($this->managePermission);
		$where_kategori = "";
		if (!empty($kategori)) {
			$where_kategori = " AND c.id_category2 = '" . $kategori . "' ";
		}
		$data['header']  = $this->db->query("	SELECT 
													a.* 
												FROM 
													stock_material a
													LEFT JOIN ms_inventory_category3 b ON a.id_category3=b.id_category3
													LEFT JOIN ms_inventory_category2 c ON b.id_category2=c.id_category2
												WHERE 1=1
													" . $where_kategori . "
											")->result();
		$this->template->title('Data');
		$this->load->view('PrintHeader', $data);
		$html = ob_get_contents();
		require_once('./assets/html2pdf/html2pdf/html2pdf.class.php');
		$html2pdf = new HTML2PDF('L', 'A4', 'en', true, 'UTF-8', array(0, 0, 0, 0));
		$html2pdf->pdf->SetDisplayMode('fullpage');
		$html2pdf->WriteHTML($html);
		ob_end_clean();
		$html2pdf->Output($id . '.pdf', 'I');
	}
	public function deleteInventory()
	{
		$this->auth->restrict($this->deletePermission);
		$id = $this->input->post('id');
		$data = [
			'deleted' 		=> '1',
			'deleted_by' 	=> $this->auth->user_id()
		];

		$this->db->trans_begin();
		$this->db->where('id_category3', $id)->update("ms_inventory_category3", $data);

		if ($this->db->trans_status() === FALSE) {
			$this->db->trans_rollback();
			$status	= array(
				'pesan'		=> 'Gagal Save Item. Thanks ...',
				'status'	=> 0
			);
		} else {
			$this->db->trans_commit();
			$status	= array(
				'pesan'		=> 'Success Save Item. Thanks ...',
				'status'	=> 1
			);
		}

		echo json_encode($status);
	}
	function get_inven2()
	{
		$inventory_1 = $_GET['inventory_1'];
		$data = $this->Inventory_4_model->level_2($inventory_1);
		echo "<select id='inventory_2' name='hd1[1][inventory_2]' class='form-control onchange='get_inv3()'  input-sm select2'>";
		echo "<option value=''>--Pilih--</option>";
		foreach ($data as $key => $st) :
			echo "<option value='$st->id_category1' set_select('inventory_2', $st->id_category1, isset($data->id_category1) && $data->id_category1 == $st->id_category1)>$st->nama
                    </option>";
		endforeach;
		echo "</select>";
	}
	function get_inven3()
	{
		$inventory_2 = $_GET['inventory_2'];
		$data = $this->Inventory_4_model->level_3($inventory_2);

		// print_r($data);
		// exit();
		echo "<select id='inventory_3' name='hd1[1][inventory_3]' class='form-control input-sm select2'>";
		echo "<option value=''>--Pilih--</option>";
		foreach ($data as $key => $st) :
			echo "<option value='$st->id_category2' set_select('inventory_3', $st->id_category2, isset($data->id_category2) && $data->id_category2 == $st->id_category2)>$st->nama
                    </option>";
		endforeach;
		echo "</select>";
	}
	public function saveNewStock()
	{
		$this->auth->restrict($this->addPermission);
		$post = $this->input->post();
		$id_inventory = $post['id_inventory'];
		$this->db->trans_begin();
		$data = [
			'id_category3'			=> $post['id_inventory'],
			'nama_material'			=> $post['nm_inventory'],
			'width'					=> $post['width'],
			'lotno'					=> $post['lotno'],
			'qty'					=> $post['qty'],
			'id_bentuk'					=> $post['id_bentuk'],
			'length'					=> $post['length'],
			'thickness'					=> $post['thickness'],
			'weight'				=> $post['weight'],
			'totalweight'			=> $post['qty'] * $post['weight'],
			'aktif'					=> 'Y',
			'id_gudang'				=> $post['status'],
			'created_on'			=> date('Y-m-d H:i:s'),
			'created_by'			=> $this->auth->user_id(),
			'sisa_spk'				=> $post['weight'],
			'no_surat'				=> 'upload'
		];
		//Add Data
		$this->db->insert('stock_material', $data);

		if ($this->db->trans_status() === FALSE) {
			$this->db->trans_rollback();
			$status	= array(
				'pesan'		=> 'Gagal Save Item. Thanks ...',
				'code'	=> $id_inventory,
				'status'	=> 0

			);
		} else {
			$this->db->trans_commit();
			$status	= array(
				'pesan'		=> 'Success Save Item. invenThanks ...',
				'code'	=> $id_inventory,
				'status'	=> 1

			);
		}

		echo json_encode($status);
	}
	public function saveEditInventory()
	{
		$this->auth->restrict($this->addPermission);
		$session = $this->session->userdata('app_session');
		$code = $this->Inventory_4_model->generate_id();
		$this->db->trans_begin();
		$id = $_POST['hd1']['1']['id_category3'];
		$id_bentuk = $_POST['hd1']['1']['id_bentuk'];
		$numb1 = 0;
		foreach ($_POST['hd1'] as $h1) {
			$numb1++;
			$header1 =  array(
				'id_type'		        => $h1[inventory_1],
				'id_category1'		    => $h1[inventory_2],
				'id_category2'		    => $h1[inventory_3],
				'nama'		        	=> $h1[nm_inventory],
				'maker'		        	=> $h1[maker],
				'density'		        => $h1[density],
				'hardness'		        => $h1[hardness],
				'id_bentuk'		        => $h1[id_bentuk],
				'id_surface'		    => $h1[id_surface],
				'mountly_forecast'		=> $h1[mountly_forecast],
				'safety_stock'		    => $h1[safety_stock],
				'order_point'		    => $h1[order_point],
				'maksimum'		    	=> $h1[maksimum],
				'aktif'					=> 'aktif',
				'created_on'		=> date('Y-m-d H:i:s'),
				'created_by'		=> $this->auth->user_id(),
				'deleted'			=> '0'
			);
			$this->db->where('id_category3', $id)->update("ms_inventory_category3", $header1);
		}

		if (empty($_POST['data1'])) {
		} else {
			$this->db->delete('child_inven_suplier', array('id_category3' => $id));
			$numb2 = 0;

			foreach ($_POST['data1'] as $d1) {
				$numb2++;
				$data1 =  array(
					'id_category3' => $id,
					'id_suplier' => $d1[id_supplier],
					'lead' => $d1[lead],
					'minimum' => $d1[minimum],
					'deleted' => '0',
					'created_on' => date('Y-m-d H:i:s'),
					'created_by' => $this->auth->user_id(),
				);
				//Add Data
				$this->db->insert('child_inven_suplier', $data1);
			}
		}

		if (empty($_POST['compo'])) {
		} else {
			$this->db->delete('child_inven_compotition', array('id_category3' => $id));
			$numb3 = 0;
			foreach ($_POST['compo'] as $c1) {
				$numb3++;
				$comp =  array(
					'id_category3' => $id,
					'id_compotition' => $c1[id_compotition],
					'nilai_compotition' => $c1[jumlah_kandungan],
					'deleted' => '0',
					'created_on' => date('Y-m-d H:i:s'),
					'created_by' => $this->auth->user_id(),
				);
				//Add Data
				$this->db->insert('child_inven_compotition', $comp);
			}
		}

		if (empty($_POST['dimens'])) {
		} else {
			$this->db->delete('child_inven_dimensi', array('id_category3' => $id));
			$numb4 = 0;
			foreach ($_POST['dimens'] as $dm) {
				$numb4++;
				$dms =  array(
					'id_category3' => $id,
					'id_dimensi' => $dm[id_dimensi],
					'nilai_dimensi' => $dm[nilai_dimensi],
					'deleted' => '0',
					'created_on' => date('Y-m-d H:i:s'),
					'created_by' => $this->auth->user_id(),
				);
				//Add Data
				$this->db->insert('child_inven_dimensi', $dms);
			}
		}
		if ($this->db->trans_status() === FALSE) {
			$this->db->trans_rollback();
			$status	= array(
				'pesan'		=> 'Gagal Save Item. Thanks ...',
				'code' => $id_bentuk,
				'status'	=> 0
			);
		} else {
			$this->db->trans_commit();
			$status	= array(
				'pesan'		=> 'Success Save Item. invenThanks ...',
				'code' => $id_bentuk,
				'status'	=> 1
			);
		}

		echo json_encode($status);
	}
	function get_compotition_new()
	{
		$inventory_2 = $_GET['inventory_2'];
		$comp = $this->Inventory_4_model->compotition($inventory_2);
		$numb = 0;
		// print_r($data);
		// exit();
		foreach ($comp as $key => $cmp): $numb++;
			echo "<tr>
					  <td hidden align='left'>
					  <input type='text' name='compo[$numb][id_compotition]' readonly class='form-control'  value='$cmp->id_compotition'>
					  </td>
					  <td align='left'>
					  $cmp->name_compotition
					  </td>
					  <td align='left'>
					  <input type='text' name='compo[$numb][jumlah_kandungan]' class='form-control'>
					  </td>
					  <td align='left'>%</td>
                    </tr>";
		endforeach;
		echo "</select>";
	}
	function get_dimensi()
	{
		$id_bentuk = $_GET['id_bentuk'];
		$dim = $this->Inventory_4_model->bentuk($id_bentuk);
		$numb = 0;
		// print_r($data);
		// exit();
		foreach ($dim as $key => $ensi): $numb++;
			echo "<tr>
					  <td align='left' hidden>
					  <input type='text' name='dimens[$numb][id_dimensi]' readonly class='form-control'  value='$ensi->id_dimensi'>
					  </td>
					  <td align='left'>
					  $ensi->nm_dimensi
					  </td>
					  <td align='left'>
					  <input type='text' name='dimens[$numb][nilai_dimensi]' class='form-control'>
					  </td>
                    </tr>";
		endforeach;
		echo "</select>";
	}
	function get_compotition_old()
	{
		$inventory_2 = $_GET['inventory_2'];
		$comp = $this->Inventory_4_model->compotition_edit($inventory_2);
		$numb = 0;
		// print_r($data);
		// exit();
		foreach ($comp as $key => $cmp): $numb++;
			echo "<tr>
					  <td hidden align='left'>
					  <input type='text' name='compo[$numb][id_compotition]' readonly class='form-control'  value='$cmp->id_compotition'>
					  </td>
					  <td align='left'>
					  $cmp->name_compotition
					  </td>
					  <td align='left'>
					  <input type='text' name='compo[$numb][jumlah_kandungan]' class='form-control'>
					  </td>
					  <td align='left'>%</td>
                    </tr>";
		endforeach;
		echo "</select>";
	}
	function get_dimensi_old()
	{
		$id_bentuk = $_GET['id_bentuk'];
		$dim = $this->Inventory_4_model->bentuk_edit($id_bentuk);
		$numb = 0;
		// print_r($data);
		// exit();
		foreach ($dim as $key => $ensi): $numb++;
			echo "<tr>
					  <td hidden align='left'>
					  <input type='text' name='dimens[$numb][id_dimensi]' readonly class='form-control'  value='$cmp->id_dimensi'>
					  </td>
					  <td align='left'>
					  $ensi->nm_dimensi
					  </td>
					  <td align='left'>
					  <input type='text' name='dimens[$numb][nilai_dimensi]' class='form-control'>
					  </td>
                    </tr>";
		endforeach;
		echo "</select>";
	}
	public function saveEditInventorylama()
	{
		$this->auth->restrict($this->addPermission);
		$session = $this->session->userdata('app_session');
		$code = $this->Inventory_4_model->generate_id();
		$this->db->trans_begin();
		$id = $_POST['hd1']['1']['id_category3'];
		$numb1 = 0;
		//$head = $_POST['hd1'];
		foreach ($_POST['hd1'] as $h1) {
			$numb1++;

			$header1 =  array(
				'id_type'		        => $h1[inventory_1],
				'id_category1'		    => $h1[inventory_2],
				'id_category2'		    => $h1[inventory_3],
				'nama'		        	=> $h1[nm_inventory],
				'maker'		        	=> $h1[maker],
				'density'		        => $h1[density],
				'hardness'		        => $h1[hardness],
				'id_bentuk'		        => $h1[id_bentuk],
				'id_surface'		    => $h1[id_surface],
				'mountly_forecast'		=> $h1[mountly_forecast],
				'safety_stock'		    => $h1[safety_stock],
				'order_point'		    => $h1[order_point],
				'maksimum'		    	=> $h1[maksimum],
				'aktif'					=> 'aktif',
				'created_on'		=> date('Y-m-d H:i:s'),
				'created_by'		=> $this->auth->user_id(),
				'deleted'			=> '0'
			);
			//Add Data
			$this->db->where('id_category3', $id)->update("ms_inventory_category3", $data);
		}
		$this->db->delete('child_inven_suplier', array('id_category3' => $id));
		if (empty($_POST['data1'])) {
		} else {
			$numb2 = 0;
			foreach ($_POST['data1'] as $d1) {
				$numb2++;
				$data1 =  array(
					'id_category3' => $code,
					'id_suplier' => $d1[id_supplier],
					'lead' => $d1[lead],
					'minimum' => $d1[minimum],
					'deleted' => '0',
					'created_on' => date('Y-m-d H:i:s'),
					'created_by' => $this->auth->user_id(),
				);
				//Add Data
				$this->db->insert('child_inven_suplier', $data1);
			}
		}
		if (empty($_POST['compo'])) {
		} else {
			$numb3 = 0;
			foreach ($_POST['compo'] as $c1) {
				$numb3++;
				$comp =  array(
					'id_category3' => $code,
					'id_compotition' => $c1[id_compotition],
					'nilai_compotition' => $c1[jumlah_kandungan],
					'deleted' => '0',
					'created_on' => date('Y-m-d H:i:s'),
					'created_by' => $this->auth->user_id(),
				);
				//Add Data
				$this->db->insert('child_inven_compotition', $comp);
			}
		}
		if (empty($_POST['dimens'])) {
		} else {
			$numb4 = 0;
			foreach ($_POST['dimens'] as $dm) {
				$numb4++;
				$dms =  array(
					'id_category3' => $code,
					'id_dimensi' => $dm[id_dimensi],
					'nilai_dimensi' => $dm[nilai_dimensi],
					'deleted' => '0',
					'created_on' => date('Y-m-d H:i:s'),
					'created_by' => $this->auth->user_id(),
				);
				//Add Data
				$this->db->insert('child_inven_dimensi', $dms);
			}
		}
		if ($this->db->trans_status() === FALSE) {
			$this->db->trans_rollback();
			$status	= array(
				'pesan'		=> 'Gagal Save Item. Thanks ...',
				'status'	=> 0
			);
		} else {
			$this->db->trans_commit();
			$status	= array(
				'pesan'		=> 'Success Save Item. invenThanks ...',
				'status'	=> 1
			);
		}

		echo json_encode($status);
	}
	public function saveEditInventoryOld()
	{
		$this->auth->restrict($this->addPermission);
		$session = $this->session->userdata('app_session');
		$code = $this->Inventory_4_model->generate_id();
		$this->db->trans_begin();
		$id = $_POST['hd1']['1']['id_category3'];
		$numb1 = 0;
		//$head = $_POST['hd1'];
		foreach ($_POST['hd1'] as $h1) {
			$numb1++;

			$header1 =  array(
				'id_type'		        => $h1[inventory_1],
				'id_category1'		    => $h1[inventory_2],
				'id_category2'		    => $h1[inventory_3],
				'nama'		        	=> $h1[nm_inventory],
				'maker'		        	=> $h1[maker],
				'density'		        => $h1[density],
				'hardness'		        => $h1[hardness],
				'id_bentuk'		        => $h1[id_bentuk],
				'id_surface'		    => $h1[id_surface],
				'mountly_forecast'		=> $h1[mountly_forecast],
				'safety_stock'		    => $h1[safety_stock],
				'order_point'		    => $h1[order_point],
				'maksimum'		    	=> $h1[maksimum],
				'aktif'					=> 'aktif',
				'created_on'		=> date('Y-m-d H:i:s'),
				'created_by'		=> $this->auth->user_id(),
				'deleted'			=> '0'
			);
			//Add Data
			$this->db->where('id_category3', $id)->update("ms_inventory_category3", $data);
		}
		if (empty($_POST['data1'])) {
		} else {
			$numb2 = 0;
			foreach ($_POST['data1'] as $d1) {
				$numb2++;
				$data1 =  array(
					'id_category3' => $id,
					'id_suplier' => $d1[id_supplier],
					'lead' => $d1[lead],
					'minimum' => $d1[minimum],
					'deleted' => '0',
					'created_on' => date('Y-m-d H:i:s'),
					'created_by' => $this->auth->user_id(),
				);
				//Add Data
				$this->db->insert('child_inven_suplier', $data1);
			}
		}
		if (empty($_POST['compo'])) {
		} else {
			$numb3 = 0;
			foreach ($_POST['compo'] as $c1) {
				$numb3++;
				$comp =  array(
					'id_category3' => $id,
					'id_compotition' => $c1[id_compotition],
					'nilai_compotition' => $c1[jumlah_kandungan],
					'deleted' => '0',
					'created_on' => date('Y-m-d H:i:s'),
					'created_by' => $this->auth->user_id(),
				);
				//Add Data
				$this->db->insert('child_inven_compotition', $comp);
			}
		}
		if (empty($_POST['dimens'])) {
		} else {
			$numb4 = 0;
			foreach ($_POST['dimens'] as $dm) {
				$numb4++;
				$dms =  array(
					'id_category3' => $id,
					'id_dimensi' => $dm[id_dimensi],
					'nilai_dimensi' => $dm[nilai_dimensi],
					'deleted' => '0',
					'created_on' => date('Y-m-d H:i:s'),
					'created_by' => $this->auth->user_id(),
				);
				//Add Data
				$this->db->insert('child_inven_dimensi', $dms);
			}
		}
		if ($this->db->trans_status() === FALSE) {
			$this->db->trans_rollback();
			$status	= array(
				'pesan'		=> 'Gagal Save Item. Thanks ...',
				'status'	=> 0
			);
		} else {
			$this->db->trans_commit();
			$status	= array(
				'pesan'		=> 'Success Save Item. invenThanks ...',
				'status'	=> 1
			);
		}

		echo json_encode($status);
	}
	function get_compotition()
	{
		$inventory_2 = $_GET['inventory_2'];
		$comp = $this->Inventory_4_model->compotition($inventory_2);
		$numb = 0;
		// print_r($data);
		// exit();
		foreach ($comp as $key => $cmp): $numb++;
			echo "<tr>
					  <td hidden align='left'>
					  <input type='text' name='compo[$numb][id_compotition]' readonly class='form-control'  value='$cmp->id_compotition'>
					  </td>
					  <td align='left'>
					  $cmp->name_compotition
					  </td>
					  <td align='left'>
					  <input type='text' name='compo[$numb][jumlah_kandungan]' class='form-control'>
					  </td>
					  <td align='left'>%</td>
                    </tr>";
		endforeach;
		echo "</select>";
	}


	public function GudangNcr()
	{
		$id_gudang = '5';
		$this->auth->restrict($this->viewPermission);
		$session = $this->session->userdata('app_session');
		$this->template->page_icon('fa fa-users');
		$gudang = $this->Inventory_4_model->PerGudang($id_gudang);
		$jumlah = $this->Inventory_4_model->SumPerGudang($id_gudang);
		$data = [
			'gudang' => $gudang,
			'jumlah' => $jumlah,
		];
		$this->template->set('results', $data);
		$this->template->title('Stock Material NCR');
		$this->template->render('gudang_ncr');
	}
}
