<?php
$tanggal = date('Y-m-d');
// PR dari Material Planning: baris material diisi dari detail SPK Marketing, tampilan sama dengan Add.php
$id_spk = $this->uri->segment(3);
$prefill = [];
// Kebutuhan (berat, width, length, tgl kirim) langsung dari detail SPK Marketing (view_material_planning bisa menggandakan baris)
$id_mat = $this->input->get('m');
$sql_pf = "SELECT v.id_material, m.id_bentuk, v.qty_produk AS total_weight, v.width,
		IFNULL(NULLIF(v.length, 0), IFNULL((SELECT dm.nilai_dimensi FROM child_inven_dimensi dm WHERE dm.id_category3 = v.id_material AND dm.id_dimensi = '33' LIMIT 1), 0)) AS length_val,
		v.delivery AS delivery_date
	FROM dt_spkmarketing v LEFT JOIN ms_inventory_category3 m ON m.id_category3 = v.id_material
	WHERE v.id_dt_spkmarketing = ?" . ($id_mat ? " AND v.id_material = ?" : "") . " GROUP BY v.id";
foreach ($this->db->query($sql_pf, $id_mat ? [$id_spk, $id_mat] : [$id_spk])->result() as $r) {
	$prefill[] = [
		'id_material' => $r->id_material, 'id_bentuk' => $r->id_bentuk,
		'total_weight' => (float) $r->total_weight, 'width' => (float) $r->width, 'length' => (float) $r->length_val,
		'tanggal' => ($r->delivery_date && $r->delivery_date > '2000-01-01') ? $r->delivery_date : '',
	];
}
?>

<style>
	input,
	select {
		mind-width: 200px;
	}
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
										<input type="text" class="form-control" id="no_pr" required name="no_pr" readonly placeholder="ID PR">
									</div>
									<div class="col-md-8">
										<input type="text" class="form-control" id="no_surat" required name="no_surat" readonly placeholder="No.PR">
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
										<input type="text" class="form-control datepicker" id="tanggal" value="<?= $tanggal ?>" onkeyup required name="tanggal" readonly>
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
										<input type="text" class="form-control" id="requestor" required name="requestor">
									</div>
								</div>
							</div>
						</div>
						<div class="col-sm-12">
							<div class="form-group row">
								<button type='button' class='btn btn-sm btn-success' title='Ambil' id='tbh_ata' data-role='qtip' onClick='addmaterial();'><i class='fa fa-plus'></i>Add</button>

							</div>
							<div class="form-group row ">
								<div class="table-responsive">
									<table class='table table-bordered table-striped' id='tbl_pr'>
										<thead>
											<tr id="tr_thead" class='bg-blue'>
												<th width="200px">Bentuk</th>
												<th width="300px">Material</th>
												<th width="100px">ID</th>
												<th width="100px">OD</th>
												<th width="150px" class="col-sheet">Qty Sheet</th>
												<th width="150px" class="col-sheet">Weight / Sheet</th>
												<th width="150px">Total Weight</th>
												<th width="150px">Width</th>
												<th width="150px">Length</th>
												<th width="180px">Supplier</th>
												<th width="150px">Tanggal Dibutuhkan</th>
												<th width="250px">Keterangan</th>
												<th width="100px">Aksi</th>
											</tr>
										</thead>
										<tbody id="data_request">
										</tbody>
									</table>
								</div>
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
		width: 250px !important;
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

<script src="<?php echo base_url('assets/js/jquery.maskMoney.js'); ?>"></script>
<script type="text/javascript">
	//$('#input-kendaraan').hide();
	var base_url = '<?php echo base_url(); ?>';
	var active_controller = '<?php echo ($this->uri->segment(1)); ?>';
	$(document).ready(function() {
		var max_fields2 = 10; //maximum input boxes allowed
		var wrapper2 = $(".input_fields_wrap2"); //Fields wrapper
		var add_button2 = $(".add_field_button2"); //Add button ID			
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
						var baseurl = siteurl + 'purchase_request/SaveNew';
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
				if (window.afterProps) window.afterProps(id);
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

<script>
	// Isi baris dari SPK Marketing: tambah baris, pilih Bentuk, muat Material, pilih Material (isi width/length/supplier otomatis)
	var PREFILL = <?= json_encode($prefill) ?>;
	var PF = {};
	// Setelah properti material dimuat (CariProperties): isi kebutuhan dari SPK, tetap bisa diedit
	window.afterProps = function(id) {
		var p = PF[id];
		if (!p) return;
		p.n = (p.n || 0) + 1;
		if (p.n >= 2) delete PF[id]; // hanya dua pemuatan awal; pilihan material berikutnya oleh user tidak ditimpa
		// PF tidak dihapus: trigger change memanggil CariProperties lewat onchange, lalu dipanggil lagi di bawah;
		// jawaban terakhir yang menimpa isian, jadi isian SPK harus dipasang ulang pada tiap jawaban.
		if (p.width) $('#dt_width_' + id).autoNumeric('set', p.width);
		if (p.length) $('#dt_length_' + id).autoNumeric('set', p.length);
		if (p.tanggal) $('#dt_tanggal_' + id).val(p.tanggal);
		$('#dt_totalweight_' + id).autoNumeric('set', p.total_weight);
		// Sheet: Qty Sheet dihitung dari berat per lembar master (dibulatkan)
		var ws = get_num($('#dt_weightsheet_' + id).val());
		if ($('#dt_qtysheet_' + id).length && ws > 0) $('#dt_qtysheet_' + id).autoNumeric('set', Math.round(p.total_weight / ws));
	};
	function isiBaris(i) {
		if (i >= PREFILL.length) return;
		var p = PREFILL[i];
		var jumlah = $('#data_request').find('tr').length;
		$.get(siteurl + 'purchase_request/AddMaterial', { jumlah: jumlah }, function(html) {
			$('#data_request').append(html);
			var id = jumlah + 1;
			$('#tr_' + id + ' .select2').select2();
			$('#tr_' + id + ' .autoNumeric').autoNumeric();
			$('#tr_' + id + ' .datepicker').datepicker({ dateFormat: 'yy-mm-dd', changeMonth: true, changeYear: true });
			$('#dt_idbentuk_' + id).val(p.id_bentuk).trigger('change.select2');
			$('#dt_bentuk_' + id).val($('#dt_idbentuk_' + id + ' option:selected').data('nm') || '');
			$('#tr_' + id + ' .col-idod').css('visibility', p.id_bentuk == 'B2000002' ? 'hidden' : 'visible');
			$.get(siteurl + 'purchase_request/MaterialByBentuk', { id_bentuk: p.id_bentuk }, function(opt) {
				PF[id] = p;
				$('#dt_idmaterial_' + id).html(opt).val(p.id_material).trigger('change.select2');
				refreshSheet();
				CariProperties(id);
				isiBaris(i + 1);
			});
		});
	}
	$(function() { isiBaris(0); });
</script>
