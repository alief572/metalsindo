<?php
/* Form Flow Process - mockup specs/ui-mockup/flow_process.html (Product Costing A3, 15 Des 2026) */
$e = function ($x) {
    return htmlspecialchars((string) $x);
};
$rows = $rows ?: [['cost_center' => '', 'proses' => '', 'cycletime' => '', 'man_power' => 1, 'kd_asset' => '']];
?>
<div class="box box-primary">
    <div class="box-header with-border"><h3 class="box-title">Flow Process <small><?= $e($m['nama']) ?></small></h3></div>
    <div class="box-body">
        <form id="frmFp" onsubmit="return false">
            <table class="table table-bordered table-condensed" style="max-width:1100px">
                <thead><tr><th width="40">No</th><th>Cost Centre/Area</th><th>Nama Proses *</th><th width="160">Cycletime (mnt/Kg) *</th><th width="110">Man Power</th><th>Machine</th><th width="50"></th></tr></thead>
                <tbody id="rowsFp"></tbody>
            </table>
            <button type="button" class="btn btn-warning btn-sm" id="addRow"><i class="fa fa-plus"></i> Add</button>
            <div style="margin:14px 0"><b>Total Cycletime:</b> <span id="totCt">0</span> mnt/Kg</div>
            <button type="button" class="btn btn-primary" id="btnSave"><i class="fa fa-save"></i> Save</button>
            <a href="<?= site_url('flow_process') ?>" class="btn btn-default">Batal</a>
        </form>
    </div>
</div>
<script>
    $(function () {
        var ID = <?= json_encode($m['id']) ?>;
        var MESIN = <?= json_encode(array_map(function ($a) { return ['k' => $a['kd_asset'], 'n' => $a['nm_asset']]; }, $mesin)) ?>;
        var R = <?= json_encode(array_map(function ($r) { return ['cc' => $r['cost_center'], 'proses' => $r['proses'], 'ct' => $r['cycletime'], 'mp' => $r['man_power'], 'asset' => $r['kd_asset']]; }, $rows)) ?>;
        function esc(s) { return $('<div>').text(s == null ? '' : s).html(); }
        function draw() {
            $('#rowsFp').html(R.map(function (r, i) {
                var opt = '<option value="">-- Machine --</option>' + MESIN.map(function (a) { return '<option value="' + esc(a.k) + '"' + (String(r.asset) === String(a.k) ? ' selected' : '') + '>' + esc(a.n) + '</option>'; }).join('');
                return '<tr><td>' + (i + 1) + '</td><td><input class="form-control input-sm" data-i="' + i + '" data-k="cc" value="' + esc(r.cc) + '"></td><td><input class="form-control input-sm" data-i="' + i + '" data-k="proses" value="' + esc(r.proses) + '"></td>' +
                    '<td><input type="number" step="any" min="0" class="form-control input-sm" data-i="' + i + '" data-k="ct" value="' + esc(r.ct) + '"></td><td><input type="number" min="1" class="form-control input-sm" data-i="' + i + '" data-k="mp" value="' + esc(r.mp) + '"></td>' +
                    '<td><select class="form-control input-sm" data-i="' + i + '" data-k="asset">' + opt + '</select></td><td><button type="button" class="btn btn-danger btn-xs" data-del="' + i + '"><i class="fa fa-times"></i></button></td></tr>';
            }).join('')); tot();
        }
        function tot() { var s = 0; R.forEach(function (r) { s += parseFloat(r.ct) || 0; }); $('#totCt').text(s.toFixed(4)); }
        draw();
        $('#frmFp').on('input change', '[data-i]', function () { R[+$(this).data('i')][$(this).data('k')] = this.value; tot(); });
        $('#addRow').on('click', function () { R.push({ cc: '', proses: '', ct: '', mp: 1, asset: '' }); draw(); });
        $('#frmFp').on('click', '[data-del]', function () { R.splice(+$(this).data('del'), 1); if (!R.length) { R.push({ cc: '', proses: '', ct: '', mp: 1, asset: '' }); } draw(); });
        $('#btnSave').on('click', function () {
            var ok = R.length && R.every(function (r) { return $.trim(r.proses) !== '' && r.ct !== '' && r.ct != null; });
            if (!ok) { swal('Gagal', 'Lengkapi Nama Proses dan Cycletime pada setiap baris.', 'warning'); return; }
            $.post(siteurl + 'flow_process/simpan', { id: ID, rows: R }, function (r) {
                if (r.status === 1) { swal({ title: 'Berhasil', text: r.pesan, type: 'success' }, function () { window.location.href = siteurl + 'flow_process'; }); }
                else { swal('Gagal', r.pesan, 'warning'); }
            }, 'json').fail(function () { swal('Error', 'Terjadi kesalahan, coba lagi.', 'error'); });
        });
    });
</script>
