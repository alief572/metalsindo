<?php defined('BASEPATH') || exit('No direct script access allowed');

require_once APPPATH . 'helpers/acc_nomor_helper.php';

/*
 * Jurnal otomatis saat turunkan SPK Produksi:
 *   - Reguler (Approve_new)     -> template JV019 "Approval Pembuatan SPK Regular (Produksi)" (jenis_trans: SPK_PRODUKSI)
 *       parameter 1 (D) : 1105-02-01 INVENTORY - WORK IN PROCESS
 *       parameter 2 (K) : 1105-01-01 INVENTORY - RAW MATERIAL
 *   - Booking (Approve_Booking) -> template JV021 "Approval SPK Produksi Booking" (jenis_trans: SPK_PRODUKSI)
 *       parameter 1 (D) : 1105-02-01 INVENTORY - WORK IN PROCESS
 *       parameter 2 (K) : 1105-03-01 INVENTORY - FINISHED GOODS
 *
 * Nilai jurnal = berat material yang diturunkan x nilai_costbook dari tabel ms_costbook (berdasarkan id_category3).
 *
 * Tabel acc_javh MyISAM: siapkan() divalidasi sebelum transaksi, simpan() dipanggil setelah commit.
 */
class Spk_produksi_jurnal_model extends CI_Model
{
	use Acc_nomor_jurnal;

	const TPL_REGULER = 'JV019';
	const TPL_BOOKING = 'JV021';
	const JENIS_TRANS = 'SPK_PRODUKSI';

	/**
	 * Siapkan data jurnal (JV019 Reguler / JV021 Booking) sebelum Approval SPK Produksi disimpan.
	 *
	 * @param array  $spk   Baris dt_tr_spk_produksi
	 * @param array  $stock Baris stock_material asal
	 * @param float  $berat Berat material yang diturunkan (kg)
	 * @param string $tgl   Tanggal jurnal (Y-m-d)
	 * @return array [ok, message, ...]
	 */
	public function siapkan($spk, $stock, $berat, $tgl)
	{
		if (empty($spk) || empty($stock)) {
			return $this->fail('Data SPK atau stok material tidak ditemukan untuk jurnal.');
		}
		if (!$tgl || strtotime($tgl) === false) {
			return $this->fail('Tanggal jurnal SPK Produksi tidak valid.');
		}

		$is_booking = !empty($spk['sts_over']);
		$kode       = $is_booking ? self::TPL_BOOKING : self::TPL_REGULER;
		$label      = $is_booking ? 'SPK Produksi Booking' : 'SPK Produksi Reguler';

		$berat = (float) $berat;
		if ($berat <= 0) {
			return $this->fail('Berat material SPK Produksi harus lebih besar dari 0 untuk jurnal.');
		}

		$id_cat = trim((string) (!empty($stock['id_category3']) ? $stock['id_category3'] : (isset($spk['id_material']) ? $spk['id_material'] : '')));
		$per_kg = $this->harga_per_kg($id_cat, $stock['nama_material'], $kode);
		if (!$per_kg['ok']) {
			return $per_kg;
		}

		$nilai = (int) round($berat * $per_kg['per_kg']);
		if ($nilai <= 0) {
			return $this->fail('Nilai persediaan jurnal nol untuk material ' . $stock['nama_material'] . '.');
		}

		$coa = $this->coa_template($kode);
		if (!$coa['ok']) {
			return $coa;
		}

		$no_spk  = !empty($spk['no_surat']) ? (string) $spk['no_surat'] : (string) $spk['id_tr_spk_produksi'];
		$id_tr   = (string) $spk['id_tr_spk_produksi'];
		$lotno   = trim((string) (isset($stock['lotno']) ? $stock['lotno'] : ''));
		$ket     = mb_substr($label . ' ' . $no_spk . ' (' . $id_tr . ') - ' . $stock['nama_material'] . ($lotno !== '' ? ' Lot ' . $lotno : ''), 0, 350);
		$reff    = substr($no_spk, 0, 25);

		return array(
			'ok'         => true,
			'skip'       => false,
			'message'    => '',
			'kode'       => $kode,
			'per_kg'     => $per_kg['per_kg'],
			'debet_coa'  => $coa['debet'],
			'kredit_coa' => $coa['kredit'],
			'nilai'      => $nilai,
			'ket'        => $ket,
			'reff'       => $reff,
		);
	}

	/**
	 * Tulis acc_javh + acc_jurnal dari hasil siapkan(). Dipanggil setelah commit Approve_new.
	 */
	public function simpan($prep, $tgl, $user)
	{
		if (empty($prep['ok']) || !empty($prep['skip'])) {
			return array('ok' => true, 'nomor' => '', 'message' => '');
		}

		$tgl  = date('Y-m-d', strtotime($tgl));
		$now  = date('Y-m-d H:i:s');
		$ket  = $prep['ket'];
		$reff = $prep['reff'];

		$rows = array(
			$this->row($prep['debet_coa'], $ket, $prep['nilai'], 0, $tgl, $reff, $now, $user, self::JENIS_TRANS),
			$this->row($prep['kredit_coa'], $ket, 0, $prep['nilai'], $tgl, $reff, $now, $user, self::JENIS_TRANS),
		);

		$tot_d = array_sum(array_column($rows, 'debet'));
		$tot_k = array_sum(array_column($rows, 'kredit'));
		if ($tot_d !== $tot_k) {
			return array('ok' => false, 'nomor' => '', 'message' => 'Jurnal tidak balance (debet ' . $tot_d . ', kredit ' . $tot_k . ').');
		}

		$nomor = $this->get_Nomor_Jurnal_Sales('101', $tgl);
		if (empty($nomor)) {
			return array('ok' => false, 'nomor' => '', 'message' => 'Gagal membuat nomor jurnal.');
		}

		$header = array(
			'nomor'      => $nomor,
			'tgl'        => $tgl,
			'jml'        => $prep['nilai'],
			'koreksi_no' => '-',
			'kdcab'      => '101',
			'jenis'      => 'V',
			'keterangan' => $ket,
			'bulan'      => (int) date('n', strtotime($tgl)),
			'tahun'      => (int) date('Y', strtotime($tgl)),
			'user_id'    => substr((string) $user, 0, 20),
			'memo'       => '',
		);
		if (!$this->db->insert('acc_javh', $header)) {
			return array('ok' => false, 'nomor' => '', 'message' => 'Gagal menyimpan header jurnal.');
		}
		foreach ($rows as &$r) {
			$r['nomor'] = $nomor;
		}
		unset($r);
		if (!$this->db->insert_batch('acc_jurnal', $rows)) {
			$this->db->where(array('nomor' => $nomor, 'tipe' => 'JV'))->delete('acc_jurnal');
			$this->db->where('nomor', $nomor)->delete('acc_javh');
			return array('ok' => false, 'nomor' => '', 'message' => 'Gagal menyimpan detail jurnal.');
		}

		return array('ok' => true, 'nomor' => $nomor, 'message' => '');
	}

	/**
	 * Ambil harga per kg material dari tabel ms_costbook (nilai_costbook) berdasarkan id_category3.
	 */
	protected function harga_per_kg($id_cat, $nama_material = '', $kode = self::TPL_REGULER)
	{
		if ($id_cat === '') {
			return $this->fail('Kode material (id_category3) kosong, jurnal ' . $kode . ' tidak bisa dibuat.');
		}

		$cb = $this->db->select('nilai_costbook')
			->from('ms_costbook')
			->where('id_category3', $id_cat)
			->limit(1)
			->get()->row_array();

		if ($cb && (float) $cb['nilai_costbook'] > 0) {
			return array('ok' => true, 'per_kg' => (float) $cb['nilai_costbook']);
		}

		return $this->fail('Nilai costbook pada ms_costbook untuk material ' . $id_cat . ($nama_material !== '' ? ' (' . $nama_material . ')' : '') . ' belum diisi / masih 0, jurnal ' . $kode . ' tidak bisa dibuat.');
	}

	/**
	 * Ambil COA debet (parameter 1) dan kredit (parameter 2) dari template, validasi level 5.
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

		$d  = $coa[1];
		$k  = $coa[2];
		$ok = $this->coa_level5(array($d, $k));
		foreach (array($d, $k) as $c) {
			if (!isset($ok[$c])) {
				return $this->fail('COA ' . $c . ' pada template ' . $kode . ' tidak ada di COA level 5.');
			}
		}

		return array('ok' => true, 'debet' => $d, 'kredit' => $k);
	}

	protected function row($coa, $ket, $debet, $kredit, $tgl, $reff, $now, $user, $jenis)
	{
		return array(
			'tipe'         => 'JV',
			'tanggal'      => $tgl,
			'no_perkiraan' => $coa,
			'keterangan'   => $ket,
			'jenis_trans'  => $jenis,
			'no_reff'      => $reff,
			'debet'        => $debet,
			'kredit'       => $kredit,
			'stspos'       => '0',
			'created_on'   => $now,
			'created_by'   => substr((string) $user, 0, 255),
		);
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
