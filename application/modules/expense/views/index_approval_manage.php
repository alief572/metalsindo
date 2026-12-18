<?php
$ENABLE_ADD     = has_permission('Approval Expense Management.Add');
$ENABLE_MANAGE  = has_permission('Approval Expense Management.Manage');
$ENABLE_VIEW    = has_permission('Approval Expense Management.View');
$ENABLE_DELETE  = has_permission('Approval Expense Management.Delete');
?>
<link rel="stylesheet" href="<?= base_url('assets/plugins/datatables/dataTables.bootstrap.css') ?>">

<style>
	#mytabledata_approval_manage thead th {
		background-color: #3c8dbc;
		color: #ffffff;
		text-align: center;
		vertical-align: middle;
		border: 1px solid #367fa9;
	}
	#mytabledata_approval_manage tbody td {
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
		<h3 class="box-title"><i class="fa fa-check-square-o"></i> Daftar Pengajuan Expense Menunggu Approval (Management)</h3>
	</div>
	<!-- /.box-header -->
	<div class="box-body">
		<div class="table-responsive">
			<table id="mytabledata_approval_manage" class="table table-bordered table-striped table-hover" width="100%">
				<thead>
					<tr>
						<th width="4%">#</th>
						<th width="15%">No Dokumen</th>
						<th width="10%">Tanggal</th>
						<th width="15%">Nama</th>
						<th width="20%">Keterangan</th>
						<th width="14%">Nominal</th>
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
<script src="https://cdn.jsdelivr.net/npm/sweetalert2@11"></script>
<script src="<?= base_url('assets/js/basic.js') ?>"></script>

<script type="text/javascript">
	var url_approval = siteurl + 'expense/approval/';

	function data_approve(id) {
		if (id != "") {
			$(".box").hide();
			$("#form-data").show();
			$("#form-data").load(url_approval + id);
		}
	}

	$(document).ready(function() {
		datatables();
	});

	function datatables() {
		$('#mytabledata_approval_manage').DataTable({
			serverSide: true,
			processing: true,
			destroy: true,
			responsive: true,
			columnDefs: [{
				targets: [0, 6, 7],
				orderable: false
			}],
			ajax: {
				type: 'POST',
				url: siteurl + active_controller + 'get_dat_approval_expense_manage',
				cache: false,
				dataType: 'json',
				error: function(xhr, status, error) {
					Swal.fire({
						icon: 'error',
						title: 'Error!',
						text: error,
						timer: 3000,
						showConfirmButton: false
					});
				}
			},
			columns: [
				{ data: 'no', className: 'text-center' },
				{ data: 'no_doc', className: 'text-center' },
				{ data: 'tgl_doc', className: 'text-center' },
				{ data: 'nmuser' },
				{ data: 'informasi' },
				{ data: 'nominal', className: 'text-right' },
				{ data: 'status', className: 'text-center' },
				{ data: 'action', className: 'text-center' }
			],
			language: {
				processing: "Memuat data...",
				search: "Cari:",
				lengthMenu: "Tampilkan _MENU_ data",
				info: "Menampilkan _START_ - _END_ dari _TOTAL_ data",
				infoEmpty: "Tidak ada data",
				zeroRecords: "Data tidak ditemukan",
				paginate: {
					first: "Pertama",
					last: "Terakhir",
					next: "Berikutnya",
					previous: "Sebelumnya"
				}
			}
		});
	}
</script>
