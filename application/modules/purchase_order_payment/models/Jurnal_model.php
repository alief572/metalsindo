<?php if (!defined('BASEPATH')) exit('No direct script access allowed');

require_once APPPATH . 'helpers/acc_nomor_helper.php';

/*
 * @author Yunas Handra
 * @copyright Copyright (c) 2018, Yunas Handra
 *
 * This is model class for table "Customer"
 */

class Jurnal_model extends CI_Model
{
	use Acc_nomor_jurnal; // nomor JV/BUM/BUK format acc (application/helpers/acc_nomor_helper.php)



    /**
     * Function construct used to load some library, do some actions, etc.
     */
    public function __construct()
    {
        parent::__construct();
    }

    const JV_RECEIVE_DP     = 'JV009'; // template acc_master_oto_jurnal_detail: Penerimaan Invoice DP Non Material
    const JV_RECEIVE_DP_USD = 'JV005'; // template: Receiving Invoice DP Pembelian Import (invoice USD)
    const JV_JENIS          = 'RECEIVE';

    /**
     * Jurnal otomatis Receive Invoice DP, dipanggil saat Save.
     * - Mata uang USD: template JV005. Parameter: 1 = total invoice (D Advance Purchase USD), 2 = total invoice (K AP USD).
     * - Mata uang lain: template JV009. Parameter: 1 = nilai sebelum PPN, 2 = PPN, 3 = total invoice (nilai + PPN).
     * Nilai dalam rupiah (x kurs). Invoice non IDR juga mengisi nilai_valas_debet/kredit (nilai mata uang asli) dan kurs_transaksi.
     * Tabel acc_javh/acc_jurnal MyISAM (tanpa transaksi): bila gagal, baris yang sudah masuk dihapus lagi.
     *
     * @return array ['ok'=>bool, 'nomor'=>string, 'message'=>string]
     */
    public function proses_jv_receive_dp($invoice, $user)
    {
        if (empty($invoice['invoice_date']) || strtotime($invoice['invoice_date']) === false) {
            return ['ok' => false, 'message' => 'Receive Invoice Date wajib diisi untuk membuat jurnal.'];
        }
        // Tanpa cek periode akuntansi: banyak transaksi backdate, jurnal ikut tanggal invoice apa adanya.
        $tgl   = date('Y-m-d', strtotime($invoice['invoice_date']));
        $bln   = (int) date('n', strtotime($tgl));
        $thn   = (int) date('Y', strtotime($tgl));

        $curr     = strtoupper((string) $invoice['curr']);
        $kode_tpl = $curr === 'USD' ? self::JV_RECEIVE_DP_USD : self::JV_RECEIVE_DP;
        $min_tpl  = $curr === 'USD' ? 2 : 3;

        $tpl = $this->db->query(
            "SELECT no_perkiraan, keterangan, parameter_no, posisi FROM acc_master_oto_jurnal_detail
             WHERE kode_master_jurnal = ? ORDER BY CAST(parameter_no AS UNSIGNED)",
            [$kode_tpl]
        )->result_array();
        if (count($tpl) < $min_tpl) {
            return ['ok' => false, 'message' => 'Template jurnal ' . $kode_tpl . ' belum lengkap di Master Jurnal.'];
        }

        $kurs = ($curr === 'IDR' || (float) $invoice['kurs'] <= 0) ? 1.0 : (float) $invoice['kurs']; // IDR selalu kurs 1
        // nilai sebelum PPN = total invoice - PPN (kolom dpp hanya dasar pajak 11/12)
        $nilai_brg = round($invoice['total_invoice'] - $invoice['ppn_amount'], 2);
        $dpp  = (int) round($nilai_brg * $kurs);
        $ppn  = (int) round($invoice['ppn_amount'] * $kurs);
        $dpp_valas   = $nilai_brg;
        $ppn_valas   = round($invoice['ppn_amount'], 2);
        $total_valas = round($invoice['total_invoice'], 2);
        if ($curr === 'USD') {
            // JV005 tanpa akun PPN: debet dan kredit sama-sama total invoice (= nilai Request Payment)
            $nilai       = [1 => $dpp + $ppn, 2 => $dpp + $ppn];
            $nilai_valas = [1 => $total_valas, 2 => $total_valas];
        } else {
            $nilai       = [1 => $dpp, 2 => $ppn, 3 => $dpp + $ppn];
            $nilai_valas = [1 => $dpp_valas, 2 => $ppn_valas, 3 => $total_valas];
        }
        // Nilai mata uang asli (hanya untuk invoice non IDR, kolom nilai_valas_* dan kurs_transaksi)
        $valas = $curr !== 'IDR';

        $ket  = 'Receive Invoice DP ' . $invoice['invoice_no'] . ' PO ' . $invoice['no_po'] . ' - ' . $invoice['nm_supplier'];
        $ket  = mb_substr($ket, 0, 350);
        $now  = date('Y-m-d H:i:s');
        $rows = [];
        $tot_d = 0;
        $tot_k = 0;
        foreach ($tpl as $t) {
            $p = (int) $t['parameter_no'];
            if (!isset($nilai[$p])) {
                return ['ok' => false, 'message' => 'Parameter template ' . $kode_tpl . ' tidak dikenal: ' . $t['parameter_no']];
            }
            $d = $t['posisi'] === 'D' ? $nilai[$p] : 0;
            $k = $t['posisi'] === 'K' ? $nilai[$p] : 0;
            $tot_d += $d;
            $tot_k += $k;
            $rows[] = [
                'tipe'         => 'JV',
                'tanggal'      => $tgl,
                'no_perkiraan' => $t['no_perkiraan'],
                'keterangan'   => $ket,
                'jenis_trans'  => self::JV_JENIS,
                'no_reff'      => substr($invoice['id'], 0, 25),
                'debet'        => $d,
                'kredit'       => $k,
                'stspos'       => '0',
                'created_on'   => $now,
                'created_by'   => substr((string) $user, 0, 255),
                'nilai_valas_debet'  => ($valas && $d > 0) ? $nilai_valas[$p] : 0,
                'nilai_valas_kredit' => ($valas && $k > 0) ? $nilai_valas[$p] : 0,
                'kurs_transaksi'     => $valas ? $kurs : 0,
            ];
        }
        if ($tot_d !== $tot_k || $tot_d <= 0) {
            return ['ok' => false, 'message' => 'Jurnal tidak balance (debet ' . $tot_d . ', kredit ' . $tot_k . ').'];
        }

        return $this->_simpan_jv($rows, $tgl, $ket, $user, $tot_d);
    }

    const JV_RECEIVE_INC     = 'JV011'; // Saat terima invoice pelunasan non material (IDR)
    const JV_RECEIVE_INC_USD = 'JV008'; // Saat terima invoice pelunasan pembelian Import (USD)

    /**
     * Jurnal otomatis Receive Invoice Incoming, dipanggil saat Save.
     * - IDR (JV011): 1 = nilai sebelum PPN (D Unbilled Purchase), 2 = PPN (D Prepaid VAT), 3 = total invoice (K AP IDR).
     * - USD (JV008): 1 = total invoice x kurs PO (D Unbilled Purchase IDR, nilai saat barang diterima),
     *                2 = total invoice x kurs invoice (K AP USD),
     *                3 = selisih kurs (K Gain/Loss FX bila untung; pindah ke Debet bila rugi).
     *   Template JV008 tidak punya akun PPN, jadi nilai yang dijurnal adalah total invoice (sama seperti JV005 pada DP).
     * $kurs_po = kurs PO sebagai dasar saldo Unbilled Purchase. Kosong/0 → memakai kurs invoice (selisih kurs 0).
     *
     * @return array ['ok'=>bool, 'nomor'=>string, 'message'=>string]
     */
    public function proses_jv_receive_incoming($invoice, $user, $kurs_po = 0)
    {
        if (empty($invoice['invoice_date']) || strtotime($invoice['invoice_date']) === false) {
            return ['ok' => false, 'message' => 'Receive Invoice Date wajib diisi untuk membuat jurnal.'];
        }
        $tgl = date('Y-m-d', strtotime($invoice['invoice_date']));

        $curr     = strtoupper((string) $invoice['curr']);
        $is_usd   = $curr === 'USD';
        $kode_tpl = $is_usd ? self::JV_RECEIVE_INC_USD : self::JV_RECEIVE_INC;

        $tpl = $this->db->query(
            "SELECT no_perkiraan, keterangan, parameter_no, posisi FROM acc_master_oto_jurnal_detail
             WHERE kode_master_jurnal = ? ORDER BY CAST(parameter_no AS UNSIGNED)",
            [$kode_tpl]
        )->result_array();
        if (count($tpl) < 3) {
            return ['ok' => false, 'message' => 'Template jurnal ' . $kode_tpl . ' belum lengkap di Master Jurnal.'];
        }

        $kurs        = ($curr === 'IDR' || (float) $invoice['kurs'] <= 0) ? 1.0 : (float) $invoice['kurs']; // IDR selalu kurs 1
        $kurs_po     = (float) $kurs_po > 0 ? (float) $kurs_po : $kurs;
        $total_valas = round($invoice['total_invoice'], 2);
        // kurs per parameter (kolom kurs_transaksi); parameter 3 JV008 (selisih kurs) tidak punya nilai valas
        $kurs_p = [1 => $kurs, 2 => $kurs, 3 => $kurs];
        $valas_p = [];
        $posisi = [];
        foreach ($tpl as $t) {
            $posisi[(int) $t['parameter_no']] = $t['posisi'];
        }

        if ($is_usd) {
            $unbilled = (int) round($total_valas * $kurs_po);
            $ap       = (int) round($total_valas * $kurs);
            $selisih  = $unbilled - $ap; // > 0: untung selisih kurs (Kredit); < 0: rugi (Debet)
            $nilai    = [1 => $unbilled, 2 => $ap, 3 => abs($selisih)];
            $valas_p  = [1 => $total_valas, 2 => $total_valas, 3 => 0];
            $kurs_p[1] = $kurs_po;
            $posisi[3] = $selisih >= 0 ? 'K' : 'D';
        } else {
            $nilai_brg = round($invoice['total_invoice'] - $invoice['ppn_amount'], 2);
            $dpp      = (int) round($nilai_brg * $kurs);
            $ppn      = (int) round($invoice['ppn_amount'] * $kurs);
            $nilai    = [1 => $dpp, 2 => $ppn, 3 => $dpp + $ppn];
            $valas_p  = [1 => $nilai_brg, 2 => round($invoice['ppn_amount'], 2), 3 => $total_valas];
        }
        $valas = $curr !== 'IDR';

        $ket  = mb_substr('Receive Invoice Incoming ' . $invoice['invoice_no'] . ' ' . $invoice['no_po'] . ' - ' . $invoice['nm_supplier'], 0, 350);
        $now  = date('Y-m-d H:i:s');
        $rows = [];
        $tot_d = 0;
        $tot_k = 0;
        foreach ($tpl as $t) {
            $p = (int) $t['parameter_no'];
            if (!isset($nilai[$p])) {
                return ['ok' => false, 'message' => 'Parameter template ' . $kode_tpl . ' tidak dikenal: ' . $t['parameter_no']];
            }
            if ($nilai[$p] == 0 && $is_usd && $p === 3) {
                continue; // tidak ada selisih kurs: baris tidak dibuat
            }
            $d = $posisi[$p] === 'D' ? $nilai[$p] : 0;
            $k = $posisi[$p] === 'K' ? $nilai[$p] : 0;
            $tot_d += $d;
            $tot_k += $k;
            $rows[] = [
                'tipe'         => 'JV',
                'tanggal'      => $tgl,
                'no_perkiraan' => $t['no_perkiraan'],
                'keterangan'   => $ket,
                'jenis_trans'  => self::JV_JENIS,
                'no_reff'      => substr($invoice['id'], 0, 25),
                'debet'        => $d,
                'kredit'       => $k,
                'stspos'       => '0',
                'created_on'   => $now,
                'created_by'   => substr((string) $user, 0, 255),
                'nilai_valas_debet'  => ($valas && $d > 0) ? $valas_p[$p] : 0,
                'nilai_valas_kredit' => ($valas && $k > 0) ? $valas_p[$p] : 0,
                'kurs_transaksi'     => ($valas && $valas_p[$p] > 0) ? $kurs_p[$p] : 0,
            ];
        }
        if ($tot_d !== $tot_k || $tot_d <= 0) {
            return ['ok' => false, 'message' => 'Jurnal tidak balance (debet ' . $tot_d . ', kredit ' . $tot_k . ').'];
        }
        return $this->_simpan_jv($rows, $tgl, $ket, $user, $tot_d);
    }

    /** Simpan header (acc_javh) dan detail (acc_jurnal) JV. Tabel MyISAM: bila detail gagal, header dihapus lagi. */
    private function _simpan_jv($rows, $tgl, $ket, $user, $total)
    {
        // nomor mengambil kunci acc_jurnal_umum sampai request selesai (lihat acc_nomor_helper)
        $nomor = $this->get_Nomor_Jurnal_Sales('101', $tgl);
        if (empty($nomor)) {
            return ['ok' => false, 'message' => 'Gagal membuat nomor jurnal.'];
        }
        $header = [
            'nomor'      => $nomor,
            'tgl'        => $tgl,
            'jml'        => $total,
            'koreksi_no' => '-',
            'kdcab'      => '101',
            'jenis'      => 'V',
            'keterangan' => $ket,
            'bulan'      => (int) date('n', strtotime($tgl)),
            'tahun'      => (int) date('Y', strtotime($tgl)),
            'user_id'    => substr((string) $user, 0, 20),
            'memo'       => '',
        ];
        if (!$this->db->insert('acc_javh', $header)) {
            return ['ok' => false, 'message' => 'Gagal menyimpan header jurnal.'];
        }
        foreach ($rows as &$r) {
            $r['nomor'] = $nomor;
        }
        unset($r);
        if (!$this->db->insert_batch('acc_jurnal', $rows)) {
            $this->db->where('nomor', $nomor)->delete('acc_javh');
            $this->db->where(['nomor' => $nomor, 'tipe' => 'JV'])->delete('acc_jurnal');
            return ['ok' => false, 'message' => 'Gagal menyimpan detail jurnal.'];
        }
        return ['ok' => true, 'nomor' => $nomor, 'message' => ''];
    }

    /** Hapus jurnal Receive Invoice (JV) milik satu invoice. Tabel MyISAM, jadi dipanggil setelah semua langkah lain berhasil. */
    public function hapus_jv_receive($id_invoice)
    {
        $rows = $this->db->select('nomor, tanggal')->where([
            'tipe' => 'JV', 'jenis_trans' => self::JV_JENIS, 'no_reff' => substr($id_invoice, 0, 25),
        ])->group_by('nomor, tanggal')->get('acc_jurnal')->result();
        foreach ($rows as $r) {
            $this->db->where(['nomor' => $r->nomor, 'tipe' => 'JV'])->delete('acc_jurnal');
            $this->db->where('nomor', $r->nomor)->delete('acc_javh');
        }
        return count($rows);
    }

    public function get_Coa_Bank_Cabang($Cabang)
    {
        //$db2=$this->load->database('accounting', TRUE);
        //TEST CABANG
        //$Cabang		= '102';
        $Arr_Coa    = $det_COA    = array();
        $Bulan_Now    = date('n');
        $Tahun_Now    = date('Y');
        $Bulan_Lalu    = 1;
        $Tahun_Lalu    = $Tahun_Now;
        if ($Bulan_Now == 1) {
            $Bulan_Lalu    = 12;
            $Tahun_Lalu    = $Tahun_Now - 1;
        }
        $Kode_Cab        = 'A';
        $Query_Cabang    = $this->db->get_where('acc_pastibisa_tb_cabang', array('nocab' => $Cabang))->result();
        if ($Query_Cabang) {
            $Kode_Cab    = $Query_Cabang[0]->subcab;
        }
        $Cab_Kode        = $Cabang . '-' . $Kode_Cab;
        $Query_Coa    = "SELECT * FROM " . "acc_coa WHERE bln='$Bulan_Now' AND thn='$Tahun_Now' AND `level`='5' AND SUBSTRING(no_perkiraan,1,4) IN ('1103','1102','1101') AND kdcab='$Cab_Kode'";
        $Pros_Coa        = $this->db->query($Query_Coa);
        $Num_Coa        = $Pros_Coa->num_rows();
        if ($Num_Coa > 0) {
            $det_COA    = $Pros_Coa->result();
        } else {
            $Query_Coa    = "SELECT * FROM " . "acc_coa WHERE bln='$Bulan_Lalu' AND thn='$Tahun_Lalu' AND `level`='5' AND SUBSTRING(no_perkiraan,1,4) IN ('1103','1102','1101') AND kdcab='$Cab_Kode'";
            $Pros_Coa        = $this->db->query($Query_Coa);
            $Num_Coa        = $Pros_Coa->num_rows();
            if ($Num_Coa > 0) {
                $det_COA    = $Pros_Coa->result();
            }
        }
        if ($det_COA) {
            foreach ($det_COA as $key => $vals) {
                $Name_Coa        = $vals->nama;
                $Kode_Coa        = $vals->no_perkiraan;
                $Arr_Coa[$Kode_Coa]    = $Name_Coa;
            }
        }

        return $Arr_Coa;
    }

    public function get_Coa_Bank_Aja($Cabang)
    {
        //$db2=$this->load->database('accounting', TRUE);
        //TEST CABANG
        //$Cabang		= '102';
        $Arr_Coa    = $det_COA    = array();
        $Bulan_Now    = date('n');
        $Tahun_Now    = date('Y');
        $Bulan_Lalu    = 1;
        $Tahun_Lalu    = $Tahun_Now;
        if ($Bulan_Now == 1) {
            $Bulan_Lalu    = 12;
            $Tahun_Lalu    = $Tahun_Now - 1;
        }
        $Kode_Cab        = 'A';
        $Query_Cabang    = $this->db->get_where('acc_pastibisa_tb_cabang', array('nocab' => $Cabang))->result();
        if ($Query_Cabang) {
            $Kode_Cab    = $Query_Cabang[0]->subcab;
        }
        $Cab_Kode        = $Cabang . '-' . $Kode_Cab;

        $sqladd = " AND `level`='5' AND SUBSTRING(no_perkiraan,1,7) IN ('1102-01') AND kdcab='$Cab_Kode'";
        $Query_Coa    = "SELECT * FROM " . "acc_coa WHERE bln='$Bulan_Now' AND thn='$Tahun_Now' " . $sqladd;
        $Pros_Coa        = $this->db->query($Query_Coa);
        $Num_Coa        = $Pros_Coa->num_rows();
        if ($Num_Coa > 0) {
            $det_coa    = $Pros_Coa->result();
        } else {
            $Query_Coa    = "SELECT * FROM " . "acc_coa WHERE bln='$Bulan_Lalu' AND thn='$Tahun_Lalu' " . $sqladd;
            $Pros_Coa        = $this->db->query($Query_Coa);
            $Num_Coa        = $Pros_Coa->num_rows();
            if ($Num_Coa > 0) {
                $det_coa    = $Pros_Coa->result();
            }
        }
        if ($det_coa) {
            foreach ($det_coa as $key => $vals) {
                $Name_Coa        = $vals->nama;
                $Kode_Coa        = $vals->no_perkiraan;
                $Arr_Coa[$Kode_Coa]    = $Name_Coa;
            }
        }

        return $Arr_Coa;
    }


    function get_COA_Piutang($Cabang)
    {
        $accid            = '1104-01-01';
        $Urut            = 1;
        $Query_Cab        = "SELECT * FROM acc_pastibisa_tb_cabang WHERE nocab='" . $Cabang . "'";
        $Pros_Cab        = $this->db->query($Query_Cab);
        $det_Cabang        = $Pros_Cab->result_array();
        if ($det_Cabang && !empty($det_Cabang[0]['coa_piutang_ho'])) {
            $accid = $det_Cabang[0]['coa_piutang_ho'];
        }
        return $accid;
    }

    function proses_calc_piutang($kode_Inv = '', $kode_Reff = '', $tgl_Proses = '', $Jumlah = 0)
    {
        $Bulan_Now        = date('n');
        $Tahun_Now        = date('Y');
        $Bulan_Proses    = date('n', strtotime($tgl_Proses));
        $Tahun_Proses    = date('Y', strtotime($tgl_Proses));
        $det_Data        = $db2->get_where('pembayaran_piutang', array('kd_pembayaran' => $kode_Reff, 'no_invoice' => $kode_Inv))->result();

        $Selisih        = (($Tahun_Now - $Tahun_Proses) * 12) + ($Bulan_Now - $Bulan_Proses);

        if ($Selisih > 0) {
            if ($Jumlah > 0) {
                $Nominal        = $Jumlah;
                $Ambil_AR        = $db2->get_where('ar', array('bln' => $Bulan_Proses, 'thn' => $Tahun_Proses, 'no_invoice' => $kode_Inv, 'kdcab' => $det_Data[0]->kdcab))->result();
                $Saldo_Awal        = $Ambil_AR[0]->saldo_akhir;
                $Debet            = $Kredit = $Saldo_Akhir    = 0;
                for ($x = 1; $x <= $Selisih; $x++) {
                    $Bulan_Next        = date('n', mktime(0, 0, 0, $Bulan_Proses + $x, 1, $Tahun_Proses));
                    $Tahun_Next        = date('Y', mktime(0, 0, 0, $Bulan_Proses + $x, 1, $Tahun_Proses));
                    $Pros_Cek_Data    = $db2->get_where('ar', array('bln' => $Bulan_Next, 'thn' => $Tahun_Next, 'no_invoice' => $kode_Inv, 'kdcab' => $det_Data[0]->kdcab));
                    $Num_Cek        = $Pros_Cek_Data->num_rows();
                    //echo"<br> masuk data : ".$Num_Cek."<br>";
                    if ($Num_Cek > 0) {
                        $det_Cek_Data    = $Pros_Cek_Data->result();
                        $Debet            = ($det_Cek_Data[0]->debet > 0) ? $det_Cek_Data[0]->debet : 0;
                        $Kredit            = ($det_Cek_Data[0]->kredit > 0) ? $det_Cek_Data[0]->kredit : 0;
                        $Saldo_Akhir    = $Saldo_Awal + $Debet - $Kredit;
                        if ($Debet > 0 || $Kredit > 0) {
                            $Query_Proses    = "UPDATE ar SET saldo_awal='$Saldo_Awal',debet='$Debet',kredit='$Kredit',saldo_akhir='$Saldo_Akhir' WHERE no_invoice='$kode_Inv' AND kdcab='" . $det_Data[0]->kdcab . "' AND bln='$Bulan_Next' AND thn='$Tahun_Next'";
                        } else {
                            if ($Saldo_Awal == 0) {
                                $Query_Proses    = "DELETE FROM ar WHERE no_invoice='$kode_Inv' AND kdcab='" . $det_Data[0]->kdcab . "' AND bln='$Bulan_Next' AND thn='$Tahun_Next'";
                            } else {
                                $Query_Proses    = "UPDATE ar SET saldo_awal='$Saldo_Awal',debet='$Debet',kredit='$Kredit',saldo_akhir='$Saldo_Akhir' WHERE no_invoice='$kode_Inv' AND kdcab='" . $det_Data[0]->kdcab . "' AND bln='$Bulan_Next' AND thn='$Tahun_Next'";
                            }
                        }
                    } else {
                        if ($Saldo_Awal != 0) {
                            $Debet            = 0;
                            $Kredit            = 0;
                            $Saldo_Akhir    = $Saldo_Awal + $Debet - $Kredit;
                            $Query_Proses    = "INSERT INTO ar (
													no_invoice,
													tgl_invoice,
													no_so,
													tgl_terima_invoice,
													tgl_jatuh_tempo,
													customer_code,
													customer,
													bln,
													thn,
													saldo_awal,
													debet,
													kredit,
													saldo_akhir,
													kdcab
												)
												VALUES
													(
														'" . $kode_Inv . "',
														'" . $Ambil_AR[0]->tgl_invoice . "',
														'" . $Ambil_AR[0]->no_so . "',
														'" . $Ambil_AR[0]->tgl_terima_invoice . "',
														'" . $Ambil_AR[0]->tgl_jatuh_tempo . "',
														'" . $Ambil_AR[0]->customer_code . "',
														'" . $Ambil_AR[0]->customer . "',
														'$Bulan_Next',
														'$Tahun_Next',
														'$Saldo_Awal',
														'$Debet',
														'$Kredit',
														'$Saldo_Akhir',
														'" . $det_Data[0]->kdcab . "'
													)";
                        }
                    }
                    //echo"<br> Qry : ".$Query_Proses;
                    $Proses_Piutang    = $db2->query($Query_Proses);
                    $Saldo_Awal        = $Saldo_Akhir;
                }
            } else {
                $Nominal        = abs($Jumlah);
                $Query_JARH     = "SELECT * FROM jarh WHERE kd_pembayaran='$kode_Reff'";
                $det_JARH        = $db2->get_where('jarh', array('kd_pembayaran' => $kode_Reff))->result();
                if ($det_JARH) {
                    $Kode_Jurnal    = $det_JARH[0]->nomor;
                    $Upd_Jurnal        = "UPDATE jurnal SET debet=0,kredit=0 WHERE nomor='$Kode_Jurnal' AND tipe='BUM'";
                    $Pros_Jurnal    = $db2->query($Upd_Jurnal);

                    $Update_JARH    = "Update jarh SET jml=0,batal=1 WHERE nomor='$Kode_Jurnal'";
                    $Pros_JARH        = $db2->query($Update_JARH);
                }
                $Ambil_AR        = $db2->get_where('ar', array('bln' => $Bulan_Proses, 'thn' => $Tahun_Proses, 'no_invoice' => $kode_Inv, 'kdcab' => $det_Data[0]->kdcab))->result();
                $Update_AR        = "UPDATE ar SET kredit=kredit - $Nominal,  saldo_akhir=saldo_akhir + $Nominal WHERE no_invoice='$kode_Inv' AND kdcab='" . $det_Data[0]->kdcab . "' AND bln='$Bulan_Proses' AND thn='$Tahun_Proses'";
                $Pros_Upd_AR    = $db2->query($Update_AR);
                $Saldo_Awal        = $Ambil_AR[0]->saldo_akhir + $Nominal;
                $Debet            = $Kredit = $Saldo_Akhir    = 0;
                for ($x = 1; $x <= $Selisih; $x++) {
                    $Bulan_Next        = date('n', mktime(0, 0, 0, $Bulan_Proses + $x, 1, $Tahun_Proses));
                    $Tahun_Next        = date('Y', mktime(0, 0, 0, $Bulan_Proses + $x, 1, $Tahun_Proses));
                    $Pros_Cek_Data    = $db2->get_where('ar', array('bln' => $Bulan_Next, 'thn' => $Tahun_Next, 'no_invoice' => $kode_Inv, 'kdcab' => $det_Data[0]->kdcab));
                    $Num_Cek        = $Pros_Cek_Data->num_rows();
                    if ($Num_Cek > 0) {
                        $det_Cek_Data    = $Pros_Cek_Data->result();
                        $Debet            = $det_Cek_Data[0]->debet;
                        $Kredit            = $det_Cek_Data[0]->kredit;
                        $Saldo_Akhir    = $Saldo_Awal + $Debet - $Kredit;
                        $Query_Proses    = "UPDATE ar SET saldo_awal='$Saldo_Awal',debet='$Debet',kredit='$Kredit',saldo_akhir='$Saldo_Akhir' WHERE no_invoice='$kode_Inv' AND kdcab='" . $det_Data[0]->kdcab . "' AND bln='$Bulan_Next' AND thn='$Tahun_Next'";
                    } else {
                        if ($Saldo_Awal != 0) {
                            $Debet            = 0;
                            $Kredit            = 0;
                            $Saldo_Akhir    = $Saldo_Awal + $Debet - $Kredit;
                            $Query_Proses    = "INSERT INTO ar (
													no_invoice,
													tgl_invoice,
													no_so,
													tgl_terima_invoice,
													tgl_jatuh_tempo,
													customer_code,
													customer,
													bln,
													thn,
													saldo_awal,
													debet,
													kredit,
													saldo_akhir,
													kdcab
												)
												VALUES
													(
														'" . $kode_Inv . "',
														'" . $Ambil_AR[0]->tgl_invoice . "',
														'" . $Ambil_AR[0]->no_so . "',
														'" . $Ambil_AR[0]->tgl_terima_invoice . "',
														'" . $Ambil_AR[0]->tgl_jatuh_tempo . "',
														'" . $Ambil_AR[0]->customer_code . "',
														'" . $Ambil_AR[0]->customer . "',
														'$Bulan_Next',
														'$Tahun_Next',
														'$Saldo_Awal',
														'$Debet',
														'$Kredit',
														'$Saldo_Akhir',
														'" . $det_Data[0]->kdcab . "'
													)";
                        }
                    }
                    echo "<br>" . $Query_Proses . "<br>";
                    exit;
                    $Proses_Piutang    = $db2->query($Query_Proses);
                    $Saldo_Awal        = $Saldo_Akhir;
                }
            }
        } else {

            //echo "<br> masuk bro".$Selisih." Tahun ".$Tahun_Now." - ".$Tahun_Proses." Bulan : ".$Bulan_Now." - ".$Bulan_Proses." = ".$Jumlah;exit;

            if ($Jumlah < 0) {
                $Nominal        = abs($Jumlah);
                $Query_JARH     = "SELECT * FROM jarh WHERE kd_pembayaran='$kode_Reff'";
                $det_JARH        = $db2->get_where('jarh', array('kd_pembayaran' => $kode_Reff))->result();
                if ($det_JARH) {
                    $Kode_Jurnal    = $det_JARH[0]->nomor;
                    $Upd_Jurnal        = "UPDATE jurnal SET debet=0,kredit=0 WHERE nomor='$Kode_Jurnal' AND tipe='BUM'";
                    $Pros_Jurnal    = $db2->query($Upd_Jurnal);

                    $Update_JARH    = "Update jarh SET jml=0,batal=1 WHERE nomor='$Kode_Jurnal'";
                    $Pros_JARH        = $db2->query($Update_JARH);
                }

                $Update_AR        = "UPDATE ar SET kredit=kredit - $Nominal,  saldo_akhir=saldo_akhir + $Nominal WHERE no_invoice='$kode_Inv' AND kdcab='" . $det_Data[0]->kdcab . "' AND bln='$Bulan_Proses' AND thn='$Tahun_Proses'";
                $Pros_Upd_AR    = $db2->query($Update_AR);
            }
        }
    }

    public function get_detail_jurnal($filter_noreff, $tipe, $jenis)
    {
        $kode_cabang = $this->session->userdata('kode_cabang');
        $query     = "SELECT jurnaltras.*, jurnaltras.no_perkiraan, coa_master.nama
		FROM jurnaltras
		left JOIN acc_master_coa coa_master ON coa_master.no_perkiraan=jurnaltras.no_perkiraan
		WHERE jurnaltras.no_reff = '$filter_noreff'
		AND jurnaltras.tipe = '$tipe'
		AND jurnaltras.jenis_jurnal = '$jenis'
		AND jurnaltras.stspos !=1
		ORDER BY jurnaltras.debet DESC";
        $query    = $this->db->query($query);
        if ($query->num_rows() > 0) {
            return $query->result();
        } else {
            return 0;
        }
    }
}
