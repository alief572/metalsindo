<?php defined('BASEPATH') || exit('No direct script access allowed');

require_once APPPATH . 'helpers/acc_nomor_helper.php';

/*
 * Jurnal otomatis saat pembuatan Invoice Pelunasan dari DO (wt_invoicing/createInvoicedo -> SaveNewInvoice).
 *
 * Template JV026 "Invoice Pelunasan" (jenis_trans: INVOICE):
 *   param 1 (D) : 1102-01-01 ACCOUNT RECEIVABLE - IDR    = Nilai Invoice (DPP + PPN) -> masuk tr_kartu_piutang
 *   param 2 (D) : 2105-01-01 ADVANCE SALES               = DPP Uang Muka (jika persentase < 100 / total > dpp)
 *   param 3 (K) : 1109-01-06 PREPAID VALUE ADDED TAX     = Nilai PPN
 *   param 4 (K) : 4101-01-01 SALES PRODUCT               = Total Penjualan (DPP + Advance Sales)
 *   param 5 (D) : 5103-01-01 COST OF GOODS SOLD          = Total HPP DO
 *   param 6 (K) : 1105-03-03 FINISHED GOODS IN CUSTOMER  = Total HPP DO
 */
class Wt_invoicing_do_jurnal_model extends CI_Model
{
	use Acc_nomor_jurnal;

	const TPL_INVOICE_DO = 'JV026';
	const JENIS_TRANS    = 'INVOICE';

	/**
	 * Validasi template JV026 dan siapkan baris jurnal sebelum SaveNewInvoice disimpan.
	 *
	 * @param array $invoice Data invoice DO (no_invoice, no_surat, tgl_invoice, id_customer, id_do, total, dpp, nilai_ppn, nilai_invoice)
	 * @return array [ok, skip, message, ...]
	 */
	public function siapkan($invoice)
	{
		if (empty($invoice) || empty($invoice['no_invoice'])) {
			return $this->fail('Data invoice DO tidak lengkap untuk jurnal JV026.');
		}

		$tpl = $this->coa_template(self::TPL_INVOICE_DO);
		if (!$tpl['ok']) {
			return $tpl;
		}
		$coa = $tpl['coa'];

		$tgl = (!empty($invoice['tgl_invoice']) && strtotime($invoice['tgl_invoice']) !== false)
			? date('Y-m-d', strtotime($invoice['tgl_invoice']))
			: date('Y-m-d');

		$dpp        = (int) round((float) (isset($invoice['dpp']) ? $invoice['dpp'] : 0));
		$ppn        = (int) round((float) (isset($invoice['nilai_ppn']) ? $invoice['nilai_ppn'] : 0));
		$nilai_inv  = (int) round((float) (isset($invoice['nilai_invoice']) ? $invoice['nilai_invoice'] : 0));
		$total_prod = (int) round((float) (isset($invoice['total']) ? $invoice['total'] : 0));

		if ($nilai_inv <= 0) {
			$nilai_inv = $dpp + $ppn;
		}
		if ($nilai_inv <= 0) {
			return $this->fail('Nilai Invoice DO harus lebih besar dari 0 untuk jurnal JV026.');
		}
		if (($dpp + $ppn) !== $nilai_inv) {
			if (($nilai_inv - $ppn) >= 0) {
				$dpp = $nilai_inv - $ppn;
			} else {
				$ppn = $nilai_inv - $dpp;
			}
		}

		$dp_dpp = ($total_prod > $dpp && $dpp > 0) ? ($total_prod - $dpp) : 0;
		$sales  = $dpp + $dp_dpp;

		$id_do = trim((string) (isset($invoice['id_do']) ? $invoice['id_do'] : ''));
		$hpp   = $this->hitung_hpp_do($id_do);

		$id_customer = trim((string) (isset($invoice['id_customer']) ? $invoice['id_customer'] : ''));
		$nama_cust   = $id_customer;
		if ($id_customer !== '') {
			$cust = $this->db->select('name_customer')
				->from('master_customers')
				->where('id_customer', $id_customer)
				->limit(1)
				->get()->row_array();
			if ($cust && trim((string) $cust['name_customer']) !== '') {
				$nama_cust = trim((string) $cust['name_customer']);
			}
		}

		$no_surat = !empty($invoice['no_surat']) ? (string) $invoice['no_surat'] : (string) $invoice['no_invoice'];
		$ket      = mb_substr('Invoicing ' . $nama_cust . ' No ' . $no_surat, 0, 350);
		$reff     = substr((string) $invoice['no_invoice'], 0, 25);

		$lines = array();
		$this->add_line($lines, $coa[1], $ket . ' - Piutang',       $nilai_inv, 0);
		$this->add_line($lines, $coa[2], $ket . ' - Advance Sales', $dp_dpp,    0);
		$this->add_line($lines, $coa[3], $ket . ' - PPN',           0,          $ppn);
		$this->add_line($lines, $coa[4], $ket . ' - Sales Product', 0,          $sales);
		if ($hpp > 0) {
			$this->add_line($lines, $coa[5], $ket . ' - COGS',           $hpp, 0);
			$this->add_line($lines, $coa[6], $ket . ' - FG In Customer', 0,    $hpp);
		}

		$ar_coas = $this->ar_coas(array_column($lines, 'coa'));
		foreach ($lines as $idx => $line) {
			$lines[$idx]['is_ar'] = isset($ar_coas[$line['coa']]);
		}

		return array(
			'ok'            => true,
			'skip'          => false,
			'message'       => '',
			'tgl'           => $tgl,
			'ket'           => $ket,
			'reff'          => $reff,
			'nocust'        => substr($id_customer, 0, 15),
			'id_customer'   => $id_customer,
			'nama_customer' => $nama_cust,
			'total'         => $nilai_inv + $dp_dpp + $hpp,
			'lines'         => $lines,
		);
	}

	/**
	 * Tulis acc_javh + acc_jurnal + tr_kartu_piutang dari hasil siapkan().
	 */
	public function simpan($prep, $user)
	{
		if (empty($prep['ok']) || !empty($prep['skip'])) {
			return array('ok' => true, 'nomor' => '', 'message' => '');
		}

		$tgl   = $prep['tgl'];
		$now   = date('Y-m-d H:i:s');
		$nomor = $this->get_Nomor_Jurnal_Sales('101', $tgl);
		if (empty($nomor)) {
			return array('ok' => false, 'nomor' => '', 'message' => 'Gagal membuat nomor jurnal.');
		}

		$rows         = array();
		$piutang_rows = array();
		foreach ($prep['lines'] as $l) {
			$rows[] = array(
				'tipe'         => 'JV',
				'nomor'        => $nomor,
				'tanggal'      => $tgl,
				'no_perkiraan' => $l['coa'],
				'keterangan'   => mb_substr($l['ket'], 0, 350),
				'jenis_trans'  => self::JENIS_TRANS,
				'no_reff'      => $prep['reff'],
				'debet'        => $l['debet'],
				'kredit'       => $l['kredit'],
				'nocust'       => $prep['nocust'],
				'stspos'       => '0',
				'created_on'   => $now,
				'created_by'   => substr((string) $user, 0, 255),
			);

			if (!empty($l['is_ar'])) {
				$piutang_rows[] = array(
					'tipe'          => 'JV',
					'nomor'         => $nomor,
					'tanggal'       => $tgl,
					'no_perkiraan'  => $l['coa'],
					'keterangan'    => mb_substr($l['ket'], 0, 150),
					'jenis_trans'   => self::JENIS_TRANS,
					'no_reff'       => $prep['reff'],
					'debet'         => $l['debet'],
					'kredit'        => $l['kredit'],
					'nocust'        => $prep['nocust'],
					'stspos'        => '0',
					'jenis_jurnal'  => self::TPL_INVOICE_DO,
					'id_customer'   => $prep['id_customer'],
					'nama_customer' => $prep['nama_customer'],
				);
			}
		}

		$header = array(
			'nomor'      => $nomor,
			'tgl'        => $tgl,
			'jml'        => $prep['total'],
			'koreksi_no' => '-',
			'kdcab'      => '101',
			'jenis'      => 'V',
			'keterangan' => $prep['ket'],
			'bulan'      => (int) date('n', strtotime($tgl)),
			'tahun'      => (int) date('Y', strtotime($tgl)),
			'user_id'    => substr((string) $user, 0, 20),
			'memo'       => '',
		);
		if (!$this->db->insert('acc_javh', $header)) {
			return array('ok' => false, 'nomor' => '', 'message' => 'Gagal menyimpan header jurnal.');
		}
		if (!$this->db->insert_batch('acc_jurnal', $rows)) {
			$this->db->where(array('nomor' => $nomor, 'tipe' => 'JV'))->delete('acc_jurnal');
			$this->db->where('nomor', $nomor)->delete('acc_javh');
			return array('ok' => false, 'nomor' => '', 'message' => 'Gagal menyimpan detail jurnal.');
		}
		if (!empty($piutang_rows) && $this->db->table_exists('tr_kartu_piutang')) {
			$this->db->insert_batch('tr_kartu_piutang', $piutang_rows);
		}

		return array('ok' => true, 'nomor' => $nomor, 'message' => '');
	}

	/**
	 * Hitung total HPP barang DO dari dt_delivery_order_child (qty_in > 0 ? qty_in : weight_mat) x costbook.
	 */
	protected function hitung_hpp_do($id_do)
	{
		if ($id_do === '') {
			return 0;
		}
		$items = $this->db->select('id_stock, id_material, qty_in, weight_mat')
			->from('dt_delivery_order_child')
			->where('id_delivery_order', $id_do)
			->get()->result_array();
		if (empty($items)) {
			return 0;
		}

		$hpp = 0;
		foreach ($items as $it) {
			$berat = (float) $it['qty_in'] > 0 ? (float) $it['qty_in'] : (float) $it['weight_mat'];
			if ($berat <= 0) {
				continue;
			}
			$per_kg = $this->harga_per_kg((int) $it['id_stock'], (string) $it['id_material']);
			if ($per_kg > 0) {
				$hpp += (int) round($berat * $per_kg);
			}
		}
		return $hpp;
	}

	protected function harga_per_kg($id_stock, $id_material)
	{
		if ($id_stock > 0) {
			$st = $this->db->select('costbook')
				->from('stock_material')
				->where('id_stock', $id_stock)
				->limit(1)
				->get()->row_array();
			if ($st && (float) $st['costbook'] > 0) {
				return (float) $st['costbook'];
			}
		}
		if ($id_material !== '') {
			$cb = $this->db->select('nilai_costbook')
				->from('ms_costbook')
				->where('id_category3', $id_material)
				->limit(1)
				->get()->row_array();
			if ($cb && (float) $cb['nilai_costbook'] > 0) {
				return (float) $cb['nilai_costbook'];
			}
		}
		return 0.0;
	}

	protected function add_line(&$lines, $coa, $ket, $debet, $kredit)
	{
		$debet  = (int) $debet;
		$kredit = (int) $kredit;
		if ($debet === 0 && $kredit === 0) {
			return;
		}
		$lines[] = array('coa' => $coa, 'ket' => $ket, 'debet' => $debet, 'kredit' => $kredit);
	}

	/**
	 * Ambil COA parameter 1..6 dari template JV026 dan validasi ke COA level 5.
	 */
	protected function coa_template($kode)
	{
		$tpl = $this->db->query(
			'SELECT no_perkiraan, parameter_no FROM acc_master_oto_jurnal_detail WHERE kode_master_jurnal = ?',
			array($kode)
		)->result_array();

		$coa = array();
		foreach ($tpl as $t) {
			$coa[(int) $t['parameter_no']] = $t['no_perkiraan'];
		}
		for ($p = 1; $p <= 6; $p++) {
			if (empty($coa[$p])) {
				return $this->fail('Template jurnal ' . $kode . ' belum lengkap (parameter ' . $p . ') di Master Jurnal.');
			}
		}

		$ok = $this->coa_level5(array_values($coa));
		foreach ($coa as $p => $c) {
			if (!isset($ok[$c])) {
				return $this->fail('COA ' . $c . ' (parameter ' . $p . ' template ' . $kode . ') tidak ada di COA level 5.');
			}
		}

		return array('ok' => true, 'coa' => $coa);
	}

	protected function coa_level5($nos)
	{
		$nos = array_values(array_unique(array_filter(array_map('strval', $nos), 'strlen')));
		$out = array();
		if (!$nos) {
			return $out;
		}
		foreach ($this->db->select('no_perkiraan')->where('level', '5')->where_in('no_perkiraan', $nos)->get('acc_master_coa')->result() as $c) {
			$out[$c->no_perkiraan] = true;
		}
		return $out;
	}

	protected function ar_coas($nos)
	{
		$nos = array_values(array_unique(array_filter(array_map('strval', $nos), 'strlen')));
		$out = array();
		if (!$nos) {
			return $out;
		}
		foreach ($this->db->select('no_perkiraan, nama')->where_in('no_perkiraan', $nos)->get('acc_master_coa')->result() as $c) {
			$nama = strtoupper(trim((string) $c->nama));
			if (strpos($nama, 'ACCOUNT RECEIVABLE') !== false || in_array($c->no_perkiraan, array('1102-01-01', '1102-01-02', '1104-01-01'), true)) {
				$out[$c->no_perkiraan] = true;
			}
		}
		return $out;
	}

	protected function fail($message)
	{
		return array('ok' => false, 'message' => $message);
	}
}
