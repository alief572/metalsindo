<?php
defined('BASEPATH') or exit('No direct script access allowed');

/*
 * Master Rate Umum - Product Costing Tahap A1 (15 Des 2026), mockup specs/ui-mockup/master_rate_umum.html.
 * Rate per tipe material (NONFERROUS / FERROUS), berversi: setiap simpan membuat versi baru dan versi terbaru aktif.
 * Dipakai oleh Update Costing (Product Costing) lewat rate_of($tipe).
 */
class Master_rate_umum_model extends CI_Model
{
    /** [kolom, label, satuan, formula] sama urutan dengan mockup */
    public static $EL = [
        ['manpower',   '2.1 Man Power',            'Rp/Kg', 'Rate Rp/Kg (diinput langsung; tidak bergantung Cycletime)'],
        ['machine',    '2.2 Machine',              'Rp/Kg', 'Rate Rp/Kg'],
        ['consumable', '2.3 Consumable',           'Rp/Kg', 'Rate Rp/Kg (Biaya Consumable / total Kg tahun lalu)'],
        ['foh',        '3 FOH',                    'Rp/Kg', 'Rate Rp/Kg (Biaya Kepala 5 / total Kg tahun lalu, termasuk logistik)'],
        ['waste',      '4 Waste',                  'Rp/Kg', 'Rate Rp/Kg (sementara; sebelumnya % x Biaya Material)'],
        ['admin',      '5 Biaya Admin',            'Rp/Kg', 'Rate Rp/Kg (Biaya Kepala 6 / total Kg tahun lalu)'],
        ['profit',     '6 Profit',                 '%',     'Rate % x Cost of Sales'],
        ['na',         '7 Negotiation Allowance',  '%',     'Rate % x Bottom Price'],
        ['komisi',     '8 Commission Fee',         'Rp/Kg', 'Rate Rp/Kg'],
    ];
    public static $TIPE = ['NONFERROUS' => 'Non Ferrous', 'FERROUS' => 'Ferrous'];

    /** Semua versi, terbaru di atas: [{id, ver, tgl, aktif, by, v:{NONFERROUS:{...}, FERROUS:{...}}}] */
    public function semua_versi()
    {
        $out = [];
        $vs = $this->db->order_by('ver', 'DESC')->get('pc_rate_versi')->result_array();
        foreach ($vs as $v) {
            $v['v'] = ['NONFERROUS' => $this->nol(), 'FERROUS' => $this->nol()];
            $out[(int) $v['id']] = $v;
        }
        if ($out) {
            foreach ($this->db->where_in('id_versi', array_keys($out))->get('pc_rate_nilai')->result_array() as $n) {
                foreach (self::$EL as $e) {
                    $out[(int) $n['id_versi']]['v'][$n['tipe']][$e[0]] = (float) $n[$e[0]];
                }
            }
        }
        return array_values($out);
    }

    public function aktif()
    {
        foreach ($this->semua_versi() as $v) {
            if ((int) $v['aktif'] === 1) {
                return $v;
            }
        }
        return null;
    }

    /** Rate versi aktif untuk satu tipe: [manpower, machine, ..., komisi] */
    public function rate_of($tipe)
    {
        $a = $this->aktif();
        if (!$a) {
            return $this->nol();
        }
        return $a['v'][$tipe] ?? $a['v']['NONFERROUS'];
    }

    private function nol()
    {
        $r = [];
        foreach (self::$EL as $e) {
            $r[$e[0]] = 0.0;
        }
        return $r;
    }

    /**
     * Simpan versi baru. $in = [tipe => [kolom => nilai]]. Hasil: [ok, pesan, ver]
     */
    public function simpan($in, $user)
    {
        $rows = [];
        foreach (array_keys(self::$TIPE) as $t) {
            $r = ['tipe' => $t];
            foreach (self::$EL as $e) {
                $x = str_replace(',', '', (string) ($in[$t][$e[0]] ?? '0'));
                if ($x === '') {
                    $x = '0';
                }
                if (!is_numeric($x) || (float) $x < 0) {
                    return [false, 'Nilai ' . $e[1] . ' (' . self::$TIPE[$t] . ') harus angka 0 atau lebih.', 0];
                }
                if ($e[2] === '%' && (float) $x > 100) {
                    return [false, 'Nilai ' . $e[1] . ' (' . self::$TIPE[$t] . ') tidak boleh lebih dari 100%.', 0];
                }
                $r[$e[0]] = round((float) $x, 4);
            }
            $rows[] = $r;
        }
        $this->db->trans_start();
        $max = (int) ($this->db->select_max('ver')->get('pc_rate_versi')->row()->ver ?? 0);
        $ver = $max + 1;
        $this->db->update('pc_rate_versi', ['aktif' => 0]);
        $this->db->insert('pc_rate_versi', ['ver' => $ver, 'tgl' => date('Y-m-d'), 'aktif' => 1, 'created_by' => (string) $user, 'created_on' => date('Y-m-d H:i:s')]);
        $id = $this->db->insert_id();
        foreach ($rows as $r) {
            $r['id_versi'] = $id;
            $this->db->insert('pc_rate_nilai', $r);
        }
        $this->db->trans_complete();
        if ($this->db->trans_status() === false) {
            return [false, 'Gagal menyimpan versi baru.', 0];
        }
        return [true, 'Versi baru Master Rate Umum (v' . $ver . ') aktif. Klik Update Costing di Product Costing untuk menghitung ulang.', $ver];
    }
}
