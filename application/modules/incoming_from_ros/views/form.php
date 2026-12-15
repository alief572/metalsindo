<?php
/* Form Incoming dari ROS - mengikuti form() incoming di mockup specs/ui-mockup/assets/ros.js */
$e = function ($x) {
    return htmlspecialchars((string) $x);
};
$draft = $ros['status_incoming'] === 'saved';
$init = array_map(function ($c) {
    return [
        'id' => (string) $c['id'], 'coil_no' => $c['coil_no'], 'pack' => ($c['pack_no'] !== '' && $c['pack_no'] !== null) ? $c['pack_no'] : '(tanpa pack)',
        'mat' => $c['nm_material'], 'nw' => (float) $c['net_weight'], 'gw' => (float) $c['gross_weight'], 'len' => (float) $c['length_m'],
        'baby' => (int) $c['is_baby'], 'parent' => (string) $c['parent_coil_no'], 'id_gudang' => (int) $c['id_gudang'], 'status_qc' => $c['status_qc'] ?: 'OK',
    ];
}, $coils);
?>
<style>
    .ros-sum { display: flex; flex-wrap: wrap; gap: 10px; margin-bottom: 14px; }
    .ros-sum > div { flex: 1 1 170px; background: #fff; border: 1px solid #e3eaf0; border-top: 3px solid #3c8dbc; border-radius: 3px; padding: 8px 12px; }
    .ros-sum small { display: block; color: #777; font-size: 12px; }
    .ros-sum b { font-size: 17px; }
    .ros-sum .g { border-top-color: #00a65a; } .ros-sum .y { border-top-color: #f39c12; } .ros-sum .p { border-top-color: #605ca8; }
    .ros-step { border: 1px solid #e3eaf0; border-radius: 3px; margin: 14px 0; background: #fff; }
    .ros-step-h { padding: 9px 14px; background: #f4f8fb; border-bottom: 1px solid #e3eaf0; font-weight: 700; color: #2a6496; font-size: 15px; }
    .ros-step-h small { font-weight: 400; color: #888; float: right; margin-top: 3px; }
    .ros-step-b { padding: 12px 14px; }
    .ros-bar { position: sticky; bottom: 0; background: #fff; border-top: 1px solid #ddd; padding: 10px 14px; margin: 14px -10px -10px; z-index: 5; }
    .num { text-align: right; white-space: nowrap; }
    .ros-g3 { background: #e6f6ec !important; }
</style>

<div class="box box-primary">
    <div class="box-header with-border">
        <h3 class="box-title"><?= $draft ? 'Edit Draft Incoming' : 'Incoming Based on ROS' ?> - <?= $e($ros['id']) ?></h3>
    </div>
    <div class="box-body">
        <?php if ($ros['note_rev'] ?? '') : ?>
            <div class="alert alert-warning"><b>Dikembalikan dari Finalize (Revisi):</b> <?= nl2br($e($ros['note_rev'])) ?></div>
        <?php endif; ?>

        <div class="ros-sum" id="isum"></div>

        <form id="frmInc" onsubmit="return false;" autocomplete="off">
            <input type="hidden" name="no_ros" value="<?= $e($ros['id']) ?>">
            <div class="ros-step">
                <div class="ros-step-h">Informasi ROS <small>packing list otomatis tertarik dari ROS</small></div>
                <div class="ros-step-b">
                    <div class="row">
                        <div class="col-md-4 form-group"><label>Supplier</label><input class="form-control" readonly value="<?= $e($ros['nm_supplier']) ?>"></div>
                        <div class="col-md-4 form-group"><label>No. PO</label><input class="form-control" readonly value="<?= $e($ros['no_po']) ?>"></div>
                        <div class="col-md-4 form-group"><label>No. ROS</label><input class="form-control" readonly value="<?= $e($ros['id']) ?>">
                            <small class="text-muted">ROS Closed <?= $ros['closed_date'] ? date('d M Y', strtotime($ros['closed_date'])) : '-' ?></small></div>
                    </div>
                    <div class="row">
                        <div class="col-md-4 form-group"><label>Receipt Date <span class="text-danger">*</span></label>
                            <input type="date" name="tgl_incoming" id="tgl" class="form-control" max="<?= date('Y-m-d') ?>" value="<?= $e(($ros['tgl_incoming'] ?? '') ?: date('Y-m-d')) ?>"></div>
                        <div class="col-md-8 form-group"><label>Upload Document</label>
                            <input type="file" name="file_incoming" class="form-control" accept=".pdf,.jpg,.jpeg,.png,.xls,.xlsx,.doc,.docx">
                            <small class="text-muted"><?= ($ros['file_incoming'] ?? '') ? 'Tersimpan: <a href="' . base_url($ros['file_incoming']) . '" target="_blank">lihat dokumen</a>' : 'Opsional: surat jalan / foto penerimaan' ?></small></div>
                    </div>
                </div>
            </div>

            <div class="ros-step">
                <div class="ros-step-h">Gudang Tujuan per Pack <small>wajib semua coil terisi</small></div>
                <div class="ros-step-b">
                    <div style="margin-bottom:10px"><b>Assign All to Warehouse:</b>
                        <?php foreach ($gudang as $g) : ?>
                            <label style="margin-left:14px;font-weight:400"><input type="radio" name="all" class="gAll" value="<?= (int) $g['id_gudang'] ?>"> <?= $e($g['nama_gudang']) ?></label>
                        <?php endforeach; ?>
                    </div>
                    <div class="table-responsive" id="packw"></div>
                    <div class="text-muted" style="margin-top:6px">Klik <b>Detail</b> untuk melihat nomor coil dan mengubah <b>Status QC</b> (OK / NG) tiap coil.
                        Coil NG tetap dicatat; perlakuannya diputuskan di Finalize Incoming.</div>
                </div>
            </div>

            <div class="ros-bar">
                <a class="btn btn-default" href="<?= base_url('incoming_from_ros') ?>"><i class="fa fa-arrow-left"></i> Back</a>
                <button type="button" class="btn btn-primary btnSave" data-submit="0"><i class="fa fa-save"></i> Save Draft</button>
                <button type="button" class="btn btn-success btnSave" data-submit="1"><i class="fa fa-check"></i> Save &amp; Submit</button>
            </div>
        </form>
    </div>
</div>

<div class="modal fade" id="mdlPack" tabindex="-1">
    <div class="modal-dialog modal-lg">
        <div class="modal-content">
            <div class="modal-header"><button type="button" class="close" data-dismiss="modal">&times;</button><h4 class="modal-title" id="packTitle">Pack Detail</h4></div>
            <div class="modal-body table-responsive" id="packBody"></div>
            <div class="modal-footer"><button type="button" class="btn btn-default" data-dismiss="modal">Tutup</button></div>
        </div>
    </div>
</div>

<script>
    $(function () {
        var C = <?= json_encode($init) ?>;
        var G = <?= json_encode(array_map(function ($g) { return ['id' => (int) $g['id_gudang'], 'nm' => $g['nama_gudang']]; }, $gudang)) ?>;
        function fmt(v, d) { return (Number(v) || 0).toLocaleString('en-US', { minimumFractionDigits: d || 0, maximumFractionDigits: d || 0 }); }
        function esc(s) { return $('<div>').text(s == null ? '' : String(s)).html(); }

        function packs() {
            var p = {}, keys = [];
            $.each(C, function (i, c) {
                if (!p[c.pack]) { p[c.pack] = { code: c.pack, coils: [], nw: 0, gw: 0, mats: {} }; keys.push(c.pack); }
                p[c.pack].coils.push(c); p[c.pack].nw += c.nw; p[c.pack].gw += c.gw; p[c.pack].mats[c.mat] = 1;
            });
            keys.sort();
            return $.map(keys, function (k) { return p[k]; });
        }
        function isum() {
            var g = C.filter(function (c) { return c.id_gudang > 0; }).length, ng = C.filter(function (c) { return c.status_qc === 'NG'; }).length, nw = 0;
            $.each(C, function (i, c) { nw += c.nw; });
            $('#isum').html([['Coil', C.length, ''], ['Total N.W. (Kg)', fmt(nw, 2), 'p'], ['Gudang terisi', g + ' / ' + C.length + ' coil', g === C.length ? 'g' : 'y'], ['Coil QC NG', ng, ng ? 'y' : '']]
                .map(function (x) { return '<div class="' + x[2] + '"><small>' + x[0] + '</small><b>' + x[1] + '</b></div>'; }).join(''));
        }
        function draw() {
            var h = '<table class="table table-bordered table-condensed"><thead><tr><th>No</th><th>Pack Code</th><th>Materials</th><th class="num">Coil</th>' +
                '<th class="num">Total N.W. (Kg)</th><th class="num">Total G.W. (Kg)</th><th>Status QC</th><th>Detail</th><th class="ros-g3" style="min-width:210px">Dest. Warehouse</th></tr></thead><tbody>';
            $.each(packs(), function (i, p) {
                var gs = {}, ng = 0;
                $.each(p.coils, function (j, c) { gs[c.id_gudang] = 1; if (c.status_qc === 'NG') { ng++; } });
                var one = Object.keys(gs).length === 1 ? +Object.keys(gs)[0] : -1;
                var sel = '<select class="form-control input-sm gsel" data-pack="' + esc(p.code) + '"><option value="">-- Pilih Gudang --</option>' +
                    $.map(G, function (g) { return '<option value="' + g.id + '"' + (one === g.id ? ' selected' : '') + '>' + esc(g.nm) + '</option>'; }).join('') + '</select>' +
                    (one === -1 ? '<small class="text-orange">coil dalam pack ini beda gudang</small>' : '');
                h += '<tr><td>' + (i + 1) + '</td><td><b>' + esc(p.code) + '</b></td><td>' + $.map(Object.keys(p.mats), esc).join('<br>') + '</td><td class="num">' + p.coils.length + '</td>' +
                    '<td class="num">' + fmt(p.nw, 2) + '</td><td class="num">' + fmt(p.gw, 2) + '</td>' +
                    '<td><span class="label label-success">OK ' + (p.coils.length - ng) + '</span>' + (ng ? ' <span class="label label-danger">NG ' + ng + '</span>' : '') + '</td>' +
                    '<td><button type="button" class="btn btn-xs btn-info btnPk" data-pack="' + esc(p.code) + '">Detail</button></td><td>' + sel + '</td></tr>';
            });
            $('#packw').html(h + '</tbody></table>');
            isum();
        }

        $(document).on('change', '.gAll', function () {
            var v = +this.value;
            $.each(C, function (i, c) { c.id_gudang = v; });
            draw();
        });
        $(document).on('change', '.gsel', function () {
            var pk = String($(this).data('pack')), v = +this.value || 0;
            $.each(C, function (i, c) { if (c.pack === pk) { c.id_gudang = v; } });
            $('.gAll').prop('checked', false);
            draw();
        });
        $(document).on('click', '.btnPk', function () {
            var pk = String($(this).data('pack')), h = '<table class="table table-bordered table-condensed"><thead><tr><th>No</th><th>Coil No.</th><th>Material</th>' +
                '<th class="num">N.W. (Kg)</th><th class="num">G.W. (Kg)</th><th class="num">Length (M)</th><th>Dest. Warehouse</th><th width="110">Status QC</th></tr></thead><tbody>', n = 0;
            $.each(C, function (i, c) {
                if (c.pack !== pk) { return; }
                n++;
                var gd = G.filter(function (g) { return g.id === c.id_gudang; })[0];
                h += '<tr><td>' + n + '</td><td>' + esc(c.coil_no) + (c.baby ? ' <small>(baby)</small>' : '') + '</td><td>' + esc(c.mat) + '</td>' +
                    '<td class="num">' + fmt(c.nw, 2) + '</td><td class="num">' + fmt(c.gw, 2) + '</td><td class="num">' + fmt(c.len, 2) + '</td><td>' + (gd ? esc(gd.nm) : '-') + '</td>' +
                    '<td><select class="form-control input-sm qcsel" data-id="' + esc(c.id) + '"><option' + (c.status_qc === 'OK' ? ' selected' : '') + '>OK</option>' +
                    '<option' + (c.status_qc === 'NG' ? ' selected' : '') + '>NG</option></select></td></tr>';
            });
            $('#packTitle').text('Pack Detail - ' + pk);
            $('#packBody').html(h + '</tbody></table>');
            $('#mdlPack').modal('show');
        });
        $(document).on('change', '.qcsel', function () {
            var id = String($(this).data('id')), v = this.value;
            $.each(C, function (i, c) { if (c.id === id) { c.status_qc = v; } });
        });
        $('#mdlPack').on('hidden.bs.modal', draw);

        $('.btnSave').on('click', function () {
            var submit = $(this).data('submit') == 1;
            if (!$('#tgl').val()) { swal({ title: 'Notice', text: 'Receipt Date wajib diisi.', type: 'warning' }); return; }
            if (C.some(function (c) { return !(c.id_gudang > 0); })) { swal({ title: 'Gagal', text: 'Semua coil harus dipilih gudang tujuannya!', type: 'error' }); return; }
            swal({
                title: submit ? 'Save & Submit?' : 'Save Draft?',
                text: submit ? 'Incoming ROS akan diajukan ke Finalize Incoming dan tidak bisa diedit lagi di gudang.' : 'Data penerimaan disimpan sebagai draft.',
                type: 'warning', showCancelButton: true, confirmButtonText: 'Ya', cancelButtonText: 'Batal', closeOnConfirm: false, showLoaderOnConfirm: true
            }, function () {
                var fd = new FormData($('#frmInc')[0]);
                fd.append('submit', submit ? '1' : '0');
                fd.append('coils_json', JSON.stringify($.map(C, function (c) { return { id: c.id, id_gudang: c.id_gudang, status_qc: c.status_qc }; })));
                $.ajax({ url: siteurl + 'incoming_from_ros/save', type: 'POST', data: fd, processData: false, contentType: false, dataType: 'json' })
                    .done(function (res) {
                        if (res.status != 1) { swal({ title: 'Gagal', text: res.msg, type: 'error' }); return; }
                        swal({ title: 'Berhasil', text: res.msg + ' Lanjut ke halaman View untuk cetak QR Label / Packing List per gudang.', type: 'success' },
                            function () { window.location.href = siteurl + 'incoming_from_ros/view/' + encodeURIComponent(res.id); });
                    })
                    .fail(function () { swal({ title: 'Error', text: 'Terjadi kesalahan saat menyimpan.', type: 'error' }); });
            });
        });

        draw();
    });
</script>
