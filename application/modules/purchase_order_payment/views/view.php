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
    'open'               => ['label' => 'Belum diajukan',     'cls' => 'warning'],
    'partial'            => ['label' => 'Dibayar Sebagian',   'cls' => 'info'],
    'waiting_payment'    => ['label' => 'Menunggu Pembayaran', 'cls' => 'warning'],
    'paid'               => ['label' => 'Lunas',              'cls' => 'success'],
    'rejected'           => ['label' => 'Request Ditolak',    'cls' => 'danger'],
];
$bal = $bal ?? null;
$riwayat = $riwayat ?? [];
$fv = function ($x) { return number_format((float) $x, 2, ',', '.'); };
$st = $status_map[$status] ?? ['label' => $status, 'cls' => 'default'];
?>

<div class="text-right no-print" style="margin-bottom:10px"><button type="button" class="btn btn-sm btn-primary btn_print_invoice"><i class="fa fa-print"></i> Print</button></div>
<div id="print_invoice_area">
<?php if ($status === 'rejected' && !empty($inv['reject_reason'])): ?>
<div class="alert alert-danger">
    <b>Request Payment Ditolak<?= !empty($inv['reject_by']) ? ' oleh ' . htmlspecialchars($inv['reject_by']) : '' ?>.</b> Alasan: <?= htmlspecialchars($inv['reject_reason']) ?><br>
    <small>Perbaiki bila perlu (Edit), lalu <b>ajukan ulang</b> pembayarannya lewat tombol Ajukan.</small>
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
    <tr><th>Jatuh Tempo</th><td><?= !empty($inv['jatuh_tempo']) ? date('d-m-Y', strtotime($inv['jatuh_tempo'])) : '-' ?><?= $bal && $bal['sisa'] > 0 && !empty($inv['jatuh_tempo']) && $inv['jatuh_tempo'] < date('Y-m-d') ? ' <span class="label label-danger">lewat tempo</span>' : '' ?></td></tr>
</table>

<?php if ($bal) : ?>
<h5>Posisi Hutang (<?= htmlspecialchars($inv['curr'] ?: 'IDR') ?>)</h5>
<table class="table table-bordered table-condensed" style="margin-bottom:12px">
    <tr><th width="40%">Hutang</th><td class="text-right"><?= $fv($bal['hutang']) ?></td></tr>
    <tr><th>Sudah dibayar</th><td class="text-right"><?= $fv($bal['paid']) ?></td></tr>
    <tr><th>Sedang diajukan</th><td class="text-right"><?= $fv($bal['pend']) ?></td></tr>
    <tr><th><b>Sisa hutang</b></th><td class="text-right"><b><?= $fv($bal['sisa']) ?></b></td></tr>
</table>
<h5>Riwayat Pengajuan / Cicilan</h5>
<?php if (!$riwayat) : ?>
<p class="text-muted">Belum ada pengajuan. Ajukan pembayaran lewat tombol <b>Ajukan</b> (boleh sebagian).</p>
<?php else : ?>
<table class="table table-bordered table-condensed" style="margin-bottom:12px">
    <thead><tr><th>No. Request</th><th>Tanggal</th><th>Rencana Bayar</th><th class="text-right">Nilai (<?= htmlspecialchars($inv['curr'] ?: 'IDR') ?>)</th><th>Status</th><th>No. Payment</th><th>Alasan Reject</th></tr></thead>
    <tbody>
    <?php foreach ($riwayat as $r) : $s = Purchase_order_payment_model::status_req($r); ?>
        <tr>
            <td><?= htmlspecialchars($r['no_request']) ?></td>
            <td><?= $r['created_on'] ? date('d-m-Y', strtotime($r['created_on'])) : '-' ?></td>
            <td><?= $r['tgl_rencana'] ? date('d-m-Y', strtotime($r['tgl_rencana'])) : '-' ?></td>
            <td class="text-right"><?= $fv($r['nilai_valas'] !== null ? $r['nilai_valas'] : $r['jumlah'] / max(1, (float) $inv['kurs'])) ?></td>
            <td><span class="label label-<?= $s[1] ?>"><?= $s[0] ?></span></td>
            <td><?= htmlspecialchars($r['id_payment'] ?: '-') ?><?= $r['tgl_bayar'] ? '<br><small>' . date('d-m-Y', strtotime($r['tgl_bayar'])) . '</small>' : '' ?></td>
            <td><?= $r['reject_reason'] && ((string) $r['sts_reject'] === '1' || (string) $r['sts_reject_manage'] === '1') ? htmlspecialchars($r['reject_reason']) . ($r['reject_by'] ? '<br><small>oleh ' . htmlspecialchars($r['reject_by']) . '</small>' : '') : '-' ?></td>
        </tr>
    <?php endforeach; ?>
    </tbody>
</table>
<?php endif; ?>
<?php endif; ?>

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
