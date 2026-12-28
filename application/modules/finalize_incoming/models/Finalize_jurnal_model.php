<?php defined('BASEPATH') || exit('No direct script access allowed');

require_once APPPATH . 'helpers/acc_nomor_helper.php';

/*
 * Jurnal Finalize Incoming ROS Import - template JV007 "Saat Incoming RAW Material import" (Tahap 6, 2026-12-11).
 *
 * Template acc_master_oto_jurnal_detail JV007:
 *   parameter 1 (D) : 1105-01-01 Inventory Raw Material      -> debet, satu baris per material
 *   parameter 2 (D) : 1105-01-02 Inventory RM In Transit     -> dipakai di sisi KREDIT
 * Parameter 2 di Master Jurnal tercatat posisi D, padahal secara logika In Transit dikreditkan
 * (barang pindah dari In Transit ke gudang). Akunnya diambil dari template, sisinya kredit.
 * Nilai = berat bersih coil x cost book material ROS (sama dengan total inventory ROS bila semua coil masuk).
 */
class Finalize_jurnal_model extends CI_Model
{
    use Acc_nomor_jurnal;

    const KODE_TPL = 'JV007';
    const JENIS    = 'INCOMING';

    /** Kode template: JV007 (Import, K In Transit) atau JV003 (Lokal, D Inventory RM / FG, K Unbilled Purchase IDR). */
    public $kode = self::KODE_TPL;

    public function template($kode = null)
    {
        $kode = $kode ?: $this->kode;
        $rows = $this->db->query("
            SELECT t.parameter_no, t.no_perkiraan, t.posisi, c.nama
            FROM acc_master_oto_jurnal_detail t
            LEFT JOIN acc_master_coa c ON c.no_perkiraan = t.no_perkiraan AND c.level = '5'
            WHERE t.kode_master_jurnal = ?", [$kode])->result_array();
        $tpl = [];
        foreach ($rows as $r) {
            $tpl[(int) $r['parameter_no']] = ['coa' => $r['no_perkiraan'], 'posisi' => $r['posisi'], 'nama' => $r['nama']];
        }
        return $tpl;
    }

    /**
     * $per_mat = [[nm_material, nilai]]. Hasil: [ok, message, lines, total, ket]
     */
    public function siapkan($per_mat, $no_ros, $no_po, $lokal = false)
    {
        // Import JV007: param 1 (D Inventory RM), param 2 (D Inventory FG), param 3 (K RM In Transit)
        // Lokal JV003 : param 2 (D Inventory RM), param 1 (D Inventory FG), param 4 (K Unbilled Purchase IDR); param 3 (Advance) tidak dipakai
        $this->kode = $lokal ? 'JV003' : self::KODE_TPL;
        $pk  = $lokal ? 4 : 3;
        $tpl = $this->template();
        foreach (($lokal ? [1, 2, $pk] : [1, 2, $pk]) as $p) {
            if (empty($tpl[$p]['coa'])) {
                return ['ok' => false, 'message' => 'Template jurnal ' . $this->kode . ' parameter ' . $p . ' belum ada di Master Jurnal.'];
            }
            if (empty($tpl[$p]['nama'])) {
                return ['ok' => false, 'message' => 'COA ' . $tpl[$p]['coa'] . ' (template ' . $this->kode . ' parameter ' . $p . ') tidak ada di COA level 5.'];
            }
        }
        $ket = 'Incoming ROS ' . $no_ros . ' PO ' . $no_po;
        $lines = [];
        $total = 0;
        foreach ($per_mat as $m) {
            $nilai = (int) round((float) $m['nilai']);
            if ($nilai <= 0) {
                continue;
            }
            $fg  = min($nilai, (int) round((float) ($m['nilai_fg'] ?? 0)));
            $mat = $nilai - $fg;
            if ($lokal) {
                // JV003: param 2 = RM (D), param 1 = FG (D)
                if ($mat > 0) {
                    $lines[] = $this->line($tpl[2], $ket . ' - ' . $m['nm_material'], $mat, 0);
                }
                if ($fg > 0) {
                    $lines[] = $this->line($tpl[1], $ket . ' - ' . $m['nm_material'], $fg, 0);
                }
            } else {
                // JV007: param 1 = RM (D), param 2 = FG (D)
                if ($mat > 0) {
                    $lines[] = $this->line($tpl[1], $ket . ' - ' . $m['nm_material'], $mat, 0);
                }
                if ($fg > 0) {
                    $lines[] = $this->line($tpl[2], $ket . ' - ' . $m['nm_material'], $fg, 0);
                }
            }
            $total += $nilai;
        }
        if ($total <= 0) {
            return ['ok' => false, 'message' => 'Nilai persediaan nol: cek cost book material di ROS.'];
        }
        // Import: In Transit dikreditkan (param 3); Lokal: Unbilled Purchase IDR dikreditkan (param 4)
        $lines[] = $this->line($tpl[$pk], $ket, 0, $total);

        return ['ok' => true, 'message' => '', 'lines' => $lines, 'total' => $total, 'ket' => $ket];
    }

    /** Tulis acc_javh + acc_jurnal. Hasil: [ok, nomor, message] */
    public function simpan($prep, $no_reff, $tgl, $user)
    {
        $tgl  = date('Y-m-d', strtotime($tgl));
        $now  = date('Y-m-d H:i:s');
        $reff = substr((string) $no_reff, 0, 25);

        $tot_d = array_sum(array_column($prep['lines'], 'debet'));
        $tot_k = array_sum(array_column($prep['lines'], 'kredit'));
        if ($tot_d !== $tot_k) {
            return ['ok' => false, 'nomor' => '', 'message' => 'Jurnal tidak balance (debet ' . $tot_d . ', kredit ' . $tot_k . ').'];
        }

        $nomor = $this->get_Nomor_Jurnal_Sales('101', $tgl);
        if (empty($nomor)) {
            return ['ok' => false, 'nomor' => '', 'message' => 'Gagal membuat nomor jurnal.'];
        }
        $header = [
            'nomor'      => $nomor,
            'tgl'        => $tgl,
            'jml'        => $prep['total'],
            'koreksi_no' => '-',
            'kdcab'      => '101',
            'jenis'      => 'V',
            'keterangan' => mb_substr($prep['ket'], 0, 350),
            'bulan'      => (int) date('n', strtotime($tgl)),
            'tahun'      => (int) date('Y', strtotime($tgl)),
            'user_id'    => substr((string) $user, 0, 20),
            'memo'       => '',
        ];
        if (!$this->db->insert('acc_javh', $header)) {
            return ['ok' => false, 'nomor' => '', 'message' => 'Gagal menyimpan header jurnal.'];
        }
        $rows = [];
        foreach ($prep['lines'] as $l) {
            $rows[] = [
                'tipe'         => 'JV',
                'nomor'        => $nomor,
                'tanggal'      => $tgl,
                'no_perkiraan' => $l['no_perkiraan'],
                'keterangan'   => mb_substr($l['keterangan'], 0, 350),
                'jenis_trans'  => self::JENIS,
                'no_reff'      => $reff,
                'debet'        => $l['debet'],
                'kredit'       => $l['kredit'],
                'stspos'       => '0',
                'created_on'   => $now,
                'created_by'   => substr((string) $user, 0, 255),
            ];
        }
        if (!$this->db->insert_batch('acc_jurnal', $rows)) {
            $this->hapus($nomor);
            return ['ok' => false, 'nomor' => '', 'message' => 'Gagal menyimpan detail jurnal.'];
        }
        return ['ok' => true, 'nomor' => $nomor, 'message' => ''];
    }

    public function hapus($nomor)
    {
        $this->db->where(['nomor' => $nomor, 'tipe' => 'JV'])->delete('acc_jurnal');
        $this->db->where('nomor', $nomor)->delete('acc_javh');
    }

    public function get_jurnal($nomor)
    {
        if (!$nomor) {
            return [];
        }
        return $this->db->select('j.no_perkiraan, c.nama AS nama_akun, j.keterangan, j.debet, j.kredit')
            ->from('acc_jurnal j')
            ->join('acc_master_coa c', "c.no_perkiraan = j.no_perkiraan AND c.level = '5'", 'left')
            ->where(['j.nomor' => $nomor, 'j.tipe' => 'JV'])
            ->order_by('j.id', 'ASC')
            ->get()->result_array();
    }

    protected function line($t, $ket, $debet, $kredit)
    {
        return [
            'no_perkiraan' => $t['coa'],
            'nama_akun'    => $t['nama'],
            'keterangan'   => $ket,
            'debet'        => $debet,
            'kredit'       => $kredit,
        ];
    }
}
