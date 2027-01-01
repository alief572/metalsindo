<?php defined('BASEPATH') || exit('No direct script access allowed');

require_once APPPATH . 'helpers/acc_nomor_helper.php';

/*
 * Jurnal otomatis saat pembuatan Invoice Uang Muka (wt_invoicing/spk_marketing -> SaveNewInvoice).
 *
 * Template JV023 "Pembuatan Invoice Down Payment" (jenis_trans: INVOICE_DP):
 *   param 1 (D) : 1102-01-01 ACCOUNT RECEIVABLE - IDR = Total Invoice (DPP + PPN)
 *   param 2 (K) : 2108-01-03 VALUE ADDED TAX - OUT    = Nilai PPN
 *   param 3 (K) : 2105-01-01 ADVANCE SALES            = DPP
 */
class Wt_invoicing_dp_jurnal_model extends CI_Model
{
	use Acc_nomor_jurnal;

	const TPL_INVOICE_DP = 'JV023';
	const JENIS_TRANS    = 'INVOICE_DP';

	/**
	 * Validasi template JV023 dan siapkan baris jurnal sebelum SaveNewInvoice disimpan.
	 *
	 * @param array $invoice Data invoice uang muka (no_invoice, no_surat, tgl_invoice, id_customer, dpp, nilai_ppn, nilai_invoice)
	 * @return array [ok, skip, message, ...]
	 */
	public function siapkan($invoice)
	{
		if (empty($invoice) || empty($invoice['no_invoice'])) {
			return $this->fail('Data invoice uang muka tidak lengkap untuk jurnal JV023.');
		}

		$tpl = $this->coa_template(self::TPL_INVOICE_DP);
		if (!$tpl['ok']) {
			return $tpl;
		}
		$coa = $tpl['coa'];

		$tgl = (!empty($invoice['tgl_invoice']) && strtotime($invoice['tgl_invoice']) !== false)
			? date('Y-m-d', strtotime($invoice['tgl_invoice']))
			: date('Y-m-d');

		$dpp   = (int) round((float) (isset($invoice['dpp']) ? $invoice['dpp'] : 0));
		$ppn   = (int) round((float) (isset($invoice['nilai_ppn']) ? $invoice['nilai_ppn'] : 0));
		$total = (int) round((float) (isset($invoice['nilai_invoice']) ? $invoice['nilai_invoice'] : 0));
		if ($total <= 0) {
			$total = $dpp + $ppn;
		}
		if ($total <= 0) {
			return $this->fail('Nilai Invoice Uang Muka harus lebih besar dari 0 untuk jurnal JV023.');
		}
		if (($dpp + $ppn) !== $total) {
			if (($total - $ppn) >= 0) {
				$dpp = $total - $ppn;
			} else {
				$ppn = $total - $dpp;
			}
		}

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
		$ket      = mb_substr('Invoice Uang Muka ' . $nama_cust . ' No ' . $no_surat, 0, 350);
		$reff     = substr((string) $invoice['no_invoice'], 0, 25);

		$lines = array();
		$this->add_line($lines, $coa[1], $ket . ' - Piutang',       $total, 0);
		$this->add_line($lines, $coa[2], $ket . ' - PPN Keluaran',  0, $ppn);
		$this->add_line($lines, $coa[3], $ket . ' - Advance Sales', 0, $dpp);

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
			'total'         => $total,
			'lines'         => $lines,
		);
	}

	/**
	 * Tulis acc_javh + acc_jurnal dari hasil siapkan(). Dipanggil setelah commit SaveNewInvoice.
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
					'jenis_jurnal'  => self::TPL_INVOICE_DP,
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
	 * Ambil COA parameter 1..3 dari template JV023 dan validasi ke COA level 5.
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
		for ($p = 1; $p <= 3; $p++) {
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

	/**
	 * Identifikasi COA Account Receivable agar ikut dicatat ke tr_kartu_piutang.
	 */
	protected function ar_coas($nos)
	{
		$nos = array_values(array_unique(array_filter(array_map('strval', $nos), 'strlen')));
		$out = array();
		if (!$nos) {
			return $out;
		}
		foreach ($this->db->select('no_perkiraan, nama')->where_in('no_perkiraan', $nos)->get('acc_master_coa')->result() as $c) {
			$nama = strtoupper(trim((string) $c->nama));
			if (strpos($nama, 'ACCOUNT RECEIVABLE') !== false || in_array($c->no_perkiraan, array('1102-01-01', '1104-01-01'), true)) {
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
