<?php defined('BASEPATH') || exit('No direct script access allowed');

/*
 * Jurnal Expense Report berdasarkan Kasbon, template Master Jurnal BUK014 "Pengembalian expense".
 *
 * Alur sama dengan pembayaran Request Payment (save_payment, BUK030): baris ditulis ke tabel `jurnal`
 * sebagai draft (stspos kosong), lalu Finance memeriksa dan memposting di menu Payment Jurnal
 * (request_payment/jurnal_save -> acc_jurnal + acc_japh).
 *
 * Urutan baris template BUK014 (parameter_no 1..6):
 *   1 D  COA expense          -> diganti COA per item realisasi (tr_expense_detail.coa)
 *   2 K  Advance Purchase     -> kredit sebesar total kasbon
 *   3 D  Adm Bank Charge      -> debet biaya admin bank (hanya saat pembayaran kurang bayar)
 *   4 K  Bank                 -> kasbon < expense: bank yang dipilih saat pembayaran
 *   5 K  Bank                 -> admin bank
 *   6 D  Bank                 -> kasbon > expense: bank penerima pengembalian
 * COA bank baris 4-6 dipakai sebagai cadangan; nilai sebenarnya diambil dari bank transaksi.
 *
 * Data dokumen (tr_expense_detail):
 *   baris kasbon   : id_kasbon terisi, kasbon = nilai kasbon
 *   baris realisasi: id_kasbon kosong, expense = nilai realisasi
 */
class Expense_jurnal_model extends CI_Model
{
	const KODE = 'BUK014';
	// Kasbon = expense (approve Management): template JV018, langsung ke acc_javh + acc_jurnal
	const KODE_JV = 'JV018';
	const JENIS_TRANS_JV = 'kasbon_expense';

	/* Dokumen expense berbasis kasbon (bukan petty cash)? */
	public function is_kasbon_expense($expense)
	{
		return !empty($expense) && !empty($expense->id_kasbon) && empty($expense->pettycash);
	}

	/* Draft jurnal BUK014 untuk dokumen ini sudah ada? */
	public function exists($no_doc)
	{
		return $this->db->where(array('no_reff' => $no_doc, 'jenis_jurnal' => self::KODE))->count_all_results('jurnal') > 0;
	}

	/*
	 * COA template BUK014 per peran. Hasil: array(ok, message, coa => array(advance, admin, bank_kurang, bank_admin, bank_lebih)).
	 */
	public function template()
	{
		$rows = $this->db->query(
			'SELECT no_perkiraan, posisi FROM acc_master_oto_jurnal_detail WHERE kode_master_jurnal = ? ORDER BY CAST(parameter_no AS UNSIGNED), id',
			array(self::KODE)
		)->result();
		$expect = array(1 => 'K', 2 => 'D', 3 => 'K', 4 => 'K', 5 => 'D');
		if (count($rows) < 6) {
			return $this->fail('Master Jurnal ' . self::KODE . ' belum lengkap (butuh 6 baris).');
		}
		foreach ($expect as $i => $pos) {
			if (strtoupper((string) $rows[$i]->posisi) !== $pos || trim((string) $rows[$i]->no_perkiraan) === '') {
				return $this->fail('Master Jurnal ' . self::KODE . ' baris ' . ($i + 1) . ' harus berposisi ' . ($pos === 'D' ? 'Debet' : 'Kredit') . ' dan berisi COA.');
			}
		}
		return array('ok' => true, 'message' => '', 'coa' => array(
			'advance'     => $rows[1]->no_perkiraan,
			'admin'       => $rows[2]->no_perkiraan,
			'bank_kurang' => $rows[3]->no_perkiraan,
			'bank_admin'  => $rows[4]->no_perkiraan,
			'bank_lebih'  => $rows[5]->no_perkiraan,
		));
	}

	/*
	 * Baris expense (debet per item) dan advance (kredit total kasbon).
	 * Hasil: array(ok, message, lines, total_kasbon, total_expense).
	 */
	public function lines_kasbon($expense, $tpl)
	{
		$details = $this->db->get_where('tr_expense_detail', array('no_doc' => $expense->no_doc))->result();
		$lines = array();
		$total_kasbon = 0;
		$total_expense = 0;
		foreach ($details as $d) {
			if (!empty($d->id_kasbon)) {
				$total_kasbon += (float) $d->kasbon;
				continue;
			}
			$nilai = (float) $d->expense;
			if ($nilai <= 0) {
				continue;
			}
			if (trim((string) $d->coa) === '') {
				return $this->fail('COA expense belum diisi pada item: ' . $d->deskripsi);
			}
			$lines[] = $this->line($d->coa, 'Realisasi ' . $expense->id_kasbon . ' - ' . $d->deskripsi, $nilai, 0);
			$total_expense += $nilai;
		}
		if ($total_kasbon > 0) {
			$lines[] = $this->line($tpl['coa']['advance'], 'Pertanggungjawaban Kasbon ' . $expense->id_kasbon, 0, $total_kasbon);
		}
		return array('ok' => true, 'message' => '', 'lines' => $lines, 'total_kasbon' => round($total_kasbon), 'total_expense' => round($total_expense));
	}

	/*
	 * Kasbon = expense: dipanggil saat approve Management.
	 * Template Master Jurnal JV018 "Pengembalian kasbon jika expense vs kasbon sama":
	 *   Debet  : COA per item realisasi (COA yang dipilih saat PR); COA template dipakai bila item belum ber-COA
	 *   Kredit : COA template (Advance Purchase) sebesar nilai kasbon
	 * Ditulis langsung ke acc_javh + acc_jurnal (tipe JV, nomor 101-AJVyy.....), tanpa DBACC.
	 */
	public function buat_saat_approve($expense)
	{
		if (!$this->is_kasbon_expense($expense) || (float) $expense->kurang_bayar > 0 || (float) $expense->lebih_bayar > 0) {
			return array('ok' => true, 'message' => '', 'nomor' => '');
		}
		if ($this->exists_jv($expense->no_doc)) {
			return array('ok' => true, 'message' => '', 'nomor' => '');
		}

		$tpl = $this->template_jv();
		if (!$tpl['ok']) {
			return $tpl;
		}

		// Baris debet per item realisasi + kredit advance sebesar total kasbon
		$details = $this->db->get_where('tr_expense_detail', array('no_doc' => $expense->no_doc))->result();
		$lines = array();
		$total_kasbon = 0;
		foreach ($details as $d) {
			if (!empty($d->id_kasbon)) {
				$total_kasbon += (float) $d->kasbon;
				continue;
			}
			$nilai = (float) $d->expense;
			if ($nilai <= 0) {
				continue;
			}
			$coa = trim((string) $d->coa) !== '' ? trim((string) $d->coa) : $tpl['debet'];
			$lines[] = $this->line($coa, 'Realisasi ' . $expense->id_kasbon . ' - ' . $d->deskripsi, $nilai, 0);
		}
		if ($total_kasbon > 0) {
			$lines[] = $this->line($tpl['kredit'], 'Pertanggungjawaban Kasbon ' . $expense->id_kasbon, 0, $total_kasbon);
		}

		return $this->simpan_jv($expense, $lines, date('Y-m-d'));
	}

	/* COA Debet & Kredit template JV018. */
	public function template_jv()
	{
		$rows = $this->db->query(
			'SELECT no_perkiraan, posisi FROM acc_master_oto_jurnal_detail WHERE kode_master_jurnal = ? ORDER BY CAST(parameter_no AS UNSIGNED), id',
			array(self::KODE_JV)
		)->result();
		$debet = '';
		$kredit = '';
		foreach ($rows as $r) {
			$pos = strtoupper(substr(trim((string) $r->posisi), 0, 1));
			$coa = trim((string) $r->no_perkiraan);
			if ($coa === '') {
				continue;
			}
			if ($pos === 'D' && $debet === '') {
				$debet = $coa;
			} elseif ($pos === 'K' && $kredit === '') {
				$kredit = $coa;
			}
		}
		if ($debet === '' || $kredit === '') {
			return $this->fail('Master Jurnal ' . self::KODE_JV . ' belum lengkap (butuh 1 baris Debet dan 1 baris Kredit berisi COA).');
		}
		return array('ok' => true, 'message' => '', 'debet' => $debet, 'kredit' => $kredit);
	}

	/* Jurnal JV018 untuk dokumen ini sudah ada di acc_jurnal? */
	public function exists_jv($no_doc)
	{
		return $this->db->where(array('no_reff' => substr((string) $no_doc, 0, 25), 'jenis_trans' => self::JENIS_TRANS_JV))
			->count_all_results('acc_jurnal') > 0;
	}

	/* Tulis jurnal JV ke acc_javh (header) + acc_jurnal (detail). */
	protected function simpan_jv($expense, $lines, $tgl)
	{
		$debet = 0;
		$kredit = 0;
		foreach ($lines as $l) {
			$debet += $l['debet'];
			$kredit += $l['kredit'];
		}
		if ($debet <= 0 || $debet !== $kredit) {
			return $this->fail('Jurnal ' . self::KODE_JV . ' tidak balance (debet ' . number_format($debet) . ', kredit ' . number_format($kredit) . ').');
		}

		$this->load->model('jurnal_nomor/Jurnal_model');
		$nomor = $this->Jurnal_model->get_Nomor_Jurnal_Sales('101', $tgl);
		if (empty($nomor)) {
			return $this->fail('Gagal membuat nomor jurnal JV.');
		}

		$user = (string) $this->auth->user_id();
		$ket_header = 'PERTANGGUNGJAWABAN KASBON ' . $expense->id_kasbon . ' - ' . $expense->no_doc;
		$rows = array();
		foreach ($lines as $l) {
			$rows[] = array(
				'tipe'         => 'JV',
				'nomor'        => $nomor,
				'tanggal'      => $tgl,
				'no_perkiraan' => substr((string) $l['coa'], 0, 10),
				'keterangan'   => mb_substr($l['keterangan'] . ' (' . $expense->no_doc . ')', 0, 350),
				'no_reff'      => substr((string) $expense->no_doc, 0, 25),
				'debet'        => $l['debet'],
				'kredit'       => $l['kredit'],
				'jenis_trans'  => self::JENIS_TRANS_JV,
				'stspos'       => '0',
				'created_on'   => date('Y-m-d H:i:s'),
				'created_by'   => $user,
			);
		}

		$header = array(
			'nomor'         => $nomor,
			'tgl'           => $tgl,
			'jml'           => $debet,
			'kdcab'         => '101',
			'koreksi_no'    => '-',
			'jenis'         => 'V',
			'keterangan'    => mb_substr($ket_header, 0, 350),
			'bulan'         => (int) date('n', strtotime($tgl)),
			'tahun'         => (int) date('Y', strtotime($tgl)),
			'user_id'       => substr($user, 0, 20),
			'memo'          => '',
			'tgl_jvkoreksi' => $tgl,
		);

		if (!$this->db->insert_batch('acc_jurnal', $rows)) {
			return $this->fail('Gagal menyimpan jurnal ' . self::KODE_JV . ' ke acc_jurnal.');
		}
		if (!$this->db->insert('acc_javh', $header)) {
			$this->db->delete('acc_jurnal', array('nomor' => $nomor, 'jenis_trans' => self::JENIS_TRANS_JV));
			return $this->fail('Gagal menyimpan header jurnal ' . self::KODE_JV . ' ke acc_javh.');
		}
		return array('ok' => true, 'message' => '', 'nomor' => $nomor);
	}

	/*
	 * Kasbon > expense: dipanggil setelah pengembalian disetujui. Jurnal dibuat sekali, saat total pengembalian
	 * yang disetujui sudah sama dengan lebih bayar. Satu baris debet bank per pengembalian.
	 */
	public function buat_saat_pengembalian($expense)
	{
		if (!$this->is_kasbon_expense($expense) || (float) $expense->lebih_bayar <= 0) {
			return array('ok' => true, 'message' => '', 'nomor' => '');
		}
		$returns = $this->db->order_by('id', 'ASC')->get_where('tr_pengembalian_expense', array('no_doc' => $expense->no_doc, 'status' => 1))->result();
		$total_return = 0;
		foreach ($returns as $r) {
			$total_return += (float) $r->transfer_jumlah;
		}
		if (round($total_return) < round((float) $expense->lebih_bayar)) {
			return array('ok' => true, 'message' => '', 'nomor' => ''); // belum lunas, tunggu pengembalian berikutnya
		}

		$tpl = $this->template();
		if (!$tpl['ok']) {
			return $tpl;
		}
		$res = $this->lines_kasbon($expense, $tpl);
		if (!$res['ok']) {
			return $res;
		}
		$lines = $res['lines'];
		$tgl = date('Y-m-d');
		foreach ($returns as $r) {
			$coa = trim((string) $r->transfer_coa_bank) !== '' ? $r->transfer_coa_bank : $tpl['coa']['bank_lebih'];
			// debet bank masuk sebelum baris kredit advance
			array_splice($lines, count($lines) - 1, 0, array($this->line($coa, 'Pengembalian Kelebihan Kasbon ' . $expense->id_kasbon, (float) $r->transfer_jumlah, 0)));
			if (!empty($r->transfer_tanggal) && strtotime($r->transfer_tanggal)) {
				$tgl = date('Y-m-d', strtotime($r->transfer_tanggal));
			}
		}
		return $this->simpan($expense, $lines, $tgl);
	}

	/*
	 * Kasbon < expense: baris debet expense, kredit advance, debet admin untuk save_payment Request Payment.
	 * Baris bank (kredit nilai bayar + kredit admin) tetap ditambahkan save_payment.
	 */
	public function lines_pembayaran($expense, $bank_admin)
	{
		$tpl = $this->template();
		if (!$tpl['ok']) {
			return $tpl;
		}
		$res = $this->lines_kasbon($expense, $tpl);
		if (!$res['ok']) {
			return $res;
		}
		if ((float) $bank_admin > 0) {
			$res['lines'][] = $this->line($tpl['coa']['admin'], 'Biaya Admin Bank ' . $expense->no_doc, (float) $bank_admin, 0);
		}
		return $res;
	}

	/* Tulis draft ke tabel `jurnal` (pola request_payment/save_payment). */
	protected function simpan($expense, $lines, $tgl)
	{
		if ($this->exists($expense->no_doc)) {
			return array('ok' => true, 'message' => '', 'nomor' => '');
		}
		$debet = 0;
		$kredit = 0;
		foreach ($lines as $l) {
			$debet += $l['debet'];
			$kredit += $l['kredit'];
		}
		if ($debet <= 0 || $debet !== $kredit) {
			return $this->fail('Jurnal ' . self::KODE . ' tidak balance (debet ' . number_format($debet) . ', kredit ' . number_format($kredit) . ').');
		}

		$nomor = self::KODE . date('ymd') . rand(1000, 9999) . '1';
		$rows = array();
		foreach ($lines as $l) {
			$rows[] = array(
				'nomor'        => $nomor,
				'tanggal'      => $tgl,
				'tipe'         => 'BUK',
				'no_perkiraan' => $l['coa'],
				'keterangan'   => mb_substr($l['keterangan'] . ' (' . $expense->no_doc . ')', 0, 350),
				'no_request'   => $expense->no_doc,
				'debet'        => $l['debet'],
				'kredit'       => $l['kredit'],
				'no_reff'      => $expense->no_doc,
				'jenis_jurnal' => self::KODE,
				'nocust'       => $expense->nama,
			);
		}
		if (!$this->db->insert_batch('jurnal', $rows)) {
			return $this->fail('Gagal menyimpan draft jurnal ' . self::KODE . '.');
		}
		return array('ok' => true, 'message' => '', 'nomor' => $nomor);
	}

	public function line($coa, $ket, $debet, $kredit)
	{
		return array('coa' => $coa, 'keterangan' => $ket, 'debet' => (int) round($debet), 'kredit' => (int) round($kredit));
	}

	protected function fail($message)
	{
		return array('ok' => false, 'message' => $message);
	}
}
