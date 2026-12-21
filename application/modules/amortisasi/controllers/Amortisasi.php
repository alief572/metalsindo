<?php if (!defined('BASEPATH')) exit('No direct script access allowed');

/*
 * Amortisasi (biaya dibayar dimuka), port dari harapan.
 * Jurnal langsung ke acc_javh + acc_jurnal (tidak memakai DBACC).
 * Nomor JV: Jurnal_model->get_Nomor_Jurnal_Sales() = acc_nomor('JV') (application/helpers/acc_nomor_helper.php),
 * format <kdcab>JV<yy><5 digit>, mis. 101-AJV2600001.
 * acc_javh MyISAM tidak ikut transaksi: jurnal ditulis dulu, bila update tabel amortisasi gagal jurnal dihapus lagi.
 */
class Amortisasi extends Admin_Controller
{
    protected $viewPermission   = 'Amortisasi.View';
    protected $addPermission    = 'Amortisasi.Add';
    protected $managePermission = 'Amortisasi.Manage';
    protected $deletePermission = 'Amortisasi.Delete';

    const KDCAB = '101';

    public function __construct()
    {
        parent::__construct();

        $this->load->model(array(
            'amortisasi/Amortisasi_model',
            'jurnal_nomor/Jurnal_model'
        ));

        date_default_timezone_set('Asia/Bangkok');
        $this->template->page_icon('fa fa-file-text-o');
    }

    // -----------------------------------------------------------------------
    // INDEX – Dashboard + daftar master amortisasi
    // -----------------------------------------------------------------------
    public function index()
    {
        $this->auth->restrict($this->viewPermission);
        $this->template->title('Amortisasi');

        $summary = $this->Amortisasi_model->getDashboardSummary(self::KDCAB);

        $dataArr = array(
            'summary' => $summary
        );

        $this->template->render('index', $dataArr);
    }

    // -----------------------------------------------------------------------
    // DATA SIDE – DataTables server-side daftar master
    // -----------------------------------------------------------------------
    public function data_side()
    {
        $this->auth->restrict($this->viewPermission);
        $this->Amortisasi_model->getDataJSON();
    }

    // -----------------------------------------------------------------------
    // FORM TAMBAH – tampilkan modal form (dipanggil via AJAX load)
    // -----------------------------------------------------------------------
    public function form_tambah()
    {
        $this->auth->restrict($this->addPermission);

        $dataArr = array(
            'kode_baru' => $this->Amortisasi_model->generateKode(),
            'item'      => null
        );

        $this->template->render('form_item', $dataArr);
    }

    // -----------------------------------------------------------------------
    // FORM EDIT – tampilkan modal form edit (dipanggil via AJAX load)
    // -----------------------------------------------------------------------
    public function form_edit($id = 0)
    {
        $this->auth->restrict($this->managePermission);

        $item = $this->Amortisasi_model->getById($id);
        if (empty($item)) {
            echo '<div class="alert alert-danger">Data tidak ditemukan.</div>';
            return;
        }

        $dataArr = array(
            'kode_baru' => $item['kode'],
            'item'      => $item
        );

        $this->template->render('form_item', $dataArr);
    }

    // -----------------------------------------------------------------------
    // SIMPAN – proses simpan (tambah/edit) + auto-generate schedule
    // -----------------------------------------------------------------------
    public function simpan()
    {
        $id = (int)$this->input->post('id');
        $this->auth->restrict($id > 0 ? $this->managePermission : $this->addPermission);

        $user  = $this->auth->user_id();
        $kdcab = self::KDCAB;

        $nama_item     = trim((string)$this->input->post('nama_item'));
        $total_debit   = (float)str_replace(',', '', (string)$this->input->post('total_debit'));
        $tgl_mulai     = $this->input->post('tgl_mulai');
        $tgl_selesai   = $this->input->post('tgl_selesai');
        $coa_kredit    = trim((string)$this->input->post('coa_kredit'));
        $nm_coa_kredit = trim((string)$this->input->post('nm_coa_kredit'));
        $coa_debit     = trim((string)$this->input->post('coa_debit'));
        $nm_coa_debit  = trim((string)$this->input->post('nm_coa_debit'));
        $keterangan    = trim((string)$this->input->post('keterangan'));

        // Normalisasi format tanggal – terima yyyy-mm-dd, dd/mm/yyyy, mm/dd/yyyy
        $tgl_mulai   = $this->_parse_date($tgl_mulai);
        $tgl_selesai = $this->_parse_date($tgl_selesai);

        // Validasi dasar
        if (
            empty($nama_item) || $total_debit <= 0 || empty($tgl_mulai) || empty($tgl_selesai)
            || empty($coa_kredit) || empty($coa_debit)
        ) {
            echo json_encode(array('status' => 0, 'pesan' => 'Semua field wajib diisi dengan benar.'));
            return;
        }

        if ($tgl_selesai <= $tgl_mulai) {
            echo json_encode(array('status' => 0, 'pesan' => 'Tanggal selesai harus lebih besar dari tanggal mulai.'));
            return;
        }

        if ($id > 0) {
            // ---- EDIT ----
            $item = $this->Amortisasi_model->getById($id);
            if (empty($item) || $item['status'] != 'active') {
                echo json_encode(array('status' => 0, 'pesan' => 'Data tidak ditemukan atau sudah tidak aktif.'));
                return;
            }

            // Cek apakah sudah ada yang dijurnal – jika ya, tidak boleh ubah nilai/tanggal
            $sudah_jurnal = $this->db->get_where(
                'amortisasi_schedule',
                array('amortisasi_id' => $id, 'flag' => 'Y')
            )->num_rows();

            $data_update = array(
                'nama_item'    => $nama_item,
                'keterangan'   => $keterangan,
                'updated_by'   => $user,
                'updated_on'   => date('Y-m-d H:i:s')
            );

            if ($sudah_jurnal == 0) {
                // Belum ada yang dijurnal, boleh ubah semua
                $data_update['total_debit']   = $total_debit;
                $data_update['tgl_mulai']     = $tgl_mulai;
                $data_update['tgl_selesai']   = $tgl_selesai;
                $data_update['coa_kredit']    = $coa_kredit;
                $data_update['nm_coa_kredit'] = $nm_coa_kredit;
                $data_update['coa_debit']     = $coa_debit;
                $data_update['nm_coa_debit']  = $nm_coa_debit;
            }

            $this->Amortisasi_model->updateItem($id, $data_update);

            // Regenerate schedule jika belum ada yang dijurnal
            if ($sudah_jurnal == 0) {
                $this->Amortisasi_model->generateSchedule(
                    $id,
                    $nama_item,
                    $total_debit,
                    $tgl_mulai,
                    $tgl_selesai
                );
            }

            echo json_encode(array('status' => 1, 'pesan' => 'Data amortisasi berhasil diperbarui.'));
        } else {
            // ---- TAMBAH BARU ----
            $kode = $this->Amortisasi_model->generateKode();

            $data_insert = array(
                'kode'          => $kode,
                'nama_item'     => $nama_item,
                'total_debit'   => $total_debit,
                'tgl_mulai'     => $tgl_mulai,
                'tgl_selesai'   => $tgl_selesai,
                'coa_kredit'    => $coa_kredit,
                'nm_coa_kredit' => $nm_coa_kredit,
                'coa_debit'     => $coa_debit,
                'nm_coa_debit'  => $nm_coa_debit,
                'kdcab'         => $kdcab,
                'status'        => 'active',
                'keterangan'    => $keterangan,
                'created_by'    => $user,
                'created_on'    => date('Y-m-d H:i:s')
            );

            $new_id = $this->Amortisasi_model->simpan($data_insert);

            // Auto-generate jadwal bulanan
            $total_bln = $this->Amortisasi_model->generateSchedule(
                $new_id,
                $nama_item,
                $total_debit,
                $tgl_mulai,
                $tgl_selesai
            );

            echo json_encode(array(
                'status' => 1,
                'pesan'  => "Amortisasi <b>" . html_escape($kode) . "</b> berhasil disimpan. Jadwal {$total_bln} bulan telah di-generate."
            ));
        }
    }

    // -----------------------------------------------------------------------
    // DETAIL SCHEDULE – jadwal bulanan per item (DataTables)
    // -----------------------------------------------------------------------
    public function detail_schedule($id = 0)
    {
        $this->auth->restrict($this->viewPermission);
        $this->Amortisasi_model->getScheduleJSON((int)$id);
    }

    // -----------------------------------------------------------------------
    // VIEW DETAIL – halaman jadwal per item
    // -----------------------------------------------------------------------
    public function detail($id = 0)
    {
        $this->auth->restrict($this->viewPermission);

        $item = $this->Amortisasi_model->getById($id);
        if (empty($item)) {
            show_404();
        }

        $schedule = $this->Amortisasi_model->getScheduleByItem($id);

        $dataArr = array(
            'item'       => $item,
            'schedule'   => $schedule,
            'bulan_nama' => $this->Amortisasi_model->getBulanNama()
        );

        $this->template->title('Detail Amortisasi - ' . $item['nama_item']);
        $this->template->render('detail', $dataArr);
    }

    // -----------------------------------------------------------------------
    // POSTING JURNAL MANUAL – posting semua item aktif untuk bulan tertentu
    // -----------------------------------------------------------------------
    public function posting_jurnal()
    {
        $this->auth->restrict($this->managePermission);

        $periode = $this->_periode($this->input->post('bulan'), $this->input->post('tahun'));
        if (!$periode) {
            echo json_encode(array('status' => 0, 'pesan' => 'Periode tidak valid.'));
            return;
        }

        $result = $this->_proses_jurnal($periode[0], $periode[1], $this->auth->user_id(), self::KDCAB);
        echo json_encode($result);
    }

    // -----------------------------------------------------------------------
    // PROSES JURNAL OTOMATIS – posting periode berjalan.
    // Controller ini Admin_Controller (wajib login), jadi butuh sesi user dengan Amortisasi.Manage.
    // -----------------------------------------------------------------------
    public function proses_otomatis()
    {
        $this->auth->restrict($this->managePermission);
        $result = $this->_proses_jurnal(date('m'), date('Y'), 'System-Auto', self::KDCAB);
        echo json_encode($result);
    }

    // -----------------------------------------------------------------------
    // BATAL JURNAL – hapus jurnal amortisasi bulan tertentu
    // Nomor diambil dari amortisasi_schedule periode itu (jurnal terminate tidak ikut terhapus).
    // -----------------------------------------------------------------------
    public function batal_jurnal()
    {
        $this->auth->restrict($this->managePermission);

        $periode = $this->_periode($this->input->post('bulan'), $this->input->post('tahun'));
        if (!$periode) {
            echo json_encode(array('status' => 0, 'pesan' => 'Periode tidak valid.'));
            return;
        }
        list($bulan, $tahun) = $periode;
        $user  = $this->auth->user_id();
        $kdcab = self::KDCAB;

        $ArrNomor = $this->db->query(
            "SELECT DISTINCT nomor_jurnal AS nomor FROM amortisasi_schedule
             WHERE bulan = ? AND tahun = ? AND flag = 'Y' AND nomor_jurnal IS NOT NULL AND nomor_jurnal <> ''",
            array($bulan, $tahun)
        )->result_array();

        if (empty($ArrNomor)) {
            echo json_encode(array('status' => 0, 'pesan' => 'Tidak ada jurnal amortisasi untuk periode ini.'));
            return;
        }

        $listNomor = array_column($ArrNomor, 'nomor');

        // Jurnal yang sudah diposting ke buku besar tidak boleh dihapus
        $posted = $this->db->where('tipe', 'JV')->where('jenis_trans', 'amortisasi')
            ->where_in('nomor', $listNomor)->where('stspos', '1')
            ->count_all_results('acc_jurnal');
        if ($posted > 0) {
            echo json_encode(array('status' => 0, 'pesan' => 'Jurnal amortisasi periode ini sudah diposting ke buku besar, tidak bisa dibatalkan.'));
            return;
        }

        // Item yang dibatalkan (diambil sebelum flag di-reset)
        $items_batal = $this->db->query(
            "SELECT DISTINCT amortisasi_id FROM amortisasi_schedule
             WHERE bulan = ? AND tahun = ? AND flag = 'Y'",
            array($bulan, $tahun)
        )->result_array();

        $this->db->trans_start();

        // Reset flag schedule
        $this->db->where('bulan', $bulan)->where('tahun', $tahun)->where_in('nomor_jurnal', $listNomor)
            ->update('amortisasi_schedule', array('flag' => 'N', 'nomor_jurnal' => null));

        // Item yang sempat ditandai completed kembali aktif
        $this->db->query(
            "UPDATE amortisasi a SET a.status = 'active', a.updated_by = ?, a.updated_on = NOW()
             WHERE a.status = 'completed'
               AND EXISTS (SELECT 1 FROM amortisasi_schedule s WHERE s.amortisasi_id = a.id AND s.flag = 'N')",
            array((string)$user)
        );

        foreach ($items_batal as $itm) {
            $this->db->insert('amortisasi_log', array(
                'amortisasi_id' => $itm['amortisasi_id'],
                'tanggal'       => date('Y-m-d H:i:s'),
                'bulan'         => $bulan,
                'tahun'         => $tahun,
                'ket'           => 'BATAL',
                'jurnal_by'     => $user,
                'kdcab'         => $kdcab
            ));
        }

        $this->db->trans_complete();

        if ($this->db->trans_status() === FALSE) {
            echo json_encode(array('status' => 0, 'pesan' => 'Gagal membatalkan jurnal amortisasi.'));
            return;
        }

        // Hapus jurnal (acc_jurnal + acc_javh) setelah data amortisasi berhasil di-reset
        $this->Amortisasi_model->hapusJurnal($listNomor);

        echo json_encode(array('status' => 1, 'pesan' => 'Jurnal amortisasi periode ' . $bulan . '/' . $tahun . ' berhasil dibatalkan.'));
    }

    // -----------------------------------------------------------------------
    // TERMINATE – hentikan amortisasi di tengah jalan
    // Sisa saldo langsung di-expense (jurnal sekaligus)
    // -----------------------------------------------------------------------
    public function terminate()
    {
        $this->auth->restrict($this->managePermission);

        $id    = (int)$this->input->post('id');
        $user  = $this->auth->user_id();
        $kdcab = self::KDCAB;

        $item = $this->Amortisasi_model->getById($id);
        if (empty($item) || $item['status'] != 'active') {
            echo json_encode(array('status' => 0, 'pesan' => 'Data tidak ditemukan atau sudah tidak aktif.'));
            return;
        }

        // Hitung sisa saldo (schedule yang belum dijurnal)
        $sisa = $this->db->query(
            "SELECT COALESCE(SUM(nilai_amort), 0) AS sisa
             FROM amortisasi_schedule
             WHERE amortisasi_id = ? AND flag = 'N'",
            array($id)
        )->row_array();

        $sisa_nilai = (int)round((float)$sisa['sisa']);

        $tgl_jurnal = date('Y-m-d');
        $bulan      = date('m');
        $tahun      = date('Y');
        $nomor_jm   = '';

        if ($sisa_nilai > 0) {
            // Buat jurnal untuk sisa saldo
            $nomor_jm = $this->Jurnal_model->get_Nomor_Jurnal_Sales($kdcab, $tgl_jurnal);
            if (empty($nomor_jm)) {
                echo json_encode(array('status' => 0, 'pesan' => 'Gagal membuat nomor jurnal.'));
                return;
            }

            $ket = mb_substr('TERMINATE AMORTISASI - ' . strtoupper($item['nama_item']), 0, 350);

            $ArrJurnal = array(
                // Debit: Akun Biaya
                $this->_baris_jurnal($nomor_jm, $tgl_jurnal, $item['coa_debit'], $ket, $item['kode'], $sisa_nilai, 0),
                // Kredit: Akun Neraca
                $this->_baris_jurnal($nomor_jm, $tgl_jurnal, $item['coa_kredit'], $ket, $item['kode'], 0, $sisa_nilai)
            );

            $Javh = $this->_header_jurnal($nomor_jm, $tgl_jurnal, $sisa_nilai, $kdcab, $ket, (int)$bulan, (int)$tahun, $user);

            if (!$this->Amortisasi_model->simpanJurnal($Javh, $ArrJurnal)) {
                echo json_encode(array('status' => 0, 'pesan' => 'Gagal menyimpan jurnal terminate amortisasi.'));
                return;
            }
        }

        $this->db->trans_start();

        // Hapus schedule yang belum dijurnal
        $this->db->where('amortisasi_id', $id)->where('flag', 'N')->delete('amortisasi_schedule');

        // Update status master jadi terminated
        $this->db->where('id', $id)->update('amortisasi', array(
            'status'     => 'terminated',
            'updated_by' => $user,
            'updated_on' => date('Y-m-d H:i:s')
        ));

        // Log
        $this->db->insert('amortisasi_log', array(
            'amortisasi_id' => $id,
            'tanggal'       => date('Y-m-d H:i:s'),
            'bulan'         => $bulan,
            'tahun'         => $tahun,
            'ket'           => 'TERMINATED - SISA: ' . number_format($sisa_nilai) . ($nomor_jm !== '' ? ' No: ' . $nomor_jm : ''),
            'jurnal_by'     => $user,
            'kdcab'         => $kdcab
        ));

        $this->db->trans_complete();

        if ($this->db->trans_status() === FALSE) {
            if ($nomor_jm !== '') {
                $this->Amortisasi_model->hapusJurnal(array($nomor_jm));
            }
            echo json_encode(array('status' => 0, 'pesan' => 'Gagal melakukan terminate amortisasi.'));
        } else {
            echo json_encode(array(
                'status' => 1,
                'pesan'  => 'Amortisasi <b>' . html_escape($item['nama_item']) . '</b> berhasil dihentikan. Sisa saldo Rp ' . number_format($sisa_nilai) . ' telah dijurnalkan.'
            ));
        }
    }

    // -----------------------------------------------------------------------
    // GET COA LIST – untuk COA picker di form (akun level 5 cabang dari acc_master_coa)
    // -----------------------------------------------------------------------
    public function get_coa_list()
    {
        $this->auth->restrict($this->viewPermission);
        $result = $this->Amortisasi_model->getCoaList(acc_kdcab(self::KDCAB));
        echo json_encode($result);
    }

    // -----------------------------------------------------------------------
    // LOG JURNAL – halaman riwayat proses
    // -----------------------------------------------------------------------
    public function log_jurnal()
    {
        $this->auth->restrict($this->viewPermission);
        $this->template->title('Log Jurnal Amortisasi');
        $this->template->render('log_jurnal');
    }

    public function data_log()
    {
        $this->auth->restrict($this->viewPermission);
        $this->Amortisasi_model->getLogJSON();
    }

    // -----------------------------------------------------------------------
    // PRIVATE – inti proses jurnal amortisasi bulanan
    // -----------------------------------------------------------------------
    private function _proses_jurnal($bulan, $tahun, $user = 'System', $kdcab = '')
    {
        $bulan = sprintf('%02d', (int)$bulan);
        $tahun = (string)(int)$tahun;

        if (empty($kdcab)) {
            $kdcab = self::KDCAB;
        }

        // Ambil semua schedule bulan ini yang belum dijurnal
        $ArrSchedule = $this->Amortisasi_model->getScheduleUntukJurnal($bulan, $tahun, $kdcab);

        if (empty($ArrSchedule)) {
            return array('status' => 0, 'pesan' => 'Tidak ada data amortisasi yang perlu dijurnal untuk periode ' . $bulan . '/' . $tahun . '.');
        }

        $tgl_jurnal = $tahun . '-' . $bulan . '-01';
        $bln_int    = (int)$bulan;

        $ArrDebit     = array();
        $ArrKredit    = array();
        $total_amort  = 0;
        $schedule_ids = array();
        $ket_jurnal   = '';

        foreach ($ArrSchedule as $row) {
            $nilai          = (int)round((float)$row['nilai_amort']);
            $schedule_ids[] = (int)$row['schedule_id'];
            if ($nilai <= 0) {
                continue;
            }
            $total_amort += $nilai;

            $ket_jurnal = strtoupper($row['nama_item']) . ' - ' . $bulan . '/' . $tahun;

            // Debit: Akun Biaya (Beban Sewa/Amortisasi)
            $ArrDebit[] = $this->_baris_jurnal(
                '',
                $tgl_jurnal,
                $row['coa_debit'],
                mb_substr(strtoupper($row['nm_coa_debit']) . ' - ' . $ket_jurnal, 0, 350),
                $row['kode'],
                $nilai,
                0
            );

            // Kredit: Akun Neraca (Biaya Dibayar Dimuka)
            $ArrKredit[] = $this->_baris_jurnal(
                '',
                $tgl_jurnal,
                $row['coa_kredit'],
                mb_substr(strtoupper($row['nm_coa_kredit']) . ' - ' . $ket_jurnal, 0, 350),
                $row['kode'],
                0,
                $nilai
            );
        }

        $nomor_jm = '';
        if ($total_amort > 0) {
            // Satu nomor jurnal untuk semua item dalam periode ini
            $nomor_jm = $this->Jurnal_model->get_Nomor_Jurnal_Sales($kdcab, $tgl_jurnal);
            if (empty($nomor_jm)) {
                return array('status' => 0, 'pesan' => 'Gagal membuat nomor jurnal.');
            }

            $rows = array_merge($ArrDebit, $ArrKredit);
            foreach ($rows as &$r) {
                $r['nomor'] = $nomor_jm;
            }
            unset($r);

            // Satu baris javh untuk periode ini
            $ket_header = (count($ArrSchedule) > 1)
                ? 'AMORTISASI - ' . $bulan . '/' . $tahun
                : 'AMORTISASI - ' . $ket_jurnal;
            $Javh = $this->_header_jurnal($nomor_jm, $tgl_jurnal, $total_amort, $kdcab, $ket_header, $bln_int, (int)$tahun, $user);

            if (!$this->Amortisasi_model->simpanJurnal($Javh, $rows)) {
                $this->_log_items($ArrSchedule, $bulan, $tahun, 'FAILED', $user, $kdcab);
                return array('status' => 0, 'pesan' => 'Jurnal amortisasi gagal disimpan. Silakan coba lagi.');
            }
        }

        $this->db->trans_start();

        // Update flag schedule + simpan nomor jurnal
        $this->db->where_in('id', $schedule_ids)
            ->update('amortisasi_schedule', array('flag' => 'Y', 'nomor_jurnal' => ($nomor_jm !== '' ? $nomor_jm : null)));

        // Tandai item yang semua schedule-nya sudah dijurnal sebagai completed
        $this->db->query(
            "UPDATE amortisasi a
             SET a.status = 'completed', a.updated_by = ?, a.updated_on = NOW()
             WHERE a.status = 'active'
               AND NOT EXISTS (
                   SELECT 1 FROM amortisasi_schedule s
                   WHERE s.amortisasi_id = a.id AND s.flag = 'N'
               )",
            array((string)$user)
        );

        $this->db->trans_complete();

        if ($this->db->trans_status() === FALSE) {
            // Jurnal sudah tertulis (MyISAM) – hapus lagi agar tidak menggantung
            if ($nomor_jm !== '') {
                $this->Amortisasi_model->hapusJurnal(array($nomor_jm));
            }
            $this->_log_items($ArrSchedule, $bulan, $tahun, 'FAILED', $user, $kdcab);
            return array('status' => 0, 'pesan' => 'Jurnal amortisasi gagal disimpan. Silakan coba lagi.');
        }

        $this->_log_items($ArrSchedule, $bulan, $tahun, 'SUCCESS - No: ' . $nomor_jm, $user, $kdcab);

        return array(
            'status' => 1,
            'pesan'  => 'Jurnal amortisasi periode ' . $bulan . '/' . $tahun . ' berhasil diposting. ' . count($ArrSchedule) . ' item, total Rp ' . number_format($total_amort) . '.'
        );
    }

    // -----------------------------------------------------------------------
    // PRIVATE – baris acc_jurnal (tipe JV, jenis_trans 'amortisasi')
    // -----------------------------------------------------------------------
    private function _baris_jurnal($nomor, $tgl, $coa, $ket, $reff, $debet, $kredit)
    {
        return array(
            'tipe'         => 'JV',
            'nomor'        => $nomor,
            'tanggal'      => $tgl,
            'no_perkiraan' => substr((string)$coa, 0, 10),
            'keterangan'   => $ket,
            'no_reff'      => substr((string)$reff, 0, 25),
            'debet'        => (int)$debet,
            'kredit'       => (int)$kredit,
            'jenis_trans'  => 'amortisasi',
            'stspos'       => '0',
            'created_on'   => date('Y-m-d H:i:s'),
            'created_by'   => (string)$this->auth->user_id()
        );
    }

    // -----------------------------------------------------------------------
    // PRIVATE – header acc_javh (jenis 'V' seperti modul ERP metalsindo lain; memo wajib diisi)
    // -----------------------------------------------------------------------
    private function _header_jurnal($nomor, $tgl, $jml, $kdcab, $ket, $bulan, $tahun, $user)
    {
        return array(
            'nomor'         => $nomor,
            'tgl'           => $tgl,
            'jml'           => $jml,
            'kdcab'         => $kdcab,
            'koreksi_no'    => '-',
            'jenis'         => 'V',
            'keterangan'    => mb_substr((string)$ket, 0, 350),
            'bulan'         => (int)$bulan,
            'tahun'         => (int)$tahun,
            'user_id'       => substr((string)$user, 0, 20),
            'memo'          => '',
            'tgl_jvkoreksi' => $tgl
        );
    }

    // -----------------------------------------------------------------------
    // PRIVATE – log per item
    // -----------------------------------------------------------------------
    private function _log_items($ArrSchedule, $bulan, $tahun, $ket, $user, $kdcab)
    {
        foreach ($ArrSchedule as $row) {
            $this->db->insert('amortisasi_log', array(
                'amortisasi_id' => $row['amortisasi_id'],
                'tanggal'       => date('Y-m-d H:i:s'),
                'bulan'         => $bulan,
                'tahun'         => $tahun,
                'ket'           => mb_substr($ket, 0, 100),
                'jurnal_by'     => $user,
                'kdcab'         => $kdcab
            ));
        }
    }

    // -----------------------------------------------------------------------
    // PRIVATE – validasi periode: array('MM', 'YYYY') atau false
    // -----------------------------------------------------------------------
    private function _periode($bulan, $tahun)
    {
        $b = (int)$bulan;
        $t = (int)$tahun;
        if ($b < 1 || $b > 12 || $t < 2000 || $t > 2100) {
            return false;
        }
        return array(sprintf('%02d', $b), (string)$t);
    }

    // -----------------------------------------------------------------------
    // PRIVATE – normalisasi format tanggal ke yyyy-mm-dd
    // Menerima: yyyy-mm-dd, dd/mm/yyyy, mm/dd/yyyy, dd-mm-yyyy
    // -----------------------------------------------------------------------
    private function _parse_date($tgl)
    {
        $tgl = trim((string)$tgl);
        if ($tgl === '') return '';

        // Sudah format yyyy-mm-dd
        if (preg_match('/^\d{4}-\d{2}-\d{2}$/', $tgl)) {
            return $tgl;
        }

        // Format mm/dd/yyyy (default datepicker)
        if (preg_match('/^(\d{2})\/(\d{2})\/(\d{4})$/', $tgl, $m)) {
            return $m[3] . '-' . $m[1] . '-' . $m[2];
        }

        // Format dd-mm-yyyy
        if (preg_match('/^(\d{2})-(\d{2})-(\d{4})$/', $tgl, $m)) {
            return $m[3] . '-' . $m[2] . '-' . $m[1];
        }

        // Fallback: coba strtotime
        $ts = strtotime($tgl);
        return $ts ? date('Y-m-d', $ts) : '';
    }
}
