<?php
/*
 * Satu PO boleh beberapa PR (keputusan 15 Des 2026), dipakai Add, Add_sheet, Edit, Edit_sheet.
 * - Select #no_pr menjadi pemilih: setiap PR yang dipilih menambah barisnya ke tabel (bukan mengganti).
 * - PR terpilih tampil sebagai label dengan tombol lepas (baris PR itu ikut dihapus).
 * - Header tr_purchase_order.no_pr diisi PR pertama (kompatibel dengan data lama); daftar PR lengkap dibaca dari baris detail.
 * - PO Sheet: Qty Sheet dan Total Weight saling menghitung (berat per lembar master); nilai PO tetap dari Kg.
 * Variabel: $po_bentuk ('B2000002' untuk Sheet, '' untuk Roll), $pr_terpilih (['list' => [...], 'map' => [...]]).
 */
$po_bentuk   = isset($po_bentuk) ? $po_bentuk : '';
$pr_terpilih = isset($pr_terpilih) && is_array($pr_terpilih) ? $pr_terpilih : array('list' => array(), 'map' => array());
?>
<script type="text/javascript">
	$(function() {
		var BENTUK = <?= json_encode($po_bentuk) ?>;
		var MAP = <?= json_encode((object) $pr_terpilih['map']) ?>;
		var prs = <?= json_encode(array_values($pr_terpilih['list'])) ?>;

		var $pick = $('#no_pr');
		$pick.attr('name', 'pr_pick').removeAttr('required');
		var $hid = $('<input type="hidden" name="no_pr">').insertAfter($pick);
		var $chips = $('<div id="po-pr-chips" style="margin-top:6px"></div>');
		$pick.parent().append($chips);
		$pick.parent().append('<small class="text-muted">Bisa lebih dari satu PR dari supplier yang sama.</small>');

		// Baris yang sudah ada (Edit): tandai PR asalnya.
		$('#data_request tr').each(function() {
			var id = $(this).find('[id^="dt_idpr_"]').val();
			if (id && MAP[id]) $(this).attr('data-pr', MAP[id]);
		});

		function esc(t) {
			return $('<span>').text(t == null ? '' : t).html();
		}

		function draw() {
			$hid.val(prs.length ? prs[0].no_pr : '');
			$chips.html($.map(prs, function(p) {
				return '<span style="display:inline-block;margin:0 6px 4px 0;white-space:nowrap" class="label label-primary">' + esc(p.no_surat) +
					' <a href="javascript:void(0)" data-delpr="' + esc(p.no_pr) + '" title="Lepas PR ini" style="color:#fff;margin-left:4px">&times;</a></span>';
			}).join(''));
			$pick.val('0').trigger('chosen:updated');
		}

		function maxKey() {
			var m = 0;
			$('#data_request [name^="dt["]').each(function() {
				var k = parseInt(this.name.slice(3), 10);
				if (k > m) m = k;
			});
			return m;
		}

		function hitungUlang() {
			if (typeof SumDel === 'function') SumDel();
		}

		// Ganti perilaku lama (mengganti seluruh tabel) dengan menambah baris PR terpilih.
		$(document).off('change', '#no_pr').on('change', '#no_pr', function() {
			var no = $(this).val();
			if (!no || no === '0') return;
			if ($.grep(prs, function(p) { return p.no_pr === no; }).length) {
				$pick.val('0').trigger('chosen:updated');
				return;
			}
			var surat = $.trim($(this).find('option:selected').text());
			$.ajax({
				type: 'POST',
				url: siteurl + 'purchase_order/AddMaterial_Direct',
				data: {
					loi: $('#loi').val(),
					no_pr: no,
					id_bentuk: BENTUK,
					id_suplier: $('#id_suplier').val(),
					start: maxKey()
				},
				dataType: 'json',
				success: function(data) {
					if (!data.list_mat) {
						swal('Peringatan', 'PR ' + surat + ' tidak punya material untuk supplier dan bentuk PO ini.', 'warning');
						$pick.val('0').trigger('chosen:updated');
						return;
					}
					var $b = $('#data_request');
					// buang baris "Tidak ada daftar material"
					$b.find('tr').filter(function() {
						return !$(this).find('[name^="dt["]').length;
					}).remove();
					var $rows = $(data.list_mat);
					$b.append($rows);
					$rows.find('.autoNumeric3').autoNumeric('init', {
						vMin: 0,
						mDec: 3
					});
					$rows.find('.autoNumeric').autoNumeric();
					prs.push({
						no_pr: no,
						no_surat: surat
					});
					draw();
				}
			});
		});

		$chips.on('click', '[data-delpr]', function() {
			var no = String($(this).data('delpr'));
			$('#data_request tr[data-pr="' + no + '"]').remove();
			prs = $.grep(prs, function(p) {
				return p.no_pr !== no;
			});
			draw();
			hitungUlang();
		});

		// Ganti supplier: PR dan baris dari supplier lama dilepas.
		$(document).on('change', '#id_suplier', function() {
			if (!prs.length) return;
			prs = [];
			$('#data_request tr').filter(function() {
				return $(this).find('[name^="dt["]').length > 0;
			}).remove();
			draw();
			hitungUlang();
		});

		// ---- PO Sheet: Qty Sheet <-> Total Weight (berat per lembar dari master) ----
		function angka(v) {
			var n = parseFloat(String(v == null ? '' : v).replace(/,/g, ''));
			return isNaN(n) ? 0 : n;
		}

		function setAngka($el, v) {
			if ($el.data('autoNumeric')) $el.autoNumeric('set', v);
			else $el.val(v);
		}
		$(document).on('keyup change', '.po-qs', function() {
			var k = $(this).data('key'),
				ws = parseFloat($(this).data('ws')) || 0;
			if (!(ws > 0)) return;
			setAngka($('#dt_totalweight_' + k), Math.round(angka($(this).val()) * ws * 100) / 100);
			if (typeof HitAmmount === 'function') HitAmmount(k);
		});
		$(document).on('keyup', '[id^="dt_totalweight_"]', function() {
			var k = this.id.replace('dt_totalweight_', '');
			var $q = $('#dt_qtysheet_' + k);
			if (!$q.length) return;
			var ws = parseFloat($q.data('ws')) || 0;
			if (ws > 0) setAngka($q, Math.round(angka($(this).val()) / ws));
		});

		draw();
	});
</script>
