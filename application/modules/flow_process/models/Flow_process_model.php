<?php
defined('BASEPATH') or exit('No direct script access allowed');

/* Flow Process per material - Product Costing Tahap A3 (15 Des 2026), mockup flow_process.html */
class Flow_process_model extends CI_Model
{
    /** Semua material aktif + ringkasan flow */
    public function daftar()
    {
        return $this->db->query("SELECT m.id_category3 AS id, m.nama, b.nm_bentuk AS bentuk,
                f.updated_on, f.updated_by,
                (SELECT COUNT(*) FROM pc_flow_detail d WHERE d.id_material = m.id_category3) AS n_proses,
                (SELECT SUM(d.cycletime) FROM pc_flow_detail d WHERE d.id_material = m.id_category3) AS total_ct
            FROM ms_inventory_category3 m
            LEFT JOIN ms_bentuk b ON b.id_bentuk = m.id_bentuk
            LEFT JOIN pc_flow f ON f.id_material = m.id_category3
            WHERE m.deleted = '0' ORDER BY (f.id_material IS NULL), m.nama")->result_array();
    }

    public function material_tanpa_flow()
    {
        return $this->db->query("SELECT m.id_category3 AS id, m.nama FROM ms_inventory_category3 m
            WHERE m.deleted = '0' AND m.id_category3 NOT IN (SELECT id_material FROM pc_flow) ORDER BY m.nama")->result_array();
    }

    public function mesin()
    {
        return $this->db->query("SELECT kd_asset, nm_asset FROM asset WHERE category = 1 AND (deleted IS NULL OR deleted <> 'Y') ORDER BY nm_asset")->result_array();
    }

    public function material($id)
    {
        return $this->db->query("SELECT id_category3 AS id, nama FROM ms_inventory_category3 WHERE id_category3 = ? AND deleted = '0'", [$id])->row_array();
    }

    public function header($id)
    {
        return $this->db->get_where('pc_flow', ['id_material' => $id])->row_array();
    }

    public function rows($id)
    {
        return $this->db->query("SELECT d.*, a.nm_asset FROM pc_flow_detail d LEFT JOIN asset a ON a.kd_asset = d.kd_asset WHERE d.id_material = ? ORDER BY d.no", [$id])->result_array();
    }

    /** $rows: [{cc, proses, ct, mp, asset}]. Hasil [ok, pesan] */
    public function simpan($id, $rows, $user)
    {
        if (!$this->material($id)) {
            return [false, 'Material tidak ditemukan.'];
        }
        $out = [];
        $no = 0;
        foreach ($rows as $r) {
            $proses = trim((string) ($r['proses'] ?? ''));
            $ct = str_replace(',', '', (string) ($r['ct'] ?? ''));
            if ($proses === '' || $ct === '' || !is_numeric($ct) || (float) $ct < 0) {
                return [false, 'Lengkapi Nama Proses dan Cycletime (angka 0 atau lebih) pada setiap baris.'];
            }
            $out[] = ['id_material' => $id, 'no' => ++$no, 'cost_center' => mb_substr(trim((string) ($r['cc'] ?? '')), 0, 100), 'proses' => mb_substr($proses, 0, 255),
                'cycletime' => (float) $ct, 'man_power' => max(1, (int) ($r['mp'] ?? 1)), 'kd_asset' => !empty($r['asset']) ? (string) $r['asset'] : null];
        }
        if (!$out) {
            return [false, 'Minimal satu proses.'];
        }
        $this->db->trans_start();
        $this->db->delete('pc_flow_detail', ['id_material' => $id]);
        $this->db->insert_batch('pc_flow_detail', $out);
        $this->db->replace('pc_flow', ['id_material' => $id, 'updated_on' => date('Y-m-d'), 'updated_by' => $user]);
        $this->db->trans_complete();
        return $this->db->trans_status() ? [true, 'Flow Process berhasil disimpan.'] : [false, 'Gagal menyimpan.'];
    }
}
