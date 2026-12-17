<?php
$tanggal = date('Y-m-d');
foreach ($results['head'] as $head) {
}
?>

<style>
</style>

<div class="box box-primary">
	<div class="box-body">
		<form id="data-form" method="post">
			<div class="col-sm-12">
				<div class="input_fields_wrap2">
					<div class="row">
						<center><label for="customer">
								<h3>Purchase Request</h3>
							</label></center>
						<div class="col-sm-12">
							<div class="col-sm-6">
								<div class="form-group row">
									<div class="col-md-4">
										<label for="customer">NO.PR</label>
									</div>
									<div class="col-md-8" hidden>
										<input type="text" class="form-control" id="no_pr" value="<?= $head->no_pr  ?>" required name="no_pr" readonly placeholder="ID PR">
									</div>
									<div class="col-md-8">
										<input type="text" class="form-control" id="no_surat" value="<?= $head->no_surat  ?>" required name="no_surat" readonly placeholder="No.PR">
									</div>
								</div>
							</div>
						</div>
						<div class="col-sm-12">
							<div class="col-sm-6">
								<div class="form-group row">
									<div class="col-md-4">
										<label for="customer">Tanggal PR</label>
									</div>
									<div class="col-md-8">
										<input type="text" class="form-control datepicker" id="tanggal" value="<?= $head->tanggal  ?>" onkeyup required name="tanggal" readonly>
									</div>
								</div>
							</div>
						</div>
						<div class="col-sm-12">
							<div class="col-sm-6">
								<div class="form-group row">
									<div class="col-md-4">
										<label for="id_customer">Requestor</label>
									</div>
									<div class="col-md-8">
										<input type="text" class="form-control" value="<?= $head->requestor  ?>" id="requestor" required name="requestor">
									</div>
								</div>
							</div>
						</div>
						<div class="col-sm-12">
							<div class="form-group row">
								<button type='button' class='btn btn-sm btn-success' title='Ambil' id='tbh_ata' data-role='qtip' onClick='addmaterial();'><i class='fa fa-plus'></i>Add</button>

							</div>
							<div class="form-group row table-responsive">
								<table class='table table-bordered table-striped<?= ($results['check_sheet'] > 0) ? ' has-sheet' : '' ?>' id='tbl_pr'>
									<thead>
										<tr class='bg-blue'>
											<th width='12%'>Bentuk</th>
											<th width="15%">Material</th>
											<th width='10%'>ID</th>
											<th width='10%'>OD</th>
											<th class="col-sheet" width='10%'>Qty Sheet</th>
											<th class="col-sheet" width='10%'>Weight / Sheet</th>
											<th hidden>Qty (Unit)</th>
											<th hidden>Weight (Unit)</th>
											<th width='20%'>Total Weight</th>
											<th width='20%'>Width</th>
											<th hidden>Width</th>
											<th width='20%'>Length</th>
											<th width='15%'>Supplier</th>
											<th width='10%'>Tanggal Dibutuhkan</th>
											<th width='10%'>Keterangan</th>
											<th width='5%'>Aksi</th>
										</tr>
									</thead>
									<tbody id="data_request">
										<?php
										$loop = 0;
										foreach ($results['detail'] as $detail) {
											$loop++;
											$suppliers = $this->db->query("SELECT a.*, b.name_suplier as supname FROM child_inven_suplier as a JOIN master_supplier as b on a.id_suplier = b.id_suplier WHERE a.id_category3 = '$detail->idmaterial' ")->result();

											$get_material = $this->db->get_where('ms_inventory_category3', array('id_category3' => $detail->idmaterial))->row();

											echo "
		<tr id='tr_$loop'>
		<td><select class='form-control select2' id='dt_idbentuk_$loop' name='dt[$loop][idbentuk]' onchange='PilihBentuk($loop)'>" . $this->Pr_model->opsi_bentuk($detail->id_bentuk) . "</select>
		<input type='hidden' id='dt_bentuk_$loop' name='dt[$loop][bentuk]' value='" . htmlspecialchars($detail->bentuk, ENT_QUOTES) . "'></td>
		<td><select class='form-control select2' id='dt_idmaterial_$loop' name='dt[$loop][idmaterial]' onchange='CariProperties($loop)'>" . $this->Pr_model->opsi_material($detail->id_bentuk, $detail->idmaterial) . "</select></td>
		<td class='col-idod'>
		";
											if ($get_material->id_bentuk !== 'B2000002') {
												echo "
		<select class='form-control select2 ' id='dt_idameter_$loop' name='dt[$loop][idameter]' >";
												if ($detail->idameter == 200) {
													echo "<option value=''>Pilih</option>
		<option value='200'>200</option>
		<option value='250' selected>250</option>
		<option value='300'>300</option>
		<option value='400'>400</option>
		<option value='500'>500</option>";
												} elseif ($detail->idameter == 250) {
													echo "<option value=''>Pilih</option>
		<option value='200'>200</option>
		<option value='250' selected>250</option>
		<option value='300'>300</option>
		<option value='400'>400</option>
		<option value='500'>500</option>";
												} elseif ($detail->idameter == 300) {
													echo "<option value=''>Pilih</option>
		<option value='200'>200</option>
		<option value='250'>250</option>
		<option value='300' selected>300</option>
		<option value='400'>400</option>
		<option value='500'>500</option>";
												} elseif ($detail->idameter == 400) {
													echo "<option value=''>Pilih</option>
		<option value='200'>200</option>
		<option value='250'>250</option>
		<option value='300'>300</option>
		<option value='400' selected>400</option>
		<option value='500'>500</option>";
												} elseif ($detail->idameter == 500) {
													echo "<option value=''>Pilih</option>
		<option value='200'>200</option>
		<option value='250'>250</option>
		<option value='300'>300</option>
		<option value='400'>400</option>
		<option value='500' selected>500</option>";
												} else {
													echo "<option value=''>Pilih</option>
		<option value='200'>200</option>
		<option value='250'>250</option>
		<option value='300'>300</option>
		<option value='400'>400</option>
		<option value='500'>500</option>";
												}
												echo "</select>";
											}
											echo "
		</td>
		<td class='col-idod'>
		";
											if ($get_material->id_bentuk !== 'B2000002') {
												echo "
				<input type='text' class='form-control autoNumeric text-right ' value='" . $detail->odameter . "' id='dt_odameter_$loop' required name='dt[$loop][odameter]'>
			";
											}
											echo "
		</td>";

											if ($detail->id_bentuk == 'B2000002') {
												echo '<td class="col-sheet" id="qs_' . $loop . '"><input type="text" class="form-control autoNumeric text-right" id="dt_qtysheet_' . $loop . '" name="dt[' . $loop . '][qtysheet]" onchange="hitung_sheet(' . $loop . ')" value="' . $detail->qty_sheet . '"></td>';
												echo '<td class="col-sheet" id="ws_' . $loop . '"><input type="text" class="form-control autoNumeric text-right" id="dt_weightsheet_' . $loop . '" name="dt[' . $loop . '][weightsheet]" value="' . $detail->weight_sheet . '" readonly></td>';
											} else {
												echo '<td class="col-sheet" id="qs_' . $loop . '"></td><td class="col-sheet" id="ws_' . $loop . '"></td>';
											}

											echo "
		<td hidden><input type='number' class='form-control' value='" . $detail->qty . "'  id='dt_qty_$loop' 			required name='dt[$loop][qty]' 		onkeyup='HitungTweight(" . $loop . ")'></td>
		<td hidden><input type='number' class='form-control' value='" . $detail->weight . "' id='dt_weight_$loop' 			required name='dt[$loop][weight]' 	onkeyup='HitungTweight(" . $loop . ")'></td>
		";

											echo "
		<td id='HasilTwight_" . $loop . "'><input value='" . $detail->totalweight . "' type='text' class='form-control autoNumeric text-right' id='dt_totalweight_$loop' 	required name='dt[$loop][totalweight]' ></td>
		<td><input type='text' class='form-control autoNumeric text-right' id='dt_width_$loop' value='" . $detail->width . "'	required name='dt[$loop][width]' ></td>
		<td><input type='text' class='form-control autoNumeric text-right' id='dt_length_$loop' value='" . $detail->length . "'	required name='dt[$loop][length]' ></td>
		<td id='supplier_" . $loop . "'><select class='form-control select2' id='dt_suplier_$loop'  name='dt[$loop][suplier]'>
		<option value=''>--Pilih--</option>";
											foreach ($suppliers as $suppliers) {
												$selectedsup = ($suppliers->id_suplier == $detail->suplier) ? 'selected' : '';
												echo "<option value='" . $suppliers->id_suplier . "' " . $selectedsup . ">" . $suppliers->supname . "</option>";
											};
											echo "</select></td>
		<td><input type='text' class='form-control datepicker' readonly id='dt_tanggal_$loop' value='" . $detail->tanggal . "'	required name='dt[$loop][tanggal]'></td>
		<td><input type='text' class='form-control' id='dt_keterangan_$loop' value='" . $detail->keterangan . "'	required name='dt[$loop][keterangan]' 	></td>
		<td><button type='button' class='btn btn-sm btn-danger' title='Hapus Data' data-role='qtip' onClick='return HapusItem($loop);'><i class='fa fa-close'></i></button></td>
		</tr>";
										}
										?>
									</tbody>
								</table>
							</div>
						</div>
						<center>
							<button type="submit" class="btn btn-success btn-sm" name="save" id="simpan-com"><i class="fa fa-save"></i>Simpan</button>
						</center>
					</div>
				</div>
		</form>
	</div>
</div>


<style>
	.select2 {
		width: 100% !important;
	}

	.datepicker {
		cursor: pointer;
	}

	.col-sheet {
		display: none;
	}

	#tbl_pr.has-sheet .col-sheet {
		display: table-cell;
	}
</style>


<script type="text/javascript">
	//$('#input-kendaraan').hide();
	var base_url = '<?php echo base_url(); ?>';
	var active_controller = '<?php echo ($this->uri->segment(1)); ?>';
	$(document).ready(function() {
		var max_fields2 = 10; //maximum input boxes allowed
		var wrapper2 = $(".input_fields_wrap2"); //Fields wrapper
		var add_button2 = $(".add_field_button2"); //Add button ID

		$('.select2').select2();
		$('.autoNumeric').autoNumeric();
		$('.datepicker').datepicker({
			dateFormat: 'yy-mm-dd',
			changeMonth: true,
			changeYear: true,
		});

		$('#simpan-com').click(function(e) {
			e.preventDefault();
			var deskripsi = $('#deskripsi').val();
			var image = $('#image').val();
			var idtype = $('#inventory_1').val();
			var bentukKosong = false;
			$('#data_request select[id^="dt_idbentuk_"]').each(function() {
				if (!$(this).val()) bentukKosong = true;
			});
			if (bentukKosong) {
				swal("Gagal", "Bentuk belum dipilih", "warning");
				return false;
			}

			var data, xhr;
			swal({
					title: "Are you sure?",
					text: "You will not be able to process again this data!",
					type: "warning",
					showCancelButton: true,
					confirmButtonClass: "btn-danger",
					confirmButtonText: "Yes, Process it!",
					cancelButtonText: "No, cancel process!",
					closeOnConfirm: true,
					closeOnCancel: false
				},
				function(isConfirm) {
					if (isConfirm) {
						var formData = new FormData($('#data-form')[0]);
						var baseurl = siteurl + 'purchase_request/SaveEdit';
						$.ajax({
							url: baseurl,
							type: "POST",
							data: formData,
							cache: false,
							dataType: 'json',
							processData: false,
							contentType: false,
							success: function(data) {
								if (data.status == 1) {
									swal({
										title: "Save Success!",
										text: data.pesan,
										type: "success",
										timer: 7000,
										showCancelButton: false,
										showConfirmButton: false,
										allowOutsideClick: false
									});
									window.location.href = base_url + active_controller;
								} else {

									if (data.status == 2) {
										swal({
											title: "Save Failed!",
											text: data.pesan,
											type: "warning",
											timer: 7000,
											showCancelButton: false,
											showConfirmButton: false,
											allowOutsideClick: false
										});
									} else {
										swal({
											title: "Save Failed!",
											text: data.pesan,
											type: "warning",
											timer: 7000,
											showCancelButton: false,
											showConfirmButton: false,
											allowOutsideClick: false
										});
									}

								}
							},
							error: function() {

								swal({
									title: "Error Message !",
									text: 'An Error Occured During Process. Please try again..',
									type: "warning",
									timer: 7000,
									showCancelButton: false,
									showConfirmButton: false,
									allowOutsideClick: false
								});
							}
						});
					} else {
						swal("Cancelled", "Data can be process again :)", "error");
						return false;
					}
				});
		});

	});

	function addmaterial() {
		var jumlah = $('#data_request').find('tr').length;
		$.ajax({
			type: "GET",
			url: siteurl + 'purchase_request/AddMaterial',
			data: "jumlah=" + jumlah,
			success: function(html) {
				$("#data_request").append(html);

				$('.select2').select2();
				$('.autoNumeric').autoNumeric();
				$('.datepicker').datepicker({
					dateFormat: 'yy-mm-dd',
					changeMonth: true,
					changeYear: true,
				});
			}
		});
	}

	function HitungTweight(id) {
		var dt_qty = $("#dt_qty_" + id).val();
		var dt_weight = $("#dt_weight_" + id).val();
		$.ajax({
			type: "GET",
			url: siteurl + 'purchase_request/HitungTwight',
			data: "dt_weight=" + dt_weight + "&dt_qty=" + dt_qty + "&id=" + id,
			success: function(html) {
				$("#HasilTwight_" + id).html(html);
			}
		});
	}

	function cariSheet() {
		var n = 0;
		$('#data_request select[id^="dt_idbentuk_"]').each(function() {
			if ($(this).val() == 'B2000002') n++;
		});
		return n;
	}

	// Kolom Qty Sheet & Weight / Sheet hanya tampil bila ada baris Sheet
	function refreshSheet() {
		$('#tbl_pr').toggleClass('has-sheet', cariSheet() > 0);
	}

	// 15 Des 2026: pilih Bentuk dulu, lalu Material terfilter menurut bentuk (sama dengan mockup)
	function PilihBentuk(id) {
		var idb = $('#dt_idbentuk_' + id).val();
		var nm = $('#dt_idbentuk_' + id + ' option:selected').data('nm') || '';
		$('#dt_bentuk_' + id).val(nm);
		$('#dt_width_' + id + ', #dt_length_' + id + ', #dt_totalweight_' + id).val('');
		$('#qs_' + id + ', #ws_' + id).empty();
		$('#dt_suplier_' + id).html("<option value=''>Empty</option>").trigger('change');
		$('#tr_' + id + ' .col-idod').css('visibility', idb == 'B2000002' ? 'hidden' : 'visible');
		$.ajax({
			type: "GET",
			url: siteurl + 'purchase_request/MaterialByBentuk',
			data: "id_bentuk=" + idb,
			success: function(html) {
				$('#dt_idmaterial_' + id).html(html).val('').trigger('change.select2');
			}
		});
		refreshSheet();
	}

	function CariProperties(id) {
		var idmaterial = $("#dt_idmaterial_" + id).val();
		if (!idmaterial) return;

		$.ajax({
			type: "GET",
			url: siteurl + 'purchase_request/CariBentuk',
			data: "idmaterial=" + idmaterial + "&id=" + id,
			dataType: 'json',
			success: function(result) {
				var sheet = (result.id_bentuk == 'B2000002');
				$('#qs_' + id).html(sheet ? result.input_qty_sheet : '');
				$('#ws_' + id).html(sheet ? result.input_weight_sheet : '');
				$('#qs_' + id + ' .autoNumeric, #ws_' + id + ' .autoNumeric').autoNumeric();
				$('#dt_totalweight_' + id).val('');
				$('#dt_width_' + id).autoNumeric('set', result.width);
				$('#dt_length_' + id).autoNumeric('set', result.length);
				refreshSheet();
			}
		});
		$.ajax({
			type: "GET",
			url: siteurl + 'purchase_request/CariSupplier',
			data: "idmaterial=" + idmaterial + "&id=" + id,
			success: function(html) {
				$("#supplier_" + id).html(html);
				$('.select2').select2();
				var $o = $('#dt_suplier_' + id + ' option[value!=""]');
				if ($o.length == 1) $('#dt_suplier_' + id).val($o.val()).trigger('change');
			}
		});
	}

	function HapusItem(id) {
		$('#data_request #tr_' + id).remove();
		refreshSheet();
	}

	function get_num(nilai = null) {
		if (nilai !== '' && nilai !== null) {
			nilai = nilai.split(',').join('');
			if (isNaN(nilai)) {
				nilai = 0;
			} else {
				nilai = parseFloat(nilai);
			}
		} else {
			nilai = 0;
		}

		return nilai;
	}

	function hitung_sheet(id) {
		var qty_sheet = get_num($('#dt_qtysheet_' + id).val());
		var weight_sheet = get_num($('#dt_weightsheet_' + id).val());

		var total_weight = Math.round(weight_sheet * qty_sheet * 100) / 100;

		$('#dt_totalweight_' + id).autoNumeric('set', total_weight);
	}
</script>
<script>
	// PR Sheet: isi Qty Sheet ATAU Total Weight; pasangannya dihitung dari berat per lembar master
	// (lembar dibulatkan ke bilangan terdekat). Keputusan 14 Des 2026, sama dengan mockup.
	$(document).on('keyup change', '[id^="dt_totalweight_"]', function() {
		var id = this.id.replace('dt_totalweight_', '');
		var $qs = $('#dt_qtysheet_' + id);
		if (!$qs.length) return;
		var ws = get_num($('#dt_weightsheet_' + id).val());
		if (ws > 0) $qs.autoNumeric('set', Math.round(get_num($(this).val()) / ws));
	});
	$(document).on('keyup', '[id^="dt_qtysheet_"]', function() {
		hitung_sheet(this.id.replace('dt_qtysheet_', ''));
	});
</script>

<style>
	/* Lebar kolom tabel PR: minimal cukup untuk angka, bisa ditarik (drag) di garis kanan judul kolom */
	#tbl_pr {
		width: auto;
		min-width: 100%;
	}

	#tbl_pr th {
		position: relative;
		min-width: 130px;
		white-space: nowrap;
	}

	#tbl_pr th:nth-child(1) {
		min-width: 180px;
	}

	#tbl_pr th:nth-child(2) {
		min-width: 300px;
	}

	#tbl_pr th:nth-child(3),
	#tbl_pr th:nth-child(4) {
		min-width: 90px;
	}

	#tbl_pr th:nth-last-child(4) {
		min-width: 220px;
	}

	#tbl_pr th:nth-last-child(2) {
		min-width: 200px;
	}

	#tbl_pr th:last-child {
		min-width: 70px;
	}

	#tbl_pr .col-grip {
		position: absolute;
		top: 0;
		right: 0;
		bottom: 0;
		width: 7px;
		cursor: col-resize;
		user-select: none;
	}

	#tbl_pr .col-grip:hover,
	#tbl_pr .col-grip.on {
		background: rgba(255, 255, 255, .5);
	}

	#tbl_pr input.form-control {
		min-width: 90px;
	}
</style>
<script>
	// Tarik garis kanan judul kolom untuk melebarkan / menyempitkan kolom
	$(function() {
		var $th = $('#tbl_pr thead th');
		$th.append('<span class="col-grip" title="Tarik untuk mengatur lebar kolom"></span>');
		$('#tbl_pr').on('mousedown', '.col-grip', function(e) {
			e.preventDefault();
			var $g = $(this).addClass('on'), $h = $g.parent(), x0 = e.pageX, w0 = $h.outerWidth();
			$(document).on('mousemove.colgrip', function(ev) {
				var w = Math.max(60, w0 + ev.pageX - x0);
				$h.css({ width: w + 'px', minWidth: w + 'px' });
			}).on('mouseup.colgrip', function() {
				$g.removeClass('on');
				$(document).off('.colgrip');
			});
		});
	});
</script>
