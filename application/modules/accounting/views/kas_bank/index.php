<?php
/* Index Uang Masuk / Uang Keluar. $cfg dari Acc_kas_bank_controller. */
$ENABLE_ADD = ($kdcab !== null) && $active && has_permission('Accounting.Add');
$tot   = 0;
$n_man = 0;
foreach ($results as $r) {
	if ($r->batal !== '1') {
		$tot += (float) $r->jml;
	}
	if ($r->manual) {
		$n_man++;
	}
}
?>
<link rel="stylesheet" href="<?= base_url('assets/plugins/datatables/dataTables.bootstrap.css') ?>">
<style>
	.kb-num { font-family: Consolas, monospace; text-align: right; white-space: nowrap; }
	.kb-no { font-family: Consolas, monospace; white-space: nowrap; }
	#tbl-kb tr.kb-batal td { color: #999; text-decoration: line-through; }
</style>

<div class="row">
	<div class="col-md-4 col-sm-6"><div class="info-box"><span class="info-box-icon bg-<?= $cfg['color'] ?>"><i class="<?= $cfg['icon'] ?>"></i></span>
		<div class="info-box-content"><span class="info-box-text">Total <?= html_escape($cfg['menu']) ?> <?= $sel ? html_escape($sel['label']) : '' ?></span>
			<span class="info-box-number kb-num" style="text-align:left"><?= number_format($tot, 0, ',', '.') ?></span></div></div></div>
	<div class="col-md-4 col-sm-6"><div class="info-box"><span class="info-box-icon bg-aqua"><i class="fa fa-list"></i></span>
		<div class="info-box-content"><span class="info-box-text">Jumlah <?= $cfg['kode'] ?></span>
			<span class="info-box-number"><?= count($results) ?> <small>(<?= $n_man ?> input manual)</small></span></div></div></div>
</div>

<div class="box box-primary">
	<div class="box-header with-border">
		<h3 class="box-title"><?= html_escape($cfg['judul']) ?></h3>
		<form method="get" action="<?= site_url($cfg['route']) ?>" style="display:inline-block; margin-left:10px;">
			<?php if ($periods) : ?>
				<select name="periode" class="form-control input-sm" style="display:inline-block; width:auto;" onchange="this.form.submit()" title="Periode">
					<?php foreach ($periods as $p) : ?>
						<option value="<?= $p['label'] ?>" <?= $sel && $p['label'] === $sel['label'] ? 'selected' : '' ?>>
							<?= $p['label'] ?><?= $active && $active['label'] === $p['label'] ? ' (aktif)' : '' ?>
						</option>
					<?php endforeach; ?>
				</select>
			<?php endif; ?>
			<label class="checkbox-inline" style="margin-left:10px">
				<input type="checkbox" name="batal" value="1" <?= $with_batal ? 'checked' : '' ?> onchange="this.form.submit()"> Tampilkan yang batal
			</label>
		</form>
		<div class="box-tools pull-right">
			<?php if ($ENABLE_ADD) : ?>
				<a href="<?= site_url($cfg['route'] . '/add') ?>" class="btn btn-success btn-sm"><i class="fa fa-plus"></i> Input <?= html_escape($cfg['menu']) ?></a>
			<?php endif; ?>
		</div>
	</div>
	<div class="box-body">
		<?php if ($sel && $block !== null) : ?>
			<div class="alert alert-info" style="padding:8px 12px">Periode <?= html_escape($sel['label']) ?>: <?= html_escape($block) ?> <?= $cfg['kode'] ?> hanya bisa dilihat.</div>
		<?php endif; ?>
		<div class="table-responsive">
			<table id="tbl-kb" class="table table-bordered table-hover table-condensed" style="width:100%">
				<thead>
					<tr>
						<th width="140">No. <?= $cfg['kode'] ?></th>
						<th width="85">Tanggal</th>
						<th width="110">Metode / Reff</th>
						<th><?= html_escape($cfg['party_label']) ?></th>
						<th>Note</th>
						<th width="120" class="text-right">Jumlah</th>
						<th width="70" class="text-center">Sumber</th>
					</tr>
				</thead>
				<tbody>
					<?php foreach ($results as $r) :
						$pihak = trim((string) $r->pihak);
						if ($pihak === '' || $pihak === '-') {
							$pihak = (string) $r->customer;
						}
						$reff = trim((string) $r->no_reff);
					?>
						<tr class="<?= $r->batal === '1' ? 'kb-batal' : '' ?>">
							<td class="kb-no"><a href="<?= site_url($cfg['route'] . '/edit/' . rawurlencode($r->nomor)) ?>"><?= html_escape($r->nomor) ?></a></td>
							<td data-order="<?= html_escape($r->tgl) ?>"><?= $r->tgl && $r->tgl !== '0000-00-00' ? date('d-m-Y', strtotime($r->tgl)) : '-' ?></td>
							<td><?= html_escape((string) $r->jenis_reff) ?><?= $reff !== '' && $reff !== $r->jenis_reff ? '<br><small class="text-muted">' . html_escape($reff) . '</small>' : '' ?></td>
							<td><?= html_escape($pihak) ?></td>
							<td><?= html_escape((string) $r->note) ?></td>
							<td class="kb-num" data-order="<?= (float) $r->jml ?>"><?= number_format((float) $r->jml, 0, ',', '.') ?></td>
							<td class="text-center">
								<?php if ($r->batal === '1') : ?><span class="label label-danger">Batal</span>
								<?php elseif ($r->manual) : ?><span class="label label-primary">Manual</span>
								<?php else : ?><span class="label label-default" title="Dibuat modul ERP">ERP</span><?php endif; ?>
							</td>
						</tr>
					<?php endforeach; ?>
				</tbody>
				<tfoot>
					<tr><th colspan="5" class="text-right">Total (tanpa batal)</th><th class="kb-num"><?= number_format($tot, 0, ',', '.') ?></th><th></th></tr>
				</tfoot>
			</table>
		</div>
	</div>
</div>

<script src="<?= base_url('assets/plugins/datatables/jquery.dataTables.min.js') ?>"></script>
<script src="<?= base_url('assets/plugins/datatables/dataTables.bootstrap.min.js') ?>"></script>
<script>
$(function () {
	$('#tbl-kb').DataTable({
		order: [[1, 'desc'], [0, 'desc']],
		pageLength: 25,
		language: {
			search: 'Cari:', lengthMenu: 'Tampil _MENU_', info: '_START_-_END_ dari _TOTAL_ <?= $cfg['kode'] ?>',
			infoEmpty: 'Tidak ada data', infoFiltered: '(disaring dari _MAX_)', zeroRecords: 'Data tidak ditemukan',
			paginate: { previous: '&laquo;', next: '&raquo;' }
		}
	});
});
</script>
