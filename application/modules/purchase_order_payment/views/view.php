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

<div class="text-right no-print" style="margin-bottom:10px"><button type="button" class="btn btn-sm btn-primary btn_print_invoice"><i class="fa fa-print"></i> Print</button></div>
<div id="print_invoice_area">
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
    <tr><th>DPP <small><?= (float) $inv['ppn_amount'] == 0 ? '(tanpa PPN)' : '(Nilai × 11/12)' ?></small></th><td class="text-right"><?= number_format($inv['dpp'], 2, ',', '.') ?></td></tr>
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

<?php
$jurnal = $jurnal ?? [];
$no_jurnal = !empty($inv['no_jurnal']) ? $inv['no_jurnal'] : ($jurnal[0]['nomor'] ?? '');
?>
<h5>Jurnal</h5>
<?php if (empty($jurnal)): ?>
<div class="text-muted" style="margin-bottom:12px">
    Belum ada jurnal<?= $tipe !== 'DP' ? ' (jurnal otomatis saat ini hanya dibuat untuk invoice DP)' : '' ?>.
</div>
<?php else: ?>
<table class="table table-bordered table-condensed" style="margin-bottom:6px">
    <tr><th width="40%">No. Jurnal</th><td><?= htmlspecialchars($no_jurnal) ?></td></tr>
    <tr><th>Tanggal Jurnal</th><td><?= $jurnal[0]['tanggal'] ? date('d-m-Y', strtotime($jurnal[0]['tanggal'])) : '-' ?></td></tr>
    <tr><th>Keterangan</th><td><?= htmlspecialchars($jurnal[0]['keterangan'] ?? '') ?></td></tr>
    <tr><th>Status Posting</th><td><?= ($jurnal[0]['stspos'] ?? '0') === '1' ? 'Sudah diposting' : 'Belum diposting' ?></td></tr>
    <?php $jv_valas = (float) ($jurnal[0]['kurs_transaksi'] ?? 0) > 0; ?>
    <?php if ($jv_valas): ?>
    <tr><th>Kurs Transaksi</th><td><?= number_format((float) $jurnal[0]['kurs_transaksi'], 2, ',', '.') ?></td></tr>
    <?php endif; ?>
</table>
<table class="table table-bordered table-condensed">
    <thead>
        <tr>
            <th>No. Akun</th>
            <th>Nama Akun</th>
            <?php if ($jv_valas): ?>
            <th class="text-right">Debet (<?= htmlspecialchars($inv['curr']) ?>)</th>
            <th class="text-right">Kredit (<?= htmlspecialchars($inv['curr']) ?>)</th>
            <?php endif; ?>
            <th class="text-right">Debet (IDR)</th>
            <th class="text-right">Kredit (IDR)</th>
        </tr>
    </thead>
    <tbody>
        <?php $tot_d = 0; $tot_k = 0; $tot_vd = 0; $tot_vk = 0;
        foreach ($jurnal as $j):
            $tot_d += (float) $j['debet']; $tot_k += (float) $j['kredit'];
            $tot_vd += (float) $j['nilai_valas_debet']; $tot_vk += (float) $j['nilai_valas_kredit']; ?>
        <tr>
            <td><?= htmlspecialchars($j['no_perkiraan']) ?></td>
            <td><?= htmlspecialchars($j['nama_akun'] ?? '-') ?></td>
            <?php if ($jv_valas): ?>
            <td class="text-right"><?= number_format((float) $j['nilai_valas_debet'], 2, ',', '.') ?></td>
            <td class="text-right"><?= number_format((float) $j['nilai_valas_kredit'], 2, ',', '.') ?></td>
            <?php endif; ?>
            <td class="text-right"><?= number_format((float) $j['debet'], 0, ',', '.') ?></td>
            <td class="text-right"><?= number_format((float) $j['kredit'], 0, ',', '.') ?></td>
        </tr>
        <?php endforeach; ?>
    </tbody>
    <tfoot>
        <tr>
            <th colspan="2" class="text-right">Total</th>
            <?php if ($jv_valas): ?>
            <th class="text-right"><?= number_format($tot_vd, 2, ',', '.') ?></th>
            <th class="text-right"><?= number_format($tot_vk, 2, ',', '.') ?></th>
            <?php endif; ?>
            <th class="text-right"><?= number_format($tot_d, 0, ',', '.') ?></th>
            <th class="text-right"><?= number_format($tot_k, 0, ',', '.') ?></th>
        </tr>
    </tfoot>
</table>
<?php endif; ?>
</div>
<script>
$(document).off('click', '.btn_print_invoice').on('click', '.btn_print_invoice', function () {
    var w = window.open('', '_blank', 'width=900,height=700');
    var css = '';
    $('link[rel="stylesheet"]').each(function () { css += '<link rel="stylesheet" href="' + this.href + '">'; });
    w.document.write('<html><head><title>Detail Invoice</title><meta charset="utf-8">' + css +
        '<style>body{padding:15px;font-size:12px}@media print{.label{border:1px solid #000;color:#000!important;background:none!important}}</style></head><body>' +
        '<h4>Detail Invoice <?= htmlspecialchars($inv['id'], ENT_QUOTES) ?></h4>' +
        $('#print_invoice_area').html() + '</body></html>');
    w.document.close();
    w.focus();
    setTimeout(function () { w.print(); w.close(); }, 500);
});
</script>
