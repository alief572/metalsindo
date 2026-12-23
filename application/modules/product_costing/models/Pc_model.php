<?php
defined('BASEPATH') or exit('No direct script access allowed');

/*
 * Model bersama Product Costing (15 Des 2026). Logika mengikuti specs/ui-mockup/assets/costing.js.
 * Material = Master Material Level 4 (ms_inventory_category3). Tipe = Level 1 FERROUS / NON FERROUS.
 */
class Pc_model extends CI_Model
{
    public static $OPSI = ['1B' => ['1 Bulan', 1], '3B' => ['3 Bulan', 3], 'SM' => ['Semester', 6], 'TH' => ['Tahunan', 12]];
    public static $TIPE = ['FERROUS' => 'Ferrous', 'NONFERROUS' => 'Non Ferrous'];

    public function today()
    {
        return date('Y-m-d');
    }

    public static function opsi_label($k)
    {
        return self::$OPSI[$k][0] ?? $k;
    }

    public static function add_months($d, $n)
    {
        return date('Y-m-d', strtotime($d . ' +' . (int) $n . ' months'));
    }

    /** Kurs IDR terbaru dari Master Kurs (perubahan_kurs) */
    public function kurs_now()
    {
        $r = $this->db->query("SELECT nominal FROM perubahan_kurs WHERE kode_kurs = 'IDR' ORDER BY tanggal_ubah DESC, id_perubahan DESC LIMIT 1")->row();
        return $r ? (float) $r->nominal : 0.0;
    }

    /**
     * Semua kurs yang dipakai pricelist: spot (terbaru), rata-rata 10 hari, rata-rata 30 hari.
     * Logika sama persis dengan yang dipakai di modul Penawaran (cari_pricelist).
     * Hasil: ['spot' => float, '10' => float, '30' => float]
     */
    public function kurs_semua()
    {
        $hariini  = date('Y-m-d');
        $tendays  = date('Y-m-d', strtotime('-10 days'));
        $blnkmrn  = date('m', strtotime('last month'));
        $yearkemaren = date('Y', strtotime('last month'));

        $spot = $this->kurs_now();

        $r10 = $this->db->query(
            "SELECT AVG(nominal) AS nominal FROM perubahan_kurs WHERE tanggal_ubah BETWEEN ? AND ? AND kode_kurs = 'IDR'",
            [$tendays, $hariini]
        )->row();
        $r30 = $this->db->query(
            "SELECT AVG(nominal) AS nominal FROM perubahan_kurs WHERE MONTH(tanggal_ubah) = ? AND YEAR(tanggal_ubah) = ? AND kode_kurs = 'IDR'",
            [$blnkmrn, $yearkemaren]
        )->row();

        return [
            'spot' => $spot,
            '10'   => $r10 ? (float) $r10->nominal : $spot,
            '30'   => $r30 ? (float) $r30->nominal : $spot,
        ];
    }

    /** Opsi masa berlaku global per tipe: [tipe => opsi] */
    public function masa_berlaku()
    {
        $o = ['FERROUS' => '1B', 'NONFERROUS' => '3B'];
        foreach ($this->db->get('pc_masa_berlaku')->result() as $r) {
            $o[$r->tipe] = $r->opsi;
        }
        return $o;
    }

    /** SQL dasar daftar material Level 4 + tipe + bentuk */
    private function sql_material($where = '')
    {
        return "SELECT m.id_category3 AS id, m.nama, m.maker, m.id_bentuk, b.nm_bentuk AS bentuk, m.total_weight, m.density, m.hardness,
                       IF(UPPER(TRIM(c1.nama)) = 'FERROUS', 'FERROUS', 'NONFERROUS') AS tipe
                FROM ms_inventory_category3 m
                LEFT JOIN ms_inventory_category2 c2 ON c2.id_category2 = m.id_category2
                LEFT JOIN ms_inventory_category1 c1 ON c1.id_category1 = c2.id_category1
                LEFT JOIN ms_bentuk b ON b.id_bentuk = m.id_bentuk
                WHERE m.deleted = '0' $where";
    }

    public function material($id)
    {
        $r = $this->db->query($this->sql_material('AND m.id_category3 = ?'), [$id])->row_array();
        if ($r) {
            $r = $this->lengkapi($r);
        }
        return $r;
    }

    /** Tambah info: berat per sheet (Sheet), maker tampil (Roll saja) */
    private function lengkapi($r)
    {
        $r['sheet']   = ($r['id_bentuk'] === 'B2000002');
        $r['maker_t'] = $r['sheet'] ? '(tanpa maker)' : (string) $r['maker'];
        $r['berat']   = null;
        if ($r['sheet']) {
            $w = (float) $r['total_weight'];
            if ($w <= 0) {
                $d = [];
                foreach ($this->db->query("SELECT id_dimensi, nilai_dimensi FROM child_inven_dimensi WHERE id_category3 = ? AND id_dimensi IN (25,31,32,33)", [$r['id']])->result() as $x) {
                    $d[(int) $x->id_dimensi] = (float) $x->nilai_dimensi;
                }
                $t = $d[25] ?? ($d[31] ?? 0);
                $w = ($t && !empty($d[32]) && !empty($d[33]) && $r['density']) ? $t * $d[32] * $d[33] * (float) $r['density'] / 1e6 : 0;
            }
            $r['berat'] = $w > 0 ? round($w, 3) : null;
        }
        return $r;
    }

    /** Semua material satu tipe + harga terbaru (pc_prp). */
    public function daftar_prp($tipe)
    {
        $rows = $this->db->query($this->sql_material() . " HAVING tipe = ? ORDER BY m.nama", [$tipe])->result_array();
        $last = [];
        foreach ($this->db->query("SELECT p.* FROM pc_prp p JOIN (SELECT id_material, MAX(id) mid FROM pc_prp GROUP BY id_material) x ON x.mid = p.id")->result_array() as $p) {
            $last[$p['id_material']] = $p;
        }
        $today = $this->today();
        foreach ($rows as &$r) {
            $r['maker_t'] = ($r['id_bentuk'] === 'B2000002') ? '(tanpa maker)' : (string) $r['maker'];
            $p = $last[$r['id']] ?? null;
            $r['d'] = $p;
            $r['kedaluwarsa'] = $p ? ($p['sd'] < $today) : null;
        }
        return $rows;
    }

    public function riwayat_prp($id)
    {
        return $this->db->order_by('tgl', 'DESC')->order_by('id', 'DESC')->get_where('pc_prp', ['id_material' => $id])->result_array();
    }

    /** Last Purchase: PO terbaru yang SUDAH incoming. Hasil [usd, rp, no_po, tgl_in] atau null. */
    public function last_po($id)
    {
        $r = $this->db->query("SELECT di.tgl_datang, po.no_surat, po.matauang, dp.hargasatuan
            FROM dt_incoming di
            JOIN dt_trans_po dp ON dp.id_dt_po = di.id_dt_po
            JOIN tr_purchase_order po ON po.no_po = dp.no_po
            WHERE di.id_material = ? AND dp.hargasatuan > 0
            ORDER BY di.tgl_datang DESC, di.id_dt_incoming DESC LIMIT 1", [$id])->row_array();
        if (!$r) {
            return null;
        }
        $kurs = $this->kurs_now();
        $usd  = (strtolower($r['matauang']) === 'usd') ? (float) $r['hargasatuan'] : ($kurs > 0 ? (float) $r['hargasatuan'] / $kurs : 0);
        return ['usd' => round($usd, 4), 'rp' => round($usd * $kurs), 'no_po' => $r['no_surat'], 'tgl_in' => $r['tgl_datang']];
    }

    public function bookprice($id)
    {
        $r = $this->db->query("SELECT nilai_bookprice FROM ms_bookprice_material WHERE id_category3 = ? ORDER BY id DESC LIMIT 1", [$id])->row_array();
        return $r ? (float) $r['nilai_bookprice'] : null;
    }

    /**
     * Data LME untuk material Non Ferrous dari ms_pricelistnfr.
     * Kolom lme10/lme30/lmespot = nilai USD/kg (harga LME mentah).
     * Hasil array ['lme10' => float, 'lme30' => float, 'lmespot' => float] atau null bila tidak ada.
     */
    public function lme_material($id)
    {
        // Ambil semua kolom, cek nama kolom yang ada (lme10 atau bottom_price10)
        $r = $this->db->query("SELECT * FROM ms_pricelistnfr WHERE id_category3 = ? LIMIT 1", [$id])->row_array();
        if (!$r) {
            return null;
        }
        // Dukung dua varian nama kolom: lme10/lme30/lmespot (baru) dan bottom_price10/30/spot (lama)
        $lme10   = isset($r['lme10'])   ? (float) $r['lme10']   : (isset($r['bottom_price10'])   ? (float) $r['bottom_price10']   : null);
        $lme30   = isset($r['lme30'])   ? (float) $r['lme30']   : (isset($r['bottom_price30'])   ? (float) $r['bottom_price30']   : null);
        $lmespot = isset($r['lmespot']) ? (float) $r['lmespot'] : (isset($r['bottom_pricespot']) ? (float) $r['bottom_pricespot'] : null);
        if ($lme10 === null && $lme30 === null && $lmespot === null) {
            return null;
        }
        return ['lme10' => $lme10, 'lme30' => $lme30, 'lmespot' => $lmespot];
    }

    /** Simpan harga baru + turunkan Price Reference Costing. Hasil [ok, pesan] */
    public function simpan_prp($id, $cp, $note, $evidence, $user)
    {
        $m = $this->material($id);
        if (!$m) {
            return [false, 'Material tidak ditemukan.'];
        }
        $cp = (float) $cp;
        if (!($cp > 0)) {
            return [false, 'Costing Price wajib diisi dan lebih dari 0.'];
        }
        $kurs = $this->kurs_now();
        if (!($kurs > 0)) {
            return [false, 'Kurs belum ada di Master Kurs.'];
        }
        $lp = $this->last_po($id);
        if ($lp && !($cp > $lp['usd'])) {
            return [false, 'Costing Price harus lebih besar dari Last Purchase (' . number_format($lp['usd'], 2) . ' USD).'];
        }
        $opsi = $this->masa_berlaku()[$m['tipe']] ?? '1B';
        $tgl  = $this->today();
        $sd   = self::add_months($tgl, self::$OPSI[$opsi][1] ?? 1);
        $this->db->trans_start();
        $this->db->insert('pc_prp', [
            'id_material' => $id, 'tgl' => $tgl, 'lp_usd' => $lp ? $lp['usd'] : null, 'lp_rp' => $lp ? $lp['rp'] : null, 'no_po' => $lp ? $lp['no_po'] : null,
            'cp_usd' => $cp, 'kurs' => $kurs, 'cp_rp' => round($cp * $kurs), 'opsi' => $opsi, 'sd' => $sd,
            'evidence' => $evidence, 'note' => $note, 'created_by' => $user, 'created_on' => date('Y-m-d H:i:s'),
        ]);
        $pid = $this->db->insert_id();
        $this->db->insert('pc_prc', ['id_material' => $id, 'id_prp' => $pid, 'cp_usd' => $cp, 'cp_rp' => round($cp * $kurs), 'opsi' => $opsi, 'sd' => $sd, 'tgl' => $tgl]);
        $this->db->trans_complete();
        return $this->db->trans_status() ? [true, 'Tersimpan. Price Reference Costing diperbarui otomatis.'] : [false, 'Gagal menyimpan.'];
    }

    /** Ubah masa berlaku global satu tipe: baris TERBARU tiap material tipe itu dihitung ulang (riwayat lama tidak diubah). Hasil jumlah material. */
    public function set_masa_berlaku($tipe, $opsi, $user)
    {
        if (!isset(self::$TIPE[$tipe]) || !isset(self::$OPSI[$opsi])) {
            return -1;
        }
        $this->db->replace('pc_masa_berlaku', ['tipe' => $tipe, 'opsi' => $opsi, 'updated_by' => $user, 'updated_on' => date('Y-m-d H:i:s')]);
        $n = 0;
        $ids = array_column($this->db->query($this->sql_material() . " HAVING tipe = ?", [$tipe])->result_array(), 'id');
        if (!$ids) {
            return 0;
        }
        $last = $this->db->query("SELECT p.id, p.tgl FROM pc_prp p JOIN (SELECT id_material, MAX(id) mid FROM pc_prp GROUP BY id_material) x ON x.mid = p.id WHERE p.id_material IN ('" . implode("','", array_map([$this->db, 'escape_str'], $ids)) . "')")->result_array();
        foreach ($last as $p) {
            $sd = self::add_months($p['tgl'], self::$OPSI[$opsi][1]);
            $this->db->update('pc_prp', ['opsi' => $opsi, 'sd' => $sd], ['id' => $p['id']]);
            $this->db->update('pc_prc', ['opsi' => $opsi, 'sd' => $sd], ['id_prp' => $p['id']]);
            $n++;
        }
        return $n;
    }

    /** Price Reference Costing terbaru per material (satu baris per material) */
    public function daftar_prc()
    {
        $rows = $this->db->query("SELECT c.*, m.nama, m.maker, m.id_bentuk, b.nm_bentuk AS bentuk,
                IF(UPPER(TRIM(c1.nama)) = 'FERROUS', 'FERROUS', 'NONFERROUS') AS tipe
            FROM pc_prc c
            JOIN (SELECT id_material, MAX(id) mid FROM pc_prc GROUP BY id_material) x ON x.mid = c.id
            JOIN ms_inventory_category3 m ON m.id_category3 = c.id_material
            LEFT JOIN ms_inventory_category2 c2 ON c2.id_category2 = m.id_category2
            LEFT JOIN ms_inventory_category1 c1 ON c1.id_category1 = c2.id_category1
            LEFT JOIN ms_bentuk b ON b.id_bentuk = m.id_bentuk
            WHERE m.deleted = '0' ORDER BY c.tgl DESC, m.nama")->result_array();
        $today = $this->today();
        foreach ($rows as &$r) {
            $r['maker_t'] = ($r['id_bentuk'] === 'B2000002') ? '(tanpa maker)' : (string) $r['maker'];
            $r['kedaluwarsa'] = $r['sd'] < $today;
        }
        return $rows;
    }

    public function riwayat_prc($id)
    {
        $rows = $this->db->order_by('tgl', 'DESC')->order_by('id', 'DESC')->get_where('pc_prc', ['id_material' => $id])->result_array();
        $today = $this->today();
        foreach ($rows as &$r) {
            $r['kedaluwarsa'] = $r['sd'] < $today;
        }
        return $rows;
    }

    // =====================================================================
    // A4: Update Costing (costing.js: calc, runUpdate)
    // =====================================================================
    public static $ELEM = ['material' => 'Material', 'manpower' => 'Man Power', 'machine' => 'Machine', 'consumable' => 'Consumable', 'foh' => 'FOH', 'waste' => 'Waste'];

    private function rate_umum($tipe)
    {
        $ci = &get_instance();
        $ci->load->model('master_rate_umum/master_rate_umum_model', 'mru_pc');
        $a = $ci->mru_pc->aktif();
        return $a ? ['ver' => (int) $a['ver'], 'r' => $a['v'][$tipe] ?? $a['v']['NONFERROUS']] : null;
    }

    /** Price Reference Costing terbaru satu material */
    public function prc_terbaru($id)
    {
        return $this->db->order_by('tgl', 'DESC')->order_by('id', 'DESC')->limit(1)->get_where('pc_prc', ['id_material' => $id])->row_array();
    }

    public function flow_update($id)
    {
        $r = $this->db->get_where('pc_flow', ['id_material' => $id])->row_array();
        return $r ? $r['updated_on'] : null;
    }

    /** Hitung costing satu material: state TANPA_PR | BLOKIR | OK */
    public function calc($m)
    {
        $pr = $this->prc_terbaru($m['id']);
        if (!$pr) {
            return ['state' => 'TANPA_PR'];
        }
        if ($pr['sd'] < $this->today()) {
            return ['state' => 'BLOKIR', 'sd' => $pr['sd']];
        }
        $ru = $this->rate_umum($m['tipe']);
        $r  = $ru ? $ru['r'] : null;
        $v  = function ($k) use ($r) {
            return $r === null ? null : (float) $r[$k];
        };
        $el = [
            ['k' => 'material', 'rate' => (float) $pr['cp_rp'], 'kg' => (float) $pr['cp_rp']],
            ['k' => 'manpower', 'rate' => $v('manpower'), 'kg' => $v('manpower')],
            ['k' => 'machine', 'rate' => $v('machine'), 'kg' => $v('machine')],
            ['k' => 'consumable', 'rate' => $v('consumable'), 'kg' => $v('consumable')],
            ['k' => 'foh', 'rate' => $v('foh'), 'kg' => $v('foh')],
            ['k' => 'waste', 'rate' => $v('waste'), 'kg' => $v('waste')],
        ];
        $hpp = 0;
        $lengkap = true;
        foreach ($el as $e) {
            $hpp += (float) $e['kg'];
            if ($e['kg'] === null) {
                $lengkap = false;
            }
        }
        $admin = (float) ($r['admin'] ?? 0);
        $cos = $hpp + $admin;
        $profitPct = (float) ($r['profit'] ?? 0);
        $profit = $cos * $profitPct / 100;
        $sales = $cos + $profit;
        $naPct = (float) ($r['na'] ?? 0);
        $na = $sales * $naPct / 100;
        $komisi = (float) ($r['komisi'] ?? 0);
        $bottom = $sales + $na + $komisi;
        return ['state' => 'OK', 'status' => $lengkap ? 'LENGKAP' : 'SEBAGIAN', 'el' => $el, 'hpp' => $hpp, 'admin' => $admin, 'cos' => $cos, 'profit_pct' => $profitPct, 'profit' => $profit,
            'sales' => $sales, 'na_pct' => $naPct, 'na' => $na, 'komisi' => $komisi, 'bottom' => $bottom, 'berat' => $m['berat'], 'bottom_sheet' => $m['berat'] ? $bottom * $m['berat'] : null,
            'ref_prc' => (int) $pr['id'], 'ref_rate_ver' => $ru ? $ru['ver'] : null, 'ref_tipe' => $m['tipe'], 'ref_flow' => $this->flow_update($m['id'])];
    }

    /** Semua material aktif Level 4 (dengan tipe, bentuk, berat) */
    public function semua_material()
    {
        $rows = $this->db->query($this->sql_material() . " ORDER BY m.nama")->result_array();
        foreach ($rows as &$r) {
            $r = $this->lengkapi($r);
        }
        return $rows;
    }

    /** Penerima notifikasi: admin + user dengan permission Price_Reference_Costing.Manage */
    public function penerima_notif()
    {
        $perm = 'Price_Reference_Costing.Manage';
        return array_map('intval', array_column($this->db->query("SELECT u.id_user FROM users u WHERE IFNULL(u.st_aktif,1) = 1 AND IFNULL(u.deleted,0) = 0 AND (
            u.id_user IN (SELECT ug.id_user FROM user_groups ug WHERE ug.id_group = 1)
            OR u.id_user IN (SELECT ug.id_user FROM user_groups ug JOIN group_permissions gp ON gp.id_group = ug.id_group JOIN permissions p ON p.id_permission = gp.id_permission WHERE p.nm_permission = ?)
            OR u.id_user IN (SELECT up.id_user FROM user_permissions up JOIN permissions p ON p.id_permission = up.id_permission WHERE p.nm_permission = ?))", [$perm, $perm])->result_array(), 'id_user'));
    }

    /** Tombol Update Costing: hitung semua material. Hasil ringkasan [lengkap, sebagian, blokir, tanpa, ntf] */
    public function run_update($user)
    {
        $sum = ['lengkap' => 0, 'sebagian' => 0, 'blokir' => 0, 'tanpa' => 0, 'ntf' => 0];
        $now = date('Y-m-d H:i:s');
        $tgl = $this->today();

        // Kumpulkan notifikasi dulu, INSERT setelah transaksi costing selesai
        $notif_blokir = [];   // [uid => [data], ...]
        $penerima = null;

        $this->db->trans_start();
        $this->db->empty_table('pc_costing');
        $this->db->empty_table('pc_costing_el');
        foreach ($this->semua_material() as $m) {
            $c = $this->calc($m);
            if ($c['state'] === 'OK') {
                $row = ['id_material' => $m['id'], 'status' => $c['status'], 'tgl' => $tgl, 'updated_by' => $user];
                foreach (['hpp', 'admin', 'cos', 'profit_pct', 'profit', 'sales', 'na_pct', 'na', 'komisi', 'bottom', 'berat', 'bottom_sheet', 'ref_prc', 'ref_rate_ver', 'ref_tipe', 'ref_flow'] as $k) {
                    $row[$k] = $c[$k];
                }
                $this->db->insert('pc_costing', $row);
                foreach ($c['el'] as $e) {
                    $this->db->insert('pc_costing_el', ['id_material' => $m['id'], 'elemen' => $e['k'], 'rate' => $e['rate'], 'kg' => $e['kg']]);
                }
                $c['status'] === 'LENGKAP' ? $sum['lengkap']++ : $sum['sebagian']++;
            } elseif ($c['state'] === 'BLOKIR') {
                $sum['blokir']++;
                $notif_blokir[] = ['nama' => $m['nama'], 'id' => $m['id'], 'sd' => $c['sd']];
            } else {
                $sum['tanpa']++;
            }
        }
        $this->db->trans_complete();

        // Transaksi costing gagal — batalkan semua, jangan kirim notif
        if (!$this->db->trans_status()) {
            return null;
        }

        // INSERT notifikasi di luar transaksi costing
        $penerima = $this->penerima_notif();
        if (empty($penerima)) {
            return $sum;
        }

        // Notif BLOKIR: satu per material, skip kalau notif belum-dibaca untuk material itu sudah ada
        foreach ($notif_blokir as $b) {
            $baru = false;
            foreach ($penerima as $uid) {
                $ada = $this->db->where(['id_user' => $uid, 'jenis' => 'PRICE_REF_KEDALUWARSA', 'id_material' => $b['id'], 'dibaca' => 0])->count_all_results('pc_notifikasi');
                if ($ada) {
                    continue;
                }
                $this->db->insert('pc_notifikasi', [
                    'id_user'     => $uid,
                    'jenis'       => 'PRICE_REF_KEDALUWARSA',
                    'id_material' => $b['id'],
                    'modul'       => 'Price Reference',
                    'link'        => 'price_reference_purchase',
                    'pesan'       => 'Price Reference Costing ' . $b['nama'] . ' kedaluwarsa (' . $b['sd'] . '). Update Costing diblokir untuk material ini.',
                    'dibaca'      => 0,
                    'tgl'         => $tgl,
                    'created_on'  => $now,
                ]);
                $baru = true;
            }
            if ($baru) {
                $sum['ntf']++;
            }
        }

        // Notif ringkasan UPDATE_COSTING — selalu kirim setiap update berhasil
        $total_dihitung = $sum['lengkap'] + $sum['sebagian'];
        $pesan_sum = 'Update Costing selesai: ' . $total_dihitung . ' material dihitung'
            . ($sum['blokir'] ? ', ' . $sum['blokir'] . ' diblokir (Price Reference kedaluwarsa)' : '')
            . ($sum['tanpa']  ? ', ' . $sum['tanpa']  . ' tanpa Price Reference' : '') . '.';
        foreach ($penerima as $uid) {
            $this->db->insert('pc_notifikasi', [
                'id_user'     => $uid,
                'jenis'       => 'UPDATE_COSTING',
                'id_material' => null,
                'modul'       => 'Product Costing',
                'link'        => 'product_costing',
                'pesan'       => $pesan_sum,
                'dibaca'      => 0,
                'tgl'         => $tgl,
                'created_on'  => $now,
            ]);
        }

        return $sum;
    }

    /** Daftar untuk halaman Product Costing: semua material aktif + status */
    public function daftar_costing($tipe = '')
    {
        $cost = [];
        foreach ($this->db->get('pc_costing')->result_array() as $c) {
            $cost[$c['id_material']] = $c;
        }
        $out = [];
        foreach ($this->semua_material() as $m) {
            if ($tipe && $m['tipe'] !== $tipe) {
                continue;
            }
            $c = $cost[$m['id']] ?? null;
            $st = 'BELUM';
            $sd = null;
            if (!$c) {
                $pr = $this->prc_terbaru($m['id']);
                $st = !$pr ? 'TANPA_PR' : ($pr['sd'] < $this->today() ? 'BLOKIR' : 'BELUM');
                $sd = $pr ? $pr['sd'] : null;
            } else {
                $st = $c['status'];
            }
            $out[] = ['id' => $m['id'], 'nama' => $m['nama'], 'bentuk' => $m['bentuk'], 'tipe' => $m['tipe'], 'st' => $st, 'sd' => $sd,
                'hpp' => $c ? (float) $c['hpp'] : null, 'bottom' => $c ? (float) $c['bottom'] : null, 'bottom_sheet' => $c && $c['bottom_sheet'] !== null ? (float) $c['bottom_sheet'] : null, 'tgl' => $c ? $c['tgl'] : null];
        }
        return $out;
    }

    /** Rincian satu material (baris tabel elemen); null bila belum dihitung */
    public function rincian($id)
    {
        $c = $this->db->get_where('pc_costing', ['id_material' => $id])->row_array();
        $m = $this->material($id);
        if (!$m) {
            return null;
        }
        if (!$c) {
            $pr = $this->prc_terbaru($id);
            return ['m' => $m, 'c' => null, 'pesan' => !$pr ? 'Material ini belum memiliki Price Reference sehingga belum dapat dihitung.' : ($pr['sd'] < $this->today() ? 'Price Reference Costing kedaluwarsa pada ' . $pr['sd'] . '. Perbarui Price Reference Purchase, lalu jalankan Update Costing lagi.' : 'Belum dihitung. Jalankan Update Costing.')];
        }
        $el = $this->db->get_where('pc_costing_el', ['id_material' => $id])->result_array();
        $rows = [];
        foreach ($el as $e) {
            $rows[] = ['lab' => self::$ELEM[$e['elemen']] ?? $e['elemen'], 'rate' => $e['rate'] === null ? null : (float) $e['rate'], 'sat' => 'Rp/Kg', 'kg' => $e['kg'] === null ? null : (float) $e['kg'], 'bold' => false,
                'note' => ($e['elemen'] === 'manpower') ? ($e['kg'] === null ? 'Rate Man Power belum diisi di Master Rate Umum (dihitung sebagian)' : 'Rate Man Power langsung Rp/Kg (Master Rate Umum)') : ''];
        }
        $rows[] = ['lab' => 'HPP', 'kg' => (float) $c['hpp'], 'bold' => true];
        $rows[] = ['lab' => 'Biaya Admin', 'rate' => (float) $c['admin'], 'sat' => 'Rp/Kg', 'kg' => (float) $c['admin']];
        $rows[] = ['lab' => 'Cost of Sales', 'kg' => (float) $c['cos'], 'bold' => true];
        $rows[] = ['lab' => 'Profit', 'rate' => (float) $c['profit_pct'], 'sat' => '% x Cost of Sales', 'kg' => (float) $c['profit']];
        $rows[] = ['lab' => 'Bottom Price', 'kg' => (float) $c['sales'], 'bold' => true];
        $rows[] = ['lab' => 'Negotiation Allowance', 'rate' => (float) $c['na_pct'], 'sat' => '% x Bottom Price', 'kg' => (float) $c['na']];
        $rows[] = ['lab' => 'Commission Fee', 'rate' => (float) $c['komisi'], 'sat' => 'Rp/Kg', 'kg' => (float) $c['komisi']];
        $rows[] = ['lab' => 'Pricelist', 'kg' => (float) $c['bottom'], 'bold' => true, 'note' => 'Nilai yang muncul pada quotation'];
        $prc = $c['ref_prc'] ? $this->db->get_where('pc_prc', ['id' => $c['ref_prc']])->row_array() : null;
        return ['m' => ['id' => $m['id'], 'nama' => $m['nama'], 'bentuk' => $m['bentuk'], 'maker' => $m['maker_t'], 'berat' => $m['berat'], 'tipe' => self::$TIPE[$m['tipe']]], 'c' => $c, 'rows' => $rows,
            'refs' => ['prc' => $prc ? ('Price Reference Costing ' . date('d-m-Y', strtotime($prc['tgl'])) . ' (' . number_format($prc['cp_usd'], 2) . ' USD)') : '-', 'rate' => $c['ref_rate_ver'] ? 'v' . $c['ref_rate_ver'] . ' - ' . self::$TIPE[$c['ref_tipe']] : '-']];
    }

    /** Material yang sudah punya costing (untuk Report dan Pricelist) */
    public function material_berhitung($lengkap_saja = false)
    {
        $w = $lengkap_saja ? " AND c.status = 'LENGKAP'" : '';
        return $this->db->query("SELECT c.id_material AS id, m.nama, b.nm_bentuk AS bentuk, c.status, c.bottom, c.bottom_sheet, c.berat
            FROM pc_costing c JOIN ms_inventory_category3 m ON m.id_category3 = c.id_material
            LEFT JOIN ms_bentuk b ON b.id_bentuk = m.id_bentuk WHERE m.deleted = '0' $w ORDER BY m.nama")->result_array();
    }
}
