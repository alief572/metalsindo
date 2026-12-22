<?php defined('BASEPATH') || exit('No direct script access allowed');

/*
 * Model Master Jurnal (modul Accounting), konsep master/jurnal_header gl_metalsindo.
 * Tabel (database default):
 *   acc_master_oto_jurnal_header : kode_master_jurnal (BUM001/BUK001/JV001), nama, keterangan, tipe, jenis_jurnal, eksekusi
 *   acc_master_oto_jurnal_detail : baris akun per kode_master_jurnal (no_perkiraan, posisi D/K, + kolom lama)
 * Kolom lama yang tidak tampil di form (menu, field, keterangan, parameter_no, cara_insert, eksekusi)
 * dipertahankan saat edit, diisi default saat tambah.
 */
class Acc_master_jurnal_model extends CI_Model
{
	const MAX_ROWS    = 30;
	const MAX_NAMA    = 50;
	const MAX_KET     = 150;
	const DEF_EKSEKUSI = 'SAVE';

	protected $tipe_valid = array('BUM', 'BUK', 'JV');

	public function tipe_list()
	{
		return $this->tipe_valid;
	}

	/* array(kode => label) datar dari config acc_jenis_transaksi. */
	public function jenis_flat()
	{
		$this->load->config('accounting/acc_jenis_transaksi');
		$out = array();
		foreach ((array) $this->config->item('acc_jenis_transaksi') as $items) {
			foreach ($items as $k => $v) {
				$out[$k] = $v;
			}
		}
		return $out;
	}

	public function jenis_grouped()
	{
		$this->load->config('accounting/acc_jenis_transaksi');
		return (array) $this->config->item('acc_jenis_transaksi');
	}

	// ------------------------------------------------------------------
	// Baca
	// ------------------------------------------------------------------

	public function get_list()
	{
		return $this->db->query(
			'SELECT h.*, (SELECT COUNT(*) FROM acc_master_oto_jurnal_detail d WHERE d.kode_master_jurnal = h.kode_master_jurnal) jml_detail
			FROM acc_master_oto_jurnal_header h ORDER BY h.tipe, h.kode_master_jurnal'
		)->result();
	}

	public function get_header($kode)
	{
		return $this->db->query(
			'SELECT * FROM acc_master_oto_jurnal_header WHERE kode_master_jurnal = ? ORDER BY id LIMIT 1',
			array((string) $kode)
		)->row();
	}

	/*
	 * Detail + nama perkiraan dari acc_master_coa cabang aktif.
	 * Nama diambil dengan query terpisah: collation acc_master_coa (latin1_general_ci)
	 * berbeda dengan tabel jurnal (latin1_swedish_ci), JOIN langsung memicu error 1267.
	 */
	public function get_detail($kode, $kdcab)
	{
		$rows = $this->db->query(
			'SELECT * FROM acc_master_oto_jurnal_detail WHERE kode_master_jurnal = ? ORDER BY id',
			array((string) $kode)
		)->result();
		$nos = array();
		foreach ($rows as $r) {
			$nos[(string) $r->no_perkiraan] = true;
		}
		$names = array();
		if ($nos) {
			$q = $this->db->select('no_perkiraan, nama')
				->where('kdcab', (string) $kdcab)
				->where_in('no_perkiraan', array_map('strval', array_keys($nos)))
				->order_by('id', 'DESC')
				->get('acc_master_coa')->result();
			foreach ($q as $c) {
				$names[$c->no_perkiraan] = trim((string) $c->nama); // id terkecil menang
			}
		}
		foreach ($rows as $r) {
			$r->nama_perkiraan = isset($names[$r->no_perkiraan]) ? $names[$r->no_perkiraan] : null;
		}
		return $rows;
	}

	/* Akun posting (level 5) cabang aktif: array(no => nama). */
	public function get_coa_options($kdcab)
	{
		$rows = $this->db->query(
			"SELECT no_perkiraan, nama FROM acc_master_coa WHERE kdcab = ? AND `level` = '5' ORDER BY no_perkiraan",
			array((string) $kdcab)
		)->result();
		$out = array();
		foreach ($rows as $r) {
			if (!isset($out[$r->no_perkiraan])) {
				$out[$r->no_perkiraan] = trim((string) $r->nama);
			}
		}
		return $out;
	}

	/* Pratinjau kode berikutnya per tipe, mis. JV007. */
	public function next_kode($tipe)
	{
		$tipe = strtoupper((string) $tipe);
		if (!in_array($tipe, $this->tipe_valid, true)) {
			return null;
		}
		$rows = $this->db->query(
			'SELECT kode_master_jurnal FROM acc_master_oto_jurnal_header WHERE kode_master_jurnal LIKE ?',
			array($tipe . '%')
		)->result();
		$max = 0;
		foreach ($rows as $r) {
			if (preg_match('/^' . $tipe . '(\d+)$/', (string) $r->kode_master_jurnal, $m)) {
				$max = max($max, (int) $m[1]);
			}
		}
		return $tipe . sprintf('%03d', $max + 1);
	}

	// ------------------------------------------------------------------
	// Tulis
	// ------------------------------------------------------------------

	/*
	 * $kode = '' tambah, selain itu ubah.
	 * $in   = array(tipe, nama_jurnal, keterangan_header, jenis_jurnal, detail => array(array(id, no_perkiraan, posisi, keterangan_coa)))
	 */
	public function save($kode, $in, $kdcab)
	{
		$kode = trim((string) $kode);
		$old  = null;
		if ($kode !== '') {
			$old = $this->get_header($kode);
			if (!$old) {
				return $this->fail('Master jurnal tidak ditemukan.');
			}
		}

		$tipe  = strtoupper(trim((string) (isset($in['tipe']) ? $in['tipe'] : '')));
		$nama  = $this->clean(isset($in['nama_jurnal']) ? $in['nama_jurnal'] : '');
		$ket   = $this->clean(isset($in['keterangan_header']) ? $in['keterangan_header'] : '');
		$jenis = trim((string) (isset($in['jenis_jurnal']) ? $in['jenis_jurnal'] : ''));

		if ($old) {
			$tipe = $old->tipe; // tipe ikut kode, tidak bisa diubah
		} elseif (!in_array($tipe, $this->tipe_valid, true)) {
			return $this->fail('Tipe jurnal harus BUM, BUK, atau JV.');
		}
		$jenis_ok = isset($this->jenis_flat()[$jenis]) || ($old && $jenis !== '' && $jenis === (string) $old->jenis_jurnal);
		if (!$jenis_ok) {
			return $this->fail('Jenis transaksi belum dipilih.');
		}
		if ($nama === '') {
			return $this->fail('Nama jurnal wajib diisi.');
		}
		if (mb_strlen($nama) > self::MAX_NAMA) {
			return $this->fail('Nama jurnal maksimal ' . self::MAX_NAMA . ' karakter.');
		}
		if ($ket === '') {
			return $this->fail('Keterangan wajib diisi.');
		}
		if (mb_strlen($ket) > self::MAX_KET) {
			return $this->fail('Keterangan maksimal ' . self::MAX_KET . ' karakter.');
		}

		$rows = $this->build_detail($kode, isset($in['detail']) ? $in['detail'] : array(), $kdcab);
		if (isset($rows['ok'])) {
			return $rows; // error
		}

		// Kunci agar dua user tidak mengambil kode yang sama (tabel MyISAM, tanpa unique key).
		$lock = $this->db->query("SELECT GET_LOCK('acc_master_jurnal', 10) l")->row();
		if (!$lock || (int) $lock->l !== 1) {
			return $this->fail('Sistem sibuk, coba lagi.');
		}
		try {
			if (!$old) {
				$kode = $this->next_kode($tipe);
				$this->db->insert('acc_master_oto_jurnal_header', array(
					'kode_master_jurnal' => $kode,
					'nama_jurnal'        => $nama,
					'keterangan_header'  => $ket,
					'tipe'               => $tipe,
					'jenis_jurnal'       => $jenis,
					'eksekusi'           => self::DEF_EKSEKUSI,
				));
			} else {
				$this->db->where('kode_master_jurnal', $kode)->update('acc_master_oto_jurnal_header', array(
					'nama_jurnal'       => $nama,
					'keterangan_header' => $ket,
					'jenis_jurnal'      => $jenis,
				));
			}
			foreach ($rows as &$r) {
				$r['kode_master_jurnal'] = $kode;
			}
			unset($r);

			$this->db->trans_start();
			$this->db->where('kode_master_jurnal', $kode)->delete('acc_master_oto_jurnal_detail');
			$this->db->insert_batch('acc_master_oto_jurnal_detail', $rows);
			$this->db->trans_complete();
		} finally {
			$this->db->query("SELECT RELEASE_LOCK('acc_master_jurnal')");
		}

		if (!$this->db->trans_status()) {
			return $this->fail('Gagal menyimpan detail jurnal.');
		}
		return array('ok' => true, 'kode_master_jurnal' => $kode, 'baru' => !$old, 'jml_detail' => count($rows));
	}

	/*
	 * Susun baris detail. Kolom tersembunyi diambil dari baris lama (berdasarkan id) bila ada,
	 * bila baris baru: keterangan = nama perkiraan, parameter_no = nomor urut, menu/field = 'kosong', cara_insert = 'otomatis'.
	 */
	protected function build_detail($kode, $detail, $kdcab)
	{
		if (!is_array($detail) || !$detail) {
			return $this->fail('Detail jurnal minimal 1 baris.');
		}
		if (count($detail) > self::MAX_ROWS) {
			return $this->fail('Detail jurnal maksimal ' . self::MAX_ROWS . ' baris.');
		}

		$old_rows = array();
		$old_nos  = array();
		if ($kode !== '') {
			foreach ($this->db->get_where('acc_master_oto_jurnal_detail', array('kode_master_jurnal' => $kode))->result() as $o) {
				$old_rows[(int) $o->id]       = $o;
				$old_nos[$o->no_perkiraan] = true;
			}
		}
		$coa = $this->get_coa_options($kdcab);

		$out = array();
		$n   = 0;
		$max_param = 0;
		foreach ($old_rows as $o) {
			if (ctype_digit((string) $o->parameter_no)) {
				$max_param = max($max_param, (int) $o->parameter_no);
			}
		}
		foreach ($detail as $d) {
			$n++;
			$no     = trim((string) (isset($d['no_perkiraan']) ? $d['no_perkiraan'] : ''));
			$posisi = strtoupper(trim((string) (isset($d['posisi']) ? $d['posisi'] : '')));
			$id     = isset($d['id']) ? (int) $d['id'] : 0;
			$ket_coa = $this->clean(isset($d['keterangan_coa']) ? $d['keterangan_coa'] : '');

			if ($no === '') {
				return $this->fail('Baris ' . $n . ': no. perkiraan belum dipilih.');
			}
			// Akun lama yang tidak ada di COA cabang ini tetap boleh disimpan agar data lama bisa diedit.
			if (!isset($coa[$no]) && !isset($old_nos[$no])) {
				return $this->fail('Baris ' . $n . ': no. perkiraan ' . $no . ' tidak ada di COA level 5 cabang ' . $kdcab . '.');
			}
			if ($posisi !== 'D' && $posisi !== 'K') {
				return $this->fail('Baris ' . $n . ': posisi harus Debet atau Kredit.');
			}
			if (mb_strlen($ket_coa) > self::MAX_KET) {
				return $this->fail('Baris ' . $n . ': keterangan COA maksimal ' . self::MAX_KET . ' karakter.');
			}

			$o = isset($old_rows[$id]) ? $old_rows[$id] : null;
			if ($o) {
				unset($old_rows[$id]); // satu baris lama dipakai satu kali
			}
			$nama = isset($coa[$no]) ? $coa[$no] : '';
			$out[] = array(
				'kode_master_jurnal' => $kode,
				'menu'               => $o ? $o->menu : 'kosong',
				'no_perkiraan'       => $no,
				'keterangan'         => $o && $o->no_perkiraan === $no ? $o->keterangan : mb_substr($nama, 0, self::MAX_KET),
				'keterangan_coa'     => $ket_coa !== '' ? $ket_coa : null,
				'parameter_no'       => $o ? $o->parameter_no : (string) (++$max_param),
				'posisi'             => $posisi,
				'field'              => $o ? $o->field : 'kosong',
				'cara_insert'        => $o && $o->cara_insert ? $o->cara_insert : 'otomatis',
			);
		}
		return $out;
	}

	protected function clean($s)
	{
		return trim(preg_replace('/\s+/u', ' ', (string) $s));
	}

	protected function fail($message)
	{
		return array('ok' => false, 'message' => $message);
	}
}
