<?php
/* Detail ROS (read only) - mengikuti mockup specs/ui-mockup/new_ros.html (detail). */
$ENABLE_MANAGE = has_permission('ROS.Manage');
$f = function ($x, $d = 0) {
    return number_format((float) $x, $d);
};
$t = function ($x) {
    return !empty($x) && $x !== '0000-00-00' ? date('d M Y', strtotime($x)) : '-';
};
$e = function ($x) {
    return htmlspecialchars((string) $x);
};
$draft = (int) $ros['sts'] === 0;
$cur   = $details ? $details[0]['currency'] : 'USD';

$T = ['kg' => 0, 'usd' => 0, 'rp' => 0, 'bm' => 0, 'ls' => 0, 'fwd' => 0, 'ins' => 0, 'oth' => 0, 'inv' => 0];
foreach ($details as $d) {
    $T['kg']  += $d['qty_packing_list'];
    $T['usd'] += $d['total_usd'] ?? 0;
    $T['rp']  += $d['total_rp'] ?? 0;
    $T['bm']  += $d['nilai_bm'];
    $T['ls']  += $d['prorate_ls'] ?? 0;
    $T['fwd'] += $d['nilai_freight'];
    $T['ins'] += $d['prorate_insurance'] ?? 0;
    $T['oth'] += $d['prorate_other'] ?? 0;
    $T['inv'] += $d['total_inventory'] ?? 0;
}
$fc = 0;
foreach (array_keys($fc_items) as $k) {
    $fc += (float) ($ros[$k] ?? 0);
}
$ls_tot  = (float) ($ros['cost_ls'] ?? 0) + (float) ($ros['ppn_ls'] ?? 0) - (float) ($ros['pph_ls'] ?? 0);
$oth_tot = 0;
foreach ($others as $o) {
    $oth_tot += $o['nilai_cost'];
}
$coil_nw = 0;
foreach ($coils as $c) {
    $coil_nw += $c['net_weight'];
}
$lokal = (($ros['tipe_po'] ?? '') === 'Lokal');
$ada_qs = false;
foreach ($coils as $c) {
    if (!empty($c['qty_sheet_do'])) {
        $ada_qs = true;
    }
}
$nama = [];
foreach ($details as $d) {
    $nama[$d['id_po_detail']] = ($d['nm_alias'] ?? '') ?: $d['nm_barang'];
}
?>
<style>
    .ros-sum { display: flex; flex-wrap: wrap; gap: 10px; margin-bottom: 14px; }
    .ros-sum > div { flex: 1 1 170px; background: #fff; border: 1px solid #e3eaf0; border-top: 3px solid #3c8dbc; border-radius: 3px; padding: 8px 12px; }
    .ros-sum small { display: block; color: #777; font-size: 12px; }
    .ros-sum b { font-size: 17px; }
    .ros-sum .g { border-top-color: #00a65a; } .ros-sum .y { border-top-color: #f39c12; } .ros-sum .p { border-top-color: #605ca8; }
    .ros-step { border: 1px solid #e3eaf0; border-radius: 3px; margin: 14px 0; background: #fff; }
    .ros-step-h { padding: 9px 14px; background: #f4f8fb; border-bottom: 1px solid #e3eaf0; font-weight: 700; color: #2a6496; font-size: 15px; }
    .ros-step-b { padding: 12px 14px; }
    .ros-dl { display: grid; grid-template-columns: 170px 1fr; gap: 4px 12px; margin: 0; }
    .ros-dl dt { color: #666; font-weight: 400; }
    .ros-dl dd { margin: 0; font-weight: 600; }
    .num { text-align: right; white-space: nowrap; }
    .ros-mat { font-size: 12.5px; }
    .ros-mat th { text-align: center; vertical-align: middle !important; }
    .ros-mat tfoot td { background: #f4f8fb; font-weight: 700; }
    .ros-g1 { background: #e6f0f7 !important; color: #000 !important; } .ros-g2 { background: #fdf3e1 !important; color: #000 !important; } .ros-g3 { background: #e6f6ec !important; color: #000 !important; }
</style>

<div class="box box-primary">
    <div class="box-header with-border">
        <h3 class="box-title">ROS <?= $e($ros['id']) ?>
            <?= $lokal ? '<span class="label label-default">Lokal</span>' : '<span class="label label-primary">Import</span>' ?>
            <?= $draft ? '<span class="label label-warning">Draft</span>' : '<span class="label label-success">Closed</span>' ?>
        </h3>
        <div class="pull-right">
            <a class="btn btn-default btn-sm" href="<?= base_url('ros') ?>"><i class="fa fa-arrow-left"></i> Back</a>
            <?php if ($draft && $ENABLE_MANAGE) : ?>
                <a class="btn btn-warning btn-sm" href="<?= base_url('ros/edit/' . $ros['id']) ?>"><i class="fa fa-pencil"></i> Edit</a>
                <button type="button" class="btn btn-success btn-sm" id="btnClose"><i class="fa fa-check"></i> Close ROS</button>
            <?php endif; ?>
        </div>
    </div>
    <div class="box-body">
        <div class="ros-sum">
            <?php if (!$lokal) : ?>
            <div><small>PIB Value (Rp)</small><b><?= $f($T['rp']) ?></b></div>
            <div><small>F&amp;C Estimation (Rp)</small><b><?= $f($fc) ?></b></div>
            <div class="y"><small>Total Biaya LS (Rp)</small><b><?= $f($ls_tot) ?></b></div>
            <?php else : ?>
            <div><small>Nilai PO diterima (Rp)</small><b><?= $f($T['rp']) ?></b></div>
            <?php endif; ?>
            <div class="g"><small>Total Inventory Value (Rp)</small><b><?= $f($T['inv']) ?></b></div>
            <div class="p"><small>Net Kg Material / Coil</small><b><?= $f($T['kg'], 2) ?> / <?= count($coils) ?></b></div>
        </div>

        <div class="row">
            <div class="col-md-6">
                <div class="ros-step" style="margin-top:0">
                    <div class="ros-step-h">Supplier dan PO</div>
                    <div class="ros-step-b">
                        <dl class="ros-dl">
                            <dt>Supplier</dt><dd><?= $e($ros['nm_supplier']) ?></dd>
                            <dt>No. PO</dt><dd><?= $e($ros['no_po']) ?></dd>
                            <dt>Tipe PO</dt><dd><?= $lokal ? 'Lokal (hanya Packing List)' : 'Import' ?></dd>
                            <?php if ($lokal) : ?><dt>Surat Jalan Supplier</dt><dd><?= $ros['no_sj_supplier'] !== null && trim($ros['no_sj_supplier']) !== '' ? nl2br($e(str_replace(', ', "\n", $ros['no_sj_supplier']))) : '-' ?></dd><?php endif; ?>
                            <dt>DP PO</dt><dd><?= $dp['ada_dp'] ? $f($dp['persen'], 2) . '% ' . ($dp['dibayar'] ? '(lunas)' : '<span class="text-red">(belum lunas)</span>') : 'Tanpa DP' ?></dd>
                            <dt>Dibuat</dt><dd><?= $e($ros['created_by']) ?>, <?= $t($ros['created_date']) ?></dd>
                            <?php if (!$draft) :
                                $inc = ['open' => 'Open', 'saved' => 'Saved (Draft)', 'submitted' => 'Submitted', 'closed' => 'Closed'];
                                $pay = ['proses_payment' => 'Proses Payment', 'close' => 'Close']; ?>
                                <dt>Closed</dt><dd><?= $e($ros['closed_by'] ?? '') ?>, <?= $t($ros['closed_date'] ?? '') ?></dd>
                                <dt>Status Incoming</dt><dd><?= $inc[$ros['status_incoming'] ?? ''] ?? '-' ?></dd>
                                <?php if (!$lokal) : ?>
                                <dt>Status Payment</dt><dd><?= $pay[$ros['status_payment'] ?? ''] ?? '-' ?></dd>
                                <dt>No. Jurnal</dt><dd><?= $e(($ros['no_jurnal'] ?? '') ?: '-') ?></dd>
                                <?php endif; ?>
                            <?php endif; ?>
                        </dl>
                    </div>
                </div>
            </div>
            <div class="col-md-6">
                <?php if ($lokal) : ?>
                <div class="ros-step" style="margin-top:0">
                    <div class="ros-step-h">PO Lokal</div>
                    <div class="ros-step-b"><div class="text-muted">ROS Lokal hanya untuk Packing List: tanpa PIB, LS, Insurance, Others, jurnal ROS, dan pembayaran PIB.
                        Nilai = Kg x harga PO (Rp). Jurnal JV003 dibuat saat Submit Incoming.</div></div>
                </div>
                <?php else : ?>
                <div class="ros-step" style="margin-top:0">
                    <div class="ros-step-h">PIB Data</div>
                    <div class="ros-step-b">
                        <dl class="ros-dl">
                            <dt>No. Submission</dt><dd><?= $e($ros['no_pengajuan_pib'] ?: '-') ?></dd>
                            <dt>No. / Tgl. Billing</dt><dd><?= $e($ros['no_biling'] ?: '-') ?> / <?= $t($ros['tgl_billing'] ?? '') ?></dd>
                            <dt>PIB Exchange Rate</dt><dd><?= $f($ros['kurs_pib'], 2) ?></dd>
                            <dt>Gross / Net KG PIB</dt><dd><?= $f($ros['gross_kg_pib'] ?? 0, 2) ?> / <?= $f($ros['net_kg_pib'] ?? 0, 2) ?></dd>
                            <dt>Doc PIB</dt><dd><?= $ros['link_doc'] ? '<a href="' . base_url($ros['link_doc']) . '" target="_blank">lihat dokumen</a>' : '-' ?></dd>
                        </dl>
                    </div>
                </div>
                <?php endif; ?>
            </div>
        </div>

        <div class="ros-step">
            <div class="ros-step-h">Hasil Perhitungan Nilai Inventory</div>
            <div class="ros-step-b table-responsive">
                <table class="table table-bordered table-condensed ros-mat">
                    <thead>
                        <tr>
                            <th rowspan="2">No</th><th rowspan="2">Material (PO)</th><th rowspan="2">HS Code</th>
                            <th colspan="4" class="ros-g1">Nilai Barang</th><th colspan="5" class="ros-g2">Biaya Dibebankan (Rp)</th><th colspan="2" class="ros-g3">Hasil</th>
                        </tr>
                        <tr>
                            <th class="ros-g1">Kg Unit</th><th class="ros-g1">Unit Price (<?= $e($cur) ?>)</th><th class="ros-g1">Total (<?= $e($cur) ?>)</th><th class="ros-g1">Total (Rp)</th>
                            <th class="ros-g2">BM</th><th class="ros-g2">Prorate LS</th><th class="ros-g2">Forwarding</th><th class="ros-g2">Prorate Insurance</th><th class="ros-g2">Prorate Other</th>
                            <th class="ros-g3">Total Inventory (Rp)</th><th class="ros-g3">Cost Book (Rp/Kg)</th>
                        </tr>
                    </thead>
                    <tbody>
                        <?php foreach ($details as $i => $d) : ?>
                            <tr>
                                <td><?= $i + 1 ?></td>
                                <td><b><?= $e(($d['nm_alias'] ?? '') ?: $d['nm_barang']) ?></b><br><small><?= $e($d['nm_barang']) ?></small></td>
                                <td><?= $e($d['hs'] ?: '-') ?></td>
                                <td class="num"><?= $f($d['qty_packing_list'], 2) ?></td>
                                <td class="num"><?= $f($d['price_unit'], 4) ?></td>
                                <td class="num"><?= $f($d['total_usd'] ?? 0, 2) ?></td>
                                <td class="num"><?= $f($d['total_rp'] ?? 0) ?></td>
                                <td class="num"><?= $f($d['nilai_bm']) ?><br><small><?= $f($d['bm_persen'] ?? 0, 2) ?>%</small></td>
                                <td class="num"><?= $f($d['prorate_ls'] ?? 0) ?><br><small>LS: <?= ($d['ls_yn'] ?? 'N') === 'Y' ? 'Yes' : 'No' ?></small></td>
                                <td class="num"><?= $f($d['nilai_freight']) ?></td>
                                <td class="num"><?= $f($d['prorate_insurance'] ?? 0) ?></td>
                                <td class="num"><?= $f($d['prorate_other'] ?? 0) ?></td>
                                <td class="num"><b><?= $f($d['total_inventory'] ?? 0) ?></b></td>
                                <td class="num"><?= $f($d['cost_book'] ?? 0, 2) ?></td>
                            </tr>
                        <?php endforeach; ?>
                    </tbody>
                    <tfoot>
                        <tr>
                            <td colspan="3">Total</td><td class="num"><?= $f($T['kg'], 2) ?></td><td></td><td class="num"><?= $f($T['usd'], 2) ?></td><td class="num"><?= $f($T['rp']) ?></td>
                            <td class="num"><?= $f($T['bm']) ?></td><td class="num"><?= $f($T['ls']) ?></td><td class="num"><?= $f($T['fwd']) ?></td><td class="num"><?= $f($T['ins']) ?></td><td class="num"><?= $f($T['oth']) ?></td>
                            <td class="num"><?= $f($T['inv']) ?></td><td class="num"><?= $f($T['kg'] ? $T['inv'] / $T['kg'] : 0, 2) ?></td>
                        </tr>
                    </tfoot>
                </table>
            </div>
        </div>

        <?php if (!$lokal) : ?>
        <div class="ros-step">
            <div class="ros-step-h">Biaya (F&amp;C, LS, Insurance, Other)</div>
            <div class="ros-step-b">
                <div class="row">
                    <div class="col-md-6">
                        <table class="table table-bordered table-condensed">
                            <thead><tr><th>F&amp;C Estimation</th><th class="num">Cost (Rp)</th></tr></thead>
                            <tbody>
                                <?php foreach ($fc_items as $k => $label) : ?>
                                    <tr><td><?= $label ?></td><td class="num"><?= $f($ros[$k] ?? 0) ?></td></tr>
                                <?php endforeach; ?>
                            </tbody>
                            <tfoot><tr><td><b>Total F&amp;C</b></td><td class="num"><b><?= $f($fc) ?></b></td></tr></tfoot>
                        </table>
                    </div>
                    <div class="col-md-6">
                        <table class="table table-bordered table-condensed">
                            <thead><tr><th>LS / Insurance</th><th>No. Dokumen</th><th class="num">Nilai (Rp)</th></tr></thead>
                            <tbody>
                                <tr><td>LS Cost</td><td rowspan="3"><?= $e(($ros['no_invoice_ls'] ?? '') ?: '-') ?></td><td class="num"><?= $f($ros['cost_ls'] ?? 0) ?></td></tr>
                                <tr><td>PPN LS</td><td class="num"><?= $f($ros['ppn_ls'] ?? 0) ?></td></tr>
                                <tr><td>PPH LS</td><td class="num">(<?= $f($ros['pph_ls'] ?? 0) ?>)</td></tr>
                                <tr><td><b>Total Biaya LS</b></td><td></td><td class="num"><b><?= $f($ls_tot) ?></b></td></tr>
                                <tr><td>Insurance</td><td><?= $e(($ros['no_insurance'] ?? '') ?: '-') ?></td><td class="num"><?= $f($ros['cost_insurance'] ?? 0) ?></td></tr>
                            </tbody>
                        </table>
                        <table class="table table-bordered table-condensed">
                            <thead><tr><th>Other Costs</th><th>No. Ref</th><th class="num">Amount (Rp)</th></tr></thead>
                            <tbody>
                                <?php foreach ($others as $o) : ?>
                                    <tr><td><?= $e($o['nm_item_pembiayaan']) ?></td><td><?= $e(($o['no_ref'] ?? '') ?: '-') ?></td><td class="num"><?= $f($o['nilai_cost']) ?></td></tr>
                                <?php endforeach; ?>
                                <?php if (!$others) : ?><tr><td colspan="3" class="text-muted">Tidak ada.</td></tr><?php endif; ?>
                            </tbody>
                            <tfoot><tr><td colspan="2"><b>Total</b></td><td class="num"><b><?= $f($oth_tot) ?></b></td></tr></tfoot>
                        </table>
                    </div>
                </div>
            </div>
        </div>

        <?php endif; ?>
        <div class="ros-step">
            <div class="ros-step-h">Coil Detail (<?= count($coils) ?> coil, N.W. <?= $f($coil_nw, 2) ?> Kg)</div>
            <div class="ros-step-b table-responsive">
                <?php if (!$coils) : ?>
                    <div class="text-muted">Packing list belum di-upload.</div>
                <?php else : ?>
                    <table class="table table-bordered table-condensed">
                        <thead>
                            <tr><th>No</th><th>Material</th><th>Coil No.</th><th class="num">N.W. (Kg)</th><th class="num">G.W. (Kg)</th><th class="num">Length (M)</th><th>BPM</th><th>Pack</th><?= $ada_qs ? '<th class="num">Qty Sheet (DO)</th>' : '' ?><th>Baby</th></tr>
                        </thead>
                        <tbody>
                            <?php foreach ($coils as $i => $c) : ?>
                                <tr>
                                    <td><?= $i + 1 ?></td>
                                    <td><?= $e($nama[$c['id_po_detail']] ?? $c['nm_alias']) ?></td>
                                    <td><?= $e($c['coil_no']) ?></td>
                                    <td class="num"><?= $f($c['net_weight'], 2) ?></td>
                                    <td class="num"><?= $f($c['gross_weight'], 2) ?></td>
                                    <td class="num"><?= $f($c['length_m'], 2) ?></td>
                                    <td><?= $e($c['bpm']) ?></td>
                                    <td><?= $e($c['pack_no'] ?: '-') ?></td>
                                    <?= $ada_qs ? '<td class="num">' . (!empty($c['qty_sheet_do']) ? $f($c['qty_sheet_do']) : '-') . '</td>' : '' ?>
                                    <td><?= $c['is_baby'] ? 'Y (' . $e($c['parent_coil_no']) . ')' : 'N' ?></td>
                                </tr>
                            <?php endforeach; ?>
                        </tbody>
                    </table>
                <?php endif; ?>
            </div>
        </div>

        <?php if (!$draft && !$lokal) :
            $warna = ['belum' => 'default', 'ditolak' => 'danger', 'menunggu' => 'warning', 'proses' => 'info', 'lunas' => 'success']; ?>
            <div class="ros-step">
                <div class="ros-step-h">Pembayaran PIB <small style="font-weight:400">diajukan per komponen di tab Payment Process (daftar ROS)</small></div>
                <div class="ros-step-b table-responsive">
                    <?php if (!$pembayaran) : ?>
                        <div class="text-muted">Tidak ada biaya PIB yang perlu dibayar.</div>
                    <?php else : ?>
                        <table class="table table-bordered table-condensed">
                            <thead><tr><th>No. Pengajuan</th><th>Jenis</th><th>Keterangan</th><th>Rincian (Akun)</th><th class="num">Nominal (Rp)</th><th>Status</th></tr></thead>
                            <tbody>
                                <?php foreach ($pembayaran as $p) : ?>
                                    <tr>
                                        <td class="nw"><?= $p['exp'] ? $e($p['no_doc']) : '-' ?></td>
                                        <td><?= $e($p['jenis']) ?></td>
                                        <td><?= $e($p['ket']) ?></td>
                                        <td><small><?php foreach ($p['detail'] as $d) {
                                            echo $e($d['deskripsi']) . ': ' . $f($d['nilai']) . ' (' . $e($d['coa']) . ')<br>';
                                        } ?></small></td>
                                        <td class="num"><?= $f($p['nominal']) ?></td>
                                        <td><span class="label label-<?= $warna[$p['status']] ?>"><?= $e($p['label']) ?></span></td>
                                    </tr>
                                <?php endforeach; ?>
                            </tbody>
                        </table>
                    <?php endif; ?>
                </div>
            </div>
        <?php endif; ?>

        <?php if ($jurnal) :
            $jd = array_sum(array_column($jurnal, 'debet'));
            $jk = array_sum(array_column($jurnal, 'kredit')); ?>
            <div class="ros-step">
                <div class="ros-step-h">Jurnal ROS <?= $e($ros['no_jurnal']) ?> <small style="font-weight:400">template JV006</small></div>
                <div class="ros-step-b table-responsive">
                    <table class="table table-bordered table-condensed">
                        <thead><tr><th>No. Perkiraan</th><th>Akun</th><th>Keterangan</th><th class="num">Debit</th><th class="num">Kredit</th></tr></thead>
                        <tbody>
                            <?php foreach ($jurnal as $l) : ?>
                                <tr>
                                    <td><?= $e($l['no_perkiraan']) ?></td><td><?= $e($l['nama_akun']) ?></td><td><small><?= $e($l['keterangan']) ?></small></td>
                                    <td class="num"><?= $l['debet'] ? $f($l['debet']) : '' ?></td><td class="num"><?= $l['kredit'] ? $f($l['kredit']) : '' ?></td>
                                </tr>
                            <?php endforeach; ?>
                        </tbody>
                        <tfoot><tr><td colspan="3"><b>Total</b></td><td class="num"><b><?= $f($jd) ?></b></td><td class="num"><b><?= $f($jk) ?></b></td></tr></tfoot>
                    </table>
                </div>
            </div>
        <?php endif; ?>

        <div class="ros-step">
            <div class="ros-step-h">Dokumen Pengiriman</div>
            <div class="ros-step-b">
                <dl class="ros-dl">
                    <dt>AWB / BL</dt><dd><?= $e($ros['awb_bl_number'] ?: '-') ?> (<?= $t($ros['awb_bl_date']) ?>)</dd>
                    <dt>ETA Warehouse</dt><dd><?= $t($ros['eta_warehouse']) ?></dd>
                    <dt>ATA POD</dt><dd><?= $t($ros['ata_pod']) ?></dd>
                    <dt>Keterangan</dt><dd><?= nl2br($e($ros['keterangan'] ?: '-')) ?></dd>
                </dl>
            </div>
        </div>
    </div>
</div>

<?php if ($draft && $ENABLE_MANAGE) : ?>
    <style>
        .ros-note { background: #f4f8fb; border-left: 3px solid #3c8dbc; padding: 8px 12px; font-size: 13px; color: #456; margin: 6px 0; }
    </style>
    <div class="modal fade" id="mdlClose" tabindex="-1">
        <div class="modal-dialog modal-lg" style="width:95%;max-width:1200px">
            <div class="modal-content">
                <div class="modal-header"><button type="button" class="close" data-dismiss="modal">&times;</button><h4 class="modal-title">Close ROS <?= $e($ros['id']) ?></h4></div>
                <div class="modal-body" id="closeBody"><i class="fa fa-spinner fa-spin"></i> Memuat...</div>
                <div class="modal-footer">
                    <button type="button" class="btn btn-success" id="btnDoClose" disabled><i class="fa fa-check"></i> Close ROS</button>
                    <button type="button" class="btn btn-default" data-dismiss="modal">Batal</button>
                </div>
            </div>
        </div>
    </div>
    <script>
        $(function () {
            var noRos = <?= json_encode($ros['id']) ?>;
            $('#btnClose').on('click', function () {
                $('#closeBody').html('<i class="fa fa-spinner fa-spin"></i> Memuat...');
                $('#btnDoClose').prop('disabled', true);
                $('#mdlClose').modal('show');
                $.get(siteurl + 'ros/close_preview/' + encodeURIComponent(noRos), function (html) {
                    $('#closeBody').html(html);
                    $('#btnDoClose').prop('disabled', $('#close_ok').val() !== '1');
                }).fail(function () { $('#closeBody').html('<div class="alert alert-danger">Gagal memuat data Close ROS.</div>'); });
            });
            $('#btnDoClose').on('click', function () {
                var tgl = $('#tgl_jurnal').val();
                if (!tgl) { swal({ title: 'Notice', text: 'Tanggal jurnal wajib diisi.', type: 'warning' }); return; }
                swal({
                    title: 'Close ROS?', text: 'ROS ' + noRos + ' akan di-Close, jurnal JV006 dibuat, dan data tidak bisa diedit lagi.', type: 'warning',
                    showCancelButton: true, confirmButtonText: 'Ya, Close!', cancelButtonText: 'Batal', closeOnConfirm: false, showLoaderOnConfirm: true
                }, function () {
                    $.post(siteurl + 'ros/close_ros', { no_ros: noRos, tgl_jurnal: tgl }, function (res) {
                        if (res.status == 1) {
                            swal({ title: 'Berhasil', text: res.msg, type: 'success' }, function () { window.location.reload(); });
                        } else {
                            swal({ title: 'Gagal', text: res.msg, type: 'error' });
                        }
                    }, 'json').fail(function () { swal({ title: 'Error', text: 'Terjadi kesalahan saat Close ROS.', type: 'error' }); });
                });
            });
        });
    </script>
<?php endif; ?>
