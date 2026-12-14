<?php defined('BASEPATH') || exit('No direct script access allowed');

require_once APPPATH . 'helpers/acc_nomor_helper.php';

/*
 * Jurnal otomatis Incoming Raw Material saat SaveNew.
 *
 * PO Lokal  -> template JV002 "Incoming Raw Material Lokal"
 *   parameter 1 (D) : Inventory Raw Material, 1 baris debet per lot
 *   parameter 3 (K) : Unbilled Purchase IDR = total
 *   nilai lot = berat diterima x dt_trans_po.hargasatuan
 *
 * PO Import -> template JV007 "Saat Incoming barang import"
 *   parameter 1 (D) : Inventory Raw Material, 1 baris debet per lot
 *   parameter 2     : Inventory In Transit, ditulis KREDIT = total (saldo In Transit dari ROS / JV006
 *                     dipindah ke Inventory). Posisi di template diabaikan, bila Debet jurnal tidak balance.
 *   parameter 3-5 (selisih accrued, import duty, kurs) belum dipakai.
 *   nilai lot = berat x (harga USD PO x kurs PIB ROS + (nilai_bm + nilai_freight ROS) / qty packing list)
 *   Data ROS: tr_ros_detail.id_po_detail = dt_trans_po.id, ROS terbaru untuk detail PO tsb.
 *
 * Satu incoming bisa menghasilkan 2 jurnal (JV002 dan JV007) bila berisi PO Lokal dan Import.
 * Tabel acc_javh MyISAM: bila detail gagal, header dihapus lagi (pola Incoming_dept_jurnal_model).
 */
class Incoming_jurnal_model extends CI_Model
{
	use Acc_nomor_jurnal;

	const TPL_LOKAL  = 'JV002';
	const TPL_IMPORT = 'JV007';

	/* per template: parameter debet, parameter kredit, jenis_trans */
	protected $cfg = array(
		'JV002' => array('debet' => 1, 'kredit' => 3, 'jenis' => 'INCOMING', 'label' => 'Incoming'),
		'JV007' => array('debet' => 1, 'kredit' => 2, 'jenis' => 'INCOMING_IMPORT', 'label' => 'Incoming Import'),
	);

	/*
	 * Siapkan baris jurnal sebelum incoming disimpan.
	 * $rows = array(array(id_dt_po, lotno, berat)). $tgl = 'Y-m-d'.
	 * Hasil: array(ok, message, groups => array(kode => array(lines, debet_coa, kredit_coa, total)))
	 */
	public function siapkan($rows, $tgl)
	{
		if (!$tgl || strtotime($tgl) === false) {
			return $this->fail('Tanggal incoming tidak valid untuk jurnal.');
		}

		$po_cache = array();
		$per_lot  = array(); // [kode][lot] => array(lotno, nilai, no_po)
		foreach ((array) $rows as $r) {
			$berat = (float) str_replace(',', '', isset($r['berat']) ? $r['berat'] : 0);
			$id_dt = trim((string) (isset($r['id_dt_po']) ? $r['id_dt_po'] : ''));
			$lot   = trim((string) (isset($r['lotno']) ? $r['lotno'] : ''));
			if ($berat <= 0 || $id_dt === '') {
				continue;
			}
			if (!isset($po_cache[$id_dt])) {
				$res = $this->harga_per_kg($id_dt);
				if (!$res['ok']) {
					return $res;
				}
				$po_cache[$id_dt] = $res;
			}
			$po   = $po_cache[$id_dt];
			$kode = $po['kode'];
			$key  = $lot !== '' ? $lot : $id_dt;
			if (!isset($per_lot[$kode][$key])) {
				$per_lot[$kode][$key] = array('lotno' => $key, 'nilai' => 0, 'no_po' => $po['no_po']);
			}
			$per_lot[$kode][$key]['nilai'] += $berat * $po['per_kg'];
		}

		$groups = array();
		foreach ($per_lot as $kode => $lots) {
			$lines = array();
			$total = 0;
			foreach ($lots as $l) {
				$nilai = (int) round($l['nilai']);
				if ($nilai <= 0) {
					continue;
				}
				$lines[] = array('lotno' => $l['lotno'], 'nilai' => $nilai, 'no_po' => $l['no_po']);
				$total += $nilai;
			}
			if (!$lines) {
				continue;
			}
			$coa = $this->coa_template($kode);
			if (!$coa['ok']) {
				return $coa;
			}
			$groups[$kode] = array(
				'lines'      => $lines,
				'debet_coa'  => $coa['debet'],
				'kredit_coa' => $coa['kredit'],
				'total'      => $total,
			);
		}

		return array('ok' => true, 'message' => '', 'groups' => $groups);
	}

	/* Template + harga rupiah per kg satu detail PO. */
	protected function harga_per_kg($id_dt)
	{
		$po = $this->db->select('a.id, a.hargasatuan, b.no_surat, b.loi')
			->from('dt_trans_po a')
			->join('tr_purchase_order b', 'b.no_po = a.no_po')
			->where('a.id_dt_po', $id_dt)->get()->row_array();
		if (!$po) {
			return $this->fail('Detail PO ' . $id_dt . ' tidak ditemukan, jurnal tidak bisa dibuat.');
		}
		$out = array('ok' => true, 'no_po' => (string) $po['no_surat']);

		if (strtolower(trim((string) $po['loi'])) !== 'import') {
			$out['kode']   = self::TPL_LOKAL;
			$out['per_kg'] = (float) $po['hargasatuan'];
			return $out;
		}

		$ros = $this->db->select('d.price_unit, d.qty_po, d.qty_packing_list, d.nilai_bm, d.nilai_freight, h.id, h.kurs_pib')
			->from('tr_ros_detail d')
			->join('tr_ros h', 'h.id = d.no_ros')
			->where('d.id_po_detail', (string) $po['id'])
			->order_by('h.created_date', 'DESC')->order_by('d.id', 'DESC')
			->limit(1)->get()->row_array();
		if (!$ros) {
			return $this->fail('PO import ' . $po['no_surat'] . ' belum punya ROS untuk material ini, jurnal ' . self::TPL_IMPORT . ' tidak bisa dibuat.');
		}
		$kurs = (float) $ros['kurs_pib'];
		if ($kurs <= 0) {
			return $this->fail('Kurs PIB ROS ' . $ros['id'] . ' belum diisi, jurnal ' . self::TPL_IMPORT . ' tidak bisa dibuat.');
		}
		$harga = (float) $po['hargasatuan'] > 0 ? (float) $po['hargasatuan'] : (float) $ros['price_unit'];
		$qty   = (float) $ros['qty_packing_list'] > 0 ? (float) $ros['qty_packing_list'] : (float) $ros['qty_po'];
		$biaya = $qty > 0 ? ((float) $ros['nilai_bm'] + (float) $ros['nilai_freight']) / $qty : 0;

		$out['kode']   = self::TPL_IMPORT;
		$out['per_kg'] = $harga * $kurs + $biaya;
		return $out;
	}

	/* No. perkiraan debet & kredit dari template, divalidasi level 5. */
	protected function coa_template($kode)
	{
		$cfg = $this->cfg[$kode];
		$tpl = $this->db->query(
			'SELECT no_perkiraan, parameter_no FROM acc_master_oto_jurnal_detail WHERE kode_master_jurnal = ?',
			array($kode)
		)->result_array();
		$coa = array();
		foreach ($tpl as $t) {
			$coa[(int) $t['parameter_no']] = $t['no_perkiraan'];
		}
		if (empty($coa[$cfg['debet']]) || empty($coa[$cfg['kredit']])) {
			return $this->fail('Template jurnal ' . $kode . ' belum lengkap (parameter ' . $cfg['debet'] . ' dan ' . $cfg['kredit'] . ') di Master Jurnal.');
		}
		$d = $coa[$cfg['debet']];
		$k = $coa[$cfg['kredit']];
		$ok = $this->coa_level5(array($d, $k));
		foreach (array($d, $k) as $c) {
			if (!isset($ok[$c])) {
				return $this->fail('COA ' . $c . ' pada template ' . $kode . ' tidak ada di COA level 5.');
			}
		}
		return array('ok' => true, 'debet' => $d, 'kredit' => $k);
	}

	/*
	 * Tulis jurnal dari hasil siapkan(). Dipanggil setelah incoming di-commit.
	 * Satu nomor jurnal per template. Hasil: array(ok, nomor (dipisah koma), message).
	 */
	public function simpan($prep, $no_incoming, $tgl, $user)
	{
		$nomor = array();
		foreach ((array) (isset($prep['groups']) ? $prep['groups'] : array()) as $kode => $g) {
			$res = $this->simpan_group($kode, $g, $no_incoming, $tgl, $user);
			if (!$res['ok']) {
				return array('ok' => false, 'nomor' => implode(', ', $nomor), 'message' => $kode . ': ' . $res['message']);
			}
			$nomor[] = $res['nomor'];
		}
		return array('ok' => true, 'nomor' => implode(', ', $nomor), 'message' => '');
	}

	protected function simpan_group($kode, $g, $no_incoming, $tgl, $user)
	{
		$cfg  = $this->cfg[$kode];
		$tgl  = date('Y-m-d', strtotime($tgl));
		$now  = date('Y-m-d H:i:s');
		$po   = implode(', ', array_unique(array_column($g['lines'], 'no_po')));
		$ket  = mb_substr($cfg['label'] . ' ' . $no_incoming . ' PO ' . $po, 0, 350);
		$reff = substr((string) $no_incoming, 0, 25);

		$rows = array();
		foreach ($g['lines'] as $l) {
			$rows[] = $this->row($g['debet_coa'], mb_substr($ket . ' - Lot ' . $l['lotno'], 0, 350), $l['nilai'], 0, $tgl, $reff, $now, $user, $cfg['jenis']);
		}
		$rows[] = $this->row($g['kredit_coa'], $ket, 0, $g['total'], $tgl, $reff, $now, $user, $cfg['jenis']);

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
			'jml'        => $g['total'],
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
