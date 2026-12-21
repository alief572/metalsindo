<?php if (!defined('BASEPATH')) exit('No direct script access allowed');

/*
 * @author Yunas Handra
 * @copyright Copyright (c) 2018, Yunas Handra
 *
 * This is model class for table "Customer"
 */

class Retur_pembelian_model extends BF_Model
{
	/**
	 * @var string  User Table Name
	 */
	protected $viewPermission 	= 'Retur_pembelian.View';
	protected $addPermission  	= 'Retur_pembelian.Add';
	protected $managePermission = 'Retur_pembelian.Manage';
	protected $deletePermission = 'Retur_pembelian.Delete';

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
		$this->check_table_columns();
	}

	public function check_table_columns()
	{
		if ($this->db->table_exists('tr_retur_pembelian')) {
			$fields = $this->db->list_fields('tr_retur_pembelian');
			if (!in_array('id_rec_inv_ap', $fields)) {
				$this->db->query("ALTER TABLE tr_retur_pembelian ADD COLUMN id_rec_inv_ap VARCHAR(50) NULL AFTER no_po");
			}
			if (!in_array('subtotal', $fields)) {
				$this->db->query("ALTER TABLE tr_retur_pembelian ADD COLUMN subtotal DOUBLE DEFAULT 0");
			}
			if (!in_array('ppn_persen', $fields)) {
				$this->db->query("ALTER TABLE tr_retur_pembelian ADD COLUMN ppn_persen DOUBLE DEFAULT 0");
			}
			if (!in_array('nilai_ppn', $fields)) {
				$this->db->query("ALTER TABLE tr_retur_pembelian ADD COLUMN nilai_ppn DOUBLE DEFAULT 0");
			}
			if (!in_array('grand_total', $fields)) {
				$this->db->query("ALTER TABLE tr_retur_pembelian ADD COLUMN grand_total DOUBLE DEFAULT 0");
			}
			if (!in_array('matauang', $fields)) {
				$this->db->query("ALTER TABLE tr_retur_pembelian ADD COLUMN matauang VARCHAR(20) DEFAULT 'IDR'");
			}
		}
		if ($this->db->table_exists('dt_retur_pembelian')) {
			$dt_fields = $this->db->list_fields('dt_retur_pembelian');
			if (!in_array('lotno', $dt_fields)) {
				$this->db->query("ALTER TABLE dt_retur_pembelian ADD COLUMN lotno VARCHAR(100) NULL AFTER id_material");
			}
			if (!in_array('qty_sheet', $dt_fields)) {
				$this->db->query("ALTER TABLE dt_retur_pembelian ADD COLUMN qty_sheet DOUBLE DEFAULT 0 AFTER qty_receive");
			}
			if (!in_array('qty_sheet_retur', $dt_fields)) {
				$this->db->query("ALTER TABLE dt_retur_pembelian ADD COLUMN qty_sheet_retur DOUBLE DEFAULT 0 AFTER jumlah_retur");
			}
			if (!in_array('matauang', $dt_fields)) {
				$this->db->query("ALTER TABLE dt_retur_pembelian ADD COLUMN matauang VARCHAR(20) DEFAULT 'IDR'");
			}
		}
	}

	public function get_supplier($id_supplier = null)
	{
		$this->db->select('a.id_suplier, a.name_suplier');
		$this->db->from('master_supplier a');
		$this->db->where('a.deleted', '0');
		if(!empty($id_supplier)) {
			$this->db->where('a.id_suplier', $id_supplier);
			$get_data = $this->db->get()->row();
		} else {
			$this->db->order_by('a.name_suplier', 'asc');
			$get_data = $this->db->get()->result();
		}

		return $get_data;
	}

	public function get_no_po($id_supplier = null, $arr_val = null)
	{
		$this->db->select('a.*');
		$this->db->from('tr_purchase_order a');
		if (!empty($id_supplier)) {
			$this->db->where('a.id_suplier', $id_supplier);
		}
		if (!empty($arr_val)) {
			$target_values = is_array($arr_val[1][0]) ? $arr_val[1][0] : $arr_val[1];
			$this->db->where_in($arr_val[0], $target_values);
		}
		$this->db->where('a.sts_retur', 'N');
		$this->db->order_by('a.created_on', 'desc');

		$get_data = $this->db->get()->result();

		return $get_data;
	}

	public function get_po_detail($no_po)
	{
		$this->db->select('a.*');
		$this->db->from('dt_trans_po a');
		$this->db->where('a.no_po', $no_po);
		$this->db->order_by('a.id', 'asc');

		$get_data = $this->db->get()->result();

		return $get_data;
	}

	public function get_po_check_sheet($no_po)
	{
		$this->db->select('a.id');
		$this->db->from('dt_trans_po a');
		$this->db->join('ms_inventory_category3 b', 'b.id_category3 = a.idmaterial', 'left');
		$this->db->where('a.no_po', $no_po);
		$this->db->where('b.id_bentuk', 'B2000002');
		$get_data = $this->db->get()->num_rows();

		return $get_data;
	}

	public function BuatNomor($tgl_retur = null)
	{
		// Nomor mengikuti tanggal retur (mendukung backdate), bukan tanggal hari ini
		$ts = !empty($tgl_retur) ? strtotime($tgl_retur) : false;
		if ($ts === false) {
			$ts = time();
		}
		$bulan = date('m', $ts);
		$thn = date('Y', $ts);
		$tahun = date('y', $ts);
		if ($bulan == '01') {
			$romawi = 'I';
		} elseif ($bulan == '02') {
			$romawi = 'II';
		} elseif ($bulan == '03') {
			$romawi = 'III';
		} elseif ($bulan == '04') {
			$romawi = 'IV';
		} elseif ($bulan == '05') {
			$romawi = 'V';
		} elseif ($bulan == '06') {
			$romawi = 'VI';
		} elseif ($bulan == '07') {
			$romawi = 'VII';
		} elseif ($bulan == '08') {
			$romawi = 'VIII';
		} elseif ($bulan == '09') {
			$romawi = 'IX';
		} elseif ($bulan == '10') {
			$romawi = 'X';
		} elseif ($bulan == '11') {
			$romawi = 'XI';
		} elseif ($bulan == '12') {
			$romawi = 'XII';
		}
		// Urutan dihitung dari prefiks nomor, bukan dari tgl_retur, agar tidak bentrok pada backdate
		$prefix = "RTR-PMB/" . $tahun . "/" . $romawi . "/";
		$query = $this->db->query("SELECT MAX(no_surat) as max_id FROM tr_retur_pembelian WHERE no_surat LIKE ?", [$prefix . '%']);
		$row = $query->row_array();
		$max_id1 = (int) substr((string) $row['max_id'], -4);
		$counter = $max_id1 + 1;
		return $prefix . sprintf("%04d", $counter);
	}

	public function get_retur_header($id = null) {
		$this->db->select('a.*');
		$this->db->from('tr_retur_pembelian a');
		if(!empty($id)) {
			$this->db->where('a.id', $id);
			
			$get_data = $this->db->get()->row();
		} else {
			$get_data = $this->db->get()->result();
		}

		return $get_data;
	}

	public function get_retur_detail($id_header) {
		$this->db->select('a.*');
		$this->db->from('dt_retur_pembelian a');
		$this->db->where('a.id_header', $id_header);
		$get_data = $this->db->get()->result();

		return $get_data;
	}

	/**
	 * Mengambil daftar Receive Invoice AP berdasarkan supplier.
	 * @param string $id_supplier
	 * @return array of objects {id_rec_inv_ap, no_invoice, tgl_bayar, total_nilai}
	 */
	public function get_receive_invoice_ap_by_supplier($id_supplier)
	{
		$this->db->select('h.id_rec_inv_ap, h.no_invoice, h.tgl_bayar, COALESCE(SUM(d.total_nilai), 0) AS total_nilai', FALSE);
		$this->db->from('tr_receive_invoice_ap_header h');
		$this->db->join('tr_receive_invoice_ap_detail d', 'd.id_rec_inv_ap = h.id_rec_inv_ap', 'left');
		$this->db->where('h.id_suplier', $id_supplier);
		$this->db->group_by('h.id_rec_inv_ap');
		$this->db->order_by('h.tgl_bayar', 'desc');
		return $this->db->get()->result();
	}

	/**
	 * Mengambil akumulasi kuantitas retur aktif sebelumnya untuk id_detail_po dan lotno tertentu.
	 * @param int|string $id_detail_po
	 * @param string|null $lotno
	 * @param string|null $exclude_no_surat
	 * @return object {total_retur_kg, total_retur_sheet}
	 */
	public function get_qty_already_returned($id_detail_po, $lotno = null, $exclude_no_surat = null)
	{
		$this->db->select('COALESCE(SUM(dt.jumlah_retur), 0) AS total_retur_kg, COALESCE(SUM(dt.qty_sheet_retur), 0) AS total_retur_sheet', FALSE);
		$this->db->from('dt_retur_pembelian dt');
		$this->db->join('tr_retur_pembelian tr', 'tr.no_surat = dt.id_header');
		$this->db->where('tr.deleted_by IS NULL');
		$this->db->where('dt.id_detail_po', $id_detail_po);
		if (!empty($lotno)) {
			$this->db->where('dt.lotno', $lotno);
		}
		if (!empty($exclude_no_surat)) {
			$this->db->where('tr.no_surat !=', $exclude_no_surat);
		}
		return $this->db->get()->row();
	}

	/**
	 * Mengambil detail item material dari Receive Invoice AP melalui join chain,
	 * dilengkapi dengan pelacakan kuantitas retur yang sudah pernah dibuat sebelumnya.
	 * @param string $id_rec_inv_ap
	 * @param string|null $exclude_no_surat Nomor surat retur yang dikecualikan (dipakai saat mode edit)
	 * @return array of objects
	 */
	public function get_detail_by_receive_invoice_ap($id_rec_inv_ap, $exclude_no_surat = null)
	{
		$exclude_filter = '';
		if (!empty($exclude_no_surat)) {
			$exclude_filter = " AND rth.no_surat != " . $this->db->escape($exclude_no_surat);
		}

		$this->db->select('
			dtp.id_dt_po,
			dtp.no_po,
			dtp.idmaterial,
			dtp.namamaterial,
			dtp.width,
			dtp.totalwidth,
			dtp.hargasatuan,
			dtp.idpr,
			di.width_recive,
			di.lotno,
			di.qty_sheet,
			mic3.id_bentuk,
			mic3.total_weight,
			ti.tanggal AS tanggal_incoming,
			riad.id_rec_inv_ap,
			tpo.matauang,
			COALESCE(rtd.total_retur_kg, 0) AS qty_already_retur_kg,
			COALESCE(rtd.total_retur_sheet, 0) AS qty_already_retur_sheet
		', FALSE);
		$this->db->from('tr_receive_invoice_ap_detail riad');
		$this->db->join('tr_incoming ti', 'ti.id_incoming = riad.id_incoming');
		$this->db->join('dt_incoming di', 'di.id_incoming = ti.id_incoming');
		$this->db->join('dt_trans_po dtp', 'dtp.id_dt_po = di.id_dt_po');
		$this->db->join('ms_inventory_category3 mic3', 'mic3.id_category3 = dtp.idmaterial', 'left');
		$this->db->join('tr_purchase_order tpo', 'tpo.no_po = dtp.no_po', 'left');
		$this->db->join("
			(SELECT 
				rtd_inner.id_detail_po,
				COALESCE(rtd_inner.lotno, '') AS lotno_grp,
				SUM(rtd_inner.jumlah_retur) AS total_retur_kg,
				SUM(rtd_inner.qty_sheet_retur) AS total_retur_sheet
			FROM dt_retur_pembelian rtd_inner
			JOIN tr_retur_pembelian rth ON rth.no_surat = rtd_inner.id_header
			WHERE rth.deleted_by IS NULL {$exclude_filter}
			GROUP BY rtd_inner.id_detail_po, COALESCE(rtd_inner.lotno, '')
			) rtd", "rtd.id_detail_po = dtp.id_dt_po AND (rtd.lotno_grp = COALESCE(di.lotno, '') OR di.lotno IS NULL)", 'left');
		$this->db->where('riad.id_rec_inv_ap', $id_rec_inv_ap);
		return $this->db->get()->result();
	}
}

