<?php /* Pricelist Dasar - mockup pricelist_dasar.html (A5) */
$lbl = ['DRAFT' => 'default', 'DIAJUKAN' => 'warning', 'DIRILIS' => 'success'];
$cnt = function ($p, $s) { return count(array_filter($p['lines'], function ($l) use ($s) { return $l['status'] === $s; })); };
?>
<div class="box box-primary">
    <div class="box-header with-border"><h3 class="box-title">Pricelist Dasar</h3>
        <?php if ($can_manage) : ?><a href="<?= site_url('pricelist_dasar/buat') ?>" class="btn btn-success btn-sm pull-right"><i class="fa fa-plus"></i> Buat Pricelist</a><?php endif; ?></div>
    <div class="box-body">
        <form method="get" class="form-inline" style="margin-bottom:10px"><label>Tipe &nbsp;</label>
            <select name="tipe" class="form-control input-sm" onchange="this.form.submit()"><option value="">Semua Tipe</option>
                <option value="FERROUS"<?= $ftipe === 'FERROUS' ? ' selected' : '' ?>>Ferrous</option><option value="NONFERROUS"<?= $ftipe === 'NONFERROUS' ? ' selected' : '' ?>>Non Ferrous</option></select></form>
        <table class="table table-bordered table-striped">
            <thead><tr><th>No. Pricelist</th><th>Tanggal</th><th>Status</th><th>Baris</th><th>DIRILIS / DIAJUKAN / DRAFT</th><th></th></tr></thead>
            <tbody>
                <?php $n = 0; foreach ($rows as $p) : if (!$p['lines']) { continue; } $n++; ?>
                    <tr><td><?= htmlspecialchars($p['no_pl']) ?></td><td><?= date('d-m-Y', strtotime($p['tgl'])) ?></td>
                        <td><span class="label label-<?= $lbl[$p['status']] ?>"><?= $p['status'] ?></span></td><td><?= count($p['lines']) ?></td>
                        <td><?= $cnt($p, 'DIRILIS') . ' / ' . $cnt($p, 'DIAJUKAN') . ' / ' . $cnt($p, 'DRAFT') ?></td>
                        <td><a class="btn btn-xs btn-primary" href="<?= site_url('pricelist_dasar/detail/' . $p['id']) ?>"><i class="fa fa-list"></i> Detail</a></td></tr>
                <?php endforeach; ?>
                <?php if (!$n) : ?><tr><td colspan="6" class="text-center text-muted">Belum ada pricelist.</td></tr><?php endif; ?>
            </tbody>
        </table>
        <div class="callout callout-info">Satuan pricelist <b>Rp/Kg</b>, berlaku untuk <b>semua customer</b>. Hanya costing berstatus <b>LENGKAP</b> (hasil Update Costing) yang dapat masuk pricelist.
            Pricelist boleh memuat sebagian material dan dirilis parsial; baris yang tidak disetujui kembali ke DRAFT. Penawaran memakai pricelist yang sudah <b>DIRILIS</b>.</div>
    </div>
</div>
