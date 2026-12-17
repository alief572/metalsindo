<?php if (!defined('BASEPATH')) {
	exit('No direct script access allowed');
}

class Asset extends Admin_Controller
{

	protected $viewPermission = 'Barang.View';
	protected $addPermission = 'Barang.Add';
	protected $managePermission = 'Barang.Manage';
	protected $deletePermission = 'Barang.Delete';

	public function __construct()
	{
		parent::__construct();

		$this->load->library(array('Mpdf', 'upload'));
		$this->load->model(array(
			'Asset/Asset_model'
		));

		date_default_timezone_set('Asia/Bangkok');
		$this->template->page_icon('fa fa-table');
	}

	public function index()
	{
		// $this->auth->restrict($this->viewPermission);
		$this->template->title('List Assets');
		$cabang		= $this->db->query("SELECT * FROM cabang WHERE sts_aktif = 'aktif'")->result_array();
		$kategori	= $this->db->query("SELECT * FROM asset_category")->result_array();

		$dataArr = array(
			'cabang' => $cabang,
			'kategori' => $kategori
		);
		$this->template->render('index', $dataArr);
	}

	public function data_side()
	{
		$this->Asset_model->getDataJSON();
	}

	public function modal_edit()
	{
		$this->load->view('modal_edit');
	}

	public function modal_jurnal()
	{
		$this->load->view('modal_jurnal');
	}

	public function modal_view()
	{
		$this->load->view('modal_view');
	}

	public function modal()
	{
		$id = $this->uri->segment(3);
		$query = "SELECT a.*, b.nm_dept FROM asset a LEFT JOIN department_center b ON a.cost_center=b.id WHERE a.id='" . $id . "' LIMIT 1 ";
		$result = $this->db->query($query)->result();
		$dataArr = array(
			'list_dept' => $this->Asset_model->getList('department'),
			'list_catg' => $this->Asset_model->getList('asset_category'),
			'list_cab' 	=> $this->Asset_model->getList('asset_branch'),
			'list_pajak' => $this->Asset_model->getList('asset_category_pajak'),
			'list_coa_asset' => $this->Asset_model->getList('acc_master_coa'),
			'data' 		=> $result
		);

		$this->template->render('modal', $dataArr);
	}

	public function InsertJurnal()
	{
		$ArrJurnal_D = $this->Asset_model->getList('asset_jurnal');
		$ArrJurnal_K = $this->Asset_model->getList('asset_jurnal');

		$ArrDebit = array();
		$ArrKredit = array();
		$ArrJavh = array();
		$Loop = 0;
		foreach ($ArrJurnal_D as $val => $valx) {
			$Loop++;

			if ($valx['category'] == 1) {
				$coaD 	= "6831-02-01";
				$ketD	= "BIAYA PENYUSUTAN KENDARAAN";
				$coaK 	= "1309-05-01";
				$ketK	= "AKUMULASI PENYUSUTAN KENDARAAN";
			}
			if ($valx['category'] == 2) {
				$coaD 	= "6831-06-01";
				$ketD	= "BIAYA PENYUSUTAN HARTA LAINNYA";
				$coaK 	= "1309-08-01";
				$ketK	= "AKUMULASI PENYUSUTAN HARTA LAINNYA";
			}
			if ($valx['category'] == 3) {
				$coaD 	= "6831-01-01";
				$ketD	= "BIAYA PENYUSUTAN BANGUNAN";
				$coaK 	= "1309-07-01";
				$ketK	= "AKUMULASI PENYUSUTAN BANGUNAN";
			}

			$ArrDebit[$Loop]['tipe'] 			= "JV";
			$ArrDebit[$Loop]['nomor'] 			= $this->Jurnal_model->get_Nomor_Jurnal_Memorial($valx['kdcab'], date('Y-m-d'));
			$ArrDebit[$Loop]['tanggal'] 		= date('Y-m-d');
			$ArrDebit[$Loop]['no_perkiraan'] 	= $coaD;
			$ArrDebit[$Loop]['keterangan'] 		= $ketD;
			$ArrDebit[$Loop]['no_reff'] 		= "";
			$ArrDebit[$Loop]['debet'] 			= $valx['sisa_nilai'];
			$ArrDebit[$Loop]['kredit'] 			= 0;

			$ArrKredit[$Loop]['tipe'] 			= "JV";
			$ArrKredit[$Loop]['nomor'] 			= $this->Jurnal_model->get_Nomor_Jurnal_Memorial($valx['kdcab'], date('Y-m-d'));
			$ArrKredit[$Loop]['tanggal'] 		= date('Y-m-d');
			$ArrKredit[$Loop]['no_perkiraan'] 	= $coaK;
			$ArrKredit[$Loop]['keterangan'] 	= $ketK;
			$ArrKredit[$Loop]['no_reff'] 		= "";
			$ArrKredit[$Loop]['debet'] 			= 0;
			$ArrKredit[$Loop]['kredit'] 		= $valx['sisa_nilai'];

			$ArrJavh[$Loop]['nomor'] 			= $this->Jurnal_model->get_Nomor_Jurnal_Memorial($valx['kdcab'], date('Y-m-d'));
			$ArrJavh[$Loop]['tgl'] 			= date('Y-m-d');
			$ArrJavh[$Loop]['jml'] 				= $valx['sisa_nilai'];
			$ArrJavh[$Loop]['kdcab'] 			= $valx['kdcab'];
			$ArrJavh[$Loop]['jenis'] 			= "V";
			$ArrJavh[$Loop]['keterangan'] 		= "PENYUSUTAN ASSET";
			$ArrJavh[$Loop]['bulan'] 			= ltrim(date('m'), 0);
			$ArrJavh[$Loop]['tahun'] 			= date('Y');
			$ArrJavh[$Loop]['user_id'] 			= "System";
			$ArrJavh[$Loop]['tgl_jvkoreksi'] 	= date('Y-m-d');

			$this->Jurnal_model->update_Nomor_Jurnal($valx['kdcab'], 'JM');
		}

		// echo "<pre>";
		// print_r($ArrDebit);
		// print_r($ArrKredit);
		// print_r($ArrJavh);
		// exit;

		$this->db->trans_start();
		$this->db->insert_batch('jurnal', $ArrDebit);
		$this->db->insert_batch('jurnal', $ArrKredit);
		$this->db->insert_batch('javh', $ArrJavh);
		$this->db->trans_complete();

		if ($this->db->trans_status() === FALSE) {
			$this->db->trans_rollback();
			$this->db->query("INSERT INTO asset_jurnal_log (tanggal, ket) VALUES ('" . date('Y-m-d H:i:s') . "', 'FAILED')");
		} else {
			$this->db->trans_commit();
			$this->db->query("INSERT INTO asset_jurnal_log (tanggal, ket) VALUES ('" . date('Y-m-d H:i:s') . "', 'SUCCESS')");
		}
	}

	public function saved_jurnal()
	{
		$session 		= $this->session->userdata('app_session');
		$ArrDel = $this->db->query("SELECT nomor FROM jurnal WHERE jenis_trans = 'asset jurnal' AND SUBSTRING_INDEX(tanggal, '-', 2) = '" . date('Y-m') . "' GROUP BY nomor ")->result_array();

		$dtListArray = array();
		foreach ($ArrDel as $val => $valx) {
			$dtListArray[$val] = $valx['nomor'];
		}

		$dtImplode	= "('" . implode("','", $dtListArray) . "')";

		$date_now	= date('Y-m-d');
		$bln		= ltrim(date('m'), 0);
		$thn		= date('Y');
		$bulanx		= date('m');

		if (!empty($this->input->post('tgl_jurnal'))) {
			$date_now	= $this->input->post('tgl_jurnal') . "-01";
			$DtExpl		= explode('-', $date_now);
			$bln		= ltrim($DtExpl[1], 0);
			$thn		= $DtExpl[0];
			$bulanx		= $DtExpl[1];
		}
		// print_r($dtImplode);
		// exit;

		$ArrJurnal_D = $this->Asset_model->getList('asset_jurnal');
		$ArrDebit = array();
		$ArrKredit = array();
		$ArrJavh = array();
		$Loop = 0;
		foreach ($ArrJurnal_D as $val => $valx) {
			$Loop++;

			if ($valx['category'] == 1) {
				$coaD 	= "6831-02-01";
				$ketD	= "BIAYA PENYUSUTAN KENDARAAN";
				$coaK 	= "1309-05-01";
				$ketK	= "AKUMULASI PENYUSUTAN KENDARAAN";
			}
			if ($valx['category'] == 2) {
				$coaD 	= "6831-06-01";
				$ketD	= "BIAYA PENYUSUTAN HARTA LAINNYA";
				$coaK 	= "1309-08-01";
				$ketK	= "AKUMULASI PENYUSUTAN HARTA LAINNYA";
			}
			if ($valx['category'] == 3) {
				$coaD 	= "6831-01-01";
				$ketD	= "BIAYA PENYUSUTAN BANGUNAN";
				$coaK 	= "1309-07-01";
				$ketK	= "AKUMULASI PENYUSUTAN BANGUNAN";
			}

			$ArrDebit[$Loop]['tipe'] 			= "JV";
			$ArrDebit[$Loop]['nomor'] 			= $this->Jurnal_model->get_Nomor_Jurnal_Memorial($valx['kdcab'], date('Y-m-d'));
			$ArrDebit[$Loop]['tanggal'] 		= $date_now;
			$ArrDebit[$Loop]['no_perkiraan'] 	= $coaD;
			$ArrDebit[$Loop]['keterangan'] 		= $ketD;
			$ArrDebit[$Loop]['no_reff'] 		= $this->Jurnal_model->get_Nomor_Jurnal_Memorial($valx['kdcab'], date('Y-m-d'));
			$ArrDebit[$Loop]['debet'] 			= $valx['sisa_nilai'];
			$ArrDebit[$Loop]['kredit'] 			= 0;
			$ArrDebit[$Loop]['jenis_trans'] 	= 'asset jurnal';

			$ArrKredit[$Loop]['tipe'] 			= "JV";
			$ArrKredit[$Loop]['nomor'] 			= $this->Jurnal_model->get_Nomor_Jurnal_Memorial($valx['kdcab'], date('Y-m-d'));
			$ArrKredit[$Loop]['tanggal'] 		= $date_now;
			$ArrKredit[$Loop]['no_perkiraan'] 	= $coaK;
			$ArrKredit[$Loop]['keterangan'] 	= $ketK;
			$ArrKredit[$Loop]['no_reff'] 		= $this->Jurnal_model->get_Nomor_Jurnal_Memorial($valx['kdcab'], date('Y-m-d'));
			$ArrKredit[$Loop]['debet'] 			= 0;
			$ArrKredit[$Loop]['kredit'] 		= $valx['sisa_nilai'];
			$ArrKredit[$Loop]['jenis_trans'] 	= 'asset jurnal';

			$ArrJavh[$Loop]['nomor'] 			= $this->Jurnal_model->get_Nomor_Jurnal_Memorial($valx['kdcab'], date('Y-m-d'));
			$ArrJavh[$Loop]['tgl'] 				= $date_now;
			$ArrJavh[$Loop]['jml'] 				= $valx['sisa_nilai'];
			$ArrJavh[$Loop]['kdcab'] 			= $valx['kdcab'];
			$ArrJavh[$Loop]['jenis'] 			= "V";
			$ArrJavh[$Loop]['keterangan'] 		= "PENYUSUTAN ASSET";
			$ArrJavh[$Loop]['bulan'] 			= $bln;
			$ArrJavh[$Loop]['tahun'] 			= $thn;
			$ArrJavh[$Loop]['user_id'] 			= "System";
			$ArrJavh[$Loop]['tgl_jvkoreksi'] 	= $date_now;

			$this->Jurnal_model->update_Nomor_Jurnal($valx['kdcab'], 'JM');
		}

		// echo "<pre>";
		// print_r($ArrDebit);
		// print_r($ArrKredit);
		// print_r($ArrJavh);
		exit;

		$this->db->trans_start();
		$this->db->query("DELETE FROM jurnal WHERE nomor IN " . $dtImplode . " ");
		$this->db->query("DELETE FROM javh WHERE nomor IN " . $dtImplode . " ");
		$this->db->insert_batch('jurnal', $ArrDebit);
		$this->db->insert_batch('jurnal', $ArrKredit);
		$this->db->insert_batch('javh', $ArrJavh);
		$this->db->query("UPDATE asset_generate SET flag='Y' WHERE bulan='" . $bulanx . "' AND tahun='" . $thn . "' ");
		$this->db->trans_complete();

		if ($this->db->trans_status() === FALSE) {
			$this->db->trans_rollback();
			$this->db->query("INSERT INTO asset_jurnal_log (tanggal, ket, jurnal_by, bulan, tahun, kdcab) VALUES ('" . date('Y-m-d H:i:s') . "', 'FAILED', '" . $this->session->userdata['app_session']['username'] . "', '" . $bulanx . "', '" . $thn . "', '" . $session['kdcab'] . "')");
			$Arr_Data	= array(
				'pesan'		=> 'Asset gagal disimpan ...',
				'status'	=> 0
			);
		} else {
			$this->db->trans_commit();
			$this->db->query("INSERT INTO asset_jurnal_log (tanggal, ket, jurnal_by, bulan, tahun, kdcab) VALUES ('" . date('Y-m-d H:i:s') . "', 'SUCCESS', '" . $this->session->userdata['app_session']['username'] . "', '" . $bulanx . "', '" . $thn . "', '" . $session['kdcab'] . "')");
			$Arr_Data	= array(
				'pesan'		=> 'Asset berhasil disimpan. Terimakasih ...',
				'status'	=> 1
			);
		}

		echo json_encode($Arr_Data);
	}

	public function saved()
	{

		$Arr_Kembali	= array();
		$data			= $this->input->post();

		$session 		= $this->session->userdata('app_session');
		$nmCategory		= $this->Asset_model->getWhere('asset_category', 'id', $data['category']);

		$category		= $data['category'];
		$penyusutan		= $data['penyusutan'];
		$kelompok_penyusutan		= $data['kelompok_penyusutan'];
		$category_pajak	= $data['category_pajak'];
		$KdCategory		= sprintf('%02s', $category);
		$KdCategoryPjk	= sprintf('%02s', $category_pajak);
		$Ym				= date('ym');
		$tgl_oleh		= date('Y-m-d');

		$foto		= $data['foto'];
		$branch		= $data['branch'];

		// $nama 			= $_FILES['file']['name'];
		// $ukuran			= $_FILES['file']['size'];
		// $file_tmp  			= $_FILES['file']['tmp_name'];

		// echo $nama; exit;

		if (!empty($data['tanggal'])) {
			$Year			= date('ym', strtotime($data['tanggal']));
			$Ym				= $Year;
			$tgl_oleh		= date('Y-m-d', strtotime($data['tanggal']));
		}

		$qQuery			= "SELECT max(kd_asset) as maxP FROM asset WHERE category='" . $category . "' AND kd_asset LIKE '" . $branch . "-" . $Ym . $KdCategory . $KdCategoryPjk . "-%' ";
		$restQuery		= $this->db->query($qQuery)->result_array();

		// AST-1011908-02-0001

		$angkaUrut2		= $restQuery[0]['maxP'];
		$urutan2		= (int)substr($angkaUrut2, 17, 3);
		$urutan2++;
		$urut2			= sprintf('%03s', $urutan2);

		$kode_assets	= $branch . "-" . $Ym . $KdCategory . $KdCategoryPjk . "-" . $urut2;

		$config = array(
			'upload_path' 		=> './assets/foto/',
			'allowed_types' 		=> 'gif|jpg|png|jpeg|JPG|PNG',
			'file_name' 			=> $kode_assets,
			'file_ext_tolower' 	=> TRUE,
			'overwrite' 			=> TRUE,
			'max_size' 			=> 2000048,
			'remove_spaces' 		=> TRUE
		);

		$this->load->library('upload', $config);
		$this->upload->initialize($config);
		if (!$this->upload->do_upload('foto')) {
			$result = $this->upload->display_errors();
		} else {

			$ext 		= end((explode(".", $_FILES['foto']['name'])));
			$pic 		= $kode_assets . "." . strtolower($ext);
			$paths 		= $_SERVER['DOCUMENT_ROOT'] . '/assets/foto/' . $pic;
			if (file_exists($paths)) {
				unlink($paths);
			}
			$data_foto  = array('upload_data' => $this->upload->data('foto'));
		}

		$detailDataDash	= array();
		// echo $kode_assets; exit;

		$lopp 	= 0;
		$lopp2 	= 0;
		for ($no = 1; $no <= $data['qty']; $no++) {
			$Nomor	= sprintf('%03s', $no);
			$lopp++;
			$detailData[$lopp]['kd_asset'] 		= $kode_assets . $Nomor;
			$detailData[$lopp]['nm_asset'] 		= strtolower($data['nm_asset']);
			$detailData[$lopp]['kd_manual'] 	= strtolower($data['kd_manual']);
			$detailData[$lopp]['tgl_perolehan'] = $tgl_oleh;
			$detailData[$lopp]['category'] 		= $data['category'];
			$detailData[$lopp]['category_pajak'] = $data['category_pajak'];
			$detailData[$lopp]['nm_category'] 	= strtoupper($nmCategory[0]['nm_category']);
			$detailData[$lopp]['nilai_asset'] 	= str_replace(',', '', $data['nilai_asset']);
			$detailData[$lopp]['qty'] 			= $data['qty'];
			$detailData[$lopp]['asset_ke'] 		= $no;
			$detailData[$lopp]['depresiasi'] 	= $data['depresiasi'];
			$detailData[$lopp]['value'] 		= str_replace(',', '', $data['value']);
			$detailData[$lopp]['kdcab'] 		= $branch;
			$detailData[$lopp]['foto'] 			= $pic;
			$detailData[$lopp]['penyusutan'] 	= $penyusutan;
			$detailData[$lopp]['id_coa'] 	= $kelompok_penyusutan;
			$detailData[$lopp]['lokasi_asset'] 	= $data['lokasi_asset'];
			$detailData[$lopp]['cost_center'] 	= $data['cost_center'];
			$detailData[$lopp]['created_by'] 	= $this->session->userdata['app_session']['username'];
			$detailData[$lopp]['created_date'] 	= date('Y-m-d h:i:s');

			$jmlx   	= $data['depresiasi'] * 12;
			$date_now 	= date('Y-m-d');
			$date_now_real 	= date('Y-m-d');

			if (!empty($data['tanggal'])) {
				// normalisasi ke Y-m-d agar substr() bulan/tahun selalu numerik
				$ts_tanggal = strtotime($data['tanggal']);
				if ($ts_tanggal !== false) {
					$date_now = date('Y-m-d', $ts_tanggal);
				}
			}

			for ($x = 1; $x <= $jmlx; $x++) {
				$lopp2 += $x;

				//bulan depat mulai menyusut
				// $Tanggal 	= date('Y-m', mktime(0,0,0,substr($date_now,5,2)+ $x,1,substr($date_now,0,4)));
				//bulan sekarang langsung disusutkan
				$TglNow		= date('Y-m', strtotime($date_now_real));
				$Tanggal 	= date('Y-m', mktime(0, 0, 0, (int) substr($date_now, 5, 2) + $x, 0, (int) substr($date_now, 0, 4)));
				$flagx		= 'X';
				if ($penyusutan == 'Y') {
					$flagx		= 'N';
					if ($Tanggal < $TglNow) {
						$flagx	= 'Y';
					}
				}

				$detailDataDash[$lopp2]['kd_asset'] 	= $kode_assets . $Nomor;
				$detailDataDash[$lopp2]['nm_asset'] 	= strtolower($data['nm_asset']);
				$detailDataDash[$lopp2]['kd_manual'] 	= strtolower($data['kd_manual']);
				$detailDataDash[$lopp2]['category'] 	= $data['category'];
				$detailDataDash[$lopp2]['category_pajak'] 	= $data['category_pajak'];
				$detailDataDash[$lopp2]['nm_category'] 	= strtoupper($nmCategory[0]['nm_category']);
				$detailDataDash[$lopp2]['bulan'] 		= substr($Tanggal, 5, 2);
				$detailDataDash[$lopp2]['tahun'] 		= substr($Tanggal, 0, 4);
				$detailDataDash[$lopp2]['lokasi_asset'] = $data['lokasi_asset'];
				$detailDataDash[$lopp2]['cost_center'] 	= $data['cost_center'];
				$detailDataDash[$lopp2]['nilai_susut'] 	= str_replace(',', '', $data['value']);
				$detailDataDash[$lopp2]['kdcab'] 		= $branch;
				$detailDataDash[$lopp2]['flag'] 		= $flagx;
			}
		}
		$this->db->trans_start();
		$this->db->insert_batch('asset', $detailData);
		$this->db->insert_batch('asset_generate', $detailDataDash);
		$this->db->trans_complete();

		if ($this->db->trans_status() === FALSE) {
			$this->db->trans_rollback();
			$Arr_Data	= array(
				'pesan'		=> 'Asset gagal disimpan ...',
				'status'	=> 0
			);
		} else {
			$this->db->trans_commit();
			$Arr_Data	= array(
				'pesan'		=> 'Asset berhasil disimpan. Thanks ...',
				'status'	=> 1
			);
		}

		echo json_encode($Arr_Data);
	}

	//move asset
	public function move_asset()
	{

		$Arr_Kembali	= array();
		$data			= $this->input->post();

		$session 		= $this->session->userdata('app_session');
		$nmCategory		= $this->Asset_model->getWhere('asset_category', 'id', $data['category']);

		$category		= $data['category'];
		$KdCategory		= sprintf('%02s', $category);
		$Ym				= date('ym');
		$tgl_oleh		= date('Y-m-d');

		$branch				= $data['branch'];
		$kd_asset			= $data['kd_asset'];
		$lokasi_asset_new	= $data['lokasi_asset_new'];
		$cost_center_new	= $data['cost_center_new'];

		$ArrUpHeader = array(
			'kdcab' 	=> $branch,
			'lokasi_asset' 	=> $lokasi_asset_new,
			'cost_center'	=> $cost_center_new,
			'modified_by' 	=> $this->session->userdata['app_session']['username'],
			'modified_date' => date('Y-m-d h:i:s')
		);

		$ArrUpGen = array(
			'kdcab' 	=> $branch,
			'lokasi_asset' 	=> $lokasi_asset_new,
			'cost_center'	=> $cost_center_new
		);

		// echo $cost_center_new; exit;



		// print_r($detailData);
		// print_r($detailDataDash);
		// exit;

		$this->db->trans_start();
		$this->db->where('kd_asset', $kd_asset);
		$this->db->update('asset', $ArrUpHeader);

		$this->db->where(array('kd_asset' => $kd_asset, 'flag' => 'N'));
		$this->db->update('asset_generate', $ArrUpGen);
		$this->db->trans_complete();

		if ($this->db->trans_status() === FALSE) {
			$this->db->trans_rollback();
			$Arr_Data	= array(
				'pesan'		=> 'Asset gagal disimpan ...',
				'status'	=> 0
			);
		} else {
			$this->db->trans_commit();
			$Arr_Data	= array(
				'pesan'		=> 'Asset berhasil disimpan. Thanks ...',
				'status'	=> 1
			);
		}

		echo json_encode($Arr_Data);
	}

	//delete asset
	public function delete_asset()
	{

		$Arr_Kembali	= array();
		$data			= $this->input->post();

		$session 		= $this->session->userdata('app_session');
		$nmCategory		= $this->Asset_model->getWhere('asset_category', 'id', $data['category']);

		$kd_asset		= $this->uri->segment(3);

		$ArrUpHeader = array(
			'deleted_by' 	=> $this->session->userdata['app_session']['username'],
			'deleted_date' => date('Y-m-d h:i:s')
		);

		$ArrUpGen = array(
			'flag' 	=> 'L'
		);

		$this->db->trans_start();
		$this->db->where('kd_asset', $kd_asset);
		$this->db->update('asset', $ArrUpHeader);

		$this->db->where(array('kd_asset' => $kd_asset, 'flag' => 'N'));
		$this->db->update('asset_generate', $ArrUpGen);
		$this->db->trans_complete();

		if ($this->db->trans_status() === FALSE) {
			$this->db->trans_rollback();
			$Arr_Data	= array(
				'pesan'		=> 'Asset gagal disimpan ...',
				'status'	=> 0
			);
		} else {
			$this->db->trans_commit();
			$Arr_Data	= array(
				'pesan'		=> 'Asset berhasil disimpan. Thanks ...',
				'status'	=> 1
			);
		}

		echo json_encode($Arr_Data);
	}

	public function list_center()
	{
		$id = $this->uri->segment(3);
		$query	 	= "SELECT * FROM department_center WHERE id_dept='" . $id . "' ORDER BY cost_center ASC";
		$Q_result	= $this->db->query($query)->result();
		$option 	= "<option value='0'>Select an Option</option>";
		foreach ($Q_result as $row) {
			$option .= "<option value='" . $row->id . "'>" . strtoupper($row->cost_center) . "</option>";
		}
		echo json_encode(array(
			'option' => $option
		));
	}

	public function get_jangka_waktu()
	{
		$id = $this->uri->segment(3);
		$query	 	= "SELECT * FROM asset_category_pajak WHERE id='" . $id . "' ";
		$Q_result	= $this->db->query($query)->result();
		$data 	 	= $Q_result[0]->jangka_waktu;
		echo json_encode(array(
			'jangka_waktu' => $data
		));
	}

	public function edit()
	{
		$Arr_Kembali	= array();
		$data			= $this->input->post();
		$session 		= $this->session->userdata('app_session');

		$helpx			= $data['helpa'];

		if ($helpx == 'Y') {
			$nmCategory		= $this->Asset_model->getWhere('asset_category', 'id', $data['category']);

			$category		= $data['category'];
			$kd_asset		= substr($data['kd_asset'], 0, 18);
			// echo $kd_asset."<br>";

			$KdCategory		= sprintf('%02s', $category);
			$Ym				= date('ym');

			$qQuery			= "SELECT max(kd_asset) as maxP FROM asset WHERE category='" . $category . "' AND kd_asset LIKE 'AST-" . $session['kdcab'] . $Ym . "-" . $KdCategory . "-%' ";
			$restQuery		= $this->db->query($qQuery)->result_array();

			$category		= $data['category'];

			$KdCategory		= sprintf('%02s', $category);
			$angkaUrut2		= $restQuery[0]['maxP'];
			$urutan2		= (int)substr($angkaUrut2, 15, 3);
			$urutan2++;
			$urut2			= sprintf('%03s', $urutan2);

			$kode_assets	= "AST-" . $session['kdcab'] . $Ym . "-" . $KdCategory . "-" . $urut2;

			// echo $kode_assets;

			$lopp = 0;
			for ($no = 1; $no <= $data['qty']; $no++) {
				$Nomor	= sprintf('%02s', $no);
				$lopp++;
				$detailData[$lopp]['kd_asset'] 		= $kode_assets . $Nomor;
				$detailData[$lopp]['nm_asset'] 		= $data['nm_asset'];
				$detailData[$lopp]['category'] 		= $data['category'];
				$detailData[$lopp]['nm_category'] 	= strtoupper($nmCategory[0]['nm_category']);
				$detailData[$lopp]['nilai_asset'] 	= str_replace(',', '', $data['nilai_asset']);
				$detailData[$lopp]['qty'] 			= $data['qty'];
				$detailData[$lopp]['asset_ke'] 		= $no;
				$detailData[$lopp]['depresiasi'] 	= $data['depresiasi'];
				$detailData[$lopp]['value'] 		= str_replace(',', '', $data['value']);
				$detailData[$lopp]['kdcab'] 		= $session['kdcab'];
				$detailData[$lopp]['lokasi_asset'] 	= $data['lokasi_asset'];
				$detailData[$lopp]['created_by'] 	= $this->session->userdata['app_session']['username'];
				$detailData[$lopp]['created_date'] 	= date('Y-m-d h:i:s');
			}

			// print_r($detailData);

			$Data_Del	= array(
				'deleted' 		=> "Y",
				'deleted_by' 	=> $this->session->userdata['app_session']['username'],
				'deleted_date' 	=> date('Y-m-d h:i:s')
			);
		} elseif ($helpx == 'N') {
			$idx			= $data['id'];
			$lokasi_asset	= $data['lokasi_asset'];

			$Data_Update	= array(
				'lokasi_asset' 	=> $lokasi_asset,
				'modified_by' 	=> $this->session->userdata['app_session']['username'],
				'modified_date' => date('Y-m-d h:i:s')
			);

			// print_r($Data_Update);
		}

		// exit;

		$this->db->trans_start();
		if ($helpx == 'Y') {
			$this->db->insert_batch('asset', $detailData);

			$this->db->where('kd_asset LIKE ', $kd_asset . '%');
			$this->db->update('asset', $Data_Del);
		} elseif ($helpx == 'N') {
			$this->db->where('id', $idx)->update('asset', $Data_Update);
		}
		$this->db->trans_complete();

		if ($this->db->trans_status() === FALSE) {
			$this->db->trans_rollback();
			$Arr_Data	= array(
				'pesan'		=> 'Asset gagal disimpan ...',
				'status'	=> 0
			);
		} else {
			$this->db->trans_commit();
			$Arr_Data	= array(
				'pesan'		=> 'Asset berhasil disimpan. Thanks ...',
				'status'	=> 1
			);
		}

		echo json_encode($Arr_Data);
	}

	public function download_excel_all_default($category = null)
	{
		//membuat objek PHPExcel
		set_time_limit(0);
		ini_set('memory_limit', '1024M');

		$this->load->library("PHPExcel");
		// $this->load->library("PHPExcel/Writer/Excel2007");
		$objPHPExcel	= new PHPExcel();

		$style_header = array(
			'borders' => array(
				'allborders' => array(
					'style' => PHPExcel_Style_Border::BORDER_THIN,
					'color' => array('rgb' => '000000')
				)
			),
			'fill' => array(
				'type' => PHPExcel_Style_Fill::FILL_SOLID,
				'color' => array('rgb' => 'e0e0e0'),
			),
			'font' => array(
				'bold' => true,
			),
			'alignment' => array(
				'horizontal' => PHPExcel_Style_Alignment::HORIZONTAL_CENTER,
				'vertical' => PHPExcel_Style_Alignment::VERTICAL_CENTER
			)
		);

		$style_header2 = array(
			'fill' => array(
				'type' => PHPExcel_Style_Fill::FILL_SOLID,
				'color' => array('rgb' => 'e0e0e0'),
			),
			'font' => array(
				'bold' => true,
			),
			'alignment' => array(
				'horizontal' => PHPExcel_Style_Alignment::HORIZONTAL_CENTER,
				'vertical' => PHPExcel_Style_Alignment::VERTICAL_CENTER
			)
		);

		$styleArray = array(
			'alignment' => array(
				'horizontal' => PHPExcel_Style_Alignment::HORIZONTAL_CENTER
			),
			'borders' => array(
				'allborders' => array(
					'style' => PHPExcel_Style_Border::BORDER_THIN,
					'color' => array('rgb' => '000000')
				)
			)
		);
		$styleArray3 = array(
			'alignment' => array(
				'horizontal' => PHPExcel_Style_Alignment::HORIZONTAL_LEFT
			),
			'borders' => array(
				'allborders' => array(
					'style' => PHPExcel_Style_Border::BORDER_THIN,
					'color' => array('rgb' => '000000')
				)
			)
		);
		$styleArray4 = array(
			'alignment' => array(
				'horizontal' => PHPExcel_Style_Alignment::HORIZONTAL_RIGHT
			),
			'borders' => array(
				'allborders' => array(
					'style' => PHPExcel_Style_Border::BORDER_THIN,
					'color' => array('rgb' => '000000')
				)
			)
		);
		$styleArray1 = array(
			'borders' => array(
				'allborders' => array(
					'style' => PHPExcel_Style_Border::BORDER_THIN
				)
			),
			'alignment' => array(
				'horizontal' => PHPExcel_Style_Alignment::HORIZONTAL_LEFT,
				'vertical' => PHPExcel_Style_Alignment::VERTICAL_CENTER
			)
		);
		$styleArray2 = array(
			'borders' => array(
				'allborders' => array(
					'style' => PHPExcel_Style_Border::BORDER_THIN
				)
			),
			'alignment' => array(
				'horizontal' => PHPExcel_Style_Alignment::HORIZONTAL_CENTER,
				'vertical' => PHPExcel_Style_Alignment::VERTICAL_CENTER
			)
		);

		$Arr_Bulan	= array(1 => 'Jan', 'Feb', 'Mar', 'Apr', 'Mei', 'Jun', 'Jul', 'Aug', 'Sep', 'Oct', 'Nov', 'Dec');
		$sheet 		= $objPHPExcel->getActiveSheet();

		$Row		= 1;
		$NewRow		= $Row + 1;
		$Col_Akhir	= $Cols	= getColsChar(9);
		$sheet->setCellValue('A' . $Row, 'DATA ASSETS');
		$sheet->getStyle('A' . $Row . ':' . $Col_Akhir . $NewRow)->applyFromArray($style_header2);
		$sheet->mergeCells('A' . $Row . ':' . $Col_Akhir . $NewRow);

		$NewRow	= $NewRow + 2;
		$NextRow = $NewRow;

		$sheet->setCellValue('A' . $NewRow, '#');
		$sheet->getStyle('A' . $NewRow . ':A' . $NextRow)->applyFromArray($style_header);
		$sheet->mergeCells('A' . $NewRow . ':A' . $NextRow);
		$sheet->getColumnDimension('A')->setWidth(10);

		$sheet->setCellValue('B' . $NewRow, 'CODE');
		$sheet->getStyle('B' . $NewRow . ':B' . $NextRow)->applyFromArray($style_header);
		$sheet->mergeCells('B' . $NewRow . ':B' . $NextRow);
		$sheet->getColumnDimension('B')->setWidth(20);

		$sheet->setCellValue('C' . $NewRow, 'ASSET NAME');
		$sheet->getStyle('C' . $NewRow . ':C' . $NextRow)->applyFromArray($style_header);
		$sheet->mergeCells('C' . $NewRow . ':C' . $NextRow);
		$sheet->getColumnDimension('C')->setAutoSize(true);

		$sheet->setCellValue('D' . $NewRow, 'TGL PEROLEHAN');
		$sheet->getStyle('D' . $NewRow . ':D' . $NextRow)->applyFromArray($style_header);
		$sheet->mergeCells('D' . $NewRow . ':D' . $NextRow);
		$sheet->getColumnDimension('D')->setAutoSize(true);

		$sheet->setCellValue('E' . $NewRow, 'CATEGORY');
		$sheet->getStyle('E' . $NewRow . ':E' . $NextRow)->applyFromArray($style_header);
		$sheet->mergeCells('E' . $NewRow . ':E' . $NextRow);
		$sheet->getColumnDimension('E')->setWidth(10);

		$sheet->setCellValue('F' . $NewRow, 'KELOMPOK PENYUSUTAN');
		$sheet->getStyle('F' . $NewRow . ':F' . $NextRow)->applyFromArray($style_header);
		$sheet->mergeCells('F' . $NewRow . ':F' . $NextRow);
		$sheet->getColumnDimension('F')->setWidth(10);

		$sheet->setCellValue('G' . $NewRow, 'COSTCENTER');
		$sheet->getStyle('G' . $NewRow . ':G' . $NextRow)->applyFromArray($style_header);
		$sheet->mergeCells('G' . $NewRow . ':G' . $NextRow);
		$sheet->getColumnDimension('G')->setWidth(10);

		$sheet->setCellValue('H' . $NewRow, 'DEPRESIASI (YEAR)');
		$sheet->getStyle('H' . $NewRow . ':H' . $NextRow)->applyFromArray($style_header);
		$sheet->mergeCells('H' . $NewRow . ':H' . $NextRow);
		$sheet->getColumnDimension('H')->setWidth(10);

		$sheet->setCellValue('I' . $NewRow, 'NILAI PEROLEHAN');
		$sheet->getStyle('I' . $NewRow . ':I' . $NextRow)->applyFromArray($style_header);
		$sheet->mergeCells('I' . $NewRow . ':I' . $NextRow);
		$sheet->getColumnDimension('I')->setWidth(10);

		$where_kategori = "";
		if ($category != '0') {
			$where_kategori = " AND a.category = '" . $category . "' ";
		}

		$SQL = "
		SELECT
			a.id,
			a.kd_asset,
			a.nm_asset,
			a.category,
			a.penyusutan,
			a.nm_category,
			a.nilai_asset,
			a.depresiasi,
			a.`value`,
			'' as department,
			a.kdcab,
			a.cost_center as cost_center_id,
			a.tgl_perolehan,
			d.no_perkiraan AS no_perkiraan,
			d.nama AS ket_coa,
			c.cost_center
		FROM
			asset a
			LEFT JOIN " . "acc_master_coa d ON a.id_coa = d.no_perkiraan
			LEFT JOIN department_center c ON c.id = a.cost_center
		WHERE 1=1
			AND a.deleted = 'N'
			" . $where_kategori . "
			ORDER BY a.id
		";

		$result = $this->db->query($SQL)->result_array();

		if ($result) {
			$awal_row	= $NextRow;
			$no = 0;
			foreach ($result as $key => $row_Cek) {
				$no++;
				$awal_row++;
				$awal_col	= 0;

				$awal_col++;
				$detail_name	= $no;
				$Cols			= getColsChar($awal_col);
				$sheet->setCellValue($Cols . $awal_row, $detail_name);
				$sheet->getStyle($Cols . $awal_row)->applyFromArray($styleArray3);



				$awal_col++;
				$kd_asset	= strtoupper($row_Cek['kd_asset']);
				$Cols			= getColsChar($awal_col);
				$sheet->setCellValue($Cols . $awal_row, $kd_asset);
				$sheet->getStyle($Cols . $awal_row)->applyFromArray($styleArray3);

				$awal_col++;
				$nm_asset	= strtoupper($row_Cek['nm_asset']);
				$Cols			= getColsChar($awal_col);
				$sheet->setCellValue($Cols . $awal_row, $nm_asset);
				$sheet->getStyle($Cols . $awal_row)->applyFromArray($styleArray3);

				$awal_col++;
				$tgl_perolehan	= $row_Cek['tgl_perolehan'];
				$Cols		= getColsChar($awal_col);
				$sheet->setCellValue($Cols . $awal_row, $tgl_perolehan);
				$sheet->getStyle($Cols . $awal_row)->applyFromArray($styleArray3);

				$awal_col++;
				$nm_category	= strtoupper($row_Cek['nm_category']);
				$Cols			= getColsChar($awal_col);
				$sheet->setCellValue($Cols . $awal_row, $nm_category);
				$sheet->getStyle($Cols . $awal_row)->applyFromArray($styleArray3);

				$KEL_PENYUSUTAN = (!empty($row_Cek['no_perkiraan'])) ? strtoupper($row_Cek['no_perkiraan'] . ' | ' . $row_Cek['ket_coa']) : '';
				$awal_col++;
				$Cols			= getColsChar($awal_col);
				$sheet->setCellValue($Cols . $awal_row, $KEL_PENYUSUTAN);
				$sheet->getStyle($Cols . $awal_row)->applyFromArray($styleArray3);

				$awal_col++;
				$cost_center		= strtoupper($row_Cek['cost_center']);
				$Cols		= getColsChar($awal_col);
				$sheet->setCellValue($Cols . $awal_row, $cost_center);
				$sheet->getStyle($Cols . $awal_row)->applyFromArray($styleArray3);

				$awal_col++;
				$depresiasi		= $row_Cek['depresiasi'];
				$Cols		= getColsChar($awal_col);
				$sheet->setCellValue($Cols . $awal_row, $depresiasi);
				$sheet->getStyle($Cols . $awal_row)->applyFromArray($styleArray4);

				$awal_col++;
				$nilai_asset		= $row_Cek['nilai_asset'];
				$Cols		= getColsChar($awal_col);
				$sheet->setCellValue($Cols . $awal_row, $nilai_asset);
				$sheet->getStyle($Cols . $awal_row)->applyFromArray($styleArray4);
			}
		}


		$sheet->setTitle('ASSETS');
		//mulai menyimpan excel format xlsx, kalau ingin xls ganti Excel2007 menjadi Excel5
		$objWriter		= PHPExcel_IOFactory::createWriter($objPHPExcel, 'Excel5');
		ob_end_clean();
		//sesuaikan headernya
		header("Last-Modified: " . gmdate("D, d M Y H:i:s") . " GMT");
		header("Cache-Control: no-store, no-cache, must-revalidate");
		header("Cache-Control: post-check=0, pre-check=0", false);
		header("Pragma: no-cache");
		header('Content-Type: application/vnd.openxmlformats-officedocument.spreadsheetml.sheet');
		//ubah nama file saat diunduh
		header('Content-Disposition: attachment;filename="data-assets-all.xls"');
		//unduh file
		$objWriter->save("php://output");
	}

	/**
	 * Template Excel untuk upload data asset.
	 * Kolom mengikuti form Tambah Asset (modal.php -> saved()).
	 * Nilai pilihan berformat "ID | Nama"; ID = bagian sebelum "|".
	 */
	public function download_template_upload()
	{
		set_time_limit(0);
		ini_set('memory_limit', '512M');

		$this->load->library("PHPExcel");
		$objPHPExcel = new PHPExcel();

		$maxRow = 501; // header baris 1, data baris 2..501

		$style_header = array(
			'borders' => array('allborders' => array('style' => PHPExcel_Style_Border::BORDER_THIN, 'color' => array('rgb' => '000000'))),
			'fill' => array('type' => PHPExcel_Style_Fill::FILL_SOLID, 'color' => array('rgb' => 'BDD7EE')),
			'font' => array('bold' => true),
			'alignment' => array(
				'horizontal' => PHPExcel_Style_Alignment::HORIZONTAL_CENTER,
				'vertical' => PHPExcel_Style_Alignment::VERTICAL_CENTER,
				'wrap' => true
			)
		);

		// ===== Data referensi (sumber sama dengan form Tambah Asset) =====
		$refs = array();

		$rows = array();
		foreach ($this->Asset_model->getList('asset_branch') as $r) {
			$rows[] = array($r['id_branch'] . ' | ' . strtoupper($r['nm_alias']), $r['id_branch'], strtoupper($r['nm_alias']));
		}
		$refs['ASSET_MILIK'] = array('title' => 'REF_ASSET_MILIK', 'header' => array('PILIHAN', 'ID', 'NAMA'), 'rows' => $rows);

		$rows = array();
		foreach ($this->Asset_model->getList('asset_category') as $r) {
			$rows[] = array($r['id'] . ' | ' . strtoupper($r['nm_category']), $r['id'], strtoupper($r['nm_category']));
		}
		$refs['KATEGORI'] = array('title' => 'REF_KATEGORI', 'header' => array('PILIHAN', 'ID', 'NAMA'), 'rows' => $rows);

		$rows = array();
		foreach ($this->Asset_model->getList('asset_category_pajak') as $r) {
			$rows[] = array($r['id'] . ' | ' . strtoupper($r['nm_category']), $r['id'], strtoupper($r['nm_category']), $r['jangka_waktu']);
		}
		$refs['KATEGORI_PAJAK'] = array('title' => 'REF_KATEGORI_PAJAK', 'header' => array('PILIHAN', 'ID', 'NAMA', 'JANGKA WAKTU (TAHUN)'), 'rows' => $rows);

		$rows = array();
		foreach ($this->Asset_model->getList('department') as $r) {
			$rows[] = array($r['id'] . ' | ' . strtoupper($r['nm_dept']), $r['id'], strtoupper($r['nm_dept']));
		}
		$refs['DEPARTMENT'] = array('title' => 'REF_DEPARTMENT', 'header' => array('PILIHAN', 'ID', 'NAMA'), 'rows' => $rows);

		$rows = array();
		$listCenter = $this->db->query("SELECT a.id, a.id_dept, a.cost_center, b.nm_dept FROM department_center a LEFT JOIN department b ON a.id_dept = b.id ORDER BY a.id_dept, a.cost_center")->result_array();
		foreach ($listCenter as $r) {
			$rows[] = array($r['id'] . ' | ' . strtoupper($r['cost_center']), $r['id'], strtoupper($r['cost_center']), $r['id_dept'], strtoupper($r['nm_dept']));
		}
		$refs['COST_CENTER'] = array('title' => 'REF_COST_CENTER', 'header' => array('PILIHAN', 'ID', 'COST CENTER', 'ID DEPARTMENT', 'DEPARTMENT'), 'rows' => $rows);

		$rows = array();
		foreach ($this->Asset_model->getList('acc_master_coa') as $r) {
			$rows[] = array($r['no_perkiraan'] . ' | ' . $r['nama'], $r['no_perkiraan'], $r['nama']);
		}
		$refs['KELOMPOK'] = array('title' => 'REF_KELOMPOK_PENYUSUTAN', 'header' => array('PILIHAN', 'NO PERKIRAAN', 'NAMA'), 'rows' => $rows);

		// ===== Sheet DATA_ASSET =====
		$sheet = $objPHPExcel->getActiveSheet();
		$sheet->setTitle('DATA_ASSET');

		// kolom => array(header, lebar, key referensi dropdown)
		$columns = array(
			'A' => array('KODE ASSET', 18, null),
			'B' => array('NAMA ASSET*', 35, null),
			'C' => array('ASSET MILIK*', 20, 'ASSET_MILIK'),
			'D' => array('KATEGORI*', 25, 'KATEGORI'),
			'E' => array('KATEGORI PAJAK*', 28, 'KATEGORI_PAJAK'),
			'F' => array('DEPARTMENT*', 20, 'DEPARTMENT'),
			'G' => array('COST CENTER*', 35, 'COST_CENTER'),
			'H' => array('NILAI ASSET*', 18, null),
			'I' => array('TANGGAL PEROLEHAN (YYYY-MM-DD)', 20, null),
			'J' => array('QTY*', 8, null),
			'K' => array('PENYUSUTAN (Y/N)*', 12, null),
			'L' => array('KELOMPOK PENYUSUTAN*', 40, 'KELOMPOK'),
		);

		foreach ($columns as $col => $cfg) {
			$sheet->setCellValue($col . '1', $cfg[0]);
			$sheet->getColumnDimension($col)->setWidth($cfg[1]);

			if (!empty($cfg[2]) && count($refs[$cfg[2]]['rows']) > 0) {
				$last = count($refs[$cfg[2]]['rows']) + 1;
				$this->_template_list_validation($sheet, $col . '2:' . $col . $maxRow, "'" . $refs[$cfg[2]]['title'] . "'!\$A\$2:\$A\$" . $last);
			}
		}
		$sheet->getStyle('A1:L1')->applyFromArray($style_header);
		$sheet->getRowDimension(1)->setRowHeight(32);
		$sheet->freezePane('A2');

		$sheet->getStyle('A2:B' . $maxRow)->getNumberFormat()->setFormatCode(PHPExcel_Style_NumberFormat::FORMAT_TEXT);
		$sheet->getStyle('H2:H' . $maxRow)->getNumberFormat()->setFormatCode('#,##0');
		$sheet->getStyle('I2:I' . $maxRow)->getNumberFormat()->setFormatCode('yyyy-mm-dd');

		// Nilai asset > 0
		$dv = $sheet->getDataValidation('H2:H' . $maxRow);
		$dv->setType(PHPExcel_Cell_DataValidation::TYPE_DECIMAL);
		$dv->setOperator(PHPExcel_Cell_DataValidation::OPERATOR_GREATERTHAN);
		$dv->setFormula1('0');
		$dv->setAllowBlank(true);
		$dv->setShowErrorMessage(true);
		$dv->setErrorTitle('Nilai Asset');
		$dv->setError('Nilai asset harus angka lebih dari 0.');

		// Tanggal perolehan
		$dv = $sheet->getDataValidation('I2:I' . $maxRow);
		$dv->setType(PHPExcel_Cell_DataValidation::TYPE_DATE);
		$dv->setOperator(PHPExcel_Cell_DataValidation::OPERATOR_GREATERTHAN);
		$dv->setFormula1('1');
		$dv->setAllowBlank(true);
		$dv->setShowErrorMessage(true);
		$dv->setErrorTitle('Tanggal Perolehan');
		$dv->setError('Isi tanggal dengan format yyyy-mm-dd. Kosongkan jika memakai tanggal hari ini.');

		// Qty bilangan bulat >= 1
		$dv = $sheet->getDataValidation('J2:J' . $maxRow);
		$dv->setType(PHPExcel_Cell_DataValidation::TYPE_WHOLE);
		$dv->setOperator(PHPExcel_Cell_DataValidation::OPERATOR_GREATERTHANOREQUAL);
		$dv->setFormula1('1');
		$dv->setAllowBlank(true);
		$dv->setShowErrorMessage(true);
		$dv->setErrorTitle('Qty');
		$dv->setError('Qty harus bilangan bulat minimal 1.');

		// Penyusutan Y/N
		$this->_template_list_validation($sheet, 'K2:K' . $maxRow, '"Y,N"');

		// ===== Sheet PETUNJUK =====
		$help = $objPHPExcel->createSheet();
		$help->setTitle('PETUNJUK');
		$petunjuk = array(
			array('PETUNJUK PENGISIAN TEMPLATE UPLOAD ASSET'),
			array(''),
			array('1. Isi data pada sheet DATA_ASSET mulai baris 2. Jangan mengubah urutan atau nama kolom di baris 1.'),
			array('2. Kolom bertanda * wajib diisi.'),
			array('3. Kolom pilihan (Asset Milik, Kategori, Kategori Pajak, Department, Cost Center, Kelompok Penyusutan) dipilih dari dropdown. Format "ID | Nama", sistem membaca ID sebelum tanda |.'),
			array('4. Cost Center harus milik Department yang dipilih. Lihat kolom ID DEPARTMENT di sheet REF_COST_CENTER.'),
			array('5. Nilai Asset adalah nilai per unit, isi angka tanpa titik/koma pemisah ribuan.'),
			array('6. Tanggal Perolehan format yyyy-mm-dd. Jika kosong memakai tanggal hari ini.'),
			array('7. Qty = jumlah unit. Satu baris dengan qty N akan membuat N kode asset (sama seperti Tambah Asset).'),
			array('8. Penyusutan: Y = disusutkan, N = tidak disusutkan.'),
			array('9. Jangka Waktu dan Depresiasi Perbulan dihitung otomatis dari Kategori Pajak: depresiasi perbulan = Nilai Asset / (Jangka Waktu x 12).'),
			array('10. Foto asset tidak bisa diupload lewat Excel.'),
			array('11. Data maksimal ' . ($maxRow - 1) . ' baris per file.'),
		);
		foreach ($petunjuk as $i => $line) {
			$help->setCellValue('A' . ($i + 1), $line[0]);
		}
		$help->getStyle('A1')->getFont()->setBold(true)->setSize(13);
		$help->getColumnDimension('A')->setWidth(130);

		// Contoh baris
		$exRow = count($petunjuk) + 2;
		$help->setCellValue('A' . $exRow, 'CONTOH PENGISIAN:');
		$help->getStyle('A' . $exRow)->getFont()->setBold(true);
		$exRow++;
		$first = function ($key) use ($refs) {
			return !empty($refs[$key]['rows']) ? $refs[$key]['rows'][0][0] : '';
		};
		$exHeader = array();
		foreach ($columns as $cfg) {
			$exHeader[] = $cfg[0];
		}
		$exData = array('AST-001', 'LAPTOP DELL LATITUDE', $first('ASSET_MILIK'), $first('KATEGORI'), $first('KATEGORI_PAJAK'), $first('DEPARTMENT'), $first('COST_CENTER'), 15000000, date('Y-m-d'), 1, 'Y', $first('KELOMPOK'));
		$help->fromArray($exHeader, null, 'A' . $exRow);
		$help->fromArray($exData, null, 'A' . ($exRow + 1));
		$help->getStyle('A' . $exRow . ':L' . $exRow)->applyFromArray($style_header);
		$help->getStyle('A' . $exRow . ':A' . ($exRow + 1))->getAlignment()->setWrapText(false);

		// ===== Sheet referensi =====
		foreach ($refs as $ref) {
			$rs = $objPHPExcel->createSheet();
			$rs->setTitle($ref['title']);
			$rs->fromArray($ref['header'], null, 'A1');
			if (!empty($ref['rows'])) {
				$rs->fromArray($ref['rows'], null, 'A2', true);
			}
			$lastCol = PHPExcel_Cell::stringFromColumnIndex(count($ref['header']) - 1);
			$rs->getStyle('A1:' . $lastCol . '1')->applyFromArray($style_header);
			for ($c = 0; $c < count($ref['header']); $c++) {
				$rs->getColumnDimension(PHPExcel_Cell::stringFromColumnIndex($c))->setAutoSize(true);
			}
			$rs->getProtection()->setSheet(true);
		}

		$objPHPExcel->setActiveSheetIndex(0);

		$objWriter = PHPExcel_IOFactory::createWriter($objPHPExcel, 'Excel2007');
		if (ob_get_length()) {
			ob_end_clean();
		}
		header("Last-Modified: " . gmdate("D, d M Y H:i:s") . " GMT");
		header("Cache-Control: no-store, no-cache, must-revalidate");
		header("Pragma: no-cache");
		header('Content-Type: application/vnd.openxmlformats-officedocument.spreadsheetml.sheet');
		header('Content-Disposition: attachment;filename="template-upload-asset.xlsx"');
		$objWriter->save("php://output");
		exit;
	}

	private function _template_list_validation($sheet, $range, $formula)
	{
		$dv = $sheet->getDataValidation($range);
		$dv->setType(PHPExcel_Cell_DataValidation::TYPE_LIST);
		$dv->setErrorStyle(PHPExcel_Cell_DataValidation::STYLE_STOP);
		$dv->setAllowBlank(true);
		$dv->setShowInputMessage(true);
		$dv->setShowErrorMessage(true);
		$dv->setShowDropDown(true);
		$dv->setErrorTitle('Input tidak valid');
		$dv->setError('Pilih nilai dari daftar dropdown.');
		$dv->setFormula1($formula);
	}

	public function modal_upload()
	{
		$this->load->view('modal_upload');
	}

	/**
	 * Upload bulk asset dari template Excel (download_template_upload).
	 * Semua baris divalidasi dulu; jika ada satu error, tidak ada data yang disimpan.
	 * Logika pembentukan asset & asset_generate mengikuti saved().
	 */
	public function upload_excel()
	{
		set_time_limit(0);
		ini_set('memory_limit', '1024M');

		if (empty($_FILES['file_excel']) || $_FILES['file_excel']['error'] !== UPLOAD_ERR_OK || !is_uploaded_file($_FILES['file_excel']['tmp_name'])) {
			echo json_encode(array('status' => 0, 'pesan' => 'File Excel belum dipilih atau gagal diupload.', 'errors' => array()));
			return;
		}

		$file = $_FILES['file_excel'];
		$ext  = strtolower(pathinfo($file['name'], PATHINFO_EXTENSION));
		if (!in_array($ext, array('xls', 'xlsx'))) {
			echo json_encode(array('status' => 0, 'pesan' => 'Format file harus .xls atau .xlsx.', 'errors' => array()));
			return;
		}
		if ($file['size'] > 5 * 1024 * 1024) {
			echo json_encode(array('status' => 0, 'pesan' => 'Ukuran file maksimal 5 MB.', 'errors' => array()));
			return;
		}

		$result = $this->_process_upload_file($file['tmp_name']);
		echo json_encode($result);
	}

	private function _process_upload_file($path)
	{
		$this->load->library("PHPExcel");
		$maxData = 500;

		try {
			$reader = PHPExcel_IOFactory::createReader(PHPExcel_IOFactory::identify($path));
			$reader->setReadDataOnly(true);
			$excel = $reader->load($path);
		} catch (Exception $e) {
			return array('status' => 0, 'pesan' => 'File tidak bisa dibaca sebagai Excel.', 'errors' => array());
		}

		$sheet = $excel->getSheetByName('DATA_ASSET');
		if (!$sheet) {
			$sheet = $excel->getSheet(0);
		}

		$hB = strtoupper(trim((string) $sheet->getCell('B1')->getValue()));
		$hL = strtoupper(trim((string) $sheet->getCell('L1')->getValue()));
		if (strpos($hB, 'NAMA ASSET') !== 0 || strpos($hL, 'KELOMPOK PENYUSUTAN') !== 0) {
			return array('status' => 0, 'pesan' => 'Format file tidak sesuai template. Gunakan tombol Download Template.', 'errors' => array());
		}

		// ===== Master data =====
		$mBranch = $mCategory = $mPajak = $mDept = $mCenter = $mCoa = array();
		foreach ($this->Asset_model->getList('asset_branch') as $r) {
			$mBranch[(string) $r['id_branch']] = $r;
		}
		foreach ($this->Asset_model->getList('asset_category') as $r) {
			$mCategory[(string) $r['id']] = $r;
		}
		foreach ($this->Asset_model->getList('asset_category_pajak') as $r) {
			$mPajak[(string) $r['id']] = $r;
		}
		foreach ($this->Asset_model->getList('department') as $r) {
			$mDept[(string) $r['id']] = $r;
		}
		foreach ($this->Asset_model->getList('department_center') as $r) {
			$mCenter[(string) $r['id']] = $r;
		}
		foreach ($this->Asset_model->getList('acc_master_coa') as $r) {
			$mCoa[(string) $r['no_perkiraan']] = $r;
		}

		// ===== Baca & validasi =====
		$errors    = array();
		$validRows = array();
		$dataCount = 0;
		$lastRow   = $sheet->getHighestDataRow();

		for ($row = 2; $row <= $lastRow; $row++) {
			$cells = array();
			$allEmpty = true;
			foreach (range('A', 'L') as $col) {
				$v = $sheet->getCell($col . $row)->getValue();
				if (is_string($v)) {
					$v = trim($v);
				}
				if ($v !== null && $v !== '') {
					$allEmpty = false;
				}
				$cells[$col] = $v;
			}
			if ($allEmpty) {
				continue;
			}

			$dataCount++;
			if ($dataCount > $maxData) {
				$errors[] = array('baris' => $row, 'pesan' => 'Melebihi batas ' . $maxData . ' baris data per file.');
				break;
			}

			$rowErr = array();

			$kd_manual = (string) $cells['A'];
			$nm_asset  = (string) $cells['B'];
			if ($nm_asset === '') {
				$rowErr[] = 'Nama Asset wajib diisi';
			} elseif (strlen($nm_asset) > 255) {
				$rowErr[] = 'Nama Asset maksimal 255 karakter';
			}
			if (strlen($kd_manual) > 255) {
				$rowErr[] = 'Kode Asset maksimal 255 karakter';
			}

			$branch = $this->_upload_parse_id($cells['C']);
			if ($branch === '') {
				$rowErr[] = 'Asset Milik wajib diisi';
			} elseif (!isset($mBranch[$branch])) {
				$rowErr[] = 'Asset Milik "' . $cells['C'] . '" tidak ditemukan';
			}

			$category = $this->_upload_parse_id($cells['D']);
			if ($category === '') {
				$rowErr[] = 'Kategori wajib diisi';
			} elseif (!isset($mCategory[$category])) {
				$rowErr[] = 'Kategori "' . $cells['D'] . '" tidak ditemukan';
			}

			$category_pajak = $this->_upload_parse_id($cells['E']);
			$depresiasi = 0;
			if ($category_pajak === '') {
				$rowErr[] = 'Kategori Pajak wajib diisi';
			} elseif (!isset($mPajak[$category_pajak])) {
				$rowErr[] = 'Kategori Pajak "' . $cells['E'] . '" tidak ditemukan';
			} else {
				$depresiasi = (int) $mPajak[$category_pajak]['jangka_waktu'];
				if ($depresiasi <= 0) {
					$rowErr[] = 'Jangka waktu Kategori Pajak "' . $cells['E'] . '" belum diatur';
				}
			}

			$lokasi_asset = $this->_upload_parse_id($cells['F']);
			if ($lokasi_asset === '') {
				$rowErr[] = 'Department wajib diisi';
			} elseif (!isset($mDept[$lokasi_asset])) {
				$rowErr[] = 'Department "' . $cells['F'] . '" tidak ditemukan';
			}

			$cost_center = $this->_upload_parse_id($cells['G']);
			if ($cost_center === '') {
				$rowErr[] = 'Cost Center wajib diisi';
			} elseif (!isset($mCenter[$cost_center])) {
				$rowErr[] = 'Cost Center "' . $cells['G'] . '" tidak ditemukan';
			} elseif (isset($mDept[$lokasi_asset]) && (string) $mCenter[$cost_center]['id_dept'] !== $lokasi_asset) {
				$rowErr[] = 'Cost Center "' . $cells['G'] . '" bukan milik Department "' . $cells['F'] . '"';
			}

			$nilaiRaw = str_replace(',', '', (string) $cells['H']);
			$nilai_asset = 0;
			if ($nilaiRaw === '') {
				$rowErr[] = 'Nilai Asset wajib diisi';
			} elseif (!is_numeric($nilaiRaw) || (float) $nilaiRaw <= 0) {
				$rowErr[] = 'Nilai Asset harus angka lebih dari 0';
			} else {
				$nilai_asset = (float) $nilaiRaw;
			}

			$tgl_oleh = $this->_upload_parse_date($cells['I']);
			if ($tgl_oleh === false) {
				$rowErr[] = 'Tanggal Perolehan "' . $cells['I'] . '" tidak valid (format yyyy-mm-dd)';
			}

			$qtyRaw = (string) $cells['J'];
			$qty = 0;
			if ($qtyRaw === '') {
				$rowErr[] = 'Qty wajib diisi';
			} elseif (!is_numeric($qtyRaw) || (float) $qtyRaw != (int) $qtyRaw || (int) $qtyRaw < 1) {
				$rowErr[] = 'Qty harus bilangan bulat minimal 1';
			} elseif ((int) $qtyRaw > 127) {
				// kolom asset.asset_ke bertipe tinyint (maks 127)
				$rowErr[] = 'Qty maksimal 127 per baris';
			} else {
				$qty = (int) $qtyRaw;
			}

			$penyusutan = strtoupper((string) $cells['K']);
			if ($penyusutan === 'YES') {
				$penyusutan = 'Y';
			} elseif ($penyusutan === 'NO') {
				$penyusutan = 'N';
			}
			if (!in_array($penyusutan, array('Y', 'N'), true)) {
				$rowErr[] = 'Penyusutan harus Y atau N';
			}

			$kelompok = $this->_upload_parse_id($cells['L']);
			if ($kelompok === '') {
				$rowErr[] = 'Kelompok Penyusutan wajib diisi';
			} elseif (!isset($mCoa[$kelompok])) {
				$rowErr[] = 'Kelompok Penyusutan "' . $cells['L'] . '" tidak ditemukan';
			}

			if (!empty($rowErr)) {
				$errors[] = array('baris' => $row, 'pesan' => implode('; ', $rowErr));
				continue;
			}

			$validRows[] = array(
				'baris'          => $row,
				'kd_manual'      => $kd_manual,
				'nm_asset'       => $nm_asset,
				'branch'         => $branch,
				'category'       => $category,
				'nm_category'    => $mCategory[$category]['nm_category'],
				'category_pajak' => $category_pajak,
				'lokasi_asset'   => $lokasi_asset,
				'cost_center'    => $cost_center,
				'nilai_asset'    => $nilai_asset,
				'tgl_oleh'       => $tgl_oleh,
				'qty'            => $qty,
				'depresiasi'     => $depresiasi,
				// sama dengan get_depresiasi() di form: nilai / (jangka waktu * 12), dibulatkan
				'value'          => round($nilai_asset / ($depresiasi * 12)),
				'penyusutan'     => $penyusutan,
				'kelompok'       => $kelompok,
			);
		}

		if (!empty($errors)) {
			return array(
				'status' => 0,
				'pesan'  => 'Ditemukan ' . count($errors) . ' baris bermasalah. Tidak ada data yang disimpan, perbaiki file lalu upload ulang.',
				'errors' => $errors
			);
		}
		if (empty($validRows)) {
			return array('status' => 0, 'pesan' => 'Tidak ada data di sheet DATA_ASSET.', 'errors' => array());
		}

		// ===== Bentuk data (mengikuti saved()) =====
		$username      = $this->session->userdata['app_session']['username'];
		$now           = date('Y-m-d H:i:s');
		$TglNow        = date('Y-m');
		$lastUrut      = array();
		$detailData    = array();
		$detailDataDash = array();
		$kodeList      = array();

		$this->db->trans_start();

		foreach ($validRows as $d) {
			$Ym     = date('ym', strtotime($d['tgl_oleh']));
			$prefix = $d['branch'] . '-' . $Ym . sprintf('%02s', $d['category']) . sprintf('%02s', $d['category_pajak']) . '-';

			// Nomor urut per prefix: ambil MAX dari DB sekali, lanjutkan di memori untuk baris berikutnya
			if (!isset($lastUrut[$prefix])) {
				$max = $this->db->query(
					"SELECT MAX(kd_asset) AS maxP FROM asset WHERE category = ? AND kd_asset LIKE ?",
					array($d['category'], $prefix . '%')
				)->result_array();
				$lastUrut[$prefix] = (int) substr((string) $max[0]['maxP'], strlen($prefix), 3);
			}
			$lastUrut[$prefix]++;
			$kode_assets = $prefix . sprintf('%03s', $lastUrut[$prefix]);

			$nm_asset  = strtolower($d['nm_asset']);
			$kd_manual = strtolower($d['kd_manual']);
			$nmCat     = strtoupper($d['nm_category']);
			$jmlx      = $d['depresiasi'] * 12;
			$blnOleh   = (int) substr($d['tgl_oleh'], 5, 2);
			$thnOleh   = (int) substr($d['tgl_oleh'], 0, 4);

			for ($no = 1; $no <= $d['qty']; $no++) {
				$kd_asset   = $kode_assets . sprintf('%03s', $no);
				$kodeList[] = $kd_asset;

				$detailData[] = array(
					'kd_asset'       => $kd_asset,
					'nm_asset'       => $nm_asset,
					'kd_manual'      => $kd_manual,
					'tgl_perolehan'  => $d['tgl_oleh'],
					'category'       => $d['category'],
					'category_pajak' => $d['category_pajak'],
					'nm_category'    => $nmCat,
					'nilai_asset'    => $d['nilai_asset'],
					'qty'            => $d['qty'],
					'asset_ke'       => $no,
					'depresiasi'     => $d['depresiasi'],
					'value'          => $d['value'],
					'kdcab'          => $d['branch'],
					'foto'           => null,
					'penyusutan'     => $d['penyusutan'],
					'id_coa'         => $d['kelompok'],
					'lokasi_asset'   => $d['lokasi_asset'],
					'cost_center'    => $d['cost_center'],
					'created_by'     => $username,
					'created_date'   => $now
				);

				for ($x = 1; $x <= $jmlx; $x++) {
					// bulan pertama penyusutan = bulan perolehan (sama dengan saved())
					$Tanggal = date('Y-m', mktime(0, 0, 0, $blnOleh + $x, 0, $thnOleh));
					$flagx   = 'X';
					if ($d['penyusutan'] == 'Y') {
						$flagx = ($Tanggal < $TglNow) ? 'Y' : 'N';
					}

					$detailDataDash[] = array(
						'kd_asset'       => $kd_asset,
						'nm_asset'       => $nm_asset,
						'kd_manual'      => $kd_manual,
						'category'       => $d['category'],
						'category_pajak' => $d['category_pajak'],
						'nm_category'    => $nmCat,
						'bulan'          => substr($Tanggal, 5, 2),
						'tahun'          => substr($Tanggal, 0, 4),
						'lokasi_asset'   => $d['lokasi_asset'],
						'cost_center'    => $d['cost_center'],
						'nilai_susut'    => $d['value'],
						'kdcab'          => $d['branch'],
						'flag'           => $flagx
					);
				}
			}
		}

		$this->db->insert_batch('asset', $detailData);
		$this->db->insert_batch('asset_generate', $detailDataDash);
		$this->db->trans_complete();

		if ($this->db->trans_status() === FALSE) {
			return array('status' => 0, 'pesan' => 'Asset gagal disimpan ke database. Tidak ada data yang tersimpan.', 'errors' => array());
		}

		return array(
			'status'      => 1,
			'pesan'       => count($validRows) . ' baris berhasil diupload (' . count($detailData) . ' asset).',
			'errors'      => array(),
			'total_baris' => count($validRows),
			'total_asset' => count($detailData),
			'kode_asset'  => $kodeList
		);
	}

	/** "3 | NAMA" -> "3"; angka 3.0 -> "3"; nilai polos dikembalikan apa adanya. */
	private function _upload_parse_id($value)
	{
		if ($value === null) {
			return '';
		}
		if (is_float($value) && floor($value) == $value) {
			return (string) (int) $value;
		}
		$value = (string) $value;
		if (strpos($value, '|') !== false) {
			$value = substr($value, 0, strpos($value, '|'));
		}
		return trim($value);
	}

	/** Kosong -> hari ini; serial Excel atau teks (yyyy-mm-dd, yyyy/mm/dd, dd/mm/yyyy, dd-mm-yyyy) -> Y-m-d; selain itu false. */
	private function _upload_parse_date($value)
	{
		if ($value === null || $value === '') {
			return date('Y-m-d');
		}
		if (is_numeric($value)) {
			$num = (float) $value;
			if ($num < 1 || $num > 2958465) {
				return false;
			}
			return gmdate('Y-m-d', PHPExcel_Shared_Date::ExcelToPHP($num));
		}
		$value = trim((string) $value);
		foreach (array('Y-m-d', 'Y/m/d', 'd/m/Y', 'd-m-Y') as $fmt) {
			$dt = DateTime::createFromFormat('!' . $fmt, $value);
			if ($dt && $dt->format($fmt) === $value && (int) $dt->format('Y') >= 1900) {
				return $dt->format('Y-m-d');
			}
		}
		return false;
	}
}
