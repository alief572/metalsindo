<?php
$ENABLE_ADD     = has_permission('Expense_Petty_Cash.Add');
$ENABLE_MANAGE  = has_permission('Expense_Petty_Cash.Manage');
$ENABLE_VIEW    = has_permission('Expense_Petty_Cash.View');
$ENABLE_DELETE  = has_permission('Expense_Petty_Cash.Delete');
?>
<link rel="stylesheet" href="<?= base_url('assets/plugins/datatables/dataTables.bootstrap.css') ?>">

<style>
	#mytabledata_pc thead th {
		background-color: #3c8dbc;
		color: #ffffff;
		text-align: center;
		vertical-align: middle;
		border: 1px solid #367fa9;
	}
	#mytabledata_pc tbody td {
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
		<h3 class="box-title"><i class="fa fa-money"></i> Daftar Petty Cash</h3>
		<div>
			<?php if ($ENABLE_ADD) : ?>
				<button class="btn btn-success btn-sm" type="button" onclick="data_add()">
					<i class="fa fa-plus">&nbsp;</i> Tambah Petty Cash
				</button>
			<?php endif; ?>
		</div>
	</div>
	<!-- /.box-header -->
	<div class="box-body">
		<div class="table-responsive">
			<table id="mytabledata_pc" class="table table-bordered table-striped table-hover" width="100%">
				<thead>
					<tr>
						<th width="4%">#</th>
						<th width="15%">No Dokumen</th>
						<th width="10%">Tanggal</th>
						<th width="15%">Nama</th>
						<th width="15%">Approval</th>
						<th width="18%">Keterangan</th>
						<th width="12%">Nominal</th>
						<th width="10%">Status</th>
						<th width="11%">Action</th>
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

<!-- DataTables -->
<script src="<?= base_url('assets/plugins/datatables/jquery.dataTables.min.js') ?>"></script>
<script src="<?= base_url('assets/plugins/datatables/dataTables.bootstrap.min.js') ?>"></script>
<script src="<?= base_url('assets/js/basic.js') ?>"></script>

<!-- page script -->
<script type="text/javascript">
	var url_add = siteurl + 'expense/create_pc/';
	var url_edit = siteurl + 'expense/edit_pc/';
	var url_delete = siteurl + 'expense/delete/';
	var url_view = siteurl + 'expense/view_pc/';

	$(document).ready(function() {
		datatables();
	});

	function datatables() {
		$('#mytabledata_pc').DataTable({
			serverSide: true,
			processing: true,
			destroy: true,
			responsive: true,
			ordering: false,
			ajax: {
				type: 'post',
				url: siteurl + active_controller + 'get_dat_expense_pc',
				cache: false,
				dataType: 'json',
				error: function(xhr, status, error) {
					console.log('Error: ' + status + ' - ' + error);
				}
			},
			columns: [
				{ data: 'no', className: 'text-center' },
				{ data: 'no_doc', className: 'text-center' },
				{ data: 'tgl_doc', className: 'text-center' },
				{ data: 'nama' },
				{ data: 'approval' },
				{ data: 'keterangan' },
				{ data: 'nominal', className: 'text-right' },
				{ data: 'status', className: 'text-center' },
				{ data: 'action', className: 'text-center' }
			]
		});
	}
</script>
