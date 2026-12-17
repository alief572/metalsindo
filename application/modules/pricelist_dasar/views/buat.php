<?php /* Buat Pricelist - mockup pricelist_dasar.html */ ?>
<div class="box box-primary">
    <div class="box-header with-border"><a href="<?= site_url('pricelist_dasar') ?>" class="btn btn-default btn-sm">&larr; Back</a> <b>Buat Pricelist</b></div>
    <form method="post" action="<?= site_url('pricelist_dasar/simpan') ?>"><div class="box-body">
        <?php if ($this->session->flashdata('pl_err')) : ?><div class="alert alert-danger"><?= htmlspecialchars($this->session->flashdata('pl_err')) ?></div><?php endif; ?>
        <?php if (!$ok) : ?><div class="callout callout-warning">Belum ada costing LENGKAP. Jalankan <b>Update Costing</b> di menu Product Costing terlebih dahulu.</div><?php endif; ?>
        <p>Pilih material yang diikutkan (hanya costing <b>LENGKAP</b>).</p>
        <div class="form-inline" style="margin-bottom:8px"><label>Tipe &nbsp;</label><select id="fp" class="form-control input-sm"><option value="">Semua Tipe</option><option value="FERROUS">Ferrous</option><option value="NONFERROUS">Non Ferrous</option></select>
            <small id="fpn" class="text-muted"></small></div>
        <table class="table table-bordered table-condensed"><thead><tr><th></th><th>Material</th><th>Bentuk</th><th>Tipe</th><th class="text-right">Pricelist (Rp/Kg)</th></tr></thead><tbody>
            <?php foreach ($ok as $m) : ?><tr data-t="<?= $m['tipe'] ?>"><td><input type="checkbox" name="m[]" value="<?= htmlspecialchars($m['id']) ?>" checked></td><td><?= htmlspecialchars($m['nama']) ?></td><td><?= htmlspecialchars($m['bentuk']) ?></td>
                <td><?= $m['tipe'] === 'FERROUS' ? 'Ferrous' : 'Non Ferrous' ?></td><td class="text-right"><?= number_format($m['bottom'], 2) ?></td></tr><?php endforeach; ?>
        </tbody></table>
        <?php if ($skip) : ?><div class="callout callout-warning">Tidak ikut (costing SEBAGIAN): <?= htmlspecialchars(implode(', ', array_column($skip, 'nama'))) ?></div><?php endif; ?>
    </div><div class="box-footer"><button type="submit" class="btn btn-primary"<?= $ok ? '' : ' disabled' ?>>Buat Draft</button></div></form>
</div>
<script>
    $(function () {
        function ap() { var v = $('#fp').val(), n = 0; $('tbody tr[data-t]').each(function () { var on = !v || $(this).data('t') === v; $(this).toggle(on); $(this).find('input').prop('checked', on); if (on) { n++; } }); $('#fpn').text(n + ' material ditampilkan dan dipilih'); }
        $('#fp').on('change', ap); ap();
    });
</script>
