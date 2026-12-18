<?php
$ENABLE_ADD     = has_permission('Approval Kasbon Management.Add');
$ENABLE_MANAGE  = has_permission('Approval Kasbon Management.Manage');
$ENABLE_VIEW    = has_permission('Approval Kasbon Management.View');
$ENABLE_DELETE  = has_permission('Approval Kasbon Management.Delete');
?>
<link rel="stylesheet" href="<?= base_url('assets/plugins/datatables/dataTables.bootstrap.css') ?>">

<style>
	#mytabledata_kasbon_fin_manage thead th {
		background-color: #3c8dbc;
		color: #ffffff;
		text-align: center;
		vertical-align: middle;
		border: 1px solid #367fa9;
	}
	#mytabledata_kasbon_fin_manage tbody td {
		vertical-align: middle;
	}
	.badge {
		font-size: 11px;
		padding: 4px 8px;
		font-weight: 600;
	}
</style>

<div id="alert_edit" class="alert alert-success alert-dismissable" style="padding: 15px; display: none;"></div>

<div class="box box-primary">
	<div class="box-header with-border">
		<h3 class="box-title"><i class="fa fa-check-square-o"></i> Approval Kasbon (Management)</h3>
	</div>
	<!-- /.box-header -->
	<div class="box-body">
		<div class="table-responsive">
			<table id="mytabledata_kasbon_fin_manage" class="table table-bordered table-striped table-hover" width="100%">
				<thead>
					<tr>
						<th width="4%">#</th>
						<th width="14%">No Kasbon</th>
						<th width="10%">Tanggal</th>
						<th width="16%">Nama</th>
						<th width="18%">Keperluan</th>
						<th width="16%">Keterangan</th>
						<th width="10%">Status</th>
						<th width="12%">Action</th>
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

<script src="<?= base_url('assets/plugins/datatables/jquery.dataTables.min.js') ?>"></script>
<script src="<?= base_url('assets/plugins/datatables/dataTables.bootstrap.min.js') ?>"></script>

<script type="text/javascript">
	$(document).ready(function() {
		datatables();
	});

	function datatables() {
		$('#mytabledata_kasbon_fin_manage').DataTable({
			"processing": true,
			"serverSide": true,
			"destroy": true,
			"responsive": true,
			"order": [[1, "desc"]],
			"columnDefs": [
				{
					"targets": [0, 6, 7],
					"orderable": false,
					"searchable": false
				}
			],
			"ajax": {
				type: 'post',
				url: siteurl + active_controller + 'get_dat_app_kasbon_manage',
				cache: false,
				dataType: 'json',
				error: function(xhr, status, error) {
					console.error("Error: " + error);
				}
			},
			"columns": [
				{ "data": "no", "className": "text-center" },
				{ "data": "no_kasbon", "className": "text-center" },
				{ "data": "tanggal", "className": "text-center" },
				{ "data": "nama" },
				{ "data": "keperluan" },
				{ "data": "keterangan" },
				{ "data": "status", "className": "text-center" },
				{ "data": "action", "className": "text-center" }
			]
		});
	}
</script>
