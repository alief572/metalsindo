<?php /* Periksa & keputusan - mockup pricelist_approval.html */ ?>
<div class="box box-primary">
    <div class="box-header with-border"><a href="<?= site_url('pricelist_dasar/approval') ?>" class="btn btn-default btn-sm">&larr; Back</a></div>
    <form method="post" action="<?= site_url('pricelist_dasar/keputusan/' . $p['id']) ?>" onsubmit="return confirm('Simpan keputusan? Baris yang tidak dicentang kembali ke DRAFT.')"><div class="box-body">
        <p><b>No. Pricelist:</b> <?= htmlspecialchars($p['no_pl']) ?> &nbsp; <b>Tanggal:</b> <?= date('d-m-Y', strtotime($p['tgl'])) ?></p>
        <table class="table table-bordered table-condensed"><thead><tr><th>Setujui</th><th>Material</th><th>Tipe</th><th class="text-right">Pricelist baru (Rp/Kg)</th><th class="text-right">Pricelist dirilis saat ini (Rp/Kg)</th></tr></thead><tbody>
            <?php foreach ($p['lines'] as $l) : ?><tr><td><input type="checkbox" name="s[]" value="<?= htmlspecialchars($l['id_material']) ?>" checked><input type="hidden" name="semua[]" value="<?= htmlspecialchars($l['id_material']) ?>"></td>
                <td><?= htmlspecialchars($l['nama']) ?></td><td><?= $l['tipe_lbl'] ?></td><td class="text-right"><b><?= number_format($l['bottom'], 2) ?></b></td><td class="text-right"><?= $l['saat_ini'] === null ? '-' : number_format($l['saat_ini'], 2) ?></td></tr><?php endforeach; ?>
        </tbody></table>
        <div class="form-group"><label>Catatan</label><textarea name="cat" class="form-control" rows="2"></textarea></div>
    </div><div class="box-footer"><button type="submit" class="btn btn-success"><i class="fa fa-check"></i> Simpan Keputusan</button></div></form>
</div>
