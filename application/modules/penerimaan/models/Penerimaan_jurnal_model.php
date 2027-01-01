<?php defined('BASEPATH') || exit('No direct script access allowed');

require_once APPPATH . 'helpers/acc_nomor_helper.php';

/*
 * Jurnal otomatis saat simpan Penerimaan Invoice (penerimaan/modal_detail_invoice -> save_penerimaan).
 *
 * Template BUM001 "Input Penerimaan Invoice Down Payment" (jenis_trans: PENERIMAAN):
 *   param 1 (D) : 1101-02-07 Bank (atau COA bank yang dipilih user) = Penerimaan Bank
 *   param 2 (D) : 7401-01-03 ADM BANK CHARGE                       = Biaya Administrasi
 *   param 3 (K) : 1102-01-01 ACCOUNT RECEIVABLE - IDR              = Nilai bayar per invoice
 *
 * Jika terdapat lebih dari satu invoice, baris Account Receivable (param 3) dicatat per invoice
 * dengan no_reff = no_invoice masing-masing, dan setiap baris COA Account Receivable ikut dicatat
 * ke tr_kartu_piutang.
 */
class Penerimaan_jurnal_model extends CI_Model
{
	use Acc_nomor_jurnal;

	const TPL_PENERIMAAN = 'BUM001';
	const JENIS_TRANS    = 'PENERIMAAN';

	/**
	 * Validasi template BUM001 dan siapkan baris jurnal sebelum save_penerimaan disimpan.
	 *
	 * @param array $payload Data penerimaan & daftar invoice yang dibayar
	 * @return array [ok, skip, message, ...]
	 */
	public function siapkan($payload)
	{
		if (empty($payload) || empty($payload['kd_pembayaran'])) {
			return $this->fail('Data penerimaan tidak lengkap untuk jurnal BUM001.');
		}

		$tpl = $this->coa_template(self::TPL_PENERIMAAN);
		if (!$tpl['ok']) {
			return $tpl;
		}
		$coa = $tpl['coa'];

		$tgl = (!empty($payload['tgl_pembayaran']) && strtotime($payload['tgl_pembayaran']) !== false)
			? date('Y-m-d', strtotime($payload['tgl_pembayaran']))
			: date('Y-m-d');

		$kd_bank = trim((string) (isset($payload['kd_bank']) ? $payload['kd_bank'] : ''));
		$coa_bank = $kd_bank !== '' ? $kd_bank : $coa[1];
		$coa_adm  = $coa[2];
		$coa_ar   = $coa[3];

		$check_nos = array($coa_bank, $coa_adm, $coa_ar);
		$biaya_pph = (int) round((float) (isset($payload['biaya_pph']) ? $payload['biaya_pph'] : 0));
		$coa_pph   = trim((string) (isset($payload['jenis_pph']) ? $payload['jenis_pph'] : ''));
		if ($biaya_pph !== 0) {
			if ($coa_pph === '' || $coa_pph === '0') {
				return $this->fail('Jenis PPH belum dipilih untuk jurnal BUM001.');
			}
			$check_nos[] = $coa_pph;
		}

		$pakai_lebih  = (int) round((float) (isset($payload['pakai_lebih_bayar']) ? $payload['pakai_lebih_bayar'] : 0));
		$tambah_lebih = (int) round((float) (isset($payload['tambah_lebih_bayar']) ? $payload['tambah_lebih_bayar'] : 0));
		$coa_lebih    = '2109-02-01';
		if ($pakai_lebih !== 0 || $tambah_lebih !== 0) {
			$check_nos[] = $coa_lebih;
		}

		$ok_coas = $this->coa_level5($check_nos);
		if (!isset($ok_coas[$coa_bank])) {
			return $this->fail('COA Bank (' . $coa_bank . ') tidak valid / tidak ada di COA level 5.');
		}
		if ($biaya_pph !== 0 && !isset($ok_coas[$coa_pph])) {
			return $this->fail('COA PPH (' . $coa_pph . ') tidak ada di COA level 5.');
		}
		if (($pakai_lebih !== 0 || $tambah_lebih !== 0) && !isset($ok_coas[$coa_lebih])) {
			return $this->fail('COA Lebih Bayar (' . $coa_lebih . ') tidak ada di COA level 5.');
		}

		$kd_bayar    = (string) $payload['kd_pembayaran'];
		$id_customer = trim((string) (isset($payload['id_customer']) ? $payload['id_customer'] : ''));
		$nama_cust   = trim((string) (isset($payload['nama_customer']) ? $payload['nama_customer'] : $id_customer));
		$ket_bayar   = trim((string) (isset($payload['keterangan']) ? $payload['keterangan'] : ''));

		$ket_header = 'Penerimaan ' . $kd_bayar . ' A/N ' . $nama_cust;
		if ($ket_bayar !== '') {
			$ket_header .= ' (' . $ket_bayar . ')';
		}
		$ket_header = mb_substr($ket_header, 0, 350);

		$jumlah_bank = (int) round((float) (isset($payload['jumlah_bank']) ? $payload['jumlah_bank'] : 0));
		$biaya_adm   = (int) round((float) (isset($payload['biaya_adm']) ? $payload['biaya_adm'] : 0));

		$lines = array();
		$this->add_line($lines, $coa_bank, $ket_header, $jumlah_bank, 0, $kd_bayar);
		$this->add_line($lines, $coa_adm,  $ket_header . ' - Biaya Administrasi', $biaya_adm, 0, $kd_bayar);
		if ($biaya_pph > 0) {
			$this->add_line($lines, $coa_pph, $ket_header . ' - PPH', $biaya_pph, 0, $kd_bayar);
		}
		if ($pakai_lebih > 0) {
			$this->add_line($lines, $coa_lebih, $ket_header . ' - Pakai Lebih Bayar', $pakai_lebih, 0, $kd_bayar);
		}

		$invoices = isset($payload['invoices']) && is_array($payload['invoices']) ? $payload['invoices'] : array();
		foreach ($invoices as $inv) {
			$no_inv   = trim((string) (isset($inv['no_invoice']) ? $inv['no_invoice'] : ''));
			$no_surat = trim((string) (isset($inv['no_surat']) ? $inv['no_surat'] : ''));
			$bayar    = (int) round((float) (isset($inv['bayar']) ? $inv['bayar'] : 0));
			if ($no_inv === '' || $bayar <= 0) {
				continue;
			}
			$label_inv = $no_surat !== '' ? ($no_surat . ' (' . $no_inv . ')') : $no_inv;
			$ket_inv   = mb_substr('Penerimaan Invoice ' . $label_inv . ' A/N ' . $nama_cust . ($ket_bayar !== '' ? ' - ' . $ket_bayar : ''), 0, 350);
			$this->add_line($lines, $coa_ar, $ket_inv, 0, $bayar, $no_inv);
		}

		if ($tambah_lebih > 0) {
			$this->add_line($lines, $coa_lebih, $ket_header . ' - Lebih Bayar', 0, $tambah_lebih, $kd_bayar);
		}

		$sum_d = 0;
		$sum_k = 0;
		foreach ($lines as $l) {
			$sum_d += $l['debet'];
			$sum_k += $l['kredit'];
		}
		if ($sum_d <= 0 || $sum_k <= 0) {
			return $this->fail('Nominal jurnal BUM001 tidak boleh 0.');
		}
		if ($sum_d !== $sum_k) {
			return $this->fail('Jurnal BUM001 tidak seimbang (Debet ' . number_format($sum_d) . ' != Kredit ' . number_format($sum_k) . ').');
		}

		$ar_coas = $this->ar_coas(array_column($lines, 'coa'));
		foreach ($lines as $idx => $line) {
			$lines[$idx]['is_ar'] = isset($ar_coas[$line['coa']]);
		}

		return array(
			'ok'            => true,
			'skip'          => false,
			'message'       => '',
			'kd_pembayaran' => $kd_bayar,
			'tgl'           => $tgl,
			'ket'           => $ket_header,
			'nocust'        => substr($id_customer, 0, 15),
			'id_customer'   => $id_customer,
			'nama_customer' => $nama_cust,
			'total'         => $sum_d,
			'lines'         => $lines,
		);
	}

	/**
	 * Tulis acc_jarh + acc_jurnal + tr_kartu_piutang dari hasil siapkan().
	 */
	public function simpan($prep, $user)
	{
		if (empty($prep['ok']) || !empty($prep['skip'])) {
			return array('ok' => true, 'nomor' => '', 'message' => '');
		}

		$tgl   = $prep['tgl'];
		$now   = date('Y-m-d H:i:s');
		$nomor = $this->get_Nomor_Jurnal_BUM('101', $tgl);
		if (empty($nomor)) {
			return array('ok' => false, 'nomor' => '', 'message' => 'Gagal membuat nomor jurnal BUM.');
		}

		$rows         = array();
		$piutang_rows = array();
		foreach ($prep['lines'] as $l) {
			$reff = substr((string) $l['reff'], 0, 25);
			$rows[] = array(
				'tipe'         => 'BUM',
				'nomor'        => $nomor,
				'tanggal'      => $tgl,
				'no_perkiraan' => $l['coa'],
				'keterangan'   => mb_substr($l['ket'], 0, 350),
				'jenis_trans'  => self::JENIS_TRANS,
				'no_reff'      => $reff,
				'debet'        => $l['debet'],
				'kredit'       => $l['kredit'],
				'nocust'       => $prep['nocust'],
				'stspos'       => '0',
				'created_on'   => $now,
				'created_by'   => substr((string) $user, 0, 255),
			);

			if (!empty($l['is_ar'])) {
				$piutang_rows[] = array(
					'tipe'          => 'BUM',
					'nomor'         => $nomor,
					'tanggal'       => $tgl,
					'no_perkiraan'  => $l['coa'],
					'keterangan'    => mb_substr($l['ket'], 0, 150),
					'jenis_trans'   => self::JENIS_TRANS,
					'no_reff'       => $reff,
					'debet'         => $l['debet'],
					'kredit'        => $l['kredit'],
					'nocust'        => $prep['nocust'],
					'stspos'        => '0',
					'jenis_jurnal'  => self::TPL_PENERIMAAN,
					'id_customer'   => $prep['id_customer'],
					'nama_customer' => $prep['nama_customer'],
				);
			}
		}

		$header = array(
			'nomor'         => $nomor,
			'kd_pembayaran' => substr((string) $prep['kd_pembayaran'], 0, 50),
			'tgl'           => $tgl,
			'jml'           => $prep['total'],
			'kdcab'         => '101',
			'jenis_reff'    => 'BUM',
			'no_reff'       => substr((string) $prep['kd_pembayaran'], 0, 50),
			'customer'      => mb_substr($prep['nama_customer'], 0, 30),
			'terima_dari'   => mb_substr($prep['nama_customer'], 0, 350),
			'jenis_ar'      => 'V',
			'note'          => $prep['ket'],
			'valid'         => '1',
			'tgl_valid'     => $tgl,
			'user_id'       => substr((string) $user, 0, 20),
			'tgl_invoice'   => $tgl,
			'ho_valid'      => '',
			'batal'         => '0',
		);

		if (!$this->db->insert('acc_jarh', $header)) {
			return array('ok' => false, 'nomor' => '', 'message' => 'Gagal menyimpan header jurnal BUM.');
		}
		if (!$this->db->insert_batch('acc_jurnal', $rows)) {
			$this->db->where(array('nomor' => $nomor, 'tipe' => 'BUM'))->delete('acc_jurnal');
			$this->db->where('nomor', $nomor)->delete('acc_jarh');
			return array('ok' => false, 'nomor' => '', 'message' => 'Gagal menyimpan detail jurnal BUM.');
		}
		if (!empty($piutang_rows) && $this->db->table_exists('tr_kartu_piutang')) {
			$this->db->insert_batch('tr_kartu_piutang', $piutang_rows);
		}

		return array('ok' => true, 'nomor' => $nomor, 'message' => '');
	}

	protected function add_line(&$lines, $coa, $ket, $debet, $kredit, $reff = '')
	{
		$debet  = (int) $debet;
		$kredit = (int) $kredit;
		if ($debet === 0 && $kredit === 0) {
			return;
		}
		$lines[] = array(
			'coa'    => $coa,
			'ket'    => $ket,
			'debet'  => $debet,
			'kredit' => $kredit,
			'reff'   => $reff,
		);
	}

	/**
	 * Ambil COA parameter 1..3 dari template BUM001 dan validasi ke COA level 5.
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

	/**
	 * Ambil header & detail jurnal BUM berdasarkan kd_pembayaran untuk halaman view & print.
	 *
	 * @param string $kd_bayar
	 * @return array ['headers' => array, 'details' => array]
	 */
	public function get_jurnal_by_pembayaran($kd_bayar)
	{
		$kd_bayar = trim((string) $kd_bayar);
		if ($kd_bayar === '') {
			return array('headers' => array(), 'details' => array());
		}

		$headers = $this->db->from('acc_jarh')
			->group_start()
			->where('kd_pembayaran', $kd_bayar)
			->or_where('no_reff', $kd_bayar)
			->group_end()
			->where("IFNULL(batal, '0') !=", '1', false)
			->order_by('tgl', 'DESC')
			->order_by('nomor', 'DESC')
			->get()->result();

		$details = array();
		if (!empty($headers)) {
			$nomors = array();
			foreach ($headers as $h) {
				$nomors[] = $h->nomor;
			}
			$details = $this->db->select('j.*, c.nama AS nama_perkiraan')
				->from('acc_jurnal j')
				->join('acc_master_coa c', 'c.no_perkiraan = j.no_perkiraan', 'left')
				->where('j.tipe', 'BUM')
				->where_in('j.nomor', $nomors)
				->order_by('j.nomor', 'ASC')
				->order_by('j.debet', 'DESC')
				->order_by('j.id', 'ASC')
				->get()->result();
		} else {
			$details = $this->db->select('j.*, c.nama AS nama_perkiraan')
				->from('acc_jurnal j')
				->join('acc_master_coa c', 'c.no_perkiraan = j.no_perkiraan', 'left')
				->where('j.tipe', 'BUM')
				->where('j.no_reff', $kd_bayar)
				->order_by('j.nomor', 'ASC')
				->order_by('j.debet', 'DESC')
				->order_by('j.id', 'ASC')
				->get()->result();
		}

		return array('headers' => $headers, 'details' => $details);
	}
}
