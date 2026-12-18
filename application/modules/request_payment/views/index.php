<?php
$ENABLE_VIEW = has_permission('Request_Payment.View');

// Default date range: first day of current year to today
$default_date_from = date('Y') . '-01-01';
$default_date_to   = date('Y-m-d');
?>

<style>
	.table-container {
		max-height: 500px;
		overflow-y: auto;
	}

	.table-container table {
		width: 100% !important;
		border-collapse: collapse !important;
	}

	.table-container th,
	.table-container td {
		padding: 8px;
		border: 1px solid #ddd;
		vertical-align: middle !important;
	}

	.sticky-header th {
		position: sticky !important;
		top: 0 !important;
		z-index: 1;
		background-color: #3c8dbc;
		color: white;
		font-weight: bold;
		white-space: nowrap;
	}

	#table_req_payment td.col-nilai {
		text-align: right;
	}

	.nav-tabs .badge {
		margin-left: 5px;
	}
</style>
<link href="https://cdn.jsdelivr.net/npm/select2@4.1.0-rc.0/dist/css/select2.min.css" rel="stylesheet" />
<link rel="stylesheet" href="https://cdn.datatables.net/2.2.2/css/dataTables.dataTables.min.css">
<link rel="stylesheet" href="https://cdnjs.cloudflare.com/ajax/libs/bootstrap-datepicker/1.9.0/css/bootstrap-datepicker.min.css">
<div id="alert_edit" class="alert alert-success alert-dismissable" style="padding: 15px; display: none;"></div>


<form action="<?= $this->uri->uri_string() ?>" id="frm_data" name="frm_data" class="form-horizontal" enctype="multipart/form-data">
	<div class="box">
		<div class="box-header text-right">
			<button type="button" class="btn btn-sm btn-success" onclick="exportExcel();"><i class="fa fa-download"></i> Excel</button>
			<button type="button" class="btn btn-sm btn-danger" onclick="resetChecked();"><i class="fa fa-refresh"></i> Reset</button>
		</div>
		<div class="box-body">

			<!-- Filter -->
			<div class="row">
				<div class="col-md-5">
					<div class="form-group" style="margin: 0 0 10px 0;">
						<label>Periode</label>
						<div class="input-group">
							<input type="text" id="filter_date_from" class="form-control input-sm datepicker-filter" placeholder="Dari tanggal" value="<?= date('d/m/Y', strtotime($default_date_from)); ?>" readonly>
							<span class="input-group-addon">s/d</span>
							<input type="text" id="filter_date_to" class="form-control input-sm datepicker-filter" placeholder="Sampai tanggal" value="<?= date('d/m/Y', strtotime($default_date_to)); ?>" readonly>
						</div>
					</div>
				</div>
				<div class="col-md-3">
					<div class="form-group" style="margin: 0 0 10px 0;">
						<label>Kategori</label>
						<select id="filter_kategori" class="form-control input-sm select2-filter" style="width: 100%;">
							<option value="">Semua</option>
							<option value="Cash">Cash</option>
							<option value="Transport">Transport</option>
							<option value="Kasbon">Kasbon</option>
							<option value="Periodik">Periodik</option>
							<option value="Expense">Expense</option>
							<option value="Non-PO">Non-PO</option>
							<option value="Purchase Invoice">Purchase Invoice</option>
							<option value="Direct Payment">Direct Payment</option>
						</select>
					</div>
				</div>
				<div class="col-md-4">
					<div class="form-group" style="margin: 0 0 10px 0;">
						<label>&nbsp;</label>
						<div>
							<button type="button" class="btn btn-sm btn-primary" onclick="applyFilter();"><i class="fa fa-filter"></i> Filter</button>
							<button type="button" class="btn btn-sm btn-default" onclick="resetFilter();"><i class="fa fa-refresh"></i> Reset Filter</button>
						</div>
					</div>
				</div>
				<div class="col-md-12">
					<small class="text-muted" id="active_filter_badge">
						<i class="fa fa-info-circle"></i>
						Periode: <?= date('d/m/Y', strtotime($default_date_from)); ?> - <?= date('d/m/Y', strtotime($default_date_to)); ?>
					</small>
				</div>
			</div>
			<!-- End Filter -->

			<!-- Summary -->
			<div class="row" style="margin-top: 10px;">
				<div class="col-md-4 col-sm-6">
					<div class="info-box">
						<span class="info-box-icon bg-aqua"><i class="fa fa-files-o"></i></span>
						<div class="info-box-content">
							<span class="info-box-text">Total Pengajuan</span>
							<span class="info-box-number"><span id="card_total_pengajuan">0</span> <small>item</small></span>
						</div>
					</div>
				</div>
				<div class="col-md-4 col-sm-6">
					<div class="info-box">
						<span class="info-box-icon bg-blue"><i class="fa fa-money"></i></span>
						<div class="info-box-content">
							<span class="info-box-text">Total Nilai</span>
							<span class="info-box-number"><small>Rp</small> <span id="card_total_nilai">0</span></span>
						</div>
					</div>
				</div>
				<div class="col-md-4 col-sm-6">
					<div class="info-box">
						<span class="info-box-icon bg-yellow"><i class="fa fa-credit-card"></i></span>
						<div class="info-box-content">
							<span class="info-box-text">Kasbon</span>
							<span class="info-box-number"><small>Rp</small> <span id="card_total_kasbon">0</span></span>
						</div>
					</div>
				</div>
			</div>
			<!-- End Summary -->

			<input type="hidden" name="" class="actived_tab" value="belum_dibayar">
			<ul class="nav nav-tabs" role="tablist" id="payment_tabs">
				<li role="presentation" class="belum_dibayar_tab tab_pin active"><a href="javascript:void(0);" onclick="change_tab('belum_dibayar')">Belum Dibayar <span class="badge bg-yellow" id="badge_belum_dibayar">0</span></a></li>
				<li role="presentation" class="menunggu_pembayaran_tab tab_pin"><a href="javascript:void(0);" onclick="change_tab('menunggu_pembayaran')">Menunggu Pembayaran <span class="badge bg-blue" id="badge_menunggu_pembayaran">0</span></a></li>
				<li role="presentation" class="sudah_dibayar_tab tab_pin"><a href="javascript:void(0);" onclick="change_tab('sudah_dibayar')">Sudah Dibayar <span class="badge bg-green" id="badge_sudah_dibayar">0</span></a></li>
			</ul>
			<div class="col-md-12 table-container" style="margin-top: 10px;">
				<table id="table_req_payment" class="table table-bordered">
					<thead class="sticky-header">
						<tr>
							<th class="text-center">No.</th>
							<th class="text-center">No. Dokumen</th>
							<th class="text-center">Request By</th>
							<th class="text-center">Tanggal</th>
							<th class="text-center">Tanggal Approval</th>
							<th class="text-center">Keperluan</th>
							<th class="text-center">Kategori</th>
							<th class="text-center">Nilai Pengajuan</th>
							<th class="text-center">Tanggal Pembayaran</th>
							<th class="text-center"><input type="checkbox" id="check_all" title="Pilih semua"> Action</th>
						</tr>
					</thead>
					<tbody></tbody>
				</table>
			</div>
			<div id="process_section" class="col-md-12" style="margin-top: 10px; padding: 0;">
				<div class="col-md-6">
					<div class="form-group">
						<label for="reject_reason">Reject Reason</label>
						<textarea name="reject_reason" id="reject_reason" class="form-control form-control-sm"></textarea>
					</div>
				</div>
				<div class="pull-right">
					<button type="button" class="btn btn-sm btn-danger" onclick="reject_req_payment()"><i class="fa fa-close"></i> Reject</button>
					<button type="submit" name="save" class="btn btn-success btn-sm" id="submit"><i class="fa fa-save">&nbsp;</i>Update</button>
				</div>
			</div>
		</div>
		<!-- /.box-body -->
	</div>
</form>
<script src="https://cdn.datatables.net/2.2.2/js/dataTables.min.js"></script>
<script src="https://cdn.jsdelivr.net/npm/select2@4.1.0-rc.0/dist/js/select2.min.js"></script>
<script src="https://cdnjs.cloudflare.com/ajax/libs/bootstrap-datepicker/1.9.0/js/bootstrap-datepicker.min.js"></script>

<script type="text/javascript">
	var defaultDateFrom = '<?= date("d/m/Y", strtotime($default_date_from)); ?>';
	var defaultDateTo = '<?= date("d/m/Y", strtotime($default_date_to)); ?>';
	var currentTab = 'belum_dibayar';
	var dataTable = null;

	$(document).ready(function() {
		initFilters();
		DataTables();
		loadSummaryCards(getFilters());
		toggleProcessSection();
	});

	function initFilters() {
		$('.select2-filter').select2({
			minimumResultsForSearch: -1,
			width: '100%'
		});

		$('.datepicker-filter').datepicker({
			format: 'dd/mm/yyyy',
			autoclose: true,
			todayHighlight: true,
			orientation: 'bottom auto'
		});

		$('#filter_date_from').datepicker('update', defaultDateFrom);
		$('#filter_date_to').datepicker('update', defaultDateTo);
		$('#filter_kategori').val('').trigger('change.select2');
	}

	// dd/mm/yyyy -> yyyy-mm-dd untuk server
	function toServerDate(val) {
		if (!val) return '';
		var parts = val.split('/');
		return parts[2] + '-' + parts[1] + '-' + parts[0];
	}

	function getFilters() {
		return {
			date_from: toServerDate($('#filter_date_from').val()),
			date_to: toServerDate($('#filter_date_to').val()),
			kategori: $('#filter_kategori').val()
		};
	}

	function validateFilters(filters) {
		if (filters.date_from && filters.date_to && filters.date_from > filters.date_to) {
			swal({
				type: 'warning',
				title: 'Warning !',
				text: 'Tanggal awal tidak boleh lebih besar dari tanggal akhir !'
			});
			return false;
		}
		return true;
	}

	function applyFilter() {
		var filters = getFilters();
		if (!validateFilters(filters)) {
			return;
		}

		$('#active_filter_badge').html('<i class="fa fa-info-circle"></i> Periode: ' + ($('#filter_date_from').val() || '-') + ' - ' + ($('#filter_date_to').val() || '-'));

		if (dataTable) {
			dataTable.ajax.reload(null, true);
		}
		loadSummaryCards(filters);
	}

	function resetFilter() {
		$('#filter_date_from').datepicker('update', defaultDateFrom);
		$('#filter_date_to').datepicker('update', defaultDateTo);
		$('#filter_kategori').val('').trigger('change.select2');
		applyFilter();
	}

	function formatNumber(num) {
		if (num === null || num === undefined || num === '') return '0';
		num = parseInt(num);
		if (isNaN(num)) return '0';
		return num.toString().replace(/\B(?=(\d{3})+(?!\d))/g, '.');
	}

	function loadSummaryCards(filters) {
		$.ajax({
			url: '<?= site_url("request_payment/get_summary_cards"); ?>',
			type: 'POST',
			data: filters,
			dataType: 'json',
			success: function(response) {
				$('#card_total_pengajuan').text(formatNumber(response.total_pengajuan || 0));
				$('#card_total_nilai').text(formatNumber(response.total_nilai || 0));
				$('#card_total_kasbon').text(formatNumber(response.total_kasbon || 0));
			},
			error: function() {
				$('#card_total_pengajuan').text('-');
				$('#card_total_nilai').text('-');
				$('#card_total_kasbon').text('-');
			}
		});
	}

	function setTabBadge(tabName, total) {
		$('#badge_' + tabName).text(total || 0);
	}

	function loadOtherTabCount() {
		var filters = getFilters();
		['belum_dibayar', 'menunggu_pembayaran', 'sudah_dibayar'].forEach(function(tabName) {
			if (tabName === currentTab) return;

			$.ajax({
				url: '<?= site_url("request_payment/get_data_req_payment"); ?>',
				type: 'POST',
				data: $.extend({}, filters, {
					tab: tabName,
					draw: 1,
					start: 0,
					length: 1,
					search: {
						value: ''
					}
				}),
				dataType: 'json',
				success: function(response) {
					setTabBadge(tabName, response.recordsTotal);
				}
			});
		});
	}

	function change_tab(tab) {
		$('.tab_pin').removeClass('active');
		$('.' + tab + '_tab').addClass('active');
		$('.actived_tab').val(tab);

		currentTab = tab;
		$('#check_all').prop('checked', false);
		DataTables();
		toggleProcessSection();
	}

	// Proses / reject hanya untuk tab Belum Dibayar
	function toggleProcessSection() {
		if (currentTab === 'belum_dibayar') {
			$('#process_section').show();
			$('#check_all').show();
		} else {
			$('#process_section').hide();
			$('#check_all').hide();
		}
	}

	function exportExcel() {
		var filters = getFilters();
		if (!validateFilters(filters)) {
			return;
		}

		var params = [];
		if (filters.date_from) params.push('date_from=' + encodeURIComponent(filters.date_from));
		if (filters.date_to) params.push('date_to=' + encodeURIComponent(filters.date_to));
		if (filters.kategori) params.push('kategori=' + encodeURIComponent(filters.kategori));

		var url = '<?= site_url("request_payment/download_excel_request_payment"); ?>';
		if (params.length > 0) {
			url += '?' + params.join('&');
		}
		window.location = url;
	}

	// Reset pilihan (kosongkan tr_added_req_payment)
	function resetChecked() {
		$.ajax({
			type: 'post',
			url: '<?= site_url("request_payment/reset_choosed_req_payment"); ?>',
			cache: false,
			success: function(result) {
				$('#check_all').prop('checked', false);
				DataTables();
			}
		});
	}

	function reject_req_payment() {
		var reject_reason = $('#reject_reason').val();

		if (reject_reason == '') {
			swal({
				type: 'warning',
				title: 'Warning !',
				text: 'Reject Reason masih kosong !',
				showCancelButton: false,
				timer: 3000
			});
			return false;
		}

		if ($('#table_req_payment tbody input.pilih_data:checked').length === 0) {
			swal({
				type: 'warning',
				title: 'Warning !',
				text: 'Pilih Minimal satu data !'
			});
			return false;
		}

		swal({
			type: 'warning',
			title: 'Are you sure ?',
			text: 'Selected data will be rejected !',
			showCancelButton: true
		}, function(next) {
			if (next) {
				$.ajax({
					type: 'post',
					url: '<?= site_url("request_payment/reject_req_payment"); ?>',
					cache: false,
					data: {
						'reject_reason': reject_reason
					},
					dataType: 'json',
					success: function(result) {
						if (result.status == '1') {
							swal({
								type: 'success',
								title: 'Success !',
								text: result.msg,
								timer: 3000,
								showConfirmButton: false
							}, function(lanjut) {
								swal.close();
								$('#reject_reason').val('');
								DataTables();
								loadSummaryCards(getFilters());
							});
						} else {
							swal({
								type: 'warning',
								title: 'Failed !',
								text: result.msg,
								timer: 3000,
								showConfirmButton: false
							});
						}
					},
					error: function(result) {
						swal({
							type: 'error',
							title: 'Error !',
							text: 'Please try again later !',
							timer: 3000,
							showConfirmButton: false
						});
					}
				});
			}
		});
	}

	// Simpan status pilih ke tr_added_req_payment
	function pilih_data(el) {
		var $el = $(el);
		var val_pilih = $el.val();
		var kategori = $el.data('kategori');
		var isChecked = $el.is(':checked');
		var inputTanggal = $('input[name="tanggal_pembayaran_' + val_pilih + '"]');

		if (!isChecked) {
			inputTanggal.prop('required', false);
			inputTanggal.val('');
		} else {
			inputTanggal.prop('required', true);
		}

		return $.ajax({
			type: 'post',
			url: '<?= site_url("request_payment/added_pilih_data"); ?>',
			data: {
				'id': val_pilih,
				'kategori': kategori,
				'wdo': isChecked ? 1 : 0
			},
			cache: false,
			error: function() {
				$el.prop('checked', !isChecked);
				swal({
					type: 'error',
					title: 'Error !',
					text: 'Please try again later !'
				});
			}
		});
	}

	$(document).on('click', '.pilih_data', function() {
		pilih_data(this);
	});

	$(document).on('change', '#check_all', function() {
		var isChecked = $(this).is(':checked');
		$('#table_req_payment tbody input.pilih_data').each(function() {
			if ($(this).is(':checked') !== isChecked) {
				$(this).prop('checked', isChecked);
				pilih_data(this);
			}
		});
	});

	//Save
	$('#frm_data').on('submit', function(e) {
		e.preventDefault();

		if ($('#table_req_payment tbody input.pilih_data:checked').length === 0) {
			swal({
				type: 'warning',
				title: 'Warning !',
				text: 'Pilih Minimal satu data !'
			});
			return false;
		}

		swal({
			type: 'warning',
			title: 'Are you sure ?',
			text: 'The data you choose will be processed !',
			showCancelButton: true,
			confirmButtonColor: "#DD6B55",
			confirmButtonText: "Yes, process it!",
			closeOnConfirm: false
		}, function(next) {
			if (next) {
				var formdata = $('#table_req_payment tbody input').serialize();
				$.ajax({
					type: 'post',
					url: '<?= site_url("request_payment/save_request_payment"); ?>',
					data: formdata,
					dataType: 'json',
					cache: false,
					success: function(result) {
						if (result.status == '1') {
							swal({
								type: 'success',
								title: 'Success !',
								text: result.msg
							}, function() {
								DataTables();
								loadSummaryCards(getFilters());
							});
						} else {
							swal({
								type: 'warning',
								title: 'Failed !',
								text: result.msg
							});
						}
					},
					error: function() {
						swal({
							type: 'error',
							title: 'Error !',
							text: 'Please try again later !'
						});
					}
				});
			}
		});
	});

	function DataTables() {
		if (dataTable) {
			dataTable.destroy();
			dataTable = null;
		}

		dataTable = $('#table_req_payment').DataTable({
			serverSide: true,
			processing: true,
			paging: true,
			destroy: true,
			ordering: false,
			ajax: {
				type: 'post',
				url: '<?= site_url("request_payment/get_data_req_payment"); ?>',
				dataType: 'json',
				data: function(d) {
					var filters = getFilters();
					d.date_from = filters.date_from;
					d.date_to = filters.date_to;
					d.kategori = filters.kategori;
					d.tab = currentTab;
				}
			},
			columns: [{
					data: 'no',
					className: 'text-center'
				},
				{
					data: 'no_dokumen'
				},
				{
					data: 'diminta_oleh'
				},
				{
					data: 'tanggal'
				},
				{
					data: 'tanggal_approval'
				},
				{
					data: 'keperluan'
				},
				{
					data: 'kategori'
				},
				{
					data: 'nilai',
					className: 'col-nilai'
				},
				{
					data: 'tgl_pembayaran'
				},
				{
					data: 'checkbox',
					className: 'text-center'
				}
			],
			drawCallback: function(settings) {
				var json = this.api().ajax.json();
				if (json) {
					setTabBadge(currentTab, json.recordsTotal);
				}
				loadOtherTabCount();

				$('#table_req_payment .datepicker').datepicker({
					format: 'dd/mm/yyyy',
					autoclose: true,
					todayHighlight: true,
					orientation: 'bottom auto'
				});

				// Baris yang sudah dipilih sebelumnya wajib isi tanggal pembayaran
				$('#table_req_payment tbody input.pilih_data:checked').each(function() {
					$('input[name="tanggal_pembayaran_' + $(this).val() + '"]').prop('required', true);
				});
			}
		});
	}
</script>
