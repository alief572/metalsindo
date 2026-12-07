<?php defined('BASEPATH') || exit('No direct script access allowed');

/*
 * Tutup Bulan dan Tutup Tahun (modul Accounting), adopsi report/tutup_bulan dan report/tutup_tahun gl_metalsindo.
 *
 * Tutup Bulan (periode aktif P):
 *   1. Posting ulang P (Acc_posting_model::post): cek jurnal, mutasi, saldo awal P+1.
 *   2. Kunci P: stsaktif 'C', stslock '1', closing_date, user.
 *   3. Aktifkan P+1 (dibuat bila belum ada). Periode lain cabang ditutup.
 * Tutup Tahun (periode aktif Januari Y, Desember Y-1 sudah ditutup):
 *   Saldo awal Januari dihitung ulang dari saldo akhir Desember: akun laba rugi = 0,
 *   jumlahnya dipindah ke laba ditahan (3801-01-01 RETAINED EARNING LAST YEAR). Versi lama hanya me-nol-kan akun laba rugi.
 */
class Acc_tutup_buku_model extends CI_Model
{
	public function __construct()
	{
		parent::__construct();
		$this->load->model('accounting/acc_periode_model');
		$this->load->model('accounting/acc_posting_model');
	}

	// ------------------------------------------------------------------
	// Tutup Bulan
	// ------------------------------------------------------------------

	/* Info halaman Tutup Bulan. */
	public function bulan_status($kdcab, $active)
	{
		$out = array('periode' => null, 'next' => null, 'next_row' => null, 'block' => null, 'riwayat' => array());
		if ($kdcab === null) {
			$out['block'] = 'Data cabang kosong.';
			return $out;
		}
		$out['riwayat'] = $this->acc_periode_model->get_list($kdcab);
		if (!$active) {
			$out['block'] = 'Tidak ada periode aktif. Atur di menu Periode Akuntansi.';
			return $out;
		}
		$np              = Acc_posting_model::next_period($active['bln'], $active['thn']);
		$out['periode']  = $this->acc_posting_model->get_periode_row($kdcab, $active['label']);
		$out['next']     = $np;
		$out['next_row'] = $this->acc_posting_model->get_periode_row($kdcab, $np['label']);
		if ($out['periode'] && $out['periode']->stslock === '1') {
			$out['block'] = 'Periode ' . $active['label'] . ' sudah dikunci.';
		} elseif ($out['next_row'] && $out['next_row']->stslock === '1') {
			$out['block'] = 'Periode berikutnya ' . $np['label'] . ' sudah dikunci, tidak bisa dibuka lagi lewat Tutup Bulan.';
		}
		return $out;
	}

	public function tutup_bulan($kdcab, $active, $user)
	{
		$st = $this->bulan_status($kdcab, $active);
		if ($st['block'] !== null) {
			return array('ok' => false, 'message' => $st['block']);
		}
		$post = $this->acc_posting_model->post($kdcab, $active['bln'], $active['thn']);
		if (!$post['ok']) {
			return array('ok' => false, 'message' => 'Tutup bulan dibatalkan: ' . $post['message'], 'check' => isset($post['check']) ? $post['check'] : null);
		}

		// acc_periode MyISAM: tanpa transaksi. Kunci P dulu, baru aktifkan P+1.
		$this->db->query(
			"UPDATE acc_periode SET stsaktif = 'C', stslock = '1', closing_date = ?, `user` = ? WHERE kdcab = ? AND periode = ?",
			array(date('Y-m-d'), substr((string) $user, 0, 20), (string) $kdcab, $active['label'])
		);
		$np  = $st['next'];
		$ref = $this->acc_periode_model->refresh($kdcab, $np['bln'], $np['thn'], $user);
		if (!$ref['ok']) {
			return array('ok' => false, 'message' => 'Periode ' . $active['label'] . ' sudah dikunci, tapi gagal membuka ' . $np['label'] . ': ' . $ref['message']);
		}
		$this->db->query(
			"UPDATE acc_periode SET stslock = '0', stspost = '0' WHERE kdcab = ? AND periode = ?",
			array((string) $kdcab, $np['label'])
		);
		return array(
			'ok'          => true,
			'periode'     => $active['label'],
			'next'        => $np['label'],
			'next_dibuat' => $post['next_dibuat'],
			'tutup_buku'  => $post['tutup_buku'],
			'summary'     => $post['summary'],
		);
	}

	// ------------------------------------------------------------------
	// Tutup Tahun
	// ------------------------------------------------------------------

	/*
	 * Info halaman Tutup Tahun: periode Desember sumber, Januari tujuan, dan ringkasan saldo.
	 * laba_des  : jumlah saldo akhir akun laba rugi Desember (negatif = laba, saldo kredit)
	 * pl_jan    : jumlah saldo awal akun laba rugi Januari (harus 0 setelah tutup tahun)
	 * ditahan_* : saldo laba ditahan
	 */
	public function tahun_status($kdcab, $active)
	{
		$out = array('des' => null, 'jan' => null, 'des_row' => null, 'block' => null, 'summary' => null, 'sudah' => false);
		if ($kdcab === null) {
			$out['block'] = 'Data cabang kosong.';
			return $out;
		}
		if (!$active) {
			$out['block'] = 'Tidak ada periode aktif. Atur di menu Periode Akuntansi.';
			return $out;
		}
		if ($active['bln'] !== 1) {
			$out['block'] = 'Tutup tahun hanya bisa saat periode aktif Januari. Periode aktif sekarang ' . $active['label']
				. '. Lakukan Tutup Bulan sampai Desember lebih dulu.';
			return $out;
		}
		$thn_des       = $active['thn'] - 1;
		$out['jan']    = $active;
		$out['des']    = array('bln' => 12, 'thn' => $thn_des, 'label' => sprintf('12-%04d', $thn_des));
		$out['des_row'] = $this->acc_posting_model->get_periode_row($kdcab, $out['des']['label']);
		$jan_row       = $this->acc_posting_model->get_periode_row($kdcab, $active['label']);

		if (!$out['des_row']) {
			$out['block'] = 'Periode ' . $out['des']['label'] . ' tidak ada di acc_periode.';
		} elseif ($out['des_row']->stslock !== '1') {
			$out['block'] = 'Periode ' . $out['des']['label'] . ' belum ditutup. Lakukan Tutup Bulan Desember lebih dulu.';
		} elseif ($jan_row && $jan_row->stslock === '1') {
			$out['block'] = 'Periode ' . $active['label'] . ' sudah dikunci.';
		}

		$des_end = $this->acc_posting_model->leaf_end_balances($kdcab, 12, $thn_des);
		if (!$des_end) {
			$out['block'] = $out['block'] ?: 'acc_coa periode ' . $out['des']['label'] . ' kosong.';
			return $out;
		}
		$coa_jan = $this->db->query(
			"SELECT no_perkiraan, saldoawal FROM acc_coa WHERE kdcab = ? AND bln = 1 AND thn = ?",
			array((string) $kdcab, (int) $active['thn'])
		)->result();
		$laba_des = 0;
		foreach ($des_end as $no => $v) {
			if ($this->acc_posting_model->is_pl($no)) {
				$laba_des += $v;
			}
		}
		$leaf_jan = $this->acc_saldo_awal_model->get_list($kdcab, 1, $active['thn']);
		$pl_jan   = 0;
		$dt_jan   = 0;
		foreach ($leaf_jan as $r) {
			if ($r->pattern_level === null || !$r->is_leaf || $r->is_dup) {
				continue;
			}
			if ($this->acc_posting_model->is_pl($r->no_perkiraan)) {
				$pl_jan += (float) $r->saldoawal;
			}
			if ($r->no_perkiraan === Acc_posting_model::LABA_DITAHAN) {
				$dt_jan = (float) $r->saldoawal;
			}
		}
		$dt_des = isset($des_end[Acc_posting_model::LABA_DITAHAN]) ? $des_end[Acc_posting_model::LABA_DITAHAN] : null;
		if ($dt_des === null) {
			$out['block'] = $out['block'] ?: 'Akun laba ditahan ' . Acc_posting_model::LABA_DITAHAN . ' tidak ada di acc_coa ' . $out['des']['label'] . '.';
		}
		$expected_dt = ($dt_des !== null ? $dt_des : 0) + $laba_des;
		$out['summary'] = array(
			'laba_des'        => round($laba_des, 2),
			'ditahan_des'     => $dt_des !== null ? round($dt_des, 2) : null,
			'ditahan_jan'     => round($dt_jan, 2),
			'ditahan_harapan' => round($expected_dt, 2),
			'pl_jan'          => round($pl_jan, 2),
			'coa_jan'         => count($coa_jan),
			'jan_posted'      => $jan_row && $jan_row->stspost === '1',
		);
		$out['sudah'] = $coa_jan && abs($pl_jan) < 0.005 && abs($dt_jan - $expected_dt) < 0.005;
		return $out;
	}

	public function tutup_tahun($kdcab, $active)
	{
		$st = $this->tahun_status($kdcab, $active);
		if ($st['block'] !== null) {
			return array('ok' => false, 'message' => $st['block']);
		}
		$res = $this->acc_posting_model->carry_forward($kdcab, 12, $st['des']['thn']);
		if (!$res['ok']) {
			return $res;
		}
		$after = $this->tahun_status($kdcab, $active);
		if (!$after['sudah']) {
			return array('ok' => false, 'message' => 'Saldo awal ' . $active['label'] . ' belum sesuai setelah proses. Periksa acc_coa.');
		}
		// Bila Januari sudah pernah diposting, saldo awalnya baru diubah: posting ulang agar saldo Februari ikut benar.
		return array(
			'ok'          => true,
			'tahun'       => $st['des']['thn'],
			'periode'     => $active['label'],
			'laba_rugi'   => -$res['laba_rugi'],
			'ditahan'     => $after['summary']['ditahan_jan'],
			'next_dibuat' => $res['next_dibuat'],
			'repost'      => $after['summary']['jan_posted'],
		);
	}
}
