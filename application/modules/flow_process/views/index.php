<?php
/* Flow Process & Cycletime - mockup specs/ui-mockup/flow_process.html (Product Costing A3, 15 Des 2026) */
$e = function ($x) {
    return htmlspecialchars((string) $x);
};
?>
<link rel="stylesheet" href="<?= base_url('assets/plugins/datatables/dataTables.bootstrap.css') ?>">
<link rel="stylesheet" href="<?= base_url('assets/plugins/select2/select2.min.css') ?>">
<div class="box box-primary">
    <div class="box-header with-border">
        <h3 class="box-title">Flow Process &amp; Cycletime</h3>
        <?php if ($can_manage) : ?><div class="pull-right"><button type="button" class="btn btn-success btn-sm" id="btnAdd"><i class="fa fa-plus"></i> Add Cycletime</button></div><?php endif; ?>
    </div>
    <div class="box-body">
        <table id="tblFp" class="table table-bordered table-striped" width="100%">
            <thead><tr><th>Product / Material</th><th>Bentuk</th><th class="text-right">Total Cycletime (mnt/Kg)</th><th class="text-right">Jumlah Proses</th><th>Last Update</th><th>Update By</th><th>Action</th></tr></thead>
            <tbody>
                <?php foreach ($rows as $r) : ?>
                    <tr>
                        <td><?= $e($r['nama']) ?></td><td><?= $e($r['bentuk']) ?></td>
                        <td class="text-right"><?= $r['updated_on'] ? number_format($r['total_ct'], 4) : '<span class="label label-default">Belum ada flow</span>' ?></td>
                        <td class="text-right"><?= $r['updated_on'] ? (int) $r['n_proses'] : '-' ?></td>
                        <td><?= $r['updated_on'] ? date('d-m-Y', strtotime($r['updated_on'])) : '-' ?></td><td><?= $e($r['updated_by'] ?: '-') ?></td>
                        <td>
                            <?php if ($r['updated_on']) : ?><button type="button" class="btn btn-xs btn-warning btnView" data-id="<?= $e($r['id']) ?>"><i class="fa fa-eye"></i></button><?php endif; ?>
                            <?php if ($can_manage) : ?><a class="btn btn-xs btn-primary" href="<?= site_url('flow_process/edit/' . rawurlencode($r['id'])) ?>"><i class="fa fa-pencil"></i></a><?php endif; ?>
                        </td>
                    </tr>
                <?php endforeach; ?>
            </tbody>
        </table>
        <div class="callout callout-info" style="margin-top:12px">Kolom <b>Machine</b> dipilih dari master Asset berkategori <b>Machine</b>. <b>Cycletime dalam menit/Kg.</b> Flow Process tidak diberi versi (hanya waktu update terakhir).
            Cycletime dan Jumlah Man Power disimpan sebagai informasi dan tidak ikut menghitung costing; Biaya Man Power diambil langsung dari Rate Man Power (Rp/Kg) di Master Rate Umum.</div>
    </div>
</div>

<div class="modal fade" id="mdlView" tabindex="-1"><div class="modal-dialog modal-lg"><div class="modal-content">
    <div class="modal-header"><button type="button" class="close" data-dismiss="modal">&times;</button><h4 class="modal-title" id="vTtl"></h4></div>
    <div class="modal-body" id="vBody"></div>
</div></div></div>

<div class="modal fade" id="mdlAdd" tabindex="-1"><div class="modal-dialog"><div class="modal-content">
    <div class="modal-header"><button type="button" class="close" data-dismiss="modal">&times;</button><h4 class="modal-title">Tambah Cycletime</h4></div>
    <div class="modal-body">
        <div class="form-group"><label>Product / Material</label>
            <select id="selMat" class="form-control" style="width:100%"><option value="">-- Pilih Product --</option>
                <?php foreach ($tanpa as $t) : ?><option value="<?= $e($t['id']) ?>"><?= $e($t['nama']) ?></option><?php endforeach; ?>
            </select><small class="text-muted">Material yang belum memiliki flow</small></div>
        <button type="button" class="btn btn-primary" id="btnGo">Lanjut</button>
    </div>
</div></div></div>

<script src="<?= base_url('assets/plugins/datatables/jquery.dataTables.min.js') ?>"></script>
<script src="<?= base_url('assets/plugins/datatables/dataTables.bootstrap.min.js') ?>"></script>
<script>
    $(function () {
        $('#tblFp').DataTable({ pageLength: 25, order: [], columnDefs: [{ targets: 6, orderable: false }] });
        function esc(s) { return $('<div>').text(s == null ? '' : s).html(); }
        $(document).on('click', '.btnView', function () {
            $.post(siteurl + 'flow_process/lihat', { id: $(this).data('id') }, function (r) {
                $('#vTtl').text('Flow Process - ' + r.nama);
                var h = '<table class="table table-bordered table-condensed"><thead><tr><th>No</th><th>Cost Centre/Area</th><th>Nama Proses</th><th class="text-right">Cycletime (mnt/Kg)</th><th class="text-right">Man Power</th><th>Machine</th></tr></thead><tbody>', t = 0;
                $.each(r.rows, function (i, x) { t += +x.cycletime; h += '<tr><td>' + x.no + '</td><td>' + esc(x.cost_center) + '</td><td>' + esc(x.proses) + '</td><td class="text-right">' + (+x.cycletime).toFixed(4) + '</td><td class="text-right">' + x.man_power + '</td><td>' + esc(x.nm_asset || '-') + '</td></tr>'; });
                $('#vBody').html(h + '</tbody><tfoot><tr><td colspan="3" class="text-right"><b>Total Cycletime</b></td><td class="text-right"><b>' + t.toFixed(4) + '</b></td><td colspan="2"></td></tr></tfoot></table>');
                $('#mdlView').modal('show');
            }, 'json');
        });
        $('#btnAdd').on('click', function () { $('#mdlAdd').modal('show'); if ($.fn.select2) { $('#selMat').select2({ width: '100%', dropdownParent: $('#mdlAdd') }); } });
        $('#btnGo').on('click', function () { var v = $('#selMat').val(); if (!v) { swal('Pilih material', 'Pilih Product / Material terlebih dahulu.', 'warning'); return; } window.location.href = siteurl + 'flow_process/edit/' + encodeURIComponent(v); });
    });
</script>
