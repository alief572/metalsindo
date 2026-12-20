<?php
$e = function ($x) {
    return htmlspecialchars((string) $x);
};
?>
<!DOCTYPE html>
<html>
<head>
    <meta charset="utf-8">
    <title>QR Label - <?= $e($ros['id']) ?></title>
    <style>
        body { font-family: Arial, sans-serif; margin: 10px; }
        .bar { margin-bottom: 10px; }
        .grid { display: grid; grid-template-columns: repeat(auto-fill, minmax(190px, 1fr)); gap: 8px; }
        .lbl { border: 1px solid #555; padding: 8px; text-align: center; font-size: 12px; page-break-inside: avoid; }
        .lbl b { font-size: 13px; }
        @media print { .bar { display: none; } body { margin: 0; } }
    </style>
</head>
<body>
    <div class="bar">
        <b>Label QR per isi pack - ROS <?= $e($ros['id']) ?></b> (<?= count($coils) ?> coil) &nbsp;
        <button onclick="window.print()">Print</button>
    </div>
    <div class="grid">
        <?php foreach ($coils as $c) : ?>
            <div class="lbl">
                <?= $c['qr'] ?><br>
                <b><?= $e(trim((string) $c['coil_no']) !== '' ? ($c['pack_no'] ?: '-') . ' / ' . $c['coil_no'] : ($c['pack_no'] ?: '-')) ?></b><br>
                Lot: <b><?= $e($c['lot_no'] ?: '-') ?></b><br>
                <?= $c['name_customer'] ? 'Customer: ' . $e($c['name_customer']) . '<br>' : '' ?>
                <?= $e($c['nm_material']) ?><br>
                N.W. <?= number_format((float) $c['net_weight'], 2) ?> Kg<br>
                <?= $c['sheet'] && $c['qty_sheet'] ? 'Qty: <b>' . number_format($c['qty_sheet']) . ' lembar</b><br>' : '' ?>
                <?= $e($c['nama_gudang'] ?: '-') ?>
            </div>
        <?php endforeach; ?>
    </div>
</body>
</html>
