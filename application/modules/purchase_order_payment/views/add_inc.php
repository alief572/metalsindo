<!-- Form Receive Invoice Incoming — dirender di dalam modal -->
<input type="hidden" name="tipe_req"    value="inc">
<input type="hidden" name="src"         value="<?= $src ?>">
<input type="hidden" name="id_supplier" value="<?= htmlspecialchars($inc['id_suplier'] ?? '') ?>">
<input type="hidden" name="nm_supplier" value="<?= htmlspecialchars($nm_supplier) ?>">
<input type="hidden" name="nomor_po"    value="<?= htmlspecialchars($inc['id_incoming'] ?? $inc['kode_trans'] ?? '') ?>">

<div class="row">
    <div class="col-sm-6">
        <div class="form-group">
            <label>No. Incoming</label>
            <input type="text" class="form-control input-sm" readonly
                value="<?= htmlspecialchars($inc['id_incoming'] ?? $inc['kode_trans'] ?? '') ?>">
        </div>
        <div class="form-group">
            <label>Supplier</label>
            <input type="text" class="form-control input-sm" readonly
                value="<?= htmlspecialchars($nm_supplier) ?>">
        </div>
        <div class="form-group">
            <label>No. PO</label>
            <input type="text" class="form-control input-sm" readonly
                value="<?= htmlspecialchars($no_po) ?>">
        </div>
        <div class="form-group">
            <label>Tanggal Incoming</label>
            <input type="text" class="form-control input-sm" readonly
                value="<?= date('d-m-Y', strtotime($inc['tanggal'])) ?>">
        </div>
        <div class="form-group">
            <label>Sumber</label>
            <input type="text" class="form-control input-sm" readonly
                value="<?= $src === 'mat' ? (!empty($ros) ? 'PO Material Import (ROS ' . htmlspecialchars($ros['id']) . ')' : 'PO Material') : (($inc['category'] ?? '') === 'incoming asset' ? 'PO Non Material (Asset)' : 'PO Non Material') ?>">
        </div>
        <?php $cur = strtoupper($cur ?? 'IDR'); $kurs_po = (float) ($kurs_po ?? 0); ?>
        <div class="form-group">
            <label>Currency</label>
            <input type="text" name="currency" class="form-control input-sm" readonly value="<?= htmlspecialchars($cur) ?>">
        </div>
        <?php if ($cur !== 'IDR'): ?>
        <div class="form-group">
            <label>Kurs PO</label>
            <input type="text" class="form-control input-sm text-right" readonly
                value="<?= number_format($kurs_po, 2, ',', '.') ?>">
        </div>
        <div class="form-group">
            <label>Kurs Invoice *</label>
            <input type="number" name="kurs" class="form-control input-sm text-right" required min="0.01" step="0.01"
                value="<?= $kurs_po > 0 ? $kurs_po : '' ?>">
            <small class="text-muted"><?= !empty($ros) ? 'Kurs PO di atas = kurs PIB ROS (dasar Unbilled saat Close ROS). ' : '' ?>Selisih dengan Kurs PO dicatat ke akun Gain/Loss Foreign Exchange (jurnal JV008).</small>
        </div>
        <?php endif; ?>
    </div>
    <div class="col-sm-6">
        <div class="form-group">
            <label>Nilai Incoming <small class="text-muted">(sebelum PPN)</small></label>
            <input type="text" class="form-control input-sm text-right" readonly
                value="<?= number_format($nilai, 2, ',', '.') ?>">
        </div>
        <?php if ($pot_dp > 0): ?>
        <div class="form-group">
            <label>Potongan DP <small class="text-muted">(proporsional)</small></label>
            <input type="text" class="form-control input-sm text-right" readonly
                value="-<?= number_format($pot_dp, 2, ',', '.') ?>">
        </div>
        <?php endif; ?>
        <div class="form-group">
            <label>Nilai Bersih</label>
            <input type="text" class="form-control input-sm text-right" readonly
                value="<?= number_format($net, 2, ',', '.') ?>">
            <input type="hidden" name="nilai_net" value="<?= $net ?>">
        </div>
        <div class="form-group">
            <label>DPP <small><?= !empty($imp) ? '(Import: tanpa PPN)' : '(Nilai × 11/12)' ?></small></label>
            <input type="text" class="form-control input-sm text-right" readonly
                value="<?= number_format($dpp, 2, ',', '.') ?>">
        </div>
        <div class="form-group">
            <label>PPn <small><?= !empty($imp) ? '(PPN impor dibayar lewat PIB)' : '(12% × DPP)' ?></small></label>
            <input type="text" class="form-control input-sm text-right" readonly
                value="<?= number_format($ppn, 2, ',', '.') ?>">
        </div>
        <div class="form-group">
            <label><b>Nilai Invoice</b></label>
            <input type="text" class="form-control input-sm text-right" readonly
                style="font-weight:bold; background:#f9f9f9"
                value="<?= number_format($inv, 2, ',', '.') ?>">
        </div>
    </div>
</div>

<hr>
<h5>Informasi Invoice Supplier</h5>
<div class="row">
    <div class="col-sm-6">
        <div class="form-group">
            <label>Receive Invoice Date *</label>
            <input type="date" name="invoice_date" class="form-control input-sm" required value="<?= date('Y-m-d') ?>">
        </div>
        <div class="form-group">
            <label>Invoice Date (di invoice supplier) *</label>
            <input type="date" name="invoice_date_real" class="form-control input-sm" required value="<?= date('Y-m-d') ?>">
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
            <input type="text" name="bank" class="form-control input-sm" required>
        </div>
        <div class="form-group">
            <label>No. Rekening</label>
            <input type="text" name="no_bank" class="form-control input-sm" required>
        </div>
        <div class="form-group">
            <label>Nama Pemilik Rekening</label>
            <input type="text" name="nm_acc_bank" class="form-control input-sm" required
                value="<?= htmlspecialchars($nm_supplier) ?>">
        </div>
        <div class="form-group">
            <label>Jatuh Tempo *</label>
            <input type="date" name="jatuh_tempo" class="form-control input-sm" required value="<?= htmlspecialchars($due_default ?? date('Y-m-d')) ?>">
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
