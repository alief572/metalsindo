<?php
$e = function ($v) {
	return html_escape((string) $v);
};
?>
<?php if (empty($detail)) : ?>
	<div class="alert alert-warning" style="margin: 0;">Jurnal untuk payment <b><?= $e($id_payment) ?></b> tidak ditemukan.</div>
<?php else : ?>
	<table class="table table-condensed" style="margin-bottom: 10px;">
		<tr>
			<td width="18%">No Payment</td>
			<td width="2%">:</td>
			<td width="30%"><b><?= $e($id_payment) ?></b></td>
			<td width="18%">No Jurnal</td>
			<td width="2%">:</td>
			<td width="30%"><b><?= $e($nomor) ?></b></td>
		</tr>
		<tr>
			<td>Tanggal</td>
			<td>:</td>
			<td><?= $tanggal ? date('d F Y', strtotime($tanggal)) : '-' ?></td>
			<td>Bayar Kepada</td>
			<td>:</td>
			<td><?= !empty($header) ? $e($header->bayar_kepada) : '-' ?></td>
		</tr>
		<?php if (!empty($header) && $header->note !== '') : ?>
			<tr>
				<td>Keterangan</td>
				<td>:</td>
				<td colspan="4"><?= $e($header->note) ?></td>
			</tr>
		<?php endif; ?>
	</table>

	<table class="table table-bordered table-striped table-condensed">
		<thead>
			<tr class="bg-blue">
				<th class="text-center">No Jurnal</th>
				<th class="text-center">No COA</th>
				<th class="text-center">Nama COA</th>
				<th class="text-center">Keterangan</th>
				<th class="text-center">Valas Debet</th>
				<th class="text-center">Valas Kredit</th>
				<th class="text-center">Kurs</th>
				<th class="text-center">Debet</th>
				<th class="text-center">Kredit</th>
			</tr>
		</thead>
		<tbody>
			<?php
			$ttl_debet = 0;
			$ttl_kredit = 0;
			$ttl_valas_debet = 0;
			$ttl_valas_kredit = 0;
			foreach ($detail as $row) {
				$ttl_debet += $row->debet;
				$ttl_kredit += $row->kredit;
				$ttl_valas_debet += $row->nilai_valas_debet;
				$ttl_valas_kredit += $row->nilai_valas_kredit;
				$ada_valas = ($row->nilai_valas_debet != 0 || $row->nilai_valas_kredit != 0);
				echo '<tr>';
				echo '<td class="text-center">' . $e($row->nomor) . '</td>';
				echo '<td class="text-center">' . $e($row->no_perkiraan) . '</td>';
				echo '<td>' . $e($row->nm_perkiraan) . '</td>';
				echo '<td>' . $e($row->keterangan) . '</td>';
				echo '<td class="text-right">' . number_format($row->nilai_valas_debet, 2) . '</td>';
				echo '<td class="text-right">' . number_format($row->nilai_valas_kredit, 2) . '</td>';
				echo '<td class="text-right">' . ($ada_valas ? number_format($row->kurs_transaksi, 2) : '-') . '</td>';
				echo '<td class="text-right">' . number_format($row->debet, 2) . '</td>';
				echo '<td class="text-right">' . number_format($row->kredit, 2) . '</td>';
				echo '</tr>';
			}
			$balance = round($ttl_debet - $ttl_kredit, 2);
			?>
		</tbody>
		<tfoot>
			<tr>
				<th colspan="4" class="text-right">Total</th>
				<th class="text-right"><?= number_format($ttl_valas_debet, 2) ?></th>
				<th class="text-right"><?= number_format($ttl_valas_kredit, 2) ?></th>
				<th></th>
				<th class="text-right"><?= number_format($ttl_debet, 2) ?></th>
				<th class="text-right"><?= number_format($ttl_kredit, 2) ?></th>
			</tr>
			<?php if ($balance != 0) : ?>
				<tr>
					<th colspan="7" class="text-right text-danger">Selisih (Debet - Kredit)</th>
					<th colspan="2" class="text-right text-danger"><?= number_format($balance, 2) ?></th>
				</tr>
			<?php endif; ?>
		</tfoot>
	</table>
	<?php if ($sumber == 'jurnaltras') : ?>
		<small class="text-muted">Sumber: jurnaltras (data pembayaran lama)</small>
	<?php endif; ?>
<?php endif; ?>
