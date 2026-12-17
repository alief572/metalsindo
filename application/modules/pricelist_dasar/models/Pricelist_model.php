<?php
defined('BASEPATH') or exit('No direct script access allowed');

/* Pricelist Dasar (A5, 15 Des 2026): Rp/Kg semua customer, hanya costing LENGKAP, boleh dirilis parsial. */
class Pricelist_model extends CI_Model
{
    public function daftar($tipe = '')
    {
        $rows = $this->db->order_by('id', 'DESC')->get('pc_pricelist')->result_array();
        foreach ($rows as &$p) {
            $p['lines'] = $this->lines($p['id'], $tipe);
            $p['status'] = $this->status_pl($p['lines']);
        }
        return $rows;
    }

    public function lines($id_pl, $tipe = '')
    {
        $w = '';
        if ($tipe === 'FERROUS') {
            $w = " AND UPPER(TRIM(c1.nama)) = 'FERROUS'";
        } elseif ($tipe === 'NONFERROUS') {
            $w = " AND UPPER(TRIM(c1.nama)) <> 'FERROUS'";
        }
        return $this->db->query("SELECT l.*, m.nama, b.nm_bentuk AS bentuk, IF(UPPER(TRIM(c1.nama))='FERROUS','Ferrous','Non Ferrous') AS tipe_lbl
            FROM pc_pricelist_line l JOIN ms_inventory_category3 m ON m.id_category3 = l.id_material
            LEFT JOIN ms_inventory_category2 c2 ON c2.id_category2 = m.id_category2
            LEFT JOIN ms_inventory_category1 c1 ON c1.id_category1 = c2.id_category1
            LEFT JOIN ms_bentuk b ON b.id_bentuk = m.id_bentuk
            WHERE l.id_pl = ? $w ORDER BY m.nama", [(int) $id_pl])->result_array();
    }

    public function status_pl($lines)
    {
        $s = array_column($lines, 'status');
        return in_array('DIRILIS', $s) ? 'DIRILIS' : (in_array('DIAJUKAN', $s) ? 'DIAJUKAN' : 'DRAFT');
    }

    public function get($id)
    {
        $p = $this->db->get_where('pc_pricelist', ['id' => (int) $id])->row_array();
        if ($p) {
            $p['lines'] = $this->lines($p['id']);
            $p['status'] = $this->status_pl($p['lines']);
            $p['appr'] = $this->db->order_by('id', 'DESC')->get_where('pc_pricelist_apr', ['id_pl' => $p['id']])->result_array();
        }
        return $p;
    }

    /** Material yang boleh dipilih: costing LENGKAP; skip: SEBAGIAN */
    public function pilihan()
    {
        $q = "SELECT c.id_material AS id, m.nama, b.nm_bentuk AS bentuk, c.bottom, c.status, IF(UPPER(TRIM(c1.nama))='FERROUS','FERROUS','NONFERROUS') AS tipe
            FROM pc_costing c JOIN ms_inventory_category3 m ON m.id_category3 = c.id_material
            LEFT JOIN ms_inventory_category2 c2 ON c2.id_category2 = m.id_category2
            LEFT JOIN ms_inventory_category1 c1 ON c1.id_category1 = c2.id_category1
            LEFT JOIN ms_bentuk b ON b.id_bentuk = m.id_bentuk WHERE m.deleted = '0' ORDER BY m.nama";
        $ok = $skip = [];
        foreach ($this->db->query($q)->result_array() as $r) {
            if ($r['status'] === 'LENGKAP') {
                $ok[] = $r;
            } else {
                $skip[] = $r;
            }
        }
        return [$ok, $skip];
    }

    public function buat($mids, $user)
    {
        $ym = date('y') . '/' . $this->romawi((int) date('n'));
        $n = (int) $this->db->count_all('pc_pricelist') + 1;
        $this->db->trans_start();
        $this->db->insert('pc_pricelist', ['no_pl' => 'PL-' . $ym . '/' . str_pad($n, 3, '0', STR_PAD_LEFT), 'tgl' => date('Y-m-d'), 'created_by' => $user, 'created_on' => date('Y-m-d H:i:s')]);
        $id = $this->db->insert_id();
        foreach ($mids as $mid) {
            $c = $this->db->get_where('pc_costing', ['id_material' => $mid, 'status' => 'LENGKAP'])->row_array();
            if ($c) {
                $this->db->insert('pc_pricelist_line', ['id_pl' => $id, 'id_material' => $mid, 'bottom' => $c['bottom'], 'status' => 'DRAFT']);
            }
        }
        $this->db->trans_complete();
        return $this->db->trans_status() ? $id : 0;
    }

    private function romawi($n)
    {
        return ['', 'I', 'II', 'III', 'IV', 'V', 'VI', 'VII', 'VIII', 'IX', 'X', 'XI', 'XII'][$n];
    }

    public function ajukan($id)
    {
        $this->db->update('pc_pricelist_line', ['status' => 'DIAJUKAN'], ['id_pl' => (int) $id, 'status' => 'DRAFT']);
        return $this->db->affected_rows();
    }

    public function antrean()
    {
        $rows = $this->db->query("SELECT p.*, (SELECT COUNT(*) FROM pc_pricelist_line l WHERE l.id_pl = p.id AND l.status = 'DIAJUKAN') AS diajukan FROM pc_pricelist p HAVING diajukan > 0 ORDER BY p.id DESC")->result_array();
        return $rows;
    }

    /** dec: [id_material => bool], hanya baris DIAJUKAN */
    public function putuskan($id_pl, $dec, $catatan, $user)
    {
        $setuju = $tolak = [];
        $this->db->trans_start();
        $this->db->insert('pc_pricelist_apr', ['id_pl' => (int) $id_pl, 'tgl' => date('Y-m-d'), 'user' => $user, 'keputusan' => '-', 'catatan' => $catatan]);
        $aid = $this->db->insert_id();
        foreach ($this->db->get_where('pc_pricelist_line', ['id_pl' => (int) $id_pl, 'status' => 'DIAJUKAN'])->result_array() as $l) {
            if (!empty($dec[$l['id_material']])) {
                $this->db->update('pc_pricelist_line', ['status' => 'DIRILIS', 'tgl_rilis' => date('Y-m-d'), 'id_apr' => $aid], ['id' => $l['id']]);
                $setuju[] = $l['id_material'];
            } else {
                $this->db->update('pc_pricelist_line', ['status' => 'DRAFT', 'id_apr' => $aid], ['id' => $l['id']]);
                $tolak[] = $l['id_material'];
            }
        }
        $k = !$tolak ? 'SETUJU' : (!$setuju ? 'TOLAK' : 'SETUJU SEBAGIAN');
        $this->db->update('pc_pricelist_apr', ['keputusan' => $k, 'setuju' => implode(',', $setuju), 'tolak' => implode(',', $tolak)], ['id' => $aid]);
        $this->db->trans_complete();
        return $this->db->trans_status();
    }

    /** Harga Penawaran: langsung dari hasil Update Costing (Product Costing), costing LENGKAP. Tanpa pengajuan pricelist. */
    public function dirilis($id_material)
    {
        $c = $this->db->get_where('pc_costing', ['id_material' => $id_material, 'status' => 'LENGKAP'])->row_array();
        return $c ? ['id_line' => 0, 'bottom' => $c['bottom'], 'tgl_rilis' => $c['tgl'], 'no_pl' => 'Product Costing ' . date('d-m-Y', strtotime($c['tgl']))] : null;
    }

    /** Pricelist yang sudah dirilis lewat Approval (A5), dipakai halaman Approval Pricelist */
    public function dirilis_pl($id_material)
    {
        return $this->db->query("SELECT l.id AS id_line, l.bottom, l.tgl_rilis, p.no_pl FROM pc_pricelist_line l JOIN pc_pricelist p ON p.id = l.id_pl
            WHERE l.id_material = ? AND l.status = 'DIRILIS' ORDER BY l.tgl_rilis DESC, l.id DESC LIMIT 1", [$id_material])->row_array();
    }

    public function nama_material($ids)
    {
        $o = [];
        if ($ids) {
            foreach ($this->db->query("SELECT id_category3 AS id, nama FROM ms_inventory_category3 WHERE id_category3 IN ('" . implode("','", array_map([$this->db, 'escape_str'], $ids)) . "')")->result_array() as $r) {
                $o[$r['id']] = $r['nama'];
            }
        }
        return $o;
    }

    /** Pricelist Roundup: dibulatkan ke atas kelipatan Rp100 */
    public function roundup($v)
    {
        return ceil(round($v * 100) / 10000) * 100;
    }

    /** Info material + pricelist dirilis untuk form Penawaran (reguler dan slitting) */
    public function item_info($id)
    {
        $m = $this->db->get_where('ms_inventory_category3', ['id_category3' => $id])->row();
        if (!$m) {
            return ['ok' => 0];
        }
        $pl = $this->dirilis($id);
        $spot = $this->db->query("SELECT kurs FROM mata_uang WHERE kode = 'IDR'")->row();
        $h10 = $this->db->query("SELECT AVG(nominal) n FROM perubahan_kurs WHERE tanggal_ubah BETWEEN DATE_SUB(CURDATE(), INTERVAL 10 DAY) AND CURDATE() AND kode_kurs='IDR'")->row();
        $h30 = $this->db->query("SELECT AVG(nominal) n FROM perubahan_kurs WHERE YEAR(tanggal_ubah) = YEAR(DATE_SUB(CURDATE(), INTERVAL 1 MONTH)) AND MONTH(tanggal_ubah) = MONTH(DATE_SUB(CURDATE(), INTERVAL 1 MONTH)) AND kode_kurs='IDR'")->row();
        return ['ok' => 1, 'id_bentuk' => $m->id_bentuk, 'inven1' => $m->id_category1, 'kurs' => ['spot' => (float) ($spot->kurs ?? 0), '10' => (float) ($h10->n ?? 0), '30' => (float) ($h30->n ?? 0)],
            'pl' => $pl ? ['id_line' => (int) $pl['id_line'], 'bottom' => (float) $pl['bottom'], 'roundup' => $this->roundup((float) $pl['bottom']), 'no_pl' => $pl['no_pl'], 'tgl' => $pl['tgl_rilis']] : null];
    }

    /** Harga item diambil dari pricelist dirilis di server (bukan dari kiriman browser) */
    public function apply_item($data, $post)
    {
        $pl = $this->dirilis((string) ($post['id_category3'] ?? ''));
        if (!$pl) {
            show_error('Material ini belum punya Pricelist hasil Update Costing (Product Costing). Item tidak dapat disimpan.', 400);
        }
        $pq = (float) str_replace(',', '', (string) $post['harga_penawaran_cust']);
        $ru = $this->roundup((float) $pl['bottom']);
        $old = (float) $data['harga_penawaran'];
        $data['bottom'] = round((float) $pl['bottom'], 2);
        $data['roundup'] = $ru;
        $data['id_pl_line'] = (int) $pl['id_line'];
        $data['no_pl'] = $pl['no_pl'];
        $data['di_bawah_pl'] = $pq < (float) $pl['bottom'] ? 1 : 0;
        $data['dasar_harga'] = 'Pricelist Dirilis';
        $data['komisi'] = 0;
        $data['profit'] = 0;
        $data['harga_penawaran'] = $ru;
        $data['harga_penawaran_cust'] = $pq;
        if ($old > 0 && isset($data['harga_dolar'])) {
            $data['harga_dolar'] = $data['harga_dolar'] / $old * $pq;
        }
        return $data;
    }
}
