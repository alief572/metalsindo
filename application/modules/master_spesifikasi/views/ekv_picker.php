<?php
/*
 * Pilihan Spesifikasi Ekuivalen (dipakai add_spesifikasi dan edit_spesifikasi).
 * Dua arah: pilihan di sini ikut tampil di spesifikasi pasangannya. Tidak berantai.
 * Variabel: $results['pilihan'] (semua spesifikasi lain), $results['ekv'] (yang sudah dipilih), $results['ekv_ready'].
 */
$dipilih = array();
foreach ((array) $results['ekv'] as $e) {
	$dipilih[$e->id_spesifikasi] = 1;
}
?>
<div class="form-group">
	<label>Spesifikasi Ekuivalen</label>
	<?php if (empty($results['ekv_ready'])) : ?>
		<div class="alert alert-warning" style="margin-bottom:0">Tabel ekuivalen belum dibuat. Jalankan migrasi <code>master_spesifikasi/migrations/001_spesifikasi_ekuivalen.sql</code> dulu.</div>
	<?php else : ?>
		<span class="help-block" style="margin-top:0">Pilih spesifikasi yang dianggap setara (boleh lebih dari satu). Daftar mengikuti Type Alloy yang dipilih. Berlaku dua arah.</span>
		<div id="ekv-sel" style="margin-bottom:6px"></div>
		<input type="text" id="ekv-q" class="form-control input-sm" placeholder="Cari spesifikasi atau type alloy...">
		<div id="ekv-list" style="max-height:180px;overflow:auto;border:1px solid #eee;padding:4px 8px">
			<?php foreach ((array) $results['pilihan'] as $p) :
				$on = isset($dipilih[$p->id_spesifikasi]);
				// Spesifikasi non aktif hanya tampil bila sudah dipilih sebelumnya.
				if ($p->aktif !== 'aktif' && !$on) {
					continue;
				}
				$label = $p->nama . ' (' . ($p->nama_alloy ?: '-') . ')'; ?>
				<label class="ekv-item" style="display:block;font-weight:normal;margin:2px 0" data-cari="<?= html_escape(strtolower($label)) ?>" data-alloy="<?= html_escape($p->id_category2) ?>">
					<input type="checkbox" name="ekv[]" value="<?= html_escape($p->id_spesifikasi) ?>" data-label="<?= html_escape($label) ?>" <?= $on ? 'checked' : '' ?>>
					<?= html_escape($label) ?>
				</label>
			<?php endforeach; ?>
		</div>
		<script>
			(function() {
				function tulis() {
					var t = $('#ekv-list input:checked').map(function() {
						return '<b>' + $('<span>').text($(this).data('label')).html() + '</b>';
					}).get();
					$('#ekv-sel').html('Dipilih: ' + (t.length ? t.join(', ') : '<em>belum ada</em>'));
				}
				// Tampilkan hanya spesifikasi dari Type Alloy terpilih. Yang sudah dicentang tetap tampil.
				function saring() {
					var q = $.trim($('#ekv-q').val()).toLowerCase();
					var alloy = $('select[name=id_category2]').val();
					$('#ekv-list .ekv-item').each(function() {
						var ok = !alloy || String($(this).data('alloy')) === alloy || $(this).find('input').prop('checked');
						$(this).toggle(ok && (!q || String($(this).data('cari')).indexOf(q) > -1));
					});
				}
				$('#ekv-q').on('input', saring);
				$('select[name=id_category2]').on('change', saring);
				$('#ekv-list').on('change', 'input', function() {
					tulis();
					saring();
				});
				tulis();
				saring();
			})();
		</script>
	<?php endif; ?>
</div>
