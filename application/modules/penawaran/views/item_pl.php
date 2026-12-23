<?php
/* Form item Penawaran dari Pricelist dirilis (A6, 15 Des 2026) - mockup penawaran.html / pen.js.
   Dipakai untuk Add, Edit, Add Revisi, Edit Revisi. Pilih Bentuk dahulu, lalu Material. */
$it = $cfg['item'];
$hd = $cfg['head'];
$v = function ($k, $d = '') use ($it) { return $it && isset($it->$k) && $it->$k !== null ? htmlspecialchars((string) $it->$k) : $d; };
$no_pen = $hd ? $hd->no_penawaran : ($it ? $it->no_penawaran : '');
$mu = $hd && isset($hd->mata_uang) ? $hd->mata_uang : '';
?>
<div class="box box-primary">
	<div class="box-body">
		<form id="data-form" method="post">
			<div class="col-sm-12" align="center"><label>PENAWARAN</label></div>
			<input type="hidden" name="no_penawaran" value="<?= htmlspecialchars($no_pen) ?>">
			<input type="hidden" name="mata_uang" value="<?= htmlspecialchars($mu) ?>">
			<?php if ($it) : ?><input type="hidden" name="id_child_penawaran" value="<?= $it->id_child_penawaran ?>"><?php endif; ?>
			<input type="hidden" name="id_category3" id="id_category3">
			<input type="hidden" name="bentuk_material" id="bentuk_material">
			<input type="hidden" name="inven1" id="inven1">
			<input type="hidden" name="dasar_harga" value="Pricelist Dirilis">
			<input type="hidden" name="komisi" value="0">
			<input type="hidden" name="profit" value="0">
			<input type="hidden" name="bottom" id="bottom_h" value="0">
			<input type="hidden" name="harga_penawaran" id="harga_penawaran" value="0">
			<input type="hidden" name="price_sheet" id="price_sheet" value="0">
			<div class="row">
				<div class="col-sm-6 form-group"><label>1. Bentuk</label>
					<select id="id_bentuk" name="id_bentuk" class="form-control" required>
						<option value="">-- Pilih Bentuk --</option>
						<?php foreach ($cfg['bentuk'] as $b) : ?><option value="<?= $b->id_bentuk ?>" data-nm="<?= htmlspecialchars($b->nm_bentuk) ?>"><?= htmlspecialchars($b->nm_bentuk) ?></option><?php endforeach; ?>
					</select></div>
				<div class="col-sm-6 form-group"><label>2. Material</label>
					<select id="material" class="form-control" required disabled><option value="">-- Pilih bentuk dahulu --</option></select></div>
			</div>
			<div class="row">
				<div class="col-sm-6 form-group"><label>Thickness</label><input type="text" id="thickness" name="thickness" class="form-control" readonly></div>
				<div class="col-sm-6 form-group"><label>Density</label><input type="text" id="density" name="density" class="form-control" readonly></div>
				<div class="col-sm-6 form-group"><label>Forecast/Month (Kg) <small>(opsional)</small></label><input type="number" step="any" min="0" name="forecast" class="form-control" value="<?= $v('forecast') ?>"></div>
				<div class="col-sm-6 form-group g-width"><label>Width</label><input type="text" id="width" name="width" class="form-control" value="<?= $v('width') ?>"></div>
				<div class="col-sm-6 form-group g-sheet"><label>Length</label><input type="text" id="length" name="length" class="form-control" readonly></div>
				<div class="col-sm-6 form-group"><label>Part Number</label><input type="text" name="lotno" class="form-control" value="<?= $v('lotno') ?>"></div>
				<div class="col-sm-6 form-group g-sheet"><label>Berat / Sheet (Kg)</label><input type="text" id="wsheet" class="form-control" readonly></div>
				<div class="col-sm-6 form-group g-roll"><label>Jumlah Order (Kg)</label><input type="number" step="any" min="0" id="qty_kg" name="qty_kg" class="form-control" value="<?= $v('qty_kg') ?>"></div>
				<div class="col-sm-6 form-group g-sheet"><label>Qty (Sheet)</label><input type="number" step="any" min="0" id="qty_sheet" name="qty_sheet" class="form-control" value="<?= $v('qty_sheet', '0') ?>"></div>
				<div class="col-sm-6 form-group"><label>Kurs Digunakan <small>(tampilan harga USD)</small></label>
					<select id="kurs_terpakai" name="kurs_terpakai" class="form-control" required>
						<?php $kt = $it ? $it->kurs_terpakai : 'spot'; foreach (['spot' => 'Kurs Terbaru', '10' => 'Kurs 10 Hari', '30' => 'Kurs 30 Hari'] as $k => $l) : ?><option value="<?= $k ?>"<?= (string) $kt === (string) $k ? ' selected' : '' ?>><?= $l ?></option><?php endforeach; ?>
					</select></div>
			</div>
			<div class="col-sm-12" align="center"><label>HARGA PENAWARAN (dari Pricelist Product Costing)</label></div>
			<div id="plinfo" class="col-sm-12"></div>
			<input type="hidden" name="id_pl_line" id="id_pl_line">
			<div class="row">
				<div class="col-sm-6 form-group"><label>Pricelist (Rp/Kg)</label><input type="text" id="bottom" class="form-control" readonly><small class="text-muted">Dari hasil Update Costing</small></div>
				<div class="col-sm-6 form-group"><label>Pricelist Roundup (Rp/Kg)</label><input type="text" id="roundup" class="form-control" readonly><small class="text-muted">Dibulatkan ke atas, kelipatan Rp100</small></div>
				<div class="col-sm-6 form-group"><label>Price Quotation (Rp/Kg)</label><input type="text" inputmode="decimal" autocomplete="off" id="harga_penawaran_cust" name="harga_penawaran_cust" class="form-control" required>
					<small class="text-muted">Default Pricelist Roundup, dapat diedit. Harga USD: <b id="usd">-</b></small><div id="qwarn"></div></div>
				<div class="col-sm-6 form-group g-sheet"><label>Harga / Sheet (Rp)</label><input type="text" id="ps" class="form-control" readonly></div>
				<div class="col-sm-6 form-group"><label>Nilai Item (Rp)</label><input type="text" id="nilai" class="form-control" readonly><small class="text-muted" id="nhint"></small></div>
				<div class="col-sm-12 form-group"><label>Keterangan</label><input type="text" name="keterangan" class="form-control" value="<?= $v('keterangan') ?>"></div>
			</div>
			<hr><center><button type="submit" class="btn btn-success btn-sm" id="simpan-com"><i class="fa fa-save"></i>&nbsp;Simpan</button></center>
		</form>
	</div>
</div>
<script type="text/javascript">
	var base_url = '<?= base_url() ?>';
	var active_controller = '<?= $this->uri->segment(1) ?>';
	$(function () {
		var info = null, dirty = false;
		if ($.fn.select2) { $('#id_bentuk, #material').select2({ width: '100%', dropdownParent: $('#data-form').closest('.modal').length ? $('#data-form').closest('.modal') : $(document.body) }); } // kotak pencarian Bentuk dan Material
		var EDIT = <?= $it ? json_encode(['bentuk' => $it->id_bentuk, 'mat' => $it->id_category3, 'pq' => (float) $it->harga_penawaran_cust, 'dirty' => !empty($it->id_pl_line)]) : 'null' ?>;
		function fmt(n, d) { return Number(n).toLocaleString('en-US', { minimumFractionDigits: d || 0, maximumFractionDigits: d || 0 }); }
		function num(s) { s = parseFloat(String(s).replace(/,/g, '')); return isNaN(s) ? 0 : s; }
		function showGroups() {
			var nm = ($('#id_bentuk option:selected').data('nm') || '').toString().toUpperCase();
			var roll = nm === 'ROLL', sheet = nm === 'SHEET';
			$('.g-roll').toggle(roll); $('.g-sheet').toggle(sheet); $('.g-width').toggle(roll || sheet);
			$('#width').prop('readonly', sheet);
		}
		function loadMaterials(keep) {
			var b = $('#id_bentuk').val(); showGroups(); $('#bentuk_material').val($('#id_bentuk option:selected').data('nm') || '');
			if (!b) { $('#material').prop('disabled', true).html('<option value="">-- Pilih bentuk dahulu --</option>').trigger('change.select2'); return; }
			$.getJSON(siteurl + 'penawaran/materials_by_bentuk', { id_bentuk: b }, function (r) {
				var h = '<option value="">-- Pilih Material --</option>';
				$.each(r, function (i, x) { h += '<option value="' + x.id + '"' + (x.id === keep ? ' selected' : '') + '>' + $('<div>').text(x.id + ' | ' + x.nama + ' | ' + (x.maker || '-')).html() + (x.pl ? '  \u2713 pricelist' : '') + '</option>'; });
				$('#material').prop('disabled', false).html(h).trigger('change.select2');
				if (keep) { loadInfo(keep, true); }
			});
		}
		function loadInfo(id, keepPq) {
			$('#id_category3').val(id); info = null;
			if (!id) { calc(); return; }
			$.getJSON(siteurl + 'penawaran/item_info', { id_category3: id }, function (r) {
				info = r; $('#inven1').val(r.inven1); $('#thickness').val(r.thickness); $('#density').val(r.density);
				var sheet = ($('#id_bentuk option:selected').data('nm') || '').toString().toUpperCase() === 'SHEET';
				if (sheet || !keepPq) { $('#width').val(r.width); }
				$('#length').val(sheet ? r.length : ''); $('#wsheet').val(r.berat ? fmt(r.berat, 3) : '-');
				if (r.pl && !(keepPq && dirty)) { $('#harga_penawaran_cust').val(fmt(r.pl.roundup, 0)); dirty = false; }
				if (keepPq && EDIT && EDIT.pq && r.pl) { $('#harga_penawaran_cust').val(fmt(EDIT.pq, 0)); dirty = true; }
				calc();
			});
		}
		function calc() {
			var q = num($('#harga_penawaran_cust').val());
			if (!info || !info.pl) {
				$('#plinfo').html($('#id_category3').val() ? '<div class="alert alert-warning">Material ini belum memiliki Pricelist hasil Update Costing (costing harus berstatus LENGKAP). Jalankan Update Costing di menu Product Costing terlebih dahulu.</div>' : '');
				$('#bottom,#roundup,#ps,#nilai').val(''); $('#usd').text('-'); $('#qwarn').html(''); $('#id_pl_line').val(''); return;
			}
			var p = info.pl;
			$('#plinfo').html('<div class="alert alert-success">Pricelist dari Product Costing yang diperbarui <b>' + p.tgl.split('-').reverse().join('-') + '</b>, berlaku untuk semua customer.</div>');
			$('#id_pl_line').val(p.id_line); $('#bottom_h').val(p.bottom); $('#harga_penawaran').val(p.roundup);
			$('#bottom').val(fmt(p.bottom, 2)); $('#roundup').val(fmt(p.roundup, 0));
			var k = info.kurs[$('#kurs_terpakai').val()] || 0; $('#usd').text(k ? fmt(q / k, 2) + ' (kurs ' + fmt(k, 0) + ')' : '-');
			$('#qwarn').html(q && q < p.bottom ? '<div class="alert alert-warning" style="margin-top:6px">Price Quotation di bawah Pricelist (Rp ' + fmt(p.bottom, 0) + '): item ditandai dan ikut Approval Direktur.</div>' : '');
			var nm = ($('#id_bentuk option:selected').data('nm') || '').toString().toUpperCase(), ws = parseFloat(info.berat) || 0, nilai = null, hint = '';
			$('#price_sheet').val(nm === 'SHEET' && ws ? q * ws : 0); $('#ps').val(nm === 'SHEET' && ws ? fmt(q * ws, 2) : '-');
			if (nm === 'ROLL' && num($('#qty_kg').val())) { nilai = q * num($('#qty_kg').val()); hint = 'Price Quotation Rp/Kg x Jumlah order Kg'; }
			if (nm === 'SHEET' && ws && num($('#qty_sheet').val())) { nilai = q * ws * num($('#qty_sheet').val()); hint = 'Price Quotation Rp/Kg x Berat/Sheet x Jumlah order sheet'; }
			$('#nilai').val(nilai === null ? '-' : fmt(nilai, 2)); $('#nhint').text(hint);
		}
		$('#id_bentuk').on('change', function () { $('#id_category3').val(''); info = null; $('#thickness,#density,#width,#length,#harga_penawaran_cust').val(''); loadMaterials(''); calc(); });
		$('#material').on('change', function () { dirty = false; loadInfo($(this).val(), false); });
		$('#harga_penawaran_cust').on('input', function () {
			dirty = true;
			var el = this, pos = el.selectionStart, old = el.value, raw = old.replace(/,/g, '');
			if (raw === '' || raw === '-') { calc(); return; }
			var parts = raw.split('.'), int = parts[0].replace(/\B(?=(\d{3})+(?!\d))/g, ','), formatted = parts.length > 1 ? int + '.' + parts[1] : int;
			var added = formatted.length - old.length;
			el.value = formatted;
			try { el.setSelectionRange(pos + added, pos + added); } catch(e) {}
			calc();
		});
		$('#qty_kg,#qty_sheet,#kurs_terpakai').on('input change', calc);
		if (EDIT) { $('#id_bentuk').val(EDIT.bentuk).trigger('change.select2'); dirty = EDIT.dirty; loadMaterials(EDIT.mat); } else { showGroups(); }
		$('#data-form').on('submit', function (e) {
			e.preventDefault();
			if (!$('#id_category3').val()) { swal('Pilih material', '', 'warning'); return; }
			if (!info || !info.pl) { swal('Pricelist belum tersedia', 'Material ini belum punya Pricelist hasil Update Costing, item tidak dapat disimpan.', 'error'); return; }
			swal({ title: 'Are you sure?', text: 'Data penawaran akan disimpan.', type: 'warning', showCancelButton: true, confirmButtonClass: 'btn-danger', confirmButtonText: 'Yes, Process it!', cancelButtonText: 'No, cancel process!', closeOnConfirm: true, closeOnCancel: true }, function (ok) {
				if (!ok) { return; }
				var fd = new FormData($('#data-form')[0]); fd.set('harga_penawaran_cust', num($('#harga_penawaran_cust').val()));
				$.ajax({ url: siteurl + 'penawaran/<?= $cfg['save'] ?>', type: 'POST', data: fd, cache: false, dataType: 'json', processData: false, contentType: false,
					success: function (data) {
						if (data.status == 1) { window.location.href = base_url + active_controller + (<?= $cfg['redirect'] ?>); }
						else { swal({ title: 'Save Failed!', text: data.pesan, type: 'warning', timer: 7000, showConfirmButton: false }); }
					}, error: function () { swal({ title: 'Error Message !', text: 'An Error Occured During Process. Please try again..', type: 'warning', timer: 7000, showConfirmButton: false }); } });
			});
		});
	});
</script>
