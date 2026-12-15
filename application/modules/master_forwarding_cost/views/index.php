<?php
$ENABLE_ADD     = has_permission('Master_forwarding_cost.Add');
$ENABLE_MANAGE  = has_permission('Master_forwarding_cost.Manage');
$ENABLE_VIEW    = has_permission('Master_forwarding_cost.View');
$ENABLE_DELETE  = has_permission('Master_forwarding_cost.Delete');
$jml_tipe = count($forwarding_cost ?? []);
?>
<style>
	.fc-badge { display: inline-block; padding: 2px 8px; border: 1px solid; border-radius: 3px; font-weight: 700; font-size: 12px; text-transform: uppercase; }
	.fc-badge.import { color: #1f6fb2; border-color: #1f6fb2; background: #eaf3fb; }
	.fc-badge.lokal { color: #2e8b57; border-color: #2e8b57; background: #eaf7ef; }
</style>

<div class="callout callout-info" style="margin-bottom:10px">
	ROS menghitung <b>Forwarding Cost per material = Value Cost (Rp/Kg) &times; Kg Unit</b> sesuai tipe PO (Import / Lokal).
	Satu tipe hanya boleh punya satu tarif aktif.
</div>

<div class="box box-primary">
	<div class="box-header">
		<h3 class="box-title"><i class="fa fa-truck"></i> Master Forwarding Cost</h3>
		<div class="box-tools pull-right">
			<?php if ($ENABLE_ADD && $jml_tipe < 2): ?>
				<button type="button" class="btn btn-success btn-sm" id="btnTambah"><i class="fa fa-plus"></i> Tambah Forwarding Cost</button>
			<?php endif; ?>
		</div>
	</div>
	<div class="box-body">
		<div class="table-responsive">
			<table class="table table-bordered table-striped">
				<thead class="bg-blue">
					<tr>
						<th class="text-center" width="5%">#</th>
						<th width="15%">Tipe</th>
						<th width="20%" class="text-right">Value Cost (Rp/Kg)</th>
						<th>Remark</th>
						<th width="20%">Last Update</th>
						<th class="text-center" width="15%">Aksi</th>
					</tr>
				</thead>
				<tbody>
					<?php if (!empty($forwarding_cost)): ?>
						<?php $no = 1;
						foreach ($forwarding_cost as $row):
							$tipe_clean = strtolower($row->tipe ?? 'import');
							$badge_tipe = ($tipe_clean === 'lokal')
								? '<span class="fc-badge lokal"><i class="fa fa-map-marker"></i> Lokal</span>'
								: '<span class="fc-badge import"><i class="fa fa-ship"></i> Import</span>';
							$last_by = !empty($row->update_by) ? $row->update_by : $row->create_by;
							$last_on = !empty($row->update_date) ? $row->update_date : $row->create_date;
						?>
							<tr>
								<td class="text-center"><?= $no++ ?></td>
								<td><?= $badge_tipe ?></td>
								<td class="text-right"><b>Rp <?= number_format((float) $row->value_cost, 2, ',', '.') ?></b></td>
								<td><?= htmlspecialchars(!empty($row->remark) ? $row->remark : '-') ?></td>
								<td>
									<b><?= htmlspecialchars((string) $last_by) ?></b><br>
									<small class="text-muted"><i class="fa fa-clock-o"></i> <?= $last_on ? date('d-m-Y H:i:s', strtotime($last_on)) : '-' ?></small>
								</td>
								<td class="text-center">
									<?php if ($ENABLE_MANAGE): ?>
										<button type="button" class="btn btn-warning btn-sm btn-edit"
											data-id="<?= $row->id ?>"
											data-tipe="<?= htmlspecialchars((string) $tipe_clean) ?>"
											data-value="<?= (float) $row->value_cost ?>"
											data-remark="<?= htmlspecialchars((string) $row->remark) ?>">
											<i class="fa fa-edit"></i> Edit
										</button>
									<?php endif; ?>
									<?php if ($ENABLE_DELETE): ?>
										<button type="button" class="btn btn-danger btn-sm btn-delete"
											data-id="<?= $row->id ?>"
											data-tipe="<?= htmlspecialchars(ucfirst((string) $tipe_clean)) ?>">
											<i class="fa fa-trash"></i> Hapus
										</button>
									<?php endif; ?>
								</td>
							</tr>
						<?php endforeach; ?>
					<?php else: ?>
						<tr>
							<td colspan="6" class="text-center text-muted">
								<i class="fa fa-info-circle"></i> Belum ada data Forwarding Cost. Silakan tambah data.
							</td>
						</tr>
					<?php endif; ?>
				</tbody>
			</table>
		</div>
	</div>
</div>

<!-- Modal Form Tambah/Edit -->
<div class="modal fade" id="modalForm" data-backdrop="static" data-keyboard="false" tabindex="-1" role="dialog">
	<div class="modal-dialog">
		<div class="modal-content">
			<form id="formForwardingCost" autocomplete="off">
				<div class="modal-header">
					<button type="button" class="close" data-dismiss="modal"><span aria-hidden="true">&times;</span></button>
					<h4 class="modal-title" id="modalTitle"><i class="fa fa-plus-circle"></i> Tambah Forwarding Cost</h4>
				</div>
				<div class="modal-body">
					<input type="hidden" name="id" id="id">
					<div class="form-group">
						<label for="tipe">Tipe Forwarding Cost <span class="text-red">*</span></label>
						<select name="tipe" id="tipe" class="form-control" required>
							<option value="import">Import</option>
							<option value="lokal">Lokal</option>
						</select>
						<small class="text-muted">Pilih jenis pengiriman: Import atau Lokal</small>
					</div>
					<div class="form-group" id="grpValue">
						<label for="value_cost">Value Cost (Rp/Kg) <span class="text-red">*</span></label>
						<div class="input-group">
							<span class="input-group-addon"><b>Rp</b></span>
							<input type="text" name="value_cost" id="value_cost" class="form-control text-right" placeholder="Masukkan tarif forwarding cost" required>
						</div>
						<small class="text-muted">Boleh desimal, contoh 200,50</small>
					</div>
					<div class="form-group">
						<label for="remark">Remark / Keterangan</label>
						<textarea name="remark" id="remark" class="form-control" rows="3" placeholder="Masukkan remark jika ada"></textarea>
					</div>
				</div>
				<div class="modal-footer">
					<button type="button" class="btn btn-default" data-dismiss="modal"><i class="fa fa-times"></i> Batal</button>
					<button type="submit" class="btn btn-primary" id="btnSave"><i class="fa fa-save"></i> Simpan</button>
				</div>
			</form>
		</div>
	</div>
</div>

<script>
	$(function() {
		var URL_SAVE = '<?= base_url("master_forwarding_cost/save") ?>';
		var URL_DEL = '<?= base_url("master_forwarding_cost/delete/") ?>';
		var ADA_TIPE = <?= json_encode(array_map(function ($r) { return strtolower((string) $r->tipe); }, $forwarding_cost ?? [])) ?>;

		// Format Indonesia: ribuan titik, desimal koma. Nilai terkirim angka murni.
		function formatID(n) {
			var p = Number(n || 0).toFixed(2).split('.');
			p[0] = p[0].replace(/\B(?=(\d{3})+(?!\d))/g, '.');
			return p[1] === '00' ? p[0] : p[0] + ',' + p[1];
		}

		function parseID(s) {
			return parseFloat(String(s || '').replace(/\./g, '').replace(',', '.')) || 0;
		}

		$('#value_cost').on('keyup', function() {
			var v = $(this).val().replace(/[^0-9,]/g, '');
			var p = v.split(',');
			p[0] = p[0].replace(/^0+(?=\d)/, '').replace(/\B(?=(\d{3})+(?!\d))/g, '.');
			$(this).val(p.length > 1 ? p[0] + ',' + p[1].slice(0, 2) : p[0]);
		});

		$('#btnTambah').on('click', function() {
			$('#modalTitle').html('<i class="fa fa-plus-circle"></i> Tambah Forwarding Cost');
			$('#formForwardingCost')[0].reset();
			$('#id').val('');
			$('#tipe').prop('disabled', false).val(ADA_TIPE.indexOf('import') < 0 ? 'import' : 'lokal');
			$('#grpValue').removeClass('has-error');
			$('#modalForm').modal('show');
		});

		$(document).on('click', '.btn-edit', function() {
			var b = $(this);
			$('#modalTitle').html('<i class="fa fa-edit"></i> Edit Forwarding Cost');
			$('#id').val(b.data('id'));
			$('#tipe').val(b.data('tipe')).prop('disabled', true);
			$('#value_cost').val(formatID(b.data('value')));
			$('#remark').val(b.data('remark'));
			$('#grpValue').removeClass('has-error');
			$('#modalForm').modal('show');
		});

		$('#formForwardingCost').on('submit', function(e) {
			e.preventDefault();
			var value_cost = parseID($('#value_cost').val());
			if (!value_cost || value_cost <= 0) {
				$('#grpValue').addClass('has-error');
				swal({ title: 'Validasi Gagal', text: 'Value Cost harus diisi dengan angka yang valid (lebih dari 0)!', type: 'error' });
				return;
			}
			$('#grpValue').removeClass('has-error');
			$('#btnSave').prop('disabled', true).html('<i class="fa fa-spinner fa-spin"></i> Menyimpan...');

			$.ajax({
				url: URL_SAVE,
				type: 'POST',
				dataType: 'json',
				data: {
					id: $('#id').val(),
					tipe: $('#tipe').val(),
					value_cost: value_cost,
					remark: $('#remark').val()
				},
				success: function(res) {
					if (res.status === 'success') {
						$('#modalForm').modal('hide');
						swal({ title: 'Berhasil!', text: res.message, type: 'success', timer: 1500, showConfirmButton: false });
						setTimeout(function() { location.reload(); }, 1500);
					} else {
						swal({ title: 'Gagal!', text: res.message, type: 'error' });
					}
				},
				error: function() {
					swal({ title: 'Error!', text: 'Terjadi kesalahan pada server. Silakan coba lagi.', type: 'error' });
				},
				complete: function() {
					$('#btnSave').prop('disabled', false).html('<i class="fa fa-save"></i> Simpan');
				}
			});
		});

		$(document).on('click', '.btn-delete', function() {
			var id = $(this).data('id');
			var tipe = $(this).data('tipe');
			swal({
				title: 'Apakah Anda yakin?',
				text: 'Data Forwarding Cost ' + tipe + ' akan dihapus!',
				type: 'warning',
				showCancelButton: true,
				confirmButtonColor: '#d33',
				confirmButtonText: 'Ya, Hapus!',
				cancelButtonText: 'Batal',
				closeOnConfirm: false,
				showLoaderOnConfirm: true
			}, function(ok) {
				if (!ok) return;
				$.ajax({
					url: URL_DEL + id,
					type: 'POST',
					dataType: 'json',
					success: function(res) {
						if (res.status === 'success') {
							swal({ title: 'Terhapus!', text: res.message, type: 'success', timer: 1500, showConfirmButton: false });
							setTimeout(function() { location.reload(); }, 1500);
						} else {
							swal({ title: 'Gagal!', text: res.message, type: 'error' });
						}
					},
					error: function() {
						swal({ title: 'Error!', text: 'Terjadi kesalahan pada server. Silakan coba lagi.', type: 'error' });
					}
				});
			});
		});
	});
</script>
