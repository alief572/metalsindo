<?php
defined('BASEPATH') or exit('No direct script access allowed');
$data_status = array();
class Pembayaran_material extends Admin_Controller
{
	protected $viewPermission   = 'Incoming_Stok.View';
	protected $addPermission    = 'Incoming_Stok.Add';
	protected $managePermission = 'Incoming_Stok.Manage';
	protected $deletePermission = 'Incoming_Stok.Delete';

	public function __construct()
	{
		parent::__construct();
		$this->load->library(array('upload', 'Image_lib'));
		$this->load->model(array(
			'pembayaran_material/master_model',
			'pembayaran_material/Pembayaran_material_model',
			'all/All_model',
			'pembayaran_material/Jurnal_model'
		));
		$this->data_status = array('0' => 'Pengajuan', '1' => 'Approve', '2' => 'Selesai');
	}
	//==================================================================================================================
	//==================================================REQUEST PEMBAYARAN==============================================
	//==================================================================================================================
	function index()
	{
		$data_Group			= $this->master_model->getArray('groups', array(), 'id', 'name');
		$data_list 			= $this->pembayaran_material_model->get_data_json_request_payment();
		$data_listnm 			= $this->pembayaran_material_model->get_data_json_request_payment_nm();
		$data = array(
			'title'			=> 'Indeks Of Request Payment',
			'action'		=> 'index',
			'row_group'		=> $data_Group,
			'results'		=> $data_list,
			'resultsnm'		=> $data_listnm,
			'data_status'	=> $this->data_status
		);
		history('View Request Payment');
		$this->load->view('Pembayaran_material/index_request_payment', $data);
	}
	function delete_request($id, $tipetrans)
	{
		$controller			= ucfirst(strtolower($this->uri->segment(1)));
		$Arr_Akses			= getAcccesmenu($controller);
		if ($Arr_Akses['delete'] != '1') {
			$param = array(
				'save' => false
			);
			echo json_encode($param);
			die();
		}
		$this->db->trans_begin();
		if ($tipetrans == "2") {
			$data = $this->db->query("select * from purchase_order_request_payment_nm where id='" . $id . "'")->row();
			$this->db->query("delete from purchase_order_request_payment_nm where id='" . $id . "'");
			$this->All_model->DataUpdate('tran_po_detail', array('status_pay' => ''), array('status_pay' => $data->no_request));
		} else {
			$data = $this->db->query("select * from purchase_order_request_payment where id='" . $id . "'")->row();
			$this->db->query("delete from purchase_order_request_payment where id='" . $id . "'");
			$this->All_model->DataUpdate('tran_material_po_detail', array('status_pay' => ''), array('status_pay' => $data->no_request));
		}
		if ($data->id_top != '') $this->All_model->DataUpdate('billing_top', array('proses_inv' => '0'), array('id' => $data->id_top));
		$this->db->trans_complete();
		if ($this->db->trans_status()) {
			$this->db->trans_commit();
			$result         = TRUE;
		} else {
			$this->db->trans_rollback();
			$result = FALSE;
		}
		$param = array(
			'save' => $result
		);
		echo json_encode($param);
	}
	public function view_request($id, $tipetrans)
	{
		$controller			= ucfirst(strtolower($this->uri->segment(1)));
		$Arr_Akses			= getAcccesmenu($controller);
		if ($Arr_Akses['read'] != '1') {
			$this->session->set_flashdata("alert_data", "<div class=\"alert alert-warning\" id=\"flash-message\">You Don't Have Right To Access This Page, Please Contact Your Administrator....</div>");
			redirect(site_url('dashboard'));
		}
		if ($tipetrans == "2") {
			$data = $this->db->query("select * from purchase_order_request_payment_nm where id='" . $id . "'")->row();
			$datapoh = $this->db->query("select * from tran_po_header where no_po='" . $data->no_po . "'")->row();
			$datapod = array();
			$payterm = array();
			if (!empty($datapoh)) {
				$datapod = $this->db->query("SELECT a.*,a.nm_barang as nm_material, b.nm_supplier FROM tran_po_detail a LEFT JOIN tran_po_header b ON a.no_po=b.no_po WHERE a.no_po='" . $data->no_po . "' AND a.deleted='N'")->result();
			}
		} else {
			$data = $this->db->query("select * from purchase_order_request_payment where id='" . $id . "'")->row();
			$datapoh = $this->db->query("select * from tran_material_po_header where no_po='" . $data->no_po . "'")->row();
			$datapod = array();
			$payterm = array();
			if (!empty($datapoh)) {
				$datapod = $this->db->query("SELECT a.*, b.nm_supplier FROM tran_material_po_detail a LEFT JOIN tran_material_po_header b ON a.no_po=b.no_po WHERE a.no_po='" . $data->no_po . "' AND a.deleted='N'")->result();
			}
		}
		$data_payterm 	= $this->db->query("select * from billing_top where no_po='" . $data->no_po . "'")->result();
		$payterm  = $this->db->query("select data2,name from list_help where group_by='top' and data2='" . $data->tipe . "'")->row();

		$def_ppn = $this->All_model->getppn();
		$def_pph = $this->All_model->getpph();
		$data_Group			= $this->master_model->getArray('groups', array(), 'id', 'name');
		$data_list 			= $this->pembayaran_material_model->get_data_json_request_payment();
		$combo_coa_pph = $this->All_model->Getcomboparamcoa('pph_pembelian');
		$data = array(
			'title'			=> 'View Request Payment',
			'action'		=> 'index',
			'row_group'		=> $data_Group,
			'akses_menu'	=> $Arr_Akses,
			'def_ppn'		=> $def_ppn,
			'def_pph'		=> $def_pph,
			'datapoh'		=> $datapoh,
			'datapod'		=> $datapod,
			'data_payterm'	=> $data_payterm,
			'data'			=> $data,
			'payterm'		=> $payterm,
			'tipetrans'		=> $tipetrans,
			'combo_coa_pph'	=> $combo_coa_pph,
			'status'		=> "view",
		);
		history('View Request Payment');
		$this->load->view('Pembayaran_material/form_request', $data);
	}
	public function edit_request($id, $tipetrans)
	{
		$controller			= ucfirst(strtolower($this->uri->segment(1)));
		$Arr_Akses			= getAcccesmenu($controller);
		if ($Arr_Akses['read'] != '1') {
			$this->session->set_flashdata("alert_data", "<div class=\"alert alert-warning\" id=\"flash-message\">You Don't Have Right To Access This Page, Please Contact Your Administrator....</div>");
			redirect(site_url('dashboard'));
		}
		if ($tipetrans == "2") {
			$data = $this->db->query("select * from purchase_order_request_payment_nm where id='" . $id . "'")->row();
			$datapoh = $this->db->query("select * from tran_po_header where no_po='" . $data->no_po . "'")->row();
			$datapod = array();
			$payterm = array();
			if (!empty($datapoh)) {
				$datapod = $this->db->query("SELECT a.*, a.nm_barang as nm_material, b.nm_supplier FROM tran_po_detail a LEFT JOIN tran_po_header b ON a.no_po=b.no_po WHERE a.no_po='" . $data->no_po . "' AND a.deleted='N'")->result();
			}
		} else {
			$data = $this->db->query("select * from purchase_order_request_payment where id='" . $id . "'")->row();
			$datapoh = $this->db->query("select * from tran_material_po_header where no_po='" . $data->no_po . "'")->row();
			$datapod = array();
			$payterm = array();
			if (!empty($datapoh)) {
				$datapod = $this->db->query("SELECT a.*, b.nm_supplier FROM tran_material_po_detail a LEFT JOIN tran_material_po_header b ON a.no_po=b.no_po WHERE a.no_po='" . $data->no_po . "' AND a.deleted='N'")->result();
			}
		}
		$data_payterm 	= $this->db->query("select * from billing_top where no_po='" . $data->no_po . "'")->result();
		$payterm  = $this->db->query("select data2,name from list_help where group_by='top' and data2='" . $data->tipe . "'")->row();
		$def_ppn = $this->All_model->getppn();
		$def_pph = $this->All_model->getpph();
		$data_Group			= $this->master_model->getArray('groups', array(), 'id', 'name');
		$data_list 			= $this->pembayaran_material_model->get_data_json_request_payment();
		$combo_coa_pph = $this->All_model->Getcomboparamcoa('pph_pembelian');
		$data = array(
			'title'			=> 'Edit Request Payment',
			'action'		=> 'index',
			'row_group'		=> $data_Group,
			'akses_menu'	=> $Arr_Akses,
			'def_ppn'		=> $def_ppn,
			'def_pph'		=> $def_pph,
			'datapoh'		=> $datapoh,
			'datapod'		=> $datapod,
			'data_payterm'	=> $data_payterm,
			'data'			=> $data,
			'tipetrans'		=> $tipetrans,
			'combo_coa_pph'	=> $combo_coa_pph,
			'payterm'		=> $payterm
		);
		history('Edit Request Payment');
		$this->load->view('Pembayaran_material/form_request', $data);
	}
	public function request_payment_save()
	{
		$id_req = $this->input->post("id_req");
		$request_date = $this->input->post("request_date");
		$no_po = $this->input->post("no_po");
		$id_supplier = $this->input->post("id_supplier");
		$nilai_ppn = $this->input->post("nilai_ppn");
		$curs_header = $this->input->post("curs_header");
		$nilai_total = $this->input->post("nilai_total");
		$total_bayar = $this->input->post("total_bayar");
		$po_belum_dibayar = $this->input->post("po_belum_dibayar");
		$sisa_dp = $this->input->post("sisa_dp");
		$no_request = $this->input->post("no_request");
		$no_invoice = $this->input->post("no_invoice");
		$nilai_invoice = $this->input->post("nilai_invoice");
		$keterangan = $this->input->post("keterangan");
		$potongan_dp = $this->input->post("potongan_dp");
		$potongan_claim = $this->input->post("potongan_claim");
		$keterangan_potongan = $this->input->post("keterangan_potongan");
		$request_payment = $this->input->post("request_payment");
		$invoice_ppn = $this->input->post("invoice_ppn");
		$nilai_pph_invoice = $this->input->post("nilai_pph_invoice");
		$nilai_po_invoice = $this->input->post("nilai_po_invoice");
		$tipe = $this->input->post("tipe");
		$tipetrans = $this->input->post("tipetrans");
		$payfor = $this->input->post("payfor");
		$coa_pph = $this->input->post("coa_pph");
		$bank_transfer = $this->input->post("bank_transfer");

		$data_session	= $this->session->userdata;
		$Username 		= $this->session->userdata['ORI_User']['username'];
		$dateTime		= date('Y-m-d H:i:s');

		$this->db->trans_begin();
		$dataheader =  array(
			'nilai_po_invoice' => $nilai_po_invoice,
			'nilai_pph_invoice' => $nilai_pph_invoice,
			'request_payment' => $request_payment,
			'request_date' => $request_date,
			'no_invoice' => $no_invoice,
			'nilai_invoice' => $nilai_invoice,
			'keterangan' => $keterangan,
			'tipe' => $tipe,
			'invoice_ppn' => $invoice_ppn,
			'potongan_dp' => $potongan_dp,
			'potongan_claim' => $potongan_claim,
			'keterangan_potongan' => $keterangan_potongan,
			'coa_pph' => $coa_pph,
			'bank_transfer' => $bank_transfer,
			'modified_on' => date('Y-m-d H:i:s'),
			'modified_by' => $Username
		);
		if ($tipetrans == "2") {
			$this->All_model->DataUpdate('purchase_order_request_payment_nm', $dataheader, array('id' => $id_req));
			$this->All_model->DataUpdate('tran_po_detail', array('status_pay' => ''), array('status_pay' => $no_request));
			if (!empty($payfor)) {
				foreach ($payfor as $val) {
					if ($val != "") $this->All_model->DataUpdate('tran_po_detail', array('status_pay' => $no_request), array('id' => $val));
				}
			}
		} else {
			$this->All_model->DataUpdate('purchase_order_request_payment', $dataheader, array('id' => $id_req));
			$this->All_model->DataUpdate('tran_material_po_detail', array('status_pay' => ''), array('status_pay' => $no_request));
			if (!empty($payfor)) {
				foreach ($payfor as $val) {
					if ($val != "") $this->All_model->DataUpdate('tran_material_po_detail', array('status_pay' => $no_request), array('id' => $val));
				}
			}
		}
		$this->db->trans_complete();
		if ($this->db->trans_status()) {
			$this->db->trans_commit();
			$keterangan     = "SUKSES, simpan data ";
			$result         = TRUE;
		} else {
			$this->db->trans_rollback();
			$keterangan     = "GAGAL, simpan data ";
			$result = FALSE;
			history('Save Edit Request Payment, No ' . $id_req);
		}
		$param = array(
			'save' => $result
		);
		echo json_encode($param);
	}
	public function approve_request($id, $tipetrans)
	{
		$controller			= ucfirst(strtolower($this->uri->segment(1)));
		$Arr_Akses			= getAcccesmenu($controller);
		if ($Arr_Akses['read'] != '1') {
			$this->session->set_flashdata("alert_data", "<div class=\"alert alert-warning\" id=\"flash-message\">You Don't Have Right To Access This Page, Please Contact Your Administrator....</div>");
			redirect(site_url('dashboard'));
		}
		if ($tipetrans == "2") {
			$data = $this->db->query("select * from purchase_order_request_payment_nm where id='" . $id . "'")->row();
			$datapoh = $this->db->query("select * from tran_po_header where no_po='" . $data->no_po . "'")->row();
			$datapod = array();
			$payterm = array();
			if (!empty($datapoh)) {
				$datapod = $this->db->query("SELECT a.*, a.nm_barang as nm_material, b.nm_supplier FROM tran_po_detail a LEFT JOIN tran_po_header b ON a.no_po=b.no_po WHERE a.no_po='" . $data->no_po . "' AND a.deleted='N'")->result();
			}
		} else {
			$data = $this->db->query("select * from purchase_order_request_payment where id='" . $id . "'")->row();
			$datapoh = $this->db->query("select * from tran_material_po_header where no_po='" . $data->no_po . "'")->row();
			$datapod = array();
			$payterm = array();
			if (!empty($datapoh)) {
				$datapod = $this->db->query("SELECT a.*, b.nm_supplier FROM tran_material_po_detail a LEFT JOIN tran_material_po_header b ON a.no_po=b.no_po WHERE a.no_po='" . $data->no_po . "' AND a.deleted='N'")->result();
			}
		}
		$data_payterm 	= $this->db->query("select * from billing_top where no_po='" . $data->no_po . "'")->result();
		$payterm  = $this->db->query("select data2,name from list_help where group_by='top' and data2='" . $data->tipe . "'")->row();
		$def_ppn = $this->All_model->getppn();
		$def_pph = $this->All_model->getpph();
		$data_Group			= $this->master_model->getArray('groups', array(), 'id', 'name');
		$data_list 			= $this->pembayaran_material_model->get_data_json_request_payment();
		$combo_coa_pph = $this->All_model->Getcomboparamcoa('pph_pembelian');
		$data = array(
			'title'			=> 'Edit Request Payment',
			'action'		=> 'index',
			'row_group'		=> $data_Group,
			'akses_menu'	=> $Arr_Akses,
			'def_ppn'		=> $def_ppn,
			'def_pph'		=> $def_pph,
			'datapoh'		=> $datapoh,
			'datapod'		=> $datapod,
			'data_payterm'	=> $data_payterm,
			'data'			=> $data,
			'tipetrans'		=> $tipetrans,
			'status'		=> 'approve',
			'combo_coa_pph'	=> $combo_coa_pph,
			'payterm'		=> $payterm
		);
		history('Approval Request Payment');
		$this->load->view('Pembayaran_material/form_request', $data);
	}
	public function save_approve_request($id, $tipetrans)
	{
		$data_session	= $this->session->userdata;
		$Username 		= $this->session->userdata['ORI_User']['username'];
		$dateTime		= date('Y-m-d H:i:s');
		if ($tipetrans == "2") {
			$this->All_model->DataUpdate('purchase_order_request_payment_nm', array('status' => '1', 'approved_by' => $Username, 'approved_on' => $dateTime), array('id' => $id));
		} else {
			$this->All_model->DataUpdate('purchase_order_request_payment', array('status' => '1', 'approved_by' => $Username, 'approved_on' => $dateTime), array('id' => $id));
		}
		$result = true;
		$param = array(
			'save' => $result
		);
		echo json_encode($param);
		//		redirect('pembayaran_material');
	}

	//==================================================================================================================
	//===============================================PEMBAYARAN=========================================================
	//==================================================================================================================
	public function payment_list()
	{
		// $results = $this->pembayaran_material_model->get_data_json_request_payment_header("status>0 and tipe='material'");
		// $results = $this->db->get_where('payment_approve', ['status' => 2])->result();
		$this->db->select('a.*');
		$this->db->from('payment_approve a');
		$this->db->join('tr_expense b', 'b.no_doc = a.no_doc');
		$this->db->where('a.status', 2);
		$this->db->where('b.exp_inv_po', 1);
		$this->db->group_by('a.id');
		$query1 = $this->db->get_compiled_select();

		$this->db->select('a.*');
		$this->db->from('payment_approve a');
		$this->db->where('a.status', 2);
		$this->db->where_in('a.tipe', ['po_material', 'po']);
		$this->db->group_by('a.id');
		$query2 = $this->db->get_compiled_select();

		$results = $this->db->query($query1 . ' UNION ALL ' . $query2)->result();

		$results2 = $this->db->query("SELECT a.* FROM payment_approve a LEFT JOIN tr_expense b ON b.no_doc = a.no_doc WHERE a.status = 2 AND a.no_doc NOT LIKE '%INV-%' AND a.no_doc NOT LIKE '%PI-%' AND (a.tipe IS NULL OR a.tipe <> 'po') AND (a.id_payment IS NOT NULL AND a.id_payment <> '') GROUP BY a.id_payment ORDER BY a.created_on DESC")->result();

		$data = array(
			'title'			=> 'Payment List',
			'action'		=> 'index',
			'data_status'	=> $this->data_status,
			'results'		=> $results,
			'results2' => $results2
		);
		// history('List Payment');
		$this->template->set($data);
		$this->template->render('index_payment_new');
	}
	/**
	 * Batalkan payment (hanya admin): jurnal dibalik (acc_jurnal + acc_japh, jurnaltras, tr_kartu_hutang),
	 * dokumen payment_approve dikembalikan ke status 1 dan tr_payment_paid ditandai dibatalkan.
	 */
	public function cancel_payment()
	{
		if (!$this->auth->is_admin()) {
			echo json_encode(['status' => false, 'message' => 'Anda tidak memiliki akses untuk membatalkan payment.']);
			return;
		}

		$id_payment = $this->input->post('id_payment');
		if (empty($id_payment)) {
			echo json_encode(['status' => false, 'message' => 'ID Payment tidak valid.']);
			return;
		}

		$Username = $this->auth->user_name();
		if (empty($Username)) {
			$Username = 'admin';
		}

		$payment_header = $this->db->get_where('tr_payment_paid', ['id' => $id_payment])->row();
		if (!$payment_header) {
			echo json_encode(['status' => false, 'message' => 'Data payment tidak ditemukan.']);
			return;
		}

		// Payment yang sudah dibatalkan tidak punya dokumen terkait lagi
		$docs = $this->db->get_where('payment_approve', ['id_payment' => $id_payment])->result();
		if (empty($docs)) {
			echo json_encode(['status' => false, 'message' => 'Payment ' . $id_payment . ' sudah dibatalkan atau tidak memiliki dokumen.']);
			return;
		}

		$tgl_batal = date('Y-m-d');
		$this->db->trans_begin();

		// 1) Balik jurnal GL (acc_japh / acc_jurnal)
		$japh = null;
		if (!empty($payment_header->no_jurnal)) {
			$japh = $this->db->get_where('acc_japh', ['nomor' => $payment_header->no_jurnal])->row();
		}
		if (!$japh) {
			$japh = $this->db->order_by('nomor')->get_where('acc_japh', ['no_reff' => $id_payment, 'jenis_reff' => 'BUK'])->row();
		}
		if ($japh) {
			$jurnal_acc = $this->db->get_where('acc_jurnal', ['nomor' => $japh->nomor])->result();
			if (!empty($jurnal_acc)) {
				$Nomor_JV_Rev = $this->Jurnal_model->get_no_buk('101', $tgl_batal);
				$total_rev = 0;
				foreach ($jurnal_acc as $jacc) {
					$this->db->insert('acc_jurnal', [
						'tipe'               => 'BUK',
						'nomor'              => $Nomor_JV_Rev,
						'tanggal'            => $tgl_batal,
						'no_perkiraan'       => $jacc->no_perkiraan,
						'keterangan'         => substr('BATAL - ' . $jacc->keterangan, 0, 255),
						'no_reff'            => $jacc->no_reff,
						'debet'              => $jacc->kredit,
						'kredit'             => $jacc->debet,
						'nilai_valas_debet'  => isset($jacc->nilai_valas_kredit) ? $jacc->nilai_valas_kredit : 0,
						'nilai_valas_kredit' => isset($jacc->nilai_valas_debet) ? $jacc->nilai_valas_debet : 0,
						'kurs_transaksi'     => isset($jacc->kurs_transaksi) ? $jacc->kurs_transaksi : 1,
					]);
					$total_rev += $jacc->kredit;
				}
				$this->db->insert('acc_japh', [
					'nomor'        => $Nomor_JV_Rev,
					'tgl'          => $tgl_batal,
					'jml'          => $total_rev,
					'jenis_ap'     => 'V',
					'bayar_kepada' => $japh->bayar_kepada,
					'kdcab'        => '101',
					'jenis_reff'   => 'BUK',
					'no_reff'      => $id_payment,
					'note'         => substr('BATAL - ' . $japh->note, 0, 255),
					'user_id'      => $this->auth->user_id(),
					'ho_valid'     => '',
					'coa'          => isset($japh->coa) ? $japh->coa : null,
				]);
				$this->db->query("UPDATE acc_pastibisa_tb_cabang SET nobuk = nobuk + 1 WHERE nocab = '101'");
			}
		}

		// 2) Balik jurnaltras
		$jurnaltras = $this->db->get_where('jurnaltras', ['no_reff' => $id_payment])->result();
		$arr_jurnaltras = [];
		foreach ($jurnaltras as $jrn) {
			$arr_jurnaltras[] = [
				'nomor'              => $jrn->nomor . '-REV',
				'tanggal'            => $tgl_batal,
				'tipe'               => $jrn->tipe,
				'no_perkiraan'       => $jrn->no_perkiraan,
				'keterangan'         => substr('BATAL - ' . $jrn->keterangan, 0, 255),
				'no_request'         => $jrn->no_request,
				'debet'              => $jrn->kredit,
				'kredit'             => $jrn->debet,
				'nilai_valas_debet'  => $jrn->nilai_valas_kredit,
				'nilai_valas_kredit' => $jrn->nilai_valas_debet,
				'kurs_transaksi'     => isset($jrn->kurs_transaksi) ? $jrn->kurs_transaksi : 1,
				'no_reff'            => $jrn->no_reff,
				'jenis_jurnal'       => $jrn->jenis_jurnal,
				'nocust'             => $jrn->nocust,
				'stspos'             => '1'
			];
		}
		if (!empty($arr_jurnaltras)) {
			$this->db->insert_batch('jurnaltras', $arr_jurnaltras);
		}

		// 3) Balik kartu hutang
		$kartu_hutang = $this->db->get_where('tr_kartu_hutang', ['no_request' => $id_payment])->result();
		foreach ($kartu_hutang as $kh) {
			$this->db->insert('tr_kartu_hutang', [
				'tipe'          => $kh->tipe,
				'nomor'         => $kh->nomor . '-REV',
				'tanggal'       => $tgl_batal,
				'no_perkiraan'  => $kh->no_perkiraan,
				'keterangan'    => substr('BATAL - ' . $kh->keterangan, 0, 255),
				'no_reff'       => $kh->no_reff,
				'debet'         => $kh->kredit,
				'kredit'        => $kh->debet,
				'jenis_jurnal'  => $kh->jenis_jurnal,
				'id_supplier'   => $kh->id_supplier,
				'nama_supplier' => $kh->nama_supplier,
				'no_request'    => $kh->no_request,
			]);
		}

		// 4) Dokumen payment_approve kembali ke status 1
		$this->db->where('id_payment', $id_payment);
		$this->db->update('payment_approve', [
			'status'                => 1,
			'id_payment'            => null,
			'tgl_bayar'             => null,
			'payment_bank'          => null,
			'total_payment'         => null,
			'keterangan_pembayaran' => null,
			'link_doc'              => null,
			'coa_bank'              => null,
			'nm_coa_bank'           => null,
			'mata_uang'             => null,
			'kurs_payment'          => null,
			'selisih'               => null
		]);

		// Receive Invoice (tipe po): status invoice dihitung ulang
		$no_doc_po = [];
		foreach ($docs as $doc) {
			if ($doc->tipe == 'po') {
				$no_doc_po[$doc->no_doc] = $doc->no_doc;
			}
		}
		if (!empty($no_doc_po)) {
			$this->load->model('purchase_order_payment/Purchase_order_payment_model', 'pop_model');
			foreach ($no_doc_po as $no_doc) {
				$this->pop_model->refresh_status($no_doc);
			}
		}

		// 5) Tandai batal di tr_payment_paid
		$this->db->where('id', $id_payment);
		$this->db->update('tr_payment_paid', [
			'keterangan_pembayaran' => 'DIBATALKAN oleh ' . $Username . ' pada ' . date('Y-m-d H:i:s')
		]);

		$this->db->trans_complete();

		if ($this->db->trans_status()) {
			history('Cancel Payment: ' . $id_payment . ' by ' . $Username);
			echo json_encode(['status' => true, 'message' => 'Payment ' . $id_payment . ' berhasil dibatalkan beserta jurnal baliknya.']);
		} else {
			echo json_encode(['status' => false, 'message' => 'Gagal membatalkan payment. Error: ' . json_encode($this->db->error())]);
		}
	}

	/**
	 * Daftar PPh pembayaran: COA => label. Label disimpan di payment_approve.tipe_pph,
	 * COA dipakai di jurnal pembayaran (Kredit).
	 */
	private function _list_pph()
	{
		return [
			'2108-01-01' => 'PPH 21',
			'2108-01-02' => 'PPH 23/26',
			'2108-01-07' => 'PPH 4 (2)',
		];
	}

	/** COA PPh dari label tipe_pph. Data lama 'PPH 23' dianggap PPH 23/26. */
	private function _coa_pph($tipe_pph)
	{
		$tipe_pph = trim((string) $tipe_pph);
		if ($tipe_pph == 'PPH 23') {
			$tipe_pph = 'PPH 23/26';
		}
		$coa = array_search($tipe_pph, $this->_list_pph(), true);
		return $coa === false ? null : $coa;
	}

	/**
	 * HTML detail jurnal pembayaran, ditampilkan di bawah halaman view_payment_new.
	 * Utama: tr_payment_paid.no_jurnal -> acc_japh / acc_jurnal.
	 * Data lama: acc_japh dengan no_reff = tr_payment_paid.id.
	 * Fallback data lama (no_reff acc_jurnal berisi gabungan id dokumen): jurnaltras dengan no_request = id payment.
	 */
	private function _html_jurnal_payment($id_payment)
	{
		$id_payment = (string) $id_payment;

		// Utama: nomor jurnal yang tersimpan di tr_payment_paid.no_jurnal
		$headers = [];
		$paid = $this->db->select('no_jurnal')->get_where('tr_payment_paid', ['id' => $id_payment])->row();
		if (!empty($paid) && !empty($paid->no_jurnal)) {
			$headers = $this->db->get_where('acc_japh', ['nomor' => $paid->no_jurnal])->result();
		}
		// Data lama (no_jurnal kosong): cari lewat acc_japh.no_reff, bisa lebih dari satu header
		if (empty($headers)) {
			$headers = $this->db->order_by('nomor')->get_where('acc_japh', ['no_reff' => $id_payment, 'jenis_reff' => 'BUK'])->result();
		}
		$header  = !empty($headers) ? $headers[0] : null;
		$arr_nomor = [];
		foreach ($headers as $h) {
			$arr_nomor[] = $h->nomor;
		}
		$detail = [];
		if (!empty($arr_nomor)) {
			$detail = $this->db
				->select('a.nomor, a.no_perkiraan, a.keterangan, a.debet, a.kredit, a.nilai_valas_debet, a.nilai_valas_kredit, a.kurs_transaksi')
				->from('acc_jurnal a')
				->where('a.tipe', 'BUK')
				->where_in('a.nomor', $arr_nomor)
				->order_by('a.nomor')
				->order_by('a.id')
				->get()->result();
		}

		$nomor   = implode(', ', $arr_nomor);
		$tanggal = !empty($header) ? $header->tgl : '';
		$sumber  = 'acc_jurnal';
		if (empty($detail)) {
			$detail = $this->db
				->select('a.nomor, a.tanggal, a.no_perkiraan, a.keterangan, a.debet, a.kredit, a.nilai_valas_debet, a.nilai_valas_kredit, a.kurs_transaksi')
				->from('jurnaltras a')
				->where('a.tipe', 'BUK')
				->where('a.no_request', $id_payment)
				->order_by('a.id')
				->get()->result();
			if (!empty($detail)) {
				$nomor   = $detail[0]->nomor;
				$tanggal = $detail[0]->tanggal;
				$sumber  = 'jurnaltras';
			}
		}

		// Nama COA diambil terpisah (collation acc_master_coa berbeda dengan tabel jurnal)
		$arr_coa = [];
		foreach ($detail as $row) {
			$arr_coa[$row->no_perkiraan] = $row->no_perkiraan;
		}
		$nm_coa = [];
		if (!empty($arr_coa)) {
			$get_coa = $this->db->select('no_perkiraan, nama')->where_in('no_perkiraan', array_values($arr_coa))->get('acc_master_coa')->result();
			foreach ($get_coa as $coa) {
				$nm_coa[$coa->no_perkiraan] = $coa->nama;
			}
		}
		foreach ($detail as $row) {
			$row->nm_perkiraan = isset($nm_coa[$row->no_perkiraan]) ? $nm_coa[$row->no_perkiraan] : '';
		}

		return $this->load->view('view_jurnal_payment', [
			'id_payment' => $id_payment,
			'nomor'      => $nomor,
			'tanggal'    => $tanggal,
			'header'     => $header,
			'detail'     => $detail,
			'sumber'     => $sumber,
		], true);
	}

	public function payment_new_nonmaterial()
	{
		$controller			= "pembayaran_material/payment_list";
		$Arr_Akses			= getAcccesmenu($controller);
		if ($Arr_Akses['read'] != '1') {
			$this->session->set_flashdata("alert_data", "<div class=\"alert alert-warning\" id=\"flash-message\">You Don't Have Right To Access This Page, Please Contact Your Administrator....</div>");
			redirect(site_url('dashboard'));
		}
		$results = $this->pembayaran_material_model->get_data_json_request_payment_nm("status=1");
		$data_Group	= $this->master_model->getArray('groups', array(), 'id', 'name');
		$data = array(
			'title'			=> 'Request Payment List',
			'action'		=> 'index',
			'row_group'		=> $data_Group,
			'akses_menu'	=> $Arr_Akses,
			'data_status'	=> $this->data_status,
			'results'		=> $results,
		);
		history('Request Payment List Non Material');
		$this->load->view('Pembayaran_material/index_request_payment_new_nonmaterial', $data);
	}
	public function form_payment_new_nonmaterial()
	{
		$request_id = $this->input->post("request_id");
		$controller	= "pembayaran_material/payment_list";
		$Arr_Akses	= getAcccesmenu($controller);
		if ($Arr_Akses['read'] != '1') {
			$this->session->set_flashdata("alert_data", "<div class=\"alert alert-warning\" id=\"flash-message\">You Don't Have Right To Access This Page, Please Contact Your Administrator....</div>");
			redirect(site_url('dashboard'));
		}
		$dataid = implode("','", $request_id);
		$results = $this->pembayaran_material_model->get_data_json_request_payment_nm("id in ('" . $dataid . "')");
		$data_Group	= $this->master_model->getArray('groups', array(), 'id', 'name');
		$datacoa	= $this->All_model->GetCoaCombo('5', " a.no_perkiraan like '1101%'");
		$data = array(
			'title'			=> 'Form Payment',
			'action'		=> 'index',
			'datacoa'		=> $datacoa,
			'row_group'		=> $data_Group,
			'akses_menu'	=> $Arr_Akses,
			'results'		=> $results,
		);
		history('Form Payment');
		$this->load->view('Pembayaran_material/form_payment_new_nonmaterial.php', $data);
	}
	public function payment_new()
	{
		$controller			= "pembayaran_material/payment_list";
		$Arr_Akses			= getAcccesmenu($controller);
		if ($Arr_Akses['read'] != '1') {
			$this->session->set_flashdata("alert_data", "<div class=\"alert alert-warning\" id=\"flash-message\">You Don't Have Right To Access This Page, Please Contact Your Administrator....</div>");
			redirect(site_url('dashboard'));
		}
		$results = $this->pembayaran_material_model->get_data_json_request_payment("status=1");
		$data_Group	= $this->master_model->getArray('groups', array(), 'id', 'name');
		$data = array(
			'title'			=> 'Request Payment List',
			'action'		=> 'index',
			'row_group'		=> $data_Group,
			'akses_menu'	=> $Arr_Akses,
			'data_status'	=> $this->data_status,
			'results'		=> $results,
		);
		history('Request Payment List');
		$this->load->view('Pembayaran_material/index_request_payment_new', $data);
	}
	/** Pilihan bank = akun COA bagian Bank di Master COA (1101-02-xx, level 5) */
	private function _list_bank_coa()
	{
		return $this->db->select('a.no_perkiraan, a.nama')
			->from('acc_master_coa a')
			->like('a.no_perkiraan', '1101-02-', 'after')
			->where('a.no_perkiraan <>', '1101-02-00')
			->group_by('a.no_perkiraan')
			->order_by('a.no_perkiraan', 'ASC')
			->get()->result();
	}

	public function form_payment_new()
	{

		$id_payment = explode(';', $_GET['id_payment']);

		$get_payment = $this->db
			->select('a.*')
			->from('payment_approve a')
			->where_in('a.id', $id_payment)
			->get()
			->result();
		$get_supplier = $this->db->get('master_supplier')->result();
		$get_bank = $this->_list_bank_coa();
		$get_mata_uang = $this->db->get_where('mata_uang', ['deleted_by' => 0, 'activation' => 'active'])->result();

		$data = [
			'id_payment' => implode(',', $id_payment),
			'result_payment' => $get_payment,
			'list_supplier' => $get_supplier,
			'list_bank' => $get_bank,
			'list_mata_uang' => $get_mata_uang,
			'list_pph' => $this->_list_pph()
		];
		$this->template->set('results', $data);
		$this->template->render('form_payment_new');
	}
	public function payment()
	{
		$controller			= ucfirst(strtolower($this->uri->segment(1)) . '/' . strtolower($this->uri->segment(2)));
		$Arr_Akses			= getAcccesmenu($controller);
		if ($Arr_Akses['read'] != '1') {
			$this->session->set_flashdata("alert_data", "<div class=\"alert alert-warning\" id=\"flash-message\">You Don't Have Right To Access This Page, Please Contact Your Administrator....</div>");
			redirect(site_url('dashboard'));
		}
		$results = $this->pembayaran_material_model->get_data_json_request_payment("status>0");
		$resultsnm = $this->pembayaran_material_model->get_data_json_request_payment_nm("status>0");
		$data_Group			= $this->master_model->getArray('groups', array(), 'id', 'name');
		$data_list 			= $this->pembayaran_material_model->get_data_json_request_payment();
		$data = array(
			'title'			=> 'Payment List',
			'action'		=> 'index',
			'row_group'		=> $data_Group,
			'akses_menu'	=> $Arr_Akses,
			'data_status'	=> $this->data_status,
			'results'			=> $results,
			'resultsnm'			=> $resultsnm,
		);
		history('Payment List');
		$this->load->view('Pembayaran_material/index_payment', $data);
	}
	public function view_payment($id, $tipetrans)
	{
		$controller			= ucfirst(strtolower($this->uri->segment(1)));
		$Arr_Akses			= getAcccesmenu($controller);
		if ($Arr_Akses['read'] != '1') {
			$this->session->set_flashdata("alert_data", "<div class=\"alert alert-warning\" id=\"flash-message\">You Don't Have Right To Access This Page, Please Contact Your Administrator....</div>");
			redirect(site_url('dashboard'));
		}
		if ($tipetrans == "2") {
			$data = $this->db->query("select * from purchase_order_request_payment_nm where id='" . $id . "'")->row();
			$datacoa	= $this->All_model->GetCoaCombo();
			$datapoh = $this->db->query("select * from tran_po_header where no_po='" . $data->no_po . "'")->row();
			if (!empty($datapoh)) {
				$datapod = $this->db->query("SELECT a.*, a.nm_barang as nm_material, b.nm_supplier FROM tran_po_detail a LEFT JOIN tran_po_header b ON a.no_po=b.no_po WHERE a.no_po='" . $data->no_po . "' AND a.deleted='N'")->result();
			}
		} else {
			$data = $this->db->query("select * from purchase_order_request_payment where id='" . $id . "'")->row();
			$datacoa	= $this->All_model->GetCoaCombo();
			$datapoh = $this->db->query("select * from tran_material_po_header where no_po='" . $data->no_po . "'")->row();
			if (!empty($datapoh)) {
				$datapod = $this->db->query("SELECT a.*, b.nm_supplier FROM tran_material_po_detail a LEFT JOIN tran_material_po_header b ON a.no_po=b.no_po WHERE a.no_po='" . $data->no_po . "' AND a.deleted='N'")->result();
			}
		}
		$data_payterm 	= $this->db->query("select * from billing_top where no_po='" . $data->no_po . "'")->result();
		$payterm  = $this->db->query("select data2,name from list_help where group_by='top' and data2='" . $data->tipe . "'")->row();
		$data_Group			= $this->master_model->getArray('groups', array(), 'id', 'name');
		$data_list 			= $this->pembayaran_material_model->get_data_json_request_payment();
		$combo_coa_pph = $this->All_model->Getcomboparamcoa('pph_pembelian');
		$data = array(
			'title'			=> 'Entry Payment',
			'action'		=> 'index',
			'status'		=> 'view',
			'row_group'		=> $data_Group,
			'akses_menu'	=> $Arr_Akses,
			'payterm'		=> $payterm,
			'datacoa'		=> $datacoa,
			'data'			=> $data,
			'datapoh'		=> $datapoh,
			'datapod'		=> $datapod,
			'combo_coa_pph'	=> $combo_coa_pph,
			'data_payterm'	=> $data_payterm,
		);
		history('Entry Payment');
		$this->load->view('Pembayaran_material/form_payment', $data);
	}
	public function new_payment($id, $tipetrans)
	{
		$controller			= ucfirst(strtolower($this->uri->segment(1)));
		$Arr_Akses			= getAcccesmenu($controller);
		if ($Arr_Akses['read'] != '1') {
			$this->session->set_flashdata("alert_data", "<div class=\"alert alert-warning\" id=\"flash-message\">You Don't Have Right To Access This Page, Please Contact Your Administrator....</div>");
			redirect(site_url('dashboard'));
		}
		if ($tipetrans == "2") {
			$data = $this->db->query("select * from purchase_order_request_payment_nm where id='" . $id . "'")->row();
			$datacoa	= $this->All_model->GetCoaCombo('5', " a.no_perkiraan like '1101%'");
			$datapoh = $this->db->query("select * from tran_po_header where no_po='" . $data->no_po . "'")->row();
			if (!empty($datapoh)) {
				$datapod = $this->db->query("SELECT a.*,a.nm_barang as nm_material, b.nm_supplier FROM tran_po_detail a LEFT JOIN tran_po_header b ON a.no_po=b.no_po WHERE a.no_po='" . $data->no_po . "' AND a.deleted='N'")->result();
			}
		} else {
			$data = $this->db->query("select * from purchase_order_request_payment where id='" . $id . "'")->row();
			$datacoa	= $this->All_model->GetCoaCombo('5', " a.no_perkiraan like '1101%'");
			$datapoh = $this->db->query("select * from tran_material_po_header where no_po='" . $data->no_po . "'")->row();
			if (!empty($datapoh)) {
				$datapod = $this->db->query("SELECT a.*, b.nm_supplier FROM tran_material_po_detail a LEFT JOIN tran_material_po_header b ON a.no_po=b.no_po WHERE a.no_po='" . $data->no_po . "' AND a.deleted='N'")->result();
			}
		}
		$data_payterm 	= $this->db->query("select * from billing_top where no_po='" . $data->no_po . "'")->result();
		$payterm  = $this->db->query("select data2,name from list_help where group_by='top' and data2='" . $data->tipe . "'")->row();
		$data_Group			= $this->master_model->getArray('groups', array(), 'id', 'name');
		$data_list 			= $this->pembayaran_material_model->get_data_json_request_payment();
		$combo_coa_pph = $this->All_model->Getcomboparamcoa('pph_pembelian');
		$data = array(
			'title'			=> 'Entry Payment',
			'action'		=> 'index',
			'row_group'		=> $data_Group,
			'combo_coa_pph'	=> $combo_coa_pph,
			'akses_menu'	=> $Arr_Akses,
			'payterm'		=> $payterm,
			'datacoa'		=> $datacoa,
			'data'			=> $data,
			'datapoh'		=> $datapoh,
			'datapod'		=> $datapod,
			'tipetrans'		=> $tipetrans,
			'data_payterm'		=> $data_payterm,
		);
		history('Entry Payment');
		$this->load->view('Pembayaran_material/form_payment', $data);
	}

	public function save_payment_new()
	{
		$id_req = $this->input->post("id_req");
		$payment_date = $this->input->post("payment_date");
		$bank_coa = $this->input->post("bank_coa");
		$bank_nilai = $this->input->post("bank_nilai");
		$curs = $this->input->post("curs");
		$id_supplier = $this->input->post("id_supplier");
		$curs_header = $this->input->post("curs_header");

		$biaya_admin_forex = $this->input->post("biaya_admin_forex");
		$biaya_admin = $this->input->post("biaya_admin");
		$curs_admin = $this->input->post("curs_admin");

		$biaya_admin_forex2 = $this->input->post("biaya_admin_forex2");
		$biaya_admin2 = $this->input->post("biaya_admin2");
		$curs_admin2 = $this->input->post("curs_admin2");
		$bank_coa_admin = $this->input->post("bank_coa_admin");

		$nilai_bayar_bank = $this->input->post("nilai_bayar_bank");

		$data_session	= $this->session->userdata;
		$Username 		= $this->session->userdata['ORI_User']['username'];
		$dateTime		= date('Y-m-d H:i:s');
		$alokasi_dp = $this->input->post("alokasi_dp");
		$alokasi_hutang = $this->input->post("alokasi_hutang");
		$tipetrans = $this->input->post("tipetrans");
		$selisih_kurs1 = 0;
		$this->db->trans_begin();
		$jenis_jurnal = 'BUK20';
		if ($curs_header != 'IDR') $jenis_jurnal = 'BUK21';
		try {

			$no_payment = $this->All_model->GetAutoGenerate('format_payment');
			$nomor_jurnal = $jenis_jurnal . $no_payment . rand(100, 999);

			$dataheader =  array(
				'no_payment' => $no_payment,
				'id_supplier' => $id_supplier,
				'curs_header' => $curs_header,
				'payment_date' => $payment_date,
				'bank_coa' => $bank_coa,
				'nilai_bayar_bank' => $nilai_bayar_bank,
				'curs' => $curs,
				'bank_nilai' => $bank_nilai,
				'modul' => 'PO',
				'biaya_admin_forex' => $biaya_admin_forex,
				'biaya_admin' => $biaya_admin,
				'curs_admin' => $curs_admin,
				'biaya_admin_forex2' => $biaya_admin_forex2,
				'biaya_admin2' => $biaya_admin2,
				'curs_admin2' => $curs_admin2,
				'bank_coa_admin' => $bank_coa_admin,
				'status' => '1',
				'created_on' => date('Y-m-d H:i:s'),
				'created_by' => $Username
			);

			$this->All_model->dataSave('purchase_order_request_payment_header', $dataheader);
			$datajurnal1 = $this->db->query("select * from " . "acc_master_oto_jurnal_detail where kode_master_jurnal='" . $jenis_jurnal . "' and parameter_no in ('1','4','8') order by parameter_no")->result();
			$det_Jurnaltes1 = array();
			$total = 0;
			foreach ($datajurnal1 as $rec) {
				// CASH BANK
				if ($rec->parameter_no == "1") {
					$det_Jurnaltes1[] = array(
						'nomor' => $nomor_jurnal,
						'tanggal' => $payment_date,
						'tipe' => 'BUK',
						'no_perkiraan' => $bank_coa,
						'keterangan' => $rec->keterangan,
						'no_request' => $no_payment,
						'kredit' => ($bank_nilai),
						'debet' => 0,
						'nilai_valas_debet' => 0,
						'nilai_valas_kredit' => $nilai_bayar_bank,
						'no_reff' => $no_payment,
						'jenis_jurnal' => $jenis_jurnal,
						'nocust' => $id_supplier,
						'stspos' => '1'
					);
				}
				// ADMIN BANK EXPENSE
				if ($rec->parameter_no == "4") {
					$det_Jurnaltes1[] = array(
						'nomor' => $nomor_jurnal,
						'tanggal' => $payment_date,
						'tipe' => 'BUK',
						'no_perkiraan' => $rec->no_perkiraan,
						'keterangan' => $rec->keterangan,
						'no_request' => $no_payment,
						'kredit' => 0,
						'debet' => $biaya_admin,
						'nilai_valas_debet' => 0,
						'nilai_valas_kredit' => 0,
						'no_reff' => $no_payment,
						'jenis_jurnal' => $jenis_jurnal,
						'nocust' => $id_supplier,
						'stspos' => '1'
					);
					$det_Jurnaltes1[] = array(
						'nomor' => $nomor_jurnal,
						'tanggal' => $payment_date,
						'tipe' => 'BUK',
						'no_perkiraan' => $rec->no_perkiraan,
						'keterangan' => $rec->keterangan,
						'no_request' => $no_payment,
						'kredit' => 0,
						'debet' => $biaya_admin2,
						'nilai_valas_debet' => 0,
						'nilai_valas_kredit' => 0,
						'no_reff' => $no_payment,
						'jenis_jurnal' => $jenis_jurnal,
						'nocust' => $id_supplier,
						'stspos' => '1'
					);
				}
				// ADMIN BANK
				if ($rec->parameter_no == "8") {
					$det_Jurnaltes1[] = array(
						'nomor' => $nomor_jurnal,
						'tanggal' => $payment_date,
						'tipe' => 'BUK',
						'no_perkiraan' => $bank_coa,
						'keterangan' => $rec->keterangan,
						'no_request' => $no_payment,
						'kredit' => $biaya_admin,
						'debet' => 0,
						'nilai_valas_debet' => 0,
						'nilai_valas_kredit' => 0,
						'no_reff' => $no_payment,
						'jenis_jurnal' => $jenis_jurnal,
						'nocust' => $id_supplier,
						'stspos' => '1'
					);
					$det_Jurnaltes1[] = array(
						'nomor' => $nomor_jurnal,
						'tanggal' => $payment_date,
						'tipe' => 'BUK',
						'no_perkiraan' => $bank_coa,
						'keterangan' => $rec->keterangan,
						'no_request' => $no_payment,
						'kredit' => $biaya_admin2,
						'debet' => 0,
						'nilai_valas_debet' => 0,
						'nilai_valas_kredit' => 0,
						'no_reff' => $no_payment,
						'jenis_jurnal' => $jenis_jurnal,
						'nocust' => $id_supplier,
						'stspos' => '1'
					);
				}
			}
			$tanggal = $payment_date;
			$Bln	= substr($tanggal, 5, 2);
			$Thn	= substr($tanggal, 0, 4);
			$Nomor_JV = $this->Jurnal_model->get_no_buk('101', $tanggal);
			foreach ($id_req as $keys) {
				$this->All_model->DataUpdate('purchase_order_request_payment', array('status' => '2', 'payment_date' => $payment_date, 'no_payment' => $no_payment), array('id' => $keys));
				$data = $this->db->query("select * from purchase_order_request_payment where id='" . $keys . "'")->row();
				$selisih_kurs = 0;
				$nilai_terima_barang_idr = 0;
				$datapoheader = $this->db->query("select * from tran_material_po_header where no_po='" . $data->no_po . "'")->row();
				if ($datapoheader->terima_barang_idr != 0) {
					$kurs_hutang = $datapoheader->kurs_terima;
					$selisih_kurs = (($data->nilai_po_invoice * $curs) - $data->nilai_po_invoice * $datapoheader->kurs_terima);

					if ($selisih_kurs < 0) {
						$selisih_kurs1 = $selisih_kurs * (-1);
					} else {
						$selisih_kurs1 = $selisih_kurs;
					}
				} else {

					$kurs_hutang = $data->kurs_receive_invoice;

					$selisih_kurs = (($data->nilai_po_invoice * $curs) - $data->nilai_po_invoice * $data->kurs_receive_invoice);

					if ($selisih_kurs < 0) {
						$selisih_kurs1 = $selisih_kurs * (-1);
					} else {
						$selisih_kurs1 = $selisih_kurs;
					}
				}


				// update PO
				$nilai_dp_kurs = 0;
				$addsql = "";
				if ($data->tipe == 'TR-01') {
					$nilai_dp_kurs = ($data->nilai_po_invoice * $curs);
					$addsql = ", nilai_dp_kurs=" . $nilai_dp_kurs . "";
				}

				if ($data->tipe == 'TR-01') {
					$this->db->query("update tran_material_po_header set terima_barang_kurs=0, terima_barang_idr=0
				" . $addsql . ", total_bayar=(total_bayar+" . ($data->nilai_po_invoice) . "),
				total_bayar_rupiah=(total_bayar_rupiah+" . ($data->nilai_po_invoice * $curs) . "),
				bayar_kurs=(bayar_kurs+" . ($data->nilai_po_invoice) . "),
				bayar_idr=(bayar_idr+" . ($data->nilai_po_invoice * $curs) . ")
				" .
						($data->tipe == 'TR-01' ?
							",nilai_dp=(nilai_dp+" . $data->nilai_po_invoice . "), sisa_dp=(sisa_dp+" . $data->nilai_po_invoice . ")" :
							", nilai_dp=(nilai_dp-" . $data->potongan_dp . "), sisa_dp=(sisa_dp-" . $data->potongan_dp . ")") .
						" where no_po='" . $data->no_po . "'");
				}

				if ($data->tipe == 'TR-02') {
					$this->db->query("update tran_material_po_header set terima_barang_kurs=0, terima_barang_idr=0
				" . $addsql . ", total_bayar=(total_bayar+" . ($data->nilai_po_invoice) . "),
				total_bayar_rupiah=(total_bayar_rupiah+" . ($data->nilai_po_invoice * $curs) . "),
				bayar_kurs=(bayar_kurs+" . ($data->nilai_po_invoice) . "),
				bayar_idr=(bayar_idr+" . ($data->nilai_po_invoice * $curs) . "),
				sisa_hutang_kurs=(sisa_hutang_kurs-" . ($data->nilai_po_invoice) . "),
				sisa_hutang_idr=(sisa_hutang_idr-" . ($data->nilai_po_invoice * $curs) . ")				
				" .
						($data->tipe == 'TR-01' ?
							",nilai_dp=(nilai_dp+" . $data->nilai_po_invoice . "), sisa_dp=(sisa_dp+" . $data->nilai_po_invoice . ")" :
							", nilai_dp=(nilai_dp-" . $data->potongan_dp . "), sisa_dp=(sisa_dp-" . $data->potongan_dp . ")") .
						" where no_po='" . $data->no_po . "'");
				}

				$keterangan		= 'Pembayaran ' . $no_payment;
				$data_coa 	= $this->db->query("select * from " . "acc_master_oto_jurnal_detail where kode_master_jurnal='" . $jenis_jurnal . "' and parameter_no='3'")->row();
				$data_supplier 	= $this->db->query("select * from supplier where id_supplier='" . $data->id_supplier . "'")->row();
				$data_coa2 	= $this->db->query("select * from " . "acc_master_oto_jurnal_detail where kode_master_jurnal='" . $jenis_jurnal . "' and parameter_no='2'")->row();

				if ($data->curs_header == 'IDR') {
					$coahutang = '2101-01-01';
				} else {
					$coahutang = '2101-01-04';
				}

				if ($data->tipe == 'TR-01') {
					$datahutang = array(
						'tipe'       	 => 'BUK',
						'nomor'       	 => $Nomor_JV,
						'tanggal'        => $tanggal,
						'no_perkiraan'   => $coahutang,
						'keterangan'     => $keterangan,
						'no_reff'     	 => $data->no_po,
						'debet'      	 => (($data->nilai_po_invoice + $data->invoice_ppn) * $curs),
						'kredit'         => 0,
						'id_supplier'    => $data->id_supplier,
						'nama_supplier'  => $data_supplier->nm_supplier,
						'no_request'     => $no_payment,
						'debet_usd'		 => (($curs_header != 'IDR') ? ($data->nilai_po_invoice + $data->invoice_ppn) : 0),
						'kredit_usd'	=> 0,

					);
					$this->db->insert('tr_kartu_hutang', $datahutang);
				}


				if ($data->tipe == 'TR-02') {
					$datahutang = array(
						'tipe'       	 => 'BUK',
						'nomor'       	 => $Nomor_JV,
						'tanggal'        => $tanggal,
						'no_perkiraan'   => $coahutang,
						'keterangan'     => $keterangan,
						'no_reff'     	 => $data->no_po,
						'debet'      	 => (($data->nilai_po_invoice + $data->invoice_ppn) * $kurs_hutang),
						'kredit'         => 0,
						'id_supplier'    => $data->id_supplier,
						'nama_supplier'  => $data_supplier->nm_supplier,
						'no_request'     => $no_payment,
						'debet_usd'		 => (($curs_header != 'IDR') ? ($data->nilai_po_invoice + $data->invoice_ppn) : 0),
						'kredit_usd'	=> 0,

					);
					$this->db->insert('tr_kartu_hutang', $datahutang);
				}

				$datajurnal1 = $this->db->query("select * from " . "acc_master_oto_jurnal_detail where kode_master_jurnal='" . $jenis_jurnal . "' and parameter_no in ('2','3','5','6','7','9') order by parameter_no")->result();
				foreach ($datajurnal1 as $rec) {
					if ($data->modul == 'PO') {
						// UANG MUKA
						if ($rec->parameter_no == "2") {
							if ($data->tipe == 'TR-01') {
								$det_Jurnaltes1[] = array(
									'nomor' => $nomor_jurnal,
									'tanggal' => $payment_date,
									'tipe' => 'BUK',
									'no_perkiraan' => $coahutang,
									'keterangan' => $data->keterangan,
									'no_request' => $data->no_po,
									'kredit' => 0,
									'debet' => round(($data->nilai_po_invoice + $data->invoice_ppn) * $curs),
									'nilai_valas_debet' => ($data->nilai_po_invoice + $data->invoice_ppn),
									'nilai_valas_kredit' => 0,
									'no_reff' => $no_payment,
									'jenis_jurnal' => $jenis_jurnal,
									'nocust' => $data->id_supplier,
									'stspos' => '1'
								);
							} else {
								if ($data->potongan_dp > 0) {
									$det_Jurnaltes1[] = array(
										'nomor' => $nomor_jurnal,
										'tanggal' => $payment_date,
										'tipe' => 'BUK',
										'no_perkiraan' => $rec->no_perkiraan,
										'keterangan' => $data->keterangan,
										'no_request' => $data->no_po,
										'debet' => 0,
										'kredit' => 0,
										'nilai_valas_debet' => 0,
										'nilai_valas_kredit' => 0,
										'no_reff' => $no_payment,
										'jenis_jurnal' => $jenis_jurnal,
										'nocust' => $data->id_supplier,
										'stspos' => '1'
									);
								}
							}
						}
						// HUTANG
						if ($rec->parameter_no == "3") {
							if ($data->tipe == 'TR-02') {
								$det_Jurnaltes1[] = array(
									'nomor' => $nomor_jurnal,
									'tanggal' => $payment_date,
									'tipe' => 'BUK',
									'no_perkiraan' => $coahutang,
									'keterangan' => $data->keterangan,
									'no_request' => $data->no_po,
									'kredit' => 0,
									'debet' => round((($data->nilai_po_invoice + $data->invoice_ppn) * $kurs_hutang)),
									'nilai_valas_debet' => ($data->nilai_po_invoice + $data->invoice_ppn),
									'nilai_valas_kredit' => 0,
									'no_reff' => $no_payment,
									'jenis_jurnal' => $jenis_jurnal,
									'nocust' => $data->id_supplier,
									'stspos' => '1'
								);
							} else {
								$det_Jurnaltes1[] = array(
									'nomor' => $nomor_jurnal,
									'tanggal' => $payment_date,
									'tipe' => 'BUK',
									'no_perkiraan' => $coahutang,
									'keterangan' => $data->keterangan,
									'no_request' => $data->no_po,
									'kredit' => 0,
									'debet' => 0,
									'nilai_valas_debet' => 0,
									'nilai_valas_kredit' => 0,
									'no_reff' => $no_payment,
									'jenis_jurnal' => $jenis_jurnal,
									'nocust' => $data->id_supplier,
									'stspos' => '1'
								);
							}
						}
					}

					if ($data->modul == 'FORWARDER') {
						// HUTANG FORWARDER
						if ($rec->parameter_no == "5") {
							$det_Jurnaltes1[] = array(
								'nomor' => $nomor_jurnal,
								'tanggal' => $payment_date,
								'tipe' => 'BUK',
								'no_perkiraan' => $rec->no_perkiraan,
								'keterangan' => 'FORWARDER ',
								'no_request' => $data->no_po,
								'kredit' => 0,
								'debet' => round(($data->nilai_po_invoice + $data->invoice_ppn) * $curs),
								'nilai_valas_debet' => 0,
								'nilai_valas_kredit' => 0,
								'no_reff' => $no_payment,
								'jenis_jurnal' => $jenis_jurnal,
								'nocust' => $data->id_supplier,
								'stspos' => '1'
							);
						}
					}
					// PPN
					if ($rec->parameter_no == "6") {
						/*
					$det_Jurnaltes1[] = array(
						'nomor' => $nomor_jurnal, 'tanggal' => $payment_date, 'tipe' => 'BUK', 'no_perkiraan' => $rec->no_perkiraan, 'keterangan' => $data->keterangan, 'no_request' => $data->no_po, 'kredit' => 0, 'debet' => ($data->invoice_ppn*$curs), 'no_reff' => $no_payment, 'jenis_jurnal'=>$jenis_jurnal, 'nocust'=>$data->id_supplier
					);
*/
					}
					// PPH
					if ($rec->parameter_no == "7") {
						if ($data->nilai_pph_invoice <> 0) {
							$det_Jurnaltes1[] = array(
								'nomor' => $nomor_jurnal,
								'tanggal' => $payment_date,
								'tipe' => 'BUK',
								'no_perkiraan' => $data->coa_pph,
								'keterangan' => $data->keterangan,
								'no_request' => $data->no_po,
								'kredit' => round($data->nilai_pph_invoice * $curs),
								'debet' => 0,
								'nilai_valas_debet' => 0,
								'nilai_valas_kredit' => 0,
								'no_reff' => $no_payment,
								'jenis_jurnal' => $jenis_jurnal,
								'nocust' => $data->id_supplier,
								'stspos' => '1'
							);
						}
					}
					// SELISIH KURS
					if ($rec->parameter_no == "9") {
						$det_Jurnaltes1[] = array(
							'nomor' => $nomor_jurnal,
							'tanggal' => $payment_date,
							'tipe' => 'BUK',
							'no_perkiraan' => $rec->no_perkiraan,
							'keterangan' => $data->keterangan,
							'no_request' => $data->no_po,
							'kredit' => round($selisih_kurs < 0 ? ($selisih_kurs * -1) : 0),
							'debet' => round($selisih_kurs >= 0 ? $selisih_kurs : 0),
							'nilai_valas_debet' => 0,
							'nilai_valas_kredit' => 0,
							'no_reff' => $no_payment,
							'jenis_jurnal' => $jenis_jurnal,
							'nocust' => $data->id_supplier,
							'stspos' => '1'
						);
					}
				}
			}
			$this->db->insert_batch('jurnaltras', $det_Jurnaltes1);

			//auto jurnal

			foreach ($det_Jurnaltes1 as $vals) {
				$datadetail = array(
					'tipe'			=> 'BUK',
					'nomor'			=> $Nomor_JV,
					'tanggal'		=> $tanggal,
					'no_perkiraan'	=> $vals['no_perkiraan'],
					'keterangan'	=> $vals['keterangan'],
					'no_reff'		=> $vals['no_reff'],
					'debet'			=> $vals['debet'],
					'kredit'		=> $vals['kredit'],
					'nilai_valas_debet'			=> $vals['nilai_valas_debet'],
					'nilai_valas_kredit'		=> $vals['nilai_valas_kredit'],
				);
				$total = ($total + $vals['debet']);
				$this->db->insert('acc_jurnal', $datadetail);
			}

			$keterangan		= 'Pembayaran ' . $no_payment;
			$dataJVhead = array(
				'nomor' 	    	=> $Nomor_JV,
				'tgl'	         	=> $tanggal,
				'jml'	            => $total,
				'jenis_ap'	        => 'V',
				'bayar_kepada'		=> $data_supplier->nm_supplier,
				'kdcab'				=> '101',
				'jenis_reff' 		=> 'BUK',
				'no_reff' 			=> $no_payment,
				'note'				=> $keterangan,
				'user_id'			=> $Username,
				'ho_valid'			=> '',
			);

			$this->db->insert('acc_japh', $dataJVhead);
			$Qry_Update_Cabang_acc	 = "UPDATE " . "acc_pastibisa_tb_cabang SET nobuk=nobuk + 1 WHERE nocab='101'";
			$this->db->query($Qry_Update_Cabang_acc);


			//end auto jurnal

			$this->db->trans_complete();
			if ($this->db->trans_status()) {
				$this->db->trans_commit();
				$result         = TRUE;
				history('Save Payment');
			} else {
				$this->db->trans_rollback();
				$result = FALSE;
			}
		} catch (Exception $e) {
			$this->db->trans_rollback();
			$result = FALSE;
		}

		$param = array(
			'save' => $result
		);
		echo json_encode($param);
	}
	public function view_payment_new($id)
	{
		$list_id_payment = [];
		$get_id_payment = $this->db->select('a.id')->get_where('payment_approve a', ['a.id_payment' => $id])->result();
		foreach ($get_id_payment as $item_id_payment) {
			$list_id_payment[] = $item_id_payment->id;
		}
		$list_id_payment = implode(';', $list_id_payment);

		$id_payment = explode(';', $list_id_payment);

		$get_payment = $this->db
			->select('a.*')
			->from('payment_approve a')
			->where_in('a.id', $id_payment)
			->get()
			->result();
		$get_supplier = $this->db->get('master_supplier')->result();
		// $get_bank = $this->db->get_where('acc_master_coa', ['kode_bank <>' => '', 'kode_bank <>' => null])->result();
		
		$get_bank = $this->_list_bank_coa();

		$get_mata_uang = $this->db->get_where('mata_uang', ['deleted_by' => 0, 'activation' => 'active'])->result();

		$get_payment_header = $this->db
			->select('a.*')
			->from('payment_approve a')
			->where_in('a.id', $id_payment)
			->group_by('a.id_payment')
			->get()
			->row();

		$bank_charge = 0;
		$get_bank_charge = $this->db->get_where('tr_payment_paid a', ['a.id' => $id])->row();
		if (!empty($get_bank_charge)) {
			$bank_charge = $get_bank_charge->bank_charge;
		}

		$data = [
			'id_payment' => implode(',', $id_payment),
			'result_header' => $get_payment_header,
			'result_payment' => $get_payment,
			'list_supplier' => $get_supplier,
			'list_bank' => $get_bank,
			'list_mata_uang' => $get_mata_uang,
			'bank_charge' => $bank_charge,
			'list_pph' => $this->_list_pph(),
			'jurnal_html' => $this->_html_jurnal_payment($id),
			'sisa_map' => $this->_sisa_invoice($get_payment)
		];
		$this->template->set('results', $data);
		$this->template->render('view_payment_new');
	}
	/** Pembayaran parsial (15 Des 2026): posisi hutang invoice tipe po untuk bukti bayar. [no_doc => bal] */
	private function _sisa_invoice($rows)
	{
		$out = [];
		foreach ($rows as $r) {
			if ($r->tipe === 'po' && !isset($out[$r->no_doc])) {
				$this->load->model('purchase_order_payment/Purchase_order_payment_model', 'pop_model');
				$b = $this->pop_model->inv_bal($r->no_doc);
				if ($b) {
					$inv = $this->db->select('curr')->get_where('tr_invoice_po', ['id' => $r->no_doc])->row();
					$b['cur'] = $inv ? ($inv->curr ?: 'IDR') : 'IDR';
					$out[$r->no_doc] = $b;
				}
			}
		}
		return $out;
	}

	public function print_payment_new($id)
	{
		$controller	= "pembayaran_material/payment_list";
		$Arr_Akses	= getAcccesmenu($controller);
		if ($Arr_Akses['read'] != '1') {
			$this->session->set_flashdata("alert_data", "<div class=\"alert alert-warning\" id=\"flash-message\">You Don't Have Right To Access This Page, Please Contact Your Administrator....</div>");
			redirect(site_url('dashboard'));
		}
		$headers = $this->db->query("select * from purchase_order_request_payment_header where id='" . $id . "'")->row();
		$results = $this->pembayaran_material_model->get_data_json_request_payment("no_payment='" . $headers->no_payment . "'");
		$data_Group	= $this->master_model->getArray('groups', array(), 'id', 'name');
		$datacoa	= $this->All_model->GetCoaCombo();
		$data = array(
			'title'			=> 'Form Payment',
			'action'		=> 'index',
			'datacoa'		=> $datacoa,
			'row_group'		=> $data_Group,
			'akses_menu'	=> $Arr_Akses,
			'results'		=> $results,
			'headers'			=> $headers,
		);
		history('Form Payment');
		$this->load->view('Pembayaran_material/print_payment_new.php', $data);
	}
	public function view_payment_new_nonmaterial($id)
	{
		$controller	= "pembayaran_material/payment_list";
		$Arr_Akses	= getAcccesmenu($controller);
		if ($Arr_Akses['read'] != '1') {
			$this->session->set_flashdata("alert_data", "<div class=\"alert alert-warning\" id=\"flash-message\">You Don't Have Right To Access This Page, Please Contact Your Administrator....</div>");
			redirect(site_url('dashboard'));
		}
		$headers = $this->db->query("select * from purchase_order_request_payment_header where id='" . $id . "'")->row();
		$results = $this->pembayaran_material_model->get_data_json_request_payment_nm("no_payment='" . $headers->no_payment . "'");
		$data_Group	= $this->master_model->getArray('groups', array(), 'id', 'name');
		$datacoa	= $this->All_model->GetCoaCombo();
		$data = array(
			'title'			=> 'Form Payment',
			'action'		=> 'index',
			'datacoa'		=> $datacoa,
			'row_group'		=> $data_Group,
			'akses_menu'	=> $Arr_Akses,
			'results'		=> $results,
			'data'			=> $headers,
		);
		history('Form Payment');
		$this->load->view('Pembayaran_material/form_payment_new_nonmaterial.php', $data);
	}
	public function print_payment_new_nonmaterial($id)
	{
		$controller	= "pembayaran_material/payment_list";
		$Arr_Akses	= getAcccesmenu($controller);
		if ($Arr_Akses['read'] != '1') {
			$this->session->set_flashdata("alert_data", "<div class=\"alert alert-warning\" id=\"flash-message\">You Don't Have Right To Access This Page, Please Contact Your Administrator....</div>");
			redirect(site_url('dashboard'));
		}
		$headers = $this->db->query("select * from purchase_order_request_payment_header where id='" . $id . "'")->row();
		$results = $this->pembayaran_material_model->get_data_json_request_payment_nm("no_payment='" . $headers->no_payment . "'");
		$data_Group	= $this->master_model->getArray('groups', array(), 'id', 'name');
		$datacoa	= $this->All_model->GetCoaCombo();
		$data = array(
			'title'			=> 'Form Payment',
			'action'		=> 'index',
			'datacoa'		=> $datacoa,
			'row_group'		=> $data_Group,
			'akses_menu'	=> $Arr_Akses,
			'results'		=> $results,
			'headers'			=> $headers,
		);
		history('Form Payment');
		$this->load->view('Pembayaran_material/print_payment_new_nonmaterial.php', $data);
	}

	public function payment_save()
	{
		$id_req = $this->input->post("id_req");
		$payment_date = $this->input->post("payment_date");
		$bank_coa = $this->input->post("bank_coa");
		$bank_nilai = $this->input->post("bank_nilai");
		$curs = $this->input->post("curs");
		$no_request = $this->input->post("no_request");

		$biaya_admin_forex = $this->input->post("biaya_admin_forex");
		$biaya_admin = $this->input->post("biaya_admin");
		$curs_admin = $this->input->post("curs_admin");

		$biaya_admin_forex2 = $this->input->post("biaya_admin_forex2");
		$biaya_admin2 = $this->input->post("biaya_admin2");
		$curs_admin2 = $this->input->post("curs_admin2");

		$nilai_bayar_bank = $this->input->post("nilai_bayar_bank");

		$data_session	= $this->session->userdata;
		$Username 		= $this->session->userdata['ORI_User']['username'];
		$dateTime		= date('Y-m-d H:i:s');
		$alokasi_dp = $this->input->post("alokasi_dp");
		$alokasi_hutang = $this->input->post("alokasi_hutang");

		$tipetrans = $this->input->post("tipetrans");
		$this->db->trans_begin();
		$dataheader =  array(
			'payment_date' => $payment_date,
			'bank_coa' => $bank_coa,
			'bank_nilai' => $bank_nilai,
			'biaya_admin_forex' => $biaya_admin_forex,
			'biaya_admin' => $biaya_admin,
			'curs_admin' => $curs_admin,

			'curs' => $curs,
			'nilai_bayar_bank' => $nilai_bayar_bank,
			//			'alokasi_dp' => $alokasi_dp,
			//			'alokasi_hutang' => $alokasi_hutang,
			'biaya_admin_forex2' => $biaya_admin_forex2,
			'biaya_admin2' => $biaya_admin2,
			'curs_admin2' => $curs_admin2,
			'status' => '2',
			'modified_on' => date('Y-m-d H:i:s'),
			'modified_by' => $Username
		);
		$jenis_jurnal = 'BUK20';
		$nomor_jurnal = $jenis_jurnal . $no_request . rand(100, 999);

		// update request
		if ($tipetrans == "2") {
			//non material

			$this->All_model->DataUpdate('purchase_order_request_payment_nm', $dataheader, array('id' => $id_req));
			$data = $this->db->query("select * from purchase_order_request_payment_nm where id='" . $id_req . "'")->row();
			$selisih_kurs = 0;
			$nilai_terima_barang_kurs = 0;
			if ($data->modul == 'PO') {
				$datapoheader = $this->db->query("select * from tran_po_header where no_po='" . $data->no_po . "'")->row();
				if ($datapoheader->nilai_terima_barang_kurs != 0) {
					$selisih_kurs = ((($data->nilai_po_invoice - $data->potongan_dp) * $data->curs) - $datapoheader->nilai_terima_barang_kurs);
					$nilai_terima_barang_kurs = $datapoheader->nilai_terima_barang_kurs;
				}
				// update PO
				$nilai_dp_kurs = 0;
				if ($data->tipe == 'TR-01') {
					$nilai_dp_kurs = ($data->nilai_po_invoice * $data->curs);
				}
				$this->db->query("update tran_po_header set nilai_dp_kurs=" . $nilai_dp_kurs . ",nilai_terima_barang_kurs=0, total_bayar=(total_bayar+" . ($data->nilai_po_invoice) . "),
				total_bayar_rupiah=(total_bayar_rupiah+" . ($data->nilai_po_invoice * $data->curs) . ")
				" . ($data->tipe == 'TR-01' ? ",nilai_dp=(nilai_dp+" . $data->nilai_po_invoice . "), sisa_dp=(sisa_dp+" . $data->nilai_po_invoice . ")" : ", nilai_dp=(nilai_dp-" . $data->potongan_dp . "), sisa_dp=(sisa_dp-" . $data->potongan_dp . ")") . " where no_po='" . $data->no_po . "'");
			}
			$datajurnal1 = $this->db->query("select * from " . "acc_master_oto_jurnal_detail where kode_master_jurnal='" . $jenis_jurnal . "' order by parameter_no")->result();
			$det_Jurnaltes1 = array();
			foreach ($datajurnal1 as $rec) {
				if ($rec->parameter_no == "1") {
					$det_Jurnaltes1[] = array(
						'nomor' => $nomor_jurnal,
						'tanggal' => $payment_date,
						'tipe' => 'BUK',
						'no_perkiraan' => $bank_coa,
						'keterangan' => $no_request . '. ' . $data->keterangan,
						'no_request' => $data->no_po,
						'kredit' => ($bank_nilai),
						'debet' => 0,
						'no_reff' => $no_request,
						'jenis_jurnal' => $jenis_jurnal,
						'nocust' => $data->id_supplier,
						'stspos' => '1'
					);
				}
				if ($data->modul == 'PO') {
					if ($rec->parameter_no == "2") {
						if ($data->tipe == 'TR-01') {
							$det_Jurnaltes1[] = array(
								'nomor' => $nomor_jurnal,
								'tanggal' => $payment_date,
								'tipe' => 'BUK',
								'no_perkiraan' => $rec->no_perkiraan,
								'keterangan' => $no_request . '. ' . $data->keterangan,
								'no_request' => $data->no_po,
								'kredit' => 0,
								'debet' => ($data->nilai_po_invoice * $data->curs),
								'no_reff' => $no_request,
								'jenis_jurnal' => $jenis_jurnal,
								'nocust' => $data->id_supplier,
								'stspos' => '1'
							);
						} else {
							if ($data->potongan_dp > 0) {
								$det_Jurnaltes1[] = array(
									'nomor' => $nomor_jurnal,
									'tanggal' => $payment_date,
									'tipe' => 'BUK',
									'no_perkiraan' => $rec->no_perkiraan,
									'keterangan' => $no_request . '. ' . $data->keterangan,
									'no_request' => $data->no_po,
									'debet' => 0,
									'kredit' => 0,
									'no_reff' => $no_request,
									'jenis_jurnal' => $jenis_jurnal,
									'nocust' => $data->id_supplier,
									'stspos' => '1'
								);
							}
						}
					}
					if ($rec->parameter_no == "3") {
						if ($data->tipe == 'TR-02') {
							if ($nilai_terima_barang_kurs == 0) $nilai_terima_barang_kurs = (($data->nilai_po_invoice + $data->invoice_ppn) * $data->curs);
							$det_Jurnaltes1[] = array(
								'nomor' => $nomor_jurnal,
								'tanggal' => $payment_date,
								'tipe' => 'BUK',
								'no_perkiraan' => $rec->no_perkiraan,
								'keterangan' => $no_request . '. ' . $data->keterangan,
								'no_request' => $data->no_po,
								'kredit' => 0,
								'debet' => ($nilai_terima_barang_kurs),
								'no_reff' => $no_request,
								'jenis_jurnal' => $jenis_jurnal,
								'nocust' => $data->id_supplier,
								'stspos' => '1'
							);
						} else {
							$det_Jurnaltes1[] = array(
								'nomor' => $nomor_jurnal,
								'tanggal' => $payment_date,
								'tipe' => 'BUK',
								'no_perkiraan' => $rec->no_perkiraan,
								'keterangan' => $no_request . '. ' . $data->keterangan,
								'no_request' => $data->no_po,
								'kredit' => 0,
								'debet' => 0,
								'no_reff' => $no_request,
								'jenis_jurnal' => $jenis_jurnal,
								'nocust' => $data->id_supplier,
								'stspos' => '1'
							);
						}
					}
				}
				if ($rec->parameter_no == "4") {
					$det_Jurnaltes1[] = array(
						'nomor' => $nomor_jurnal,
						'tanggal' => $payment_date,
						'tipe' => 'BUK',
						'no_perkiraan' => $rec->no_perkiraan,
						'keterangan' => $no_request . '. ' . $data->keterangan,
						'no_request' => $data->no_po,
						'kredit' => 0,
						'debet' => $biaya_admin,
						'no_reff' => $no_request,
						'jenis_jurnal' => $jenis_jurnal,
						'nocust' => $data->id_supplier,
						'stspos' => '1'
					);
					$det_Jurnaltes1[] = array(
						'nomor' => $nomor_jurnal,
						'tanggal' => $payment_date,
						'tipe' => 'BUK',
						'no_perkiraan' => $rec->no_perkiraan,
						'keterangan' => $no_request . '. ' . $data->keterangan,
						'no_request' => $data->no_po,
						'kredit' => 0,
						'debet' => $biaya_admin2,
						'no_reff' => $no_request,
						'jenis_jurnal' => $jenis_jurnal,
						'nocust' => $data->id_supplier,
						'stspos' => '1'
					);
				}
				if ($data->modul == 'FORWARDER') {
					if ($rec->parameter_no == "5") {
						$det_Jurnaltes1[] = array(
							'nomor' => $nomor_jurnal,
							'tanggal' => $payment_date,
							'tipe' => 'BUK',
							'no_perkiraan' => $rec->no_perkiraan,
							'keterangan' => $no_request . '. ' . 'FORWARDER ',
							'no_request' => $data->no_po,
							'kredit' => 0,
							'debet' => ($bank_nilai),
							'no_reff' => $no_request,
							'jenis_jurnal' => $jenis_jurnal,
							'nocust' => $data->id_supplier,
							'stspos' => '1'
						);
					}
				}
				if ($rec->parameter_no == "6") {
					$det_Jurnaltes1[] = array(
						'nomor' => $nomor_jurnal,
						'tanggal' => $payment_date,
						'tipe' => 'BUK',
						'no_perkiraan' => $rec->no_perkiraan,
						'keterangan' => $no_request . '. ' . $data->keterangan,
						'no_request' => $data->no_po,
						'kredit' => 0,
						'debet' => ($data->invoice_ppn * $data->curs),
						'no_reff' => $no_request,
						'jenis_jurnal' => $jenis_jurnal,
						'nocust' => $data->id_supplier,
						'stspos' => '1'
					);
				}
				if ($rec->parameter_no == "7") {
					//pph
					/* revisi
					$det_Jurnaltes1[] = array(
						'nomor' => $nomor_jurnal, 'tanggal' => $payment_date, 'tipe' => 'BUK', 'no_perkiraan' => $rec->no_perkiraan, 'keterangan' => $no_request.'. '.$data->keterangan, 'no_request' => $data->no_po, 'kredit' => ($data->nilai_pph_invoice*$data->curs), 'debet' => 0, 'no_reff' => $no_request, 'jenis_jurnal'=>$jenis_jurnal, 'nocust'=>$data->id_supplier
					);
*/
					if ($data->nilai_pph_invoice <> 0) {
						$det_Jurnaltes1[] = array(
							'nomor' => $nomor_jurnal,
							'tanggal' => $payment_date,
							'tipe' => 'BUK',
							'no_perkiraan' => $data->coa_pph,
							'keterangan' => $no_request . '. ' . $data->keterangan,
							'no_request' => $data->no_po,
							'kredit' => ($data->nilai_pph_invoice * $data->curs),
							'debet' => 0,
							'no_reff' => $no_request,
							'jenis_jurnal' => $jenis_jurnal,
							'nocust' => $data->id_supplier,
							'stspos' => '1'
						);
					}
				}

				if ($rec->parameter_no == "8") {
					$det_Jurnaltes1[] = array(
						'nomor' => $nomor_jurnal,
						'tanggal' => $payment_date,
						'tipe' => 'BUK',
						'no_perkiraan' => $bank_coa,
						'keterangan' => $no_request . '. ' . $data->keterangan,
						'no_request' => $data->no_po,
						'kredit' => $data->biaya_admin,
						'debet' => 0,
						'no_reff' => $no_request,
						'jenis_jurnal' => $jenis_jurnal,
						'nocust' => $data->id_supplier,
						'stspos' => '1'
					);
					$det_Jurnaltes1[] = array(
						'nomor' => $nomor_jurnal,
						'tanggal' => $payment_date,
						'tipe' => 'BUK',
						'no_perkiraan' => $bank_coa,
						'keterangan' => $no_request . '. ' . $data->keterangan,
						'no_request' => $data->no_po,
						'kredit' => $data->biaya_admin2,
						'debet' => 0,
						'no_reff' => $no_request,
						'jenis_jurnal' => $jenis_jurnal,
						'nocust' => $data->id_supplier,
						'stspos' => '1'
					);
				}
				if ($rec->parameter_no == "9") {
					$det_Jurnaltes1[] = array(
						'nomor' => $nomor_jurnal,
						'tanggal' => $payment_date,
						'tipe' => 'BUK',
						'no_perkiraan' => $rec->no_perkiraan,
						'keterangan' => $no_request . '. ' . $data->keterangan,
						'no_request' => $data->no_po,
						'kredit' => ($selisih_kurs < 0 ? ($selisih_kurs * -1) : 0),
						'debet' => ($selisih_kurs >= 0 ? $selisih_kurs : 0),
						'no_reff' => $no_request,
						'jenis_jurnal' => $jenis_jurnal,
						'nocust' => $data->id_supplier,
						'stspos' => '1'
					);
				}
			}
			$this->db->insert_batch('jurnaltras', $det_Jurnaltes1);
		} else {

			$this->All_model->DataUpdate('purchase_order_request_payment', $dataheader, array('id' => $id_req));
			$data = $this->db->query("select * from purchase_order_request_payment where id='" . $id_req . "'")->row();
			$selisih_kurs = 0;
			$nilai_terima_barang_idr = 0;
			if ($data->modul == 'PO') {
				$datapoheader = $this->db->query("select * from tran_material_po_header where no_po='" . $data->no_po . "'")->row();
				if ($datapoheader->total_terima_barang_idr != 0) {
					if ($data->curs <> 1) {
						$kursterimabarang = ($datapoheader->total_terima_barang_idr / $datapoheader->nilai_terima_barang_kurs);
						$nilai_terima_barang_idr = ($data->nilai_po_invoice * $kursterimabarang);
						$selisih_kurs = ((($data->nilai_po_invoice - $data->potongan_dp) * $data->curs) - $nilai_terima_barang_idr);
					} else {
						$nilai_terima_barang_idr = (($data->nilai_po_invoice - $data->potongan_dp) * $data->curs);
					}
				}
				// update PO
				$nilai_dp_kurs = 0;
				$addsql = "";
				if ($data->tipe == 'TR-01') {
					$nilai_dp_kurs = ($data->nilai_po_invoice * $data->curs);
				} else {					//$addsql=",nilai_terima_barang_kurs=(nilai_terima_barang_kurs-".$data->nilai_po_invoice."),total_terima_barang_idr=(total_terima_barang_idr-".(($data->nilai_po_invoice-$data->potongan_dp)*$data->curs).")";
				}
				$this->db->query("update tran_material_po_header set nilai_dp_kurs=" . $nilai_dp_kurs . "
				" . $addsql . ", total_bayar=(total_bayar+" . ($data->nilai_po_invoice) . "),
				total_bayar_rupiah=(total_bayar_rupiah+" . ($data->nilai_po_invoice * $data->curs) . ")
				" . ($data->tipe == 'TR-01' ? ",nilai_dp=(nilai_dp+" . $data->nilai_po_invoice . "), sisa_dp=(sisa_dp+" . $data->nilai_po_invoice . ")" : ", nilai_dp=(nilai_dp-" . $data->potongan_dp . "), sisa_dp=(sisa_dp-" . $data->potongan_dp . ")") . " where no_po='" . $data->no_po . "'");
			}
			$datajurnal1 = $this->db->query("select * from " . "acc_master_oto_jurnal_detail where kode_master_jurnal='" . $jenis_jurnal . "' order by parameter_no")->result();
			$det_Jurnaltes1 = array();
			foreach ($datajurnal1 as $rec) {
				if ($rec->parameter_no == "1") {
					$det_Jurnaltes1[] = array(
						'nomor' => $nomor_jurnal,
						'tanggal' => $payment_date,
						'tipe' => 'BUK',
						'no_perkiraan' => $bank_coa,
						'keterangan' => $no_request . '. ' . $data->keterangan,
						'no_request' => $data->no_po,
						'kredit' => ($bank_nilai),
						'debet' => 0,
						'no_reff' => $no_request,
						'jenis_jurnal' => $jenis_jurnal,
						'nocust' => $data->id_supplier,
						'stspos' => '1'
					);
				}
				if ($data->modul == 'PO') {
					if ($rec->parameter_no == "2") {
						if ($data->tipe == 'TR-01') {
							$det_Jurnaltes1[] = array(
								'nomor' => $nomor_jurnal,
								'tanggal' => $payment_date,
								'tipe' => 'BUK',
								'no_perkiraan' => $rec->no_perkiraan,
								'keterangan' => $no_request . '. ' . $data->keterangan,
								'no_request' => $data->no_po,
								'kredit' => 0,
								'debet' => ($data->nilai_po_invoice * $data->curs),
								'no_reff' => $no_request,
								'jenis_jurnal' => $jenis_jurnal,
								'nocust' => $data->id_supplier,
								'stspos' => '1'
							);
						} else {
							if ($data->potongan_dp > 0) {
								$det_Jurnaltes1[] = array(
									'nomor' => $nomor_jurnal,
									'tanggal' => $payment_date,
									'tipe' => 'BUK',
									'no_perkiraan' => $rec->no_perkiraan,
									'keterangan' => $no_request . '. ' . $data->keterangan,
									'no_request' => $data->no_po,
									'debet' => 0,
									'kredit' => 0,
									'no_reff' => $no_request,
									'jenis_jurnal' => $jenis_jurnal,
									'nocust' => $data->id_supplier,
									'stspos' => '1'
								);
							}
						}
					}
					if ($rec->parameter_no == "3") {
						if ($data->tipe == 'TR-02') {
							if ($nilai_terima_barang_idr == 0) $nilai_terima_barang_idr = (($data->nilai_po_invoice + $data->invoice_ppn) * $data->curs);
							$det_Jurnaltes1[] = array(
								'nomor' => $nomor_jurnal,
								'tanggal' => $payment_date,
								'tipe' => 'BUK',
								'no_perkiraan' => $rec->no_perkiraan,
								'keterangan' => $no_request . '. ' . $data->keterangan,
								'no_request' => $data->no_po,
								'kredit' => 0,
								'debet' => ($nilai_terima_barang_idr),
								'no_reff' => $no_request,
								'jenis_jurnal' => $jenis_jurnal,
								'nocust' => $data->id_supplier,
								'stspos' => '1'
							);
						} else {
							$det_Jurnaltes1[] = array(
								'nomor' => $nomor_jurnal,
								'tanggal' => $payment_date,
								'tipe' => 'BUK',
								'no_perkiraan' => $rec->no_perkiraan,
								'keterangan' => $no_request . '. ' . $data->keterangan,
								'no_request' => $data->no_po,
								'kredit' => 0,
								'debet' => 0,
								'no_reff' => $no_request,
								'jenis_jurnal' => $jenis_jurnal,
								'nocust' => $data->id_supplier,
								'stspos' => '1'
							);
						}
					}
				}
				if ($rec->parameter_no == "4") {
					$det_Jurnaltes1[] = array(
						'nomor' => $nomor_jurnal,
						'tanggal' => $payment_date,
						'tipe' => 'BUK',
						'no_perkiraan' => $rec->no_perkiraan,
						'keterangan' => $no_request . '. ' . $data->keterangan,
						'no_request' => $data->no_po,
						'kredit' => 0,
						'debet' => $biaya_admin,
						'no_reff' => $no_request,
						'jenis_jurnal' => $jenis_jurnal,
						'nocust' => $data->id_supplier,
						'stspos' => '1'
					);
					$det_Jurnaltes1[] = array(
						'nomor' => $nomor_jurnal,
						'tanggal' => $payment_date,
						'tipe' => 'BUK',
						'no_perkiraan' => $rec->no_perkiraan,
						'keterangan' => $no_request . '. ' . $data->keterangan,
						'no_request' => $data->no_po,
						'kredit' => 0,
						'debet' => $biaya_admin2,
						'no_reff' => $no_request,
						'jenis_jurnal' => $jenis_jurnal,
						'nocust' => $data->id_supplier,
						'stspos' => '1'
					);
				}
				if ($data->modul == 'FORWARDER') {
					if ($rec->parameter_no == "5") {
						$det_Jurnaltes1[] = array(
							'nomor' => $nomor_jurnal,
							'tanggal' => $payment_date,
							'tipe' => 'BUK',
							'no_perkiraan' => $rec->no_perkiraan,
							'keterangan' => $no_request . '. ' . 'FORWARDER ',
							'no_request' => $data->no_po,
							'kredit' => 0,
							'debet' => ($bank_nilai),
							'no_reff' => $no_request,
							'jenis_jurnal' => $jenis_jurnal,
							'nocust' => $data->id_supplier,
							'stspos' => '1'
						);
					}
				}
				if ($rec->parameter_no == "6") {
					$det_Jurnaltes1[] = array(
						'nomor' => $nomor_jurnal,
						'tanggal' => $payment_date,
						'tipe' => 'BUK',
						'no_perkiraan' => $rec->no_perkiraan,
						'keterangan' => $no_request . '. ' . $data->keterangan,
						'no_request' => $data->no_po,
						'kredit' => 0,
						'debet' => ($data->invoice_ppn * $data->curs),
						'no_reff' => $no_request,
						'jenis_jurnal' => $jenis_jurnal,
						'nocust' => $data->id_supplier,
						'stspos' => '1'
					);
				}
				if ($rec->parameter_no == "7") {
					//pph
					if ($data->nilai_pph_invoice <> 0) {
						$det_Jurnaltes1[] = array(
							'nomor' => $nomor_jurnal,
							'tanggal' => $payment_date,
							'tipe' => 'BUK',
							'no_perkiraan' => $data->coa_pph,
							'keterangan' => $no_request . '. ' . $data->keterangan,
							'no_request' => $data->no_po,
							'kredit' => ($data->nilai_pph_invoice * $data->curs),
							'debet' => 0,
							'no_reff' => $no_request,
							'jenis_jurnal' => $jenis_jurnal,
							'nocust' => $data->id_supplier,
							'stspos' => '1'
						);
					}

					/* revisi
					$det_Jurnaltes1[] = array(
						'nomor' => $nomor_jurnal, 'tanggal' => $payment_date, 'tipe' => 'BUK', 'no_perkiraan' => $rec->no_perkiraan, 'keterangan' => $no_request.'. '.$data->keterangan, 'no_request' => $data->no_po, 'kredit' => ($data->nilai_pph_invoice*$data->curs), 'debet' => 0, 'no_reff' => $no_request, 'jenis_jurnal'=>$jenis_jurnal, 'nocust'=>$data->id_supplier, 'stspos' => '1'
					);
*/
				}
				if ($rec->parameter_no == "8") {
					$det_Jurnaltes1[] = array(
						'nomor' => $nomor_jurnal,
						'tanggal' => $payment_date,
						'tipe' => 'BUK',
						'no_perkiraan' => $bank_coa,
						'keterangan' => $no_request . '. ' . $data->keterangan,
						'no_request' => $data->no_po,
						'kredit' => $data->biaya_admin,
						'debet' => 0,
						'no_reff' => $no_request,
						'jenis_jurnal' => $jenis_jurnal,
						'nocust' => $data->id_supplier,
						'stspos' => '1'
					);
					$det_Jurnaltes1[] = array(
						'nomor' => $nomor_jurnal,
						'tanggal' => $payment_date,
						'tipe' => 'BUK',
						'no_perkiraan' => $bank_coa,
						'keterangan' => $no_request . '. ' . $data->keterangan,
						'no_request' => $data->no_po,
						'kredit' => $data->biaya_admin2,
						'debet' => 0,
						'no_reff' => $no_request,
						'jenis_jurnal' => $jenis_jurnal,
						'nocust' => $data->id_supplier,
						'stspos' => '1'
					);
				}
				if ($rec->parameter_no == "9") {
					$det_Jurnaltes1[] = array(
						'nomor' => $nomor_jurnal,
						'tanggal' => $payment_date,
						'tipe' => 'BUK',
						'no_perkiraan' => $rec->no_perkiraan,
						'keterangan' => $no_request . '. ' . $data->keterangan,
						'no_request' => $data->no_po,
						'kredit' => ($selisih_kurs < 0 ? ($selisih_kurs * -1) : 0),
						'debet' => ($selisih_kurs >= 0 ? $selisih_kurs : 0),
						'no_reff' => $no_request,
						'jenis_jurnal' => $jenis_jurnal,
						'nocust' => $data->id_supplier,
						'stspos' => '1'
					);
				}
			}
			$this->db->insert_batch('jurnaltras', $det_Jurnaltes1);
			//auto jurnal
			$tanggal = $payment_date;
			$Bln	= substr($tanggal, 5, 2);
			$Thn	= substr($tanggal, 0, 4);
			$Nomor_JV = $this->Jurnal_model->get_no_buk('101', $tanggal);
			$total = 0;
			foreach ($det_Jurnaltes1 as $vals) {
				$datadetail = array(
					'tipe'			=> 'BUK',
					'nomor'			=> $Nomor_JV,
					'tanggal'		=> $tanggal,
					'no_perkiraan'	=> $vals['no_perkiraan'],
					'keterangan'	=> $vals['keterangan'],
					'no_reff'		=> $vals['no_reff'],
					'debet'			=> $vals['debet'],
					'kredit'		=> $vals['kredit'],
				);
				$total = ($total + $vals['debet']);
				$this->db->insert('acc_jurnal', $datadetail);
			}

			$keterangan		= 'Pembayaran ' . $no_reff;
			$data_supplier 	= $this->db->query("select * from supplier where id_supplier='" . $data->id_supplier . "'")->row();
			$dataJVhead = array(
				'nomor' 	    	=> $Nomor_JV,
				'tgl'	         	=> $tanggal,
				'jml'	            => $total,
				'jenis_ap'	        => 'V',
				'bayar_kepada'		=> $data_supplier->nm_supplier,
				'kdcab'				=> '101',
				'jenis_reff' 		=> 'BUK',
				'no_reff' 			=> $no_reff,
				'note'				=> $keterangan,
				'user_id'			=> $Username,
				'ho_valid'			=> '',
			);

			$this->db->insert('acc_japh', $dataJVhead);
			$Qry_Update_Cabang_acc	 = "UPDATE " . "acc_pastibisa_tb_cabang SET nobuk=nobuk + 1 WHERE nocab='101'";
			$this->db->query($Qry_Update_Cabang_acc);

			$data_coa 	= $this->db->query("select * from " . "acc_master_oto_jurnal_detail where kode_master_jurnal='" . $jenis_jurnal . "' and parameter_no='3'")->row();
			$datahutang = array(
				'tipe'       	 => 'BUK',
				'nomor'       	 => $Nomor_JV,
				'tanggal'        => $tanggal,
				'no_perkiraan'   => $data_coa->no_perkiraan,
				'keterangan'     => $keterangan,
				'no_reff'     	 => $data->no_po,
				'debet'      	 => $this->input->post("request_payment"),
				'kredit'         => 0,
				'id_supplier'    => $data->id_supplier,
				'nama_supplier'  => $data_supplier->nm_supplier,
				'no_request'     => $no_request,
			);
			$this->db->insert('tr_kartu_hutang', $datahutang);

			//end auto jurnal

		}

		$this->db->trans_complete();
		if ($this->db->trans_status()) {
			$this->db->trans_commit();
			$result         = TRUE;
		} else {
			$this->db->trans_rollback();
			$result = FALSE;
			history('Save Payment');
		}
		$param = array(
			'save' => $result
		);
		echo json_encode($param);
	}
	//==================================================================================================================
	//================================================== PAYMENT JURNAL ================================================
	//==================================================================================================================
	public function payment_jurnal()
	{

		$controller			= ucfirst(strtolower($this->uri->segment(1)) . '/' . strtolower($this->uri->segment(2)));
		$Arr_Akses			= getAcccesmenu($controller);
		if ($Arr_Akses['read'] != '1') {
			$this->session->set_flashdata("alert_data", "<div class=\"alert alert-warning\" id=\"flash-message\">You Don't Have Right To Access This Page, Please Contact Your Administrator....</div>");
			redirect(site_url('dashboard'));
		}
		$this->data_status 	= array('0' => 'Baru', '1' => 'Posting');
		$results 			= $this->pembayaran_material_model->get_data_json_jurnal(" (jenis_jurnal='BUK20') ");
		$data_Group			= $this->master_model->getArray('groups', array(), 'id', 'name');
		//        $data_list 			= $this->pembayaran_material_model->get_data_json_request_payment();
		$data = array(
			'title'			=> 'Payment List Jurnal',
			'action'		=> 'index',
			'row_group'		=> $data_Group,
			'akses_menu'	=> $Arr_Akses,
			'data_status'	=> $this->data_status,
			'results'		=> $results,
		);
		history('List Payment Jurnal');
		$this->load->view('Pembayaran_material/index_jurnal', $data);
	}
	public function ros_jurnal()
	{
		$data = $this->pembayaran_material_model->get_data_json_jurnal(" (jenis_jurnal='JV033' or jenis_jurnal='JV032') ");
		$this->template->set('results', $data);
		$this->data_status = array('0' => 'Baru', '1' => 'Posting');
		$ENABLE_ADD     = has_permission('ROS_Jurnal.Add');
		$ENABLE_MANAGE  = has_permission('ROS_Jurnal.Manage');
		$ENABLE_VIEW    = has_permission('ROS_Jurnal.View');
		$ENABLE_DELETE  = has_permission('ROS_Jurnal.Delete');
		$this->template->set('ENABLE_ADD', $ENABLE_ADD);
		$this->template->set('ENABLE_MANAGE', $ENABLE_MANAGE);
		$this->template->set('ENABLE_VIEW', $ENABLE_VIEW);
		$this->template->set('ENABLE_DELETE', $ENABLE_DELETE);
		$this->template->set('data_status', $this->data_status);
		$this->template->title('ROS Jurnal');
		$this->template->render('index_jurnal');
	}
	public function closing_po_jurnal()
	{
		$data = $this->pembayaran_material_model->get_data_json_jurnal(" (jenis_jurnal='JV034') ");
		$this->template->set('results', $data);
		$this->data_status = array('0' => 'Baru', '1' => 'Posting');
		$ENABLE_ADD     = has_permission('Closing_PO_Jurnal.Add');
		$ENABLE_MANAGE  = has_permission('Closing_PO_Jurnal.Manage');
		$ENABLE_VIEW    = has_permission('Closing_PO_Jurnal.View');
		$ENABLE_DELETE  = has_permission('Closing_PO_Jurnal.Delete');
		$this->template->set('ENABLE_ADD', $ENABLE_ADD);
		$this->template->set('ENABLE_MANAGE', $ENABLE_MANAGE);
		$this->template->set('ENABLE_VIEW', $ENABLE_VIEW);
		$this->template->set('ENABLE_DELETE', $ENABLE_DELETE);
		$this->template->set('data_status', $this->data_status);
		$this->template->title('ROS Jurnal');
		$this->template->render('index_jurnal');
	}
	public function view_jurnal($id)
	{
		$controller			= ucfirst(strtolower($this->uri->segment(1)));
		$Arr_Akses			= getAcccesmenu($controller);
		if ($Arr_Akses['read'] != '1') {
			$this->session->set_flashdata("alert_data", "<div class=\"alert alert-warning\" id=\"flash-message\">You Don't Have Right To Access This Page, Please Contact Your Administrator....</div>");
			redirect(site_url('dashboard'));
		}

		$data = $this->db->query("select * from jurnaltras where nomor='" . $id . "' order by kredit,debet,no_perkiraan")->result();
		$datacoa	= $this->All_model->GetCoaCombo();
		$datapayterm  = $this->db->query("select data2,name from list_help where group_by='top' order by urut")->result();
		$payterm = array();
		foreach ($datapayterm as $key => $val) {
			$payterm[$val->data2] = $val->name;
		}
		$data_Group			= $this->master_model->getArray('groups', array(), 'id', 'name');
		$data_list 			= $this->pembayaran_material_model->get_data_json_request_payment();
		$data = array(
			'title'			=> 'View Jurnal',
			'action'		=> 'index',
			'row_group'		=> $data_Group,
			'akses_menu'	=> $Arr_Akses,
			'payterm'		=> $payterm,
			'datacoa'		=> $datacoa,
			'data'			=> $data,
			'status'		=> "view",
		);
		history('View Jurnal');
		$this->load->view('Pembayaran_material/form_jurnal', $data);
	}
	public function edit_jurnal($id)
	{

		$controller			= ucfirst(strtolower($this->uri->segment(1)));
		$Arr_Akses			= getAcccesmenu($controller);
		if ($Arr_Akses['read'] != '1') {
			$this->session->set_flashdata("alert_data", "<div class=\"alert alert-warning\" id=\"flash-message\">You Don't Have Right To Access This Page, Please Contact Your Administrator....</div>");
			redirect(site_url('dashboard'));
		}

		$data = $this->db->query("select * from jurnaltras where nomor='" . $id . "' order by kredit,debet,no_perkiraan")->result();
		$datacoa	= $this->All_model->GetCoaCombo();
		$datapayterm  = $this->db->query("select data2,name from list_help where group_by='top' order by urut")->result();
		$payterm = array();
		foreach ($datapayterm as $key => $val) {
			$payterm[$val->data2] = $val->name;
		}
		$data_Group			= $this->master_model->getArray('groups', array(), 'id', 'name');
		$data_list 			= $this->pembayaran_material_model->get_data_json_request_payment();
		$data = array(
			'title'			=> 'Edit Jurnal',
			'action'		=> 'index',
			'row_group'		=> $data_Group,
			'akses_menu'	=> $Arr_Akses,
			'payterm'		=> $payterm,
			'datacoa'		=> $datacoa,
			'data'			=> $data,
		);
		history('Edit Jurnal');
		$this->load->view('Pembayaran_material/form_jurnal', $data);
	}
	public function jurnal_save()
	{
		$id = $this->input->post("id");
		$no_perkiraan = $this->input->post("no_perkiraan");
		$keterangan = $this->input->post("keterangan");
		$debet = $this->input->post("debet");
		$kredit = $this->input->post("kredit");

		$tanggal		= $this->input->post('tanggal');
		$tipe			= $this->input->post('tipe');
		$no_reff        = $this->input->post('no_reff');
		$no_request		= $this->input->post('no_request');
		$jenis_jurnal	= $this->input->post('jenis_jurnal');
		$nocust         = $this->input->post('nocust');
		$total			= 0;
		$total_po		= $this->input->post('total_po');
		$data_vendor 	= $this->db->query("select * from supplier where id_supplier='" . $nocust . "'")->row();
		$nama_vendor = $data_vendor->nm_supplier;
		$Bln 			= substr($tanggal, 5, 2);
		$Thn 			= substr($tanggal, 0, 4);
		if ($tipe == 'BUK') $Nomor_JV = $this->Jurnal_model->get_no_buk('101', $tanggal);
		if ($tipe == 'JV') $Nomor_JV = $this->Jurnal_model->get_Nomor_Jurnal_Sales('101', $tanggal);

		$session = $this->session->userdata('app_session');
		$data_session	= $this->session->userdata;

		$this->db->trans_begin();
		for ($i = 0; $i < count($id); $i++) {
			$dataheader =  array(
				'stspos' => "1",
				'no_perkiraan' => $no_perkiraan[$i],
				'keterangan' => $keterangan[$i],
				'debet' => $debet[$i],
				'kredit' => $kredit[$i]
			);
			$total = ($total + $debet[$i]);
			$this->All_model->DataUpdate('jurnaltras', $dataheader, array('id' => $id[$i]));

			if ($debet[$i] == 0 && $kredit[$i] == 0) {
			} else {
				$datadetail = array(
					'tipe'        	=> $tipe,
					'nomor'       	=> $Nomor_JV,
					'tanggal'     	=> $tanggal,
					'no_reff'     	=> $no_reff,
					'no_perkiraan'	=> $no_perkiraan[$i],
					'keterangan' 	=> $keterangan[$i],
					'debet' 		=> $debet[$i],
					'kredit' 		=> $kredit[$i]
				);
				$this->db->insert('acc_jurnal', $datadetail);
			}
		}
		$keterangan		= 'Pembayaran';
		if ($tipe == 'BUK') {
			$dataJVhead = array(
				'nomor' 	    	=> $Nomor_JV,
				'tgl'	         	=> $tanggal,
				'jml'	            => $total,
				'kdcab'				=> '101',
				'jenis_reff'	    => 'BUK',
				'no_reff' 		    => $no_reff,
				'customer' 		    => $nama_vendor,
				'bayar_kepada'      => $nama_vendor,
				'jenis_ap'			=> 'V',
				'note'				=> $keterangan,
				'user_id'			=> $session['username'],
				'ho_valid'			=> '',
				'batal'			    => '0'
			);
			$this->db->insert('acc_japh', $dataJVhead);
			$Qry_Update_Cabang_acc	 = "UPDATE " . "acc_pastibisa_tb_cabang SET nobuk=nobuk + 1 WHERE nocab='101'";
			$this->db->query($Qry_Update_Cabang_acc);

			$data_coa 	= $this->db->query("select * from " . "acc_master_oto_jurnal_detail where kode_master_jurnal='" . $jenis_jurnal . "' and parameter_no='3'")->row();
			$datahutang = array(
				'tipe'       	 => $tipe,
				'nomor'       	 => $Nomor_JV,
				'tanggal'        => $tanggal,
				'no_perkiraan'    => $data_coa->no_perkiraan,
				'keterangan'      => $keterangan,
				'no_reff'     	  => $no_reff,
				'debet'      	  => $total_po,
				'kredit'          => 0,
				'id_supplier'     => $nocust,
				'nama_supplier'   => $nama_vendor,
				'no_request'      => $no_request,
			);
			$this->db->insert('tr_kartu_hutang', $datahutang);
		}
		if ($tipe == 'JV') {
			$dataJVhead = array(
				'nomor' 	    	=> $Nomor_JV,
				'tgl'	         	=> $tgl,
				'jml'	            => $total,
				'koreksi_no'		=> '-',
				'kdcab'				=> '101',
				'jenis'			    => 'JV',
				'keterangan' 		=> $keterangan,
				'bulan'				=> $Bln,
				'tahun'				=> $Thn,
				'user_id'			=> $data_session['ORI_User']['username'],
				'memo'			    => $no_reff,
				'tgl_jvkoreksi'	    => $tgl,
				'ho_valid'			=> ''
			);

			$this->db->insert('acc_javh', $dataJVhead);
			$Qry_Update_Cabang_acc = "UPDATE " . "acc_pastibisa_tb_cabang SET nomorJC=nomorJC + 1 WHERE nocab='101'";
			$this->db->query($Qry_Update_Cabang_acc);
		}


		$this->db->trans_complete();
		if ($this->db->trans_status()) {
			$this->db->trans_commit();
			$result         = TRUE;
			history('Save Jurnal');
		} else {
			$this->db->trans_rollback();
			$result = FALSE;
		}
		$param = array(
			'save' => $result
		);
		echo json_encode($param);
	}

	public function save_payment_new_nonmaterial()
	{
		$id_req = $this->input->post("id_req");
		$payment_date = $this->input->post("payment_date");
		$bank_coa = $this->input->post("bank_coa");
		$bank_nilai = $this->input->post("bank_nilai");
		$curs = $this->input->post("curs");
		$id_supplier = $this->input->post("id_supplier");
		$curs_header = $this->input->post("curs_header");

		$biaya_admin_forex = $this->input->post("biaya_admin_forex");
		$biaya_admin = $this->input->post("biaya_admin");
		$curs_admin = $this->input->post("curs_admin");

		$biaya_admin_forex2 = $this->input->post("biaya_admin_forex2");
		$biaya_admin2 = $this->input->post("biaya_admin2");
		$curs_admin2 = $this->input->post("curs_admin2");
		$bank_coa_admin = $this->input->post("bank_coa_admin");

		$nilai_bayar_bank = $this->input->post("nilai_bayar_bank");

		$data_session	= $this->session->userdata;
		$Username 		= $this->session->userdata['ORI_User']['username'];
		$dateTime		= date('Y-m-d H:i:s');
		$alokasi_dp = $this->input->post("alokasi_dp");
		$alokasi_hutang = $this->input->post("alokasi_hutang");
		$tipetrans = $this->input->post("tipetrans");
		$this->db->trans_begin();
		$jenis_jurnal = 'BUK20';
		if ($curs_header != 'IDR') $jenis_jurnal = 'BUK21';
		try {

			$no_payment = $this->All_model->GetAutoGenerate('format_payment');
			$nomor_jurnal = $jenis_jurnal . $no_payment . rand(100, 999);

			$tanggal = $payment_date;
			$Bln	= substr($tanggal, 5, 2);
			$Thn	= substr($tanggal, 0, 4);
			$Nomor_JV = $this->Jurnal_model->get_no_buk('101', $tanggal);

			$dataheader =  array(
				'no_payment' => $no_payment,
				'id_supplier' => $id_supplier,
				'curs_header' => $curs_header,
				'payment_date' => $payment_date,
				'bank_coa' => $bank_coa,
				'nilai_bayar_bank' => $nilai_bayar_bank,
				'curs' => $curs,
				'bank_nilai' => $bank_nilai,
				'modul' => 'PO',
				'tipe' => 'nonmaterial',
				'biaya_admin_forex' => $biaya_admin_forex,
				'biaya_admin' => $biaya_admin,
				'curs_admin' => $curs_admin,
				'biaya_admin_forex2' => $biaya_admin_forex2,
				'biaya_admin2' => $biaya_admin2,
				'curs_admin2' => $curs_admin2,
				'bank_coa_admin' => $bank_coa_admin,
				'status' => '1',
				'created_on' => date('Y-m-d H:i:s'),
				'created_by' => $Username
			);

			$this->All_model->dataSave('purchase_order_request_payment_header', $dataheader);
			$datajurnal1 = $this->db->query("select * from " . "acc_master_oto_jurnal_detail where kode_master_jurnal='" . $jenis_jurnal . "' and parameter_no in ('1','4','8') order by parameter_no")->result();
			$det_Jurnaltes1 = array();
			foreach ($datajurnal1 as $rec) {
				// CASH BANK
				if ($rec->parameter_no == "1") {
					$det_Jurnaltes1[] = array(
						'nomor' => $nomor_jurnal,
						'tanggal' => $payment_date,
						'tipe' => 'BUK',
						'no_perkiraan' => $bank_coa,
						'keterangan' => $rec->keterangan,
						'no_request' => $no_payment,
						'kredit' => ($bank_nilai),
						'debet' => 0,
						'no_reff' => $no_payment,
						'jenis_jurnal' => $jenis_jurnal,
						'nocust' => $id_supplier,
						'stspos' => '1'
					);
				}
				// ADMIN BANK EXPENSE
				if ($rec->parameter_no == "4") {
					$det_Jurnaltes1[] = array(
						'nomor' => $nomor_jurnal,
						'tanggal' => $payment_date,
						'tipe' => 'BUK',
						'no_perkiraan' => $rec->no_perkiraan,
						'keterangan' => $rec->keterangan,
						'no_request' => $no_payment,
						'kredit' => 0,
						'debet' => $biaya_admin,
						'no_reff' => $no_payment,
						'jenis_jurnal' => $jenis_jurnal,
						'nocust' => $id_supplier,
						'stspos' => '1'
					);
					$det_Jurnaltes1[] = array(
						'nomor' => $nomor_jurnal,
						'tanggal' => $payment_date,
						'tipe' => 'BUK',
						'no_perkiraan' => $rec->no_perkiraan,
						'keterangan' => $rec->keterangan,
						'no_request' => $no_payment,
						'kredit' => 0,
						'debet' => $biaya_admin2,
						'no_reff' => $no_payment,
						'jenis_jurnal' => $jenis_jurnal,
						'nocust' => $id_supplier,
						'stspos' => '1'
					);
				}
				// ADMIN BANK
				if ($rec->parameter_no == "8") {
					$det_Jurnaltes1[] = array(
						'nomor' => $nomor_jurnal,
						'tanggal' => $payment_date,
						'tipe' => 'BUK',
						'no_perkiraan' => $bank_coa,
						'keterangan' => $rec->keterangan,
						'no_request' => $no_payment,
						'kredit' => $biaya_admin,
						'debet' => 0,
						'no_reff' => $no_payment,
						'jenis_jurnal' => $jenis_jurnal,
						'nocust' => $id_supplier,
						'stspos' => '1'
					);
					$det_Jurnaltes1[] = array(
						'nomor' => $nomor_jurnal,
						'tanggal' => $payment_date,
						'tipe' => 'BUK',
						'no_perkiraan' => $bank_coa,
						'keterangan' => $rec->keterangan,
						'no_request' => $no_payment,
						'kredit' => $biaya_admin2,
						'debet' => 0,
						'no_reff' => $no_payment,
						'jenis_jurnal' => $jenis_jurnal,
						'nocust' => $id_supplier,
						'stspos' => '1'
					);
				}
			}
			foreach ($id_req as $keys) {
				$this->All_model->DataUpdate('purchase_order_request_payment_nm', array('status' => '2', 'payment_date' => $payment_date, 'no_payment' => $no_payment), array('id' => $keys));
				$data = $this->db->query("select * from purchase_order_request_payment_nm where id='" . $keys . "'")->row();
				$selisih_kurs = 0;
				$nilai_terima_barang_idr = 0;
				$datapoheader = $this->db->query("select * from tran_po_header where no_po='" . $data->no_po . "'")->row();
				if ($datapoheader->terima_barang_idr != 0) {
					$selisih_kurs = (($data->nilai_po_invoice * $curs) - $datapoheader->terima_barang_idr);
				}
				// update PO
				$nilai_dp_kurs = 0;
				$addsql = "";
				if ($data->tipe == 'TR-01') {
					$nilai_dp_kurs = ($data->nilai_po_invoice * $curs);
					$addsql = ", nilai_dp_kurs=" . $nilai_dp_kurs . "";
				}
				$this->db->query("update tran_po_header set terima_barang_kurs=0, terima_barang_idr=0
				" . $addsql . ", total_bayar=(total_bayar+" . ($data->nilai_po_invoice) . "),
				total_bayar_rupiah=(total_bayar_rupiah+" . ($data->nilai_po_invoice * $curs) . ")
				" .
					($data->tipe == 'TR-01' ?
						",nilai_dp=(nilai_dp+" . $data->nilai_po_invoice . "), sisa_dp=(sisa_dp+" . $data->nilai_po_invoice . ")" :
						", nilai_dp=(nilai_dp-" . $data->potongan_dp . "), sisa_dp=(sisa_dp-" . $data->potongan_dp . ")") .
					" where no_po='" . $data->no_po . "'");

				$keterangan		= 'Pembayaran ' . $no_payment;
				$data_coa 	= $this->db->query("select * from " . "acc_master_oto_jurnal_detail where kode_master_jurnal='" . $jenis_jurnal . "' and parameter_no='3'")->row();
				$data_supplier 	= $this->db->query("select * from supplier where id_supplier='" . $data->id_supplier . "'")->row();
				$datahutang = array(
					'tipe'       	 => 'BUK',
					'nomor'       	 => $Nomor_JV,
					'tanggal'        => $tanggal,
					'no_perkiraan'   => $data_coa->no_perkiraan,
					'keterangan'     => $keterangan,
					'no_reff'     	 => $data->no_po,
					'debet'      	 => (($data->nilai_po_invoice + $data->invoice_ppn) * $curs),
					'kredit'         => 0,
					'id_supplier'    => $data->id_supplier,
					'nama_supplier'  => $data_supplier->nm_supplier,
					'no_request'     => $no_payment,
					'debet_usd'		 => (($curs_header != 'IDR') ? ($data->nilai_po_invoice + $data->invoice_ppn) : 0),
					'kredit_usd'	=> 0,
				);
				$this->db->insert('tr_kartu_hutang', $datahutang);


				if ($data->curs_header == 'IDR') {
					$coahutang = '2101-01-01';
				} else {
					$coahutang = '2101-01-04';
				}


				$datajurnal1 = $this->db->query("select * from " . "acc_master_oto_jurnal_detail where kode_master_jurnal='" . $jenis_jurnal . "' and parameter_no in ('2','3','5','6','7','9') order by parameter_no")->result();
				foreach ($datajurnal1 as $rec) {
					if ($data->modul == 'PO') {
						// UANG MUKA
						if ($rec->parameter_no == "2") {
							if ($data->tipe == 'TR-01') {
								$det_Jurnaltes1[] = array(
									'nomor' => $nomor_jurnal,
									'tanggal' => $payment_date,
									'tipe' => 'BUK',
									'no_perkiraan' => $coahutang,
									'keterangan' => $data->keterangan,
									'no_request' => $data->no_po,
									'kredit' => 0,
									'debet' => (($data->nilai_po_invoice + $data->invoice_ppn) * $curs),
									'no_reff' => $no_payment,
									'jenis_jurnal' => $jenis_jurnal,
									'nocust' => $data->id_supplier,
									'stspos' => '1'
								);
							} else {
								if ($data->potongan_dp > 0) {
									$det_Jurnaltes1[] = array(
										'nomor' => $nomor_jurnal,
										'tanggal' => $payment_date,
										'tipe' => 'BUK',
										'no_perkiraan' => $coahutang,
										'keterangan' => $data->keterangan,
										'no_request' => $data->no_po,
										'debet' => 0,
										'kredit' => 0,
										'no_reff' => $no_payment,
										'jenis_jurnal' => $jenis_jurnal,
										'nocust' => $data->id_supplier,
										'stspos' => '1'
									);
								}
							}
						}
						// HUTANG
						if ($rec->parameter_no == "3") {
							if ($data->tipe == 'TR-02') {
								$det_Jurnaltes1[] = array(
									'nomor' => $nomor_jurnal,
									'tanggal' => $payment_date,
									'tipe' => 'BUK',
									'no_perkiraan' => $rec->no_perkiraan,
									'keterangan' => $data->keterangan,
									'no_request' => $data->no_po,
									'kredit' => 0,
									'debet' => (($data->nilai_po_invoice + $data->invoice_ppn) * $curs),
									'no_reff' => $no_payment,
									'jenis_jurnal' => $jenis_jurnal,
									'nocust' => $data->id_supplier,
									'stspos' => '1'
								);
							} else {
								$det_Jurnaltes1[] = array(
									'nomor' => $nomor_jurnal,
									'tanggal' => $payment_date,
									'tipe' => 'BUK',
									'no_perkiraan' => $rec->no_perkiraan,
									'keterangan' => $data->keterangan,
									'no_request' => $data->no_po,
									'kredit' => 0,
									'debet' => 0,
									'no_reff' => $no_payment,
									'jenis_jurnal' => $jenis_jurnal,
									'nocust' => $data->id_supplier,
									'stspos' => '1'
								);
							}
						}
					}

					if ($data->modul == 'FORWARDER') {
						// HUTANG FORWARDER
						if ($rec->parameter_no == "5") {
							$det_Jurnaltes1[] = array(
								'nomor' => $nomor_jurnal,
								'tanggal' => $payment_date,
								'tipe' => 'BUK',
								'no_perkiraan' => $rec->no_perkiraan,
								'keterangan' => 'FORWARDER ',
								'no_request' => $data->no_po,
								'kredit' => 0,
								'debet' => (($data->nilai_po_invoice + $data->invoice_ppn) * $curs),
								'no_reff' => $no_payment,
								'jenis_jurnal' => $jenis_jurnal,
								'nocust' => $data->id_supplier,
								'stspos' => '1'
							);
						}
					}
					// PPN
					if ($rec->parameter_no == "6") {
						/*
					$det_Jurnaltes1[] = array(
						'nomor' => $nomor_jurnal, 'tanggal' => $payment_date, 'tipe' => 'BUK', 'no_perkiraan' => $rec->no_perkiraan, 'keterangan' => $data->keterangan, 'no_request' => $data->no_po, 'kredit' => 0, 'debet' => ($data->invoice_ppn*$curs), 'no_reff' => $no_payment, 'jenis_jurnal'=>$jenis_jurnal, 'nocust'=>$data->id_supplier
					);
*/
					}
					// PPH
					if ($rec->parameter_no == "7") {
						if ($data->nilai_pph_invoice <> 0) {
							$det_Jurnaltes1[] = array(
								'nomor' => $nomor_jurnal,
								'tanggal' => $payment_date,
								'tipe' => 'BUK',
								'no_perkiraan' => $rec->no_perkiraan,
								'keterangan' => $data->keterangan,
								'no_request' => $data->no_po,
								'kredit' => ($data->nilai_pph_invoice * $curs),
								'debet' => 0,
								'no_reff' => $no_payment,
								'jenis_jurnal' => $jenis_jurnal,
								'nocust' => $data->id_supplier,
								'stspos' => '1'
							);
						}
					}
					// SELISIH KURS
					if ($rec->parameter_no == "9") {
						$det_Jurnaltes1[] = array(
							'nomor' => $nomor_jurnal,
							'tanggal' => $payment_date,
							'tipe' => 'BUK',
							'no_perkiraan' => $rec->no_perkiraan,
							'keterangan' => $data->keterangan,
							'no_request' => $data->no_po,
							'kredit' => ($selisih_kurs < 0 ? ($selisih_kurs * -1) : 0),
							'debet' => ($selisih_kurs >= 0 ? $selisih_kurs : 0),
							'no_reff' => $no_payment,
							'jenis_jurnal' => $jenis_jurnal,
							'nocust' => $data->id_supplier,
							'stspos' => '1'
						);
					}
				}
			}
			$this->db->insert_batch('jurnaltras', $det_Jurnaltes1);


			//auto jurnal
			$tanggal = $payment_date;
			$Bln	= substr($tanggal, 5, 2);
			$Thn	= substr($tanggal, 0, 4);
			$Nomor_JV = $this->Jurnal_model->get_no_buk('101', $tanggal);
			$total = 0;
			foreach ($det_Jurnaltes1 as $vals) {
				$datadetail = array(
					'tipe'			=> 'BUK',
					'nomor'			=> $Nomor_JV,
					'tanggal'		=> $tanggal,
					'no_perkiraan'	=> $vals['no_perkiraan'],
					'keterangan'	=> $vals['keterangan'],
					'no_reff'		=> $vals['no_reff'],
					'debet'			=> $vals['debet'],
					'kredit'		=> $vals['kredit'],
				);
				$total = ($total + $vals['debet']);
				$this->db->insert('acc_jurnal', $datadetail);
			}

			$dataJVhead = array(
				'nomor' 	    	=> $Nomor_JV,
				'tgl'	         	=> $tanggal,
				'jml'	            => $total,
				'jenis_ap'	        => 'V',
				'bayar_kepada'		=> $data_supplier->nm_supplier,
				'kdcab'				=> '101',
				'jenis_reff' 		=> 'BUK',
				'no_reff' 			=> $no_payment,
				'note'				=> $keterangan,
				'user_id'			=> $Username,
				'ho_valid'			=> '',
			);

			$this->db->insert('acc_japh', $dataJVhead);
			$Qry_Update_Cabang_acc	 = "UPDATE " . "acc_pastibisa_tb_cabang SET nobuk=nobuk + 1 WHERE nocab='101'";
			$this->db->query($Qry_Update_Cabang_acc);

			//end auto jurnal

			$this->db->trans_complete();
			if ($this->db->trans_status()) {
				$this->db->trans_commit();
				$result         = TRUE;
				history('Save Payment');
			} else {
				$this->db->trans_rollback();
				$result = FALSE;
			}
		} catch (Exception $e) {
			$this->db->trans_rollback();
			$result = FALSE;
		}

		$param = array(
			'save' => $result
		);
		echo json_encode($param);
	}

	public function list_request_payment($jenis_payment)
	{
		if ($jenis_payment == 1) {
			$this->db->select('a.id, a.tipe, a.created_on, a.no_doc, a.currency, a.jumlah, a.keperluan');
			$this->db->from('payment_approve a');
			$this->db->join('tr_expense b', 'b.no_doc = a.no_doc');
			$this->db->where('a.status <>', 2);
			$this->db->where('b.exp_inv_po', 1);
			$this->db->group_by('a.id');
			$query1 = $this->db->get_compiled_select();

			$this->db->select('a.id, a.tipe, a.created_on, a.no_doc, a.currency, a.jumlah, a.keperluan');
			$this->db->from('payment_approve a');
			$this->db->where('a.status <>', 2);
			$this->db->where_in('a.tipe', ['po_material', 'po']);
			$this->db->group_by('a.id');
			$query2 = $this->db->get_compiled_select();

			$results = $this->db->query($query1 . ' UNION ALL ' . $query2)->result();
		} else {
			$results = $this->db
				->select('a.id, a.tipe, a.created_on, a.no_doc, a.currency, a.jumlah, a.keperluan')
				->from('payment_approve a')
				->join('tr_expense b', 'b.no_doc = a.no_doc', 'left')
				->where('a.status <>', 2)
				->where('a.tipe <>', 'po')				
				->group_start()
				->where('b.exp_inv_po <>', 1)
				->or_where('b.exp_inv_po', null)
				->group_end()
				->group_by('a.id')
				->order_by('a.created_on', 'DESC')
				->get()
				->result();
		}

		$this->template->set('results', $results);
		$this->template->title('List Request Payment');
		$this->template->render('list_request_payment');
	}

	public function check_payment()
	{
		$id = $this->input->post('id');
		$checked = $this->input->post('checked');

		$this->db->trans_start();

		if ($checked == 1) {
			$this->db->insert('tr_choosed_payment', [
				'id_user' => $this->auth->user_id(),
				'id_payment' => $id
			]);
		} else {
			$this->db->delete('tr_choosed_payment', ['id_user' => $this->auth->user_id(), 'id_payment' => $id]);
		}

		if ($this->db->trans_status() === false) {
			$this->db->trans_rollback();
		} else {
			$this->db->trans_commit();
		}
	}

	public function clear_choosed_payment()
	{
		$id_user = $this->auth->user_id();

		$this->db->trans_start();

		$this->db->delete('tr_choosed_payment', ['id_user' => $id_user]);

		if ($this->db->trans_status() === false) {
			$this->db->trans_rollback();
			$valid = 0;
		} else {
			$this->db->trans_commit();
			$valid = 1;
		}

		echo json_encode([
			'status' => $valid
		]);
	}

	public function proses_payment()
	{
		$id_user = $this->auth->user_id();

		$arr_choosed_payment = [];
		$get_choosed_payment = $this->db->query("SELECT * FROM tr_choosed_payment WHERE id_user = '" . $id_user . "'")->result();
		foreach ($get_choosed_payment as $item) {
			$arr_choosed_payment[] = $item->id_payment;
		}

		echo json_encode([
			'count_choosed_payment' => count($get_choosed_payment),
			'arr_choosed_payment' => implode(';', $arr_choosed_payment)
		]);
	}

	public function save_payment()
	{
		$post = $this->input->post();

		$payment_bank = str_replace(',', '', $post['payment_bank']);

		$this->db->trans_start();

		$get_coa_bank = $this->db->get_where('acc_master_coa', ['no_perkiraan' => $post['bank']])->row();
		$nm_coa_bank = '';
		$kode_bank = '';
		if (!empty($get_coa_bank)) {
			$nm_coa_bank = $get_coa_bank->nama;
			$kode_bank = $get_coa_bank->kode_bank;
		}

		$id_payment_paid = $this->Pembayaran_material_model->generate_id_payment_paid($kode_bank, $post['tgl_bayar']);

		$config['upload_path'] = 'assets/expense/';
		$config['allowed_types'] = '*';
		$config['remove_spaces'] = TRUE;
		$config['encrypt_name'] = TRUE;
		$filenames = '';

		if (!empty($_FILES['upload_doc']['name'])) {
			$_FILES['file']['name'] = $_FILES['upload_doc']['name'];
			$_FILES['file']['type'] = $_FILES['upload_doc']['type'];
			$_FILES['file']['tmp_name'] = $_FILES['upload_doc']['tmp_name'];
			$_FILES['file']['error'] = $_FILES['upload_doc']['error'];
			$_FILES['file']['size'] = $_FILES['upload_doc']['size'];
			// $this->load->library('upload', $config);
			$this->upload->initialize($config);
			if ($this->upload->do_upload('file')) {
				$uploadData = $this->upload->data();
				$filenames = $uploadData['file_name'];
			}
		}

		$insert_payment_paid = $this->db->insert('tr_payment_paid', [
			'id' => $id_payment_paid,
			'bank_charge' => str_replace(',', '', $post['bank_charge']),
			'created_by' => $this->auth->user_id(),
			'created_on' => date('Y-m-d H:i:s')
		]);
		if (!$insert_payment_paid) {
			print_r($this->db->error($insert_payment_paid));
			exit;
		}

		$this->db->where_in('id', explode(',', $post['id_payment']));
		$update_payment1 = $this->db->update('payment_approve', [
			'id_payment' => $id_payment_paid,
			'tgl_bayar' => $post['tgl_bayar'],
			'supplier' => $post['supplier_input'],
			'keterangan_pembayaran' => $post['keterangan_pembayaran'],
			'coa_bank' => $post['bank'],
			'nm_coa_bank' => $nm_coa_bank,
			'mata_uang' => $post['mata_uang'],
			'payment_bank' => str_replace(',', '', $post['payment_bank']),
			'total_payment' => $post['total_payment'],
			'selisih' => ($post['total_payment'] - $payment_bank),
			'status' => 2,
			'link_doc' => $filenames,
			'id_supplier' => $post['supplier_input'],
			'nm_supplier' => $post['nm_supplier_input'],
			'kurs_payment' => str_replace(',', '', $post['kurs_payment'])
		]);
		if (!$update_payment1) {
			print_r($this->db->error($update_payment1));
			exit;
		}
		
		// Receive Invoice (tipe po): status invoice dihitung ulang. Pembayaran parsial (15 Des 2026):
		// 'paid' hanya bila lunas, selain itu 'partial' (Dibayar Sebagian).
		$rows_po = $this->db->select('no_doc')
			->from('payment_approve')
			->where_in('id', explode(',', $post['id_payment']))
			->where('tipe', 'po')
			->get()->result();
		if ($rows_po) {
			$this->load->model('purchase_order_payment/Purchase_order_payment_model', 'pop_model');
			foreach ($rows_po as $row_po) {
				$this->pop_model->refresh_status($row_po->no_doc);
			}
		}

		if (!empty($post['dt'])) {
			foreach ($post['dt'] as $detail) {
				// Value select = COA PPh; hanya COA yang ada di daftar yang diterima
				$list_pph = $this->_list_pph();
				$coa_pph  = isset($detail['tipe_pph']) ? (string) $detail['tipe_pph'] : '';
				$tipe_pph = isset($list_pph[$coa_pph]) ? $list_pph[$coa_pph] : '';
				if ($tipe_pph === '' && (float) str_replace(',', '', $detail['nilai_pph']) != 0) {
					$this->db->trans_rollback();
					echo 0;
					return;
				}

				$this->db->where('id', $detail['id_payment']);
				$update_payment_detail = $this->db->update('payment_approve', [
					'total_ppn' => str_replace(',', '', $detail['nilai_ppn']),
					'total_pph' => str_replace(',', '', $detail['nilai_pph']),
					'tipe_pph' => $tipe_pph
				]);

				$kurs_invoice = $detail['kurs_invoice'];
				if (!$update_payment_detail) {
					print_r($this->db->error($update_payment_detail));
					exit;
				}
			}
		}

		// Jurnal pembayaran (BUK sesuai jenis PO), satu transaksi dengan data payment
		if (!$this->_insert_jurnal_payment($post, $id_payment_paid)) {
			$this->db->trans_rollback();
			echo 0;
			return;
		}

		$this->db->trans_complete();
		echo ($this->db->trans_status() === false) ? 0 : 1;
	}

	/**
	 * Insert jurnal pembayaran dari form_payment_new.
	 * Template IDR: lihat _jenis_jurnal_idr(); selain IDR (mis. USD): BUK003 / BUK005, di acc_master_oto_jurnal_detail.
	 *   1 = Hutang (D, COA template)          2 = Biaya admin bank (D, COA template)
	 *   3 = Bank pembayaran (K, COA bank form) 4 = Bank biaya admin (K, COA bank form)
	 *   5 = Selisih kurs (BUK003 saja, D bila rugi / K bila laba, COA template)
	 *   PPh (BUK001/002 param 3, BUK007-012 param 5, BUK003 param 6) = Kredit ke COA PPh yang dipilih per dokumen (_list_pph),
	 *   dijumlah per COA; COA template dipakai bila tipe PPh tidak dikenal
	 * Ditulis ke jurnaltras, acc_jurnal, acc_japh dan tr_kartu_hutang.
	 * (docblock ini milik _insert_jurnal_payment di bawah)
	 */
	/**
	 * Bank valas bila acc_master_coa.mata_uang terisi selain IDR.
	 * Bila kolom mata_uang kosong, dibaca dari nama akun (mis. "OCBC NISP - USD", "BANK ... US DOLLAR").
	 */
	private function _is_bank_valas($no_perkiraan)
	{
		$coa = $this->db->select('nama, mata_uang')->get_where('acc_master_coa', ['no_perkiraan' => $no_perkiraan])->row();
		if (empty($coa)) {
			return false;
		}
		$mata_uang = strtoupper(trim((string) $coa->mata_uang));
		if ($mata_uang !== '') {
			return $mata_uang !== 'IDR';
		}
		return (bool) preg_match('/\b(USD|JPY|EUR|SGD|CNY|RMB|DOLLAR|YEN)\b/i', (string) $coa->nama);
	}

	/** True bila semua dokumen payment_approve adalah Receive Invoice (tipe po) bertipe Incoming. */
	private function _semua_invoice_incoming($id_payment)
	{
		$ids = array_filter(explode(',', (string) $id_payment));
		if (!$ids) {
			return false;
		}
		$rows = $this->db->select('a.tipe, i.tipe AS tipe_inv')
			->from('payment_approve a')
			->join('tr_invoice_po i', 'i.id = a.no_doc', 'left')
			->where_in('a.id', $ids)
			->get()->result();
		if (!$rows) {
			return false;
		}
		foreach ($rows as $r) {
			if ($r->tipe !== 'po' || $r->tipe_inv !== 'Incoming') {
				return false;
			}
		}
		return true;
	}

	/**
	 * Jenis jurnal pembayaran Rupiah (keputusan Accounting 15 Des 2026), [DP, pelunasan]:
	 *   PO Material Lokal BUK001/002, PO Departemen BUK007/008, PO Asset BUK009/010, PO Stok non material BUK011/012.
	 * Pelunasan dipakai bila semua dokumennya invoice Incoming. Dokumen selain Receive Invoice tetap BUK007.
	 */
	private function _jenis_jurnal_idr($id_payment)
	{
		$rows = $this->db->select('a.tipe, i.src, i.no_po')
			->from('payment_approve a')
			->join('tr_invoice_po i', 'i.id = a.no_doc', 'left')
			->where_in('a.id', array_filter(explode(',', (string) $id_payment)))
			->get()->result();
		// Pembayaran Kasbon: semua dokumen tipe kasbon -> BUK013 (Advance Purchase D, Bank K)
		if ($rows) {
			$semua_kasbon = true;
			foreach ($rows as $r) {
				if ($r->tipe !== 'kasbon') {
					$semua_kasbon = false;
					break;
				}
			}
			if ($semua_kasbon) {
				return 'BUK013';
			}
		}
		if (!$rows || $rows[0]->tipe !== 'po') {
			return 'BUK007';
		}

		if ($rows[0]->src === 'mat') {
			$pasangan = ['BUK001', 'BUK002'];
		} else {
			// no_po invoice Non Material berisi nomor PO (DP) atau kode incoming (Incoming)
			$ref = trim(explode(',', (string) $rows[0]->no_po)[0]);
			$gudang = $this->db->select('no_ipp')->get_where('warehouse_adjustment', ['kode_trans' => $ref])->row();
			$detail = $this->db->select('d.tipe')
				->from('tr_purchase_order_non_material p')
				->join('dt_trans_po_non_material d', 'd.no_po = p.no_po')
				->where('p.no_surat', $gudang ? $gudang->no_ipp : $ref)
				->limit(1)
				->get()->row();
			$jenis = $detail ? strtolower((string) $detail->tipe) : '';
			if (strpos($jenis, 'asset') !== false) {
				$pasangan = ['BUK009', 'BUK010'];
			} elseif (strpos($jenis, 'sto') !== false) {
				$pasangan = ['BUK011', 'BUK012'];
			} else {
				$pasangan = ['BUK007', 'BUK008'];
			}
		}

		return $pasangan[$this->_semua_invoice_incoming($id_payment) ? 1 : 0];
	}

	/**
	 * Susun baris jurnal pembayaran (tanpa menulis ke database). Dipakai _insert_jurnal_payment (simpan)
	 * dan set_jurnal (preview di form).
	 * $pajak (opsional): [id payment_approve => ['total_pph' => nilai, 'tipe_pph' => label]] menggantikan
	 * nilai PPh yang tersimpan, untuk preview sebelum form disimpan.
	 * Mengembalikan array hasil atau false bila template / kurs / data tidak lengkap.
	 */
	private function _build_jurnal_payment($post, $id_payment_paid, $pajak = null)
	{
		$num = function ($v) {
			return (float) str_replace(',', '', (string) $v);
		};

		$mata_uang    = strtoupper(trim((string) $post['mata_uang']));
		$is_idr       = ($mata_uang == 'IDR');
		$jenis_jurnal = $is_idr ? $this->_jenis_jurnal_idr($post['id_payment']) : 'BUK003';
		// ROS Import (Tahap 7): pelunasan valas yang semua dokumennya invoice Incoming memakai BUK005
		// (Pembayaran Pelunasan Pembelian Import); DP import tetap BUK003. Susunan parameter 1-5 keduanya sama.
		if (!$is_idr && $this->_semua_invoice_incoming($post['id_payment'])) {
			$jenis_jurnal = 'BUK005';
		}

		$template = [];
		$get_template = $this->db
			->order_by('parameter_no')
			->get_where('acc_master_oto_jurnal_detail', ['kode_master_jurnal' => $jenis_jurnal])
			->result();
		foreach ($get_template as $rec) {
			$template[$rec->parameter_no] = $rec;
		}
		if (empty($template[1]) || empty($template[2]) || (!$is_idr && empty($template[5]))) {
			log_message('error', 'save_payment: template jurnal ' . $jenis_jurnal . ' tidak lengkap');
			return false;
		}

		$kurs_payment = $is_idr ? 1 : $num($post['kurs_payment']);
		if ($kurs_payment <= 0) {
			log_message('error', 'save_payment: kurs payment kosong untuk ' . $mata_uang);
			return false;
		}

		$bank_coa     = $post['bank'];
		$payment_bank = $num($post['payment_bank']);   // valas, sudah termasuk bank charge
		$bank_charge  = $num($post['bank_charge']);
		$bank_bayar   = $payment_bank - $bank_charge;  // valas, nilai yang dibayar ke supplier

		// Hutang per dokumen: jumlah (DPP + PPN) x kurs invoice
		$hutang_valas  = 0;
		$hutang_idr    = 0;
		$debet_per_coa = []; // [coa => ['valas' => x, 'idr' => y]], baris Debet param 1
		$rows = $this->db
			->where_in('id', explode(',', $post['id_payment']))
			->get('payment_approve')
			->result();
		if ($pajak !== null) {
			foreach ($rows as $row) {
				if (isset($pajak[$row->id])) {
					$row->total_pph = $pajak[$row->id]['total_pph'];
					$row->tipe_pph  = $pajak[$row->id]['tipe_pph'];
				}
			}
		}
		// PPh per COA (nilai dokumen x kurs payment), Kredit.
		// Parameter PPh di template: BUK007 = 5, BUK003 = 6. COA diganti PPh yang dipilih di form,
		// COA template dipakai bila tipe PPh dokumen tidak dikenal.
		$param_pph    = $is_idr ? (in_array($jenis_jurnal, ['BUK001', 'BUK002']) ? 3 : 5) : 6;
		$coa_pph_tmpl = !empty($template[$param_pph]) ? $template[$param_pph]->no_perkiraan : null;
		$pph_per_coa  = [];
		foreach ($rows as $row) {
			if ($row->total_pph != 0) {
				$coa_pph = $this->_coa_pph($row->tipe_pph);
				if ($coa_pph === null) {
					$coa_pph = $coa_pph_tmpl;
				}
				if ($coa_pph === null) {
					log_message('error', 'save_payment: COA PPh tidak dikenal untuk ' . $row->id . ' (' . $row->tipe_pph . ')');
					return false;
				}
				if (!isset($pph_per_coa[$coa_pph])) {
					$pph_per_coa[$coa_pph] = 0;
				}
				$pph_per_coa[$coa_pph] += $row->total_pph;
			}
		}
		foreach ($rows as $row) {
			$kurs_invoice = 1;
			$get_inv      = null;
			if (!$is_idr) {
				// Kurs invoice dari Receive Invoice; bila tidak tercatat, pakai kurs payment (selisih 0)
				$kurs_invoice = $kurs_payment;
				$get_inv = $this->db->select('kurs, total_invoice')->get_where('tr_invoice_po', ['id' => $row->no_doc])->row();
				if (!empty($get_inv) && $get_inv->kurs > 1) {
					$kurs_invoice = $get_inv->kurs;
				}
			}
			$nilai_dok = (float) $row->jumlah;
			if (!$is_idr) {
				if (isset($row->nilai_valas) && (float) $row->nilai_valas > 0) {
					$nilai_dok = (float) $row->nilai_valas;
				} elseif (!empty($get_inv) && $kurs_invoice > 1 && (float) $get_inv->total_invoice > 0 && $nilai_dok > ((float) $get_inv->total_invoice * 1.5)) {
					$nilai_dok = round($nilai_dok / $kurs_invoice, 2);
				}
			}
			$hutang_valas += $nilai_dok;
			$hutang_idr   += $nilai_dok * $kurs_invoice;
			// Dokumen expense: debet ke COA yang dipilih di detail expense; lainnya ke COA hutang template
			$alokasi = ($row->tipe == 'expense') ? $this->_alokasi_coa_expense($row->no_doc, $nilai_dok) : [];
			if (empty($alokasi)) {
				$alokasi = [$template[1]->no_perkiraan => $nilai_dok];
			}
			foreach ($alokasi as $coa_debet => $nilai_valas) {
				if (!isset($debet_per_coa[$coa_debet])) {
					$debet_per_coa[$coa_debet] = ['valas' => 0, 'idr' => 0];
				}
				$debet_per_coa[$coa_debet]['valas'] += $nilai_valas;
				$debet_per_coa[$coa_debet]['idr']   += $nilai_valas * $kurs_invoice;
			}
		}

		// Nilai rupiah dibulatkan ke rupiah penuh (acc_jurnal.debet/kredit bertipe bigint).
		// Total debet = jumlah baris per COA yang sudah dibulatkan, supaya jurnal tetap balance.
		$hutang_idr = 0;
		foreach ($debet_per_coa as $coa_debet => $nilai) {
			$debet_per_coa[$coa_debet]['idr'] = round($nilai['idr']);
			$hutang_idr += $debet_per_coa[$coa_debet]['idr'];
		}
		$coa_hutang    = $template[1]->no_perkiraan;
		$hutang_ap_idr = isset($debet_per_coa[$coa_hutang]) ? $debet_per_coa[$coa_hutang]['idr'] : 0;
		$charge_idr   = round($bank_charge * $kurs_payment);
		$pph_idr      = [];
		foreach ($pph_per_coa as $coa_pph => $nilai_pph) {
			$pph_idr[$coa_pph] = round($nilai_pph * $kurs_payment);
		}
		$pph_idr_total = array_sum($pph_idr);
		if ($is_idr) {
			// IDR: bank = hutang - PPh, sisa pembulatan desimal ikut baris bank supaya balance
			$bank_idr     = $hutang_idr - $pph_idr_total;
			$selisih_kurs = 0;
		} else {
			// Valas: selisih kurs menutup beda kurs (dan pembulatan) supaya balance; > 0 rugi, < 0 laba
			$bank_idr     = round($bank_bayar * $kurs_payment);
			$selisih_kurs = $bank_idr + $pph_idr_total - $hutang_idr;
		}

		$tanggal      = $post['tgl_bayar'];
		$arr_supplier = explode(',', (string) $post['supplier_input']);
		$id_supplier  = $arr_supplier[0];
		$nm_supplier  = $post['nm_supplier_input'];
		$ket_bayar    = trim((string) $post['keterangan_pembayaran']);
		$keterangan   = substr('Pembayaran ' . $id_payment_paid . ($ket_bayar !== '' ? ' - ' . $ket_bayar : ''), 0, 150);
		$nomor_jurnal = $jenis_jurnal . $id_payment_paid . rand(100, 999);
		// Nilai valas baris bank & biaya admin hanya diisi bila bank valas; bank IDR -> valas 0
		$valas        = !$is_idr && $this->_is_bank_valas($bank_coa);

		// [parameter_no, coa, debet, kredit, valas_debet, valas_kredit]
		$lines = [];
		// Param 1 Debet: account payable (template) dan/atau COA expense per dokumen expense.
		// Valas selalu diisi bila mata uang bukan IDR (tidak tergantung bank)
		foreach ($debet_per_coa as $coa_debet => $nilai) {
			$lines[] = [1, $coa_debet, $nilai['idr'], 0, !$is_idr ? $nilai['valas'] : 0, 0];
		}
		$lines[] = [2, $template[2]->no_perkiraan, $charge_idr, 0, $valas ? $bank_charge : 0, 0];
		$lines[] = [3, $bank_coa, 0, $bank_idr, 0, $valas ? $bank_bayar : 0];
		$lines[] = [4, $bank_coa, 0, $charge_idr, 0, $valas ? $bank_charge : 0];
		if (!$is_idr) {
			$lines[] = [5, $template[5]->no_perkiraan, max($selisih_kurs, 0), max(-$selisih_kurs, 0), 0, 0];
		}
		// PPh dipotong: Kredit ke COA PPh yang dipilih (rupiah, tanpa valas)
		$list_pph = $this->_list_pph();
		foreach ($pph_idr as $coa_pph => $nilai_pph_idr) {
			$nm_pph  = isset($list_pph[$coa_pph]) ? $list_pph[$coa_pph] : 'PPH';
			$lines[] = [$param_pph, $coa_pph, 0, $nilai_pph_idr, 0, 0, $nm_pph];
		}

		$det_jurnal = [];
		foreach ($lines as $line) {
			list($param, $coa, $debet, $kredit, $valas_debet, $valas_kredit) = $line;
			if ($debet == 0 && $kredit == 0) {
				continue;
			}
			$ket_line = isset($line[6]) ? substr($line[6] . ' - ' . $keterangan, 0, 150) : $keterangan;
			$det_jurnal[] = [
				'nomor'              => $nomor_jurnal,
				'tanggal'            => $tanggal,
				'tipe'               => 'BUK',
				'no_perkiraan'       => $coa,
				'keterangan'         => $ket_line,
				'no_request'         => $id_payment_paid,
				'debet'              => $debet,
				'kredit'             => $kredit,
				'nilai_valas_debet'  => $valas_debet,
				'nilai_valas_kredit' => $valas_kredit,
				'kurs_transaksi'     => $kurs_payment,
				'no_reff'            => $id_payment_paid,
				'jenis_jurnal'       => $jenis_jurnal,
				'nocust'             => $id_supplier,
				'stspos'             => '1'
			];
		}
		if (empty($det_jurnal)) {
			return false;
		}

		return [
			'det_jurnal'   => $det_jurnal,
			'jenis_jurnal' => $jenis_jurnal,
			'tanggal'      => $tanggal,
			'bank_coa'     => $bank_coa,
			'nm_supplier'  => $nm_supplier,
			'keterangan'   => $keterangan,
			'hutang_idr'   => $hutang_idr,
			'hutang_ap_idr' => $hutang_ap_idr,
			'coa_hutang'   => $coa_hutang,
		];
	}
	/**
	 * Alokasi nilai bayar dokumen expense ke COA yang dipilih di detail expense (tr_expense_detail.coa).
	 * Nilai dibagi proporsional terhadap nilai expense per baris (fallback total_harga), sisa pembulatan
	 * masuk ke COA terakhir. Baris tanpa COA dilewati; bila tidak ada COA sama sekali, return [] (pakai COA template).
	 */
	private function _alokasi_coa_expense($no_doc, $jumlah)
	{
		$details = $this->db
			->select('coa, expense, total_harga')
			->get_where('tr_expense_detail', ['no_doc' => $no_doc])
			->result();
		$bobot = [];
		foreach ($details as $d) {
			$coa = trim((string) $d->coa);
			if ($coa === '') {
				continue;
			}
			$nilai = ((float) $d->expense != 0) ? (float) $d->expense : (float) $d->total_harga;
			if (!isset($bobot[$coa])) {
				$bobot[$coa] = 0;
			}
			$bobot[$coa] += $nilai;
		}
		$total_bobot = array_sum($bobot);
		if (empty($bobot) || $total_bobot == 0) {
			return [];
		}
		$jumlah  = (float) $jumlah;
		$hasil   = [];
		$sisa    = $jumlah;
		$coa_akhir = array_keys($bobot)[count($bobot) - 1];
		foreach ($bobot as $coa => $nilai) {
			if ($coa === $coa_akhir) {
				$hasil[$coa] = round($sisa, 2);
			} else {
				$hasil[$coa] = round($jumlah * $nilai / $total_bobot, 2);
				$sisa -= $hasil[$coa];
			}
		}
		return $hasil;
	}

	/** Insert jurnal pembayaran (jurnaltras, acc_jurnal, acc_japh, tr_kartu_hutang). Lihat _build_jurnal_payment. */
	private function _insert_jurnal_payment($post, $id_payment_paid)
	{
		$build = $this->_build_jurnal_payment($post, $id_payment_paid);
		if ($build === false) {
			return false;
		}
		$det_jurnal   = $build['det_jurnal'];
		$jenis_jurnal = $build['jenis_jurnal'];
		$tanggal      = $build['tanggal'];
		$bank_coa     = $build['bank_coa'];
		$nm_supplier  = $build['nm_supplier'];
		$keterangan   = $build['keterangan'];
		$hutang_idr   = $build['hutang_idr'];

		$this->db->insert_batch('jurnaltras', $det_jurnal);

		$Nomor_JV = $this->Jurnal_model->get_no_buk('101', $tanggal);
		$total    = 0;
		foreach ($det_jurnal as $vals) {
			$this->db->insert('acc_jurnal', [
				'tipe'               => 'BUK',
				'nomor'              => $Nomor_JV,
				'tanggal'            => $tanggal,
				'no_perkiraan'       => $vals['no_perkiraan'],
				'keterangan'         => $vals['keterangan'],
				'no_reff'            => $vals['no_reff'],
				'debet'              => $vals['debet'],
				'kredit'             => $vals['kredit'],
				'nilai_valas_debet'  => $vals['nilai_valas_debet'],
				'nilai_valas_kredit' => $vals['nilai_valas_kredit'],
				'kurs_transaksi'     => $vals['kurs_transaksi'],
			]);
			$total += $vals['debet'];
		}

		$this->db->insert('acc_japh', [
			'nomor'        => $Nomor_JV,
			'tgl'          => $tanggal,
			'jml'          => $total,
			'jenis_ap'     => 'V',
			'bayar_kepada' => $nm_supplier,
			'kdcab'        => '101',
			'jenis_reff'   => 'BUK',
			'no_reff'      => $id_payment_paid,
			'note'         => $keterangan,
			'user_id'      => $this->auth->user_id(),
			'ho_valid'     => '',
			'coa'          => $bank_coa,
		]);
		$this->db->query("UPDATE acc_pastibisa_tb_cabang SET nobuk = nobuk + 1 WHERE nocab = '101'");

		// Simpan nomor jurnal di pembayaran
		$this->db->where('id', $id_payment_paid)->update('tr_payment_paid', ['no_jurnal' => $Nomor_JV]);

		// Kartu hutang hanya porsi Account Payable; porsi dokumen expense (COA expense) tidak dicatat sebagai hutang
		// Kasbon (BUK013) adalah uang muka, bukan hutang supplier -> tidak dicatat di kartu hutang
		if ($build['hutang_ap_idr'] == 0 || $jenis_jurnal === 'BUK013') {
			return true;
		}
		$this->db->insert('tr_kartu_hutang', [
			'tipe'          => 'BUK',
			'nomor'         => $Nomor_JV,
			'tanggal'       => $tanggal,
			'no_perkiraan'  => $build['coa_hutang'],
			'keterangan'    => $keterangan,
			'no_reff'       => $id_payment_paid,
			'debet'         => $build['hutang_ap_idr'],
			'kredit'        => 0,
			'jenis_jurnal'  => $jenis_jurnal,
			'id_supplier'   => $post['supplier_input'],
			'nama_supplier' => $nm_supplier,
			'no_request'    => $id_payment_paid,
		]);

		return true;
	}

	public function get_list_req_payment()
	{
		$this->Pembayaran_material_model->get_list_req_payment();
	}

	public function set_jurnal_refill()
	{
		$this->Pembayaran_material_model->set_jurnal_refill();
	}

	/**
	 * Preview jurnal pembayaran di form_payment_new (AJAX, tidak menyimpan apa pun).
	 * Memakai aturan yang sama dengan penyimpanan (_build_jurnal_payment), PPh diambil dari isian form (dt[...]).
	 * Respons: hasil_jurnal (HTML baris), ttl_debit, ttl_kredit, error.
	 */
	public function set_jurnal()
	{
		$post = $this->input->post();

		$defaults = [
			'id_payment' => '', 'bank' => '', 'mata_uang' => 'IDR', 'kurs_payment' => '1', 'payment_bank' => '0',
			'bank_charge' => '0', 'tgl_bayar' => date('Y-m-d'), 'supplier_input' => '', 'nm_supplier_input' => '',
			'keterangan_pembayaran' => ''
		];
		foreach ($defaults as $key => $val) {
			if (!isset($post[$key]) || $post[$key] === '' || $post[$key] === null) {
				$post[$key] = $val;
			}
		}

		$empty = ['hasil_jurnal' => '', 'ttl_debit' => 0, 'ttl_kredit' => 0];
		if ($post['id_payment'] === '' || $post['bank'] === '') {
			echo json_encode($empty);
			return;
		}

		// PPh dari form: value select = COA PPh, dikonversi ke label seperti disimpan di payment_approve.tipe_pph
		$pajak    = [];
		$list_pph = $this->_list_pph();
		if (!empty($post['dt']) && is_array($post['dt'])) {
			foreach ($post['dt'] as $dt) {
				if (empty($dt['id_payment'])) {
					continue;
				}
				$coa_pph = isset($dt['tipe_pph']) ? (string) $dt['tipe_pph'] : '';
				$pajak[$dt['id_payment']] = [
					'total_pph' => (float) str_replace(',', '', isset($dt['nilai_pph']) && $dt['nilai_pph'] !== '' ? $dt['nilai_pph'] : '0'),
					'tipe_pph'  => isset($list_pph[$coa_pph]) ? $list_pph[$coa_pph] : '',
				];
			}
		}

		$build = $this->_build_jurnal_payment($post, '(preview)', empty($pajak) ? null : $pajak);
		if ($build === false) {
			$empty['error'] = 'Jurnal belum dapat dibentuk: template jurnal, kurs, atau data PPh belum lengkap.';
			echo json_encode($empty);
			return;
		}

		$coa_list = [];
		foreach ($build['det_jurnal'] as $line) {
			$coa_list[] = $line['no_perkiraan'];
		}
		$nm_coa = [];
		if (!empty($coa_list)) {
			foreach ($this->db->select('no_perkiraan, nama')->where_in('no_perkiraan', array_values(array_unique($coa_list)))->get('acc_master_coa')->result() as $c) {
				$nm_coa[$c->no_perkiraan] = $c->nama;
			}
		}

		$html = '';
		$ttl_debit = 0;
		$ttl_kredit = 0;
		foreach ($build['det_jurnal'] as $line) {
			$html .= '<tr>';
			$html .= '<td class="text-center">' . date('d F Y', strtotime($line['tanggal'])) . '</td>';
			$html .= '<td class="text-center">' . htmlspecialchars($line['tipe']) . '</td>';
			$html .= '<td class="text-center">' . htmlspecialchars($line['no_perkiraan']) . '</td>';
			$html .= '<td>' . htmlspecialchars(isset($nm_coa[$line['no_perkiraan']]) ? $nm_coa[$line['no_perkiraan']] : '') . '</td>';
			$html .= '<td>' . htmlspecialchars($line['keterangan']) . '</td>';
			$html .= '<td class="text-right">' . number_format($line['debet'], 0) . '</td>';
			$html .= '<td class="text-right">' . number_format($line['kredit'], 0) . '</td>';
			$html .= '</tr>';
			$ttl_debit += $line['debet'];
			$ttl_kredit += $line['kredit'];
		}

		echo json_encode([
			'hasil_jurnal' => $html,
			'ttl_debit'    => $ttl_debit,
			'ttl_kredit'   => $ttl_kredit
		]);
	}

	public function used_choosed_payment()
	{
		$this->db->trans_start();

		$this->db->delete('tr_choosed_payment', ['id_user' => $this->auth->user_id()]);

		if ($this->db->trans_status() === false) {
			$this->db->trans_rollback();
		} else {
			$this->db->trans_commit();
		}
	}
}
