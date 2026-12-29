<?php
$ENABLE_ADD     = has_permission('Warehouse_material.Add');
$ENABLE_MANAGE  = has_permission('Warehouse_material.Manage');
$ENABLE_VIEW    = has_permission('Warehouse_material.View');
$ENABLE_DELETE  = has_permission('Warehouse_material.Delete');
$id_bentuk = $this->uri->segment(3);
?>
<style type="text/css">
	thead input {
		width: 100%;
	}
</style>
<div id='alert_edit' class="alert alert-success alert-dismissable" style="padding: 15px; display: none;"></div>
<link rel="stylesheet" href="<?= base_url('assets/plugins/datatables/dataTables.bootstrap.css') ?>">
<div class="box">
	<div class="box-header">
		<?php if ($ENABLE_VIEW) : ?>
			<button class="btn btn-success btn-sm" id='cetak' title="Cetak List Stock"><i class="fa fa-print">&nbsp;</i>Cetak</i></button>
		<?php endif; ?>

		<?php if ($ENABLE_ADD) : ?>
			<a class="btn btn-info btn-sm" href="<?= base_url('stock_material/template_stock') ?>" title="Download Template Upload Stok"><i class="fa fa-file-excel-o">&nbsp;</i>Template Upload</a>
			<button class="btn btn-warning btn-sm" id="btn-upload-stok" title="Upload Stok dari Excel"><i class="fa fa-upload">&nbsp;</i>Upload Stok</button>
			<input type="file" id="file-upload-stok" accept=".xlsx,.xls,.csv" style="display:none">
		<?php endif; ?>

		<span class="pull-right">
			<select id='kategory' name='kategory' class='form-control input-sm select' style='min-width:200px; float:left; margin-bottom: 5px;'>
				<option value='0'>Semua Type Alloy</option>
				<?php
				foreach (get_dashboard_stock() as $val => $valx) {
					echo "<option value='" . $valx['category_lv2'] . "'>" . strtoupper($valx['nm_lv1'] . " - " . $valx['nm_lv2']) . "</option>";
				}
				?>
			</select>
		</span>
	</div>
	<div class="box-body">
		<table id="example1" class="table table-bordered table-striped">
			<thead>
				<tr>
					<th>#</th>
					<th class='no-sort text-center'>Type</th>
					<th class='no-sort text-center'>ID</th>
					<th class='no-sort text-center'>Nama Material</th>
					<th class='no-sort text-center'>Bentuk Material</th>
					<th class='no-sort text-center'>Supplier</th>
					<th class='no-sort text-center'>Jumlah Stok (Kg)</th>
					<th class='no-sort text-center'>Action</th>
				</tr>
			</thead>
			<tbody></tbody>
			<tfoot>
				<tr>
					<th colspan="6" style="text-align:center">TOTAL KESELURUHAN</th>
					<th></th>
					<th></th>
				</tr>
			</tfoot>
		</table>
	</div>
</div>


<!-- DataTables -->
<script src="<?= base_url('assets/plugins/datatables/jquery.dataTables.min.js') ?>"></script>
<script src="<?= base_url('assets/plugins/datatables/dataTables.bootstrap.min.js') ?>"></script>

<!-- page script -->
<script type="text/javascript">
	$(document).ready(function() {
		$('.select').select2();

		var kategori = $('#kategory').val();
		DataTables(kategori);

		$(document).on('change', '#kategory', function(e) {
			e.preventDefault();
			var kategori = $('#kategory').val();
			DataTables(kategori);
		});

		$(document).on('click', '#cetak', function() {
			var kategori = $('#kategory').val();
			var url = siteurl + 'stock_material/PrintHeader/' + kategori;
			// alert(url)
			window.open(url, '_blank');
		});

		$(document).on('click', '#btn-upload-stok', function(e) {
			e.preventDefault();
			$('#file-upload-stok').val('').trigger('click');
		});

		$(document).on('change', '#file-upload-stok', function() {
			var file = this.files[0];
			if (!file) {
				return;
			}
			var formData = new FormData();
			formData.append('file_stok', file);
			$.ajax({
				url: siteurl + 'stock_material/upload_stock',
				type: 'POST',
				data: formData,
				cache: false,
				dataType: 'json',
				processData: false,
				contentType: false,
				success: function(data) {
					if (data.status == 1) {
						swal({
							title: 'Upload Success!',
							text: data.pesan,
							type: 'success',
							timer: 7000,
							showConfirmButton: false
						});
						setTimeout(function() {
							location.reload();
						}, 2000);
					} else {
						swal({
							title: 'Upload Failed!',
							text: data.pesan,
							type: 'warning',
							timer: 10000,
							showConfirmButton: true
						});
					}
				},
				error: function() {
					swal({
						title: 'Error Message!',
						text: 'An error occurred during upload. Please try again.',
						type: 'warning',
						timer: 7000,
						showConfirmButton: false
					});
				}
			});
		});
	});

	function DataTables(kategori = null) {
		let total_aset = 0;
		let total_susut = 0;
		let total_sisa = 0;
		var dataTable = $('#example1').DataTable({
			"serverSide": true,
			"stateSave": true,
			"bAutoWidth": true,
			"destroy": true,
			"responsive": true,
			"oLanguage": {
				"sSearch": "<b>Live Search : </b>",
				"sLengthMenu": "_MENU_ &nbsp;&nbsp;<b>Records Per Page</b>&nbsp;&nbsp;",
				"sInfo": "Showing _START_ to _END_ of _TOTAL_ entries",
				"sInfoFiltered": "(filtered from _MAX_ total entries)",
				"sZeroRecords": "No matching records found",
				"sEmptyTable": "No data available in table",
				"sLoadingRecords": "Please wait - loading...",
				"oPaginate": {
					"sPrevious": "Prev",
					"sNext": "Next"
				}
			},
			"aaSorting": [
				[0, "asc"]
			],
			"columnDefs": [{
					"targets": 'no-sort',
					"orderable": false,
				},
				{
					className: 'text-right',
					targets: [5, 6, 7]
				}
			],
			"dom": 'Blfrtip',
			"buttons": [{
				"extend": 'excel',
			}],
			"sPaginationType": "simple_numbers",
			"iDisplayLength": 10,
			"aLengthMenu": [
				[10, 20, 50, 100, 150, 6000],
				[10, 20, 50, 100, 150, 6000]
			],
			"ajax": {
				url: siteurl + active_controller + 'data_side_material',
				type: "post",
				data: function(d) {
					// 	d.kdcab = kdcab,
					// 	d.tgl = tgl,
					d.kategori = kategori
				},
				cache: false,
				error: function() {
					$(".my-grid-error").html("");
					$("#my-grid").append('<tbody class="my-grid-error"><tr><th colspan="3">No data found in the server</th></tr></tbody>');
					$("#my-grid_processing").css("display", "none");
				},
				dataSrc: function(data) {
					total_aset = data.recordsAset;
					return data.data;
				}
			},
			drawCallback: function(settings) {
				var api = this.api();

				$(api.column(6).footer()).html("<div align='right'>" + number_format(total_aset, 2) + "</div>");
			}


		});
	}

	function number_format(number, decimals, dec_point, thousands_sep) {
		// Strip all characters but numerical ones.
		number = (number + '').replace(/[^0-9+\-Ee.]/g, '');
		var n = !isFinite(+number) ? 0 : +number,
			prec = !isFinite(+decimals) ? 0 : Math.abs(decimals),
			sep = (typeof thousands_sep === 'undefined') ? ',' : thousands_sep,
			dec = (typeof dec_point === 'undefined') ? '.' : dec_point,
			s = '',
			toFixedFix = function(n, prec) {
				var k = Math.pow(10, prec);
				return '' + Math.round(n * k) / k;
			};
		// Fix for IE parseFloat(0.55).toFixed(0) = 0;
		s = (prec ? toFixedFix(n, prec) : '' + Math.round(n)).split('.');
		if (s[0].length > 3) {
			s[0] = s[0].replace(/\B(?=(?:\d{3})+(?!\d))/g, sep);
		}
		if ((s[1] || '').length < prec) {
			s[1] = s[1] || '';
			s[1] += new Array(prec - s[1].length + 1).join('0');
		}
		return s.join(dec);
	}
</script>