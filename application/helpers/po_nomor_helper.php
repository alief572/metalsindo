<?php defined('BASEPATH') || exit('No direct script access allowed');

/*
 * Nomor sistem PO (no_po) bersama untuk PO Material (tr_purchase_order) dan PO Non Material
 * (tr_purchase_order_non_material). Perbaikan 2026-12-11.
 *
 * Masalah lama: masing-masing generate_code hanya melihat tabel header-nya sendiri, padahal
 *  - kedua jenis PO memakai format yang sama (P + tahun 2 digit + 5 digit) dan tr_top_po hanya dikunci no_po;
 *  - dt_trans_po masih menyimpan detail PO lama tanpa header (P2600691-P2601011) yang dipakai incoming dan stok.
 * Akibatnya nomor baru bisa bentrok dan PO baru "mewarisi" detail atau termin milik PO lain.
 *
 * Aturan: nomor berikutnya = nomor terbesar di kedua tabel header (tahun yang sama) + 1,
 * lalu dilompati selama nomor itu sudah dipakai di header, dt_trans_po, atau tr_top_po.
 */
if (!function_exists('po_nomor_berikut')) {
	function po_nomor_berikut($thn = '')
	{
		$CI = &get_instance();
		$thn = $thn !== '' ? substr((string) $thn, -2) : date('y');
		$pref = 'P' . $thn;
		$pola = $pref . '_____';

		$max = 0;
		foreach (array('tr_purchase_order', 'tr_purchase_order_non_material') as $tabel) {
			$r = $CI->db->query("SELECT MAX(CAST(SUBSTRING(no_po, 4, 5) AS UNSIGNED)) AS n FROM $tabel WHERE no_po LIKE ?", array($pola))->row();
			$max = max($max, (int) ($r ? $r->n : 0));
		}

		do {
			$max++;
			$no = $pref . str_pad($max, 5, '0', STR_PAD_LEFT);
			$dipakai = $CI->db->query(
				"SELECT (SELECT COUNT(*) FROM tr_purchase_order WHERE no_po = ?)
				      + (SELECT COUNT(*) FROM tr_purchase_order_non_material WHERE no_po = ?)
				      + (SELECT COUNT(*) FROM dt_trans_po WHERE no_po = ?)
				      + (SELECT COUNT(*) FROM tr_top_po WHERE no_po = ?) AS n",
				array($no, $no, $no, $no)
			)->row()->n;
		} while ((int) $dipakai > 0);

		return $no;
	}
}
