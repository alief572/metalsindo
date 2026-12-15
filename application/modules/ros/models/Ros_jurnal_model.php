<?php defined('BASEPATH') || exit('No direct script access allowed');

require_once APPPATH . 'helpers/acc_nomor_helper.php';

/*
 * Jurnal otomatis Close ROS = template JV006 di menu Accounting > Master Jurnal
 * ("Memasukkan biaya PIB di modul ROS Pembelian Import"). Tahap 3 rencana ROS (2026-12-11).
 * Akun dan posisi (D/K) dibaca dari acc_master_oto_jurnal_detail JV006, jadi perubahan COA di Master Jurnal langsung dipakai.
 *
 *   p1 D Inventory Raw Material In Transit  = Total Rp + BM + Forwarding per material (1 baris per material)
 *   p2 K Advance Payment USD                = bagian DP ROS ini x kurs invoice DP (nilai saat DP dicatat)
 *   p3 K Accrued Tax - Import Duty          = BM (BM % HS Code)
 *   p4 K Forwarding Cost Standar Payable    = Forwarding (tarif x Kg)
 *   p5 K Unbilled Purchase - Trade US$      = Nilai PIB (Rp, kurs PIB) - bagian DP (kurs PIB)
 *   p6 D Gain/Loss Foreign Exchange         = selisih kurs DP (kurs DP vs kurs PIB); sisi berlawanan bila untung
 *
 * LS, Insurance dan Other Cost tidak punya akun di JV006 (keputusan user 2026-12-11: ikuti COA JV006),
 * sehingga tidak ikut jurnal Close ROS; ketiganya masuk persediaan saat pembayarannya dijurnal (Tahap 4).
 * Bagian DP per ROS = DP % x nilai USD ROS (pengiriman bertahap memakai DP proporsional).
 * Tanpa DP: selisih pembulatan diserap baris inventory terakhir.
 * Tabel acc_javh MyISAM: bila detail gagal, header dihapus lagi (pola Incoming_jurnal_model).
 */
class Ros_jurnal_model extends CI_Model
{
    use Acc_nomor_jurnal;

    const KODE_TPL = 'JV006';
    const JENIS    = 'RECEIVE';

    const P_INV = 1;
    const P_DP  = 2;
    const P_BM  = 3;
    const P_FWD = 4;
    const P_UNB = 5;
    const P_FX  = 6;

    /** Template JV006: [parameter_no => [no_perkiraan, nama, posisi]] */
    public function template()
    {
        $out = [];
        $rows = $this->db->query(
            "SELECT d.parameter_no, d.no_perkiraan, d.posisi, c.nama FROM acc_master_oto_jurnal_detail d
             LEFT JOIN acc_master_coa c ON c.no_perkiraan = d.no_perkiraan AND c.level = '5'
             WHERE d.kode_master_jurnal = ? ORDER BY d.parameter_no + 0",
            [self::KODE_TPL]
        )->result_array();
        foreach ($rows as $t) {
            $out[(int) $t['parameter_no']] = ['coa' => $t['no_perkiraan'], 'nama' => $t['nama'], 'posisi' => $t['posisi']];
        }
        return $out;
    }

    /**
     * Susun baris jurnal dari hasil Ros_model::hitung_ros().
     * Hasil: [ok, message, lines => [[no_perkiraan, nama_akun, keterangan, debet, kredit]], total, ket, ...]
     */
    public function siapkan($hasil, $dp)
    {
        $tpl  = $this->template();
        $ros  = $hasil['ros'];
        $T    = $hasil['tot'];
        $kurs = (float) $ros['kurs_pib'];

        $dp_pib = 0;
        $dp_book = 0;
        if ($dp['ada_dp'] && $dp['persen'] > 0) {
            $dp_usd  = $T['usd'] * $dp['persen'] / 100;
            $kurs_dp = (float) $dp['kurs'] > 1 ? (float) $dp['kurs'] : $kurs;
            $dp_pib  = round($dp_usd * $kurs);
            $dp_book = round($dp_usd * $kurs_dp);
        }

        $ket = 'ROS ' . $ros['id'] . ' PO ' . $ros['no_po'] . ' - ' . $ros['nm_supplier'];

        // [parameter, nilai pada posisi template, keterangan]
        $baris = [];
        foreach ($hasil['mats'] as $m) {
            $nilai = round($m['total_rp'] + $m['nilai_bm'] + $m['nilai_freight']);
            if ($nilai != 0) {
                $baris[] = [self::P_INV, $nilai, 'Inventory In Transit ' . ($m['nm_alias'] ?: $m['nm_barang']) . ' ' . $ket];
            }
        }
        $baris[] = [self::P_DP, $dp_book, 'DP ' . $dp['persen'] . '% ' . $ket];
        $baris[] = [self::P_BM, round($T['bm']), 'BM ' . $ket];
        $baris[] = [self::P_FWD, round($T['fwd']), 'Forwarding ' . $ket];
        $baris[] = [self::P_UNB, round($T['rp']) - $dp_pib, 'Unbilled ' . $ket];

        $lines = [];
        foreach ($baris as $b) {
            if ($b[1] == 0) {
                continue;
            }
            $cek = $this->cek_param($tpl, $b[0]);
            if ($cek !== true) {
                return $this->fail($cek);
            }
            $lines[] = $this->line($tpl[$b[0]], $b[2], $b[1]);
        }
        if (!$lines || !in_array($tpl[self::P_INV]['coa'] ?? '', array_column($lines, 'no_perkiraan'), true)) {
            return $this->fail('Nilai inventory ROS masih 0, jurnal tidak bisa dibuat.');
        }

        $selisih = array_sum(array_column($lines, 'kredit')) - array_sum(array_column($lines, 'debet')); // > 0: debet kurang
        if ($selisih != 0) {
            if ($dp_book != $dp_pib) {
                $cek = $this->cek_param($tpl, self::P_FX);
                if ($cek !== true) {
                    return $this->fail($cek);
                }
                $fx = $tpl[self::P_FX];
                // nilai positif = sisi template (D); bila selisih harus di kredit, nilai dibuat negatif
                $nilai = $fx['posisi'] === 'D' ? $selisih : -$selisih;
                $lines[] = $this->line($fx, 'Selisih kurs DP ' . $ket, $nilai);
            } else {
                foreach (array_reverse(array_keys($lines)) as $i) {
                    if ($lines[$i]['no_perkiraan'] === $tpl[self::P_INV]['coa']) {
                        $lines[$i]['debet'] += $selisih;
                        break;
                    }
                }
            }
        }

        $d = array_sum(array_column($lines, 'debet'));
        $k = array_sum(array_column($lines, 'kredit'));
        if ($d != $k) {
            return $this->fail('Jurnal tidak balance (debet ' . $d . ', kredit ' . $k . ').');
        }
        return [
            'ok' => true, 'message' => '', 'lines' => $lines, 'total' => $d, 'ket' => $ket,
            'dp_pib' => $dp_pib, 'dp_book' => $dp_book,
            'tidak_dijurnal' => round($T['ls'] + $T['ins'] + $T['oth']),
        ];
    }

    /** Tulis jurnal dari hasil siapkan(). Hasil: [ok, nomor, message]. */
    public function simpan($prep, $no_ros, $tgl, $user)
    {
        $tgl  = date('Y-m-d', strtotime($tgl));
        $now  = date('Y-m-d H:i:s');
        $ket  = mb_substr($prep['ket'], 0, 350);
        $reff = substr((string) $no_ros, 0, 25);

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
            'keterangan' => $ket,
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

    /** Hapus jurnal (dipakai bila update ROS gagal setelah jurnal dibuat). */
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

    protected function cek_param($tpl, $p)
    {
        if (empty($tpl[$p]['coa'])) {
            return 'Template jurnal ' . self::KODE_TPL . ' parameter ' . $p . ' belum ada di Master Jurnal.';
        }
        if (empty($tpl[$p]['nama'])) {
            return 'COA ' . $tpl[$p]['coa'] . ' (template ' . self::KODE_TPL . ' parameter ' . $p . ') tidak ada di COA level 5.';
        }
        return true;
    }

    /** $nilai positif = di sisi posisi template; negatif = sisi sebaliknya. */
    protected function line($t, $ket, $nilai)
    {
        $di_debet = ($t['posisi'] === 'D') === ($nilai >= 0);
        $abs = abs($nilai);
        return [
            'no_perkiraan' => $t['coa'],
            'nama_akun'    => $t['nama'],
            'keterangan'   => $ket,
            'debet'        => $di_debet ? $abs : 0,
            'kredit'       => $di_debet ? 0 : $abs,
        ];
    }

    protected function fail($message)
    {
        return ['ok' => false, 'message' => $message];
    }
}
