<?php
/* Price Reference Costing - mengikuti mockup specs/ui-mockup/price_reference_costing.html (Product Costing A2, 15 Des 2026) */
$e = function ($x) {
    return htmlspecialchars((string) $x);
};
?>
<link rel="stylesheet" href="<?= base_url('assets/plugins/datatables/dataTables.bootstrap.css') ?>">
<div class="box box-primary">
    <div class="box-header with-border"><h3 class="box-title">Price Reference Costing</h3></div>
    <div class="box-body">
        <table id="tblPrc" class="table table-bordered table-striped" width="100%">
            <thead><tr><th>Material</th><th>Bentuk</th><th>Maker</th><th class="text-right">Costing Price (USD/Kg)</th><th class="text-right">Costing Price (Rp/Kg)</th><th>Masa Berlaku (tipe)</th><th>Berlaku s/d</th><th>Status</th><th>Sumber Purchase</th><th>Action</th></tr></thead>
            <tbody>
                <?php foreach ($rows as $r) : ?>
                    <tr>
                        <td><?= $e($r['nama']) ?></td><td><?= $e($r['bentuk']) ?></td><td><?= $e($r['maker_t']) ?></td>
                        <td class="text-right"><?= number_format($r['cp_usd'], 2) ?></td><td class="text-right"><?= number_format($r['cp_rp'], 0) ?></td>
                        <td><?= $e($tipe[$r['tipe']] . ': ' . ($opsi[$r['opsi']] ?? $r['opsi'])) ?></td>
                        <td><?= date('d-m-Y', strtotime($r['sd'])) ?></td>
                        <td><?= $r['kedaluwarsa'] ? '<span class="label label-danger">Kedaluwarsa</span>' : '<span class="label label-success">Berlaku</span>' ?></td>
                        <td><?= date('d-m-Y', strtotime($r['tgl'])) ?></td>
                        <td><button type="button" class="btn btn-xs btn-primary btnRw" data-id="<?= $e($r['id_material']) ?>"><i class="fa fa-list"></i> Riwayat</button></td>
                    </tr>
                <?php endforeach; ?>
            </tbody>
        </table>
        <div class="callout callout-info" style="margin-top:12px">Halaman baca saja. Data <b>diturunkan otomatis dari Costing Price Purchase</b> dan <b>masa berlakunya mengikuti baris Purchase</b> sumbernya
            (masa berlaku global per tipe: Ferrous / Non Ferrous). Price Reference yang kedaluwarsa memblokir Update Costing untuk material tersebut.</div>
    </div>
</div>
<div class="modal fade" id="mdlRw" tabindex="-1"><div class="modal-dialog modal-lg"><div class="modal-content">
    <div class="modal-header"><button type="button" class="close" data-dismiss="modal">&times;</button><h4 class="modal-title" id="rwTtl"></h4></div>
    <div class="modal-body" id="rwBody"></div>
</div></div></div>
<script src="<?= base_url('assets/plugins/datatables/jquery.dataTables.min.js') ?>"></script>
<script src="<?= base_url('assets/plugins/datatables/dataTables.bootstrap.min.js') ?>"></script>
<script>
    $(function () {
        $('#tblPrc').DataTable({ pageLength: 25, columnDefs: [{ targets: 9, orderable: false }] });
        function esc(s) { return $('<div>').text(s == null ? '' : s).html(); }
        function fmt(n, d) { return Number(n).toLocaleString('en-US', { minimumFractionDigits: d || 0, maximumFractionDigits: d || 0 }); }
        function dmy(s) { return s ? s.split('-').reverse().join('-') : '-'; }
        $(document).on('click', '.btnRw', function () {
            $.post(siteurl + 'price_reference_costing/riwayat', { id: $(this).data('id') }, function (r) {
                $('#rwTtl').text('Riwayat Price Reference Costing - ' + r.nama);
                var h = '<table class="table table-bordered table-condensed"><thead><tr><th>Tanggal</th><th class="text-right">Costing Price USD/Kg</th><th class="text-right">Costing Price Rp/Kg</th><th>Masa Berlaku</th><th>Berlaku s/d</th><th>Status</th></tr></thead><tbody>';
                $.each(r.rows, function (i, c) {
                    h += '<tr><td>' + dmy(c.tgl) + '</td><td class="text-right">' + fmt(c.cp_usd, 2) + '</td><td class="text-right">' + fmt(c.cp_rp, 0) + '</td><td>' + esc(r.opsi[c.opsi] || c.opsi) + '</td><td>' + dmy(c.sd) + '</td><td>' + (c.kedaluwarsa ? '<span class="label label-danger">Kedaluwarsa</span>' : '<span class="label label-success">Berlaku</span>') + '</td></tr>';
                });
                $('#rwBody').html(h + '</tbody></table>'); $('#mdlRw').modal('show');
            }, 'json');
        });
    });
</script>
