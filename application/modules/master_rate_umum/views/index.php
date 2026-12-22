<?php
/* Master Rate Umum - mengikuti mockup specs/ui-mockup/master_rate_umum.html (Product Costing Tahap A1, 15 Des 2026) */
$e = function ($x) {
    return htmlspecialchars((string) $x);
};
$aktif = null;
foreach ($versi as $v) {
    if ((int) $v['aktif'] === 1) {
        $aktif = $v;
        break;
    }
}
?>
<style>
    .mru .num { text-align: right; white-space: nowrap; }
    .mru table th, #mdlRate table th { background: #f4f6f9; color: #333; }
    #frmRate input[type=number] { text-align: right; width: 140px; }
</style>

<div class="box box-primary mru">
    <div class="box-header with-border">
        <h3 class="box-title">Master Rate Umum</h3>
        <div class="pull-right">
            Versi aktif: <b>v<?= $aktif ? $e($aktif['ver']) : '-' ?></b>
            <?php if ($aktif) : ?>&middot; Last update <?= date('d-m-Y', strtotime($aktif['tgl'])) ?> oleh <?= $e($aktif['created_by']) ?><?php endif; ?>
            <?php if ($can_manage && $aktif) : ?>
                <button type="button" class="btn btn-success btn-sm" id="btnEdit" style="margin-left:10px"><i class="fa fa-pencil"></i> Ubah (versi baru)</button>
            <?php endif; ?>
        </div>
    </div>
    <div class="box-body">
        <div id="rateAktif"></div>
        <h4 style="margin-top:22px">Riwayat Versi</h4>
        <table class="table table-bordered table-striped" style="max-width:900px">
            <thead><tr>
                <th>Versi</th><th>Tanggal</th><th>Update By</th>
                <?php foreach ($tipe as $k => $lbl) : ?><th class="num">Total <?= $e($lbl) ?> (Rp/Kg)</th><?php endforeach; ?>
                <th>Aksi</th>
            </tr></thead>
            <tbody id="hist"></tbody>
        </table>
        <div class="callout callout-info" style="margin-top:14px">
            Rate dipecah per tipe material: costing material <b>Non Ferrous</b> memakai kolom Non Ferrous, material <b>Ferrous</b> memakai kolom Ferrous (tipe dari Master Material Level 2).
            Setiap simpan menghasilkan <b>versi baru</b> untuk kedua kolom (riwayat dipertahankan, versi terbaru aktif). Nilai rate diinput; perhitungan asalnya dilakukan di luar sistem.
            Rate kosong (-) = 0, belum ditentukan. Setelah rate berubah, klik <b>Update Costing</b> di Product Costing untuk menghitung ulang. Logistic Cost tidak termasuk.
        </div>
    </div>
</div>

<div class="modal fade" id="mdlRate" tabindex="-1"><div class="modal-dialog modal-lg"><div class="modal-content">
    <div class="modal-header"><button type="button" class="close" data-dismiss="modal">&times;</button><h4 class="modal-title" id="mdlTtl"></h4></div>
    <div class="modal-body" id="mdlBody"></div>
</div></div></div>

<script>
    $(function () {
        var EL = <?= json_encode(array_map(function ($x) {
            return ['k' => $x[0], 'lbl' => $x[1], 'sat' => $x[2], 'rumus' => $x[3]];
        }, $el)) ?>;
        var TP = <?= json_encode(array_map(function ($k, $l) {
            return ['k' => $k, 'lbl' => $l];
        }, array_keys($tipe), array_values($tipe))) ?>;
        var VS = <?= json_encode($versi) ?>;
        var A = VS.filter(function (x) { return +x.aktif === 1; })[0] || null;
        function esc(s) { return $('<div>').text(s == null ? '' : s).html(); }
        function fmt(n, d) { return Number(n).toLocaleString('en-US', { minimumFractionDigits: d || 0, maximumFractionDigits: d || 0 }); }
        function show(x, sat) { return !+x ? '-' : fmt(x, sat === '%' ? 2 : 0) + (sat === '%' ? ' %' : ''); }
        function total(v, t) { var s = 0; EL.forEach(function (e) { if (e.sat === 'Rp/Kg') { s += +v[t][e.k] || 0; } }); return s; }
        function tabel(v) {
            var h = '<table class="table table-bordered" style="max-width:900px"><thead><tr><th rowspan="2">Element Costing</th><th rowspan="2">Satuan</th><th rowspan="2">Formula</th>' +
                TP.map(function (t) { return '<th class="text-center">' + esc(t.lbl) + '</th>'; }).join('') + '</tr><tr>' +
                TP.map(function () { return '<th class="text-center">Rate Costing</th>'; }).join('') + '</tr></thead><tbody>';
            EL.forEach(function (e) {
                h += '<tr><td>' + esc(e.lbl) + '</td><td>' + esc(e.sat) + '</td><td><small>' + esc(e.rumus) + '</small></td>' +
                    TP.map(function (t) { return '<td class="num"><b>' + show(v[t.k][e.k], e.sat) + '</b></td>'; }).join('') + '</tr>';
            });
            return h + '</tbody><tfoot><tr><td colspan="3" class="text-right"><b>TOTAL</b> <small>(elemen Rp/Kg)</small></td>' +
                TP.map(function (t) { return '<td class="num"><b>' + fmt(total(v, t.k)) + '</b></td>'; }).join('') + '</tr></tfoot></table>';
        }
        if (A) { $('#rateAktif').html(tabel(A.v)); } else { $('#rateAktif').html('<div class="alert alert-warning">Belum ada versi rate.</div>'); }
        $('#hist').html(VS.map(function (v) {
            return '<tr><td>v' + v.ver + (+v.aktif === 1 ? ' <span class="label label-success">Aktif</span>' : '') + '</td><td>' + esc(v.tgl.split('-').reverse().join('-')) + '</td><td>' + esc(v.created_by) + '</td>' +
                TP.map(function (t) { return '<td class="num">' + fmt(total(v.v, t.k)) + '</td>'; }).join('') +
                '<td><button type="button" class="btn btn-xs btn-warning btnLihat" data-id="' + v.id + '" title="Lihat rate versi ini"><i class="fa fa-eye"></i></button></td></tr>';
        }).join(''));
        $(document).on('click', '.btnLihat', function () {
            var v = VS.filter(function (x) { return +x.id === +$(this).data('id'); }.bind(this))[0];
            $('#mdlTtl').text('Master Rate Umum v' + v.ver + ' (' + v.tgl.split('-').reverse().join('-') + ')');
            $('#mdlBody').html(tabel(v.v)); $('#mdlRate').modal('show');
        });
        $('#btnEdit').on('click', function () {
            $('#mdlTtl').text('Ubah Master Rate Umum (versi v' + (A.ver + 1) + ')');
            var h = '<form id="frmRate"><table class="table table-bordered"><thead><tr><th>Element Costing</th><th>Satuan</th>' + TP.map(function (t) { return '<th>' + esc(t.lbl) + '</th>'; }).join('') + '</tr></thead><tbody>';
            EL.forEach(function (e) {
                h += '<tr><td>' + esc(e.lbl) + '</td><td>' + esc(e.sat) + '</td>' + TP.map(function (t) {
                    return '<td><input type="number" step="any" min="0" class="form-control input-sm rin" name="rate[' + t.k + '][' + e.k + ']" value="' + (+A.v[t.k][e.k] || 0) + '" data-t="' + t.k + '" data-k="' + e.k + '" data-sat="' + e.sat + '"></td>';
                }).join('') + '</tr>';
            });
            h += '</tbody><tfoot><tr><td colspan="2" class="text-right"><b>TOTAL</b> <small>(Rp/Kg)</small></td>' + TP.map(function (t) { return '<td class="num"><b id="tot_' + t.k + '"></b></td>'; }).join('') + '</tr></tfoot></table>' +
                '<p class="text-muted">Isi 0 untuk rate yang belum ditentukan.</p><button type="submit" class="btn btn-primary"><i class="fa fa-save"></i> Save (versi baru)</button></form>';
            $('#mdlBody').html(h);
            var hit = function () { TP.forEach(function (t) { var s = 0; $('.rin[data-t="' + t.k + '"][data-sat="Rp/Kg"]').each(function () { s += parseFloat(this.value) || 0; }); $('#tot_' + t.k).text(fmt(s)); }); };
            $('#frmRate').on('input', hit); hit();
            $('#frmRate').on('submit', function (ev) {
                ev.preventDefault();
                var data = $(this).serialize();
                swal({ title: 'Simpan versi baru?', text: 'Master Rate Umum (Non Ferrous dan Ferrous) akan disimpan sebagai versi baru.', type: 'warning', showCancelButton: true, confirmButtonText: 'Ya, Simpan', cancelButtonText: 'Batal', closeOnConfirm: false },
                    function (ok) {
                        if (!ok) { return; }
                        $.post(siteurl + 'master_rate_umum/simpan', data, function (r) {
                            if (r.status === 1) { swal({ title: 'Berhasil', text: r.pesan, type: 'success' }, function () { location.reload(); }); }
                            else { swal('Gagal', r.pesan, 'warning'); }
                        }, 'json').fail(function () { swal('Error', 'Terjadi kesalahan, coba lagi.', 'error'); });
                    });
            });
            $('#mdlRate').modal('show');
        });
    });
</script>
