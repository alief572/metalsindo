<?php
defined('BASEPATH') or exit('No direct script access allowed');

require_once FCPATH . 'vendor/autoload.php';

/**
 * Wrapper mPDF 8 (Composer) dengan API yang kompatibel dengan mPDF 5 lama.
 *
 * mPDF 5.7.1 di application/libraries/Mpdf.php tidak jalan di PHP 8
 * (konstruktor gaya PHP 4, sintaks $str{0}, dll.). Library ini memakai
 * mpdf/mpdf 8.x dari vendor/ dan menerima argumen konstruktor gaya lama:
 *
 *   $this->load->library('Mpdf8');            // $this->mpdf8
 *   $mpdf = new Mpdf8('utf-8', 'A4-L');        // gaya lama
 *   $mpdf = new Mpdf8(['format' => 'A4-L']);   // gaya mPDF 8
 */
class Mpdf8 extends \Mpdf\Mpdf
{
	public function __construct(
		$mode = '',
		$format = 'A4',
		$default_font_size = 0,
		$default_font = '',
		$mgl = 15,
		$mgr = 15,
		$mgt = 16,
		$mgb = 16,
		$mgh = 9,
		$mgf = 9,
		$orientation = 'P'
	) {
		if (is_array($mode)) {
			$config = $mode;
		} else {
			$config = array(
				'mode'              => $mode !== '' ? $mode : 'utf-8',
				'format'            => $format !== '' ? $format : 'A4',
				'orientation'       => in_array(strtoupper((string) $orientation), array('P', 'L'), true) ? strtoupper($orientation) : 'P',
				'default_font_size' => is_numeric($default_font_size) ? (float) $default_font_size : 0,
				'default_font'      => (string) $default_font,
			);
			// Argumen kosong ('') di kode lama berarti "pakai default"
			$margins = array(
				'margin_left' => $mgl, 'margin_right' => $mgr,
				'margin_top' => $mgt, 'margin_bottom' => $mgb,
				'margin_header' => $mgh, 'margin_footer' => $mgf,
			);
			foreach ($margins as $key => $value) {
				if (is_numeric($value)) {
					$config[$key] = (float) $value;
				}
			}
		}

		if (!isset($config['tempDir'])) {
			$config['tempDir'] = $this->resolveTempDir();
		}

		parent::__construct($config);
	}

	/**
	 * mPDF 5 butuh SetImportUse() sebelum memakai FPDI. Di mPDF 8 fungsi
	 * import selalu aktif, jadi cukup diabaikan.
	 */
	public function SetImportUse()
	{
	}

	private function resolveTempDir()
	{
		$dir = APPPATH . 'cache/mpdf';
		if (!is_dir($dir)) {
			@mkdir($dir, 0775, true);
		}
		return is_dir($dir) && is_writable($dir) ? $dir : sys_get_temp_dir();
	}
}
