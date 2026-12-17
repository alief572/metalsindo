<?php /* Report Costing Detail - mockup report_costing.html */ ?>
<div class="box box-primary">
    <div class="box-header with-border"><h3 class="box-title">Report Costing Detail</h3></div>
    <div class="box-body">
        <div class="form-inline" style="margin-bottom:10px">
            <label>Material &nbsp;</label>
            <select id="selMat" class="form-control" style="min-width:420px"><option value="">-- pilih material yang sudah dihitung --</option>
                <?php foreach ($mats as $m) : ?><option value="<?= htmlspecialchars($m['id']) ?>"><?= htmlspecialchars($m['nama'] . ' (' . $m['bentuk'] . ')') ?></option><?php endforeach; ?></select>
            <button type="button" id="btnPrint" class="btn btn-default" style="display:none" onclick="window.print()"><i class="fa fa-print"></i> Print</button>
        </div>
        <?php if (!$mats) : ?><div class="callout callout-warning">Belum ada material yang dihitung. Jalankan Update Costing di menu Product Costing.</div><?php endif; ?>
        <div id="rpt"></div>
    </div>
</div>
<script>
    $(function () {
        if ($.fn.select2) { $('#selMat').select2({ width: '420px' }); }
        function esc(s) { return $('<div>').text(s == null ? '' : s).html(); }
        function fmt(n, d) { return n === null || n === undefined ? '-' : Number(n).toLocaleString('en-US', { minimumFractionDigits: d || 0, maximumFractionDigits: d || 0 }); }
        $('#selMat').on('change', function () {
            var id = $(this).val(); if (!id) { $('#rpt').html(''); $('#btnPrint').hide(); return; }
            $.post(siteurl + 'report_costing/rincian', { id: id }, function (r) {
                if (!r.m) { return; }
                if (!r.c) { $('#rpt').html('<div class="callout callout-warning">' + esc(r.pesan) + '</div>'); $('#btnPrint').hide(); return; }
                var sh = r.m.bentuk === 'Sheet';
                var h = '<h4>' + esc(r.m.nama) + '</h4><p>Bentuk: ' + esc(r.m.bentuk) + ' | Tipe: ' + esc(r.m.tipe) + (sh ? ' | Berat/Sheet: ' + fmt(r.m.berat, 3) + ' Kg' : '') + ' | Dihitung: ' + esc(r.c.tgl) + '</p>';
                h += '<table class="table table-bordered table-condensed"><thead><tr><th>Komponen</th><th class="text-right">Rate</th><th>Satuan</th><th class="text-right">Rp/Kg</th>' + (sh ? '<th class="text-right">Rp/Sheet</th>' : '') + '<th>Keterangan</th></tr></thead><tbody>';
                $.each(r.rows, function (i, x) {
                    h += '<tr' + (x.bold ? ' style="font-weight:bold"' : '') + '><td>' + esc(x.lab) + '</td><td class="text-right">' + (x.rate === undefined ? '' : fmt(x.rate, 2)) + '</td><td>' + esc(x.sat || '') + '</td><td class="text-right">' + (x.kg === null ? '<i>belum diisi</i>' : fmt(x.kg, 0)) + '</td>' + (sh ? '<td class="text-right">' + (x.kg === null ? '' : fmt(x.kg * r.m.berat, 0)) + '</td>' : '') + '<td>' + esc(x.note || '') + '</td></tr>';
                });
                h += '</tbody></table><p class="text-muted">Referensi: ' + esc(r.refs.prc) + '; Rate umum ' + esc(r.refs.rate) + '</p>';
                $('#rpt').html(h); $('#btnPrint').show();
            }, 'json');
        });
    });
</script>
