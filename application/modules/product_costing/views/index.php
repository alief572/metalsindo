<?php /* Product Costing - mockup product_costing.html (A4, 15 Des 2026) */ ?>
<link rel="stylesheet" href="<?= base_url('assets/plugins/datatables/dataTables.bootstrap.css') ?>">
<div class="box box-primary">
    <div class="box-header with-border"><h3 class="box-title">Product Costing</h3></div>
    <div class="box-body">
        <div class="form-inline" style="margin-bottom:10px">
            <label>Tipe &nbsp;</label>
            <select id="fTipe" class="form-control input-sm"><option value="">Semua</option><?php foreach ($tipe as $k => $v) : ?><option value="<?= $k ?>"><?= htmlspecialchars($v) ?></option><?php endforeach; ?></select>
            <?php if ($can_manage) : ?><button type="button" id="btnUpd" class="btn btn-success btn-sm pull-right"><i class="fa fa-refresh"></i> Update Costing (semua material)</button><?php endif; ?>
        </div>
        <div id="sumBox" style="display:none" class="callout callout-info"></div>
        <table id="tblPcs" class="table table-bordered table-striped" width="100%">
            <thead><tr><th>ID</th><th>Material</th><th>Bentuk</th><th>Status</th><th class="text-right">HPP (Rp/Kg)</th><th class="text-right">Pricelist Rp/Kg</th><th class="text-right">Pricelist Rp/Sheet</th><th>Dihitung</th><th>Aksi</th></tr></thead>
            <tbody></tbody>
        </table>
        <div class="callout callout-warning" style="margin-top:12px">Pricelist yang dipakai di <b>Penawaran</b> berasal dari hasil <b>Update Costing</b> ini (lewat Pricelist Dasar yang sudah dirilis).
            Material dengan Price Reference kedaluwarsa diblokir dan notifikasi dikirim.</div>
    </div>
</div>
<div class="modal fade" id="mdlRc" tabindex="-1"><div class="modal-dialog modal-lg"><div class="modal-content">
    <div class="modal-header"><button type="button" class="close" data-dismiss="modal">&times;</button><h4 class="modal-title" id="rcTtl"></h4></div>
    <div class="modal-body" id="rcBody"></div>
</div></div></div>
<script src="<?= base_url('assets/plugins/datatables/jquery.dataTables.min.js') ?>"></script>
<script src="<?= base_url('assets/plugins/datatables/dataTables.bootstrap.min.js') ?>"></script>
<script>
    $(function () {
        function esc(s) { return $('<div>').text(s == null ? '' : s).html(); }
        function fmt(n, d) { return n === null || n === undefined ? '-' : Number(n).toLocaleString('en-US', { minimumFractionDigits: d || 0, maximumFractionDigits: d || 0 }); }
        var lbl = { LENGKAP: ['success', 'Lengkap'], SEBAGIAN: ['warning', 'Sebagian'], BLOKIR: ['danger', 'Diblokir (kedaluwarsa)'], TANPA_PR: ['default', 'Tanpa Price Reference'], BELUM: ['info', 'Belum dihitung'] };
        var dt = $('#tblPcs').DataTable({
            pageLength: 25, ajax: { url: siteurl + 'product_costing/data', type: 'POST', data: function (d) { d.tipe = $('#fTipe').val(); } },
            columns: [{ data: 'id' }, { data: 'nama' }, { data: 'bentuk' },
                { data: 'st', render: function (v) { var l = lbl[v] || ['default', v]; return '<span class="label label-' + l[0] + '">' + l[1] + '</span>'; } },
                { data: 'hpp', className: 'text-right', render: function (v) { return fmt(v, 0); } },
                { data: 'bottom', className: 'text-right', render: function (v) { return fmt(v, 0); } },
                { data: 'bottom_sheet', className: 'text-right', render: function (v) { return fmt(v, 0); } },
                { data: 'tgl', render: function (v) { return v ? v.split('-').reverse().join('-') : '-'; } },
                { data: 'id', orderable: false, render: function (v, t, r) { return (r.st === 'LENGKAP' || r.st === 'SEBAGIAN') ? '<button class="btn btn-xs btn-primary btnRc" data-id="' + esc(v) + '"><i class="fa fa-search"></i> Rincian</button>' : ''; } }]
        });
        $('#fTipe').on('change', function () { dt.ajax.reload(); });
        $('#btnUpd').on('click', function () {
            if (!confirm('Hitung ulang costing semua material dari Price Reference dan Master Rate Umum terbaru?')) { return; }
            var b = $(this).prop('disabled', true);
            $.post(siteurl + 'product_costing/update', {}, function (r) {
                b.prop('disabled', false);
                if (!r.status) { alert(r.msg); return; }
                var s = r.sum;
                $('#sumBox').html('Update Costing selesai: <b>' + s.lengkap + '</b> lengkap, <b>' + s.sebagian + '</b> sebagian, <b>' + s.blokir + '</b> diblokir (kedaluwarsa), <b>' + s.tanpa + '</b> tanpa Price Reference, notifikasi baru: <b>' + s.ntf + '</b>.').show();
                dt.ajax.reload(); if (window.loadBell) { window.loadBell(); }
            }, 'json').fail(function () { b.prop('disabled', false); alert('Gagal menghubungi server.'); });
        });
        $(document).on('click', '.btnRc', function () {
            $.post(siteurl + 'product_costing/rincian', { id: $(this).data('id') }, function (r) {
                if (!r.m) { return; }
                $('#rcTtl').text('Rincian Costing - ' + r.m.nama);
                var sh = r.m.bentuk === 'Sheet', h = '<table class="table table-bordered table-condensed"><thead><tr><th>Komponen</th><th class="text-right">Rate</th><th>Satuan</th><th class="text-right">Rp/Kg</th>' + (sh ? '<th class="text-right">Rp/Sheet</th>' : '') + '<th>Keterangan</th></tr></thead><tbody>';
                $.each(r.rows, function (i, x) {
                    var b = x.bold ? ' style="font-weight:bold"' : '';
                    h += '<tr' + b + '><td>' + esc(x.lab) + '</td><td class="text-right">' + (x.rate === undefined ? '' : fmt(x.rate, 2)) + '</td><td>' + esc(x.sat || '') + '</td><td class="text-right">' + (x.kg === null ? '<i>belum diisi</i>' : fmt(x.kg, 0)) + '</td>' + (sh ? '<td class="text-right">' + (x.kg === null ? '' : fmt(x.kg * r.m.berat, 0)) + '</td>' : '') + '<td>' + esc(x.note || '') + '</td></tr>';
                });
                $('#rcBody').html(h + '</tbody></table><p class="text-muted">Referensi: ' + esc(r.refs.prc) + '; Rate umum ' + esc(r.refs.rate) + '</p>'); $('#mdlRc').modal('show');
            }, 'json');
        });
    });
</script>
