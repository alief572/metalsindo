<?php if (!defined('BASEPATH')) exit('No direct script access allowed');

/*
 * Incoming dari ROS (gudang) - Tahap 5 rencana ROS (2026-12-11).
 * Mengikuti mockup specs/ui-mockup/incoming_from_ros.html; data di tabel Metalsindo:
 *   tr_ros (status_incoming open/saved/submitted/closed, tgl_incoming, file_incoming, draft_*, submitted_*, note_rev)
 *   tr_ros_coil (id_gudang = gudang tujuan, status_qc = OK/NG)
 * Pengganti modul salinan HFG (tr_ros_header / tr_ros_material_coil / warehouse) yang tidak ada di metalsindo_live.
 */
class Incoming_from_ros_model extends BF_Model
{
    // Gudang tujuan coil import (ms_gudang): Raw Material dan Finish Good, sama dengan mockup (MAT / FG)
    public $gudang_ids = [1, 3];

    public function db_siap()
    {
        return $this->db->field_exists('tgl_incoming', 'tr_ros') && $this->db->table_exists('tr_ros_coil');
    }

    public function list_gudang()
    {
        return $this->db->select('id_gudang, nama_gudang')
            ->where_in('id_gudang', $this->gudang_ids)
            ->order_by('id_gudang', 'ASC')
            ->get('ms_gudang')->result_array();
    }

    public function get_ros($no_ros)
    {
        return $this->db->get_where('tr_ros', ['id' => $no_ros, 'sts' => 1])->row_array();
    }

    /** Coil ROS + nama material (alias bila ada) + nama gudang. */
    public function get_coils($no_ros)
    {
        return $this->db->query("
            SELECT c.*, IFNULL(NULLIF(d.nm_alias, ''), d.nm_barang) AS nm_material, g.nama_gudang
            FROM tr_ros_coil c
            LEFT JOIN tr_ros_detail d ON d.no_ros = c.no_ros AND d.id_po_detail = c.id_po_detail
            LEFT JOIN ms_gudang g ON g.id_gudang = c.id_gudang
            WHERE c.no_ros = ?
            ORDER BY c.pack_no, c.id", [$no_ros])->result_array();
    }

    /** Ringkasan per pack (mockup summary()). */
    public function packs($coils)
    {
        $out = [];
        foreach ($coils as $c) {
            $k = $c['pack_no'] !== '' && $c['pack_no'] !== null ? $c['pack_no'] : '(tanpa pack)';
            if (!isset($out[$k])) {
                $out[$k] = ['pack' => $k, 'coils' => [], 'nw' => 0, 'gw' => 0, 'mats' => [], 'ng' => 0, 'gudang' => []];
            }
            $out[$k]['coils'][] = $c;
            $out[$k]['nw'] += (float) $c['net_weight'];
            $out[$k]['gw'] += (float) $c['gross_weight'];
            $out[$k]['mats'][$c['nm_material']] = 1;
            $out[$k]['ng'] += $c['status_qc'] === 'NG' ? 1 : 0;
            $out[$k]['gudang'][(string) $c['nama_gudang']] = 1;
        }
        ksort($out);
        return array_values($out);
    }

    public function count_status()
    {
        $r = $this->db->query("
            SELECT SUM(IFNULL(status_incoming, 'open') = 'open') AS open_n,
                   SUM(status_incoming = 'saved') AS saved_n,
                   SUM(status_incoming = 'submitted') AS submitted_n,
                   SUM(status_incoming = 'closed') AS closed_n,
                   (SELECT IFNULL(SUM(c.net_weight), 0) FROM tr_ros_coil c JOIN tr_ros r2 ON r2.id = c.no_ros
                    WHERE r2.sts = 1 AND IFNULL(r2.status_incoming, 'open') IN ('open', 'saved')) AS kg_tunggu
            FROM tr_ros WHERE sts = 1")->row_array();
        return array_map(function ($v) {
            return (float) $v;
        }, $r ?: []);
    }

    /** Daftar ROS Closed untuk gudang. $tab: proses (open/saved) | submitted | closed */
    public function daftar($tab)
    {
        $where = [
            'proses'    => "IFNULL(a.status_incoming, 'open') IN ('open', 'saved')",
            'submitted' => "a.status_incoming = 'submitted'",
            'closed'    => "a.status_incoming = 'closed'",
        ][$tab] ?? "IFNULL(a.status_incoming, 'open') IN ('open', 'saved')";
        return $this->db->query("
            SELECT a.id, a.no_po, a.nm_supplier, a.closed_date, a.status_incoming, a.tgl_incoming, a.note_rev, a.submitted_date,
                   COUNT(c.id) AS jml_coil, IFNULL(SUM(c.net_weight), 0) AS nw, SUM(c.id_gudang IS NULL OR c.id_gudang = 0) AS tanpa_gudang
            FROM tr_ros a
            LEFT JOIN tr_ros_coil c ON c.no_ros = a.id
            WHERE a.sts = 1 AND $where
            GROUP BY a.id
            ORDER BY a.closed_date DESC")->result_array();
    }

    /**
     * Simpan penerimaan gudang. $coil_in: [id_coil => [id_gudang, status_qc]]. $submit: langsung ke Finalize.
     * Hasil: [ok, msg]
     */
    public function simpan($ros, $tgl, $file, $coil_in, $submit, $user)
    {
        $coils = $this->get_coils($ros['id']);
        if (!$coils) {
            return [false, 'ROS ini belum punya data coil.'];
        }
        $gudang_ok = array_map('strval', $this->gudang_ids);
        $upd = [];
        foreach ($coils as $c) {
            $in = $coil_in[$c['id']] ?? null;
            $g  = $in ? (string) ($in['id_gudang'] ?? '') : '';
            $qc = $in && ($in['status_qc'] ?? '') === 'NG' ? 'NG' : 'OK';
            if (!in_array($g, $gudang_ok, true)) {
                return [false, 'Semua coil harus dipilih gudang tujuannya (coil ' . $c['coil_no'] . ' belum).'];
            }
            $upd[] = ['id' => $c['id'], 'id_gudang' => (int) $g, 'status_qc' => $qc];
        }

        $now = date('Y-m-d H:i:s');
        $h = [
            'tgl_incoming'    => $tgl,
            'status_incoming' => $submit ? 'submitted' : 'saved',
            'draft_by'        => $user,
            'draft_date'      => $now,
        ];
        if ($file !== null) {
            $h['file_incoming'] = $file;
        }
        if ($submit) {
            $h['submitted_by']   = $user;
            $h['submitted_date'] = $now;
            $h['note_rev']       = null;
        }

        $this->db->trans_begin();
        $this->db->update_batch('tr_ros_coil', $upd, 'id');
        $this->db->where('id', $ros['id'])->where_in('status_incoming', ['open', 'saved'])->update('tr_ros', $h);
        $ubah = $this->db->affected_rows();
        if ($this->db->trans_status() === false || $ubah !== 1) {
            $this->db->trans_rollback();
            return [false, 'Gagal menyimpan (status incoming ROS mungkin sudah berubah).'];
        }
        $this->db->trans_commit();
        return [true, $submit ? 'Incoming ROS ' . $ros['id'] . ' di-submit ke Finalize Incoming.' : 'Draft incoming ROS ' . $ros['id'] . ' tersimpan.'];
    }

    /** Submit dari daftar (draft yang sudah tersimpan). */
    public function submit($ros, $user)
    {
        $kosong = $this->db->where('no_ros', $ros['id'])->group_start()->where('id_gudang IS NULL', null, false)->or_where('id_gudang', 0)->group_end()
            ->count_all_results('tr_ros_coil');
        if ($kosong > 0) {
            return [false, $kosong . ' coil belum dipilih gudang tujuannya. Edit draft terlebih dahulu.'];
        }
        $this->db->where(['id' => $ros['id'], 'status_incoming' => 'saved'])->update('tr_ros', [
            'status_incoming' => 'submitted',
            'submitted_by'    => $user,
            'submitted_date'  => date('Y-m-d H:i:s'),
            'note_rev'        => null,
        ]);
        if ($this->db->affected_rows() !== 1) {
            return [false, 'Hanya draft (Saved) yang bisa di-submit.'];
        }
        return [true, 'Incoming ROS ' . $ros['id'] . ' di-submit ke Finalize Incoming.'];
    }

    /** Matriks QR (0/1) dari pembuat QR bawaan TCPDF di assets/html2pdf. */
    public function qr_svg($teks, $ukuran = 110)
    {
        static $loaded = false;
        if (!$loaded) {
            require_once FCPATH . 'assets/html2pdf/html2pdf/_tcpdf_5.0.002/qrcode.php';
            $loaded = true;
        }
        $q = new QRcode((string) $teks, 'M');
        $a = $q->getBarcodeArray();
        $n = (int) $a['num_cols'];
        $pad = 2;
        $dim = $n + 2 * $pad;
        $path = '';
        foreach ($a['bcode'] as $y => $row) {
            foreach ($row as $x => $bit) {
                if ($bit) {
                    $path .= 'M' . ($x + $pad) . ' ' . ($y + $pad) . 'h1v1h-1z';
                }
            }
        }
        return '<svg xmlns="http://www.w3.org/2000/svg" width="' . $ukuran . '" height="' . $ukuran . '" viewBox="0 0 ' . $dim . ' ' . $dim . '" shape-rendering="crispEdges">'
            . '<rect width="100%" height="100%" fill="#fff"/><path d="' . $path . '" fill="#000"/></svg>';
    }
}
