<?php
/* Riwayat cicilan satu invoice (modal Kartu Hutang) */
$e = function ($x) {
    return htmlspecialchars((string) $x);
};
$fv = function ($x) {
    return number_format((float) $x, 2, ',', '.');
};
$cur = $inv['curr'] ?: 'IDR';
$due = $inv['jatuh_tempo'] ?: $inv['invoice_date'];
?>
<table class="table table-bordered table-condensed">
    <tr><th width="35%">Supplier</th><td><?= $e($inv['nm_supplier']) ?></td></tr>
    <tr><th>ID / No. Invoice</th><td><?= $e($inv['id']) ?> / <?= $e($inv['invoice_no']) ?></td></tr>
    <tr><th>Tipe / No. PO</th><td><?= $e($inv['tipe']) ?> / <?= $e($inv['no_po']) ?></td></tr>
    <tr><th>Jatuh Tempo</th><td><?= $due ? date('d-m-Y', strtotime($due)) : '-' ?><?= $bal['sisa'] > 0 && $due && $due < date('Y-m-d') ? ' <span class="label label-danger">lewat tempo</span>' : '' ?></td></tr>
</table>
<div class="row text-center" style="margin-bottom:10px">
    <div class="col-xs-3"><small>Hutang (<?= $e($cur) ?>)</small><br><b><?= $fv($bal['hutang']) ?></b></div>
    <div class="col-xs-3"><small>Sudah dibayar</small><br><b><?= $fv($bal['paid']) ?></b></div>
    <div class="col-xs-3"><small>Sedang diajukan</small><br><b><?= $fv($bal['pend']) ?></b></div>
    <div class="col-xs-3"><small>Sisa hutang</small><br><b><?= $fv($bal['sisa']) ?></b></div>
</div>
<h5><b>Riwayat Pengajuan / Cicilan</b></h5>
<?php if (!$riwayat) : ?>
    <p class="text-muted">Belum ada pengajuan.</p>
<?php else : ?>
    <table class="table table-bordered table-condensed">
        <thead><tr><th>No. Request</th><th>Tanggal</th><th>Diajukan oleh</th><th class="text-right">Nilai (<?= $e($cur) ?>)</th><th>Status</th><th>No. Payment</th><th>Alasan Reject</th></tr></thead>
        <tbody>
        <?php foreach ($riwayat as $r) : $s = Purchase_order_payment_model::status_req($r); $rej = (string) $r['sts_reject'] === '1' || (string) $r['sts_reject_manage'] === '1'; ?>
            <tr>
                <td><?= $e($r['no_request']) ?></td>
                <td><?= $r['created_on'] ? date('d-m-Y', strtotime($r['created_on'])) : '-' ?></td>
                <td><?= $e($r['created_by']) ?></td>
                <td class="text-right"><?= $fv($r['nilai_valas'] !== null ? $r['nilai_valas'] : $r['jumlah'] / max(1, (float) $inv['kurs'])) ?></td>
                <td><span class="label label-<?= $s[1] ?>"><?= $s[0] ?></span></td>
                <td><?= $e($r['id_payment'] ?: '-') ?><?= $r['tgl_bayar'] ? '<br><small>' . date('d-m-Y', strtotime($r['tgl_bayar'])) . '</small>' : '' ?></td>
                <td><?= $rej ? $e($r['reject_reason']) . ($r['reject_by'] ? '<br><small>oleh ' . $e($r['reject_by']) . ($r['reject_date'] ? ', ' . date('d-m-Y H:i', strtotime($r['reject_date'])) : '') . '</small>' : '') : '-' ?></td>
            </tr>
        <?php endforeach; ?>
        </tbody>
    </table>
<?php endif; ?>
