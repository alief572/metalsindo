<?php
$ENABLE_ADD     = has_permission('Hscode.Add');
$ENABLE_MANAGE  = has_permission('Hscode.Manage');
$ENABLE_VIEW    = has_permission('Hscode.View');
$ENABLE_DELETE  = has_permission('Hscode.Delete');
?>
<link rel="stylesheet" href="<?= base_url('assets/plugins/datatables/dataTables.bootstrap.css') ?>">

<div class="callout callout-info" style="margin-bottom:10px">
	Material di <b>Level 4 - Material</b> memilih salah satu HS Code ini. ROS mengambil <b>BM %</b> dari baris BM pertama
	pada Origin pertama di bagian <b>BM With SKA</b>. Bila tidak ada baris BM With SKA, BM di ROS = 0%.
</div>

<div class="box box-primary">
	<div class="box-header">
		<h3 class="box-title"><i class="fa fa-barcode"></i> Master HS Code</h3>
		<div class="box-tools pull-right">
			<?php if ($ENABLE_ADD) : ?>
				<a class="btn btn-success btn-sm" href="<?= base_url('hscode/add') ?>"><i class="fa fa-plus"></i> Add</a>
			<?php endif; ?>
		</div>
	</div>
	<div class="box-body">
		<div class="table-responsive">
			<table id="mytab" class="table table-bordered table-striped" width="100%">
				<thead class="bg-blue">
					<tr>
						<th width="5%">#</th>
						<th width="11%">Local Code</th>
						<th>Description</th>
						<th width="10%">Origin Code</th>
						<th>Origin</th>
						<th width="15%">Type</th>
						<th width="10%" class="no-sort text-center">Action</th>
					</tr>
				</thead>
				<tbody></tbody>
			</table>
		</div>
	</div>
</div>

<script src="<?= base_url('assets/plugins/datatables/jquery.dataTables.min.js') ?>"></script>
<script src="<?= base_url('assets/plugins/datatables/dataTables.bootstrap.min.js') ?>"></script>
<script>
	$(function() {
		$('#mytab').DataTable({
			processing: true,
			serverSide: true,
			stateSave: true,
			autoWidth: false,
			destroy: true,
			order: [[1, 'asc']],
			columnDefs: [{ targets: 'no-sort', orderable: false }],
			pageLength: 10,
			lengthMenu: [[10, 20, 50, 100], [10, 20, 50, 100]],
			ajax: {
				url: siteurl + 'hscode/data_side_hscode',
				type: 'post',
				data: function(d) { d.status = 1; }
			}
		});

		$(document).on('click', '.delete', function(e) {
			e.preventDefault();
			var id = $(this).data('id');
			var pakai = parseInt($(this).data('used') || 0, 10);
			swal({
				title: 'Are you sure?',
				text: 'Data will be deleted!' + (pakai ? ' HS Code ini masih dipakai ' + pakai + ' material di Level 4; BM material tersebut di ROS menjadi 0%.' : ''),
				type: 'warning',
				showCancelButton: true,
				confirmButtonText: 'Yes',
				cancelButtonText: 'No',
				closeOnConfirm: false
			}, function(isConfirm) {
				if (!isConfirm) return;
				$.ajax({
					type: 'POST',
					url: siteurl + 'hscode/delete',
					dataType: 'json',
					data: { id: id },
					success: function(data) {
						if (data.status == '1') {
							swal({ title: 'Success', text: data.msg, type: 'success' }, function() { window.location.reload(true); });
						} else {
							swal({ title: 'Error', text: data.msg, type: 'error' });
						}
					},
					error: function() {
						swal({ title: 'Error', text: 'Error processing!', type: 'error' });
					}
				});
			});
		});
	});
</script>
