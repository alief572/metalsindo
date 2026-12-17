<?php /* Periksa dan putuskan approval diskon (A6, K43) */ ?>
<div class="box box-primary"><div class="box-header with-border"><a href="<?= site_url('penawaran/approval_diskon') ?>" class="btn btn-default btn-sm">&larr; Back</a></div>
	<form method="post" action="<?= site_url('penawaran/putus_diskon') ?>"><div class="box-body">
		<input type="hidden" name="no_penawaran" value="<?= htmlspecialchars($h->no_penawaran) ?>">
		<p><b>No. Penawaran:</b> <?= htmlspecialchars($h->no_penawaran) ?> &nbsp; <b>Customer:</b> <?= htmlspecialchars((string) $h->nm_customer) ?></p>
		<p><b>Total Quotation:</b> Rp <?= number_format($st['tot'], 0) ?> &nbsp; <b>Diskon:</b> <?= number_format($st['pct'], 2) ?>% (Rp <?= number_format($st['rp'], 0) ?>) &nbsp; <b>Setelah diskon:</b> Rp <?= number_format($st['net'], 0) ?></p>
		<?php if ($st['pct'] > 5) : ?><div class="alert alert-warning">Diskon lebih dari 5%.</div><?php endif; ?>
		<?php if ($items) : ?><h4>Item di bawah Pricelist</h4>
			<table class="table table-bordered table-condensed"><thead><tr><th>Material</th><th class="text-right">Pricelist (Rp/Kg)</th><th class="text-right">Price Quotation (Rp/Kg)</th></tr></thead><tbody>
				<?php foreach ($items as $i) : ?><tr><td><?= htmlspecialchars((string) $i->nama) ?></td><td class="text-right"><?= number_format($i->bottom, 0) ?></td><td class="text-right"><?= number_format($i->harga_penawaran_cust, 0) ?></td></tr><?php endforeach; ?>
			</tbody></table><?php endif; ?>
		<div class="form-group"><label>Catatan</label><textarea name="cat" class="form-control" rows="2"></textarea></div>
	</div><div class="box-footer"><button name="keputusan" value="setuju" class="btn btn-success"><i class="fa fa-check"></i> Setujui</button> <button name="keputusan" value="tolak" class="btn btn-danger" onclick="return confirm('Tolak dan kembalikan ke Sales untuk direvisi?')"><i class="fa fa-times"></i> Tolak</button></div></form></div>
