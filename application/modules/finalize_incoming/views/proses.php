<?php
/* Finalize Incoming - mengikuti modal fin() di mockup specs/ui-mockup/assets/ros.js */
$e = function ($x) {
    return htmlspecialchars((string) $x);
};
$f = function ($x, $d = 2) {
    return number_format((float) $x, $d);
};
$nw = 0;
$total = 0;
$per_mat = [];
foreach ($coils as $c) {
    $nw += $c['net_weight'];
    $total += $c['nilai'];
    $per_mat[$c['nm_barang']] = ($per_mat[$c['nm_barang']] ?? 0) + $c['nilai'];
}
$tpl1 = $jurnal_tpl[1] ?? ['coa' => '?', 'nama' => 'belum ada di template JV007'];
$tpl2 = $jurnal_tpl[2] ?? ['coa' => '?', 'nama' => 'belum ada di template JV007'];
$min_tgl = $ros['closed_date'] ? substr($ros['closed_date'], 0, 10) : '';
?>
<style>
    .ros-sum { display: flex; flex-wrap: wrap; gap: 10px; margin-bottom: 14px; }
    .ros-sum > div { flex: 1 1 170px; background: #fff; border: 1px solid #e3eaf0; border-top: 3px solid #3c8dbc; border-radius: 3px; padding: 8px 12px; }
    .ros-sum small { display: block; color: #777; font-size: 12px; }
    .ros-sum b { font-size: 17px; }
    .ros-sum .g { border-top-color: #00a65a; } .ros-sum .p { border-top-color: #605ca8; } .ros-sum .y { border-top-color: #f39c12; }
    .ros-step { border: 1px solid #e3eaf0; border-radius: 3px; margin: 14px 0; background: #fff; }
    .ros-step-h { padding: 9px 14px; background: #f4f8fb; border-bottom: 1px solid #e3eaf0; font-weight: 700; color: #2a6496; font-size: 15px; }
    .ros-step-h small { font-weight: 400; color: #777; margin-left: 8px; font-size: 12px; }
    .ros-step-b { padding: 12px 14px; }
    .ros-dl { display: grid; grid-template-columns: 150px 1fr; gap: 4px 12px; margin: 0; }
    .ros-dl dt { color: #666; font-weight: 400; } .ros-dl dd { margin: 0; font-weight: 600; }
    .num { text-align: right; white-space: nowrap; }
    tr.pack-row { cursor: pointer; } tr.pack-row:hover { background: #eef6fb; }
    tr.coil-ng td { background: #fdecea; }
</style>

<?php if ($ros['status_payment'] !== 'close') : ?>
    <div class="callout callout-warning" style="margin-bottom:12px">
        <b>Pembayaran ROS Import belum lunas</b> (status <i>Proses Payment</i>). Finalize <b>tidak diblokir</b>; pembayaran PIB berjalan paralel dengan penerimaan barang.
    </div>
<?php endif; ?>

<div class="ros-sum">
    <div><small>Total Coil</small><b><?= count($coils) ?></b></div>
    <div class="p"><small>Total N.W. (Kg)</small><b><?= $f($nw) ?></b></div>
    <div class="g"><small>Total Nilai Inventory</small><b>Rp <?= $f($total) ?></b></div>
    <div class="y"><small>Coil QC NG</small><b id="jmlNg">0</b></div>
</div>

<div class="box box-primary">
    <div class="box-header with-border">
        <h3 class="box-title">Finalize Incoming - <?= $e($ros['id']) ?></h3>
        <div class="pull-right">
            <a class="btn btn-default btn-sm" href="<?= base_url('finalize_incoming') ?>"><i class="fa fa-arrow-left"></i> Back</a>
        </div>
    </div>
    <div class="box-body">
        <div class="row">
            <div class="col-md-7">
                <div class="ros-step" style="margin-top:0">
                    <div class="ros-step-h">Informasi ROS</div>
                    <div class="ros-step-b">
                        <dl class="ros-dl">
                            <dt>ROS No.</dt><dd><a href="<?= base_url('ros/view/' . rawurlencode($ros['id'])) ?>" target="_blank"><?= $e($ros['id']) ?></a></dd>
                            <dt>PO / Letter No.</dt><dd><?= $e($ros['no_po']) ?></dd>
                            <dt>Supplier</dt><dd><?= $e($ros['nm_supplier']) ?></dd>
                            <dt>No. PIB</dt><dd><?= $e($ros['no_pengajuan_pib'] ?: '-') ?></dd>
                            <dt>Receipt Date gudang</dt><dd><?= $ros['tgl_incoming'] ? date('d M Y', strtotime($ros['tgl_incoming'])) : '-' ?></dd>
                            <dt>Submitted</dt><dd><?= $ros['submitted_date'] ? date('d M Y H:i', strtotime($ros['submitted_date'])) : '-' ?></dd>
                        </dl>
                    </div>
                </div>
            </div>
            <div class="col-md-5">
                <div class="ros-step" style="margin-top:0">
                    <div class="ros-step-h">Tanggal Incoming</div>
                    <div class="ros-step-b">
                        <label>Incoming Date <span class="text-danger">*</span></label>
                        <input type="date" id="tglIncoming" class="form-control" value="<?= $e($ros['tgl_incoming'] ?: date('Y-m-d')) ?>" min="<?= $e($min_tgl) ?>" max="<?= date('Y-m-d') ?>">
                        <p class="help-block">Tanggal ini menjadi tanggal stok masuk dan tanggal jurnal.</p>
                    </div>
                </div>
            </div>
        </div>

        <div class="ros-step">
            <div class="ros-step-h">Pack dan Gudang Tujuan<small>Klik pack untuk melihat coil. Periksa / ubah Status QC: coil NG tidak menambah stok bebas (masuk Gudang NCR).</small></div>
            <div class="ros-step-b table-responsive">
                <table class="table table-bordered table-condensed" id="tblPack">
                    <thead><tr><th>No</th><th>Pack Code</th><th>Materials</th><th class="num">Coil</th><th class="num">Total N.W. (Kg)</th><th class="num">Total G.W. (Kg)</th><th>Status QC</th><th>Dest. Warehouse</th></tr></thead>
                    <tbody>
                        <?php foreach ($packs as $i => $p) : $pk = 'pk' . $i; ?>
                            <tr class="pack-row" data-pk="<?= $pk ?>">
                                <td><i class="fa fa-caret-right"></i> <?= $i + 1 ?></td><td><b><?= $e($p['pack']) ?></b></td><td><?= implode('<br>', array_map($e, array_keys($p['mats']))) ?></td>
                                <td class="num"><?= count($p['coils']) ?></td><td class="num"><?= $f($p['nw']) ?></td><td class="num"><?= $f($p['gw']) ?></td>
                                <td class="qc-pack" data-pk="<?= $pk ?>"></td>
                                <td><?= implode(', ', array_map($e, array_keys($p['gudang']))) ?></td>
                            </tr>
                            <tr class="pack-detail" id="<?= $pk ?>" style="display:none">
                                <td colspan="8" style="background:#fafcfe">
                                    <table class="table table-condensed table-bordered" style="margin:0">
                                        <thead><tr><th>Product Name</th><th>No. Coil</th><th>Internal Code</th><th class="num">N.W. (Kg)</th><th class="num">G.W. (Kg)</th><th class="num">Length</th><th class="num">Cost Book</th><th class="num">Nilai (Rp)</th><th>Dest. Warehouse</th><th style="width:110px">Status QC</th></tr></thead>
                                        <tbody>
                                            <?php foreach ($p['coils'] as $c) : ?>
                                                <tr class="<?= $c['status_qc'] === 'NG' ? 'coil-ng' : '' ?>">
                                                    <td><?= $e($c['nm_material']) ?></td><td><?= $e($c['coil_no']) ?><?= $c['is_baby'] ? ' <small>(baby)</small>' : '' ?></td>
                                                    <td><small><?= $e($c['internal_code']) ?></small></td>
                                                    <td class="num"><?= $f($c['net_weight']) ?></td><td class="num"><?= $f($c['gross_weight']) ?></td><td class="num"><?= $f($c['length_m']) ?></td>
                                                    <td class="num"><?= $f($c['cost_book'], 4) ?></td><td class="num"><?= $f($c['nilai']) ?></td>
                                                    <td><?= $e($c['nama_gudang'] ?: '-') ?></td>
                                                    <td>
                                                        <select class="form-control input-sm sel-qc" data-id="<?= (int) $c['id'] ?>" data-pk="<?= $pk ?>">
                                                            <option value="OK"<?= $c['status_qc'] !== 'NG' ? ' selected' : '' ?>>OK</option>
                                                            <option value="NG"<?= $c['status_qc'] === 'NG' ? ' selected' : '' ?>>NG</option>
                                                        </select>
                                                    </td>
                                                </tr>
                                            <?php endforeach; ?>
                                        </tbody>
                                    </table>
                                </td>
                            </tr>
                        <?php endforeach; ?>
                    </tbody>
                </table>
            </div>
        </div>

        <div class="ros-step">
            <div class="ros-step-h">Pratinjau Jurnal Incoming (JV007)<small>nilai = berat bersih x cost book ROS, dibulatkan ke rupiah</small></div>
            <div class="ros-step-b table-responsive">
                <table class="table table-bordered table-condensed">
                    <thead><tr><th>No. Akun</th><th>Nama Akun</th><th>Keterangan</th><th class="num">Debet</th><th class="num">Kredit</th></tr></thead>
                    <tbody>
                        <?php $tot = 0; foreach ($per_mat as $nm => $v) : $v = round($v); $tot += $v; ?>
                            <tr><td><?= $e($tpl1['coa']) ?></td><td><?= $e($tpl1['nama']) ?></td><td><?= $e($nm) ?></td><td class="num"><?= $f($v, 0) ?></td><td class="num">0</td></tr>
                        <?php endforeach; ?>
                        <tr><td><?= $e($tpl2['coa']) ?></td><td><?= $e($tpl2['nama']) ?></td><td>In Transit ROS <?= $e($ros['id']) ?></td><td class="num">0</td><td class="num"><?= $f($tot, 0) ?></td></tr>
                    </tbody>
                    <tfoot><tr><th colspan="3" class="text-right">Total</th><th class="num"><?= $f($tot, 0) ?></th><th class="num"><?= $f($tot, 0) ?></th></tr></tfoot>
                </table>
            </div>
        </div>

        <div class="text-right">
            <button type="button" class="btn btn-success" id="btnFinalize"><i class="fa fa-check"></i> Finalize</button>
            <a class="btn btn-default" href="<?= base_url('finalize_incoming') ?>">Batal</a>
        </div>
    </div>
</div>

<script>
    $(function () {
        var noRos = <?= json_encode($ros['id']) ?>;
        function hitungQc() {
            var ng = $('.sel-qc').filter(function () { return $(this).val() === 'NG'; }).length;
            $('#jmlNg').text(ng);
            $('.qc-pack').each(function () {
                var pk = $(this).data('pk'), sel = $('.sel-qc[data-pk="' + pk + '"]'), n = sel.filter(function () { return $(this).val() === 'NG'; }).length;
                $(this).html('<span class="label label-success">OK ' + (sel.length - n) + '</span>' + (n ? ' <span class="label label-danger">NG ' + n + '</span>' : ''));
            });
            $('.sel-qc').each(function () { $(this).closest('tr').toggleClass('coil-ng', $(this).val() === 'NG'); });
        }
        hitungQc();
        $('.sel-qc').on('change', hitungQc);
        $('.pack-row').on('click', function () {
            $('#' + $(this).data('pk')).toggle();
            $(this).find('.fa').toggleClass('fa-caret-right fa-caret-down');
        });
        $('#btnFinalize').on('click', function () {
            var tgl = $('#tglIncoming').val();
            if (!tgl) { swal({ title: 'Incoming Date wajib', text: 'Isi tanggal incoming.', type: 'warning' }); return; }
            var qc = $('.sel-qc').map(function () { return { id: $(this).data('id'), status_qc: $(this).val() }; }).get();
            swal({
                title: 'Finalize Incoming?', text: 'Stok, jurnal, dan data incoming untuk ROS ' + noRos + ' akan diproses. Tindakan ini tidak bisa dibatalkan dari layar.',
                type: 'warning', showCancelButton: true, confirmButtonText: 'Ya, Finalize!', cancelButtonText: 'Batal', closeOnConfirm: false, showLoaderOnConfirm: true
            }, function () {
                $.post(siteurl + 'finalize_incoming/finalize', { no_ros: noRos, tgl_incoming: tgl, qc_json: JSON.stringify(qc) }, function (res) {
                    if (res.status == 1) {
                        swal({ title: 'Finalize Incoming berhasil', text: res.msg, type: 'success' }, function () {
                            window.location.href = siteurl + 'finalize_incoming/view/' + encodeURIComponent(noRos);
                        });
                    } else {
                        swal({ title: 'Gagal', text: res.msg, type: 'error' });
                    }
                }, 'json').fail(function () { swal({ title: 'Error', text: 'Terjadi kesalahan saat Finalize.', type: 'error' }); });
            });
        });
    });
</script>
