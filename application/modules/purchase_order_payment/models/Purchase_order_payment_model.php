<?php
if (!defined('BASEPATH')) exit('No direct script access allowed');
// v2 - raw SQL queries - opcache bust
/**
 * Model untuk modul Purchase Order Payment (Receive Invoice terpadu).
 * Menangani PO Non Material (src=nm) dan PO Material (src=mat).
 */
class Purchase_order_payment_model extends CI_Model
{
    public function __construct()
    {
        parent::__construct();
    }

    // ─────────────────────────────────────────────
    // PEMBAYARAN PARSIAL (update mockup 15 Des 2026)
    // Satu invoice bisa dibayar lewat beberapa Request Payment (tipe po, no_doc = id invoice).
    // Nilai pengajuan / cicilan dalam mata uang invoice: request_payment.nilai_valas dan payment_approve.nilai_valas
    // (data lama: jumlah Rupiah / kurs invoice). Pengajuan yang ditolak tidak mengurangi sisa.
    // ─────────────────────────────────────────────

    /** Subquery saldo per invoice (alias tabel invoice: inv). */
    public static function sql_paid()
    {
        return "(SELECT COALESCE(SUM(COALESCE(p.nilai_valas, p.jumlah / NULLIF(inv.kurs, 0))), 0) FROM payment_approve p
                 WHERE p.tipe = 'po' AND p.no_doc = inv.id AND p.status = 2)";
    }

    public static function sql_pend()
    {
        return "((SELECT COALESCE(SUM(COALESCE(p.nilai_valas, p.jumlah / NULLIF(inv.kurs, 0))), 0) FROM payment_approve p
                  WHERE p.tipe = 'po' AND p.no_doc = inv.id AND p.status <> 2)
               + (SELECT COALESCE(SUM(COALESCE(r.nilai_valas, r.jumlah / NULLIF(inv.kurs, 0))), 0) FROM request_payment r
                  WHERE r.tipe = 'po' AND r.no_doc = inv.id AND r.status <> 2
                    AND COALESCE(r.sts_reject, '0') <> '1' AND COALESCE(r.sts_reject_manage, '0') <> '1'))";
    }

    /** Posisi hutang satu invoice: hutang, paid, pend (sedang diajukan), sisa, avail (boleh diajukan). */
    public function inv_bal($id)
    {
        $r = $this->db->query("SELECT inv.total_invoice, inv.curr, " . self::sql_paid() . " AS paid, " . self::sql_pend() . " AS pend
                               FROM tr_invoice_po inv WHERE inv.id = ?", [$id])->row_array();
        if (!$r) {
            return null;
        }
        $hutang = round((float) $r['total_invoice'], 2);
        $paid   = round((float) $r['paid'], 2);
        $pend   = round((float) $r['pend'], 2);
        $sisa   = max(0, round($hutang - $paid, 2));
        return ['hutang' => $hutang, 'paid' => $paid, 'pend' => $pend, 'sisa' => $sisa, 'avail' => max(0, round($sisa - $pend, 2))];
    }

    /** Pengajuan yang sedang berjalan (belum disetujui Management, tidak ditolak). */
    public function req_aktif($id)
    {
        return $this->db->query("SELECT * FROM request_payment WHERE tipe = 'po' AND no_doc = ? AND status <> 2
                                 AND COALESCE(sts_reject, '0') <> '1' AND COALESCE(sts_reject_manage, '0') <> '1'
                                 ORDER BY id DESC LIMIT 1", [$id])->row_array();
    }

    /** Riwayat pengajuan / cicilan satu invoice (termasuk yang ditolak beserta alasan dan penolak). */
    public function riwayat($id)
    {
        return $this->db->query("
            SELECT r.id, r.no_request, r.created_on, r.tanggal AS tgl_rencana, r.jumlah, r.nilai_valas, r.status, r.app_checker,
                   r.sts_reject, r.sts_reject_manage, r.reject_reason, r.reject_by, r.reject_date, r.created_by,
                   p.id AS id_approve, p.status AS pay_status, p.id_payment, p.tgl_bayar
            FROM request_payment r
            LEFT JOIN payment_approve p ON p.tipe = 'po' AND p.id_request = r.id
            WHERE r.tipe = 'po' AND r.no_doc = ?
            ORDER BY r.id", [$id])->result_array();
    }

    /** Label status satu baris riwayat. */
    public static function status_req($r)
    {
        if ((string) $r['sts_reject'] === '1') {
            return ['Ditolak Checker', 'danger'];
        }
        if ((string) $r['sts_reject_manage'] === '1') {
            return ['Ditolak Management', 'danger'];
        }
        if ((int) $r['status'] !== 2) {
            return $r['app_checker'] ? ['Waiting Management', 'primary'] : ['Waiting Checker', 'info'];
        }
        return (int) $r['pay_status'] === 2 ? ['Dibayar', 'success'] : ['Menunggu Pembayaran', 'warning'];
    }

    /**
     * Hitung ulang tr_invoice_po.status dari data pengajuan dan pembayaran:
     * waiting_checker / waiting_management / waiting_payment (pengajuan berjalan), paid (lunas),
     * rejected (pengajuan terakhir ditolak), partial (dibayar sebagian), open (belum diajukan).
     */
    public function refresh_status($id)
    {
        $b = $this->inv_bal($id);
        if (!$b) {
            return null;
        }
        $aktif = $this->req_aktif($id);
        $tunggu = $this->db->where(['tipe' => 'po', 'no_doc' => $id])->where('status <>', 2)->count_all_results('payment_approve');
        if ($aktif) {
            $st = $aktif['app_checker'] ? 'waiting_management' : 'waiting_checker';
        } elseif ($tunggu > 0) {
            $st = 'waiting_payment';
        } elseif ($b['sisa'] <= 0.005) {
            $st = 'paid';
        } else {
            $last = $this->db->query("SELECT sts_reject, sts_reject_manage FROM request_payment WHERE tipe = 'po' AND no_doc = ? ORDER BY id DESC LIMIT 1", [$id])->row_array();
            if ($last && ((string) $last['sts_reject'] === '1' || (string) $last['sts_reject_manage'] === '1')) {
                $st = 'rejected';
            } else {
                $st = $b['paid'] > 0 ? 'partial' : 'open';
            }
        }
        $this->db->update('tr_invoice_po', ['status' => $st], ['id' => $id]);
        return $st;
    }

    /**
     * Ajukan pembayaran (boleh sebagian). $nilai dalam mata uang invoice, maksimal sisa yang belum diajukan.
     * Hasil: [ok, pesan]
     */
    public function ajukan($inv, $nilai, $tgl_bayar, $keperluan, $user_id, $user_name, $nm_lengkap)
    {
        $b = $this->inv_bal($inv['id']);
        if ($b['pend'] > 0) {
            return [false, 'Masih ada pengajuan yang berjalan untuk invoice ini. Tunggu sampai dibayar atau ditolak.'];
        }
        $nilai = round((float) $nilai, 2);
        if ($nilai <= 0) {
            return [false, 'Nilai yang akan dibayar wajib lebih dari 0.'];
        }
        if ($nilai > $b['avail'] + 0.001) {
            return [false, 'Nilai yang akan dibayar tidak boleh melebihi sisa hutang ' . number_format($b['avail'], 2) . ' ' . $inv['curr'] . '.'];
        }
        $cur  = strtoupper($inv['curr'] ?: 'IDR');
        $kurs = $cur === 'IDR' ? 1 : (float) $inv['kurs'];
        $req = [
            'no_request'  => $this->generate_id_request_payment(),
            'no_doc'      => $inv['id'],
            'nama'        => $nm_lengkap ?: $user_name,
            'tgl_doc'     => date('Y-m-d'),
            'keperluan'   => mb_substr($keperluan, 0, 150),
            'tipe'        => 'po',
            'jumlah'      => round($nilai * $kurs),
            'nilai_valas' => $nilai,
            'status'      => 0,
            'tanggal'     => $tgl_bayar,
            'bank_id'     => $inv['bank'] ?? '',
            'accnumber'   => $inv['no_bank'] ?? '',
            'accname'     => $inv['nm_acc_bank'] ?? '',
            'currency'    => $cur,
            'bank_name'   => $inv['bank'] ?? '',
            'ids_inv'     => $inv['id'],
            'no_invoice'  => $inv['invoice_no'],
            'created_by'  => $user_name,
            'created_on'  => date('Y-m-d H:i:s'),
        ];
        $this->db->trans_begin();
        $this->db->insert('request_payment', $req);
        $id_rp = $this->db->insert_id();
        $this->db->update('tr_invoice_po', ['id_request_payment' => $id_rp], ['id' => $inv['id']]);
        $this->refresh_status($inv['id']);
        if ($this->db->trans_status() === false) {
            $this->db->trans_rollback();
            return [false, 'Gagal menyimpan pengajuan.'];
        }
        $this->db->trans_commit();
        return [true, 'Request Payment ' . $req['no_request'] . ' sebesar ' . number_format($nilai, 2) . ' ' . $cur . ' dikirim ke Checker.'];
    }

    /** Jumlah hari TOP dari tr_top_po (tipe_top 1-5: CBD, 2 Minggu, 30, 45, 60 Hari). */
    public function top_hari($tipe_top)
    {
        return [1 => 0, 2 => 14, 3 => 30, 4 => 45, 5 => 60][(int) $tipe_top] ?? 0;
    }

    // ─────────────────────────────────────────────
    // GENERATE ID
    // ─────────────────────────────────────────────

    /**
     * Generate ID invoice baru: IV-{Ym}-{urutan 5 digit}
     */
    public function generate_id_invoice()
    {
        $ym     = date('Ym');
        $prefix = 'IV-' . $ym . '-';
        $row    = $this->db
            ->select_max('id')
            ->like('id', $prefix, 'after')
            ->get('tr_invoice_po')
            ->row_array();

        $last   = !empty($row['id']) ? (int) substr($row['id'], strlen($prefix)) : 0;
        return $prefix . sprintf('%05d', $last + 1);
    }

    /**
     * Generate nomor request payment baru: RP-{Ym}-{urutan 5 digit}
     */
    public function generate_id_request_payment()
    {
        $ym     = date('Ym');
        $prefix = 'RP-' . $ym . '-';
        $sql    = "SELECT MAX(no_request) AS mx FROM request_payment WHERE no_request LIKE ?";
        $row    = $this->db->query($sql, [$prefix . '%'])->row_array();
        $last   = !empty($row['mx']) ? (int) substr($row['mx'], strlen($prefix)) : 0;
        return $prefix . sprintf('%05d', $last + 1);
    }

    // ─────────────────────────────────────────────
    // HELPER: DATA PO
    // ─────────────────────────────────────────────

    /**
     * Semua PO Non Material yang sudah approved (status=2, belum close).
     */
    public function get_po_nm_approved()
    {
        return $this->db->query("
            SELECT a.*, b.name_suplier AS nm_supplier
            FROM tr_purchase_order_non_material a
            LEFT JOIN master_supplier b ON b.id_suplier = a.id_suplier
            WHERE a.status = '2' AND (a.close_po IS NULL OR a.close_po != 'Y')
            ORDER BY a.tanggal DESC
        ")->result_array();
    }

    public function get_po_mat_approved()
    {
        return $this->db->query("
            SELECT a.*, b.name_suplier AS nm_supplier
            FROM tr_purchase_order a
            LEFT JOIN master_supplier b ON b.id_suplier = a.id_suplier
            WHERE a.status = '2'
            ORDER BY a.tanggal DESC
        ")->result_array();
    }

    // ─────────────────────────────────────────────
    // TAB DP — daftar termin DP yang belum di-invoice
    // ─────────────────────────────────────────────

    /**
     * Daftar termin DP dari tr_top_po untuk semua PO approved (status=2).
     * group_top = 76 (DP).
     * Sumber: PO Non Material (src='nm') + PO Material (src='mat').
     * Sudah di-invoice jika ada baris di tr_invoice_po dengan id_top = e.id dan tipe='DP'.
     */
    public function get_dp_list($id_supplier = '')
    {
        $where_supp = !empty($id_supplier) ? "AND a.id_suplier = " . $this->db->escape($id_supplier) : '';

        $sql = "
            SELECT
                'nm' AS src,
                a.no_po, a.no_surat, a.tanggal, a.hargatotal, a.total_ppn,
                a.matauang, a.nominal_kurs, a.tipe AS tipe_po,
                b.name_suplier AS nm_supplier, b.id_suplier,
                e.id AS id_top, e.progress AS persen_top, e.nilai AS nilai_top,
                e.keterangan AS ket_top,
                inv.id AS id_invoice, inv.status AS status_invoice,
                inv.invoice_no AS no_invoice_lama,
                rp.no_request AS no_payment
            FROM tr_purchase_order_non_material a
            LEFT JOIN master_supplier b ON b.id_suplier = a.id_suplier
            JOIN tr_top_po e ON e.no_po = a.no_po
            LEFT JOIN tr_invoice_po inv ON inv.id_top = e.id AND inv.tipe = 'DP'
            LEFT JOIN request_payment rp ON rp.id = inv.id_request_payment
            WHERE a.status = '2'
              AND (a.close_po IS NULL OR a.close_po != 'Y')
              AND e.group_top = 76
              $where_supp

            UNION ALL

            SELECT
                'mat' AS src,
                a.no_po, a.no_surat, a.tanggal, a.hargatotal, a.taxtotal AS total_ppn,
                a.matauang, a.nominal_kurs, NULL AS tipe_po,
                b.name_suplier AS nm_supplier, b.id_suplier,
                e.id AS id_top, e.progress AS persen_top, e.nilai AS nilai_top,
                e.keterangan AS ket_top,
                inv.id AS id_invoice, inv.status AS status_invoice,
                inv.invoice_no AS no_invoice_lama,
                rp.no_request AS no_payment
            FROM tr_purchase_order a
            LEFT JOIN master_supplier b ON b.id_suplier = a.id_suplier
            JOIN tr_top_po e ON e.no_po = a.no_po
            LEFT JOIN tr_invoice_po inv ON inv.id_top = e.id AND inv.tipe = 'DP'
            LEFT JOIN request_payment rp ON rp.id = inv.id_request_payment
            WHERE a.status = '2'
              AND e.group_top = 76
              $where_supp

            ORDER BY tanggal DESC
        ";
        return $this->db->query($sql)->result_array();
    }

    // ─────────────────────────────────────────────
    // TAB PROGRESS — daftar termin Progress belum di-invoice
    // ─────────────────────────────────────────────

    /**
     * group_top = 77 (Progress Non Material).
     */
    public function get_progress_list($id_supplier = '')
    {
        $where_supp = !empty($id_supplier) ? "AND a.id_suplier = " . $this->db->escape($id_supplier) : '';

        $sql = "
            SELECT
                a.no_po, a.no_surat, a.tanggal, a.hargatotal, a.total_ppn,
                a.matauang, a.nominal_kurs, a.tipe AS tipe_po,
                b.name_suplier AS nm_supplier, b.id_suplier,
                e.id AS id_top, e.progress AS persen_top, e.nilai AS nilai_top,
                e.keterangan AS ket_top,
                inv.id AS id_invoice, inv.status AS status_invoice,
                inv.invoice_no AS no_invoice_lama,
                rp.no_request AS no_payment
            FROM tr_purchase_order_non_material a
            LEFT JOIN master_supplier b ON b.id_suplier = a.id_suplier
            JOIN tr_top_po e ON e.no_po = a.no_po
            LEFT JOIN tr_invoice_po inv ON inv.id_top = e.id AND inv.tipe = 'Progress'
            LEFT JOIN request_payment rp ON rp.id = inv.id_request_payment
            WHERE a.status = '2'
              AND (a.close_po IS NULL OR a.close_po != 'Y')
              AND e.group_top = 77
              $where_supp
            ORDER BY a.tanggal DESC
        ";
        return $this->db->query($sql)->result_array();
    }

    // ─────────────────────────────────────────────
    // TAB INCOMING — penerimaan belum di-invoice
    // ─────────────────────────────────────────────

    /**
     * Incoming Material (tr_incoming) yang belum di-invoice (rec_ap = 0 atau null).
     */
    public function get_incoming_material_pending($id_supplier = '')
    {
        $where_supp = !empty($id_supplier)
            ? "AND a.id_suplier = " . $this->db->escape($id_supplier)
            : '';
        // ROS Import (Tahap 7): tandai incoming hasil Finalize ROS
        $ros_ok   = $this->db->field_exists('no_incoming', 'tr_ros');
        $ros_sel  = $ros_ok ? 'r.id' : 'NULL';
        $ros_join = $ros_ok ? "LEFT JOIN tr_ros r ON r.no_incoming = a.id_incoming AND r.status_incoming = 'closed'" : '';
        return $this->db->query("
            SELECT a.id_incoming, a.tanggal, a.sj_supplier, a.id_suplier,
                   b.name_suplier AS nm_supplier, 'mat' AS src, $ros_sel AS no_ros,
                   (SELECT GROUP_CONCAT(DISTINCT c.no_surat SEPARATOR ', ') FROM dt_incoming di
                      JOIN dt_trans_po dp ON dp.id_dt_po = di.id_dt_po
                      JOIN tr_purchase_order c ON c.no_po = dp.no_po
                     WHERE di.id_incoming = a.id_incoming) AS no_po_surat
,
                   (SELECT GROUP_CONCAT(DISTINCT c.no_surat SEPARATOR ', ') FROM dt_incoming di
                      JOIN dt_trans_po dp ON dp.id_dt_po = di.id_dt_po
                      JOIN tr_purchase_order c ON c.no_po = dp.no_po
                     WHERE di.id_incoming = a.id_incoming) AS no_po_surat
            FROM tr_incoming a
            LEFT JOIN master_supplier b ON b.id_suplier = a.id_suplier
            $ros_join
            WHERE (a.rec_ap = 0 OR a.rec_ap IS NULL)
            $where_supp
            ORDER BY a.tanggal DESC
        ")->result_array();
    }

    /**
     * Incoming Non Material (Incoming Departemen + Incoming Asset) yang belum di-invoice.
     * Sumber: warehouse_adjustment (kode TRS...) category 'incoming non rutin' / 'incoming asset'.
     * no_ipp berisi no_surat PO Non Material (mis. PO-008/MP/11/2026).
     */
    public function get_incoming_nm_pending($id_supplier = '')
    {
        $where_supp = !empty($id_supplier)
            ? "AND po.id_suplier = " . $this->db->escape($id_supplier)
            : '';

        $sql = "
            SELECT
                a.kode_trans AS id_incoming,
                a.tanggal,
                a.no_ipp AS sj_supplier,
                a.category,
                po.id_suplier,
                b.name_suplier AS nm_supplier,
                'nm' AS src
            FROM warehouse_adjustment a
            LEFT JOIN tr_purchase_order_non_material po ON po.no_surat = a.no_ipp
            LEFT JOIN master_supplier b ON b.id_suplier = po.id_suplier
            WHERE a.category IN ('incoming non rutin', 'incoming asset')
            AND NOT EXISTS (
                SELECT 1 FROM tr_invoice_po x
                WHERE x.tipe = 'Incoming' AND x.src = 'nm' AND x.no_po IS NOT NULL
                  AND FIND_IN_SET(a.kode_trans, REPLACE(x.no_po, ' ', ''))
            )
            $where_supp
            ORDER BY a.tanggal DESC
        ";
        return $this->db->query($sql)->result_array();
    }

    /**
     * Hitung nilai incoming material (tr_incoming) untuk satu id_incoming.
     * Coil dan Sheet: hargasatuan x width_recive (berat aktual yang diterima, sama dengan dasar jurnal Incoming).
     */
    public function calc_incoming_material_value($id_incoming)
    {
        $sql = "
            SELECT
                SUM(a.hargasatuan * b.width_recive) AS nilai
            FROM dt_trans_po a
            JOIN dt_incoming b
                ON b.id_dt_po = a.id_dt_po AND b.id_material = a.idmaterial
            LEFT JOIN ms_inventory_category3 mic
                ON mic.id_category3 = a.idmaterial
            WHERE b.id_incoming = ?
        ";
        $row = $this->db->query($sql, [$id_incoming])->row_array();
        return !empty($row['nilai']) ? (float) $row['nilai'] : 0;
    }

    /**
     * Ambil no_surat PO untuk satu id_incoming (Material).
     */
    /**
     * Mata uang dan kurs PO dari sebuah incoming.
     * Kurs PO = dasar nilai Unbilled Purchase pada jurnal JV008 (invoice USD).
     * $ref = id_incoming (src 'mat') atau kode_trans warehouse_adjustment (src 'nm').
     * @return array ['curr' => 'IDR'|'USD'|..., 'kurs' => float (0 bila tidak ada)]
     */
    public function get_po_kurs_incoming($ref, $src)
    {
        if ($src === 'mat') {
            $sql = "SELECT MAX(UPPER(c.matauang)) AS curr, MAX(c.nominal_kurs) AS kurs
                    FROM dt_incoming a
                    JOIN dt_trans_po b ON b.id_dt_po = a.id_dt_po
                    JOIN tr_purchase_order c ON c.no_po = b.no_po
                    WHERE a.id_incoming = ?";
        } else {
            $sql = "SELECT MAX(UPPER(p.matauang)) AS curr, MAX(p.nominal_kurs) AS kurs
                    FROM warehouse_adjustment w
                    JOIN tr_purchase_order_non_material p ON p.no_surat = w.no_ipp
                    WHERE w.kode_trans = ?";
        }
        $row = $this->db->query($sql, [$ref])->row_array();
        $kurs = (float) ($row['kurs'] ?? 0);
        // ROS Import (Tahap 7): Unbilled dicatat saat Close ROS dengan kurs PIB, jadi kurs PIB menjadi dasar JV008.
        if ($src === 'mat') {
            $ros = $this->ros_by_incoming($ref);
            if ($ros && (float) $ros['kurs_pib'] > 0) {
                $kurs = (float) $ros['kurs_pib'];
            }
        }
        return [
            'curr' => !empty($row['curr']) ? $row['curr'] : 'IDR',
            'kurs' => $kurs,
        ];
    }

    /**
     * ROS Import (Tahap 7): ROS asal sebuah incoming material hasil Finalize Incoming (tr_ros.no_incoming).
     * Invoice supplier luar negeri tanpa PPN (PPN impor dibayar lewat PIB). Null bila incoming bukan dari ROS.
     */
    public function ros_by_incoming($id_incoming)
    {
        if ((string) $id_incoming === '' || !$this->db->field_exists('no_incoming', 'tr_ros')) {
            return null;
        }
        return $this->db->select('id, no_po, kurs_pib, no_pengajuan_pib')
            ->get_where('tr_ros', ['no_incoming' => $id_incoming, 'status_incoming' => 'closed'])->row_array() ?: null;
    }

    /** True bila PO Material (no_surat) berjenis Import: invoice tanpa PPN (PPN impor dibayar lewat PIB). */
    public function po_import($no_surat)
    {
        return $this->db->where(['no_surat' => $no_surat, 'loi' => 'Import'])->count_all_results('tr_purchase_order') > 0;
    }

    /** True bila incoming material berasal dari PO Import (termasuk incoming yang tidak lewat ROS). */
    public function incoming_po_import($id_incoming)
    {
        $sql = "SELECT COUNT(*) AS n FROM dt_incoming a
                JOIN dt_trans_po b ON b.id_dt_po = a.id_dt_po
                JOIN tr_purchase_order c ON c.no_po = b.no_po
                WHERE a.id_incoming = ? AND c.loi = 'Import'";
        return (int) ($this->db->query($sql, [$id_incoming])->row_array()['n'] ?? 0) > 0;
    }

    public function get_no_po_by_incoming($id_incoming)
    {
        $sql = "
            SELECT GROUP_CONCAT(DISTINCT c.no_surat SEPARATOR ', ') AS no_surat
            FROM dt_incoming a
            JOIN dt_trans_po b ON b.id_dt_po = a.id_dt_po
            JOIN tr_purchase_order c ON c.no_po = b.no_po
            WHERE a.id_incoming = ?
        ";
        $row = $this->db->query($sql, [$id_incoming])->row_array();
        return $row['no_surat'] ?? '';
    }

    // ─────────────────────────────────────────────
    // TAB DAFTAR INVOICE
    // ─────────────────────────────────────────────

    public function get_invoice_list($tipe = '', $status = '', $start = 0, $length = 10, $search = '')
    {
        // Bangun WHERE clause secara manual agar tidak ada duplikasi alias di CI QB
        $wheres = ["inv.tipe IS NOT NULL"];
        $params = [];

        if (!empty($tipe)) {
            $wheres[] = "inv.tipe = ?";
            $params[] = $tipe;
        }
        if (!empty($status)) {
            $wheres[] = "inv.status = ?";
            $params[] = $status;
        }
        if (!empty($search)) {
            $s = '%' . $this->db->escape_like_str($search) . '%';
            $wheres[] = "(inv.id LIKE ? OR inv.invoice_no LIKE ? OR inv.nm_supplier LIKE ? OR inv.no_po LIKE ? OR inv.no_jurnal LIKE ?)";
            $params[] = $s; $params[] = $s; $params[] = $s; $params[] = $s; $params[] = $s;
        }

        $where_sql = implode(' AND ', $wheres);

        $base_sql = "
            SELECT inv.id, inv.no_po, inv.invoice_no, inv.invoice_date,
                   inv.tipe, inv.src, inv.status,
                   inv.total_invoice, inv.nilai_ppn, inv.dpp, inv.ppn_amount,
                   inv.id_top, inv.id_request_payment, inv.no_jurnal,
                   inv.nm_supplier, inv.id_supplier,
                   inv.created_date, inv.jatuh_tempo, inv.curr,
                   rp.no_request AS no_payment,
                   rp.sts_reject, rp.reject_reason,
                   " . self::sql_paid() . " AS paid, " . self::sql_pend() . " AS pend
            FROM tr_invoice_po inv
            LEFT JOIN request_payment rp ON rp.id = inv.id_request_payment
            WHERE $where_sql
        ";

        // Count
        $count_sql = "SELECT COUNT(*) AS cnt FROM tr_invoice_po inv
                      LEFT JOIN request_payment rp ON rp.id = inv.id_request_payment
                      WHERE $where_sql";
        $count_row = $this->db->query($count_sql, $params)->row_array();
        $total     = (int) ($count_row['cnt'] ?? 0);

        // Data dengan limit
        $data_sql = $base_sql . " ORDER BY inv.created_date DESC LIMIT ? OFFSET ?";
        $data_params = array_merge($params, [(int) $length, (int) $start]);
        $rows = $this->db->query($data_sql, $data_params)->result_array();

        return ['rows' => $rows, 'total' => $total];
    }

    /**
     * Ambil satu invoice berdasarkan ID.
     */
    public function get_invoice_by_id($id)
    {
        $sql = "
            SELECT inv.*, rp.no_request AS no_payment, rp.status AS rp_status,
                   rp.app_checker, rp.sts_reject, rp.sts_reject_manage, rp.reject_reason, rp.reject_by,
                   rp.tanggal AS rp_tgl_bayar
            FROM tr_invoice_po inv
            LEFT JOIN request_payment rp ON rp.id = inv.id_request_payment
            WHERE inv.id = ?
            LIMIT 1
        ";
        return $this->db->query($sql, [$id])->row_array();
    }

    /**
     * Baris jurnal Receive Invoice (acc_jurnal) milik satu invoice, beserta nama akun.
     * Dicari lewat tr_invoice_po.no_jurnal; bila kosong (invoice lama), lewat no_reff = id invoice.
     */
    public function get_jurnal_invoice($inv)
    {
        $sql = "
            SELECT j.nomor, j.tanggal, j.no_perkiraan, j.keterangan, j.debet, j.kredit, j.stspos,
                   j.nilai_valas_debet, j.nilai_valas_kredit, j.kurs_transaksi,
                   (SELECT c.nama FROM acc_master_coa c WHERE c.no_perkiraan = j.no_perkiraan LIMIT 1) AS nama_akun
            FROM acc_jurnal j
            WHERE j.tipe = 'JV' AND j.jenis_trans = 'RECEIVE' AND %s
            ORDER BY j.nomor, j.debet DESC, j.id
        ";
        if (!empty($inv['no_jurnal'])) {
            return $this->db->query(sprintf($sql, 'j.nomor = ?'), [$inv['no_jurnal']])->result_array();
        }
        return $this->db->query(sprintf($sql, 'j.no_reff = ?'), [substr($inv['id'], 0, 25)])->result_array();
    }

    // ─────────────────────────────────────────────
    // LEDGER PER PO
    // ─────────────────────────────────────────────

    /**
     * Posisi tagihan per PO: sudah di-invoice berapa dari total PO.
     * $no_surat = no_surat PO (bukan no_po internal).
     */
    public function get_po_ledger($no_surat, $src = 'nm')
    {
        $sql = "
            SELECT
                SUM(CASE WHEN tipe = 'DP'       THEN total_invoice ELSE 0 END) AS dp,
                SUM(CASE WHEN tipe = 'Progress' THEN total_invoice ELSE 0 END) AS progress_val,
                SUM(CASE WHEN tipe = 'Incoming' THEN total_invoice ELSE 0 END) AS incoming,
                SUM(total_invoice) AS total_inv
            FROM tr_invoice_po
            WHERE no_po = ? AND src = ?
        ";
        return $this->db->query($sql, [$no_surat, $src])->row_array();
    }

    // ─────────────────────────────────────────────
    // SAVE INVOICE + REQUEST PAYMENT (dalam satu transaksi)
    // ─────────────────────────────────────────────

    /**
     * Simpan invoice baru + buat request payment otomatis.
     *
     * @param array $invoice   Data invoice (semua field tr_invoice_po)
     * @param array $req_pay   Data request payment
     * @return array ['status'=>bool, 'id_invoice'=>string, 'id_rp'=>int, 'pesan'=>string]
     */
    public function save_invoice_with_request($invoice, $req_pay = null)
    {
        $this->db->trans_begin();

        // 1. Insert invoice
        if (!$this->db->insert('tr_invoice_po', $invoice)) {
            $this->db->trans_rollback();
            return ['status' => false, 'pesan' => 'Gagal simpan invoice: ' . $this->db->error()['message']];
        }

        // 2-3. Update 15 Des 2026: Request Payment tidak dibuat otomatis lagi. Hutang diakui saat Save;
        // Finance mengajukan pembayaran (boleh sebagian) lewat tombol Ajukan. $req_pay hanya untuk pemanggil lama.
        $id_rp = null;
        if (!empty($req_pay)) {
            if (!$this->db->insert('request_payment', $req_pay)) {
                $this->db->trans_rollback();
                return ['status' => false, 'pesan' => 'Gagal simpan request payment: ' . $this->db->error()['message']];
            }
            $id_rp = $this->db->insert_id();
            $this->db->update('tr_invoice_po', ['id_request_payment' => $id_rp, 'status' => 'waiting_checker'], ['id' => $invoice['id']]);
        } else {
            $this->db->update('tr_invoice_po', ['status' => 'open'], ['id' => $invoice['id']]);
        }

        // 4. Jika Incoming Material: tandai tr_incoming sudah di-invoice
        if (isset($invoice['tipe']) && $invoice['tipe'] === 'Incoming'
            && isset($invoice['src']) && $invoice['src'] === 'mat'
            && !empty($invoice['no_po'])) {
            // no_po di invoice Incoming Material = id_incoming (boleh banyak, dipisah koma)
            foreach (self::inc_ids($invoice['no_po']) as $id_inc) {
                $this->db->update('tr_incoming', [
                    'rec_ap'             => 1,
                    'no_invoice_rec_ap'  => $invoice['invoice_no'],
                ], ['id_incoming' => $id_inc]);
            }
        }

        // 5. Receive Invoice DP: jurnal otomatis JV009 (acc_javh/acc_jurnal MyISAM, ditulis terakhir)
        $nomor_jv = null;
        if (isset($invoice['tipe']) && $invoice['tipe'] === 'DP') {
            $this->load->model('Purchase_order_payment/Jurnal_model');
            $jv = $this->Jurnal_model->proses_jv_receive_dp($invoice, $this->auth->user_name());
            if (!$jv['ok']) {
                $this->db->trans_rollback();
                return ['status' => false, 'pesan' => $jv['message']];
            }
            $nomor_jv = $jv['nomor'];
            // Simpan nomor jurnal di invoice (kolom dari migrasi 003_invoice_po_no_jurnal.sql)
            $this->db->update('tr_invoice_po', ['no_jurnal' => $nomor_jv], ['id' => $invoice['id']]);
        }

        // 6. Receive Invoice Incoming: jurnal otomatis JV011 (IDR) / JV008 (USD)
        if (isset($invoice['tipe']) && $invoice['tipe'] === 'Incoming') {
            $this->load->model('Purchase_order_payment/Jurnal_model');
            $ids_inc = self::inc_ids($invoice['no_po']);
            $kurs_po = $this->get_po_kurs_incoming($ids_inc ? $ids_inc[0] : $invoice['no_po'], $invoice['src'] ?? 'nm')['kurs'];
            $jv = $this->Jurnal_model->proses_jv_receive_incoming($invoice, $this->auth->user_name(), $kurs_po);
            if (!$jv['ok']) {
                $this->db->trans_rollback();
                return ['status' => false, 'pesan' => $jv['message']];
            }
            $nomor_jv = $jv['nomor'];
            $this->db->update('tr_invoice_po', ['no_jurnal' => $nomor_jv], ['id' => $invoice['id']]);
        }

        if ($this->db->trans_status() === false) {
            $this->db->trans_rollback();
            if ($nomor_jv) {
                $this->Jurnal_model->hapus_jv_receive($invoice['id']);
            }
            return ['status' => false, 'pesan' => 'Transaksi gagal, silakan coba lagi.'];
        }

        $this->db->trans_commit();
        return [
            'status'     => true,
            'nomor_jurnal' => $nomor_jv,
            'id_invoice' => $invoice['id'],
            'id_rp'      => $id_rp,
            'pesan'      => 'Invoice berhasil disimpan, hutang diakui.' . ($nomor_jv ? ' Jurnal ' . $nomor_jv . ' tercatat.' : '')
                . ($id_rp ? '' : ' Ajukan pembayaran (boleh sebagian) lewat tombol Ajukan.'),
        ];
    }

    /**
     * Update invoice (hanya field yang boleh diubah saat Waiting Checker atau setelah Rejected).
     */
    public function update_invoice($id, $data_update, $rp_update = [])
    {
        $this->db->trans_begin();

        $this->db->update('tr_invoice_po', $data_update, ['id' => $id]);

        if (!empty($rp_update)) {
            $inv = $this->db->get_where('tr_invoice_po', ['id' => $id])->row_array();
            if (!empty($inv['id_request_payment'])) {
                $this->db->update('request_payment', $rp_update, ['id' => $inv['id_request_payment']]);
            }
        }

        if ($this->db->trans_status() === false) {
            $this->db->trans_rollback();
            return false;
        }
        $this->db->trans_commit();
        return true;
    }

    /**
     * Hapus invoice + tarik request payment (hanya saat waiting_checker).
     * Jika Incoming Material: kembalikan flag rec_ap.
     */
    public function delete_invoice($id)
    {
        $inv = $this->db->get_where('tr_invoice_po', ['id' => $id])->row_array();
        if (empty($inv)) {
            return ['status' => false, 'pesan' => 'Invoice tidak ditemukan.'];
        }
        if (!in_array($inv['status'], ['waiting_checker', 'draft', 'open'])) {
            return ['status' => false, 'pesan' => 'Invoice hanya bisa dihapus saat belum diajukan atau pengajuan masih Waiting Checker.'];
        }
        $lewat = $this->db->query("SELECT COUNT(*) n FROM request_payment WHERE tipe = 'po' AND no_doc = ? AND (status = 2 OR app_checker IS NOT NULL AND app_checker <> '')", [$id])->row()->n;
        if ($lewat > 0) {
            return ['status' => false, 'pesan' => 'Invoice sudah punya pengajuan yang disetujui / dibayar, tidak dapat dihapus.'];
        }

        $this->load->model('Purchase_order_payment/Jurnal_model');

        $this->db->trans_begin();

        // Hapus pengajuan yang masih Waiting Checker (dan riwayat yang ditolak)
        $this->db->delete('request_payment', ['tipe' => 'po', 'no_doc' => $id]);

        // Kembalikan flag incoming material
        if ($inv['tipe'] === 'Incoming' && $inv['src'] === 'mat' && !empty($inv['no_po'])) {
            foreach (self::inc_ids($inv['no_po']) as $id_inc) {
                $this->db->update('tr_incoming', ['rec_ap' => 0, 'no_invoice_rec_ap' => null], ['id_incoming' => $id_inc]);
            }
        }

        $this->db->delete('tr_invoice_po', ['id' => $id]);

        if ($this->db->trans_status() === false) {
            $this->db->trans_rollback();
            return ['status' => false, 'pesan' => 'Gagal menghapus invoice.'];
        }
        $this->db->trans_commit();

        // Jurnal MyISAM tidak ikut transaksi: dihapus setelah commit
        if (in_array($inv['tipe'], ['DP', 'Incoming'], true)) {
            $this->Jurnal_model->hapus_jv_receive($id);
        }
        return ['status' => true, 'pesan' => 'Invoice berhasil dihapus.'];
    }

    // ─────────────────────────────────────────────
    // HELPER LAMA (backward compat)
    // ─────────────────────────────────────────────

    public function generate_id_jurnal($nomor)
    {
        $srcMtr    = "SELECT MAX(id) as maxP FROM tr_jurnal WHERE no_jurnal LIKE '%"
            . int_to_roman(date('m')) . "-" . date('-y') . "%'";
        $angkaUrut = $this->db->query($srcMtr)->row_array();
        $urutan    = (int) substr($angkaUrut['maxP'], 0, 5) + $nomor;
        return sprintf('%05d', $urutan) . '-AJV-' . int_to_roman(date('m')) . '-' . date('y');
    }

    // ─────────────────────────────────────────────
    // RECEIVE INVOICE INCOMING: banyak Incoming dalam satu invoice (penerapan mockup 20 Des 2026)
    // tr_invoice_po.no_po = daftar kode Incoming dipisah ", " (kebiasaan lama, dibaca juga oleh Request Payment).
    // ─────────────────────────────────────────────

    /** Status DP satu PO (no_surat): ada term DP, persen DP, dan apakah semua invoice DP sudah lunas (status paid). */
    public function dp_info($no_surat, $src)
    {
        $res = ['ada_dp' => false, 'persen' => 0.0, 'lunas' => true, 'belum' => []];
        $tbl = $src === 'mat' ? 'tr_purchase_order' : 'tr_purchase_order_non_material';
        $po  = $this->db->get_where($tbl, ['no_surat' => $no_surat])->row_array();
        if (!$po) {
            return $res;
        }
        $tops = $this->db->order_by('id', 'asc')->get_where('tr_top_po', ['no_po' => $po['no_po'], 'group_top' => '76'])->result_array();
        foreach ($tops as $i => $top) {
            $res['ada_dp']  = true;
            $res['persen'] += (float) $top['progress'];
            $inv = $this->db->select('id')->get_where('tr_invoice_po', ['id_top' => $top['id'], 'tipe' => 'DP', 'status' => 'paid'])->row_array();
            if (!$inv) {
                $res['lunas'] = false;
                $res['belum'][] = 'DP ' . ($i + 1) . ' (' . number_format((float) $top['progress'], 2) . '%)';
            }
        }
        return $res;
    }

    /**
     * Hitung satu Incoming untuk invoice: nilai, potongan DP proporsional, nilai bersih, DPP, PPn, nilai invoice.
     * Aturan sama dengan form lama: PPn = 12% x DPP (DPP = nilai x 11/12); PO Import tanpa PPn.
     * @return array|null null bila Incoming tidak ditemukan
     */
    public function inc_hitung($id, $src)
    {
        if ($src === 'mat') {
            $inc = $this->db->get_where('tr_incoming', ['id_incoming' => $id])->row_array();
            if (!$inc) {
                return null;
            }
            $nilai  = (float) $this->calc_incoming_material_value($id);
            $surat  = $this->get_no_po_by_incoming($id);
            $pos    = array_values(array_filter(array_map('trim', explode(',', (string) $surat))));
            $id_sup = (string) $inc['id_suplier'];
            $tgl    = $inc['tanggal'];
            $sj     = (string) ($inc['sj_supplier'] ?? '');
            $ros    = $this->ros_by_incoming($id);
            $imp    = $ros || $this->incoming_po_import($id);
        } else {
            $inc = $this->db->where('kode_trans', $id)->where_in('category', ['incoming non rutin', 'incoming asset'])
                ->get('warehouse_adjustment')->row_array();
            if (!$inc) {
                return null;
            }
            $po     = $this->db->get_where('tr_purchase_order_non_material', ['no_surat' => $inc['no_ipp']])->row_array();
            $nilai  = (float) ($this->db->query(
                "SELECT COALESCE(SUM(b.hargasatuan * COALESCE(a.check_qty_oke, a.qty_oke, 0)),0) AS nilai
                 FROM warehouse_adjustment_detail a LEFT JOIN dt_trans_po_non_material b ON b.id = a.id_po_detail
                 WHERE a.kode_trans = ?", [$id])->row_array()['nilai'] ?? 0);
            $pos    = $po ? [$po['no_surat']] : [];
            $id_sup = (string) ($po['id_suplier'] ?? '');
            $tgl    = $inc['tanggal'];
            $sj     = (string) ($inc['no_ipp'] ?? '');
            $imp    = false;
        }

        // DP: persen dari term DP PO; "lunas" bila semua invoice DP berstatus paid
        $ada_dp = false;
        $persen = 0.0;
        $lunas  = true;
        $belum  = [];
        foreach ($pos as $p) {
            $d = $this->dp_info($p, $src);
            if ($d['ada_dp']) {
                $ada_dp = true;
                $persen = max($persen, $d['persen']);
                if (!$d['lunas']) {
                    $lunas = false;
                    $belum[] = $p . ': ' . implode(', ', $d['belum']);
                }
            }
        }
        $pot  = round($nilai * $persen / 100, 2);
        $net  = round($nilai - $pot, 2);
        $dpp  = $imp ? $net : round($net * 11 / 12, 2);
        $ppn  = $imp ? 0.0 : round($dpp * 0.12, 2);
        $inv  = round($net + $ppn, 2);
        $k    = $this->get_po_kurs_incoming($id, $src);
        $sup  = $this->db->select('name_suplier')->get_where('master_supplier', ['id_suplier' => $id_sup])->row_array();

        return [
            'id' => $id, 'src' => $src, 'tgl' => $tgl, 'sj' => $sj, 'po' => implode(', ', $pos), 'po_key' => $pos ? $pos[0] : '',
            'id_supplier' => $id_sup, 'nm_supplier' => $sup['name_suplier'] ?? '', 'imp' => (bool) $imp, 'ros' => $src === 'mat' && !empty($ros) ? $ros['id'] : '',
            'ada_dp' => $ada_dp, 'persen_dp' => $persen, 'dp_lunas' => $lunas, 'dp_belum' => implode('; ', $belum),
            'nilai' => $nilai, 'pot_dp' => $pot, 'net' => $net, 'dpp' => $dpp, 'ppn' => $ppn, 'inv' => $inv,
            'cur' => strtoupper($k['curr'] ?: 'IDR'), 'kurs_po' => (float) $k['kurs'],
        ];
    }

    /** Kode Incoming di dalam kolom no_po sebuah invoice. */
    public static function inc_ids($no_po)
    {
        return array_values(array_filter(array_map('trim', explode(',', (string) $no_po)), 'strlen'));
    }
}
