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
                   b.name_suplier AS nm_supplier, 'mat' AS src, $ros_sel AS no_ros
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
            AND a.kode_trans NOT IN (
                SELECT no_po FROM tr_invoice_po
                WHERE tipe = 'Incoming' AND src = 'nm' AND no_po IS NOT NULL
            )
            $where_supp
            ORDER BY a.tanggal DESC
        ";
        return $this->db->query($sql)->result_array();
    }

    /**
     * Hitung nilai incoming material (tr_incoming) untuk satu id_incoming.
     * Coil: hargasatuan x width_recive. Sheet (id_bentuk=B2000002): qty_sheet x hargasatuan x total_weight.
     */
    public function calc_incoming_material_value($id_incoming)
    {
        $sql = "
            SELECT
                SUM(
                    CASE WHEN mic.id_bentuk = 'B2000002'
                        THEN b.qty_sheet * a.hargasatuan * mic.total_weight
                        ELSE a.hargasatuan * b.width_recive
                    END
                ) AS nilai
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
                   inv.created_date,
                   rp.no_request AS no_payment,
                   rp.sts_reject, rp.reject_reason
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
                   rp.app_checker, rp.sts_reject, rp.sts_reject_manage, rp.reject_reason,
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
    public function save_invoice_with_request($invoice, $req_pay)
    {
        $this->db->trans_begin();

        // 1. Insert invoice
        if (!$this->db->insert('tr_invoice_po', $invoice)) {
            $this->db->trans_rollback();
            return ['status' => false, 'pesan' => 'Gagal simpan invoice: ' . $this->db->error()['message']];
        }

        // 2. Insert request payment
        if (!$this->db->insert('request_payment', $req_pay)) {
            $this->db->trans_rollback();
            return ['status' => false, 'pesan' => 'Gagal simpan request payment: ' . $this->db->error()['message']];
        }
        $id_rp = $this->db->insert_id();

        // 3. Update invoice dengan id_request_payment dan set status waiting_checker
        $this->db->update('tr_invoice_po', [
            'id_request_payment' => $id_rp,
            'status'             => 'waiting_checker',
        ], ['id' => $invoice['id']]);

        // 4. Jika Incoming Material: tandai tr_incoming sudah di-invoice
        if (isset($invoice['tipe']) && $invoice['tipe'] === 'Incoming'
            && isset($invoice['src']) && $invoice['src'] === 'mat'
            && !empty($invoice['no_po'])) {
            // no_po di invoice Incoming Material = id_incoming
            $this->db->update('tr_incoming', [
                'rec_ap'             => 1,
                'no_invoice_rec_ap'  => $invoice['invoice_no'],
            ], ['id_incoming' => $invoice['no_po']]);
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
            $kurs_po = $this->get_po_kurs_incoming($invoice['no_po'], $invoice['src'] ?? 'nm')['kurs'];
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
            'pesan'      => 'Invoice berhasil disimpan dan Request Payment otomatis dibuat.'
                . ($nomor_jv ? ' Jurnal ' . $nomor_jv . ' tercatat.' : ''),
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
        if (!in_array($inv['status'], ['waiting_checker', 'draft'])) {
            return ['status' => false, 'pesan' => 'Invoice hanya bisa dihapus saat status Draft atau Waiting Checker.'];
        }

        $this->load->model('Purchase_order_payment/Jurnal_model');

        $this->db->trans_begin();

        // Hapus request payment
        if (!empty($inv['id_request_payment'])) {
            $this->db->delete('request_payment', ['id' => $inv['id_request_payment']]);
        }

        // Kembalikan flag incoming material
        if ($inv['tipe'] === 'Incoming' && $inv['src'] === 'mat' && !empty($inv['no_po'])) {
            $this->db->update('tr_incoming', ['rec_ap' => 0, 'no_invoice_rec_ap' => null], ['id_incoming' => $inv['no_po']]);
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
}
