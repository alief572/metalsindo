<?php defined('BASEPATH') || exit('No direct script access allowed');

require_once APPPATH . 'helpers/acc_nomor_helper.php';

/*
 * Jurnal otomatis saat pembuatan Delivery Order (delivery_order/addHeader -> SaveNewHeader).
 *
 * Template JV024 "Pembuatan DO" (jenis_trans: DELIVERY_ORDER):
 *   param 1 (D) : 1105-03-02 FINISHED GOODS IN TRANSIT
 *   param 2 (K) : 1105-03-01 INVENTORY - FINISHED GOODS
 *
 * Nilai jurnal = SUM(berat kirim x costbook per kg).
 * Costbook diambil dari stock_material.costbook berdasarkan id_stock, dengan fallback ke ms_costbook.nilai_costbook.
 */
class Delivery_order_jurnal_model extends CI_Model
{
	use Acc_nomor_jurnal;

	const TPL_DO      = 'JV024';
	const JENIS_TRANS = 'DELIVERY_ORDER';

	/**
	 * Validasi template JV024 & nilai costbook sebelum SaveNewHeader disimpan.
	 *
	 * @param array $headerData Data header DO (id_delivery_order, no_surat, tgl_delivery_order, id_customer, nama_customer)
	 * @param array $items      Gabungan detail DO (id_stock, id_material, nm_material, weight_mat, weight)
	 * @return array [ok, skip, message, ...]
	 */
	public function siapkan($headerData, $items)
	{
		if (empty($headerData) || empty($headerData['id_delivery_order'])) {
			return $this->fail('Data Delivery Order tidak lengkap untuk jurnal JV024.');
		}
		if (empty($items) || !is_array($items)) {
			return $this->fail('Detail item Delivery Order kosong, jurnal JV024 tidak bisa dibuat.');
		}

		$tpl = $this->coa_template(self::TPL_DO);
		if (!$tpl['ok']) {
			return $tpl;
		}
		$coa = $tpl['coa'];

		$tgl = (!empty($headerData['tgl_delivery_order']) && strtotime($headerData['tgl_delivery_order']) !== false)
			? date('Y-m-d', strtotime($headerData['tgl_delivery_order']))
			: date('Y-m-d');

		$total_nilai = 0;
		foreach ($items as $item) {
			$berat = (float) (isset($item['weight_mat']) && (float) $item['weight_mat'] > 0
				? $item['weight_mat']
				: (isset($item['weight']) ? $item['weight'] : 0));
			if ($berat <= 0) {
				continue;
			}

			$id_stock = isset($item['id_stock']) ? (int) $item['id_stock'] : 0;
			$id_mat   = trim((string) (isset($item['id_material']) ? $item['id_material'] : ''));
			$nm_mat   = trim((string) (isset($item['nm_material']) ? $item['nm_material'] : $id_mat));

			$per_kg = $this->harga_per_kg($id_stock, $id_mat, $nm_mat);
			if (!$per_kg['ok']) {
				return $per_kg;
			}

			$total_nilai += (int) round($berat * $per_kg['per_kg']);
		}

		if ($total_nilai <= 0) {
			return $this->fail('Nilai persediaan Delivery Order harus lebih besar dari 0 untuk jurnal JV024.');
		}

		$id_do     = (string) $headerData['id_delivery_order'];
		$no_surat  = !empty($headerData['no_surat']) ? (string) $headerData['no_surat'] : $id_do;
		$nama_cust = trim((string) (isset($headerData['nama_customer']) ? $headerData['nama_customer'] : ''));
		$id_cust   = trim((string) (isset($headerData['id_customer']) ? $headerData['id_customer'] : ''));

		$ket  = mb_substr('Delivery Order ' . $no_surat . ' (' . $id_do . ')' . ($nama_cust !== '' ? ' - ' . $nama_cust : ''), 0, 350);
		$reff = substr($id_do, 0, 25);

		$lines = array(
			array('coa' => $coa[1], 'ket' => $ket . ' - FG In Transit', 'debet' => $total_nilai, 'kredit' => 0),
			array('coa' => $coa[2], 'ket' => $ket . ' - Inventory FG',  'debet' => 0,            'kredit' => $total_nilai),
		);

		return array(
			'ok'      => true,
			'skip'    => false,
			'message' => '',
			'tgl'     => $tgl,
			'ket'     => $ket,
			'reff'    => $reff,
			'nocust'  => substr($id_cust, 0, 15),
			'total'   => $total_nilai,
			'lines'   => $lines,
		);
	}

	/**
	 * Tulis acc_javh + acc_jurnal dari hasil siapkan(). Dipanggil setelah commit SaveNewHeader.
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

		$rows = array();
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

		return array('ok' => true, 'nomor' => $nomor, 'message' => '');
	}

	/**
	 * Ambil costbook per kg dari stock_material.costbook, fallback ke ms_costbook.nilai_costbook.
	 */
	protected function harga_per_kg($id_stock, $id_material, $nama_material = '')
	{
		if ($id_stock > 0) {
			$st = $this->db->select('costbook')
				->from('stock_material')
				->where('id_stock', $id_stock)
				->limit(1)
				->get()->row_array();
			if ($st && (float) $st['costbook'] > 0) {
				return array('ok' => true, 'per_kg' => (float) $st['costbook']);
			}
		}

		if ($id_material !== '') {
			$cb = $this->db->select('nilai_costbook')
				->from('ms_costbook')
				->where('id_category3', $id_material)
				->limit(1)
				->get()->row_array();
			if ($cb && (float) $cb['nilai_costbook'] > 0) {
				return array('ok' => true, 'per_kg' => (float) $cb['nilai_costbook']);
			}
		}

		return $this->fail('Costbook pada stock_material (id_stock ' . $id_stock . ') maupun ms_costbook untuk material ' . $nama_material . ' masih 0, jurnal JV024 tidak bisa dibuat.');
	}

	/**
	 * Ambil COA parameter 1 dan 2 dari template JV024, validasi level 5.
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
		if (empty($coa[1]) || empty($coa[2])) {
			return $this->fail('Template jurnal ' . $kode . ' belum lengkap (parameter 1 dan 2) di Master Jurnal.');
		}

		$ok = $this->coa_level5(array($coa[1], $coa[2]));
		foreach (array(1, 2) as $p) {
			if (!isset($ok[$coa[$p]])) {
				return $this->fail('COA ' . $coa[$p] . ' (parameter ' . $p . ' template ' . $kode . ') tidak ada di COA level 5.');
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

	protected function fail($message)
	{
		return array('ok' => false, 'message' => $message);
	}
}
