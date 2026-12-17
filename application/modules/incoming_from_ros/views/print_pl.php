<?php
$e = function ($x) {
    return htmlspecialchars((string) $x);
};
$f = function ($x) {
    return number_format((float) $x, 2);
};
?>
<!DOCTYPE html>
<html>
<head>
    <meta charset="utf-8">
    <title>Packing List per Gudang - <?= $e($ros['id']) ?></title>
    <style>
        body { font-family: Arial, sans-serif; font-size: 12px; margin: 14px; }
        h3 { margin: 0 0 4px; } h4 { margin: 16px 0 6px; }
        table { border-collapse: collapse; width: 100%; }
        th, td { border: 1px solid #777; padding: 4px 6px; }
        th { background: #eee; } .num { text-align: right; }
        .bar { margin-bottom: 10px; }
        @media print { .bar { display: none; } }
    </style>
</head>
<body>
    <div class="bar"><button onclick="window.print()">Print</button></div>
    <h3>Packing List per Gudang</h3>
    <div>ROS <b><?= $e($ros['id']) ?></b> &middot; PO <?= $e($ros['no_po']) ?> &middot; <?= $e($ros['nm_supplier']) ?>
        &middot; Receipt Date <?= !empty($ros['tgl_incoming']) ? date('d M Y', strtotime($ros['tgl_incoming'])) : '-' ?></div>
    <?php foreach ($per as $gudang => $cs) :
        $nw = array_sum(array_column($cs, 'net_weight'));
        $gw = array_sum(array_column($cs, 'gross_weight')); ?>
        <h4><?= $e($gudang) ?> (<?= count(array_unique(array_column($cs, 'pack_no'))) ?> pack, <?= $f($nw) ?> Kg)</h4>
        <table>
            <thead><tr><th>No</th><th>Pack</th><th>Nomor Lot</th><th>No. Isi</th><th>Customer</th><th>Material</th><th class="num">N.W. (Kg)</th><th class="num">G.W. (Kg)</th><th class="num">Qty Sheet</th><th>QC</th></tr></thead>
            <tbody>
                <?php foreach ($cs as $i => $c) : ?>
                    <tr>
                        <td><?= $i + 1 ?></td><td><?= $e($c['pack_no'] ?: '-') ?></td><td><?= $e($c['lot_no'] ?: '-') ?></td><td><?= $e($c['coil_no']) ?></td><td><?= $e($c['name_customer'] ?: '-') ?></td>
                        <td><?= $e($c['nm_material']) ?></td><td class="num"><?= $f($c['net_weight']) ?></td><td class="num"><?= $f($c['gross_weight']) ?></td>
                        <td class="num"><?= $c['sheet'] && $c['qty_sheet'] ? number_format($c['qty_sheet']) : '-' ?></td><td><?= $e($c['status_qc']) ?></td>
                    </tr>
                <?php endforeach; ?>
            </tbody>
            <tfoot><tr><th colspan="6">Total</th><th class="num"><?= $f($nw) ?></th><th class="num"><?= $f($gw) ?></th><th></th><th></th></tr></tfoot>
        </table>
    <?php endforeach; ?>
</body>
</html>
