<?php if (!defined('BASEPATH')) exit('No direct script access allowed');

/*
 * @author Yunas Handra
 * @copyright Copyright (c) 2018, Yunas Handra
 *
 * This is model class for table "Customer"
 */

class Pr_model extends BF_Model
{
	/**
	 * @var string  User Table Name
	 */
	protected $table_name = 'ms_inventory_category3';
	protected $key        = 'id';

	/**
	 * @var string Field name to use for the created time column in the DB table
	 * if $set_created is enabled.
	 */
	protected $created_field = 'created_on';

	/**
	 * @var string Field name to use for the modified time column in the DB
	 * table if $set_modified is enabled.
	 */
	protected $modified_field = 'modified_on';

	/**
	 * @var bool Set the created time automatically on a new record (if true)
	 */
	protected $set_created = true;

	/**
	 * @var bool Set the modified time automatically on editing a record (if true)
	 */
	protected $set_modified = true;
	/**
	 * @var string The type of date/time field used for $created_field and $modified_field.
	 * Valid values are 'int', 'datetime', 'date'.
	 */
	/**
	 * @var bool Enable/Disable soft deletes.
	 * If false, the delete() method will perform a delete of that row.
	 * If true, the value in $deleted_field will be set to 1.
	 */
	protected $soft_deletes = true;

	protected $date_format = 'datetime';

	/**
	 * @var bool If true, will log user id in $created_by_field, $modified_by_field,
	 * and $deleted_by_field.
	 */
	protected $log_user = true;

	/**
	 * Function construct used to load some library, do some actions, etc.
	 */
	public function __construct()
	{
		parent::__construct();
	}

	function generate_code($kode = '')
	{
		$query = $this->db->query("SELECT MAX(no_pr) as max_id FROM tr_purchase_request");
		$row = $query->row_array();
		$thn = date('y');
		$max_id = $row['max_id'];
		$max_id1 = (int) substr($max_id, 3, 5);
		$counter = $max_id1 + 1;
		$idcust = "P" . $thn . str_pad($counter, 5, "0", STR_PAD_LEFT);
		return $idcust;
	}
	function BuatNomor($kode = '')
	{
		$bulan = date('m');
		$tahun = date('Y');
		$blnthn = date('Y-m');
		$query = $this->db->query("SELECT MAX(no_surat) as max_id FROM tr_purchase_request WHERE Year(tanggal)='$tahun'");
		$row = $query->row_array();
		$thn = date('T');
		$max_id = $row['max_id'];
		$max_id1 = (int) substr($max_id, 9, 4);
		$counter = $max_id1 + 1;
		$idcust = "PR" . $tahun . $bulan . "-" . sprintf("%04s", $counter);
		return $idcust;
	}


	public function CariPenawaran()
	{
		$this->db->select('a.*, b.name_customer as name_customer');
		$this->db->from('tr_penawaran a');
		$this->db->join('master_customers b', 'b.id_customer=a.id_customer');
		$this->db->order_by('a.no_penawaran', DESC);
		$query = $this->db->get();
		return $query->result();
	}

	public function getHeaderPenawaran($id)
	{
		$this->db->select('a.*, b.name_customer as name_customer, b.address_office as address_office, b.telephone as telephone,b.fax as fax');
		$this->db->from('tr_penawaran a');
		$this->db->join('master_customers b', 'b.id_customer=a.id_customer');
		$this->db->where('a.no_penawaran', $id);
		$query = $this->db->get();
		return $query->result();
	}
	public function PrintDetail($id)
	{
		$this->db->select('a.*, b.nama as nama3,b.hardness as hardness, c.nama as nama2 , d.nilai_dimensi as nilai');
		$this->db->from('child_penawaran a');
		$this->db->join('ms_inventory_category3 b', 'b.id_category3=a.id_category3');
		$this->db->join('ms_inventory_category2 c', 'c.id_category2=b.id_category2');
		$this->db->join('child_inven_dimensi d', 'd.id_category3=a.id_category3');
		$this->db->where('a.no_penawaran', $id);
		$query = $this->db->get();
		return $query->result();
	}
	function level_2($inventory_1)
	{
		$search = "deleted='0' and id_type='$inventory_1'";
		$this->db->where($search);
		$this->db->order_by('id_category1', 'ASC');
		return $this->db->from('ms_inventory_category1')
			->get()
			->result();
	}
	function level_3($id_inventory2)
	{
		$search = "deleted='0' and id_category1='$id_inventory2'";
		$this->db->where($search);
		$this->db->order_by('id_category2', 'ASC');
		return $this->db->from('ms_inventory_category2')
			->get()
			->result();
	}
	function compotition($id_inventory2)
	{
		$search = "deleted='0' and id_category1='$id_inventory2'";
		$this->db->where($search);
		$this->db->order_by('id_compotition', 'ASC');
		return $this->db->from('ms_compotition')
			->get()
			->result();
	}
	function bentuk($id_bentuk)
	{
		$search = "deleted='0' and id_bentuk='$id_bentuk'";
		$this->db->where($search);
		$this->db->order_by('id_dimensi', 'ASC');
		return $this->db->from('ms_dimensi')
			->get()
			->result();
	}
	function level_4($id_inventory3)
	{
		$this->db->where('id_category2', $id_inventory3);
		$this->db->order_by('id_category3', 'ASC');
		return $this->db->from('ms_inventory_category3')
			->get()
			->result();
	}

	public function get_data($table, $where_field = '', $where_value = '')
	{
		if ($where_field != '' && $where_value != '') {
			$query = $this->db->get_where($table, array($where_field => $where_value));
		} else {
			$query = $this->db->get($table);
		}

		return $query->result();
	}

	function getById($id)
	{
		return $this->db->get_where('inven_lvl2', array('id_inventory2' => $id))->row_array();
	}

	public function get_data_category()
	{
		$search = "a.deleted='0'";
		$this->db->select('a.*, b.nama as nama_category2, c.nilai_dimensi as nilai_dimensi,d.nm_bentuk as nm_bentuk');
		$this->db->from('ms_inventory_category3 a');
		$this->db->join('ms_inventory_category2 b', 'b.id_category2 =a.id_category2');
		$this->db->join('child_inven_dimensi c', 'c.id_category3 =a.id_category3');
		$this->db->join('ms_bentuk d', 'd.id_bentuk =a.id_bentuk');
		$this->db->where($search);
		$query = $this->db->get();
		return $query->result();
	}

	public function getpenawaran($id)
	{
		$search = "a.no_penawaran='$id' ";
		$this->db->select('a.*, b.nama as nama_category3, b.hardness as hardness, c.nama as nama_category2, d.nilai_dimensi as thickness');
		$this->db->from('child_penawaran a');
		$this->db->join('ms_inventory_category3 b', 'b.id_category3 =a.id_category3');
		$this->db->join('ms_inventory_category2 c', 'c.id_category2 =b.id_category2');
		$this->db->join('child_inven_dimensi d', 'd.id_category3 =b.id_category3');
		$this->db->where('a.no_penawaran', $id);
		$query = $this->db->get();
		return $query->result();
	}

	public function getview($id)
	{
		$this->db->select('a.*, b.nama as nama_type, c.nama as nama_category1, d.nama as nama_category2');
		$this->db->from('ms_inventory_category3 a');
		$this->db->join('ms_inventory_type b', 'b.id_type=a.id_type');
		$this->db->join('ms_inventory_category1 c', 'c.id_category1 =a.id_category1');
		$this->db->join('ms_inventory_category2 d', 'd.id_category2 =a.id_category2');
		$this->db->where('a.id_category3', $id);
		$query = $this->db->get();
		return $query->result();
	}

	public function get_child_compotition($id)
	{
		$this->db->select('a.*, b.name_compotition as name_compotition');
		$this->db->from('dt_material_compotition a');
		$this->db->join('ms_material_compotition b', 'b.id_compotition=a.id_compotition');
		$this->db->where('a.id_category3', $id);
		$query = $this->db->get();
		return $query->result();
	}
	public function get_child_dimention($id)
	{
		$this->db->select('a.*, b.dimensi_bentuk as dimensi_bentuk');
		$this->db->from('dt_material_dimensi a');
		$this->db->join('child_dimensi_bentuk b', 'b.id_dimensi_bentuk=a.id_dimensi_bentuk');
		$this->db->where('a.id_category3', $id);
		$query = $this->db->get();
		return $query->result();
	}
	public function get_child_suplier($id)
	{
		$this->db->select('a.*, b.name_supplier as name_supplier');
		$this->db->from('dt_material_supplier a');
		$this->db->join('master_supplier b', 'b.id_supplier=a.id_supplier');
		$this->db->where('a.id_category3', $id);
		$query = $this->db->get();
		return $query->result();
	}

	public function getSpek($id)
	{
		$this->db->select('a.*, b.name_compotition as name_compotition');
		$this->db->from('dt_material_compotition a');
		$this->db->join('ms_material_compotition b', 'b.id_compotition = a.id_compotition');
		$this->db->where('a.id_category3', $id);
		$query = $this->db->get();
		return $query->result();
	}

	public function render_status_pr($status)
	{
		switch ($status) {
			case 1:
				return '<span class="badge bg-yellow">Waiting</span>';
				break;
			case 2:
				return '<span class="badge bg-green">Approved</span>';
				break;
			default:
				return '<span class="badge bg-yellow">Waiting</span>';
				break;
		}
	}

	public function render_action_button($item)
	{
		$button = '';
		if ($item->status == 1) {
			$button .= "<a class='btn btn-primary btn-sm view' href='javascript:void(0)' title='View' data-no_pr='" . $item->no_pr . "'><i class='fa fa-eye'></i>
				</a>";
			$button .= " <a class='btn btn-success btn-sm' href='" . base_url('purchase_request/edit/' . $item->no_pr) . "' title='Edit' ><i class='fa fa-edit'></i></a>
				<a class='btn btn-success btn-sm Approve' href='javascript:void(0)' title='Approve' data-no_pr='" . $item->no_pr . "'><i class='fa fa-check'></i>
				</a>";
		} else {
			$button .= "<a class='btn btn-primary btn-sm view' href='javascript:void(0)' title='View' data-no_pr='" . $item->no_pr . "'><i class='fa fa-eye'></i>
				</a>";

			$button .= " <a class='btn btn-success btn-sm Approve' href='javascript:void(0)' title='Approve' data-no_pr='" . $item->no_pr . "'><i class='fa fa-check'></i>
				</a>";
		}

		$button .= ' <button type="button" class="btn btn-sm btn-primary copy_pr" data-no_pr="' . $item->no_pr . '" title="Copy PR"><i class="fa fa-copy"></i></button>';

		return $button;
	}

	public function get_purchase_request()
	{
		$start = $this->input->post('start');
		$length = $this->input->post('length');
		$search = $this->input->post('search');

		$this->db->select('a.no_pr, a.no_surat, a.tanggal, a.requestor, a.status, IF(a.status = 2, "Approved", "Waiting") as sts');
		$this->db->from('tr_purchase_request a');

		$db_clone = clone $this->db;
		$count_all = $db_clone->count_all_results();

		if (!empty($search)) {
			$this->db->group_start();
			$this->db->like('a.no_surat', $search['value'], 'both');
			$this->db->or_like('a.tanggal', $search['value'], 'both');
			$this->db->or_like('a.requestor', $search['value'], 'both');
			$this->db->or_like('IF(a.status = 2, "Approved", "Waiting")', $search['value'], 'both');
			$this->db->group_end();
		}

		$db_clone = clone $this->db;
		$count_filtered = $db_clone->count_all_results();

		$this->db->order_by('a.no_surat', 'desc');
		$this->db->limit($length, $start);
		$query = $this->db->get();

		$hasil = [];

		$no = 0 + $start;
		foreach ($query->result() as $item) {
			$no++;

			$button = '';

			// if ($item->status == 1) {
			// 	$button .= "<a class='btn btn-primary btn-sm view' href='javascript:void(0)' title='View' data-no_pr='" . $item->no_pr . "'><i class='fa fa-eye'></i>
			// 	</a>";
			// 	$button .= " <a class='btn btn-success btn-sm' href='" . base_url('purchase_request/edit/' . $item->no_pr) . "' title='Edit' ><i class='fa fa-edit'></i></a>
			// 	<a class='btn btn-success btn-sm Approve' href='javascript:void(0)' title='Approve' data-no_pr='" . $item->no_pr . "'><i class='fa fa-check'></i>
			// 	</a>";
			// } else {
			// 	$button .= "<a class='btn btn-primary btn-sm view' href='javascript:void(0)' title='View' data-no_pr='" . $item->no_pr . "'><i class='fa fa-eye'></i>
			// 	</a>";

			// 	$button .= " <a class='btn btn-success btn-sm Approve' href='javascript:void(0)' title='Approve' data-no_pr='" . $item->no_pr . "'><i class='fa fa-check'></i>
			// 	</a>";
			// }

			$status = $this->render_status_pr($item->status);
			$button = $this->render_action_button($item);

			$hasil[] = [
				'no' => $no,
				'no_surat' => $item->no_surat,
				'tanggal' => $item->tanggal,
				'requestor' => $item->requestor,
				'status' => $status,
				'option' => $button
			];
		}

		$response = [
			"draw" => intval($this->input->post('draw')),
			"recordsTotal" => $count_all,
			"recordsFiltered" => $count_filtered,
			"data" => $hasil,
		];

		echo json_encode($response);
	}

	public function get_pr($no_pr)
	{
		$this->db->select('a.*');
		$this->db->from('tr_purchase_request a');
		$this->db->where('a.no_pr', $no_pr);
		return $this->db->get()->row();
	}

	public function get_dt_pr($no_pr)
	{
		$this->db->select('a.*');
		$this->db->from('dt_trans_pr a');
		$this->db->where('a.no_pr', $no_pr);
		return $this->db->get()->result();
	}

	// ---- Form PR: pilih Bentuk dulu, lalu Material (15 Des 2026, sama dengan mockup) ----
	public function opsi_bentuk($selected = '')
	{
		$html = "<option value=''>Pilih</option>";
		foreach ($this->db->query("SELECT id_bentuk, nm_bentuk FROM ms_bentuk ORDER BY nm_bentuk")->result() as $b) {
			$sel = ($b->id_bentuk == $selected) ? ' selected' : '';
			$html .= "<option value='" . $b->id_bentuk . "' data-nm='" . htmlspecialchars($b->nm_bentuk, ENT_QUOTES) . "'" . $sel . ">" . htmlspecialchars($b->nm_bentuk) . "</option>";
		}
		return $html;
	}

	public function opsi_material($id_bentuk, $selected = '')
	{
		if ($id_bentuk == '') {
			return "<option value=''>Pilih Bentuk terlebih dahulu</option>";
		}
		// dimensi tebal per bentuk (id_dimensi)
		$dim = ['B2000001' => 22, 'B2000002' => 25, 'B2000003' => 30, 'B2000004' => 8, 'B2000005' => 11, 'B2000006' => 13, 'B2000007' => 15, 'B2000009' => 19];
		$id_dim = isset($dim[$id_bentuk]) ? (int) $dim[$id_bentuk] : 0;
		$rows = $this->db->query("SELECT a.id_category3, a.nama, a.maker, a.hardness, b.nama AS alloy,
			(SELECT d.nilai_dimensi FROM child_inven_dimensi d WHERE d.id_category3 = a.id_category3 AND d.id_dimensi = ? LIMIT 1) AS tebal
			FROM ms_inventory_category3 a
			JOIN ms_inventory_category2 b ON a.id_category2 = b.id_category2
			WHERE a.deleted = '0' AND a.id_bentuk = ?
			ORDER BY a.id_category3", [$id_dim, $id_bentuk])->result();
		$html = "<option value=''>Pilih</option>";
		foreach ($rows as $m) {
			$sel = ($m->id_category3 == $selected) ? ' selected' : '';
			$label = trim($m->alloy . ' ' . $m->nama . ' ' . $m->hardness . ' ' . $m->tebal) . ' - ' . $m->maker;
			$html .= "<option value='" . $m->id_category3 . "'" . $sel . ">" . htmlspecialchars($m->id_category3 . ' | ' . $label) . "</option>";
		}
		return $html;
	}
}
