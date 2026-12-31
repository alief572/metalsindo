<?php defined('BASEPATH') || exit('No direct script access allowed');

require_once APPPATH . 'helpers/acc_nomor_helper.php';

/*
 * Jurnal otomatis saat Approve Laporan Harian Produksi Reguler (ApproveLHPProduksi).
 *
 * Template JV020 "Approve Laporan Harian Regular (Produksi)" (jenis_trans: PRODUKSI):
 *   Part 1 - Pemakaian Material, Biaya Proses, Scrap/Waste, NG, Sisa & Selisih Timbang:
 *     param 1  (D) : 5101-01-01 COST OF MATERIAL             = bfinishgood x costbook
 *     param 2  (D) : 5101-02-01 COST OF SCRAP                = 40% x (bscrap_aktual x costbook)
 *     param 3  (D) : 5101-03-01 COST OF LABOUR STANDAR       = bfinishgood x rate_manpower
 *     param 4  (D) : 5101-04-01 COST OF CONSOMABLE STANDAR   = bfinishgood x rate_consumable
 *     param 5  (D) : 1303-01-01 COST OF MACHINES             = bfinishgood x rate_machine
 *     param 6  (D) : 2112-01-04 FACTORY OVERHEAD STANDAR PAY = bfinishgood x rate_foh
 *     param 7  (D) : 1105-05-02 SCRAP INVENTORIES            = 60% x (bscrap_aktual x costbook)
 *     param 8  (D) : 1105-01-01 INVENTORY - RAW MATERIAL     = bsisa_aktual x costbook
 *     param 9  (D) : 1105-05-03 NG INVENTORY                 = (berat_ng_in + berat_ng_ek) x costbook
 *     param 10 (K) : 1105-02-01 INVENTORY - WORK IN PROCESS  = bpackinglist x costbook
 *     param 11 (K) : 2112-01-01 LABOUR STANDAR PAYABLE       = bfinishgood x rate_manpower
 *     param 12 (K) : 2112-01-02 CONSOMABLE STANDARD PAYABLE  = bfinishgood x rate_consumable
 *     param 13 (K) : 2112-01-03 MACHINES STANDAR PAYABLE    = bfinishgood x rate_machine
 *     param 14 (K) : 2112-01-04 FACTORY OVERHEAD STANDAR PAY = bfinishgood x rate_foh
 *     param 15 (K/D) : 7201-01-05 INVENTORY DEFFERENCE WEIGHT = selisih output vs packing list
 *   Part 2 - Transfer Finish Good:
 *     param 16 (D) : 1105-03-01 INVENTORY - FINISHED GOODS   = Total HPP FG
 *     param 17 (K) : 5102-01-01 COST OG GOOD MANUFACTURING   = Total HPP FG
 *       Total HPP FG = Material FG + Man Power + Machine + Consumable + FOH + Waste (40%)
 *
 * Costbook diambil dari stock_material.costbook berdasarkan tr_spk_aktual.id_stock.
 * Rate Man Power, Machine, Consumable, FOH diambil dari Master Rate Umum (pc_rate_versi/pc_rate_nilai) bila tersedia.
 */
class Spk_aktual_jurnal_model extends CI_Model
{
	use Acc_nomor_jurnal;

	const TPL_LHP     = 'JV020';
	const JENIS_TRANS = 'PRODUKSI';

	/**
	 * Siapkan baris jurnal JV020 sebelum ApproveLHPProduksi disimpan.
	 *
	 * @param string $id_spk_aktual
	 * @param bool   $allow_booking True bila dipanggil dari spk_aktual_booking
	 * @return array [ok, skip, message, ...]
	 */
	public function siapkan($id_spk_aktual, $allow_booking = false)
	{
		$aktual = $this->db->get_where('tr_spk_aktual', array('id_spk_aktual' => $id_spk_aktual))->row_array();
		if (empty($aktual)) {
			return $this->fail('Data Laporan Harian Produksi ' . $id_spk_aktual . ' tidak ditemukan.');
		}
		if (!$allow_booking && !empty($aktual['sts_over'])) {
			return array('ok' => true, 'skip' => true, 'message' => '');
		}

		$id_stock = trim((string) (isset($aktual['id_stock']) ? $aktual['id_stock'] : ''));
		$stock    = $id_stock !== '' ? $this->db->get_where('stock_material', array('id_stock' => $id_stock))->row_array() : null;
		if (empty($stock)) {
			return $this->fail('Data stok material (id_stock ' . $id_stock . ') tidak ditemukan untuk jurnal JV020.');
		}

		$costbook = (float) $stock['costbook'];
		if ($costbook <= 0) {
			return $this->fail('Costbook pada stock_material (id_stock ' . $id_stock . ') masih 0, jurnal JV020 tidak bisa dibuat.');
		}

		$tpl = $this->coa_template(self::TPL_LHP);
		if (!$tpl['ok']) {
			return $tpl;
		}
		$coa = $tpl['coa'];

		$tgl = (!empty($aktual['tgl_produksi']) && strtotime($aktual['tgl_produksi']) !== false)
			? date('Y-m-d', strtotime($aktual['tgl_produksi']))
			: date('Y-m-d');

		$b_pl     = (float) $aktual['bpackinglist'];
		$b_fg     = (float) $aktual['bfinishgood'];
		$b_sisa   = (float) $aktual['bsisa_aktual'];
		$b_scrap  = (float) $aktual['bscrap_aktual'];
		$b_ng     = (float) $aktual['berat_ng_in'] + (float) $aktual['berat_ng_ek'];

		$rates      = $this->rate_umum_material(isset($aktual['id_material']) ? $aktual['id_material'] : $stock['id_category3']);
		$r_manpower = (float) $rates['manpower'];
		$r_machine  = (float) $rates['machine'];
		$r_consum   = (float) $rates['consumable'];
		$r_foh      = (float) $rates['foh'];

		// Nilai Material (Rp)
		$n_wip         = (int) round($b_pl * $costbook);
		$n_fg_mat      = (int) round($b_fg * $costbook);
		$n_sisa        = (int) round($b_sisa * $costbook);
		$n_scrap_total = (int) round($b_scrap * $costbook);
		$n_waste       = (int) round($n_scrap_total * 0.40);
		$n_scrap_inv   = $n_scrap_total - $n_waste;
		$n_ng          = (int) round($b_ng * $costbook);

		// Selisih timbang = total output material - packing list
		$n_selisih = ($n_fg_mat + $n_sisa + $n_waste + $n_scrap_inv + $n_ng) - $n_wip;

		// Biaya Proses & FOH
		$n_manpower = (int) round($b_fg * $r_manpower);
		$n_machine  = (int) round($b_fg * $r_machine);
		$n_consum   = (int) round($b_fg * $r_consum);
		$n_foh      = (int) round($b_fg * $r_foh);

		// Total HPP Finish Good (Part 2)
		$n_hpp_fg = $n_fg_mat + $n_manpower + $n_machine + $n_consum + $n_foh + $n_waste;

		$no_spk = !empty($aktual['no_surat_produksi']) ? (string) $aktual['no_surat_produksi'] : (string) $id_spk_aktual;
		$ket    = mb_substr('LHP Produksi ' . $no_spk . ' (' . $id_spk_aktual . ') - ' . $stock['nama_material'], 0, 350);
		$reff   = substr($no_spk, 0, 25);

		$lines = array();
		// Part 1 Debet
		$this->add_line($lines, $coa[1],  $ket . ' - Material Produksi', $n_fg_mat, 0);
		$this->add_line($lines, $coa[2],  $ket . ' - Waste 40%',         $n_waste, 0);
		$this->add_line($lines, $coa[3],  $ket . ' - Man Power',         $n_manpower, 0);
		$this->add_line($lines, $coa[4],  $ket . ' - Consumable',        $n_consum, 0);
		$this->add_line($lines, $coa[5],  $ket . ' - Machine',           $n_machine, 0);
		$this->add_line($lines, $coa[6],  $ket . ' - FOH',               $n_foh, 0);
		$this->add_line($lines, $coa[7],  $ket . ' - Scrap Inventory 60%', $n_scrap_inv, 0);
		$this->add_line($lines, $coa[8],  $ket . ' - Sisa Material',     $n_sisa, 0);
		$this->add_line($lines, $coa[9],  $ket . ' - NG Inventory',      $n_ng, 0);
		if ($n_selisih < 0) {
			$this->add_line($lines, $coa[15], $ket . ' - Selisih Timbang', abs($n_selisih), 0);
		}

		// Part 1 Kredit
		$this->add_line($lines, $coa[10], $ket . ' - WIP Keluar (Packing List)', 0, $n_wip);
		$this->add_line($lines, $coa[11], $ket . ' - Labour Payable',            0, $n_manpower);
		$this->add_line($lines, $coa[12], $ket . ' - Consumable Payable',        0, $n_consum);
		$this->add_line($lines, $coa[13], $ket . ' - Machine Payable',           0, $n_machine);
		$this->add_line($lines, $coa[14], $ket . ' - FOH Payable',               0, $n_foh);
		if ($n_selisih > 0) {
			$this->add_line($lines, $coa[15], $ket . ' - Selisih Timbang', 0, $n_selisih);
		}

		// Part 2 Finish Good
		$this->add_line($lines, $coa[16], $ket . ' - Finish Good', 0 + $n_hpp_fg, 0);
		$this->add_line($lines, $coa[17], $ket . ' - COGM',        0, $n_hpp_fg);

		if (empty($lines)) {
			return $this->fail('Semua nilai jurnal JV020 bernilai nol.');
		}

		$tot_d = array_sum(array_column($lines, 'debet'));
		$tot_k = array_sum(array_column($lines, 'kredit'));
		if ($tot_d !== $tot_k) {
			return $this->fail('Jurnal JV020 tidak balance (debet ' . $tot_d . ', kredit ' . $tot_k . ').');
		}

		$costbook_fg = ($b_fg > 0 && $n_hpp_fg > 0) ? round($n_hpp_fg / $b_fg, 2) : 0;

		return array(
			'ok'          => true,
			'skip'        => false,
			'message'     => '',
			'tgl'         => $tgl,
			'ket'         => $ket,
			'reff'        => $reff,
			'total'       => $tot_d,
			'costbook_rm' => $costbook,
			'costbook_fg' => $costbook_fg,
			'lines'       => $lines,
		);
	}

	/**
	 * Tulis acc_javh + acc_jurnal dari hasil siapkan(). Dipanggil setelah commit ApproveLHPProduksi.
	 */
	public function simpan($prep, $user)
	{
		if (empty($prep['ok']) || !empty($prep['skip'])) {
			return array('ok' => true, 'nomor' => '', 'message' => '');
		}

		$tgl  = $prep['tgl'];
		$now  = date('Y-m-d H:i:s');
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
	 * Ambil rate aktif (manpower, machine, consumable, foh) sesuai tipe material FERROUS / NONFERROUS.
	 */
	protected function rate_umum_material($id_category3)
	{
		$default = array('manpower' => 0.0, 'machine' => 0.0, 'consumable' => 0.0, 'foh' => 0.0);
		if (!$this->db->table_exists('pc_rate_versi') || !$this->db->table_exists('pc_rate_nilai')) {
			return $default;
		}

		$tipe = 'NONFERROUS';
		if (!empty($id_category3)) {
			$row = $this->db->select('c1.nama')
				->from('ms_inventory_category3 c3')
				->join('ms_inventory_category1 c1', 'c1.id_category1 = c3.id_category1', 'left')
				->where('c3.id_category3', $id_category3)
				->limit(1)
				->get()->row_array();
			if ($row && strtoupper(trim((string) $row['nama'])) === 'FERROUS') {
				$tipe = 'FERROUS';
			}
		}

		$rate = $this->db->select('n.manpower, n.machine, n.consumable, n.foh')
			->from('pc_rate_versi v')
			->join('pc_rate_nilai n', 'n.id_versi = v.id')
			->where('v.aktif', 1)
			->where('n.tipe', $tipe)
			->order_by('v.ver', 'DESC')
			->limit(1)
			->get()->row_array();

		if (!$rate) {
			return $default;
		}
		return array(
			'manpower'   => (float) $rate['manpower'],
			'machine'    => (float) $rate['machine'],
			'consumable' => (float) $rate['consumable'],
			'foh'        => (float) $rate['foh'],
		);
	}

	/**
	 * Ambil COA parameter 1..17 dari template JV020 dan validasi ke COA level 5.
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
		for ($p = 1; $p <= 17; $p++) {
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

	protected function fail($message)
	{
		return array('ok' => false, 'message' => $message);
	}
}
