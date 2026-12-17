<?php
/*
 * Term of Payment (TOP) untuk PO Sheet (keputusan 14 Des 2026: PO Roll dan Sheet wajib TOP).
 * Sama dengan TOP PO Roll (tabel tr_top_po, field group_top_N / tipe_top_N / progress_N / nilai_top_N / keterangan_top_N),
 * jadi disimpan oleh Purchase_order::SaveNew / SaveEdit yang sama. Group Retensi tidak dipakai.
 * Variabel: $list_top (baris tr_top_po saat Edit), $list_group_top (Pr_model::top_groups).
 * Fungsi global poTopValid(): dipanggil tombol Simpan; total Progress harus pas 100%.
 */
$list_top       = isset($list_top) ? (array) $list_top : array();
$list_group_top = isset($list_group_top) ? (array) $list_group_top : array();
$tipe_top_opt   = array('1' => 'CBD', '2' => '2 Minggu', '3' => '30 Hari', '4' => '45 Hari', '5' => '60 Hari');
$opsi_group = '';
foreach ($list_group_top as $g) {
	$opsi_group .= '<option value="' . html_escape($g->id) . '">' . html_escape(strtoupper($g->name)) . '</option>';
}
$opsi_tipe = '<option value="">- Tipe TOP -</option>';
foreach ($tipe_top_opt as $k => $v) {
	$opsi_tipe .= '<option value="' . $k . '">' . $v . '</option>';
}
?>
<div class="col-sm-12">
	<h4>Term of Payment (TOP)</h4>
	<input type="hidden" name="num_top" class="num_top" value="<?= count($list_top) ?>">
	<button type="button" class="btn btn-sm btn-primary add_top_sheet">
		<i class="fa fa-plus"></i> Add TOP
	</button>
	<table class="table table-bordered">
		<thead class="bg-blue">
			<tr>
				<th class="text-center">Group TOP</th>
				<th class="text-center">Tipe TOP</th>
				<th class="text-center">Progress (%)</th>
				<th class="text-center">Value</th>
				<th class="text-center">Keterangan</th>
				<th class="text-center">Action</th>
			</tr>
		</thead>
		<tbody class="list_tbody_top">
			<?php $no_top = 0;
			foreach ($list_top as $top) : $no_top++; ?>
				<tr class="top_<?= $no_top ?>">
					<td>
						<select class="form-control" name="group_top_<?= $no_top ?>">
							<?php foreach ($list_group_top as $g) : ?>
								<option value="<?= html_escape($g->id) ?>" <?= ($g->id == $top->group_top) ? 'selected' : '' ?>><?= html_escape(strtoupper($g->name)) ?></option>
							<?php endforeach; ?>
						</select>
					</td>
					<td>
						<select class="form-control" name="tipe_top_<?= $no_top ?>">
							<option value="">- Tipe TOP -</option>
							<?php foreach ($tipe_top_opt as $k => $v) : ?>
								<option value="<?= $k ?>" <?= ((string) $k === (string) $top->tipe_top) ? 'selected' : '' ?>><?= $v ?></option>
							<?php endforeach; ?>
						</select>
					</td>
					<td><input type="text" class="form-control text-right input_progress progress_<?= $no_top ?>" name="progress_<?= $no_top ?>" data-no="<?= $no_top ?>" value="<?= (float) $top->progress ?>"></td>
					<td><input type="text" class="form-control text-right nilai_top nilai_top_<?= $no_top ?>" name="nilai_top_<?= $no_top ?>" data-no="<?= $no_top ?>" value="<?= number_format((float) $top->nilai, 2) ?>"></td>
					<td><textarea name="keterangan_top_<?= $no_top ?>" class="form-control"><?= html_escape((string) $top->keterangan) ?></textarea></td>
					<td class="text-center"><button type="button" class="btn btn-sm btn-danger del_top" data-top_no="<?= $no_top ?>"><i class="fa fa-trash"></i></button></td>
				</tr>
			<?php endforeach; ?>
		</tbody>
	</table>
</div>
<script type="text/javascript">
	(function() {
		var num_top = <?= (int) $no_top ?>;
		var OPSI_GROUP = <?= json_encode($opsi_group) ?>;
		var OPSI_TIPE = <?= json_encode($opsi_tipe) ?>;

		function n(v) {
			var x = parseFloat(String(v == null ? '' : v).replace(/,/g, ''));
			return isNaN(x) ? 0 : x;
		}

		function fmt(v) {
			return v.toLocaleString('en-US', {
				maximumFractionDigits: 2
			});
		}

		$(document).on('click', '.add_top_sheet', function() {
			num_top++;
			// Baris pertama default Uang Muka, berikutnya Progress (sama dengan mockup).
			var row = '<tr class="top_' + num_top + '">' +
				'<td><select class="form-control" name="group_top_' + num_top + '">' + OPSI_GROUP + '</select></td>' +
				'<td><select class="form-control" name="tipe_top_' + num_top + '">' + OPSI_TIPE + '</select></td>' +
				'<td><input type="text" class="form-control text-right input_progress progress_' + num_top + '" name="progress_' + num_top + '" data-no="' + num_top + '"></td>' +
				'<td><input type="text" class="form-control text-right nilai_top nilai_top_' + num_top + '" name="nilai_top_' + num_top + '" data-no="' + num_top + '"></td>' +
				'<td><textarea name="keterangan_top_' + num_top + '" class="form-control"></textarea></td>' +
				'<td class="text-center"><button type="button" class="btn btn-sm btn-danger del_top" data-top_no="' + num_top + '"><i class="fa fa-trash"></i></button></td></tr>';
			$('.list_tbody_top').append(row);
			if ($('.list_tbody_top tr').length > 1) {
				$('.top_' + num_top + ' select[name^="group_top_"] option').eq(1).prop('selected', true);
			}
			$('.num_top').val(num_top);
		});

		$(document).on('change', '.input_progress', function() {
			var no = $(this).data('no');
			$('.nilai_top_' + no).val(fmt(n($('#subtotal').val()) * n($(this).val()) / 100));
		});

		$(document).on('change', '.nilai_top', function() {
			var no = $(this).data('no'),
				sub = n($('#subtotal').val()),
				nilai = n($(this).val());
			$(this).val(fmt(nilai));
			$('.progress_' + no).val(fmt(sub > 0 ? Math.round(nilai / sub * 10000) / 100 : 0));
		});

		$(document).on('click', '.del_top', function() {
			$('.top_' + $(this).data('top_no')).remove();
		});

		// Validasi sebelum simpan (sama dengan PO Roll).
		window.poTopValid = function() {
			var total = 0,
				ok = true;
			$('.input_progress').each(function() {
				var p = n($(this).val());
				if ($.trim($(this).val()) === '' || p <= 0) ok = false;
				else total += p;
			});
			total = Math.round(total * 100) / 100;
			var pesan = !ok ? 'Input TOP harus berupa angka yang valid dan tidak boleh minus/kosong' :
				total === 0 ? 'Total TOP tidak boleh 0 atau kosong' :
				total > 100 ? 'Total TOP tidak boleh lebih dari 100%' :
				total < 100 ? 'Total TOP harus pas 100%' : '';
			if (pesan) {
				swal('Warning', pesan, 'error');
				return false;
			}
			return true;
		};
	})();
</script>
