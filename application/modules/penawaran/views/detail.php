<?php
$ENABLE_ADD     = has_permission('Penawaran.Add');
$ENABLE_MANAGE  = has_permission('Penawaran.Manage');
$ENABLE_VIEW    = has_permission('Penawaran.View');
$ENABLE_DELETE  = has_permission('Penawaran.Delete');
$HAS_SPK        = !empty($results['has_spk']);
foreach ($results['header'] as $header) {
}
?>
<style type="text/css">
	thead input {
		width: 100%;
	}
</style>
<div id='alert_edit' class="alert alert-success alert-dismissable" style="padding: 15px; display: none;"></div>
<link rel="stylesheet" href="<?= base_url('assets/plugins/datatables/dataTables.bootstrap.css') ?>">
<div class="box box-primary">
	<div class="box-body">
		<div class="col-sm-12">
			<div class="input_fields_wrap2">
				<div class="row">
					<center><label for="customer">
							<h3>Penawaran</h3>
						</label></center>
					<div class="col-sm-12">
						<div class="col-sm-6">
							<div class="form-group row">
								<div class="col-md-4">
									<label for="customer">NO.Penawaran</label>
								</div>
								<div class="col-md-8">
									<input type="text" class="form-control" id="no_inquiry" value="<?= $header->no_penawaran ?>" required name="no_inquiry" readonly placeholder="No.CRCL">
								</div>
							</div>
						</div>
						<div class="col-sm-6">
							<div class="form-group row">
								<div class="col-md-4">
									<label for="customer">Tanggal</label>
								</div>
								<div class="col-md-8">
									<input type="date" class="form-control" id="tanggal" value="<?= $header->tgl_penawaran ?>" onkeyup required name="tanggal" readonly>
								</div>
							</div>
						</div>
					</div>
					<div class="col-sm-12">
						<div class="col-sm-6">
							<div class="form-group row">
								<div class="col-md-4">
									<label for="id_customer">CUSTOMER</label>
								</div>
								<div class="col-md-8">
									<input type="text" class="form-control" id="id_customer" value="<?= $header->name_customer ?>" onkeyup required name="id_customer" readonly>
								</div>
							</div>
						</div>
						<div class="col-sm-6">
							<div class="form-group row">
								<div class="col-md-4">
									<label for="id_category_supplier">SALES/MARKETING</label>
								</div>
								<div id="sales_slot">
									<div class='col-md-8' hidden>
										<input type='text' class='form-control' id='nama_sales' value="<?= $header->nama_sales ?>" required name='nama_sales' readonly placeholder='Sales Marketing'>
									</div>
									<div class='col-md-8'>
										<input type='text' class='form-control' id='id_sales' value="<?= $header->id_sales ?>" required name='id_sales' readonly placeholder='Sales Marketing'>
									</div>
								</div>
							</div>
						</div>

					</div>
					</br>
					<div class="col-sm-12">
						<div class="form-group row">
							<div class="col-md-12">
								<div class='col-sm-6'>
									<div class='form-group row'>
										<div class='col-md-4'>
											<label for='email_customer'>EMAIL</label>
										</div>
										<div class='col-md-8' id="email_slot">
											<input type='email' class='form-control' readonly id='email_customer' value="<?= $header->email_customer ?>" required name='email_customer'>
										</div>
									</div>
								</div>
								<div class='col-sm-6'>
									<div class='form-group row'>
										<div class='col-md-4'>
											<label for='id_category_supplier'>PIC CUSTOMER</label>
										</div>
										<div class='col-md-8' id="pic_slot">
											<input type='pic_customer' class='form-control' readonly id='pic_customer' value="<?= $header->pic_customer ?>" required name='email_customer'>
										</div>
									</div>
								</div>
							</div>
						</div>
					</div>
				</div>
			</div>
		</div>


		<?php if ($ENABLE_ADD && !$HAS_SPK) : ?>
			<a class="btn btn-success btn-sm add" href="javascript:void(0)" title="Add" data-no_penawaran="<?= $header->no_penawaran ?>"><i class="fa fa-plus">&nbsp;</i>Add</i>
			</a>
		<?php endif; ?>
		<?php if ($HAS_SPK) : ?>
			<span class="label label-warning" style="font-size:12px; padding:5px 8px; margin-left:5px"><i class="fa fa-lock"></i> Sudah ada SPK &mdash; item tidak dapat diubah</span>
		<?php endif; ?>
		<a class="btn btn-primary btn-sm" href="<?= base_url('/penawaran') ?>" title="Detail">Back</a>
		<?php
			$apv = isset($header->apv_dir_status) ? $header->apv_dir_status : null;
			$apv_label = ['DIAJUKAN' => ['warning', 'fa-clock-o', 'Menunggu Approval Direktur'],
			              'DISETUJUI' => ['success', 'fa-check-circle', 'Disetujui Direktur'],
			              'DITOLAK'   => ['danger',  'fa-times-circle', 'Ditolak Direktur']];
			// Hitung apakah perlu approval
			$dk = $results['diskon'];
			$perlu_apv = $dk['need'];
		?>
		<?php if ($perlu_apv || $apv) : ?>
			<span style="margin-left:10px">
			<strong>Approval Direktur:</strong>
			<?php if ($apv && isset($apv_label[$apv])) :
				[$cls, $ico, $lbl] = $apv_label[$apv]; ?>
				<span class="label label-<?= $cls ?>" style="font-size:13px; padding:5px 10px">
					<i class="fa <?= $ico ?>"></i> <?= $lbl ?>
				</span>
				<?php if ($apv === 'DITOLAK' && $header->apv_dir_cat) : ?>
					<span class="text-danger" style="margin-left:5px"><i class="fa fa-info-circle"></i> <?= htmlspecialchars($header->apv_dir_cat) ?></span>
				<?php elseif ($apv === 'DISETUJUI' && $header->apv_dir_by) : ?>
					<small class="text-muted" style="margin-left:5px">oleh <?= htmlspecialchars($header->apv_dir_by) ?></small>
				<?php endif; ?>
			<?php elseif ($perlu_apv) : ?>
				<span class="label label-warning" style="font-size:13px; padding:5px 10px">
					<i class="fa fa-exclamation-triangle"></i> Belum Diajukan ke Direktur
				</span>
			<?php endif; ?>
			</span>
		<?php endif; ?>
		<!-- <button type="button" class="btn btn-default validasi_price_sheet" data-no_penawaran="<?= $header->no_penawaran ?>">Validasi Price Sheet</button> -->
		<span class="pull-right">
		</span>
	</div>
	<!-- /.box-header -->
	<!-- /.box-header -->
	<div class="box-body">
		<table id="example1" class="table table-bordered table-striped">
			<thead>
				<tr>
					<th width="5">#</th>
					<th>Nama Material</th>
					<th>Harga Penawaran</th>
					<?php if ($ENABLE_MANAGE) : ?>
						<th width="13%">Action</th>
					<?php endif; ?>
				</tr>
			</thead>

			<tbody>
				<?php if (empty($results['detail'])) {
				} else {

					$numb = 0;
					foreach ($results['detail'] as $record) {
						$numb++; ?>
						<tr>
							<td><?= $numb; ?></td>
							<td><?= $record->nama_category3 . '|' . $record->maker ?></td>
							<td>Rp. <?= number_format($record->harga_penawaran_cust, 2) ?><?= ((float)$record->harga_penawaran_cust < (float)$record->bottom && (float)$record->bottom > 0) ? ' <span class="label label-warning" title="Di bawah Pricelist; ikut Approval Direktur">di bawah Pricelist</span>' : '' ?></td>
							<td style="padding-left:20px">
								<?php if ($ENABLE_VIEW) : ?>
									<a class="btn btn-primary btn-sm view" href="javascript:void(0)" title="View" data-id_child_penawaran="<?= $record->id_child_penawaran ?>"><i class="fa fa-eye"></i>
									</a>
								<?php endif; ?>

								<?php if ($ENABLE_MANAGE && !$HAS_SPK) : ?>
									<a class="btn btn-success btn-sm edit" href="javascript:void(0)" title="Edit" data-id_child_penawaran="<?= $record->id_child_penawaran ?>"><i class="fa fa-edit"></i>
									</a>
								<?php endif; ?>

								<?php if ($ENABLE_DELETE && !$HAS_SPK) : ?>
									<a class="btn btn-danger btn-sm delete" href="javascript:void(0)" title="delete" data-id_child_penawaran="<?= $record->id_child_penawaran ?>"><i class="fa fa-trash"></i>
									</a>
								<?php endif; ?>
							</td>

						</tr>
				<?php }
				}  ?>
			</tbody>
		</table>
		<?php $dk = $results['diskon']; $stl = ['DIAJUKAN' => 'warning', 'DISETUJUI' => 'success', 'DITOLAK' => 'danger']; ?>
		<div class="panel panel-default" id="pnlDiskon"><div class="panel-heading"><b>Diskon dan Approval Direktur</b></div><div class="panel-body">
			<div class="row">
				<div class="col-sm-3"><label>Total Quotation (Rp)</label><input type="text" class="form-control" id="dkTot" readonly value="<?= number_format($dk['tot'], 0) ?>"></div>
				<div class="col-sm-3"><label>Diskon <select id="dkMode" style="height:22px"><option value="pct"<?= $dk['mode'] === 'pct' ? ' selected' : '' ?>>%</option><option value="rp"<?= $dk['mode'] === 'rp' ? ' selected' : '' ?>>Rp</option></select></label>
					<input type="text" class="form-control" id="dkVal" value="<?= $dk['mode'] === 'rp' ? $dk['rp'] : $dk['pct'] ?>"<?= $ENABLE_MANAGE ? '' : ' readonly' ?>></div>
				<div class="col-sm-3"><label>Diskon (%) / (Rp)</label><input type="text" class="form-control" id="dkConv" readonly></div>
				<div class="col-sm-3"><label>Total Setelah Diskon (Rp)</label><input type="text" class="form-control" id="dkNet" readonly></div>
			</div>
			<div id="dkInfo" style="margin-top:10px"></div>
			<?php if ($ENABLE_MANAGE) : ?><button type="button" class="btn btn-default btn-sm" id="dkSave">Simpan Diskon</button> <button type="button" class="btn btn-primary btn-sm" id="dkAju" style="display:none"><i class="fa fa-send"></i> Ajukan Approval Direktur</button><?php endif; ?>
		</div></div>
	</div>
	<!-- /.box-body -->
</div>
<script>
	$(function () {
		var NO = <?= json_encode($header->no_penawaran) ?>, ST = <?= json_encode($stl) ?>;
		function fmt(n, d) { return Number(n).toLocaleString('en-US', { minimumFractionDigits: d || 0, maximumFractionDigits: d || 0 }); }
		function show(s) {
			$('#dkTot').val(fmt(s.tot, 0)); $('#dkConv').val(s.mode === 'pct' ? 'Rp ' + fmt(s.rp, 0) : fmt(s.pct, 2) + ' %'); $('#dkNet').val(fmt(s.net, 0));
			var m = [];
			if (s.pct > 5) { m.push('diskon ' + fmt(s.pct, 2) + '% (lebih dari 5%)'); }
			if (s.below > 0) { m.push(s.below + ' item di bawah Pricelist'); }
			var h = s.need ? '<div class="alert alert-warning">Memerlukan <b>Approval Direktur</b>: ' + m.join(' dan ') + '.</div>' : '<div class="alert alert-success">Tidak memerlukan approval (diskon sampai dengan 5% dan tidak ada item di bawah Pricelist).</div>';
			if (s.status) { h += '<p>Status approval Direktur: <span class="label label-' + (ST[s.status] || 'default') + '">' + s.status + '</span> ' + (s.cat ? '- ' + $('<div>').text(s.cat).html() : '') + '</p>'; }
			if (s.status === 'DITOLAK') { h += '<p class="text-danger">Ditolak Direktur: ubah item atau diskon, lalu ajukan kembali.</p>'; }
			$('#dkInfo').html(h);
			$('#dkAju').toggle(s.need && s.status !== 'DIAJUKAN' && s.status !== 'DISETUJUI');
		}
		/* pemisah ribuan untuk diskon Rp; mode % dibiarkan apa adanya */
		function sep() {
			var el = $('#dkVal'), v = el.val();
			if ($('#dkMode').val() !== 'rp') { el.val(v.replace(/,/g, '')); return; }
			v = v.replace(/[^0-9]/g, ''); el.val(v ? Number(v).toLocaleString('en-US') : '');
		}
		$('#dkVal').on('input', sep); $('#dkMode').on('change', sep); sep();
		show(<?= json_encode($dk) ?>);
		$('#dkSave').on('click', function () { $.post(siteurl + 'penawaran/simpan_diskon', { no_penawaran: NO, mode: $('#dkMode').val(), nilai: $('#dkVal').val() }, show, 'json'); });
		$('#dkAju').on('click', function () {
			if (!confirm('Penawaran akan diajukan ke Direktur untuk approval diskon. Lanjutkan?')) { return; }
			$.post(siteurl + 'penawaran/simpan_diskon', { no_penawaran: NO, mode: $('#dkMode').val(), nilai: $('#dkVal').val() }, function () {
				$.post(siteurl + 'penawaran/ajukan_direktur', { no_penawaran: NO }, function (r) { alert(r.pesan); location.reload(); }, 'json'); }, 'json');
		});
	});
</script>

<!-- awal untuk modal dialog -->
<!-- Modal -->
<div class="modal modal-primary" id="dialog-rekap" role="dialog" aria-labelledby="myModalLabel" aria-hidden="true">
	<div class="modal-dialog modal-lg">
		<div class="modal-content">
			<div class="modal-header">
				<button type="button" class="close" data-dismiss="modal"><span aria-hidden="true">&times;</span><span class="sr-only">Close</span></button>
				<h4 class="modal-title" id="myModalLabel"><span class="fa fa-file-pdf-o"></span>&nbsp;Rekap Data Customer</h4>
			</div>
			<div class="modal-body" id="MyModalBody">
				...
			</div>
			<div class="modal-footer">
				<button type="button" class="btn btn-default" data-dismiss="modal">
					<span class="glyphicon glyphicon-remove"></span> Close</button>
			</div>
		</div>
	</div>
</div>

<div class="modal modal-default fade" id="dialog-popup" role="dialog" aria-labelledby="myModalLabel" aria-hidden="true">
	<div class="modal-dialog" style="width: 70%;">
		<div class="modal-content">
			<div class="modal-header">
				<button type="button" class="close" data-dismiss="modal"><span aria-hidden="true">&times;</span><span class="sr-only">Close</span></button>
				<h4 class="modal-title" id="myModalLabel"><span class="fa fa-users"></span>&nbsp;Data Penawaran</h4>
			</div>
			<div class="modal-body" id="ModalView">
				...
			</div>
			<div class="modal-footer">
				<button type="button" class="btn btn-danger" data-dismiss="modal">
					<span class="glyphicon glyphicon-remove"></span> Close</button>
			</div>
		</div>
	</div>
</div>

<!-- DataTables -->
<script src="<?= base_url('assets/plugins/datatables/jquery.dataTables.min.js') ?>"></script>
<script src="<?= base_url('assets/plugins/datatables/dataTables.bootstrap.min.js') ?>"></script>

<!-- page script -->
<script type="text/javascript">
	$(document).on('click', '.edit', function(e) {
		var id = $(this).data('id_child_penawaran');
		$("#head_title").html("<i class='fa fa-list-alt'></i><b>Edit Penawaran</b>");
		$.ajax({
			type: 'POST',
			url: siteurl + 'penawaran/editPenawaran/' + id,
			success: function(data) {
				$("#dialog-popup").modal();
				$("#ModalView").html(data);

			}
		})
	});

	$(document).on('click', '.add', function() {
		var id = $(this).data('no_penawaran');
		// alert(id);
		$("#head_title").html("<i class='fa fa-list-alt'></i><b>Tambah Data</b>");
		$.ajax({
			type: 'POST',
			url: siteurl + 'penawaran/addPenawaran/' + id,
			data: {
				'id': id
			},
			success: function(data) {
				$("#dialog-popup").modal();
				$("#ModalView").html(data);

				$('.select').select2({
					dropdownParent: $('#ModalView'),
					width: '100%'
				});
			}
		})
	});

	$(document).on('click', '.view', function() {
		var id = $(this).data('id_child_penawaran');
		// alert(id);
		$("#head_title").html("<i class='fa fa-list-alt'></i><b>Detail Inventory</b>");
		$.ajax({
			type: 'POST',
			url: siteurl + 'penawaran/viewPenawaran/' + id,
			data: {
				'id': id
			},
			success: function(data) {
				$("#dialog-popup").modal();
				$("#ModalView").html(data);

			}
		})
	});



	// DELETE DATA
	$(document).on('click', '.delete', function(e) {
		e.preventDefault()
		var id = $(this).data('id_child_penawaran');
		// alert(id);
		swal({
				title: "Anda Yakin?",
				text: "Data Inventory akan di hapus.",
				type: "warning",
				showCancelButton: true,
				confirmButtonClass: "btn-info",
				confirmButtonText: "Ya, Hapus!",
				cancelButtonText: "Batal",
				closeOnConfirm: false
			},
			function() {
				$.ajax({
					type: 'POST',
					url: siteurl + 'penawaran/deletePenawaran',
					dataType: "json",
					data: {
						'id': id
					},
					success: function(result) {
						if (result.status == '1') {
							swal({
									title: "Sukses",
									text: "Data Inventory berhasil dihapus.",
									type: "success"
								},
								function() {
									window.location.reload(true);
								})
						} else {
							swal({
								title: "Error",
								text: "Data error. Gagal hapus data",
								type: "error"
							})

						}
					},
					error: function() {
						swal({
							title: "Error",
							text: "Data error. Gagal request Ajax",
							type: "error"
						})
					}
				})
			});
	})

	$(document).on('click', '.validasi_price_sheet', function() {
		var no_penawaran = $(this).data('no_penawaran');

		$.ajax({
			type: 'POST',
			url: siteurl + 'penawaran/validasi_price_sheet',
			data: {
				'no_penawaran': no_penawaran
			},
			dataType: 'json',
			success: function(data) {
				swal({
					title: 'Berhasil !',
					text: 'Validasi Harga Price Sheet Berhasil dilakukan !',
					type: 'success',
				})
			},
			error: function(xhr, status, error) {
				swal({
					title: "Error",
					text: "Data error. Gagal request Ajax",
					type: "error"
				})
			}
		})
	})

	$(function() {
		// $('#example1 thead tr').clone(true).appendTo( '#example1 thead' );
		// $('#example1 thead tr:eq(1) th').each( function (i) {
		// var title = $(this).text();
		//alert(title);
		// if (title == "#" || title =="Action" ) {
		// $(this).html( '' );
		// }else{
		// $(this).html( '<input type="text" />' );
		// }

		// $( 'input', this ).on( 'keyup change', function () {
		// if ( table.column(i).search() !== this.value ) {
		// table
		// .column(i)
		// .search( this.value )
		// .draw();
		// }else{
		// table
		// .column(i)
		// .search( this.value )
		// .draw();
		// }
		// } );
		// } );

		var table = $('#example1').DataTable({
			orderCellsTop: true,
			fixedHeader: true
		});
		$("#form-area").hide();
	});


	//Delete

	function PreviewPdf(id) {
		param = id;
		tujuan = 'customer/print_request/' + param;

		$(".modal-body").html('<iframe src="' + tujuan + '" frameborder="no" width="570" height="400"></iframe>');
	}

	function PreviewRekap() {
		tujuan = 'customer/rekap_pdf';
		$(".modal-body").html('<iframe src="' + tujuan + '" frameborder="no" width="100%" height="400"></iframe>');
	}
</script>