<!-- Form Receive Invoice DP — dirender di dalam modal -->
<input type="hidden" name="tipe_req"    value="dp">
<input type="hidden" name="src"         value="<?= (isset($src) && $src === 'mat') ? 'mat' : 'nm' ?>">
<input type="hidden" name="id_supplier" value="<?= $get_supplier['id_suplier'] ?>">
<input type="hidden" name="nm_supplier" value="<?= htmlspecialchars($get_supplier['name_suplier']) ?>">
<input type="hidden" name="id_top"      value="<?= $id_top ?>">
<input type="hidden" name="persen_top"  value="<?= $persen_top ?>">
<input type="hidden" name="cur_code"    value="<?= $cur ?>">

<div class="row">
    <!-- Kiri -->
    <div class="col-sm-6">
        <div class="form-group">
            <label>Nomor PO</label>
            <input type="text" name="nomor_po" class="form-control input-sm" readonly
                value="<?= htmlspecialchars($data_po['no_surat']) ?>">
        </div>
        <div class="form-group">
            <label>Supplier</label>
            <input type="text" class="form-control input-sm" readonly
                value="<?= htmlspecialchars($get_supplier['name_suplier']) ?>">
        </div>
        <div class="form-group">
            <label>Currency</label>
            <input type="text" name="currency" class="form-control input-sm" readonly value="<?= $cur ?>">
        </div>
        <div class="form-group">
            <label>Kurs<?= $cur !== 'IDR' ? ' *' : '' ?></label>
            <input type="number" name="kurs" id="dp_kurs" class="form-control input-sm text-right"
                step="any" min="<?= $cur === 'IDR' ? '1' : '0.01' ?>" required
                <?= $cur === 'IDR' ? 'readonly' : '' ?>
                value="<?= (float) $kurs ?>">
        </div>
        <div class="form-group">
            <label>Persen Termin DP</label>
            <input type="text" class="form-control input-sm" readonly
                value="<?= $persen_top ?>% — <?= htmlspecialchars($get_top['keterangan']) ?>">
        </div>
        <div class="form-group">
            <label>Total PO (sebelum PPN)</label>
            <input type="text" class="form-control input-sm text-right" readonly
                value="<?= $cur ?> <?= number_format($data_po['hargatotal'], 2, ',', '.') ?>">
        </div>
    </div>

    <!-- Kanan: nilai termin & pajak (readonly, kalkulasi otomatis) -->
    <div class="col-sm-6">
        <div class="form-group">
            <label>Nilai DP <small class="text-muted">(<?= $persen_top ?>% × Total PO)</small></label>
            <input type="text" id="nilai_top_dp" class="form-control input-sm text-right" readonly
                value="<?= number_format($nilai_top, 2, ',', '.') ?>">
            <input type="hidden" name="nilai_net" value="<?= $nilai_top ?>">
        </div>
        <div class="form-group">
            <label>DPP <small class="text-muted"><?= !empty($imp) ? '(Import: tanpa PPN)' : '(Nilai × 11/12)' ?></small></label>
            <input type="text" class="form-control input-sm text-right" readonly
                value="<?= number_format($dpp, 2, ',', '.') ?>">
        </div>
        <div class="form-group">
            <label>PPn <small class="text-muted"><?= !empty($imp) ? '(PPN impor dibayar lewat PIB)' : '(12% × DPP)' ?></small></label>
            <input type="text" class="form-control input-sm text-right" readonly
                value="<?= number_format($ppn, 2, ',', '.') ?>">
        </div>
        <div class="form-group">
            <label><b>Nilai Invoice (Nilai + PPn)</b></label>
            <input type="text" class="form-control input-sm text-right" readonly
                style="font-weight:bold; background:#f9f9f9"
                value="<?= $cur ?> <?= number_format($inv, 2, ',', '.') ?>">
        </div>
        <?php if ($cur !== 'IDR'): ?>
        <div class="form-group">
            <label>Nilai Rupiah</label>
            <input type="text" id="dp_nilai_rupiah" class="form-control input-sm text-right" readonly
                value="Rp <?= number_format($inv * $kurs, 0, ',', '.') ?>">
        </div>
        <script>
        (function() {
            var invVal = <?= json_encode((float) $inv) ?>;
            var elKurs = document.getElementById('dp_kurs');
            var elRp   = document.getElementById('dp_nilai_rupiah');
            if (elKurs && elRp) {
                var updateRp = function() {
                    var k = parseFloat(elKurs.value) || 0;
                    var rp = Math.round(invVal * k);
                    elRp.value = 'Rp ' + rp.toLocaleString('id-ID');
                };
                elKurs.addEventListener('input', updateRp);
                elKurs.addEventListener('change', updateRp);
            }
        })();
        </script>
        <?php endif; ?>
    </div>
</div>

<hr>
<h5>Informasi Invoice Supplier</h5>
<div class="row">
    <div class="col-sm-6">
        <div class="form-group">
            <label>Receive Invoice Date *</label>
            <input type="date" name="invoice_date" class="form-control input-sm" required
                value="<?= date('Y-m-d') ?>">
        </div>
        <div class="form-group">
            <label>Invoice Date (di invoice supplier) *</label>
            <input type="date" name="invoice_date_real" class="form-control input-sm" required
                value="<?= date('Y-m-d') ?>">
        </div>
        <div class="form-group">
            <label>Nomor Invoice *</label>
            <input type="text" name="nomor_invoice" class="form-control input-sm" required>
        </div>
        <div class="form-group">
            <label>Nomor Faktur Pajak<?= empty($imp) ? ' *' : '' ?></label>
            <input type="text" name="nomor_faktur_pajak" class="form-control input-sm"<?= empty($imp) ? ' required' : '' ?>>
        </div>
        <div class="form-group">
            <label>Tanggal Faktur Pajak</label>
            <input type="date" name="tanggal_faktur_pajak" class="form-control input-sm">
        </div>
        <div class="form-group">
            <label>Upload Invoice</label>
            <input type="file" name="upload_invoice" class="form-control input-sm">
        </div>
    </div>
    <div class="col-sm-6">
        <div class="form-group">
            <label>Bank</label>
            <input type="text" name="bank" class="form-control input-sm" required
                value="<?= htmlspecialchars($get_supplier['bank_name'] ?? '') ?>">
        </div>
        <div class="form-group">
            <label>No. Rekening</label>
            <input type="text" name="no_bank" class="form-control input-sm" required
                value="<?= htmlspecialchars($get_supplier['no_rekening'] ?? '') ?>">
        </div>
        <div class="form-group">
            <label>Nama Pemilik Rekening</label>
            <input type="text" name="nm_acc_bank" class="form-control input-sm" required
                value="<?= htmlspecialchars($get_supplier['name_suplier']) ?>">
        </div>
        <div class="form-group">
            <label>Jatuh Tempo *</label>
            <input type="date" name="jatuh_tempo" class="form-control input-sm" required
                value="<?= htmlspecialchars($due_default ?? date('Y-m-d')) ?>">
            <small class="text-muted">Default: hari ini + TOP<?= isset($top_hari) ? ' (' . (int) $top_hari . ' hari)' : '' ?></small>
        </div>
        <div class="form-group">
            <label>Catatan</label>
            <textarea name="notes" class="form-control input-sm" rows="2"></textarea>
        </div>
    </div>
</div>

<div class="alert alert-info" style="margin-top:8px">
    <i class="fa fa-info-circle"></i>
    Saat disimpan, <b>hutang diakui</b> (jurnal tercatat). Pembayaran diajukan Finance (boleh sebagian) lewat tombol <b>Ajukan</b>
    di daftar Receive Invoice atau <a href="<?= base_url('kartu_hutang') ?>" target="_blank">Kartu Hutang</a>.
</div>
