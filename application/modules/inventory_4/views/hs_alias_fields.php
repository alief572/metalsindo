<?php
/*
 * Field Alias Name + HS Code material (dipakai ROS).
 * Dimuat dari add_inventory, edit_inventory (layout 'row') dan sheet_form (layout 'stack').
 * Variabel: $hsf = [
 *   'alias_name' => nama field alias, 'hs_name' => nama field HS Code,
 *   'alias' => nilai alias sekarang, 'hs' => id HS Code sekarang,
 *   'list' => daftar HS Code aktif (Inventory_4_model::list_hscode), 'layout' => 'row' | 'stack'
 * ]
 */
$hsf     = isset($hsf) ? $hsf : array();
$layout  = isset($hsf['layout']) ? $hsf['layout'] : 'row';
$list_hs = isset($hsf['list']) ? $hsf['list'] : array();
$cur_hs  = isset($hsf['hs']) ? (string) $hsf['hs'] : '';
$cur_al  = isset($hsf['alias']) ? (string) $hsf['alias'] : '';

$alias_input = '<input type="text" class="form-control" id="f_nm_alias" name="' . html_escape($hsf['alias_name']) . '" maxlength="255" placeholder="Nama di Packing List supplier" value="' . html_escape($cur_al) . '">';
$alias_help  = 'Nama material versi supplier. ROS memakainya untuk mencocokkan baris Packing List.';

$hs_select = '<select class="form-control" id="f_hscode" name="' . html_escape($hsf['hs_name']) . '"><option value="">-- Pilih HS Code --</option>';
foreach ($list_hs as $h) {
	$label = $h->local_code . ' - ' . $h->description;
	$bm    = ($h->bm_persen === null) ? '' : rtrim(rtrim(number_format((float) $h->bm_persen, 2, '.', ''), '0'), '.');
	$hs_select .= '<option value="' . html_escape($h->id) . '" data-bm="' . html_escape($bm) . '"' . ($cur_hs === (string) $h->id ? ' selected' : '') . '>' . html_escape($label) . '</option>';
}
$hs_select .= '</select>';
$hs_help = '<span id="f_hs_bm"></span> BM % untuk ROS diambil dari baris BM pertama di <b>BM With SKA</b> HS Code ini (Master HS Code).';
?>
<?php if ($layout === 'stack') : ?>
	<div class="form-group">
		<label for="f_nm_alias">Alias Name</label>
		<?= $alias_input ?>
		<span class="help-block"><?= $alias_help ?></span>
	</div>
	<div class="form-group">
		<label for="f_hscode">HS Code</label>
		<?= $hs_select ?>
		<span class="help-block"><?= $hs_help ?></span>
	</div>
<?php else : ?>
	<div class="form-group row">
		<div class="col-md-4">
			<label for="f_nm_alias">Alias Name</label>
		</div>
		<div class="col-md-6">
			<?= $alias_input ?>
			<small class="text-muted"><?= $alias_help ?></small>
		</div>
	</div>
	<div class="form-group row">
		<div class="col-md-4">
			<label for="f_hscode">HS Code</label>
		</div>
		<div class="col-md-6">
			<?= $hs_select ?>
			<small class="text-muted"><?= $hs_help ?></small>
		</div>
	</div>
<?php endif; ?>
<script>
	$(function() {
		var $hs = $('#f_hscode');
		function infoBm() {
			var o = $hs.find('option:selected');
			if (!$hs.val()) {
				$('#f_hs_bm').html('<span class="text-orange">Belum dipilih: BM di ROS = 0%.</span>');
			} else if (o.data('bm') === '' || o.data('bm') === undefined) {
				$('#f_hs_bm').html('<span class="text-orange">HS Code ini belum punya baris BM With SKA: BM di ROS = 0%.</span>');
			} else {
				$('#f_hs_bm').html('<b>BM ' + o.data('bm') + '%</b>.');
			}
		}
		if ($.fn.chosen) {
			$hs.chosen({ width: '100%', search_contains: true, allow_single_deselect: true, no_results_text: 'HS Code tidak ditemukan' });
		}
		$hs.on('change', infoBm);
		infoBm();
	});
</script>
