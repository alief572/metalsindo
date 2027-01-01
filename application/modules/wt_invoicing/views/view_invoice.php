<?php defined('BASEPATH') || exit('No direct script access allowed'); ?>

<div class="box box-primary">
	<div class="box-header with-border">
		<h3 class="box-title"><i class="fa fa-file-text-o"></i> Detail Invoice</h3>
		<div class="box-tools pull-right">
			<a href="<?= base_url('wt_invoicing') ?>" class="btn btn-danger btn-sm">
				<i class="fa fa-arrow-left"></i> Kembali
			</a>
			<?php if (!empty($header)) : ?>
				<a href="<?= base_url('wt_invoicing/PrintInvoice/' . $header->no_invoice) ?>" target="_blank" class="btn btn-success btn-sm">
					<i class="fa fa-print"></i> Print Invoice
				</a>
			<?php endif; ?>
		</div>
	</div>
	<div class="box-body">
		<?php if (empty($header)) : ?>
			<div class="alert alert-warning">Data invoice <strong><?= htmlspecialchars($no_invoice) ?></strong> tidak ditemukan.</div>
		<?php else : ?>
			<div class="row">
				<div class="col-sm-6">
					<table class="table table-condensed table-borderless">
						<tr>
							<th width="35%">No. Invoice</th>
							<td>: <?= htmlspecialchars($header->no_surat) ?> <small class="text-muted">(<?= htmlspecialchars($header->no_invoice) ?>)</small></td>
						</tr>
						<tr>
							<th>Tanggal Invoice</th>
							<td>: <?= !empty($header->tgl_invoice) ? date('d-m-Y', strtotime($header->tgl_invoice)) : '-' ?></td>
						</tr>
						<tr>
							<th>Customer</th>
							<td>: <?= htmlspecialchars(strtoupper((string) $header->name_customer)) ?></td>
						</tr>
						<tr>
							<th>No. DO</th>
							<td>: <?= htmlspecialchars((string) $header->no_do) ?></td>
						</tr>
						<tr>
							<th>No. PO</th>
							<td>: <?= htmlspecialchars((string) $header->no_po) ?></td>
						</tr>
					</table>
				</div>
				<div class="col-sm-6">
					<table class="table table-condensed table-borderless">
						<tr>
							<th width="35%">Term of Payment</th>
							<td>: <?= htmlspecialchars((string) $header->nama_top) ?></td>
						</tr>
						<tr>
							<th>Persentase</th>
							<td>: <?= number_format((float) $header->persentase, 2) ?> %</td>
						</tr>
						<tr>
							<th>DPP</th>
							<td>: <?= number_format((float) $header->dpp, 2) ?></td>
						</tr>
						<tr>
							<th>PPN</th>
							<td>: <?= number_format((float) $header->nilai_ppn, 2) ?></td>
						</tr>
						<tr>
							<th>Total Invoice</th>
							<td>: <strong><?= number_format((float) $header->nilai_invoice, 2) ?></strong></td>
						</tr>
					</table>
				</div>
			</div>

			<hr>
			<h4><i class="fa fa-list"></i> Item Invoice</h4>
			<div class="table-responsive">
				<table class="table table-bordered table-striped">
					<thead>
						<tr class="bg-blue">
							<th class="text-center" width="5%">#</th>
							<th>Material / Produk</th>
							<th class="text-right">Qty</th>
							<th class="text-right">Harga Satuan</th>
							<th class="text-right">Diskon</th>
							<th class="text-right">Freight Cost</th>
							<th class="text-right">Total Harga</th>
						</tr>
					</thead>
					<tbody>
						<?php if (empty($detail)) : ?>
							<tr>
								<td colspan="7" class="text-center text-muted">Tidak ada detail item.</td>
							</tr>
						<?php else : ?>
							<?php $n = 0; foreach ($detail as $d) : $n++; ?>
								<tr>
									<td class="text-center"><?= $n ?></td>
									<td><?= htmlspecialchars((string) $d->nama_produk) ?></td>
									<td class="text-right"><?= number_format((float) $d->qty_invoice, 2) ?></td>
									<td class="text-right"><?= number_format((float) $d->harga_satuan, 2) ?></td>
									<td class="text-right"><?= number_format((float) $d->nilai_diskon, 2) ?></td>
									<td class="text-right"><?= number_format((float) $d->freight_cost, 2) ?></td>
									<td class="text-right"><?= number_format((float) $d->total_harga, 2) ?></td>
								</tr>
							<?php endforeach; ?>
						<?php endif; ?>
					</tbody>
				</table>
			</div>
		<?php endif; ?>
	</div>
</div>

<div class="box box-info">
	<div class="box-header with-border">
		<h3 class="box-title"><i class="fa fa-book"></i> Informasi Jurnal Invoicing</h3>
	</div>
	<div class="box-body">
		<?php if (!empty($jurnal['details'])) : ?>
			<?php if (!empty($jurnal['headers'])) : ?>
				<div class="row" style="margin-bottom: 10px;">
					<?php foreach ($jurnal['headers'] as $jh) : ?>
						<div class="col-sm-4">
							<strong>No. Jurnal:</strong> <?= htmlspecialchars($jh->nomor) ?>
						</div>
						<div class="col-sm-4">
							<strong>Tanggal Jurnal:</strong> <?= !empty($jh->tgl) ? date('d-m-Y', strtotime($jh->tgl)) : '-' ?>
						</div>
						<div class="col-sm-4">
							<strong>Total:</strong> <?= number_format((float) $jh->jml) ?>
						</div>
					<?php endforeach; ?>
				</div>
			<?php endif; ?>
			<div class="table-responsive">
				<table class="table table-bordered table-striped">
					<thead>
						<tr class="bg-blue">
							<th class="text-center" width="5%">#</th>
							<th width="14%">No. Jurnal</th>
							<th width="12%">No. Perkiraan</th>
							<th width="20%">Nama Perkiraan</th>
							<th width="23%">Keterangan</th>
							<th width="10%">No. Reff</th>
							<th class="text-right" width="8%">Debet</th>
							<th class="text-right" width="8%">Kredit</th>
						</tr>
					</thead>
					<tbody>
						<?php
						$jn = 0;
						$tot_d = 0;
						$tot_k = 0;
						foreach ($jurnal['details'] as $jd) :
							$jn++;
							$tot_d += (float) $jd->debet;
							$tot_k += (float) $jd->kredit;
						?>
							<tr>
								<td class="text-center"><?= $jn ?></td>
								<td><?= htmlspecialchars($jd->nomor) ?></td>
								<td><?= htmlspecialchars($jd->no_perkiraan) ?></td>
								<td><?= htmlspecialchars((string) $jd->nama_perkiraan) ?></td>
								<td><?= htmlspecialchars((string) $jd->keterangan) ?></td>
								<td><?= htmlspecialchars((string) $jd->no_reff) ?></td>
								<td class="text-right"><?= number_format((float) $jd->debet) ?></td>
								<td class="text-right"><?= number_format((float) $jd->kredit) ?></td>
							</tr>
						<?php endforeach; ?>
					</tbody>
					<tfoot>
						<tr style="font-weight: bold; background: #f9f9f9;">
							<td colspan="6" class="text-right">Total</td>
							<td class="text-right"><?= number_format($tot_d) ?></td>
							<td class="text-right"><?= number_format($tot_k) ?></td>
						</tr>
					</tfoot>
				</table>
			</div>
		<?php else : ?>
			<p class="text-muted" style="margin-bottom: 0;">Belum ada data jurnal untuk invoice ini.</p>
		<?php endif; ?>
	</div>
</div>
