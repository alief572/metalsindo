<?php
$kode_supplier = [];
$nm_supplier = [];

$tgl_bayar = '';
$ket_bayar = '';
$curr = '';
$default_kurs = 0;
foreach ($results['result_payment'] as $item) {

	$get_rec_invoice = $this->db->get_where('tr_invoice_po', ['id' => $item->no_doc])->row();

	if (!empty($get_rec_invoice)) {
		if ($curr === '' && !empty($get_rec_invoice->curr)) {
			$curr = strtoupper(trim((string) $get_rec_invoice->curr));
		}
		if ($default_kurs <= 0 && !empty($get_rec_invoice->kurs) && (float) $get_rec_invoice->kurs > 1) {
			$default_kurs = (float) $get_rec_invoice->kurs;
		}
		if ($get_rec_invoice->src === 'mat') {
			// Invoice PO Material: supplier tersimpan di tr_invoice_po (tidak ada di tabel PO Non Material)
			if (!empty($get_rec_invoice->id_supplier)) {
				$kode_supplier[$get_rec_invoice->id_supplier] = $get_rec_invoice->id_supplier;
			}
			if (!empty($get_rec_invoice->nm_supplier)) {
				$nm_supplier[] = $get_rec_invoice->nm_supplier;
			}
		} elseif (strpos($get_rec_invoice->no_po, 'TRS') === 0) {
			$arr_no_incoming = str_replace(', ', ',', $get_rec_invoice->no_po);
			$get_no_po = $this->db
				->select('a.no_ipp')
->from('warehouse_adjustment a')
				->where_in('a.kode_trans', explode(',', $arr_no_incoming))
				->get()
				->result();

			$arr_no_po = [];
			foreach ($get_no_po as $item_no_po) {
				$arr_no_po[] = $item_no_po->no_ipp;
			}

			$arr_no_po = implode(',', $arr_no_po);
			$arr_no_po = str_replace(', ', ',', $arr_no_po);

$get_no_surat = $this->db->query("SELECT a.no_surat FROM tr_purchase_order_non_material a WHERE a.no_po IN ('" . str_replace(",", "','", $arr_no_po) . "') OR a.no_surat IN ('" . str_replace(",", "','", $arr_no_po) . "')")->result();
			foreach ($get_no_surat as $item_no_surat) {
				$no_po[] = $item_no_surat->no_surat;
			}
		} else {
			$no_po[] = $get_rec_invoice->no_po;
		}
	}

	if (!empty($no_po)) {
		$get_nm_supplier = $this->db
			->select('b.id_suplier, b.name_suplier')
			->from('tr_purchase_order_non_material a')
			->join('master_supplier b', 'b.id_suplier = a.id_suplier', 'left')
			->where_in('a.no_surat', $no_po)
			->group_by('b.id_suplier')
			->get()
			->result();
		foreach ($get_nm_supplier as $item_supplier) {
			$kode_supplier[$item_supplier->id_suplier] = $item_supplier->id_suplier;
			$nm_supplier[] = $item_supplier->name_suplier;
		}
	}

	if ($item->tipe == 'po_material') {
		$get_inv_ap = $this->db->get_where('tr_receive_invoice_ap_header', ['id_rec_inv_ap' => $item->no_doc])->row();

		$kode_supplier[$get_inv_ap->id_suplier] = $get_inv_ap->id_suplier;
		$nm_supplier[] = $get_inv_ap->nm_suplier;

		$tgl_bayar = $get_inv_ap->tgl_bayar;
		$ket_bayar = $get_inv_ap->keterangan_bayar;

		$get_req_payment = $this->db->get_where('request_payment', ['no_doc' => $item->no_doc])->row();

		$curr = $get_req_payment->currency;
	} elseif ($curr === '' && !empty($item->currency)) {
		$curr = strtoupper(trim((string) $item->currency));
	}
}
if ($curr !== '' && $curr !== 'IDR' && $default_kurs <= 0) {
	foreach ($results['list_mata_uang'] as $mu) {
		if (strtoupper(trim((string) $mu->kode)) === $curr && !empty($mu->kurs) && (float) $mu->kurs > 0) {
			$default_kurs = (float) $mu->kurs;
			break;
		}
	}
}
?>
<link rel="stylesheet" href="https://cdnjs.cloudflare.com/ajax/libs/chosen/1.8.7/chosen.min.css" integrity="sha512-yVvxUQV0QESBt1SyZbNJMAwyKvFTLMyXSyBHDO4BG5t7k/Lw34tyqlSDlKIrIENIzCl+RVUNjmCPG+V/GMesRw==" crossorigin="anonymous" referrerpolicy="no-referrer" />
<style>
	td {
		padding: 5px 5px 5px 5px;
	}
</style>
<form action="" id="frm-data" enctype="multipart/form-data">
	<input type="hidden" name="id_payment" class="id_payment" value="<?= $results['id_payment'] ?>">
	<div class="box box-primary">
		<div class="box-header">
			<table class="" style="width: 100%;" border="0">
				<tr>
					<td width="15%" style="">Tgl Bayar</td>
					<td width="5%" class="text-center">:</td>
					<td width="25%">
						<input type="date" name="tgl_bayar" id="" class="form-control form-control-sm tgl_bayar" value="<?= $tgl_bayar ?>" required>
					</td>
					<td width="15%" style="">Supplier</td>
					<td width="5%" class="text-center">:</td>
					<td width="25%">
						<input type="hidden" name="supplier_input" class="supplier_input" value="<?= implode(',', $kode_supplier) ?>">
						<input type="hidden" name="nm_supplier_input" class="nm_supplier_input" value="<?= implode(',', $nm_supplier) ?>">
						<select name="supplier" id="" class="form-control form-control-sm supplier" disabled>
							<option value="">- Supplier Name -</option>
							<?php
							foreach ($results['list_supplier'] as $item_supplier) {
								$selected = (isset($kode_supplier[$item_supplier->id_suplier])) ? 'selected' : '';
								echo '<option value="' . $item_supplier->id_suplier . '" ' . $selected . '>' . $item_supplier->name_suplier . '</option>';
							}
							?>
						</select>
					</td>
				</tr>
				<tr>
					<td width="15%" style="">Keterangan Pembayaran</td>
					<td width="5%" class="text-center">:</td>
					<td width="25%">
						<textarea name="keterangan_pembayaran" id="" class="form-control form-control-sm keterangan_pembayaran"><?= $ket_bayar ?></textarea>
					</td>
					<td width="15%" style="">Pilih Bank</td>
					<td width="5%" class="text-center">:</td>
					<td width="25%">
						<select name="bank" id="" class="form-control form-control-sm bank" required>
							<option value="">- Bank -</option>
							<?php
							foreach ($results['list_bank'] as $item_bank) {
								echo '<option value="' . $item_bank->no_perkiraan . '">(' . $item_bank->no_perkiraan . ') - ' . $item_bank->nama . '</option>';
							}
							?>
						</select>
					</td>
				</tr>
				<tr>
					<td width="15%" style="">Mata Uang</td>
					<td width="5%" class="text-center">:</td>
					<td width="25%">
						<select name="mata_uang" id="" class="form-control form-control-sm mata_uang" required>
							<option value="">- Mata Uang -</option>
							<?php
							foreach ($results['list_mata_uang'] as $item_mata_uang) {
								$selected = '';
								if ($item_mata_uang->kode == $curr) {
									$selected = 'selected';
								}
								echo '<option value="' . $item_mata_uang->kode . '" ' . $selected . '>' . $item_mata_uang->kode . '</option>';
							}
							?>
						</select>
					</td>
					<td width="15%" style="">Payment Bank</td>
					<td width="5%" class="text-center">:</td>
					<td width="25%">
						<input type="text" name="payment_bank" id="" class="form-control form-control-sm text-right input_payment_bank auto_num" value="0">
					</td>
				</tr>
				<tr>
					<td width="15%" style="">Kurs</td>
					<td width="5%" class="text-center">:</td>
					<td width="25%">
						<input type="text" name="kurs_payment" id="" class="form-control form-control-sm text-right auto_num" value="<?= ($curr !== '' && $curr !== 'IDR' && $default_kurs > 0) ? $default_kurs : '' ?>">
					</td>
				</tr>
				<!-- <tr>
				<td colspan="3"></td>
				<td width="15%" style="">Kurs</td>
				<td width="5%" class="text-center">:</td>
				<td width="25%">
					<input type="text" name="kurs" id="" class="form-control form-control-sm text-right auto_num" value="0">
				</td>
			</tr> -->
			</table>
		</div>
		<div class="box-body">
			<table class="table table-bordered table-striped" id="mytabledata" width='100%'>
				<thead>
					<tr class='bg-blue'>
						<th class="text-center">Supplier</th>
						<th class="text-center">Nomor Dokumen</th>
						<th class="text-center">Request Payment</th>
						<th class="text-center" colspan="2">PPH</th>
						<th class="text-center">PPN</th>
						<th class="text-center">DPP</th>
					</tr>
				</thead>
				<tbody>
					<?php
					$total_payment = 0;
					$total_ppn = 0;
					$total_pph = 0;
					$total_payment_bank = 0;
					$ttl_bank_charge = 0;
					$no = 1;
					foreach ($results['result_payment'] as $item) {

						$nm_supplier = [];
						$no_po = []; // per dokumen, supaya supplier dokumen sebelumnya tidak ikut tampil

						$get_rec_invoice = $this->db->get_where('tr_invoice_po', ['id' => $item->no_doc])->row();
						// print_r($item->no_doc);
						// exit;
						$kurs_invoice = 1;

						if (!empty($get_rec_invoice)) {
							if ($get_rec_invoice->kurs > 0) {
								$kurs_invoice = $get_rec_invoice->kurs;
							}
						}

						$ppn = 0;
						$pph = 0;
						if (!empty($get_rec_invoice)) {
							$ppn = $get_rec_invoice->nilai_ppn;
							// Pembayaran parsial (15 Des 2026): PPN proporsional terhadap porsi cicilan
							if (isset($item->nilai_valas) && $item->nilai_valas !== null && (float) $get_rec_invoice->total_invoice > 0) {
								$ppn = round($ppn * (float) $item->nilai_valas / (float) $get_rec_invoice->total_invoice, 2);
							}
						}

						if ($item->tipe == 'po_material') {
							$get_ppn = $this->db->get_where('tr_receive_invoice_ap_detail', ['id_rec_inv_ap' => $item->no_doc])->result();

							foreach ($get_ppn as $item_ppn) {
								$ppn += $item_ppn->ppn;
							}
						}

						if($item->tipe == 'expense') {
							$get_ppn = $this->db->get_where('tr_expense', ['no_doc' => $item->no_doc])->result();

							foreach ($get_ppn as $item_ppn) {
								$ppn += $item_ppn->nilai_ppn;
								$pph += $item_ppn->nilai_pph;
							}
						}

						$nilai_utuh = 0;
						$persen_progress = 1;
						if (!empty($get_rec_invoice) && $get_rec_invoice->id_top !== '') {
							$get_top = $this->db->get_where('tr_top_po', ['id' => $get_rec_invoice->id_top])->row();
							if (!empty($get_top)) {
								$persen_progress = $get_top->progress;
							}
						}
						if (!empty($get_rec_invoice)) {
							if ($get_rec_invoice->src === 'mat') {
								// Invoice PO Material: supplier dari tr_invoice_po
								if (!empty($get_rec_invoice->nm_supplier)) {
									$nm_supplier[] = $get_rec_invoice->nm_supplier;
								}
							} elseif (strpos($get_rec_invoice->no_po, 'TRS') === 0) {
								$arr_no_incoming = str_replace(', ', ',', $get_rec_invoice->no_po);
								$get_no_po = $this->db
									->select('a.no_ipp')
->from('warehouse_adjustment a')
									->where_in('a.kode_trans', explode(',', $arr_no_incoming))
									->get()
									->result();

								$arr_no_po = [];
								foreach ($get_no_po as $item_no_po) {
									$arr_no_po[] = $item_no_po->no_ipp;
								}

								$arr_no_po = implode(',', $arr_no_po);
								$arr_no_po = str_replace(', ', ',', $arr_no_po);

$get_no_surat = $this->db->query("SELECT a.no_surat FROM tr_purchase_order_non_material a WHERE a.no_po IN ('" . str_replace(",", "','", $arr_no_po) . "') OR a.no_surat IN ('" . str_replace(",", "','", $arr_no_po) . "')")->result();
								foreach ($get_no_surat as $item_no_surat) {
									$no_po[] = $item_no_surat->no_surat;
								}

								$get_incoming_check_detail = $this->db
									->select('a.qty_order, b.hargasatuan, b.persen_disc as item_disc, c.persen_disc as po_disc')
									->from('tr_incoming_check_detail a')
									->join('dt_trans_po_non_material b', 'b.id = a.id_po_detail', 'left')
									->join('tr_purchase_order_non_material c', 'c.no_po = b.no_po', 'left')
									->where_in('a.kode_trans', $arr_no_incoming)
									->get()
									->result();

								foreach ($get_incoming_check_detail as $item_detail) {
									$persen_disc = $item_detail->item_disc;
									if ($item_detail->item_disc <= 0) {
										$persen_disc = $item_detail->po_disc;
									}
									$nilai_after_disc = $item_detail->hargasatuan;
									if ($persen_disc > 0) {
										$nilai_after_disc = ($item_detail->hargasatuan - ($item_detail->hargasatuan * $item_detail->persen_disc / 100));
									}
									$nilai_utuh += ($nilai_after_disc * $item_detail->qty_order);
								}
							} else {
								$no_po[] = $get_rec_invoice->no_po;

								$get_nilai_utuh = $this->db
									->select('a.hargatotal, a.nilai_disc')
									->from('tr_purchase_order_non_material a')
									->where('a.no_surat', $get_rec_invoice->no_po)
									->get()
									->result();

								foreach ($get_nilai_utuh as $item_nilai_utuh) {
									$nilai_utuh += ($item_nilai_utuh->hargatotal - $item_nilai_utuh->nilai_disc);
								}
							}
						}

						if (!empty($no_po)) {
							$get_nm_supplier = $this->db
								->select('b.name_suplier as nm_supplier')
								->from('tr_purchase_order_non_material a')
								->join('master_supplier b', 'b.id_suplier = a.id_suplier', 'left')
								->where_in('a.no_surat', $no_po)
								->group_by('b.name_suplier')
								->get()
								->result();
							foreach ($get_nm_supplier as $item_supplier) {
								$nm_supplier[] = $item_supplier->nm_supplier;
							}
						}

						if ($item->tipe == 'po_material') {
							$get_inv_ap = $this->db->get_where('tr_receive_invoice_ap_header', ['id_rec_inv_ap' => $item->no_doc])->row();

							$nm_supplier[] = $get_inv_ap->nm_suplier;
						}

						$nm_supplier = implode(', ', $nm_supplier);

						if ($ppn > 0) {
							$nilai_ppn = $ppn;
						} else {
							$nilai_ppn = 0;
						}

						if ($pph > 0) {
							$nilai_pph = $pph;
						} else {
							$nilai_pph = 0;
						}

						// if($nilai_ppn <= 0) {
						// 	$nilai_ppn = ($item->jumlah * 11 / 100);
						// }

						$row_curr = !empty($get_rec_invoice->curr) ? strtoupper(trim((string) $get_rec_invoice->curr)) : strtoupper(trim((string) ($item->currency ?? 'IDR')));
						$nilai_dokumen = (float) $item->jumlah;
						if ($row_curr !== '' && $row_curr !== 'IDR') {
							if (isset($item->nilai_valas) && (float) $item->nilai_valas > 0) {
								$nilai_dokumen = (float) $item->nilai_valas;
							} elseif (!empty($get_rec_invoice) && (float) $get_rec_invoice->kurs > 1 && (float) $get_rec_invoice->total_invoice > 0 && $nilai_dokumen > ((float) $get_rec_invoice->total_invoice * 1.5)) {
								$nilai_dokumen = round($nilai_dokumen / (float) $get_rec_invoice->kurs, 2);
							}
						}

						echo '<tr>';
						echo '<td class="text-center">' . $nm_supplier . '</td>';
						echo '<td class="text-center">
						<input type="hidden" name="dt[' . $no . '][id_payment]" value="' . $item->id . '">
						<input type="hidden" name="dt[' . $no . '][kurs_invoice]" value="' . $kurs_invoice . '">
						
						' . $item->no_doc . '</td>';
						echo '<td class="text-right">
					<input type="hidden" class="jumlah_col_' . $item->id . '">
					<input type="hidden" class="payment_bank_' . $item->id . '" value="' . $nilai_dokumen . '">
					' . number_format($nilai_dokumen, 2) . '
					</td>';
						echo '<td>';
						// Value = COA PPh, dipakai di jurnal pembayaran (default PPH 23/26)
						echo '<select name="dt[' . $no . '][tipe_pph]" class="form-control form-control-sm chosen">';
						foreach ($results['list_pph'] as $coa_pph => $nm_pph) {
							$selected = ($coa_pph == '2108-01-02') ? ' selected' : '';
							echo '<option value="' . $coa_pph . '"' . $selected . '>' . $nm_pph . '</option>';
						}
						echo '</select>';
						echo '</td>';
						echo '<td>';
						echo '<input type="hidden" class="nilai_utuh_' . $item->id . '" value="' . $nilai_utuh . '">';
						echo '<input type="hidden" class="persen_progress_' . $item->id . '" value="' . $persen_progress . '">';
						echo '<input type="text" class="form-control form-control-sm text-right auto_num nilai_pph nilai_pph_' . $item->id . ' change_nilai_pph" name="dt[' . $no . '][nilai_pph]" data-id="' . $item->id . '" value="' . $nilai_pph . '">';
						echo '</td>';
						echo '<td class="text-right"><input type="hidden" name="dt[' . $no . '][nilai_ppn]" class="nilai_ppn_' . $item->id . '" value="' . $nilai_ppn . '">' . number_format($nilai_ppn, 2) . '</td>';
						echo '<td class="text-right payment_col_' . $item->id . '">' . number_format($nilai_dokumen - $nilai_ppn, 2) . '</td>';
						echo '</tr>';

						$total_payment += ($nilai_dokumen - $nilai_ppn);
						$total_ppn += ($nilai_ppn);
						$total_payment_bank += ($nilai_dokumen);
						$ttl_bank_charge += ($item->admin_bank);

						$total_pph += $nilai_pph;

						$no++;
					}

					$kontrol = (0 - $total_payment - $total_ppn + 0 - $ttl_bank_charge);
					?>
				</tbody>
				<tbody>
					<tr>
						<td colspan="5"></td>
						<td>Total Payment</td>
						<td class="text-right">
							<?= number_format($total_payment, 2) ?>
						</td>
					</tr>
					<tr style="display:none;">
						<td colspan="5"></td>
						<td>Selisih</td>
						<td class="text-right selisih_col"><?= number_format($total_payment - 0, 2) ?></td>
					</tr>
					<tr>
						<td colspan="5"></td>
						<td>Bank Charge</td>
						<td>
							<input type="text" name="bank_charge" id="" class="form-control form-control-sm text-right auto_num bank_charge" value="<?= $ttl_bank_charge ?>">
						</td>
					</tr>
					<tr>
						<td colspan="5"></td>
						<td>PPh</td>
						<td class="text-right total_pph_col">
							<?= number_format($total_pph, 2) ?>
						</td>
					</tr>
					<tr>
						<td colspan="5"></td>
						<td>PPn</td>
						<td class="text-right"><?= number_format($total_ppn, 2) ?></td>
					</tr>
					<tr>
						<td colspan="5"></td>
						<td>Kontrol</td>
						<td class="text-right kontrol_col"><?= number_format($kontrol, 2) ?></td>
					</tr>
				</tbody>
			</table>
			<input type="hidden" name="total_pph" class="total_pph" value="<?= $total_pph ?>">
			<input type="hidden" name="total_payment" class="total_payment" value="<?= $total_payment ?>">
			<input type="hidden" name="total_ppn" class="total_ppn" value="<?= $total_ppn ?>">
			<input type="hidden" name="total_payment_bank" class="total_payment_bank" value="<?= $total_payment_bank ?>">
			<input type="hidden" name="kontrol" class="kontrol" value="0">

			<div class="col-md-4">
				<div class="form-group">
					<input type="file" class="form-control form-control-sm" name="upload_doc" id="" style="margin-top: 15px;">
				</div>
			</div>

			<br><br>

			<div class="col-md-12">
				<h4>Informasi Jurnal</h4>
				<div class="table-responsive">
					<table class="table table-bordered table-hover">
						<thead bgcolor='#9acfea'>
							<tr>
								<th>
									<center>Tanggal</center>
								</th>
								<th>
									<center>Tipe </center>
								</th>
								<th>
									<center>No. COA</center>
								</th>
								<th>
									<center>Nama. COA</center>
								</th>
								<th>
									<center>Keterangan</center>
								</th>
								<th>
									<center>Debit</center>
								</th>
								<th>
									<center>Kredit</center>
								</th>
							</tr>
						</thead>
						<tbody class="tbody_jurnal"></tbody>
						<tfoot bgcolor='#9acfea'>
							<tr>
								<th colspan="5" class="text-right">TOTAL</th>
								<th class="text-right th_ttl_debit_jurnal">0</th>
								<th class="text-right th_ttl_kredit_jurnal">0</th>
							</tr>
						</tfoot>
					</table>
				</div>
			</div>
		</div>
		<!-- <div class="box-footer">
		<input type="hidden" name="total" id="total" value="<?= round($total); ?>" />
		<input type="hidden" name="id_supplier" id="id_supplier" value="<?= (isset($data) ? $data->id_supplier : $id_supplier); ?>" />
		<input type="hidden" name="curs_header" id="curs_header" value="<?= (isset($data) ? $data->curs_header : $curs_header); ?>" />
		<input type="hidden" name="modul" id="modul" value="<?= (isset($data) ? $data->modul : 'PO'); ?>" />
		<div class="row">
			<div class="col-md-6">
				<label class="control-label">Bank</label>
				<?php
				echo form_dropdown('bank_coa', $datacoa, (isset($data) ? $data->bank_coa : ''), array('id' => 'bank_coa', 'class' => 'form-control select2', 'required' => 'required'));
				?>
				<label class="control-label">Nilai Bank</label>
				<input type="text" class="form-control divide" id="nilai_bayar_bank" name="nilai_bayar_bank" value="<?php echo (isset($data) ? $data->nilai_bayar_bank : $total); ?>" placeholder=0 onblur="cek_kurs()" required>
				<label class="control-label">Kurs Bank</label>
				<input type="text" class="form-control divide" id="curs" name="curs" value="<?php echo (isset($data) ? $data->curs : 1); ?>" onblur="cek_kurs()">
				<label class="control-label">Nilai Bank Rupiah</label>
				<input type="text" class="form-control divide" id="bank_nilai" name="bank_nilai" value="<?php echo (isset($data) ? $data->bank_nilai : 0); ?>" placeholder=0 required tabindex="-1">
			</div>
			<div class="col-md-6">
				<label class="control-label">Bank Admin</label>
				<?php
				echo form_dropdown('bank_coa_admin', $datacoa, (isset($data) ? $data->bank_coa_admin : ''), array('id' => 'bank_coa_admin', 'class' => 'form-control select2', 'required' => 'required'));
				?>
				<label class="control-label">Biaya Admin Bank</label>
				<input type="text" class="form-control divide" id="biaya_admin_forex" name="biaya_admin_forex" value="<?php echo (isset($data) ? $data->biaya_admin_forex : 0); ?>" placeholder=0 onblur="cek_kurs_admin('')">
				<label class="control-label">Kurs Admin 1</label>
				<input type="text" class="form-control divide" id="curs_admin" name="curs_admin" value="<?php echo (isset($data) ? $data->curs_admin : 1); ?>" onblur="cek_kurs_admin('')">
				<label class="control-label">Biaya Admin 1 Rupiah</label>
				<input type="text" class="form-control divide" id="biaya_admin" name="biaya_admin" value="<?php echo (isset($data) ? $data->biaya_admin : 0); ?>" placeholder=0 required readonly tabindex="-1">

				<label class="control-label">Biaya Admin Bank 2</label>
				<input type="text" class="form-control divide" id="biaya_admin_forex2" name="biaya_admin_forex2" value="<?php echo (isset($data) ? $data->biaya_admin_forex2 : 0); ?>" placeholder=0 onblur="cek_kurs_admin('2')">
				<label class="control-label">Kurs Admin 2</label>
				<input type="text" class="form-control divide" id="curs_admin2" name="curs_admin2" value="<?php echo (isset($data) ? $data->curs_admin2 : 1); ?>" onblur="cek_kurs_admin('2')">
				<label class="control-label">Biaya Admin 2 Rupiah</label>
				<input type="text" class="form-control divide" id="biaya_admin2" name="biaya_admin2" value="<?php echo (isset($data) ? $data->biaya_admin2 : 0); ?>" placeholder=0 required tabindex="-1">
			</div>
		</div>
	</div> -->
		<div class="box-footer">
			<div class="form-group">
				<div class="text-center">
					<button type="submit" name="simpan-com" class="btn btn-success btn-sm stsview" id="simpan-com"><i class="fa fa-save">&nbsp;</i>Submit</button>
					<a href="<?= base_url() ?>pembayaran_material/payment_list" class="btn btn-warning btn-sm"><i class="fa fa-reply">&nbsp;</i>Kembali</a>
				</div>
			</div>
		</div>

	</div>
</form>

<script src="https://cdnjs.cloudflare.com/ajax/libs/chosen/1.8.7/chosen.jquery.min.js" integrity="sha512-rMGGF4wg1R73ehtnxXBt5mbUfN9JUJwbk21KMlnLZDJh7BkPmeovBuddZCENJddHYYMkCh9hPFnPmS9sspki8g==" crossorigin="anonymous" referrerpolicy="no-referrer"></script>
<script src="<?= base_url('assets/js/autoNumeric.js') ?>"></script>

<script>
	$(document).ready(function() {
		// $('.supplier').chosen();
		$('.bank').chosen();
		$('.mata_uang').chosen();
		$('.pph').chosen();

		$('.auto_num').autoNumeric();

		$.ajax({
			type: "POST",
			url: siteurl + active_controller + 'used_choosed_payment',
			cache: false,
			success: function(result) {

			}
		});

		set_jurnal();
	});

	// Preview jurnal (controller set_jurnal, tidak menyimpan). Seluruh isian form dikirim (file tidak ikut).
	function set_jurnal() {
		$.ajax({
			type: 'post',
			url: siteurl + active_controller + 'set_jurnal',
			data: $('#frm-data').serialize(),
			cache: false,
			dataType: 'json',
			success: function(result) {
				$('.tbody_jurnal').html(result.hasil_jurnal);
				$('.th_ttl_debit_jurnal').html(number_format(result.ttl_debit));
				$('.th_ttl_kredit_jurnal').html(number_format(result.ttl_kredit));
				if (result.error) {
					swal({
						title: 'Peringatan',
						text: result.error,
						type: 'warning'
					});
				}
			}
		});
	}

	$(document).on('change', '.bank, .mata_uang, .tgl_bayar, input[name="kurs_payment"], select[name$="[tipe_pph]"]', function() {
		set_jurnal();
	});

	function number_format(number, decimals, dec_point, thousands_sep) {
		// Strip all characters but numerical ones.
		number = (number + '').replace(/[^0-9+\-Ee.]/g, '');
		var n = !isFinite(+number) ? 0 : +number,
			prec = !isFinite(+decimals) ? 0 : Math.abs(decimals),
			sep = (typeof thousands_sep === 'undefined') ? ',' : thousands_sep,
			dec = (typeof dec_point === 'undefined') ? '.' : dec_point,
			s = '',
			toFixedFix = function(n, prec) {
				var k = Math.pow(10, prec);
				return '' + Math.round(n * k) / k;
			};
		// Fix for IE parseFloat(0.55).toFixed(0) = 0;
		s = (prec ? toFixedFix(n, prec) : '' + Math.round(n)).split('.');
		if (s[0].length > 3) {
			s[0] = s[0].replace(/\B(?=(?:\d{3})+(?!\d))/g, sep);
		}
		if ((s[1] || '').length < prec) {
			s[1] = s[1] || '';
			s[1] += new Array(prec - s[1].length + 1).join('0');
		}
		return s.join(dec);
	}

	function hitung_kontrol() {
		var total_payment = parseFloat($('.total_payment').val());
		var total_pph = parseFloat($('.total_pph').val());
		var total_ppn = parseFloat($('.total_ppn').val());
		var total_payment_bank = $('.input_payment_bank').val();
		if (total_payment_bank !== '') {
			total_payment_bank = total_payment_bank.split(',').join('');
			total_payment_bank = parseFloat(total_payment_bank);
		} else {
			total_payment_bank = 0;
		}
		var bank_charge = $('.bank_charge').val();
		if (bank_charge !== '') {
			bank_charge = bank_charge.split(',').join('');
			bank_charge = parseFloat(bank_charge);
		}

		if (isNaN(bank_charge) || bank_charge === '') {
			bank_charge = 0;
		}

		// Bulatkan ke sen: tanpa ini, mis. 59759940 - 53357089.26 - 6402850.74 = -7.45e-9
		// (floating point), tampil 0.00 tetapi validasi submit menganggap tidak 0.
		var kontrol = Math.round((total_payment_bank - total_payment - total_ppn + total_pph - bank_charge) * 100) / 100;
		if (kontrol === 0) {
			kontrol = 0; // buang -0
		}

		$('.kontrol_col').html(number_format(kontrol, 2));
		$('.kontrol').val(kontrol);
	}

	$(document).on('change', '.change_nilai_pph', function() {
		var id = $(this).data('id');
		var payment_bank = $('.payment_bank_' + id).val();
		var nilai_ppn = $('.nilai_ppn_' + id).val();

		var nilai_pph = $(this).val();
		if (nilai_pph !== '') {
			nilai_pph = nilai_pph.split(',').join('');
			nilai_pph = parseFloat(nilai_pph);
		} else {
			nilai_pph = 0;
		}

		var ttl_pph = 0;
		$('.nilai_pph').each(function() {
			var pph = $(this).val();
			if (pph !== '') {
				pph = pph.split(',').join('');
				pph = parseFloat(pph);
			} else {
				pph = 0;
			}

			ttl_pph += pph;
		});
		$('.total_pph').val(ttl_pph);
		$('.total_pph_col').html(number_format(ttl_pph, 2));

		var nilai_payment = (payment_bank - nilai_ppn);

		$('.payment_col_' + id).html(number_format(nilai_payment, 2));

		hitung_kontrol();
		set_jurnal();
	});

	$(document).on('change', '.input_payment_bank', function() {
		var nilai_payment_bank = $(this).val();
		if (nilai_payment_bank !== '') {
			nilai_payment_bank = nilai_payment_bank.split(',').join('');
			nilai_payment_bank = parseFloat(nilai_payment_bank);
		} else {
			nilai_payment_bank = 0;
		}

		var total_payment = $('.total_payment').val();

		var selisih = parseFloat(total_payment - nilai_payment_bank);

		$('.selisih_col').html(number_format(selisih, 2));

		hitung_kontrol();
		set_jurnal();
	});

	$(document).on('change', '.bank_charge', function() {
		hitung_kontrol();
		set_jurnal();
	});

	$(document).on('submit', '#frm-data', function(e) {
		e.preventDefault();
		var kontrol = $('.kontrol').val();
		if (kontrol == '') {
			kontrol = 0;
		} else {
			kontrol = kontrol.split(',').join('');
			kontrol = Math.round(parseFloat(kontrol) * 100) / 100;
		}

		var payment_bank = $('.input_payment_bank').val();
		if (payment_bank !== '') {
			payment_bank = payment_bank.split(',').join('');
			payment_bank = parseFloat(payment_bank);
		} else {
			payment_bank = 0;
		}
		var mata_uang = $('select[name="mata_uang"]').val();
		var bank = $('select[name="bank"]').val();
		var kurs_payment = $('input[name="kurs_payment"]').val();

		if (kontrol > 0 || kontrol < 0) {
			swal({
				title: 'Warning !',
				text: 'Maaf, Pastikan Kontrol harus 0 sebelum data dibayarkan!',
				type: 'warning'
			});
		} else if (payment_bank <= 0) {
			swal({
				title: 'Warning !',
				text: 'Maaf, Payment bank harus diisi dan tidak boleh 0!',
				type: 'warning'
			});
		} else if (bank == '') {
			swal({
				title: 'Warning !',
				text: 'Maaf, Bank wajib diisi!',
				type: 'warning'
			});
		} else if (mata_uang == '') {
			swal({
				title: 'Warning !',
				text: 'Maaf, Mata Uang tidak boleh kosong!',
				type: 'warning'
			});
		} else if (kurs_payment == '') {
			swal({
				title: 'Warning !',
				text: 'Maaf, Kurs payment tidak bisa kosong!',
				type: 'warning'
			});
		} else {
			swal({
					title: "Are you sure?",
					text: "You will not be able to process again this data!",
					type: "warning",
					showCancelButton: true,
					confirmButtonClass: "btn-danger",
					confirmButtonText: "Yes, Process it!",
					cancelButtonText: "No, cancel process!",
					closeOnConfirm: true,
					closeOnCancel: false
				},
				function(isConfirm) {
					if (isConfirm) {

						// FormData supaya upload_doc ikut terkirim (controller membaca $_FILES['upload_doc']).
						// Respons save_payment metalsindo tetap teks 1/0, bukan JSON.
						var formData = new FormData($('#frm-data')[0]);
						var baseurl = siteurl + active_controller + 'save_payment';
						$.ajax({
							url: baseurl,
							type: "POST",
							data: formData,
							cache: false,
							processData: false,
							contentType: false,
							success: function(result) {
								if (result == 1) {
									swal({
										title: "Save Success!",
										text: "Selamat, data telah berhasil dibayar!",
										type: "success",
										timer: 5000,
										showCancelButton: false,
										showConfirmButton: false,
										allowOutsideClick: false
									});
									window.location.href = base_url + active_controller + 'payment_list';
								} else {

									if (result == 2) {
										swal({
											title: "Save Failed!",
											text: "Maaf, data gagal dibayar!",
											type: "warning",
											timer: 5000,
											showCancelButton: false,
											showConfirmButton: false,
											allowOutsideClick: false
										});
									} else {
										swal({
											title: "Save Failed!",
											text: "Maaf, data gagal dibayar!",
											type: "warning",
											timer: 5000,
											showCancelButton: false,
											showConfirmButton: false,
											allowOutsideClick: false
										});
									}

								}
							},
							error: function() {

								swal({
									title: "Error Message !",
									text: 'An Error Occured During Process. Please try again..',
									type: "warning",
									timer: 5000,
									showCancelButton: false,
									showConfirmButton: false,
									allowOutsideClick: false
								});
							}
						});
					} else {
						swal("Cancelled", "Data can be process again :)", "error");
						return false;
					}
				});
		}
	});
</script>