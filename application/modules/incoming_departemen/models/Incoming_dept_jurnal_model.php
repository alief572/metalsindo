<?php defined('BASEPATH') || exit('No direct script access allowed');

require_once APPPATH . 'helpers/acc_nomor_helper.php';

/*
 * Jurnal otomatis Incoming Departemen (template JV010 "Saat Incoming Non Material").
 *
 * Template acc_master_oto_jurnal_detail JV010:
 *   parameter 1 (D) : beban/barang. No. perkiraan TIDAK diambil dari template, tetapi dari COA PR
 *                     (rutin_non_planning_header.coa). Template hanya dipakai sebagai cadangan bila COA PR kosong
 *                     (tidak terjadi, validasi menolak lebih dulu).
 *   parameter 2 (K) : Advance Purchase, hanya bila PO punya DP (pelunasan DP yang didebet JV009).
 *                     Ditulis Kredit apa pun isi template; bila Debet jurnal tidak balance.
 *   parameter 3 (K) : Unbilled Purchase = total parameter 1 - potongan DP.
 *
 * Nilai per item = qty diterima x harga net PO ((jumlahharga - nilai_disc) / qty) x kurs (IDR = 1). Tanpa PPN.
 * Hanya item PO (tipe_po = 'PO'). Item NON-PO (kasbon) tidak dijurnal di sini.
 * Tabel acc_javh MyISAM: bila detail gagal, header dihapus lagi (pola purchase_order_payment/Jurnal_model).
 */
class Incoming_dept_jurnal_model extends CI_Model
{
	use Acc_nomor_jurnal;

	const KODE_TPL = 'JV010';
	const JENIS    = 'INCOMING_DEPT';
	const PARAM_BEBAN    = 1;
	const PARAM_DP       = 2;
	const PARAM_UNBILLED = 3;

	/*
	 * Siapkan baris jurnal sebelum incoming disimpan, supaya kesalahan konfigurasi menolak simpan.
	 * $items = array(array(id, tipe_po, qty_in)). $tgl = 'Y-m-d'.
	 * Hasil: array(ok, message, lines => array(array(no_perkiraan, nilai, nm_barang, no_po)), unbilled_coa, total)
	 */
	public function siapkan($items, $tgl)
	{
		if (!$tgl || strtotime($tgl) === false) {
			return $this->fail('Tanggal incoming tidak valid untuk jurnal.');
		}

		$tpl = $this->db->query(
			'SELECT no_perkiraan, parameter_no, posisi FROM acc_master_oto_jurnal_detail WHERE kode_master_jurnal = ?',
			array(self::KODE_TPL)
		)->result_array();
		$coa_tpl = array();
		foreach ($tpl as $t) {
			$coa_tpl[(int) $t['parameter_no']] = $t;
		}
		if (empty($coa_tpl[self::PARAM_BEBAN]) || empty($coa_tpl[self::PARAM_UNBILLED])) {
			return $this->fail('Template jurnal ' . self::KODE_TPL . ' belum lengkap (parameter 1 dan 3) di Master Jurnal.');
		}
		$unbilled_coa = $coa_tpl[self::PARAM_UNBILLED]['no_perkiraan'];

		$qty_by_id = array();
		foreach ((array) $items as $it) {
			$qty = (float) str_replace(',', '', isset($it['qty_in']) ? $it['qty_in'] : 0);
			if (isset($it['tipe_po']) && $it['tipe_po'] === 'PO' && $qty > 0 && (int) $it['id'] > 0) {
				$id = (int) $it['id'];
				$qty_by_id[$id] = (isset($qty_by_id[$id]) ? $qty_by_id[$id] : 0) + $qty;
			}
		}
		if (!$qty_by_id) {
			return array('ok' => true, 'message' => '', 'lines' => array(), 'dp_lines' => array(), 'dp_coa' => '', 'unbilled_coa' => $unbilled_coa, 'total' => 0, 'unbilled' => 0);
		}

		$rows = $this->db->select('a.id, a.namamaterial, a.qty, a.jumlahharga, a.nilai_disc, b.no_surat, b.matauang, b.nominal_kurs, d.no_pr, d.coa')
			->from('dt_trans_po_non_material a')
			->join('tr_purchase_order_non_material b', 'b.no_po = a.no_po')
			->join('rutin_non_planning_detail c', 'c.id = a.idpr', 'left')
			->join('rutin_non_planning_header d', 'd.no_pr = c.no_pr', 'left')
			->where_in('a.id', array_keys($qty_by_id))
			->get()->result_array();

		$lines = array();
		$total = 0;
		foreach ($rows as $r) {
			$nm = strtoupper(trim((string) $r['namamaterial']));
			$coa = trim((string) $r['coa']);
			if ($coa === '') {
				return $this->fail('COA PR ' . ($r['no_pr'] ?: '-') . ' untuk barang ' . $nm . ' kosong. Lengkapi COA di PR sebelum incoming.');
			}
			$qty_po = (float) $r['qty'];
			if ($qty_po <= 0) {
				return $this->fail('Qty PO barang ' . $nm . ' nol, nilai jurnal tidak bisa dihitung.');
			}
			$curr = strtoupper(trim((string) $r['matauang']));
			$kurs = 1.0;
			if ($curr !== '' && $curr !== 'IDR') {
				$kurs = (float) $r['nominal_kurs'];
				if ($kurs <= 0) {
					return $this->fail('Kurs PO ' . $r['no_surat'] . ' (' . $curr . ') belum diisi, nilai jurnal tidak bisa dihitung.');
				}
			}
			$nilai = $this->nilai_item($r, $qty_by_id[(int) $r['id']], $kurs);
			if ($nilai <= 0) {
				continue; // barang tanpa harga tidak menghasilkan baris jurnal
			}
			$lines[] = array(
				'no_perkiraan' => $coa,
				'nilai'        => $nilai,
				'nm_barang'    => $nm,
				'no_po'        => (string) $r['no_surat'],
			);
			$total += $nilai;
		}

		// Potongan DP per PO: Unbilled = barang - DP
		$dp = $this->potongan_dp($lines);
		if (!$dp['ok']) {
			return $dp;
		}
		$dp_lines = $dp['lines'];
		if ($dp_lines && empty($coa_tpl[self::PARAM_DP])) {
			return $this->fail('PO memiliki DP, tetapi template jurnal ' . self::KODE_TPL . ' parameter 2 (Advance Purchase) belum ada.');
		}
		$dp_coa   = $dp_lines ? $coa_tpl[self::PARAM_DP]['no_perkiraan'] : '';
		$dp_total = array_sum(array_column($dp_lines, 'nilai'));

		$coa_ok = $this->coa_level5(array_merge(array($unbilled_coa, $dp_coa), array_column($lines, 'no_perkiraan')));
		foreach ($lines as $l) {
			if (!isset($coa_ok[$l['no_perkiraan']])) {
				return $this->fail('COA PR ' . $l['no_perkiraan'] . ' (barang ' . $l['nm_barang'] . ') tidak ada di COA level 5.');
			}
		}

		return array(
			'ok'           => true,
			'message'      => '',
			'lines'        => $lines,
			'dp_lines'     => $dp_lines,
			'dp_coa'       => $dp_coa,
			'unbilled_coa' => $unbilled_coa,
			'total'        => $total,
			'unbilled'     => $total - $dp_total,
		);
	}

	/* Nilai rupiah item: qty x harga net PO ((jumlahharga - nilai_disc) / qty PO) x kurs. */
	protected function nilai_item($r, $qty, $kurs)
	{
		$qty_po = (float) $r['qty'];
		if ($qty_po <= 0) {
			return 0;
		}
		$unit = ((float) $r['jumlahharga'] - (float) $r['nilai_disc']) / $qty_po;
		return (int) round($qty * $unit * $kurs);
	}

	/*
	 * DP dipotong dari nilai incoming sampai habis (urut incoming).
	 *   DP PO      = SUM(round(dpp x kurs)) tr_invoice_po tipe DP, src nm, status != rejected (= debet Advance Purchase JV009)
	 *   sebelumnya = nilai barang incoming terdahulu PO tsb (warehouse_adjustment_detail, tipe_po PO)
	 *   potongan   = min(DP, sebelumnya + sekarang) - min(DP, sebelumnya)
	 * Hasil: array(ok, lines => array(array(no_po, nilai))).
	 */
	protected function potongan_dp($lines)
	{
		$now_by_po = array();
		foreach ($lines as $l) {
			$now_by_po[$l['no_po']] = (isset($now_by_po[$l['no_po']]) ? $now_by_po[$l['no_po']] : 0) + $l['nilai'];
		}
		if (!$now_by_po) {
			return array('ok' => true, 'lines' => array());
		}
		$pos = array_keys($now_by_po);

		$dp_by_po = array();
		$inv = $this->db->select('no_po, curr, kurs, dpp, invoice_no')
			->where('tipe', 'DP')->where('src', 'nm')->where('status !=', 'rejected')
			->where_in('no_po', $pos)->get('tr_invoice_po')->result_array();
		foreach ($inv as $i) {
			if (strtoupper((string) $i['curr']) === 'USD') {
				// DP USD dijurnal JV005 ke akun Advance Purchase USD, bukan akun parameter 2 JV010
				return $this->fail('PO ' . $i['no_po'] . ' memiliki DP USD (invoice ' . $i['invoice_no'] . '). Jurnal incoming dengan DP USD belum didukung.');
			}
			$kurs = (float) $i['kurs'] > 0 ? (float) $i['kurs'] : 1;
			$dp_by_po[$i['no_po']] = (isset($dp_by_po[$i['no_po']]) ? $dp_by_po[$i['no_po']] : 0) + (int) round((float) $i['dpp'] * $kurs);
		}
		if (!$dp_by_po) {
			return array('ok' => true, 'lines' => array());
		}

		$prev_by_po = array();
		$prev = $this->db->select('a.id, a.qty, a.jumlahharga, a.nilai_disc, b.no_surat, b.matauang, b.nominal_kurs, SUM(w.qty_oke) qty_prev', false)
			->from('warehouse_adjustment_detail w')
			->join('dt_trans_po_non_material a', 'a.id = w.id_po_detail')
			->join('tr_purchase_order_non_material b', 'b.no_po = a.no_po')
			->where('w.tipe_po', 'PO')
			->where_in('b.no_surat', array_keys($dp_by_po))
			->group_by('a.id')
			->get()->result_array();
		foreach ($prev as $p) {
			$curr = strtoupper(trim((string) $p['matauang']));
			$kurs = ($curr === '' || $curr === 'IDR') ? 1.0 : (float) $p['nominal_kurs'];
			$prev_by_po[$p['no_surat']] = (isset($prev_by_po[$p['no_surat']]) ? $prev_by_po[$p['no_surat']] : 0)
				+ $this->nilai_item($p, (float) $p['qty_prev'], $kurs);
		}

		$out = array();
		foreach ($dp_by_po as $po => $dp) {
			$sebelum = isset($prev_by_po[$po]) ? $prev_by_po[$po] : 0;
			$potong  = min($dp, $sebelum + $now_by_po[$po]) - min($dp, $sebelum);
			if ($potong > 0) {
				$out[] = array('no_po' => (string) $po, 'nilai' => (int) $potong);
			}
		}
		return array('ok' => true, 'lines' => $out);
	}

	/*
	 * Tulis jurnal JV dari hasil siapkan(). Dipanggil setelah incoming di-commit.
	 * Hasil: array(ok, nomor, message). nomor kosong bila tidak ada nilai yang dijurnal.
	 */
	public function simpan($prep, $kode_trans, $tgl, $user)
	{
		if (empty($prep['lines']) || $prep['total'] <= 0) {
			return array('ok' => true, 'nomor' => '', 'message' => '');
		}
		$tgl  = date('Y-m-d', strtotime($tgl));
		$now  = date('Y-m-d H:i:s');
		$po   = implode(', ', array_unique(array_column($prep['lines'], 'no_po')));
		$ket  = mb_substr('Incoming Departemen ' . $kode_trans . ' PO ' . $po, 0, 350);
		$reff = substr((string) $kode_trans, 0, 25);

		$rows = array();
		foreach ($prep['lines'] as $l) {
			$rows[] = $this->row($l['no_perkiraan'], mb_substr($ket . ' - ' . $l['nm_barang'], 0, 350), $l['nilai'], 0, $tgl, $reff, $now, $user);
		}
		foreach ($prep['dp_lines'] as $d) {
			$rows[] = $this->row($prep['dp_coa'], mb_substr($ket . ' - Potong DP PO ' . $d['no_po'], 0, 350), 0, $d['nilai'], $tgl, $reff, $now, $user);
		}
		if ($prep['unbilled'] > 0) {
			$rows[] = $this->row($prep['unbilled_coa'], $ket, 0, $prep['unbilled'], $tgl, $reff, $now, $user);
		}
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

	/* TRUE bila migrasi 001 (warehouse_adjustment.no_jurnal) sudah dijalankan. */
	public function has_kolom_no_jurnal()
	{
		static $ada = null;
		if ($ada === null) {
			$ada = $this->db->field_exists('no_jurnal', 'warehouse_adjustment');
		}
		return $ada;
	}

	/* Simpan nomor jurnal di header incoming. Dilewati bila kolom belum ada. */
	public function set_no_jurnal($kode_trans, $nomor)
	{
		if ($nomor === '' || !$this->has_kolom_no_jurnal()) {
			return false;
		}
		return $this->db->where('kode_trans', (string) $kode_trans)
			->update('warehouse_adjustment', array('no_jurnal' => substr((string) $nomor, 0, 25)));
	}

	/* Baris jurnal JV010 milik satu incoming + nama akun. Urut: debet dulu, lalu kredit. */
	public function get_jurnal($kode_trans)
	{
		$rows = $this->db->select('id, nomor, tanggal, no_perkiraan, keterangan, debet, kredit, stspos')
			->where(array('tipe' => 'JV', 'jenis_trans' => self::JENIS, 'no_reff' => substr((string) $kode_trans, 0, 25)))
			->order_by('nomor')->order_by('debet', 'DESC')->order_by('id')
			->get('acc_jurnal')->result_array();
		$nos = array_values(array_unique(array_column($rows, 'no_perkiraan')));
		$nama = array();
		if ($nos) {
			// query terpisah: collation acc_master_coa berbeda dengan acc_jurnal
			foreach ($this->db->select('no_perkiraan, nama')->where_in('no_perkiraan', $nos)->order_by('id', 'DESC')->get('acc_master_coa')->result() as $c) {
				$nama[$c->no_perkiraan] = trim((string) $c->nama);
			}
		}
		foreach ($rows as &$r) {
			$r['nama_akun'] = isset($nama[$r['no_perkiraan']]) ? $nama[$r['no_perkiraan']] : '-';
		}
		unset($r);
		return $rows;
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
