<?php defined('BASEPATH') || exit('No direct script access allowed'); ?>
<!DOCTYPE html>
<html lang="id">
<head>
	<meta charset="utf-8">
	<title>Print Penerimaan - <?= htmlspecialchars($kodebayar) ?></title>
	<style>
		* { box-sizing: border-box; }
		body {
			font-family: Arial, Helvetica, sans-serif;
			font-size: 11px;
			color: #111;
			margin: 16px;
		}
		.no-print {
			margin-bottom: 12px;
			text-align: right;
		}
		.btn-print {
			background: #00a65a;
			color: #fff;
			border: none;
			padding: 7px 14px;
			font-size: 12px;
			cursor: pointer;
			border-radius: 3px;
		}
		.btn-close {
			background: #dd4b39;
			color: #fff;
			border: none;
			padding: 7px 14px;
			font-size: 12px;
			cursor: pointer;
			border-radius: 3px;
		}
		h2 {
			margin: 0 0 4px 0;
			font-size: 16px;
			text-align: center;
			letter-spacing: 0.5px;
		}
		.sub-title {
			text-align: center;
			font-size: 12px;
			margin-bottom: 14px;
			color: #444;
		}
		.section-title {
			font-size: 12px;
			font-weight: bold;
			margin: 14px 0 6px 0;
			border-bottom: 1px solid #333;
			padding-bottom: 3px;
		}
		table {
			width: 100%;
			border-collapse: collapse;
			margin-bottom: 10px;
		}
		.info-table td {
			padding: 3px 6px;
			vertical-align: top;
		}
		.grid-table th,
		.grid-table td {
			border: 1px solid #333;
			padding: 5px 6px;
		}
		.grid-table th {
			background: #f0f0f0;
			text-align: center;
		}
		.text-right { text-align: right; }
		.text-center { text-align: center; }
		.total-row th,
		.total-row td {
			font-weight: bold;
			background: #fafafa;
		}
		@media print {
			.no-print { display: none; }
			body { margin: 8mm; }
		}
	</style>
</head>
<body>
	<div class="no-print">
		<button type="button" class="btn-print" onclick="window.print()">Print</button>
		<button type="button" class="btn-close" onclick="window.close()">Tutup</button>
	</div>

	<h2>BUKTI PENERIMAAN INVOICE (BUM)</h2>
	<div class="sub-title">No. Penerimaan: <strong><?= htmlspecialchars($kodebayar) ?></strong></div>

	<?php if (!empty($data_header)) : ?>
		<?php
		$nama_bank = isset($datbank[$data_header->kd_bank]) ? $datbank[$data_header->kd_bank] : $data_header->kd_bank;
		?>
		<table class="info-table">
			<tr>
				<td width="18%"><strong>Tgl Bayar</strong></td>
				<td width="2%">:</td>
				<td width="30%"><?= !empty($data_header->tgl_pembayaran) ? date('d-m-Y', strtotime($data_header->tgl_pembayaran)) : '-' ?></td>
				<td width="18%"><strong>Customer</strong></td>
				<td width="2%">:</td>
				<td width="30%"><?= htmlspecialchars($data_header->nm_customer) ?></td>
			</tr>
			<tr>
				<td><strong>Bank</strong></td>
				<td>:</td>
				<td><?= htmlspecialchars($nama_bank) ?></td>
				<td><strong>Penerimaan Bank</strong></td>
				<td>:</td>
				<td><?= number_format((float) $data_header->jumlah_bank) ?></td>
			</tr>
			<tr>
				<td><strong>Total Bayar Invoice</strong></td>
				<td>:</td>
				<td><?= number_format((float) $data_header->jumlah_piutang) ?></td>
				<td><strong>Biaya Administrasi</strong></td>
				<td>:</td>
				<td><?= number_format((float) $data_header->biaya_admin) ?></td>
			</tr>
			<tr>
				<td><strong>PPH</strong></td>
				<td>:</td>
				<td><?= number_format((float) $data_header->biaya_pph) ?></td>
				<td><strong>Lebih Bayar</strong></td>
				<td>:</td>
				<td><?= number_format((float) $data_header->tambah_lebih_bayar) ?></td>
			</tr>
			<tr>
				<td><strong>Keterangan</strong></td>
				<td>:</td>
				<td colspan="4"><?= htmlspecialchars($data_header->keterangan) ?></td>
			</tr>
		</table>
	<?php endif; ?>

	<div class="section-title">Detail Pembayaran Invoice</div>
	<table class="grid-table">
		<thead>
			<tr>
				<th width="5%">No</th>
				<th width="12%">Tipe</th>
				<th width="25%">No Invoice / CN</th>
				<th width="28%">Nama Customer</th>
				<th width="15%">Total Invoice</th>
				<th width="15%">Total Bayar</th>
			</tr>
		</thead>
		<tbody>
			<?php
			$no = 0;
			$sum_bayar = 0;
			foreach ($data_detail as $det) :
				$no++;
				$sum_bayar += (float) $det->total_bayar_idr;
			?>
				<tr>
					<td class="text-center"><?= $no ?></td>
					<td class="text-center"><?= htmlspecialchars($det->tipe_label) ?></td>
					<td><?= htmlspecialchars($det->display_no) ?></td>
					<td><?= htmlspecialchars($det->nm_customer) ?></td>
					<td class="text-right"><?= number_format((float) $det->total_invoice_idr) ?></td>
					<td class="text-right"><?= number_format((float) $det->total_bayar_idr) ?></td>
				</tr>
			<?php endforeach; ?>
			<tr class="total-row">
				<td colspan="5" class="text-right">Total</td>
				<td class="text-right"><?= number_format($sum_bayar) ?></td>
			</tr>
		</tbody>
	</table>

	<div class="section-title">Informasi Jurnal</div>
	<?php if (!empty($jurnal['details'])) : ?>
		<?php if (!empty($jurnal['headers'])) : ?>
			<table class="info-table">
				<?php foreach ($jurnal['headers'] as $jh) : ?>
					<tr>
						<td width="18%"><strong>No. Jurnal</strong></td>
						<td width="2%">:</td>
						<td width="30%"><?= htmlspecialchars($jh->nomor) ?></td>
						<td width="18%"><strong>Tgl Jurnal</strong></td>
						<td width="2%">:</td>
						<td width="30%"><?= !empty($jh->tgl) ? date('d-m-Y', strtotime($jh->tgl)) : '-' ?></td>
					</tr>
				<?php endforeach; ?>
			</table>
		<?php endif; ?>
		<table class="grid-table">
			<thead>
				<tr>
					<th width="5%">No</th>
					<th width="14%">No. Jurnal</th>
					<th width="12%">No. Perkiraan</th>
					<th width="20%">Nama Perkiraan</th>
					<th width="23%">Keterangan</th>
					<th width="10%">No. Reff</th>
					<th width="8%">Debet</th>
					<th width="8%">Kredit</th>
				</tr>
			</thead>
			<tbody>
				<?php
				$jn = 0;
				$tot_d = 0;
				$tot_k = 0;
				foreach ($jurnal['details'] as $jd) :
					$jn++;
					$tot_d += (float) $jd->debet;
					$tot_k += (float) $jd->kredit;
				?>
					<tr>
						<td class="text-center"><?= $jn ?></td>
						<td><?= htmlspecialchars($jd->nomor) ?></td>
						<td><?= htmlspecialchars($jd->no_perkiraan) ?></td>
						<td><?= htmlspecialchars($jd->nama_perkiraan) ?></td>
						<td><?= htmlspecialchars($jd->keterangan) ?></td>
						<td><?= htmlspecialchars($jd->no_reff) ?></td>
						<td class="text-right"><?= number_format((float) $jd->debet) ?></td>
						<td class="text-right"><?= number_format((float) $jd->kredit) ?></td>
					</tr>
				<?php endforeach; ?>
				<tr class="total-row">
					<td colspan="6" class="text-right">Total</td>
					<td class="text-right"><?= number_format($tot_d) ?></td>
					<td class="text-right"><?= number_format($tot_k) ?></td>
				</tr>
			</tbody>
		</table>
	<?php else : ?>
		<p>Belum ada data jurnal untuk penerimaan ini.</p>
	<?php endif; ?>

	<script>
		window.onload = function() {
			window.print();
		};
	</script>
</body>
</html>
