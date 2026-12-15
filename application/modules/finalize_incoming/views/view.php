<?php
/* View / Hasil Finalize Incoming - mengikuti closedView() dan hasil() di mockup */
$e = function ($x) {
    return htmlspecialchars((string) $x);
};
$f = function ($x, $d = 2) {
    return number_format((float) $x, $d);
};
$closed = $ros['status_incoming'] === 'closed';
$nw = 0;
$ng = 0;
foreach ($coils as $c) {
    $nw += $c['net_weight'];
    $ng += $c['status_qc'] === 'NG' ? 1 : 0;
}
?>
<style>
    .ros-sum { display: flex; flex-wrap: wrap; gap: 10px; margin-bottom: 14px; }
    .ros-sum > div { flex: 1 1 170px; background: #fff; border: 1px solid #e3eaf0; border-top: 3px solid #3c8dbc; border-radius: 3px; padding: 8px 12px; }
    .ros-sum small { display: block; color: #777; font-size: 12px; }
    .ros-sum b { font-size: 17px; }
    .ros-sum .g { border-top-color: #00a65a; } .ros-sum .p { border-top-color: #605ca8; }
    .ros-step { border: 1px solid #e3eaf0; border-radius: 3px; margin: 14px 0; background: #fff; }
    .ros-step-h { padding: 9px 14px; background: #f4f8fb; border-bottom: 1px solid #e3eaf0; font-weight: 700; color: #2a6496; font-size: 15px; }
    .ros-step-b { padding: 12px 14px; }
    .ros-dl { display: grid; grid-template-columns: 160px 1fr; gap: 4px 12px; margin: 0; }
    .ros-dl dt { color: #666; font-weight: 400; } .ros-dl dd { margin: 0; font-weight: 600; }
    .num { text-align: right; white-space: nowrap; }
</style>

<div class="ros-sum">
    <div><small>Incoming Code</small><b><?= $e($ros['no_incoming'] ?: '-') ?></b></div>
    <div><small>Incoming Date</small><b><?= $ros['tgl_incoming'] ? date('d M Y', strtotime($ros['tgl_incoming'])) : '-' ?></b></div>
    <div class="g"><small>Nilai Persediaan</small><b>Rp <?= $f($closed ? $ros['nilai_incoming'] : array_sum(array_column($coils, 'nilai'))) ?></b></div>
    <div class="p"><small>Coil / Net Kg</small><b><?= count($coils) ?> / <?= $f($nw) ?></b></div>
</div>

<div class="box box-primary">
    <div class="box-header with-border">
        <h3 class="box-title">Incoming <?= $e($ros['no_incoming'] ?: '') ?> - <?= $e($ros['id']) ?></h3>
        <div class="pull-right">
            <a class="btn btn-default btn-sm" href="<?= base_url('finalize_incoming') ?>"><i class="fa fa-arrow-left"></i> Back</a>
            <?php if (!$closed && has_permission('Finalize_Incoming.Manage')) : ?>
                <a class="btn btn-success btn-sm" href="<?= base_url('finalize_incoming/proses/' . rawurlencode($ros['id'])) ?>"><i class="fa fa-check"></i> Finalize</a>
            <?php endif; ?>
            <a class="btn btn-info btn-sm" target="_blank" href="<?= base_url('incoming_from_ros/print_qr/' . rawurlencode($ros['id'])) ?>"><i class="fa fa-qrcode"></i> Print QR Label</a>
        </div>
    </div>
    <div class="box-body">
        <?php if ($closed) : ?>
            <div class="alert alert-success">
                ROS <b><?= $e($ros['id']) ?></b> sudah di-Finalize<?= $ros['finalized_date'] ? ' pada ' . date('d M Y H:i', strtotime($ros['finalized_date'])) : '' ?>.
                Kode incoming <b><?= $e($ros['no_incoming']) ?></b>. Data incoming ini dipakai untuk Pembayaran (Receive Invoice).
            </div>
        <?php else : ?>
            <div class="alert alert-info">Incoming ini masih <b>Submitted</b> dan menunggu Finalize.</div>
        <?php endif; ?>

        <div class="row">
            <div class="col-md-6">
                <div class="ros-step" style="margin-top:0">
                    <div class="ros-step-h">Informasi ROS</div>
                    <div class="ros-step-b">
                        <dl class="ros-dl">
                            <dt>ROS No.</dt><dd><a href="<?= base_url('ros/view/' . rawurlencode($ros['id'])) ?>" target="_blank"><?= $e($ros['id']) ?></a></dd>
                            <dt>PO / Letter No.</dt><dd><?= $e($ros['no_po']) ?></dd>
                            <dt>Supplier</dt><dd><?= $e($ros['nm_supplier']) ?></dd>
                            <dt>No. PIB</dt><dd><?= $e($ros['no_pengajuan_pib'] ?: '-') ?></dd>
                            <dt>Status QC</dt><dd>OK <?= count($coils) - $ng ?><?= $ng ? ' / NG ' . $ng : '' ?></dd>
                            <dt>No. Jurnal</dt><dd><?= $e($ros['no_jurnal_incoming'] ?: '-') ?></dd>
                        </dl>
                    </div>
                </div>
            </div>
            <div class="col-md-6">
                <div class="ros-step" style="margin-top:0">
                    <div class="ros-step-h">Penambahan Stok per Gudang</div>
                    <div class="ros-step-b">
                        <?php if (!$stok) : ?>
                            <p class="text-muted" style="margin:0">Belum ada (stok bertambah saat Finalize).</p>
                        <?php else : ?>
                            <table class="table table-bordered table-condensed" style="margin:0">
                                <thead><tr><th>Gudang</th><th class="num">Coil</th><th class="num">Qty Masuk (Kg)</th><th class="num">Nilai (Rp)</th></tr></thead>
                                <tbody>
                                    <?php foreach ($stok as $s) : ?>
                                        <tr><td><?= $e($s['nama_gudang'] ?: $s['id_gudang']) ?></td><td class="num"><?= (int) $s['coil'] ?></td><td class="num"><?= $f($s['kg']) ?></td><td class="num"><?= $f($s['nilai']) ?></td></tr>
                                    <?php endforeach; ?>
                                </tbody>
                            </table>
                        <?php endif; ?>
                    </div>
                </div>
            </div>
        </div>

        <?php if ($jurnal) : ?>
            <div class="ros-step">
                <div class="ros-step-h">Jurnal Incoming <?= $e($ros['no_jurnal_incoming']) ?> (JV007)</div>
                <div class="ros-step-b table-responsive">
                    <table class="table table-bordered table-condensed">
                        <thead><tr><th>No. Akun</th><th>Nama Akun</th><th>Keterangan</th><th class="num">Debet</th><th class="num">Kredit</th></tr></thead>
                        <tbody>
                            <?php foreach ($jurnal as $j) : ?>
                                <tr><td><?= $e($j['no_perkiraan']) ?></td><td><?= $e($j['nama_akun']) ?></td><td><?= $e($j['keterangan']) ?></td><td class="num"><?= $f($j['debet'], 0) ?></td><td class="num"><?= $f($j['kredit'], 0) ?></td></tr>
                            <?php endforeach; ?>
                        </tbody>
                        <tfoot><tr><th colspan="3" class="text-right">Total</th><th class="num"><?= $f(array_sum(array_column($jurnal, 'debet')), 0) ?></th><th class="num"><?= $f(array_sum(array_column($jurnal, 'kredit')), 0) ?></th></tr></tfoot>
                    </table>
                </div>
            </div>
        <?php endif; ?>

        <div class="ros-step">
            <div class="ros-step-h">Pack dan Gudang Tujuan</div>
            <div class="ros-step-b table-responsive">
                <table class="table table-bordered table-condensed">
                    <thead><tr><th>No</th><th>Pack Code</th><th>Materials</th><th class="num">Coil</th><th class="num">Total N.W. (Kg)</th><th class="num">Total G.W. (Kg)</th><th>Status QC</th><th>Dest. Warehouse</th></tr></thead>
                    <tbody>
                        <?php foreach ($packs as $i => $p) : ?>
                            <tr>
                                <td><?= $i + 1 ?></td><td><b><?= $e($p['pack']) ?></b></td><td><?= implode('<br>', array_map($e, array_keys($p['mats']))) ?></td>
                                <td class="num"><?= count($p['coils']) ?></td><td class="num"><?= $f($p['nw']) ?></td><td class="num"><?= $f($p['gw']) ?></td>
                                <td><span class="label label-success">OK <?= count($p['coils']) - $p['ng'] ?></span><?= $p['ng'] ? ' <span class="label label-danger">NG ' . $p['ng'] . '</span>' : '' ?></td>
                                <td><?= implode(', ', array_map($e, array_keys($p['gudang']))) ?></td>
                            </tr>
                        <?php endforeach; ?>
                    </tbody>
                </table>
            </div>
        </div>

        <div class="ros-step">
            <div class="ros-step-h">Detail per Coil</div>
            <div class="ros-step-b table-responsive">
                <table class="table table-bordered table-condensed">
                    <thead><tr><th>Product Name</th><th>No. Coil</th><th>Internal Code</th><th>Pack</th><th class="num">Net Weight</th><th class="num">Cost Book</th><th class="num">Nilai (Rp)</th><th>Status QC</th><th>Dest. Warehouse</th></tr></thead>
                    <tbody>
                        <?php foreach ($coils as $c) : ?>
                            <tr>
                                <td><?= $e($c['nm_material']) ?></td><td><?= $e($c['coil_no']) ?></td><td><small><?= $e($c['internal_code']) ?></small></td><td><?= $e($c['pack_no'] ?: '-') ?></td>
                                <td class="num"><?= $f($c['net_weight']) ?></td><td class="num"><?= $f($c['cost_book'], 4) ?></td><td class="num"><?= $f($c['nilai']) ?></td>
                                <td><span class="label label-<?= $c['status_qc'] === 'NG' ? 'danger' : 'success' ?>"><?= $e($c['status_qc']) ?></span><?= $closed && $c['status_qc'] === 'NG' ? ' <small>(Gudang NCR)</small>' : '' ?></td>
                                <td><?= $e($c['nama_gudang'] ?: '-') ?></td>
                            </tr>
                        <?php endforeach; ?>
                    </tbody>
                </table>
            </div>
        </div>
    </div>
</div>
