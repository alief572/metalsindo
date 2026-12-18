<?php
class Pembayaran_material_model extends BF_Model
{

	public function __construct()
	{
		parent::__construct();
	}
	public function get_data_json_request_payment_header($sqlwhere = '')
	{
		$sql = "SELECT a.*, b.nm_supplier FROM purchase_order_request_payment_header a left join supplier b on a.id_supplier =b.id_supplier WHERE 1=1 " . ($sqlwhere == '' ? '' : " and " . $sqlwhere) . " order by a.id desc ";
		$query = $this->db->query($sql);
		return $query->result();
	}
	public function get_data_json_request_payment($sqlwhere = '')
	{

		$sql = "SELECT a.*, b.nm_supplier FROM purchase_order_request_payment a left join supplier b on a.id_supplier =b.id_supplier WHERE 1=1 " . ($sqlwhere == '' ? '' : " and " . $sqlwhere) . " order by a.id desc ";
		$query = $this->db->query($sql);
		return $query->result();
	}
	public function get_data_json_request_payment_nm($sqlwhere = '')
	{

		$sql = "SELECT a.*, b.nm_supplier FROM purchase_order_request_payment_nm a left join supplier b on a.id_supplier =b.id_supplier WHERE 1=1 " . ($sqlwhere == '' ? '' : " and " . $sqlwhere) . " order by a.no_po desc ";
		$query = $this->db->query($sql);
		return $query->result();
	}
	public function get_data_json_jurnal($sqlwhere = '')
	{

		$sql = "SELECT nomor,tanggal,no_reff,stspos FROM jurnaltras a WHERE 1=1 " . ($sqlwhere == '' ? '' : " and " . $sqlwhere) . " group by nomor,tanggal,no_reff,stspos order by no_reff desc ";
		$query = $this->db->query($sql);
		return $query->result();
	}

	/**
	 * Server-side DataTables daftar request payment yang belum dibayar (payment_approve.status <> 2).
	 * POST: draw, start, length, search[value], jenis_payment (1 = PR / Receive Invoice PO, selain itu Non PR).
	 * Kriteria dokumen sama dengan Pembayaran_material::list_request_payment.
	 * Kolom Supplier tidak dihitung di sini (halaman list_request_payment masih memakai render sisi server-PHP).
	 */
	public function get_list_req_payment()
	{
		$post          = $this->input->post();
		$draw          = isset($post['draw']) ? intval($post['draw']) : 1;
		$length        = isset($post['length']) ? intval($post['length']) : 10;
		$start         = isset($post['start']) ? intval($post['start']) : 0;
		$search        = isset($post['search']['value']) ? trim($post['search']['value']) : '';
		$jenis_payment = isset($post['jenis_payment']) ? $post['jenis_payment'] : 1;

		$cols = 'a.id, a.tipe, a.created_on, a.no_doc, a.currency, a.jumlah, a.keperluan, a.nama';

		if ($jenis_payment == 1) {
			$sql = "SELECT {$cols} FROM payment_approve a JOIN tr_expense b ON b.no_doc = a.no_doc
				WHERE a.status <> 2 AND b.exp_inv_po = 1 GROUP BY a.id
				UNION ALL
				SELECT {$cols} FROM payment_approve a
				WHERE a.status <> 2 AND a.tipe IN ('po_material', 'po') GROUP BY a.id";
		} else {
			$sql = "SELECT {$cols} FROM payment_approve a LEFT JOIN tr_expense b ON b.no_doc = a.no_doc
				WHERE a.status <> 2 AND a.tipe <> 'po' AND (b.exp_inv_po <> 1 OR b.exp_inv_po IS NULL) GROUP BY a.id";
		}

		$params = [];
		$where  = '';
		if ($search !== '') {
			$like   = '%' . $search . '%';
			$where  = ' WHERE z.no_doc LIKE ? OR z.keperluan LIKE ? OR z.currency LIKE ? OR z.nama LIKE ? OR z.jumlah LIKE ?';
			$params = [$like, $like, $like, $like, $like];
		}

		$count_all      = $this->db->query("SELECT COUNT(*) AS n FROM ({$sql}) z")->row()->n;
		$count_filtered = $this->db->query("SELECT COUNT(*) AS n FROM ({$sql}) z" . $where, $params)->row()->n;

		$limit = ($length != -1) ? ' LIMIT ' . intval($start) . ', ' . intval($length) : '';
		$rows  = $this->db->query("SELECT z.* FROM ({$sql}) z" . $where . ' ORDER BY z.created_on DESC' . $limit, $params)->result();

		$choosed = [];
		foreach ($this->db->get_where('tr_choosed_payment', ['id_user' => $this->auth->user_id()])->result() as $c) {
			$choosed[$c->id_payment] = true;
		}

		$hasil = [];
		$no    = $start;
		foreach ($rows as $item) {
			$no++;
			$requestor = $item->nama;
			if (strtolower((string) $item->tipe) == 'cash') {
				$this->load->model('request_payment/Request_payment_model');
				$info = $this->Request_payment_model->get_cash_info($item->no_doc);
				if (!empty($info->request_by)) {
					$requestor = $info->request_by;
				}
			}
			$checked = isset($choosed[$item->id]) ? 'checked' : '';
			$hasil[] = [
				'no'            => $no,
				'no_dokumen'    => $item->no_doc,
				'tgl'           => date('d F Y', strtotime($item->created_on)),
				'keperluan'     => $item->keperluan,
				'currency'      => $item->currency,
				'total_invoice' => number_format($item->jumlah, 2),
				'requestor'     => $requestor,
				'option'        => '<input type="checkbox" class="check_payment" value="' . $item->id . '" ' . $checked . '>'
			];
		}

		echo json_encode([
			'draw'            => $draw,
			'recordsTotal'    => intval($count_all),
			'recordsFiltered' => intval($count_filtered),
			'data'            => $hasil
		]);
	}

	/**
	 * Jurnal refill petty cash (preview, hanya untuk dokumen transportasi). Di harapan seluruh isinya
	 * dinonaktifkan (komentar), jadi hasilnya kosong; struktur respons dipertahankan supaya form_payment_new
	 * bisa memanggilnya tanpa error.
	 */
	public function set_jurnal_refill()
	{
		echo json_encode([
			'hasil'      => '',
			'ttl_debit'  => 0,
			'ttl_kredit' => 0
		]);
	}

	public function generate_id_payment_paid($kode_bank = null, $tanggal) {
        $generate_id = $this->db->query("SELECT MAX(id) AS max_id FROM tr_payment_paid WHERE id LIKE '%BK-".$kode_bank."-" . date('my-', strtotime($tanggal)) . "%'")->row();
        $kodeBarang = $generate_id->max_id;
        $urutan = (int) substr($kodeBarang, 11, 4);
        $urutan++;
        $tahun = date('my-', strtotime($tanggal));
        $huruf = "BK-".$kode_bank."-";
        $kodecollect = $huruf . $tahun . sprintf("%04s", $urutan);

        return $kodecollect;   
    }
}
