<?php
/* Daftar Finalize Incoming - mengikuti mockup specs/ui-mockup/finalize_incoming.html */
$j = $jumlah + ['submitted_n' => 0, 'closed_n' => 0, 'kg_tunggu' => 0];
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
        <b>Database belum diperbarui.</b> Migrasi <code>finalize_incoming/migrations/001_finalize_incoming.sql</code> belum dijalankan.
    </div>
<?php else : ?>
    <div class="ros-sum">
        <div class="p"><small>Menunggu Finalize</small><b><?= number_format($j['submitted_n']) ?></b></div>
        <div class="y"><small>Net Kg menunggu</small><b><?= number_format($j['kg_tunggu'], 2) ?> Kg</b></div>
        <div class="g"><small>Sudah Finalized</small><b><?= number_format($j['closed_n']) ?></b></div>
    </div>

    <div class="box box-primary">
        <div class="box-header with-border"><h3 class="box-title">Finalize Incoming (PO Material Import)</h3></div>
        <div class="box-body">
            <ul class="nav nav-tabs" id="tabFin">
                <li class="active"><a href="#" data-tab="draft">Draft (Submitted)<?= $j['submitted_n'] ? ' (' . number_format($j['submitted_n']) . ')' : '' ?></a></li>
                <li><a href="#" data-tab="closed">Closed</a></li>
            </ul>
            <br>
            <div id="wrapDraft">
                <table id="tblDraft" class="table table-bordered table-striped" width="100%">
                    <thead><tr><th>ROS No.</th><th>PO / Letter No.</th><th>Supplier</th><th class="text-right">Coil</th><th class="text-right">Net Kg</th><th>Submitted</th><th>Status</th><th>Action</th></tr></thead>
                    <tbody></tbody>
                </table>
            </div>
            <div id="wrapClosed" style="display:none">
                <table id="tblClosed" class="table table-bordered table-striped" width="100%">
                    <thead><tr><th>Incoming Code</th><th>ROS No.</th><th>PO / Letter No.</th><th>Supplier</th><th>Incoming Date</th><th class="text-right">Nilai Persediaan (Rp)</th><th>Status</th><th>Action</th></tr></thead>
                    <tbody></tbody>
                </table>
            </div>
            <details style="margin-top:10px;background:#f4f8fb;border-left:3px solid #3c8dbc;padding:8px 12px">
                <summary style="cursor:pointer;font-weight:700">Apa yang diproses saat Finalize</summary>
                <p style="margin:8px 0 0">Finalize membuat data incoming (<code>tr_incoming</code>, <code>dt_incoming</code>), menambah stok per coil
                    (<code>stock_material</code>, nilai = berat bersih x cost book ROS), menambah qty terima PO (<code>dt_trans_po</code>),
                    kartu stok, dan jurnal <b>JV007</b> (Debet Persediaan Bahan Baku, Kredit Persediaan In Transit). Status incoming ROS menjadi <b>Closed</b>.</p>
                <p style="margin:6px 0 0">Coil dengan QC <b>NG</b> tetap dicatat sebagai stok fisik tetapi masuk <b>Gudang NCR</b>, bukan stok bebas.
                    <b>Revisi</b> mengembalikan ROS ke Incoming dari ROS (status Saved) beserta catatan. Finalize tidak menunggu pembayaran PIB lunas.</p>
            </details>
        </div>
    </div>

    <div class="modal fade" id="mdRevisi" tabindex="-1">
        <div class="modal-dialog">
            <div class="modal-content">
                <div class="modal-header"><button type="button" class="close" data-dismiss="modal">&times;</button><h4 class="modal-title">Revisi - <span id="rvId"></span></h4></div>
                <div class="modal-body">
                    <p>ROS dikembalikan ke Incoming (status Saved) untuk diperbaiki gudang.</p>
                    <label>Catatan Revisi <span class="text-danger">*</span></label>
                    <textarea id="rvNote" class="form-control" rows="3"></textarea>
                </div>
                <div class="modal-footer">
                    <button type="button" class="btn btn-warning" id="rvKirim"><i class="fa fa-undo"></i> Kirim Revisi</button>
                    <button type="button" class="btn btn-default" data-dismiss="modal">Batal</button>
                </div>
            </div>
        </div>
    </div>

    <script src="<?= base_url('assets/plugins/datatables/jquery.dataTables.min.js') ?>"></script>
    <script src="<?= base_url('assets/plugins/datatables/dataTables.bootstrap.min.js') ?>"></script>
    <script>
        $(function () {
            var opsi = { ordering: false, lengthMenu: [[10, 25, 50, 100], [10, 25, 50, 100]] };
            var tDraft = $('#tblDraft').DataTable($.extend({ ajax: siteurl + 'finalize_incoming/data_list?tab=draft' }, opsi));
            var tClosed = null;
            $('#tabFin a').on('click', function (e) {
                e.preventDefault();
                $('#tabFin li').removeClass('active');
                $(this).parent().addClass('active');
                var closed = $(this).data('tab') === 'closed';
                $('#wrapDraft').toggle(!closed);
                $('#wrapClosed').toggle(closed);
                if (closed && !tClosed) {
                    tClosed = $('#tblClosed').DataTable($.extend({ ajax: siteurl + 'finalize_incoming/data_list?tab=closed' }, opsi));
                }
            });
            $(document).on('click', '.btnRevisi', function () {
                $('#rvId').text($(this).data('id'));
                $('#rvNote').val('');
                $('#mdRevisi').modal('show');
            });
            $('#rvKirim').on('click', function () {
                var note = $.trim($('#rvNote').val());
                if (!note) { swal({ title: 'Catatan wajib', text: 'Isi catatan revisi untuk gudang.', type: 'warning' }); return; }
                $.post(siteurl + 'finalize_incoming/revisi', { no_ros: $('#rvId').text(), note_rev: note }, function (res) {
                    $('#mdRevisi').modal('hide');
                    swal({ title: res.status == 1 ? 'Sukses' : 'Gagal', text: res.msg, type: res.status == 1 ? 'success' : 'error' });
                    if (res.status == 1) { tDraft.ajax.reload(null, false); }
                }, 'json').fail(function () { swal({ title: 'Error', text: 'Terjadi kesalahan.', type: 'error' }); });
            });
        });
    </script>
<?php endif; ?>
