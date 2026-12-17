<?php
/* View Incoming dari ROS - mengikuti view() incoming di mockup */
$e = function ($x) {
    return htmlspecialchars((string) $x);
};
$f = function ($x, $d = 2) {
    return number_format((float) $x, $d);
};
$st = $ros['status_incoming'] ?: 'open';
$label = ['open' => 'Open', 'saved' => 'Saved (Draft)', 'submitted' => 'Submitted (lama, belum diproses)', 'closed' => 'Closed (stok + jurnal)'];
$lokal = ($ros['tipe_po'] ?? 'Import') === 'Lokal';
$adaSheet = false;
$totSheet = 0;
foreach ($coils as $c) {
    if ($c['sheet']) {
        $adaSheet = true;
        $totSheet += (int) $c['qty_sheet'];
    }
}
$nw = 0;
$gw = 0;
$ng = 0;
foreach ($coils as $c) {
    $nw += $c['net_weight'];
    $gw += $c['gross_weight'];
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
    .ros-dl { display: grid; grid-template-columns: 170px 1fr; gap: 4px 12px; margin: 0; }
    .ros-dl dt { color: #666; font-weight: 400; } .ros-dl dd { margin: 0; font-weight: 600; }
    .num { text-align: right; white-space: nowrap; }
</style>

<div class="ros-sum">
    <?php if ($st === 'closed') : ?><div class="g"><small>Incoming Code</small><b><?= $e($ros['no_incoming']) ?></b></div><?php endif; ?>
    <div><small>Pack</small><b><?= count($packs) ?></b></div>
    <div><small>Total N.W. (Kg)</small><b><?= $f($nw) ?></b></div>
    <div class="p"><small>Total G.W. (Kg)</small><b><?= $f($gw) ?></b></div>
    <div class="g"><small>Status QC</small><b>OK <?= count($coils) - $ng ?><?= $ng ? ' / NG ' . $ng : '' ?></b></div>
    <?php if ($adaSheet) : ?><div class="g"><small>Total Lembar (Sheet)</small><b><?= number_format($totSheet) ?></b></div><?php endif; ?>
</div>

<div class="box box-primary">
    <div class="box-header with-border">
        <h3 class="box-title">View Incoming - <?= $e($ros['id']) ?><?= $st === 'closed' ? ' (' . $e($ros['no_incoming']) . ')' : '' ?> <small><?= $lokal ? 'PO Lokal' : 'PO Import' ?></small></h3>
        <div class="pull-right">
            <a class="btn btn-default btn-sm" href="<?= base_url('incoming_from_ros') ?>"><i class="fa fa-arrow-left"></i> Back</a>
            <?php if (in_array($st, ['open', 'saved', 'submitted'], true) && has_permission('Incoming_From_ROS.Manage')) : ?>
                <a class="btn btn-warning btn-sm" href="<?= base_url('incoming_from_ros/form/' . rawurlencode($ros['id'])) ?>"><i class="fa fa-pencil"></i> <?= $st === 'open' ? 'Incoming' : 'Edit Draft' ?></a>
            <?php endif; ?>
            <a class="btn btn-info btn-sm" target="_blank" href="<?= base_url('incoming_from_ros/print_qr/' . rawurlencode($ros['id'])) ?>"><i class="fa fa-qrcode"></i> Print QR Label</a>
            <a class="btn btn-info btn-sm" target="_blank" href="<?= base_url('incoming_from_ros/print_pl/' . rawurlencode($ros['id'])) ?>"><i class="fa fa-print"></i> Print PL by Warehouse</a>
        </div>
    </div>
    <div class="box-body">
        <?php if ($ros['note_rev'] ?? '') : ?>
            <div class="alert alert-warning"><b>Catatan revisi:</b> <?= nl2br($e($ros['note_rev'])) ?></div>
        <?php endif; ?>
        <?php if ($st === 'closed') : ?>
            <div class="alert alert-success">ROS <b><?= $e($ros['id']) ?></b> selesai diterima. Kode incoming <b><?= $e($ros['no_incoming']) ?></b>, tersedia untuk Receive Invoice (tipe Incoming).
                Data tidak dapat diubah; bila ada kesalahan buat <b>Berita Acara</b>.</div>
        <?php elseif ($st === 'saved') : ?>
            <div class="alert alert-info">Draft tersimpan. Stok dan jurnal belum terbentuk sampai <b>Submit</b>.</div>
        <?php endif; ?>
        <div class="ros-step" style="margin-top:0">
            <div class="ros-step-h">Informasi Penerimaan</div>
            <div class="ros-step-b">
                <dl class="ros-dl">
                    <dt>No. PO</dt><dd><?= $e($ros['no_po']) ?></dd>
                    <dt>Supplier</dt><dd><?= $e($ros['nm_supplier']) ?></dd>
                    <dt>No. ROS</dt><dd><a href="<?= base_url('ros/view/' . rawurlencode($ros['id'])) ?>" target="_blank"><?= $e($ros['id']) ?></a></dd>
                    <dt>Receipt Date</dt><dd><?= !empty($ros['tgl_incoming']) ? date('d M Y', strtotime($ros['tgl_incoming'])) : '-' ?></dd>
                    <dt>Dokumen Incoming</dt><dd><?= !empty($ros['file_incoming']) ? '<a href="' . base_url($ros['file_incoming']) . '" target="_blank">lihat dokumen</a>' : '-' ?></dd>
                    <dt>Status</dt><dd><?= $label[$st] ?? $e($st) ?><?= !empty($ros['submitted_date']) ? ' <small>(submit ' . date('d M Y H:i', strtotime($ros['submitted_date'])) . ')</small>' : '' ?></dd>
                </dl>
            </div>
        </div>

        <div class="ros-step">
            <div class="ros-step-h">Pack dan Gudang Tujuan</div>
            <div class="ros-step-b table-responsive">
                <table class="table table-bordered table-condensed">
                    <thead><tr><th>No</th><th>Pack Code</th><th>Materials</th><th>Nomor Lot</th><th class="num">Isi Pack</th><th>Customer</th><th class="num">Total N.W. (Kg)</th><th class="num">Total G.W. (Kg)</th><?= $adaSheet ? '<th class="num">Qty Sheet</th>' : '' ?><th>Status QC</th><th>Dest. Warehouse</th></tr></thead>
                    <tbody>
                        <?php foreach ($packs as $i => $p) : ?>
                            <tr>
                                <td><?= $i + 1 ?></td><td><b><?= $e($p['pack']) ?></b></td><td><?= implode('<br>', array_map($e, array_keys($p['mats']))) ?></td>
                                <td><?= $p['lot'] !== '' ? '<b>' . $e($p['lot']) . '</b>' : '<i>belum diisi</i>' ?></td>
                                <td class="num"><?= count($p['coils']) ?></td><td><?= $e($p['cust'] ?: '-') ?></td><td class="num"><?= $f($p['nw']) ?></td><td class="num"><?= $f($p['gw']) ?></td>
                                <?= $adaSheet ? '<td class="num">' . ($p['sheet'] ? number_format($p['sheet']) : '-') . '</td>' : '' ?>
                                <td><span class="label label-success">OK <?= count($p['coils']) - $p['ng'] ?></span><?= $p['ng'] ? ' <span class="label label-danger">NG ' . $p['ng'] . '</span>' : '' ?></td>
                                <td><?= implode(', ', array_map(function ($g) use ($e) { return $g === '' ? '<i>belum dipilih</i>' : $e($g); }, array_keys($p['gudang']))) ?></td>
                            </tr>
                        <?php endforeach; ?>
                    </tbody>
                </table>
            </div>
        </div>

        <div class="ros-step">
            <div class="ros-step-h">Data ROS (Packing List) per Pack</div>
            <div class="ros-step-b table-responsive">
                <table class="table table-bordered table-condensed">
                    <thead><tr><th>Product Name</th><th>Nomor Lot</th><th>Pack</th><th>No. Isi</th><th>Internal Code</th><th class="num">Gross Weight</th><th class="num">Net Weight</th><th class="num">Length</th><th>Status QC</th><th>Dest. Warehouse</th>
                        <?= $adaSheet ? '<th class="num">Qty DO</th><th class="num">Qty Sheet diterima</th><th>Alasan selisih</th>' : '' ?></tr></thead>
                    <tbody>
                        <?php foreach ($coils as $c) : ?>
                            <tr>
                                <td><?= $e($c['nm_material']) ?></td><td><?= $e($c['lot_no'] ?: '-') ?></td><td><?= $e($c['pack_no'] ?: '-') ?></td><td><?= $e($c['coil_no']) ?><?= $c['is_baby'] ? ' <small>(baby)</small>' : '' ?></td>
                                <td><small><?= $e($c['internal_code']) ?></small></td>
                                <td class="num"><?= $f($c['gross_weight']) ?></td><td class="num"><?= $f($c['net_weight']) ?></td><td class="num"><?= $f($c['length_m']) ?></td>
                                <td><span class="label label-<?= $c['status_qc'] === 'NG' ? 'danger' : 'success' ?>"><?= $e($c['status_qc'] ?: 'OK') ?></span></td>
                                <td><?= $e($c['nama_gudang'] ?: '-') ?></td>
                                <?php if ($adaSheet) : ?>
                                    <td class="num"><?= $c['qty_sheet_do'] ? number_format($c['qty_sheet_do']) : '-' ?></td>
                                    <td class="num"><?= $c['sheet'] && $c['qty_sheet'] ? '<b>' . number_format($c['qty_sheet']) . '</b>' : '-' ?></td>
                                    <td><?= $e($c['sheet_note'] ?: '-') ?></td>
                                <?php endif; ?>
                            </tr>
                        <?php endforeach; ?>
                    </tbody>
                </table>
            </div>
        </div>
        <div class="ros-step">
            <div class="ros-step-h">Per Gudang Tujuan</div>
            <div class="ros-step-b table-responsive">
                <table class="table table-bordered table-condensed" style="max-width:640px">
                    <thead><tr><th>Gudang</th><th class="num">Pack</th><th class="num">Qty Masuk (Kg)</th><?= $adaSheet ? '<th class="num">Lembar</th>' : '' ?></tr></thead>
                    <tbody>
                        <?php foreach ($per_gudang as $g) : ?>
                            <tr><td><?= $e($g['gudang']) ?></td><td class="num"><?= count($g['packs']) ?></td><td class="num"><?= $f($g['nw']) ?></td><?= $adaSheet ? '<td class="num">' . ($g['sheet'] ? number_format($g['sheet']) : '-') . '</td>' : '' ?></tr>
                        <?php endforeach; ?>
                    </tbody>
                </table>
            </div>
        </div>

        <?php if ($st === 'closed') : ?>
            <?php if (!$acc) : ?>
                <div class="text-muted" style="margin-top:10px">Nilai Rupiah dan jurnal hanya tampil untuk hak akses <b>Accounting</b> (permission <code>Incoming_From_ROS.Accounting</code>).</div>
            <?php else : ?>
                <div class="ros-step">
                    <div class="ros-step-h">Jurnal Incoming (<?= $lokal ? 'JV003' : 'JV007' ?>) <small>Nilai persediaan Rp <?= $f($ros['nilai_incoming']) ?> &middot; No. Jurnal <?= $e($ros['no_jurnal_incoming'] ?: '-') ?></small></div>
                    <div class="ros-step-b table-responsive">
                        <table class="table table-bordered table-condensed">
                            <thead><tr><th>COA</th><th>Nama Akun</th><th>Keterangan</th><th class="num">Debet</th><th class="num">Kredit</th></tr></thead>
                            <tbody>
                                <?php $td = 0; $tk = 0; foreach ($jurnal as $j) : $td += $j['debet']; $tk += $j['kredit']; ?>
                                    <tr><td><?= $e($j['no_perkiraan']) ?></td><td><?= $e($j['nama_akun']) ?></td><td><?= $e($j['keterangan']) ?></td><td class="num"><?= $f($j['debet'], 0) ?></td><td class="num"><?= $f($j['kredit'], 0) ?></td></tr>
                                <?php endforeach; ?>
                            </tbody>
                            <tfoot><tr><th colspan="3">Total</th><th class="num"><?= $f($td, 0) ?></th><th class="num"><?= $f($tk, 0) ?></th></tr></tfoot>
                        </table>
                    </div>
                </div>
            <?php endif; ?>
        <?php endif; ?>
    </div>
</div>
