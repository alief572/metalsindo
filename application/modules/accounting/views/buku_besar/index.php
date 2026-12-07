<?php
$keys   = array_keys($accounts);
$v_dari = $dari !== '' && isset($accounts[$dari]) ? $dari : ($keys ? $keys[0] : '');
$v_smp  = $sampai !== '' && isset($accounts[$sampai]) ? $sampai : ($keys ? end($keys) : '');
$qs     = $sel ? http_build_query(array('periode' => $sel['label'], 'dari' => $v_dari, 'sampai' => $v_smp, 'aktif' => $aktif ? '1' : '0')) : '';
?>
<style>
	.lg-num { text-align: right; font-family: Consolas, monospace; white-space: nowrap; }
	.lg-no { font-family: Consolas, monospace; white-space: nowrap; }
	.lg-table tr.lg-acc td { background: #eef3f8; border-top: 2px solid #3c8dbc; }
	.lg-table tr.lg-end td { background: #fafafa; }
</style>

<?php if ($kdcab === null) : ?>
	<div class="callout callout-danger"><p>Data cabang kosong.</p></div>
<?php elseif (!$periods) : ?>
	<div class="callout callout-warning"><p>Belum ada periode di acc_coa cabang <?= html_escape($kdcab) ?>.</p></div>
<?php endif; ?>

<div class="box box-primary">
	<div class="box-header with-border"><h3 class="box-title">Laporan Ledger</h3></div>
	<form method="get" action="<?= site_url('accounting/buku_besar') ?>" class="form-horizontal" id="form-lg">
		<div class="box-body">
			<div class="form-group">
				<label class="col-sm-2 control-label">Periode</label>
				<div class="col-sm-3">
					<select name="periode" class="form-control" id="f-periode">
						<?php foreach ($periods as $p) : ?>
							<option value="<?= $p['label'] ?>" <?= $sel && $p['label'] === $sel['label'] ? 'selected' : '' ?>>
								<?= $p['label'] ?><?= $active && $active['label'] === $p['label'] ? ' (aktif)' : '' ?>
							</option>
						<?php endforeach; ?>
					</select>
				</div>
				<div class="col-sm-4" style="padding-top:7px">
					<?php if ($per_row) : ?>
						<?php if ($per_row->stslock === '1') : ?><span class="label label-danger">Ditutup</span>
						<?php elseif ($per_row->stspost === '1') : ?><span class="label label-success">Sudah diposting</span>
						<?php else : ?><span class="label label-default">Belum diposting</span><?php endif; ?>
					<?php endif; ?>
				</div>
			</div>
			<div class="form-group">
				<label class="col-sm-2 control-label">Dari No. COA</label>
				<div class="col-sm-4">
					<select name="dari" class="form-control lg-coa" style="width:100%">
						<?php foreach ($accounts as $no => $nama) : ?>
							<option value="<?= html_escape($no) ?>" <?= $no === $v_dari ? 'selected' : '' ?>><?= html_escape($no . '  ' . $nama) ?></option>
						<?php endforeach; ?>
					</select>
				</div>
				<label class="col-sm-2 control-label">Sampai No. COA</label>
				<div class="col-sm-4">
					<select name="sampai" class="form-control lg-coa" style="width:100%">
						<?php foreach ($accounts as $no => $nama) : ?>
							<option value="<?= html_escape($no) ?>" <?= $no === $v_smp ? 'selected' : '' ?>><?= html_escape($no . '  ' . $nama) ?></option>
						<?php endforeach; ?>
					</select>
				</div>
			</div>
			<div class="form-group">
				<div class="col-sm-offset-2 col-sm-10">
					<input type="hidden" name="aktif" value="0">
					<label class="checkbox-inline"><input type="checkbox" name="aktif" value="1" <?= $aktif ? 'checked' : '' ?>> Hanya akun yang bersaldo atau bermutasi</label>
				</div>
			</div>
		</div>
		<div class="box-footer">
			<button type="submit" class="btn btn-success" <?= $accounts ? '' : 'disabled' ?>><i class="fa fa-search"></i> Tampilkan</button>
			<?php if ($result) : ?>
				<a href="<?= site_url('accounting/buku_besar/excel?' . $qs) ?>" class="btn btn-default"><i class="fa fa-file-excel-o"></i> Excel</a>
			<?php endif; ?>
		</div>
	</form>
</div>

<?php if ($result) : ?>
	<?php if ($result['truncated']) : ?>
		<div class="alert alert-warning">Baris jurnal melebihi <?= number_format(Acc_ledger_model::MAX_ROWS, 0, ',', '.') ?>. Persempit rentang No. COA.</div>
	<?php endif; ?>
	<?php if ($result['posting_selisih']) : ?>
		<div class="alert alert-info"><?= count($result['posting_selisih']) ?> akun punya mutasi jurnal yang berbeda dengan hasil posting.
			Saldo awal bulan berikutnya baru ikut berubah setelah <a href="<?= site_url('accounting/posting_jurnal') ?>">Posting Jurnal</a>.</div>
	<?php endif; ?>
	<?php if ($result['unknown']) : ?>
		<div class="alert alert-warning">Ada jurnal di rentang ini ke akun yang tidak ada di COA periode <?= html_escape($sel['label']) ?>:
			<?= html_escape(implode(', ', array_map(function ($no, $n) { return $no . ' (' . $n . ' baris)'; }, array_keys($result['unknown']), $result['unknown']))) ?>.</div>
	<?php endif; ?>
	<div class="box box-default">
		<div class="box-header with-border">
			<h3 class="box-title">Ledger <?= html_escape($sel['label']) ?>, No. COA <?= html_escape($result['from']) ?> s/d <?= html_escape($result['to']) ?></h3>
		</div>
		<div class="box-body table-responsive">
			<?php $xls = false; include __DIR__ . '/_table.php'; ?>
			<p class="help-block">Saldo bertanda: debit positif, kredit negatif. Saldo awal dari Saldo Awal / hasil posting bulan sebelumnya.</p>
		</div>
	</div>
<?php endif; ?>

<script>
$(function () {
	if ($.fn.select2) { $('.lg-coa').select2(); }
	// Ganti periode: muat ulang daftar akun periode itu.
	$('#f-periode').on('change', function () { location.href = <?= json_encode(site_url('accounting/buku_besar')) ?> + '?periode=' + encodeURIComponent(this.value); });
});
</script>
