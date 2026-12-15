<?php
$ENABLE_ADD = has_permission('ROS.Add');
?>
<link rel="stylesheet" href="<?= base_url('assets/plugins/datatables/dataTables.bootstrap.css') ?>">
<style>
    .ros-sum { display: flex; flex-wrap: wrap; gap: 10px; margin-bottom: 14px; }
    .ros-sum > div { flex: 1 1 190px; background: #fff; border: 1px solid #e3eaf0; border-top: 3px solid #3c8dbc; border-radius: 3px; padding: 8px 12px; }
    .ros-sum small { display: block; color: #777; font-size: 12px; }
    .ros-sum b { font-size: 18px; }
    .ros-sum .g { border-top-color: #00a65a; }
    .ros-sum .y { border-top-color: #f39c12; }
</style>

<?php if (!$db_siap) : ?>
    <div class="alert alert-warning">
        <b>Database ROS belum diperbarui.</b> Migrasi <code>ros/migrations/001_ros_import_tahap2.sql</code> belum dijalankan,
        sehingga ROS baru belum bisa disimpan.
    </div>
<?php endif; ?>
<?php if ($this->session->flashdata('message')) : ?>
    <div class="alert alert-info"><?= htmlspecialchars($this->session->flashdata('message')) ?></div>
<?php endif; ?>

<div class="ros-sum">
    <div class="y"><small>ROS Draft</small><b><?= number_format($jumlah['draft']) ?></b></div>
    <div class="g"><small>ROS Closed</small><b><?= number_format($jumlah['closed']) ?></b></div>
</div>

<div class="box box-primary">
    <div class="box-header with-border">
        <h3 class="box-title">ROS - Receive of Shipment (PO Material Import)</h3>
        <?php if ($ENABLE_ADD) : ?>
            <a class="btn btn-success btn-sm pull-right" href="<?= base_url('ros/add') ?>"><i class="fa fa-plus"></i> Add ROS</a>
        <?php endif; ?>
    </div>
    <div class="box-body">
        <ul class="nav nav-tabs" id="tabRos">
            <li class="active"><a href="#" data-sts="0">Open (Draft)</a></li>
            <li><a href="#" data-sts="1">Closed (<?= number_format($jumlah['closed']) ?>)</a></li>
            <li><a href="#" data-sts="pay">Payment Process</a></li>
        </ul>
        <br>
        <div id="wrapPay" style="display:none">
            <div class="ros-sum" id="paySum"></div>
            <div class="alert alert-info" style="padding:8px 12px">
                Setiap komponen biaya PIB (BM / Pajak Impor, LS, Insurance, Other Cost) diajukan <b>sendiri-sendiri</b>.
                <b>Ajukan</b> membuat pengajuan di menu <a href="<?= base_url('request_payment') ?>">Request Payment</a>,
                lalu diproses Checker, Management, dan Payment seperti biasa. Status Lunas terbaca otomatis setelah dibayar.
            </div>
            <table id="tblPay" class="table table-bordered table-striped" width="100%">
                <thead>
                    <tr>
                        <th class="text-center">ROS Number</th><th class="text-center">PO</th><th class="text-center">Supplier</th><th class="text-center">Jenis</th>
                        <th class="text-center">Keterangan</th><th class="text-center">Nominal (Rp)</th><th class="text-center">Status</th><th class="text-center">Action</th>
                    </tr>
                </thead>
                <tbody></tbody>
            </table>
        </div>
        <div id="wrapRos">
        <table id="tblRos" class="table table-bordered table-striped" width="100%">
            <thead>
                <tr>
                    <th class="text-center" width="40">No</th>
                    <th class="text-center">ROS Number</th>
                    <th class="text-center">PO Number</th>
                    <th class="text-center">Supplier</th>
                    <th class="text-center">No. Pengajuan PIB</th>
                    <th class="text-center">Coil</th>
                    <th class="text-center">PIB Value (Rp)</th>
                    <th class="text-center">Status</th>
                    <th class="text-center" width="110">Action</th>
                </tr>
            </thead>
            <tbody></tbody>
        </table>
        </div>
    </div>
</div>

<div class="modal fade" id="mdlAjukan" tabindex="-1">
    <div class="modal-dialog">
        <div class="modal-content">
            <div class="modal-header"><button type="button" class="close" data-dismiss="modal">&times;</button><h4 class="modal-title" id="ajTitle">Ajukan Payment</h4></div>
            <div class="modal-body">
                <div class="alert alert-info" id="ajInfo" style="padding:8px 12px"></div>
                <div class="form-group"><label>Bank <span class="text-danger">*</span></label><input id="ajBank" class="form-control" placeholder="mis. BCA / MPN (Billing Bea Cukai)"></div>
                <div class="form-group"><label>No. Rekening / No. Billing <span class="text-danger">*</span></label><input id="ajAcc" class="form-control"></div>
                <div class="form-group"><label>Atas Nama <span class="text-danger">*</span></label><input id="ajNm" class="form-control"></div>
            </div>
            <div class="modal-footer">
                <button type="button" class="btn btn-primary" id="btnAjukanGo">Ajukan</button>
                <button type="button" class="btn btn-default" data-dismiss="modal">Batal</button>
            </div>
        </div>
    </div>
</div>

<script src="<?= base_url('assets/plugins/datatables/jquery.dataTables.min.js') ?>"></script>
<script src="<?= base_url('assets/plugins/datatables/dataTables.bootstrap.min.js') ?>"></script>
<script>
    $(function () {
        var stsAktif = '0';
        var tabel = $('#tblRos').DataTable({
            processing: true,
            serverSide: true,
            ordering: false,
            stateSave: false,
            ajax: {
                url: siteurl + 'ros/data_side_ros',
                type: 'POST',
                data: function (d) { d.sts = stsAktif; }
            },
            columnDefs: [{ targets: [0, 8], orderable: false }],
            lengthMenu: [[10, 25, 50, 100], [10, 25, 50, 100]]
        });

        var tabelPay = null;
        function fmt(v) { return (Number(v) || 0).toLocaleString('en-US', { maximumFractionDigits: 0 }); }
        function loadPay() {
            $.getJSON(siteurl + 'ros/data_payment', function (res) {
                var s = res.sum;
                $('#paySum').html('<div class="y"><small>Belum diajukan</small><b>' + s.belum[0] + ' baris (Rp ' + fmt(s.belum[1]) + ')</b></div>' +
                    '<div><small>Diajukan (Request Payment / Approval)</small><b>' + s.diajukan[0] + ' baris (Rp ' + fmt(s.diajukan[1]) + ')</b></div>' +
                    '<div class="g"><small>Lunas</small><b>' + s.lunas[0] + ' baris (Rp ' + fmt(s.lunas[1]) + ')</b></div>');
                if (tabelPay) { tabelPay.clear().rows.add(res.data).draw(); return; }
                tabelPay = $('#tblPay').DataTable({ data: res.data, ordering: false, lengthMenu: [[10, 25, 50, 100], [10, 25, 50, 100]] });
            });
        }

        $('#tabRos a').on('click', function (e) {
            e.preventDefault();
            $('#tabRos li').removeClass('active');
            $(this).parent().addClass('active');
            stsAktif = String($(this).data('sts'));
            if (stsAktif === 'pay') {
                $('#wrapRos').hide(); $('#wrapPay').show(); loadPay();
            } else {
                $('#wrapPay').hide(); $('#wrapRos').show(); tabel.ajax.reload();
            }
        });

        var aj = {};
        $(document).on('click', '.btnAjukan', function () {
            aj = { no_ros: $(this).data('ros'), kode: $(this).data('kode') };
            $('#ajTitle').text('Ajukan Payment - ' + $(this).data('ket'));
            $('#ajInfo').html('Nominal <b>Rp ' + fmt($(this).data('nominal')) + '</b> untuk ' + $('<div>').text(aj.no_ros).html());
            var bm = aj.kode === 'BM';
            $('#ajBank').val(bm ? 'MPN (Billing Bea Cukai)' : '');
            $('#ajAcc').val(bm ? String($(this).data('billing') || '') : '');
            $('#ajNm').val(bm ? 'Kas Negara' : '');
            $('#mdlAjukan').modal('show');
        });
        $('#btnAjukanGo').on('click', function () {
            var d = { no_ros: aj.no_ros, kode: aj.kode, bank_id: $.trim($('#ajBank').val()), accnumber: $.trim($('#ajAcc').val()), accname: $.trim($('#ajNm').val()) };
            if (!d.bank_id || !d.accnumber || !d.accname) { swal({ title: 'Notice', text: 'Bank, No. Rekening / Billing, dan Atas Nama wajib diisi.', type: 'warning' }); return; }
            var btn = $(this).prop('disabled', true);
            $.post(siteurl + 'ros/ajukan_payment', d, function (res) {
                if (res.status == 1) { $('#mdlAjukan').modal('hide'); loadPay(); }
                swal({ title: res.status == 1 ? 'Sukses' : 'Gagal', text: res.msg, type: res.status == 1 ? 'success' : 'error' });
            }, 'json').fail(function () { swal({ title: 'Error', text: 'Terjadi kesalahan saat mengajukan.', type: 'error' }); })
                .always(function () { btn.prop('disabled', false); });
        });

        $(document).on('click', '.del_ros', function () {
            var no_ros = $(this).data('no_ros');
            swal({
                title: 'Hapus ROS?',
                text: 'ROS ' + no_ros + ' beserta material, biaya lain, dan data coil-nya akan dihapus.',
                type: 'warning',
                showCancelButton: true,
                confirmButtonColor: '#d33',
                confirmButtonText: 'Ya, hapus',
                cancelButtonText: 'Batal',
                closeOnConfirm: false
            }, function () {
                $.post(siteurl + 'ros/del_ros', { no_ros: no_ros }, function (res) {
                    swal({ title: res.status == 1 ? 'Berhasil' : 'Gagal', text: res.msg, type: res.status == 1 ? 'success' : 'error' });
                    if (res.status == 1) { tabel.ajax.reload(null, false); }
                }, 'json').fail(function () {
                    swal({ title: 'Error', text: 'Terjadi kesalahan saat menghapus.', type: 'error' });
                });
            });
        });
    });
</script>
