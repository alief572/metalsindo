<?php defined('BASEPATH') or exit('No direct script access allowed');

/**
 * Report Stock Value (Raw Material dan Finish Good).
 * Sumber: stock_material (aktif Y, sisa_spk > 0). Qty (Kg) = sisa_spk x qty, nilai = Qty x costbook (Rp / Kg).
 * Hanya transaksi MASUK (created_on) yang tercatat di stock_material; kolom Keluar disiapkan (0) sesuai mockup.
 */
class Report_stock_value_model extends BF_Model
{
    const GUDANG = ['RAW' => '1', 'FG' => '3'];
    const NAMA   = ['RAW' => 'Gudang Raw Material', 'FG' => 'Gudang Finish Good'];

    public function __construct()
    {
        parent::__construct();
    }

    /** Kode gudang (RAW / FG) dari id_gudang; '' bila tidak dikenal. */
    public static function kode_gudang($id)
    {
        $k = array_search((string) $id, self::GUDANG, true);
        return $k === false ? '' : $k;
    }

    private function ids_gudang($kode)
    {
        return isset(self::GUDANG[$kode]) ? [self::GUDANG[$kode]] : array_values(self::GUDANG);
    }

    private function in_list($ids)
    {
        return implode(',', array_map([$this->db, 'escape'], $ids));
    }

    /**
     * Agregat per material per gudang.
     * $sd = stok sampai tanggal ini (created_on <= $sd 23:59:59), null = saat ini. $dari = hanya created_on >= $dari (untuk Masuk periode).
     */
    public function agregat($kode_gudang, $q = '', $sd = null, $dari = null, $sebelum = null)
    {
        $w = " WHERE s.aktif = 'Y' AND s.sisa_spk > 0 AND s.id_gudang IN (" . $this->in_list($this->ids_gudang($kode_gudang)) . ")";
        if ($sd) {
            $w .= " AND s.created_on < " . $this->db->escape(date('Y-m-d', strtotime($sd . ' +1 day')));
        }
        if ($dari) {
            $w .= " AND s.created_on >= " . $this->db->escape($dari);
        }
        if ($sebelum) {
            $w .= " AND s.created_on < " . $this->db->escape($sebelum);
        }
        if ($q !== '') {
            $like = '%' . $this->db->escape_like_str($q) . '%';
            $w .= " AND (s.id_category3 LIKE " . $this->db->escape($like) . " OR s.nama_material LIKE " . $this->db->escape($like) . ")";
        }
        $sql = "SELECT s.id_category3 AS idm, MAX(s.nama_material) AS nm, s.id_gudang AS gd, MAX(b.nm_bentuk) AS bentuk,
                       COUNT(*) AS roll, COALESCE(SUM(s.sisa_spk * s.qty), 0) AS qty,
                       COALESCE(SUM(s.sisa_spk * s.qty * COALESCE(s.costbook, 0)), 0) AS nilai,
                       COALESCE(SUM(CASE WHEN c.id_bentuk = 'B2000002' THEN s.qty_sheet ELSE 0 END), 0) AS lembar
                FROM stock_material s
                LEFT JOIN (SELECT id_category3, MAX(id_bentuk) AS id_bentuk FROM ms_inventory_category3 GROUP BY id_category3) c ON c.id_category3 = s.id_category3
                LEFT JOIN (SELECT id_bentuk, MAX(nm_bentuk) AS nm_bentuk FROM ms_bentuk GROUP BY id_bentuk) b ON b.id_bentuk = c.id_bentuk
                $w
                GROUP BY s.id_category3, s.id_gudang
                ORDER BY nm ASC";
        $out = [];
        foreach ($this->db->query($sql)->result_array() as $r) {
            $out[] = [
                'key'    => $r['idm'] . '|' . $r['gd'],
                'idm'    => $r['idm'], 'nm' => $r['nm'], 'gudang' => self::kode_gudang($r['gd']),
                'bentuk' => (string) $r['bentuk'], 'roll' => (int) $r['roll'],
                'qty'    => round((float) $r['qty'], 2), 'nilai' => round((float) $r['nilai'], 2),
                'lembar' => (int) $r['lembar'],
                'avg'    => $r['qty'] > 0 ? round($r['nilai'] / $r['qty'], 2) : 0,
            ];
        }
        return $out;
    }

    /** Baris stok (coil / lot) satu material satu gudang, opsional sampai tanggal. */
    public function detail_roll($idm, $kode_gudang, $sd = null)
    {
        $w = " WHERE s.aktif = 'Y' AND s.sisa_spk > 0 AND s.id_category3 = " . $this->db->escape($idm)
            . " AND s.id_gudang IN (" . $this->in_list($this->ids_gudang($kode_gudang)) . ")";
        if ($sd) {
            $w .= " AND s.created_on < " . $this->db->escape(date('Y-m-d', strtotime($sd . ' +1 day')));
        }
        $sql = "SELECT s.id_stock, s.lotno, s.id_roll, s.keterangan, s.qty_sheet, s.sisa_spk, s.qty, s.costbook, s.panjang, s.actual_berat,
                       DATE(s.created_on) AS tgl, COALESCE(NULLIF(s.id_incoming, ''), NULLIF(s.no_surat, ''), '-') AS ref
                FROM stock_material s $w ORDER BY s.created_on ASC, s.id_stock ASC LIMIT 2000";
        $out = [];
        foreach ($this->db->query($sql)->result_array() as $r) {
            $out[] = [
                'lot' => (string) $r['lotno'], 'coil' => (string) $r['id_roll'], 'sheet' => (int) $r['qty_sheet'],
                'qty' => round((float) $r['sisa_spk'] * (float) $r['qty'], 2), 'len' => (float) $r['panjang'],
                'nilai' => round((float) $r['sisa_spk'] * (float) $r['qty'] * (float) $r['costbook'], 2),
                'tgl' => $r['tgl'], 'ref' => $r['ref'], 'ket' => (string) $r['keterangan'],
                'ng' => stripos((string) $r['keterangan'], 'QC NG') !== false,
            ];
        }
        return $out;
    }

    /** Mutasi per transaksi masuk (tanggal + no. referensi) satu material satu gudang. */
    public function history($idm, $kode_gudang)
    {
        $sql = "SELECT DATE(s.created_on) AS tgl, COALESCE(NULLIF(s.id_incoming, ''), NULLIF(s.no_surat, ''), '-') AS ref,
                       COUNT(*) AS n, SUM(s.sisa_spk * s.qty) AS qty, SUM(s.sisa_spk * s.qty * COALESCE(s.costbook, 0)) AS nilai
                FROM stock_material s
                WHERE s.aktif = 'Y' AND s.sisa_spk > 0 AND s.id_category3 = " . $this->db->escape($idm) . "
                  AND s.id_gudang IN (" . $this->in_list($this->ids_gudang($kode_gudang)) . ")
                GROUP BY DATE(s.created_on), ref ORDER BY tgl ASC, ref ASC";
        $rows = [];
        $qa = 0;
        $sa = 0;
        foreach ($this->db->query($sql)->result_array() as $r) {
            $qty = round((float) $r['qty'], 2);
            $nil = round((float) $r['nilai'], 2);
            $row = ['tgl' => $r['tgl'], 'ref' => $r['ref'], 'n' => (int) $r['n'], 'qty' => $qty, 'nilai' => $nil,
                'qa' => $qa, 'sa' => $sa, 'hl' => $qa > 0 ? round($sa / $qa, 2) : 0];
            $qa += $qty;
            $sa += $nil;
            $row['qk'] = round($qa, 2);
            $row['sk'] = round($sa, 2);
            $row['hb'] = $qa > 0 ? round($sa / $qa, 2) : 0;
            $rows[] = $row;
        }
        return $rows;
    }

    /** Detail coil satu transaksi masuk (tanggal + ref). */
    public function detail_transaksi($idm, $kode_gudang, $tgl, $ref)
    {
        $sql = "SELECT s.lotno, s.id_roll, s.qty_sheet, s.sisa_spk, s.qty, s.costbook, s.panjang, s.keterangan
                FROM stock_material s
                WHERE s.aktif = 'Y' AND s.sisa_spk > 0 AND s.id_category3 = " . $this->db->escape($idm) . "
                  AND s.id_gudang IN (" . $this->in_list($this->ids_gudang($kode_gudang)) . ")
                  AND DATE(s.created_on) = " . $this->db->escape($tgl) . "
                  AND COALESCE(NULLIF(s.id_incoming, ''), NULLIF(s.no_surat, ''), '-') = " . $this->db->escape($ref) . "
                ORDER BY s.id_stock";
        $out = [];
        foreach ($this->db->query($sql)->result_array() as $r) {
            $out[] = ['lot' => (string) $r['lotno'], 'coil' => (string) $r['id_roll'], 'sheet' => (int) $r['qty_sheet'],
                'qty' => round((float) $r['sisa_spk'] * (float) $r['qty'], 2), 'len' => (float) $r['panjang'],
                'nilai' => round((float) $r['sisa_spk'] * (float) $r['qty'] * (float) $r['costbook'], 2),
                'ng' => stripos((string) $r['keterangan'], 'QC NG') !== false];
        }
        return $out;
    }

    /** Mutasi periode: Saldo Awal (< dari), Masuk (dari..sampai), Keluar (0), Saldo Akhir. */
    public function periode($dari, $sampai, $kode_gudang, $q = '')
    {
        $akhir = $this->agregat($kode_gudang, $q, $sampai);
        $awal  = [];
        foreach ($this->agregat($kode_gudang, $q, $sampai, null, $dari) as $a) {
            $awal[$a['key']] = $a;
        }
        $out = [];
        foreach ($akhir as $a) {
            $x  = $awal[$a['key']] ?? ['qty' => 0, 'nilai' => 0];
            $mq = round($a['qty'] - $x['qty'], 2);
            $mv = round($a['nilai'] - $x['nilai'], 2);
            $out[] = $a + ['aq' => $x['qty'], 'av' => $x['nilai'], 'mq' => $mq, 'mv' => $mv, 'kq' => 0, 'kv' => 0,
                'zq' => $a['qty'], 'zv' => $a['nilai']];
        }
        return $out;
    }

    /** Mutasi masuk satu material dalam periode (untuk modal Detail). */
    public function periode_detail($idm, $kode_gudang, $dari, $sampai)
    {
        $out = [];
        foreach ($this->history($idm, $kode_gudang) as $h) {
            if ($h['tgl'] >= $dari && $h['tgl'] <= $sampai) {
                $out[] = $h;
            }
        }
        $saldo_awal = ['qty' => 0, 'nilai' => 0];
        foreach ($this->history($idm, $kode_gudang) as $h) {
            if ($h['tgl'] < $dari) {
                $saldo_awal['qty'] += $h['qty'];
                $saldo_awal['nilai'] += $h['nilai'];
            }
        }
        return ['awal' => $saldo_awal, 'trx' => $out];
    }

    /** Semua baris stok (pack/pallet) untuk sheet Detail pada Download Excel. $sd = sampai tanggal (null = saat ini). */
    public function detail_semua($kode_gudang, $q = '', $sd = null)
    {
        $w = " WHERE s.aktif = 'Y' AND s.sisa_spk > 0 AND s.id_gudang IN (" . $this->in_list($this->ids_gudang($kode_gudang)) . ")";
        if ($sd) {
            $w .= " AND s.created_on < " . $this->db->escape(date('Y-m-d', strtotime($sd . ' +1 day')));
        }
        if ($q !== '') {
            $like = '%' . $this->db->escape_like_str($q) . '%';
            $w .= " AND (s.id_category3 LIKE " . $this->db->escape($like) . " OR s.nama_material LIKE " . $this->db->escape($like) . ")";
        }
        $sql = "SELECT s.id_category3 AS idm, s.nama_material AS nm, s.id_gudang AS gd, s.lotno, s.id_roll, s.qty_sheet, s.sisa_spk, s.qty, s.costbook, s.panjang, s.keterangan,
                       c.id_bentuk, DATE(s.created_on) AS tgl, COALESCE(NULLIF(s.id_incoming, ''), NULLIF(s.no_surat, ''), '-') AS ref
                FROM stock_material s
                LEFT JOIN (SELECT id_category3, MAX(id_bentuk) AS id_bentuk FROM ms_inventory_category3 GROUP BY id_category3) c ON c.id_category3 = s.id_category3
                $w ORDER BY s.id_gudang, s.nama_material, s.created_on, s.id_stock LIMIT 50000";
        $out = [];
        foreach ($this->db->query($sql)->result_array() as $r) {
            $pack = preg_match('/pack\s+(\S+)/i', (string) $r['keterangan'], $mm) ? $mm[1] : '';
            $qty = round((float) $r['sisa_spk'] * (float) $r['qty'], 2);
            $out[] = ['idm' => $r['idm'], 'nm' => $r['nm'], 'gudang' => self::kode_gudang($r['gd']), 'tgl' => $r['tgl'], 'ref' => $r['ref'],
                'pack' => $pack, 'lot' => (string) $r['lotno'], 'coil' => (string) $r['id_roll'],
                'sheet' => $r['id_bentuk'] === 'B2000002' ? (int) $r['qty_sheet'] : 0, 'qty' => $qty, 'len' => (float) $r['panjang'],
                'nilai' => round($qty * (float) $r['costbook'], 2), 'ng' => stripos((string) $r['keterangan'], 'QC NG') !== false];
        }
        return $out;
    }
}
