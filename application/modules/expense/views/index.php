<?php
$ENABLE_ADD     = has_permission('Expense.Add');
$ENABLE_MANAGE  = has_permission('Expense.Manage');
$ENABLE_VIEW    = has_permission('Expense.View');
$ENABLE_DELETE  = has_permission('Expense.Delete');
?>
<link rel="stylesheet" href="<?= base_url('assets/plugins/datatables/dataTables.bootstrap.css') ?>">

<style>
	#mytabledata_expense thead th {
		background-color: #3c8dbc;
		color: #ffffff;
		text-align: center;
		vertical-align: middle;
		border: 1px solid #367fa9;
	}

	#mytabledata_expense tbody td {
		vertical-align: middle;
	}

	.badge {
		font-size: 11px;
		padding: 4px 8px;
		font-weight: 600;
	}

	.box-header-flex {
		display: flex;
		justify-content: space-between;
		align-items: center;
	}
</style>

<div id="alert_edit" class="alert alert-success alert-dismissable" style="padding: 15px; display: none;"></div>

<div class="box box-primary">
	<div class="box-header with-border box-header-flex">
		<h3 class="box-title"><i class="fa fa-list"></i> Daftar Expense Report<?= (isset($all) && $all == 1) ? ' (Semua Data)' : '' ?></h3>
		<div>
			<?php if ($ENABLE_ADD) : ?>
				<button class="btn btn-primary btn-sm" type="button" onclick="data_add_report()" title="Buat Expense Report dari kasbon yang sudah dibayar">
					<i class="fa fa-ticket">&nbsp;</i> Pertanggungjawaban Kasbon
				</button>
				<button class="btn btn-success btn-sm" type="button" onclick="data_add()">
					<i class="fa fa-plus">&nbsp;</i> Tambah Expense
				</button>
			<?php endif; ?>
			<?php if ($ENABLE_VIEW) : ?>
				<a class="btn btn-success btn-sm" href="<?= base_url((isset($all) && $all == 1) ? 'expense/download_excel/all' : 'expense/download_excel') ?>">
					<i class="fa fa-file-excel-o">&nbsp;</i> Export Excel
				</a>
			<?php endif; ?>
		</div>
	</div>
	<!-- /.box-header -->
	<div class="box-body">
		<div class="table-responsive">
			<table id="mytabledata_expense" class="table table-bordered table-striped table-hover" width="100%">
				<thead>
					<tr>
						<th width="4%">#</th>
						<th width="13%">No Dokumen</th>
						<th width="10%">Tanggal</th>
						<th width="14%">Nama</th>
						<th width="12%">Approval</th>
						<th width="12%">Approval Date</th>
						<th width="15%">Keterangan</th>
						<th width="10%">Status</th>
						<th width="10%">Action</th>
					</tr>
				</thead>
				<tbody>
				</tbody>
			</table>
		</div>
	</div>
	<!-- /.box-body -->
</div>
<div id="form-data"></div>

<div class="modal fade" id="modalKasbon" tabindex="-1" role="dialog" aria-labelledby="modalKasbonLabel" aria-hidden="true">
	<div class="modal-dialog modal-lg" role="document">
		<div class="modal-content">
			<div class="modal-header" style="background-color: #3c8dbc; color: #fff;">
				<button type="button" class="close" data-dismiss="modal" aria-label="Close" style="color:#fff; opacity:0.9;">
					<span aria-hidden="true">&times;</span>
				</button>
				<h4 class="modal-title" id="modalKasbonLabel"><i class="fa fa-money"></i> Pilih Kasbon untuk Pertanggungjawaban</h4>
			</div>
			<div class="modal-body">
				<table class="table table-bordered table-striped" id="tableKasbon" width="100%">
					<thead>
						<tr style="background-color: #f4f4f4;">
							<th>#</th>
							<th>No Dokumen</th>
							<th>Tanggal</th>
							<th>Keperluan</th>
							<th>Keterangan</th>
							<th>Jumlah</th>
							<th>Aksi</th>
						</tr>
					</thead>
					<tbody>
						<!-- Data kasbon akan dimuat secara dinamis -->
					</tbody>
				</table>
			</div>
			<div class="modal-footer">
				<button type="button" class="btn btn-default" data-dismiss="modal">Tutup</button>
			</div>
		</div>
	</div>
</div>

<!-- DataTables -->
<script src="<?= base_url('assets/plugins/datatables/jquery.dataTables.min.js') ?>"></script>
<script src="<?= base_url('assets/plugins/datatables/dataTables.bootstrap.min.js') ?>"></script>
<script src="<?= base_url('assets/js/basic.js') ?>"></script>

<!-- page script -->
<script type="text/javascript">
	var url_add = siteurl + 'expense/create/';
	var url_edit = siteurl + 'expense/edit/';
	var url_delete = siteurl + 'expense/delete/';
	var url_view = siteurl + 'expense/view/';

	var all = "<?= (isset($all)) ? $all : '' ?>";

	$(document).ready(function() {
		datatables();
	});

	// Pertanggungjawaban kasbon: pilih kasbon -> buka form Expense Report
	function data_add_report() {
		var $body = $('#tableKasbon tbody');
		$body.html('<tr><td colspan="7" class="text-center">Memuat data...</td></tr>');
		$('#modalKasbon').modal('show');

		$.ajax({
			url: siteurl + 'expense/get_kasbon_report',
			type: 'POST',
			dataType: 'json',
			success: function(rows) {
				$body.empty();
				if (!rows || rows.length === 0) {
					$body.html('<tr><td colspan="7" class="text-center text-muted">Tidak ada kasbon yang perlu dipertanggungjawabkan.</td></tr>');
					return;
				}
				$.each(rows, function(i, row) {
					var $tr = $('<tr></tr>');
					$tr.append($('<td class="text-center"></td>').text(i + 1));
					$tr.append($('<td></td>').text(row.no_doc));
					$tr.append($('<td class="text-center"></td>').text(row.tgl_doc));
					$tr.append($('<td></td>').text(row.keperluan));
					$tr.append($('<td></td>').text(row.keterangan));
					$tr.append($('<td class="text-right"></td>').text(Number(row.jumlah_kasbon).toLocaleString('id-ID')));
					$tr.append($('<td class="text-center"></td>').append(
						$('<button type="button" class="btn btn-primary btn-xs btn-pilih-kasbon"><i class="fa fa-check"></i> Pilih</button>').attr('data-doc', row.no_doc)
					));
					$body.append($tr);
				});
			},
			error: function() {
				$body.html('<tr><td colspan="7" class="text-center text-danger">Gagal memuat data kasbon.</td></tr>');
			}
		});
	}

	$(document).on('click', '.btn-pilih-kasbon', function() {
		var noDoc = $(this).attr('data-doc');
		$('#modalKasbon').modal('hide');
		$(".box").hide();
		$("#form-data").show();
		$("#form-data").load(siteurl + 'expense/create_report/' + encodeURIComponent(noDoc));
	});

	function datatables() {
		$('#mytabledata_expense').DataTable({
			serverSide: true,
			processing: true,
			destroy: true,
			responsive: true,
			order: [[1, 'desc']],
			columnDefs: [{
				targets: [0, 6, 7, 8],
				orderable: false
			}],
			ajax: {
				type: 'post',
				url: siteurl + active_controller + 'get_dat_expense_data',
				cache: false,
				dataType: 'json',
				data: function(d) {
					d.all = all;
				},
				error: function(xhr, status, error) {
					console.error("DataTable AJAX error: " + status + ": " + error);
				}
			},
			columns: [
				{ data: 'no', className: 'text-center' },
				{ data: 'no_doc', className: 'text-center' },
				{ data: 'tgl_doc', className: 'text-center' },
				{ data: 'nama' },
				{ data: 'approval' },
				{ data: 'approval_date', className: 'text-center' },
				{ data: 'keterangan' },
				{ data: 'status', className: 'text-center' },
				{ data: 'action', className: 'text-center' }
			]
		});
	}
</script>
