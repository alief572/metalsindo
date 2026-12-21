<?php
// Halaman jadwal per item (amortisasi/detail/{id}). Harapan memanggil view 'detail' tetapi file view-nya tidak ada;
// view ini dibuat sederhana dengan gaya tabel yang sama dengan modal Jadwal di index.
$status_badge = array(
    'active'     => "<span class='badge bg-green'>Active</span>",
    'completed'  => "<span class='badge bg-blue'>Completed</span>",
    'terminated' => "<span class='badge bg-red'>Terminated</span>",
);
?>
<div class="box box-primary">
    <div class="box-header with-border">
        <div class="pull-left">
            <a href="<?= site_url('amortisasi') ?>" class="btn btn-default btn-sm">
                <i class="fa fa-arrow-left"></i> Kembali
            </a>
        </div>
    </div>
    <div class="box-body">
        <div class="alert alert-info" style="margin-bottom:10px;">
            <i class="fa fa-file-text-o"></i>
            <b><?= html_escape($item['kode']) ?> - <?= html_escape($item['nama_item']) ?></b>
            &nbsp;<?= isset($status_badge[$item['status']]) ? $status_badge[$item['status']] : html_escape($item['status']) ?>
            <br>
            Total Biaya: <b>Rp <?= number_format($item['total_debit']) ?></b>
            &nbsp;|&nbsp; Periode: <?= date('d/m/Y', strtotime($item['tgl_mulai'])) ?> s/d <?= date('d/m/Y', strtotime($item['tgl_selesai'])) ?>
            <br>
            (D) <?= html_escape($item['coa_debit']) ?> <?= html_escape($item['nm_coa_debit']) ?>
            &nbsp;|&nbsp; (K) <?= html_escape($item['coa_kredit']) ?> <?= html_escape($item['nm_coa_kredit']) ?>
        </div>

        <table class="table table-bordered table-striped table-condensed" width="100%">
            <thead>
                <tr class="bg-blue">
                    <th class="text-center" width="40">#</th>
                    <th class="text-center">Periode</th>
                    <th class="text-center">Nilai Amortisasi</th>
                    <th class="text-center">Saldo Awal</th>
                    <th class="text-center">Saldo Akhir</th>
                    <th class="text-center">Status Jurnal</th>
                </tr>
            </thead>
            <tbody>
                <?php if (empty($schedule)) : ?>
                    <tr>
                        <td colspan="6" class="text-center">Tidak ada data</td>
                    </tr>
                <?php endif; ?>
                <?php foreach ($schedule as $i => $row) : ?>
                    <tr>
                        <td class="text-center"><?= $i + 1 ?></td>
                        <td class="text-center"><?= (isset($bulan_nama[$row['bulan']]) ? $bulan_nama[$row['bulan']] : $row['bulan']) . ' ' . $row['tahun'] ?></td>
                        <td class="text-right"><?= number_format($row['nilai_amort']) ?></td>
                        <td class="text-right"><?= number_format($row['saldo_awal']) ?></td>
                        <td class="text-right"><?= number_format($row['saldo_akhir']) ?></td>
                        <td class="text-center">
                            <?php if ($row['flag'] == 'Y') : ?>
                                <span class="badge bg-green">Dijurnal</span>
                            <?php else : ?>
                                <span class="badge bg-red">Belum</span>
                            <?php endif; ?>
                            <?php if (!empty($row['nomor_jurnal'])) : ?>
                                <br><small class="text-muted"><?= html_escape($row['nomor_jurnal']) ?></small>
                            <?php endif; ?>
                        </td>
                    </tr>
                <?php endforeach; ?>
            </tbody>
        </table>
    </div>
</div>
