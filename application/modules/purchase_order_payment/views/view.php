<!-- View detail invoice — dirender di dalam modal -->
<?php
$inv    = $invoice;
$status = $inv['status'] ?? 'draft';
$tipe   = $inv['tipe']   ?? '-';
$src    = $inv['src']    ?? '-';

$status_map = [
    'draft'              => ['label' => 'Draft',              'cls' => 'default'],
    'waiting_checker'    => ['label' => 'Waiting Checker',    'cls' => 'info'],
    'waiting_management' => ['label' => 'Waiting Management', 'cls' => 'primary'],
    'paid'               => ['label' => 'Paid',               'cls' => 'success'],
    'rejected'           => ['label' => 'Rejected',           'cls' => 'danger'],
];
$st = $status_map[$status] ?? ['label' => $status, 'cls' => 'default'];
?>

<?php if ($status === 'rejected' && !empty($inv['reject_reason'])): ?>
<div class="alert alert-danger">
    <b>Request Payment Ditolak.</b> Alasan: <?= htmlspecialchars($inv['reject_reason']) ?><br>
    <small>Klik <b>Edit</b> untuk memperbaiki dan mengirim ulang ke Checker.</small>
</div>
<?php endif; ?>

<table class="table table-bordered table-condensed" style="margin-bottom:12px">
    <tr><th width="40%">ID Invoice</th><td><?= $inv['id'] ?></td></tr>
    <tr><th>Tipe</th><td><?= $tipe ?> / <?= strtoupper($src) ?></td></tr>
    <tr><th>No. PO / Incoming</th><td><?= htmlspecialchars($inv['no_po']) ?></td></tr>
    <tr><th>Supplier</th><td><?= htmlspecialchars($inv['nm_supplier']) ?></td></tr>
    <tr><th>Tanggal Invoice</th><td><?= $inv['invoice_date'] ? date('d-m-Y', strtotime($inv['invoice_date'])) : '-' ?></td></tr>
    <tr><th>Invoice Date (Supplier)</th><td><?= $inv['invoice_date_real'] ? date('d-m-Y', strtotime($inv['invoice_date_real'])) : '-' ?></td></tr>
    <tr><th>Nomor Invoice</th><td><?= htmlspecialchars($inv['invoice_no']) ?></td></tr>
    <tr><th>Nomor Faktur Pajak</th><td><?= htmlspecialchars($inv['no_faktur_pajak']) ?></td></tr>
    <tr><th>Tanggal Faktur Pajak</th><td><?= $inv['tanggal_faktur_pajak'] ? date('d-m-Y', strtotime($inv['tanggal_faktur_pajak'])) : '-' ?></td></tr>
    <tr><th>Bank</th><td><?= htmlspecialchars($inv['bank'] . ' ' . $inv['no_bank'] . ($inv['nm_acc_bank'] ? ' a.n. ' . $inv['nm_acc_bank'] : '')) ?></td></tr>
    <tr><th>Dokumen</th><td><?= $inv['link_doc'] ? '<a href="' . base_url($inv['link_doc']) . '" target="_blank">' . basename($inv['link_doc']) . '</a>' : 'Tidak ada' ?></td></tr>
    <tr><th>Catatan</th><td><?= htmlspecialchars($inv['notes'] ?? '') ?></td></tr>
</table>

<h5>Rincian Nilai</h5>
<table class="table table-bordered table-condensed">
    <tr><th width="40%">Nilai (sebelum PPN)</th><td class="text-right"><?= number_format($inv['total_pembelian'], 2, ',', '.') ?></td></tr>
    <tr><th>DPP <small>(Nilai × 11/12)</small></th><td class="text-right"><?= number_format($inv['dpp'], 2, ',', '.') ?></td></tr>
    <tr><th>PPn <small>(12% × DPP)</small></th><td class="text-right"><?= number_format($inv['ppn_amount'], 2, ',', '.') ?></td></tr>
    <tr><th><b>Nilai Invoice</b></th><td class="text-right"><b><?= $inv['curr'] ?> <?= number_format($inv['total_invoice'], 2, ',', '.') ?></b></td></tr>
    <?php if ($inv['curr'] !== 'IDR' && $inv['kurs'] > 1): ?>
    <tr><th>Kurs</th><td class="text-right"><?= number_format($inv['kurs'], 2, ',', '.') ?></td></tr>
    <tr><th>Nilai Rupiah</th><td class="text-right">Rp <?= number_format($inv['total_invoice'] * $inv['kurs'], 0, ',', '.') ?></td></tr>
    <?php endif; ?>
</table>

<h5>Status</h5>
<table class="table table-bordered table-condensed">
    <tr><th width="40%">Status Invoice</th><td><span class="label label-<?= $st['cls'] ?>"><?= $st['label'] ?></span></td></tr>
    <tr><th>No. Request Payment</th><td><?= htmlspecialchars($inv['no_payment'] ?? '-') ?></td></tr>
    <tr><th>No. Payment</th><td><?= htmlspecialchars($inv['rp_status'] === 'paid' ? ($inv['no_payment'] ?? '-') : '-') ?></td></tr>
</table>
