<?php /* Approval Pricelist - mockup pricelist_approval.html */ ?>
<div class="box box-primary">
    <div class="box-header with-border"><h3 class="box-title">Approval Pricelist</h3></div>
    <div class="box-body">
        <table class="table table-bordered table-striped"><thead><tr><th>No. Pricelist</th><th>Tanggal</th><th>Disusun oleh</th><th>Baris diajukan</th><th></th></tr></thead><tbody>
            <?php if (!$rows) : ?><tr><td colspan="5" class="text-center text-muted">Tidak ada pricelist yang menunggu keputusan.</td></tr><?php endif; ?>
            <?php foreach ($rows as $p) : ?><tr><td><?= htmlspecialchars($p['no_pl']) ?></td><td><?= date('d-m-Y', strtotime($p['tgl'])) ?></td><td><?= htmlspecialchars($p['created_by']) ?></td><td><?= (int) $p['diajukan'] ?></td>
                <td><a class="btn btn-xs btn-primary" href="<?= site_url('pricelist_dasar/periksa/' . $p['id']) ?>">Periksa</a></td></tr><?php endforeach; ?>
        </tbody></table>
        <div class="callout callout-info">Management dapat <b>menyetujui seluruh baris, sebagian baris, atau menolak</b>. Baris yang disetujui langsung <b>dirilis</b> sebagai pricelist dasar (berlaku semua customer); baris yang tidak disetujui <b>kembali ke DRAFT</b>.</div>
    </div>
</div>
