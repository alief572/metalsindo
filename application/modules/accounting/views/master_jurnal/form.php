<?php
$IS_EDIT  = ($header !== null);
$CAN_SAVE = ($kdcab !== null) && has_permission($IS_EDIT ? 'Accounting.Manage' : 'Accounting.Add');
$DIS      = $CAN_SAVE ? '' : 'disabled';

$cur_jenis = $IS_EDIT ? (string) $header->jenis_jurnal : '';
$known     = false;
foreach ($jenis_grouped as $items) {
	if (isset($items[$cur_jenis])) {
		$known = true;
	}
}

// Baris awal: detail lama, atau satu baris kosong.
$init_rows = array();
foreach ($details as $d) {
	$init_rows[] = array(
		'id'     => (int) $d->id,
		'no'     => (string) $d->no_perkiraan,
		'nama'   => (string) ($d->nama_perkiraan !== null ? $d->nama_perkiraan : ''),
		'posisi' => (string) $d->posisi,
		'ket'    => isset($d->keterangan_coa) ? (string) $d->keterangan_coa : '',
	);
}
if (!$init_rows) {
	$init_rows[] = array('id' => 0, 'no' => '', 'nama' => '', 'posisi' => 'D', 'ket' => '');
}
?>
<style>
	.mj-no { font-family: Consolas, monospace; }
	#tbl-detail td { vertical-align: middle; }
</style>

<?php if ($kdcab === null) : ?>
	<div class="callout callout-danger"><h4>Data cabang kosong</h4><p>Isi tabel <code>acc_dk_cabang</code> atau <code>acc_pastibisa_tb_cabang</code> terlebih dahulu.</p></div>
<?php elseif (!$coa) : ?>
	<div class="callout callout-warning"><h4>COA kosong</h4><p>Belum ada akun level 5 di Chart of Account cabang <?= html_escape($kdcab) ?>.</p></div>
<?php endif; ?>

<form id="form-mj" autocomplete="off">
	<input type="hidden" name="kode_master_jurnal" value="<?= $IS_EDIT ? html_escape($header->kode_master_jurnal) : '' ?>">
	<input type="hidden" name="kdcab" value="<?= html_escape((string) $kdcab) ?>">

	<div class="box box-primary">
		<div class="box-header with-border">
			<h3 class="box-title">Jurnal Header</h3>
		</div>
		<div class="box-body form-horizontal">
			<div class="form-group">
				<label class="control-label col-sm-2">Kode Master Jurnal</label>
				<div class="col-sm-4" style="padding-top:7px">
					<?php if ($IS_EDIT) : ?>
						<b class="mj-no"><?= html_escape($header->kode_master_jurnal) ?></b>
					<?php else : ?>
						<span class="badge bg-maroon">Otomatis System</span>
						<span class="mj-no text-muted" id="kode-preview"></span>
					<?php endif; ?>
				</div>
				<label class="control-label col-sm-2" for="f-tipe">Tipe Jurnal <span class="text-red">*</span></label>
				<div class="col-sm-4">
					<select name="tipe" id="f-tipe" class="form-control" <?= $IS_EDIT ? 'disabled' : $DIS ?>>
						<option value="">-- Pilih Tipe Jurnal --</option>
						<?php foreach ($tipe_list as $t) : ?>
							<option value="<?= $t ?>" <?= $IS_EDIT && $header->tipe === $t ? 'selected' : '' ?>><?= $t ?></option>
						<?php endforeach; ?>
					</select>
				</div>
			</div>
			<div class="form-group">
				<label class="control-label col-sm-2" for="f-jenis">Jenis Transaksi <span class="text-red">*</span></label>
				<div class="col-sm-4">
					<select name="jenis_jurnal" id="f-jenis" class="form-control" style="width:100%" <?= $DIS ?>>
						<option value="">-- Pilih Jenis Transaksi --</option>
						<?php if ($cur_jenis !== '' && !$known) : ?>
							<option value="<?= html_escape($cur_jenis) ?>" selected><?= html_escape($cur_jenis) ?> (nilai lama)</option>
						<?php endif; ?>
						<?php foreach ($jenis_grouped as $grp => $items) : ?>
							<optgroup label="<?= html_escape($grp) ?>">
								<?php foreach ($items as $k => $v) : ?>
									<option value="<?= html_escape($k) ?>" <?= $k === $cur_jenis ? 'selected' : '' ?>><?= html_escape($v) ?></option>
								<?php endforeach; ?>
							</optgroup>
						<?php endforeach; ?>
					</select>
				</div>
				<label class="control-label col-sm-2" for="f-ket">Keterangan <span class="text-red">*</span></label>
				<div class="col-sm-4">
					<textarea name="keterangan_header" id="f-ket" rows="2" maxlength="150" class="form-control" <?= $DIS ?>><?= $IS_EDIT ? html_escape((string) $header->keterangan_header) : '' ?></textarea>
				</div>
			</div>
			<div class="form-group">
				<label class="control-label col-sm-2" for="f-nama">Nama Jurnal <span class="text-red">*</span></label>
				<div class="col-sm-4">
					<input type="text" name="nama_jurnal" id="f-nama" maxlength="50" class="form-control" value="<?= $IS_EDIT ? html_escape((string) $header->nama_jurnal) : '' ?>" <?= $DIS ?>>
				</div>
			</div>
		</div>
	</div>

	<div class="box box-default">
		<div class="box-header with-border">
			<h3 class="box-title">Jurnal Detail</h3>
			<div class="box-tools pull-right">
				<span class="label label-primary" id="cnt-d">Debet: 0</span>
				<span class="label label-warning" id="cnt-k">Kredit: 0</span>
			</div>
		</div>
		<div class="box-body table-responsive">
			<table class="table table-bordered table-condensed" id="tbl-detail">
				<thead>
					<tr class="bg-blue">
						<th width="30%" class="text-center">No. Perkiraan</th>
						<th width="25%" class="text-center">Nama Perkiraan</th>
						<th class="text-center">Keterangan COA</th>
						<th width="140" class="text-center">Posisi</th>
						<th width="90" class="text-center">Opsi</th>
					</tr>
				</thead>
				<tbody id="list-detail"></tbody>
			</table>
			<?php if ($CAN_SAVE) : ?>
				<button type="button" class="btn btn-sm btn-primary" id="btn-add-row"><i class="fa fa-plus"></i> Tambah Baris</button>
			<?php endif; ?>
		</div>
		<div class="box-footer">
			<?php if ($CAN_SAVE) : ?>
				<button type="submit" class="btn btn-success" id="btn-save"><i class="fa fa-save"></i> Simpan</button>
			<?php endif; ?>
			<a href="<?= site_url('accounting/master_jurnal') ?>" class="btn btn-danger">Kembali</a>
		</div>
	</div>
</form>

<script>
$(function () {
	var COA      = <?= json_encode((object) $coa) ?>;
	var ROWS     = <?= json_encode($init_rows) ?>;
	var CAN_SAVE = <?= $CAN_SAVE ? 'true' : 'false' ?>;
	var MAX_ROWS = <?= (int) $max_rows ?>;
	var IS_EDIT  = <?= $IS_EDIT ? 'true' : 'false' ?>;
	var seq = 0;

	function esc(s) { return $('<div>').text(s == null ? '' : String(s)).html(); }

	function coaOptions(selected) {
		var html = '<option value="">- No. Perkiraan -</option>';
		if (selected && !COA.hasOwnProperty(selected)) {
			html += '<option value="' + esc(selected) + '" selected>' + esc(selected) + ' (tidak ada di COA)</option>';
		}
		$.each(COA, function (no, nama) {
			html += '<option value="' + esc(no) + '"' + (no === selected ? ' selected' : '') + '>' + esc(no + '  ' + nama) + '</option>';
		});
		return html;
	}

	function addRow(r) {
		if ($('#list-detail tr').length >= MAX_ROWS) {
			swal('Gagal', 'Detail maksimal ' + MAX_ROWS + ' baris.', 'error');
			return;
		}
		seq++;
		var dis = CAN_SAVE ? '' : ' disabled';
		var tr = $('<tr>' +
			'<td><input type="hidden" class="f-id" value="' + (r.id || 0) + '">' +
			'<select class="form-control input-sm f-no" style="width:100%"' + dis + '>' + coaOptions(r.no || '') + '</select></td>' +
			'<td><input type="text" class="form-control input-sm f-nama-coa" readonly></td>' +
			'<td><input type="text" class="form-control input-sm f-ket-coa" maxlength="150" value="' + esc(r.ket || '') + '"' + dis + '></td>' +
			'<td><select class="form-control input-sm f-posisi"' + dis + '>' +
				'<option value="D"' + (r.posisi === 'K' ? '' : ' selected') + '>Debet</option>' +
				'<option value="K"' + (r.posisi === 'K' ? ' selected' : '') + '>Kredit</option></select></td>' +
			'<td class="text-center">' + (CAN_SAVE ? '<button type="button" class="btn btn-danger btn-xs btn-del" title="Hapus baris"><i class="fa fa-trash"></i></button>' : '') + '</td>' +
			'</tr>');
		$('#list-detail').append(tr);
		setNama(tr);
		if ($.fn.select2) {
			tr.find('.f-no').select2();
		}
		recount();
	}

	function setNama(tr) {
		var no = tr.find('.f-no').val();
		tr.find('.f-nama-coa').val(no && COA.hasOwnProperty(no) ? COA[no] : '');
	}

	function recount() {
		var d = 0, k = 0;
		$('#list-detail .f-posisi').each(function () { if (this.value === 'K') { k++; } else { d++; } });
		$('#cnt-d').text('Debet: ' + d);
		$('#cnt-k').text('Kredit: ' + k);
	}

	$.each(ROWS, function (i, r) { addRow(r); });

	if ($.fn.select2) {
		$('#f-jenis').select2({
			width : '100%'
		});
	}

	$('#btn-add-row').on('click', function () { addRow({ id: 0, no: '', posisi: 'D', ket: '' }); });
	$('#list-detail').on('change', '.f-no', function () { setNama($(this).closest('tr')); });
	$('#list-detail').on('change', '.f-posisi', recount);
	$('#list-detail').on('click', '.btn-del', function () {
		if ($('#list-detail tr').length <= 1) {
			swal('Gagal', 'Detail minimal 1 baris.', 'error');
			return;
		}
		$(this).closest('tr').remove();
		recount();
	});

	if (!IS_EDIT) {
		$('#f-tipe').on('change', function () {
			var t = this.value;
			$('#kode-preview').text('');
			if (!t) { return; }
			$.getJSON(siteurl + 'accounting/master_jurnal/next_kode', { tipe: t }).done(function (res) {
				if (res.ok) { $('#kode-preview').text('perkiraan: ' + res.kode); }
			});
		});
	}

	$('#form-mj').on('submit', function (e) {
		e.preventDefault();
		if (!CAN_SAVE) { return; }
		var msg = null;
		if (!IS_EDIT && !$('#f-tipe').val()) { msg = 'Tipe jurnal belum dipilih.'; }
		else if (!$('#f-jenis').val()) { msg = 'Jenis transaksi belum dipilih.'; }
		else if (!$.trim($('#f-nama').val())) { msg = 'Nama jurnal wajib diisi.'; }
		else if (!$.trim($('#f-ket').val())) { msg = 'Keterangan wajib diisi.'; }
		var data = $(this).serializeArray();
		$('#list-detail tr').each(function (i) {
			var tr = $(this);
			if (!msg && !tr.find('.f-no').val()) { msg = 'Baris ' + (i + 1) + ': no. perkiraan belum dipilih.'; }
			data.push({ name: 'detail[' + i + '][id]', value: tr.find('.f-id').val() });
			data.push({ name: 'detail[' + i + '][no_perkiraan]', value: tr.find('.f-no').val() || '' });
			data.push({ name: 'detail[' + i + '][posisi]', value: tr.find('.f-posisi').val() });
			data.push({ name: 'detail[' + i + '][keterangan_coa]', value: $.trim(tr.find('.f-ket-coa').val()) });
		});
		if (msg) {
			swal('Gagal', msg, 'error');
			return;
		}
		var btn = $('#btn-save').prop('disabled', true);
		$.post(siteurl + 'accounting/master_jurnal/save', $.param(data), null, 'json').done(function (res) {
			if (res.ok) {
				swal({ title: 'Berhasil', text: 'Master jurnal ' + res.kode_master_jurnal + ' tersimpan.', type: 'success' }, function () {
					location.href = siteurl + 'accounting/master_jurnal';
				});
			} else {
				swal('Gagal', res.message, 'error');
			}
		}).fail(function (xhr) {
			swal('Gagal', (xhr.responseJSON && xhr.responseJSON.message) ? xhr.responseJSON.message : 'Terjadi kesalahan pada server.', 'error');
		}).always(function () { btn.prop('disabled', false); });
	});
});
</script>
