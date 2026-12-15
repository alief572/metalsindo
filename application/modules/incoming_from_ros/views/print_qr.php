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
        <b>Label QR per coil - ROS <?= $e($ros['id']) ?></b> (<?= count($coils) ?> coil) &nbsp;
        <button onclick="window.print()">Print</button>
    </div>
    <div class="grid">
        <?php foreach ($coils as $c) : ?>
            <div class="lbl">
                <?= $c['qr'] ?><br>
                <b><?= $e($c['coil_no']) ?></b><br>
                <?= $e($c['internal_code']) ?><br>
                <?= $e($c['nm_material']) ?><br>
                N.W. <?= number_format((float) $c['net_weight'], 2) ?> Kg &middot; <?= $e($c['pack_no'] ?: '-') ?><br>
                <?= $e($c['nama_gudang'] ?: '-') ?>
            </div>
        <?php endforeach; ?>
    </div>
</body>
</html>
