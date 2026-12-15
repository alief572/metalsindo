<?php
/* Daftar Incoming dari ROS - mengikuti mockup specs/ui-mockup/incoming_from_ros.html */
$j = $jumlah + ['open_n' => 0, 'saved_n' => 0, 'submitted_n' => 0, 'closed_n' => 0, 'kg_tunggu' => 0];
?>
<link rel="stylesheet" href="<?= base_url('assets/plugins/datatables/dataTables.bootstrap.css') ?>">
<style>
    .ros-sum { display: flex; flex-wrap: wrap; gap: 10px; margin-bottom: 14px; }
    .ros-sum > div { flex: 1 1 190px; background: #fff; border: 1px solid #e3eaf0; border-top: 3px solid #3c8dbc; border-radius: 3px; padding: 8px 12px; }
    .ros-sum small { display: block; color: #777; font-size: 12px; }
    .ros-sum b { font-size: 18px; }
    .ros-sum .g { border-top-color: #00a65a; } .ros-sum .y { border-top-color: #f39c12; } .ros-sum .p { border-top-color: #605ca8; }
</style>

<?php if (!$db_siap) : ?>
    <div class="alert alert-warning">
        <b>Database belum diperbarui.</b> Migrasi <code>incoming_from_ros/migrations/001_incoming_from_ros.sql</code> belum dijalankan.
    </div>
<?php else : ?>
    <div class="ros-sum">
        <div><small>Open (menunggu gudang)</small><b><?= number_format($j['open_n']) ?></b></div>
        <div class="y"><small>Saved (draft gudang)</small><b><?= number_format($j['saved_n']) ?></b></div>
        <div class="p"><small>Submitted (menunggu Finalize)</small><b><?= number_format($j['submitted_n']) ?></b></div>
        <div class="g"><small>Net Kg menunggu proses gudang</small><b><?= number_format($j['kg_tunggu'], 2) ?> Kg</b></div>
    </div>

    <div class="box box-primary">
        <div class="box-header with-border"><h3 class="box-title">Incoming Based on ROS (PO Material Import)</h3></div>
        <div class="box-body">
            <ul class="nav nav-tabs" id="tabInc">
                <li class="active"><a href="#" data-tab="proses">Perlu Diproses</a></li>
                <li><a href="#" data-tab="submitted">Submitted (<?= number_format($j['submitted_n']) ?>)</a></li>
                <li><a href="#" data-tab="closed">Closed (<?= number_format($j['closed_n']) ?>)</a></li>
            </ul>
            <br>
            <table id="tblInc" class="table table-bordered table-striped" width="100%">
                <thead>
                    <tr>
                        <th>ROS No.</th><th>PO / Letter No.</th><th>Supplier</th><th>ROS Closed</th>
                        <th class="text-right">Coil</th><th class="text-right">Net Kg</th><th>Status</th><th>Action</th>
                    </tr>
                </thead>
                <tbody></tbody>
            </table>
            <details style="margin-top:10px;background:#f4f8fb;border-left:3px solid #3c8dbc;padding:8px 12px">
                <summary style="cursor:pointer;font-weight:700">Cara kerja Incoming dari ROS</summary>
                <p style="margin:8px 0 0">Daftar terisi <b>otomatis</b> dari ROS yang sudah <b>Closed</b> (Purchasing menutup ROS, packing list terkirim ke gudang).
                    Gudang <b>tidak input ulang</b> packing list: coil, berat, dan pack sudah tertarik dari ROS.</p>
                <p style="margin:6px 0 0">Tugas gudang: isi <b>Receipt Date</b>, pilih <b>gudang tujuan</b> tiap pack, periksa <b>status QC</b> tiap coil,
                    lalu <b>Save Draft</b> atau <b>Save &amp; Submit</b>. ROS yang Submitted berpindah ke Finalize Incoming; bila Finalize meminta revisi,
                    ROS kembali ke Saved beserta catatannya. PO Lokal tidak lewat halaman ini.</p>
            </details>
        </div>
    </div>

    <script src="<?= base_url('assets/plugins/datatables/jquery.dataTables.min.js') ?>"></script>
    <script src="<?= base_url('assets/plugins/datatables/dataTables.bootstrap.min.js') ?>"></script>
    <script>
        $(function () {
            var tab = 'proses';
            var tabel = $('#tblInc').DataTable({
                ajax: { url: siteurl + 'incoming_from_ros/data_list', data: function (d) { d.tab = tab; } },
                ordering: false,
                lengthMenu: [[10, 25, 50, 100], [10, 25, 50, 100]]
            });
            $('#tabInc a').on('click', function (e) {
                e.preventDefault();
                $('#tabInc li').removeClass('active');
                $(this).parent().addClass('active');
                tab = $(this).data('tab');
                tabel.ajax.reload();
            });
            $(document).on('click', '.btnSubmit', function () {
                var id = $(this).data('id');
                swal({
                    title: 'Submit ke Finalize?', text: 'Draft incoming ROS ' + id + ' akan diajukan ke Finalize Incoming.', type: 'warning',
                    showCancelButton: true, confirmButtonText: 'Ya, Submit!', cancelButtonText: 'Batal', closeOnConfirm: false
                }, function () {
                    $.post(siteurl + 'incoming_from_ros/submit', { no_ros: id }, function (res) {
                        swal({ title: res.status == 1 ? 'Berhasil' : 'Gagal', text: res.msg, type: res.status == 1 ? 'success' : 'error' });
                        if (res.status == 1) { tabel.ajax.reload(null, false); }
                    }, 'json').fail(function () { swal({ title: 'Error', text: 'Terjadi kesalahan.', type: 'error' }); });
                });
            });
        });
    </script>
<?php endif; ?>
