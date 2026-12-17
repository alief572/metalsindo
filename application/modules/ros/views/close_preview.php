<?php
/* Isi modal Close ROS (dimuat lewat AJAX dari halaman View). Mengikuti closePreview() di mockup assets/ros.js. */
$f = function ($x, $d = 0) {
    return number_format((float) $x, $d);
};
$e = function ($x) {
    return htmlspecialchars((string) $x);
};
$err = $err ?? [];
?>
<?php if ($err) : ?>
    <div class="alert alert-danger" style="margin-bottom:10px">
        <b>ROS belum bisa di-Close:</b>
        <ul style="margin:6px 0 0 18px;padding:0">
            <?php foreach ($err as $x) : ?><li><?= $e($x) ?></li><?php endforeach; ?>
        </ul>
    </div>
<?php endif; ?>

<?php if (!empty($hasil)) :
    $T = $hasil['tot'];
    $kg_coil = 0;
    foreach ($coils as $c) {
        $kg_coil += $c['net_weight'];
    } ?>
    <div class="ros-sum">
        <div><small>PIB Value (Rp)</small><b><?= $f($T['rp']) ?></b></div>
        <div><small>F&amp;C Estimation (Rp)</small><b><?= $f($hasil['fc']) ?></b></div>
        <div class="g"><small>Total Inventory Value (Rp)</small><b><?= $f($T['inv']) ?></b></div>
        <div class="p"><small>Jumlah Coil / Net Kg</small><b><?= count($coils) ?> / <?= $f($kg_coil, 2) ?></b></div>
    </div>

    <h4 style="margin:6px 0">Nilai Inventory per Material <small>(dihitung ulang dengan BM % HS Code dan tarif forwarding terbaru)</small></h4>
    <div class="table-responsive">
        <table class="table table-bordered table-condensed" style="font-size:12.5px">
            <thead>
                <tr>
                    <th>Material</th><th class="text-right">Kg</th><th class="text-right">Total (Rp)</th><th class="text-right">BM</th>
                    <th class="text-right">Forwarding</th><th class="text-right">LS</th><th class="text-right">Insurance</th><th class="text-right">Other</th>
                    <th class="text-right">Total Inventory</th><th class="text-right">Cost Book</th>
                </tr>
            </thead>
            <tbody>
                <?php foreach ($hasil['mats'] as $m) : ?>
                    <tr>
                        <td><?= $e($m['nm_alias'] ?: $m['nm_barang']) ?></td>
                        <td class="text-right"><?= $f($m['kg'], 2) ?></td>
                        <td class="text-right"><?= $f($m['total_rp']) ?></td>
                        <td class="text-right"><?= $f($m['nilai_bm']) ?> <small>(<?= $f($m['bm_persen'], 2) ?>%)</small></td>
                        <td class="text-right"><?= $f($m['nilai_freight']) ?></td>
                        <td class="text-right"><?= $f($m['prorate_ls']) ?></td>
                        <td class="text-right"><?= $f($m['prorate_insurance']) ?></td>
                        <td class="text-right"><?= $f($m['prorate_other']) ?></td>
                        <td class="text-right"><b><?= $f($m['total_inventory']) ?></b></td>
                        <td class="text-right"><?= $f($m['cost_book'], 2) ?></td>
                    </tr>
                <?php endforeach; ?>
            </tbody>
            <tfoot>
                <tr style="background:#f4f8fb;font-weight:700">
                    <td>Total</td><td class="text-right"><?= $f($T['kg'], 2) ?></td><td class="text-right"><?= $f($T['rp']) ?></td><td class="text-right"><?= $f($T['bm']) ?></td>
                    <td class="text-right"><?= $f($T['fwd']) ?></td><td class="text-right"><?= $f($T['ls']) ?></td><td class="text-right"><?= $f($T['ins']) ?></td><td class="text-right"><?= $f($T['oth']) ?></td>
                    <td class="text-right"><?= $f($T['inv']) ?></td><td class="text-right"><?= $f($T['kg'] ? $T['inv'] / $T['kg'] : 0, 2) ?></td>
                </tr>
            </tfoot>
        </table>
    </div>

    <?php if (!empty($lokal)) : ?>
        <div class="ros-note">PO Lokal: tidak ada jurnal ROS (barang lokal tidak melewati In Transit) dan tidak ada pembayaran PIB.
            Jurnal dibuat saat <b>Submit Incoming</b> memakai template <b>JV003</b> (D Inventory Raw Material atau Finished Goods sesuai gudang tujuan / K Unbilled Purchase IDR).</div>
    <?php elseif (!empty($jurnal['ok'])) : ?>
        <h4 style="margin:10px 0 6px">Jurnal ROS <small>template JV006 (Accounting &gt; Master Jurnal)</small></h4>
        <table class="table table-bordered table-condensed" style="font-size:12.5px">
            <thead><tr><th>No. Perkiraan</th><th>Akun</th><th>Keterangan</th><th class="text-right">Debit</th><th class="text-right">Kredit</th></tr></thead>
            <tbody>
                <?php foreach ($jurnal['lines'] as $l) : ?>
                    <tr>
                        <td><?= $e($l['no_perkiraan']) ?></td>
                        <td><?= $e($l['nama_akun']) ?></td>
                        <td><small><?= $e($l['keterangan']) ?></small></td>
                        <td class="text-right"><?= $l['debet'] ? $f($l['debet']) : '' ?></td>
                        <td class="text-right"><?= $l['kredit'] ? $f($l['kredit']) : '' ?></td>
                    </tr>
                <?php endforeach; ?>
            </tbody>
            <tfoot>
                <tr style="font-weight:700"><td colspan="3">Total</td><td class="text-right"><?= $f($jurnal['total']) ?></td><td class="text-right"><?= $f($jurnal['total']) ?></td></tr>
            </tfoot>
        </table>
        <?php if ($jurnal['tidak_dijurnal'] > 0) : ?>
            <div class="ros-note">LS, Insurance dan Other Cost (Rp <?= $f($jurnal['tidak_dijurnal']) ?>) tidak punya akun di JV006,
                sehingga belum ikut jurnal ini; nilainya masuk persediaan saat pembayarannya dijurnal (Pembayaran PIB).</div>
        <?php endif; ?>
        <?php if ($jurnal['dp_book'] != $jurnal['dp_pib']) : ?>
            <div class="ros-note">DP: Rp <?= $f($jurnal['dp_book']) ?> (kurs invoice DP) vs Rp <?= $f($jurnal['dp_pib']) ?> (kurs PIB);
                selisihnya dicatat di akun Gain/Loss Foreign Exchange.</div>
        <?php endif; ?>
    <?php endif; ?>

    <?php if (!$err) : ?>
        <div class="row" style="margin-top:8px">
            <div class="col-md-4 form-group">
                <label><?= !empty($lokal) ? 'Tanggal Close' : 'Tanggal Jurnal' ?> <span class="text-danger">*</span></label>
                <input type="date" id="tgl_jurnal" class="form-control" value="<?= date('Y-m-d') ?>" max="<?= date('Y-m-d') ?>">
            </div>
        </div>
        <div class="ros-note" style="margin:0">
            <?php if (!empty($lokal)) : ?>
                Setelah Close: status ROS = <b>Closed</b>, data tidak bisa diedit, dan packing list tersedia untuk <b>Incoming</b>.
            <?php else : ?>
                Setelah Close: status ROS = <b>Closed</b>, data tidak bisa diedit, jurnal JV006 dibuat,
                packing list tersedia untuk <b>Incoming</b> (status incoming = open), dan pembayaran PIB siap diajukan (status payment = proses payment).
            <?php endif; ?>
        </div>
    <?php endif; ?>
<?php endif; ?>
<input type="hidden" id="close_ok" value="<?= $err ? '0' : '1' ?>">
