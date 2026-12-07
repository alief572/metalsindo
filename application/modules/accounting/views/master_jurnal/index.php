<?php
$ENABLE_ADD    = has_permission('Accounting.Add');
$ENABLE_MANAGE = has_permission('Accounting.Manage');
?>
<link rel="stylesheet" href="<?= base_url('assets/plugins/datatables/dataTables.bootstrap.css') ?>">

<div class="box box-primary">
	<div class="box-header with-border">
		<h3 class="box-title">Master Jurnal</h3>
		<div class="box-tools pull-right">
			<?php if ($ENABLE_ADD) : ?>
				<a href="<?= site_url('accounting/master_jurnal/add') ?>" class="btn btn-success btn-sm"><i class="fa fa-plus"></i> Tambah</a>
			<?php endif; ?>
		</div>
	</div>
	<div class="box-body table-responsive">
		<table id="tbl-mj" class="table table-bordered table-hover table-condensed" style="width:100%">
			<thead>
				<tr>
					<th width="40">No</th>
					<th width="110">Kode</th>
					<th>Nama Jurnal</th>
					<th>Keterangan</th>
					<th width="50" class="text-center">Tipe</th>
					<th>Jenis Transaksi</th>
					<th width="60" class="text-center">Baris</th>
					<th width="60" class="text-center">Aksi</th>
				</tr>
			</thead>
			<tbody>
				<?php $no = 0;
				foreach ($results as $r) : $no++;
					$jn = (string) $r->jenis_jurnal; ?>
					<tr>
						<td><?= $no ?></td>
						<td><?= html_escape($r->kode_master_jurnal) ?></td>
						<td><?= html_escape((string) $r->nama_jurnal) ?></td>
						<td><?= html_escape((string) $r->keterangan_header) ?></td>
						<td class="text-center"><?= html_escape($r->tipe) ?></td>
						<td><?= html_escape(isset($jenis[$jn]) ? $jenis[$jn] : $jn) ?></td>
						<td class="text-center"><?= (int) $r->jml_detail ?></td>
						<td class="text-center">
							<a href="<?= site_url('accounting/master_jurnal/edit/' . rawurlencode($r->kode_master_jurnal)) ?>"
								class="btn btn-xs <?= $ENABLE_MANAGE ? 'btn-primary' : 'btn-info' ?>" title="<?= $ENABLE_MANAGE ? 'Edit' : 'Lihat' ?>">
								<i class="fa <?= $ENABLE_MANAGE ? 'fa-edit' : 'fa-search' ?>"></i></a>
						</td>
					</tr>
				<?php endforeach; ?>
			</tbody>
		</table>
	</div>
</div>

<script src="<?= base_url('assets/plugins/datatables/jquery.dataTables.min.js') ?>"></script>
<script src="<?= base_url('assets/plugins/datatables/dataTables.bootstrap.min.js') ?>"></script>
<script>
$(function () {
	$('#tbl-mj').DataTable({
		pageLength: 25,
		language: {
			search: 'Cari:', lengthMenu: 'Tampil _MENU_', info: '_START_-_END_ dari _TOTAL_ jurnal',
			infoEmpty: 'Tidak ada data', infoFiltered: '(disaring dari _MAX_)', zeroRecords: 'Data tidak ditemukan',
			paginate: { previous: '&laquo;', next: '&raquo;' }
		}
	});
});
</script>
