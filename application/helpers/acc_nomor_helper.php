<?php defined('BASEPATH') || exit('No direct script access allowed');

/*
 * Penomoran jurnal bersama untuk modul Accounting dan modul ERP (invoice, penerimaan, pembayaran, dll).
 * Semua jurnal ditulis ke tabel acc_* di database default (tidak memakai DBACC / gl_metalsindo lagi).
 *
 * Format (sama dengan menu Jurnal Umum / Uang Masuk / Uang Keluar):
 *   JV  : <kdcab>JV<yy><5 digit>  mis. 101-AJV2600001   header acc_javh
 *   BUM : <kdcab>BM<yy><5 digit>  mis. 101-ABM2600001   header acc_jarh
 *   BUK : <kdcab>BK<yy><5 digit>  mis. 101-ABK2600001   header acc_japh
 *   kdcab = nocab + '-' + subcab dari acc_pastibisa_tb_cabang (101 -> 101-A). yy = tahun tanggal transaksi.
 * Urutan = nomor terbesar berpanjang standar di header dan acc_jurnal (tipe sama) + 1, per tahun.
 * Counter lama pastibisa_tb_cabang.nomorJC / nobum / nobuk tidak dipakai untuk nomor ini.
 *
 * Kunci: GET_LOCK dengan nama yang sama dengan modul Accounting (acc_jurnal_umum, acc_kas_BUM, acc_kas_BUK).
 * acc_nomor() mengambil kunci dan menahannya sampai request selesai (dilepas di shutdown), karena controller
 * ERP menulis header/detail setelah nomor diambil. Panggilan berikutnya di request yang sama memakai kunci itu.
 */

if (!function_exists('acc_nomor_config')) {
	function acc_nomor_config($jenis)
	{
		$map = array(
			'JV'  => array('kode' => 'JV', 'header' => 'acc_javh', 'lock' => 'acc_jurnal_umum'),
			'BUM' => array('kode' => 'BM', 'header' => 'acc_jarh', 'lock' => 'acc_kas_BUM'),
			'BUK' => array('kode' => 'BK', 'header' => 'acc_japh', 'lock' => 'acc_kas_BUK'),
		);
		$jenis = strtoupper((string) $jenis);
		return isset($map[$jenis]) ? $map[$jenis] + array('tipe' => $jenis) : null;
	}
}

if (!function_exists('acc_kdcab')) {
	/* '101' -> '101-A' (subcab dari acc_pastibisa_tb_cabang). Nilai yang sudah berbentuk '101-A' dikembalikan apa adanya. */
	function acc_kdcab($nocab = '101')
	{
		static $cache = array();
		$nocab = trim((string) $nocab);
		if ($nocab === '') {
			$nocab = '101';
		}
		if (preg_match('/^\d{3}-[A-Z]$/', $nocab)) {
			return $nocab;
		}
		if (!isset($cache[$nocab])) {
			$CI  = &get_instance();
			$row = $CI->db->query('SELECT subcab FROM acc_pastibisa_tb_cabang WHERE nocab = ? ORDER BY id LIMIT 1', array($nocab))->row();
			$sub = $row && trim((string) $row->subcab) !== '' ? trim((string) $row->subcab) : 'A';
			$cache[$nocab] = $nocab . '-' . $sub;
		}
		return $cache[$nocab];
	}
}

if (!function_exists('acc_nomor_next')) {
	/* Nomor berikutnya tanpa mengambil kunci. Pemanggil harus sudah memegang kunci acc_nomor_config($jenis)['lock']. */
	function acc_nomor_next($jenis, $tgl = null, $nocab = '101')
	{
		$cfg = acc_nomor_config($jenis);
		if (!$cfg) {
			return null;
		}
		$t      = $tgl ? strtotime((string) $tgl) : false;
		$yy     = date('y', $t && $t > 0 ? $t : time());
		$prefix = acc_kdcab($nocab) . $cfg['kode'] . $yy;
		$CI     = &get_instance();
		$like   = $CI->db->escape_like_str($prefix) . '%';
		$len    = strlen($prefix) + 5;
		$pos    = strlen($prefix) + 1;
		$row    = $CI->db->query(
			"SELECT GREATEST(
				IFNULL((SELECT MAX(CAST(SUBSTRING(nomor, ?) AS UNSIGNED)) FROM `{$cfg['header']}` WHERE nomor LIKE ? AND LENGTH(nomor) = ?), 0),
				IFNULL((SELECT MAX(CAST(SUBSTRING(nomor, ?) AS UNSIGNED)) FROM acc_jurnal WHERE tipe = ? AND nomor LIKE ? AND LENGTH(nomor) = ?), 0)
			) n",
			array($pos, $like, $len, $pos, $cfg['tipe'], $like, $len)
		)->row();
		return $prefix . sprintf('%05d', ($row ? (int) $row->n : 0) + 1);
	}
}

if (!function_exists('acc_nomor')) {
	/* Ambil kunci (sekali per request, dilepas saat request selesai) lalu nomor berikutnya. Dipakai modul ERP. */
	function acc_nomor($jenis, $tgl = null, $nocab = '101')
	{
		static $held = array();
		$cfg = acc_nomor_config($jenis);
		if (!$cfg) {
			return null;
		}
		$CI = &get_instance();
		if (!isset($held[$cfg['lock']])) {
			$l = $CI->db->query('SELECT GET_LOCK(?, 15) l', array($cfg['lock']))->row();
			if ($l && (int) $l->l === 1) {
				$held[$cfg['lock']] = true;
				$name = $cfg['lock'];
				register_shutdown_function(function () use ($name) {
					$ci = &get_instance();
					if ($ci && isset($ci->db) && $ci->db->conn_id) {
						$ci->db->query('SELECT RELEASE_LOCK(?)', array($name));
					}
				});
			} else {
				log_message('error', 'acc_nomor: gagal mengambil kunci ' . $cfg['lock'] . ', nomor diambil tanpa kunci.');
			}
		}
		return acc_nomor_next($jenis, $tgl, $nocab);
	}
}

if (!trait_exists('Acc_nomor_jurnal')) {
	/*
	 * Pengganti fungsi nomor di semua salinan Jurnal_model ERP (jurnal_nomor, pembayaran_material,
	 * metode_pembelian, purchase_order_payment). Nama dan parameter fungsi lama dipertahankan agar
	 * controller tidak perlu diubah.
	 */
	trait Acc_nomor_jurnal
	{
		function get_Nomor_Jurnal_Sales($Cabang = '', $Tgl_Inv = '')
		{
			return acc_nomor('JV', $Tgl_Inv, $Cabang);
		}

		function get_Nomor_Jurnal_Sales_close($Cabang = '', $Tgl_Inv = '')
		{
			return acc_nomor('JV', $Tgl_Inv, $Cabang);
		}

		function get_Nomor_Jurnal_BUM($Cabang = '', $Tgl_Inv = '')
		{
			return acc_nomor('BUM', $Tgl_Inv, $Cabang);
		}

		function get_Nomor_Jurnal_BUK($Cabang = '', $Tgl_Inv = '', $tipe = 'KAS')
		{
			return acc_nomor('BUK', $Tgl_Inv, $Cabang);
		}

		function get_Nomor_Jurnal_BUK2($Cabang = '', $Tgl_Inv = '')
		{
			return acc_nomor('BUK', $Tgl_Inv, $Cabang);
		}

		public function get_no_buk($cabang = '101', $Tgl_Inv = '')
		{
			return acc_nomor('BUK', $Tgl_Inv, $cabang);
		}

		/* Jurnal memorial aset (JM) dan pembelian antar cabang (JP): format lama, counter acc_pastibisa_tb_cabang, naik lewat update_Nomor_Jurnal. */
		function get_Nomor_Jurnal_Memorial($Cabang = '', $Tgl_Inv = '')
		{
			return $this->acc_counter_nomor($Cabang, $Tgl_Inv, 'nomorJM', '-JM');
		}

		function get_Nomor_Jurnal_Pembelian($Cabang = '', $Tgl_Inv = '')
		{
			return $this->acc_counter_nomor($Cabang, $Tgl_Inv, 'nomorJP', '-JP');
		}

		function update_Nomor_Jurnal($Cabang = '', $tipe = 'BUM')
		{
			$fields = array('bum' => 'nobum', 'jp' => 'nomorJP', 'jm' => 'nomorJM', 'js' => 'nomorJC');
			$t      = strtolower((string) $tipe);
			if (isset($fields[$t])) {
				$f = $fields[$t];
				$this->db->query("UPDATE acc_pastibisa_tb_cabang SET `$f` = IFNULL(`$f`, 0) + 1 WHERE nocab = ?", array((string) $Cabang));
			}
		}

		function update_Nomor_Jurnal_BUK($Cabang = '', $tipe = 'KAS')
		{
			$this->db->query('UPDATE acc_pastibisa_tb_cabang SET nobuk = IFNULL(nobuk, 0) + 1 WHERE nocab = ?', array((string) $Cabang));
		}

		protected function acc_counter_nomor($Cabang, $Tgl_Inv, $field, $kode)
		{
			$Cabang = (string) $Cabang;
			$row    = $this->db->query("SELECT subcab, `$field` n FROM acc_pastibisa_tb_cabang WHERE nocab = ? ORDER BY id LIMIT 1", array($Cabang))->row();
			$sub    = $row && trim((string) $row->subcab) !== '' ? trim((string) $row->subcab) : 'A';
			$urut   = ($row ? (int) $row->n : 0) + 1;
			$t      = $Tgl_Inv ? strtotime((string) $Tgl_Inv) : false;
			return $Cabang . '-' . $sub . $kode . date('y', $t && $t > 0 ? $t : time()) . str_pad($urut, 5, '0', STR_PAD_LEFT);
		}
	}
}
