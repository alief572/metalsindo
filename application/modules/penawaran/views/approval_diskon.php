<?php /* Approval Diskon Penawaran oleh Direktur (A6, K43) - mockup approval_diskon.html */ ?>
<div class="box box-primary"><div class="box-header with-border"><h3 class="box-title">Approval Diskon Penawaran</h3></div>
	<div class="box-body">
		<table class="table table-bordered table-striped"><thead><tr><th>No. Penawaran</th><th>Customer</th><th>Tanggal</th><th class="text-right">Total Quotation</th><th class="text-right">Diskon %</th><th>Item di bawah Pricelist</th><th></th></tr></thead><tbody>
			<?php if (!$rows) : ?><tr><td colspan="7" class="text-center text-muted">Tidak ada penawaran yang menunggu approval diskon.</td></tr><?php endif; ?>
			<?php foreach ($rows as $r) : ?><tr><td><?= htmlspecialchars($r->no_penawaran) ?></td><td><?= htmlspecialchars((string) $r->nm_customer) ?></td><td><?= $r->tgl_penawaran ? date('d-m-Y', strtotime($r->tgl_penawaran)) : '' ?></td>
				<td class="text-right"><?= number_format($r->st['tot'], 0) ?></td><td class="text-right"><?= number_format($r->st['pct'], 2) ?></td><td><?= (int) $r->st['below'] ?></td>
				<td><a class="btn btn-xs btn-primary" href="<?= site_url('penawaran/periksa_diskon/' . $r->no_penawaran) ?>">Periksa</a></td></tr><?php endforeach; ?>
		</tbody></table>
		<div class="callout callout-info">Antrean <b>Approval Diskon oleh Direktur</b>: penawaran dengan <b>diskon lebih dari 5%</b> atau item yang <b>Price Quotation-nya di bawah Pricelist</b>. Jika disetujui, diskon berlaku; jika ditolak, penawaran dikembalikan ke Sales untuk direvisi.</div>
	</div></div>
