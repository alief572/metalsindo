<?php defined('BASEPATH') || exit('No direct script access allowed');

require_once APPPATH . 'helpers/acc_nomor_helper.php';

/*
 * Jurnal otomatis Incoming Raw Material (template JV002 "Incoming Raw Material Lokal").
 *
 * Template acc_master_oto_jurnal_detail JV002:
 *   parameter 1 (D) : Inventory Raw Material. Satu baris debet per LOT (lotno), no. perkiraan dari template.
 *   parameter 3 (K) : Unbilled Purchase = total semua lot.
 *   parameter 2 (Advance Purchase) tidak dipakai di sini (potongan DP dijurnal di alur Jurnal Unbilled JV005).
 *
 * Nilai per lot = SUM(berat diterima per baris) x harga satuan PO (IDR).
 * Hanya PO Lokal (tr_purchase_order.loi = 'Lokal'). PO Import (template JV007) dilewati sampai modul ROS selesai.
 * Tabel acc_javh MyISAM: bila detail gagal, header dihapus lagi (pola Incoming_dept_jurnal_model).
 */
class Incoming_jurnal_model extends CI_Model
{
	use Acc_nomor_jurnal;

	const KODE_TPL = 'JV002';
	const JENIS    = 'INCOMING';
	const PARAM_INVENTORY = 1;
	const PARAM_UNBILLED  = 3;

	/*
	 * Siapkan baris jurnal sebelum incoming disimpan.
	 * $rows = array(array(id_dt_po, lotno, berat)). $tgl = 'Y-m-d'.
	 * Hasil: array(ok, message, lines => array(array(no_perkiraan, lotno, nilai)), unbilled_coa, total)
	 */
	public function siapkan($rows, $tgl)
	{
		if (!$tgl || strtotime($tgl) === false) {
			return $this->fail('Tanggal incoming tidak valid untuk jurnal.');
		}
		$tpl = $this->db->query(
			'SELECT no_perkiraan, parameter_no FROM acc_master_oto_jurnal_detail WHERE kode_master_jurnal = ?',
			array(self::KODE_TPL)
		)->result_array();
		$coa_tpl = array();
		foreach ($tpl as $t) {
			$coa_tpl[(int) $t['parameter_no']] = $t['no_perkiraan'];
		}
		if (empty($coa_tpl[self::PARAM_INVENTORY]) || empty($coa_tpl[self::PARAM_UNBILLED])) {
			return $this->fail('Template jurnal ' . self::KODE_TPL . ' belum lengkap (parameter 1 dan 3) di Master Jurnal.');
		}
		$inv_coa      = $coa_tpl[self::PARAM_INVENTORY];
		$unbilled_coa = $coa_tpl[self::PARAM_UNBILLED];

		$coa_ok = $this->coa_level5(array($inv_coa, $unbilled_coa));
		foreach (array($inv_coa, $unbilled_coa) as $c) {
			if (!isset($coa_ok[$c])) {
				return $this->fail('COA ' . $c . ' pada template ' . self::KODE_TPL . ' tidak ada di COA level 5.');
			}
		}

		$po_cache = array();
		$per_lot  = array();
		foreach ((array) $rows as $r) {
			$berat = (float) str_replace(',', '', isset($r['berat']) ? $r['berat'] : 0);
			$id_dt = trim((string) (isset($r['id_dt_po']) ? $r['id_dt_po'] : ''));
			$lot   = trim((string) (isset($r['lotno']) ? $r['lotno'] : ''));
			if ($berat <= 0 || $id_dt === '') {
				continue;
			}
			if (!isset($po_cache[$id_dt])) {
				$po_cache[$id_dt] = $this->db->select('a.hargasatuan, a.diskon, b.no_surat, b.loi, b.nominal_kurs')
					->from('dt_trans_po a')
					->join('tr_purchase_order b', 'b.no_po = a.no_po')
					->where('a.id_dt_po', $id_dt)->get()->row_array();
			}
			$po = $po_cache[$id_dt];
			if (!$po) {
				return $this->fail('Detail PO ' . $id_dt . ' tidak ditemukan, jurnal tidak bisa dibuat.');
			}
			// PO Import (JV007) belum dijurnal di sini: menunggu modul ROS selesai.
			if (strtolower(trim((string) $po['loi'])) !== 'lokal') {
				continue;
			}
			$kurs = 1.0;
			$key = $lot !== '' ? $lot : $id_dt;
			if (!isset($per_lot[$key])) {
				$per_lot[$key] = array('lotno' => $key, 'nilai' => 0, 'no_po' => (string) $po['no_surat']);
			}
			$per_lot[$key]['nilai'] += $berat * (float) $po['hargasatuan'] * $kurs;
		}

		$lines = array();
		$total = 0;
		foreach ($per_lot as $l) {
			$nilai = (int) round($l['nilai']);
			if ($nilai <= 0) {
				continue;
			}
			$lines[] = array('no_perkiraan' => $inv_coa, 'lotno' => $l['lotno'], 'nilai' => $nilai, 'no_po' => $l['no_po']);
			$total += $nilai;
		}

		return array('ok' => true, 'message' => '', 'lines' => $lines, 'unbilled_coa' => $unbilled_coa, 'total' => $total);
	}

	/* Tulis jurnal JV dari hasil siapkan(). Dipanggil setelah incoming di-commit. Hasil: array(ok, nomor, message). */
	public function simpan($prep, $no_incoming, $tgl, $user)
	{
		if (empty($prep['lines']) || $prep['total'] <= 0) {
			return array('ok' => true, 'nomor' => '', 'message' => '');
		}
		$tgl  = date('Y-m-d', strtotime($tgl));
		$now  = date('Y-m-d H:i:s');
		$po   = implode(', ', array_unique(array_column($prep['lines'], 'no_po')));
		$ket  = mb_substr('Incoming ' . $no_incoming . ' PO ' . $po, 0, 350);
		$reff = substr((string) $no_incoming, 0, 25);

		$rows = array();
		foreach ($prep['lines'] as $l) {
			$rows[] = $this->row($l['no_perkiraan'], mb_substr($ket . ' - Lot ' . $l['lotno'], 0, 350), $l['nilai'], 0, $tgl, $reff, $now, $user);
		}
		$rows[] = $this->row($prep['unbilled_coa'], $ket, 0, $prep['total'], $tgl, $reff, $now, $user);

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
			'jml'        => $prep['total'],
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

	protected function row($coa, $ket, $debet, $kredit, $tgl, $reff, $now, $user)
	{
		return array(
			'tipe'         => 'JV',
			'tanggal'      => $tgl,
			'no_perkiraan' => $coa,
			'keterangan'   => $ket,
			'jenis_trans'  => self::JENIS,
			'no_reff'      => $reff,
			'debet'        => $debet,
			'kredit'       => $kredit,
			'stspos'       => '0',
			'created_on'   => $now,
			'created_by'   => substr((string) $user, 0, 255),
		);
	}

	/* array(no_perkiraan => true) untuk akun level 5 yang ada di acc_master_coa. */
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
