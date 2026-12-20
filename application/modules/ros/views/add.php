<?php
/*
 * Form Add / Edit ROS - mengikuti mockup specs/ui-mockup/new_ros.html (5 langkah).
 * Semua angka dihitung ulang di server saat simpan (Ros_model::hitung); hitungan di layar hanya pratinjau.
 */
$isNew = empty($ros);
$v = function ($k) use ($ros) {
    return htmlspecialchars((string) ($ros[$k] ?? ''));
};
$n = function ($k, $d = 2) use ($ros) {
    return isset($ros[$k]) && $ros[$k] !== null && $ros[$k] !== '' ? number_format((float) $ros[$k], $d) : '';
};
$tgl = function ($k) use ($ros) {
    return !empty($ros[$k]) && $ros[$k] !== '0000-00-00' ? htmlspecialchars($ros[$k]) : '';
};

$init = [
    'no_ros'      => $isNew ? '' : $ros['id'],
    'id_supplier' => $isNew ? '' : $ros['id_supplier'],
    'no_po'       => $isNew ? '' : $ros['no_po'],
    'tipe_po'     => $isNew ? '' : ($ros['tipe_po'] ?? 'Import'),
    'sj'          => $isNew ? [] : array_values(array_filter(array_map('trim', explode(',', (string) ($ros['no_sj_supplier'] ?? ''))), 'strlen')),
    'details'     => array_map(function ($d) {
        return ['id_po_detail' => (string) $d['id_po_detail'], 'kg' => (float) $d['qty_packing_list'], 'ls_yn' => $d['ls_yn'] ?? 'N'];
    }, $details),
    'others'      => array_map(function ($o) {
        return ['no_ref' => $o['no_ref'] ?? '', 'ket' => $o['nm_item_pembiayaan'], 'nilai' => (float) $o['nilai_cost']];
    }, $others),
    'coils'       => array_map(function ($c) {
        return [
            'id_po_detail' => (string) $c['id_po_detail'], 'id_material' => $c['id_material'], 'coil_no' => $c['coil_no'],
            'nm_alias' => $c['nm_alias'], 'original_name' => $c['original_name'], 'internal_code' => $c['internal_code'],
            'net_weight' => (float) $c['net_weight'], 'gross_weight' => (float) $c['gross_weight'], 'length_m' => (float) $c['length_m'],
            'bpm' => $c['bpm'], 'qty_roll' => (int) $c['qty_roll'], 'pack_no' => $c['pack_no'], 'is_baby' => (int) $c['is_baby'],
            'parent_coil_no' => (string) $c['parent_coil_no'],
            'qty_sheet_do' => isset($c['qty_sheet_do']) && $c['qty_sheet_do'] !== null ? (float) $c['qty_sheet_do'] : null,
        ];
    }, $coils),
];
?>
<style>
    .ros-sum { display: flex; flex-wrap: wrap; gap: 10px; margin-bottom: 14px; }
    .ros-sum > div { flex: 1 1 170px; background: #fff; border: 1px solid #e3eaf0; border-top: 3px solid #3c8dbc; border-radius: 3px; padding: 8px 12px; }
    .ros-sum small { display: block; color: #777; font-size: 12px; }
    .ros-sum b { font-size: 17px; }
    .ros-sum .g { border-top-color: #00a65a; } .ros-sum .y { border-top-color: #f39c12; } .ros-sum .p { border-top-color: #605ca8; }
    .ros-step { border: 1px solid #e3eaf0; border-radius: 3px; margin: 14px 0; background: #fff; }
    .ros-step-h { padding: 9px 14px; background: #f4f8fb; border-bottom: 1px solid #e3eaf0; font-weight: 700; color: #2a6496; font-size: 15px; }
    .ros-step-h .n { display: inline-block; width: 24px; height: 24px; line-height: 24px; border-radius: 50%; background: #3c8dbc; color: #fff; text-align: center; font-size: 13px; margin-right: 8px; }
    .ros-step-h small { font-weight: 400; color: #888; float: right; margin-top: 3px; }
    .ros-step-b { padding: 12px 14px; }
    .ros-form .r, .ros-form td.num, .ros-form th.num { text-align: right; }
    .ros-form .nw { white-space: nowrap; }
    .ros-mat { font-size: 12.5px; }
    .ros-mat th { text-align: center; vertical-align: middle !important; }
    .ros-mat tfoot td { background: #f4f8fb; font-weight: 700; }
    .ros-g1 { background: #e6f0f7 !important; color: #000 !important; } .ros-g2 { background: #fdf3e1 !important; color: #000 !important; } .ros-g3 { background: #e6f6ec !important; color: #000 !important; }
    .ros-bar { position: sticky; bottom: 0; background: #fff; border-top: 1px solid #ddd; padding: 10px 14px; margin: 14px -10px -10px; z-index: 5; }
    .ros-note { background: #f4f8fb; border-left: 3px solid #3c8dbc; padding: 8px 12px; font-size: 13px; color: #456; margin: 6px 0; }
    .ros-warn { background: #fff8e5; border-left: 3px solid #f39c12; padding: 8px 12px; font-size: 13px; margin: 6px 0; }
    .ros-ok { background: #e8f7ee; border-left: 3px solid #00a65a; padding: 8px 12px; font-size: 13px; margin: 6px 0; }
    .ros-form td input.form-control, .ros-form td select.form-control { height: 28px; padding: 3px 6px; }
</style>

<?php if (!$db_siap) : ?>
    <div class="alert alert-warning">
        <b>Database ROS belum diperbarui.</b> Form bisa dilihat, tetapi belum bisa disimpan sampai migrasi
        <code>ros/migrations/001_ros_import_tahap2.sql</code> dijalankan.
    </div>
<?php endif; ?>

<div class="box box-primary">
    <div class="box-header with-border">
        <h3 class="box-title"><?= $isNew ? 'New' : 'Edit' ?> ROS &mdash; <span id="ttl">Import Material Cost Calculation</span></h3>
    </div>
    <div class="box-body">
        <form id="frmRos" class="ros-form" autocomplete="off" onsubmit="return false;">
            <input type="hidden" name="id" value="<?= $v('id') ?>">

            <div class="ros-sum" id="fsum"></div>

            <!-- ============ Supplier dan PO -->
            <div class="ros-step">
                <div class="ros-step-h">Supplier dan PO <small>sesuai packing list yang diterima</small></div>
                <div class="ros-step-b">
                    <div class="row">
                        <div class="col-md-4 form-group">
                            <label>No. ROS</label>
                            <input class="form-control" readonly value="<?= $isNew ? '(otomatis saat simpan)' : $v('id') ?>">
                        </div>
                        <div class="col-md-4 form-group">
                            <label>Supplier <span class="text-danger">*</span></label>
                            <select name="id_supplier" id="sup" class="form-control select2" style="width:100%">
                                <option value="">-- Pilih Supplier --</option>
                                <?php foreach ($list_supplier as $s) : ?>
                                    <option value="<?= htmlspecialchars($s->id_suplier) ?>" <?= (!$isNew && $s->id_suplier === $ros['id_supplier']) ? 'selected' : '' ?>><?= htmlspecialchars($s->name_suplier) ?></option>
                                <?php endforeach; ?>
                            </select>
                        </div>
                        <div class="col-md-4 form-group">
                            <label>No. PO <span class="text-danger">*</span></label>
                            <select name="no_po" id="po" class="form-control select2" style="width:100%">
                                <option value="">-- Pilih PO --</option>
                            </select>
                        </div>
                    </div>
                    <div class="ros-note" style="margin-top:0">
                        PO Material Import yang sudah Approved milik supplier. Item yang sudah <b>Close PO</b> tidak ditampilkan.
                        Satu ROS untuk satu PO; satu PO boleh punya beberapa ROS (pengiriman bertahap). PO ber-DP wajib sudah dibayar DP-nya.
                    </div>
                    <div id="dpw"></div>
                </div>
            </div>

            <!-- ============ 1. PIB Data -->
            <div class="ros-step imp-only">
                <div class="ros-step-h"><span class="n">1</span>PIB Data <small>dokumen PIB, kurs, nilai PIB</small></div>
                <div class="ros-step-b">
                    <div class="row">
                        <div class="col-md-3 form-group">
                            <label>No. Submission (Pengajuan PIB)</label>
                            <input name="no_pengajuan_pib" class="form-control" value="<?= $v('no_pengajuan_pib') ?>">
                        </div>
                        <div class="col-md-3 form-group">
                            <label>No. Billing</label>
                            <input name="no_biling" class="form-control" value="<?= $v('no_biling') ?>">
                        </div>
                        <div class="col-md-3 form-group">
                            <label>Tgl. Billing</label>
                            <input type="date" name="tgl_billing" class="form-control" value="<?= $tgl('tgl_billing') ?>">
                        </div>
                        <div class="col-md-3 form-group">
                            <label>Doc PIB</label>
                            <input type="file" name="upload_pib" class="form-control" accept=".pdf,.jpg,.jpeg,.png,.xls,.xlsx,.doc,.docx">
                            <?php if (!$isNew && $ros['link_doc']) : ?>
                                <small>Tersimpan: <a href="<?= base_url($ros['link_doc']) ?>" target="_blank">lihat dokumen</a></small>
                            <?php endif; ?>
                        </div>
                    </div>
                    <div class="row">
                        <div class="col-md-3 form-group">
                            <label>PIB Exchange Rate <span class="text-danger">*</span></label>
                            <input name="kurs_pib" id="kurs" class="form-control r money" data-d="2" value="<?= $n('kurs_pib') ?>">
                        </div>
                        <div class="col-md-3 form-group">
                            <label>PO Value (<span class="cur">USD</span>) <small>CIF / C&amp;F</small></label>
                            <input id="pousd" class="form-control r" readonly>
                        </div>
                        <div class="col-md-3 form-group">
                            <label>PO PIB Value (Rp)</label>
                            <input id="pibrp" class="form-control r" readonly>
                        </div>
                        <div class="col-md-3 form-group">
                            <label>Total Gross KG PIB</label>
                            <input name="gross_kg_pib" id="gw" class="form-control r money" data-d="2" value="<?= $n('gross_kg_pib') ?>">
                        </div>
                    </div>
                    <div class="row">
                        <div class="col-md-3 form-group">
                            <label>Total Net KG PIB <span class="text-danger">*</span></label>
                            <input name="net_kg_pib" id="nw" class="form-control r money" data-d="2" value="<?= $n('net_kg_pib') ?>">
                        </div>
                    </div>

                    <div id="bmw"></div>

                    <h4 style="margin:14px 0 6px">F&amp;C Estimation</h4>
                    <table class="table table-bordered table-condensed" style="max-width:640px">
                        <thead>
                            <tr><th width="50">No</th><th>Cost Item</th><th width="230" class="num">Cost (Rp)</th></tr>
                        </thead>
                        <tbody>
                            <?php $i = 0;
                            foreach ($fc_items as $k => $label) : $i++; ?>
                                <tr>
                                    <td><?= $i ?></td>
                                    <td><?= $label ?></td>
                                    <td><input name="fc[<?= $k ?>]" class="form-control r money fcc" data-d="0" value="<?= $n($k, 0) ?>"></td>
                                </tr>
                            <?php endforeach; ?>
                        </tbody>
                        <tfoot>
                            <tr><td></td><td><b>Total F&amp;C</b></td><td class="num"><b id="fctot">0</b></td></tr>
                        </tfoot>
                    </table>
                    <div class="ros-note" style="max-width:640px">
                        F&amp;C Estimation adalah perkiraan pajak impor (dibayar terpisah). Tidak masuk ke nilai inventory;
                        BM yang masuk inventory dihitung dari BM % HS Code per material.
                    </div>
                </div>
            </div>

            <!-- ============ Material ROS -->
            <div class="ros-step">
                <div class="ros-step-h">Material PO yang Diterima <small>Kg Unit ROS sesuai packing list</small></div>
                <div class="ros-step-b">
                    <div id="matw"><div class="ros-note" style="margin:0">Pilih supplier dan PO untuk memuat material.</div></div>
                </div>
            </div>

            <!-- ============ 2. LS -->
            <div class="ros-step imp-only">
                <div class="ros-step-h"><span class="n">2</span>LS Cost (Surveyor) <small>dan material yang dibebankan LS</small></div>
                <div class="ros-step-b">
                    <div class="row">
                        <div class="col-md-3 form-group">
                            <label>No. Invoice LS</label>
                            <input name="no_invoice_ls" class="form-control" value="<?= $v('no_invoice_ls') ?>">
                        </div>
                        <div class="col-md-2 form-group">
                            <label>LS Cost</label>
                            <input name="cost_ls" id="ls" class="form-control r money" data-d="0" value="<?= $n('cost_ls', 0) ?>">
                        </div>
                        <div class="col-md-2 form-group">
                            <label>PPN LS</label>
                            <input name="ppn_ls" id="ppn_ls" class="form-control r money" data-d="0" value="<?= $n('ppn_ls', 0) ?>">
                        </div>
                        <div class="col-md-2 form-group">
                            <label>PPH LS</label>
                            <input name="pph_ls" id="pph_ls" class="form-control r money" data-d="0" value="<?= $n('pph_ls', 0) ?>">
                        </div>
                        <div class="col-md-3 form-group">
                            <label>Total Biaya LS <small>(LS + PPN - PPH)</small></label>
                            <input id="lstot" class="form-control r" readonly>
                        </div>
                    </div>
                    <div id="lsw"></div>
                </div>
            </div>

            <!-- ============ 3. Insurance -->
            <div class="ros-step imp-only">
                <div class="ros-step-h"><span class="n">3</span>Insurance <small>jika ada; diprorata per Kg</small></div>
                <div class="ros-step-b">
                    <div class="row">
                        <div class="col-md-3 form-group">
                            <label>No. Insurance</label>
                            <input name="no_insurance" class="form-control" value="<?= $v('no_insurance') ?>">
                        </div>
                        <div class="col-md-3 form-group">
                            <label>Insurance Value</label>
                            <input name="cost_insurance" id="ins" class="form-control r money" data-d="0" value="<?= $n('cost_insurance', 0) ?>">
                        </div>
                    </div>
                </div>
            </div>

            <!-- ============ 4. Other Costs -->
            <div class="ros-step imp-only">
                <div class="ros-step-h"><span class="n">4</span>Other Costs <small>jika ada; diprorata per Kg ke material</small></div>
                <div class="ros-step-b">
                    <table class="table table-bordered table-condensed" style="max-width:900px">
                        <thead>
                            <tr><th width="40">No</th><th width="180">No. Ref</th><th>Description</th><th width="200" class="num">Amount (Rp)</th><th width="50"></th></tr>
                        </thead>
                        <tbody id="otb"></tbody>
                        <tfoot>
                            <tr>
                                <td colspan="3" class="text-right"><b>Total Other Costs</b></td>
                                <td class="num"><b id="ottot">0</b></td>
                                <td><button type="button" class="btn btn-xs btn-success" id="addOth" title="Tambah baris"><i class="fa fa-plus"></i></button></td>
                            </tr>
                        </tfoot>
                    </table>
                </div>
            </div>

            <!-- ============ Hasil -->
            <div class="ros-step">
                <div class="ros-step-h">Hasil Perhitungan Nilai Inventory <small>PO Data &amp; Inventory Value Calculation</small></div>
                <div class="ros-step-b">
                    <div style="margin-bottom:8px">
                        <button type="button" class="btn btn-info btn-sm" id="btnRecalc"><i class="fa fa-refresh"></i> Recalculate</button>
                        <button type="button" class="btn btn-default btn-sm btnTpl"><i class="fa fa-download"></i> Download Excel Template</button>
                    </div>
                    <div id="resw"><div class="ros-note" style="margin:0">Pilih supplier dan PO untuk memuat material.</div></div>
                    <div class="ros-note">
                        Forwarding = tarif <a href="<?= base_url('master_forwarding_cost') ?>" target="_blank">Master Forwarding Cost</a>
                        (Import) &times; Kg: <b>Rp <span id="fwdrate">0</span>/Kg</b>.
                        Insurance dan Other Costs diprorata per Kg ke semua material; LS hanya ke material LS = Yes.
                    </div>
                </div>
            </div>

            <!-- ============ 5. Packing List -->
            <div class="ros-step">
                <div class="ros-step-h"><span class="n" id="plno">5</span>Upload Packing List (Coil Data) <small>per coil via Excel</small></div>
                <div class="ros-step-b">
                    <div class="row">
                        <div class="col-md-6 form-group">
                            <label>Packing List (.xlsx)</label>
                            <div class="input-group">
                                <input type="file" id="plf" class="form-control" accept=".xlsx,.xls">
                                <span class="input-group-btn">
                                    <button type="button" class="btn btn-primary" id="btnUpload"><i class="fa fa-upload"></i> Upload</button>
                                    <button type="button" class="btn btn-default btnTpl"><i class="fa fa-download"></i> Template</button>
                                </span>
                            </div>
                            <small class="text-muted">Pilih PO dahulu. Unduh template, isi per coil (COIL NO., N.W., G.W., LENGTH, BPM, Qty Roll, Pack/Pallet<span class="imp-only">; Sheet: Qty Sheet sesuai DO supplier</span>), lalu upload.
                                Hasil ditampilkan untuk review sebelum dipakai. Qty Roll &gt; 1 dipecah menjadi baby coil; untuk Sheet 1 baris = 1 palet.
                                <span id="lokNote" style="display:none"><b>PO Lokal: COIL NO. boleh dikosongkan</b>, nomor tidak dibuat otomatis (tetap kosong); isi minimal N.W. per baris. <b>Qty Sheet tidak diisi di template</b>, baru diinput saat Incoming.</span>
                                Packing list boleh menyusul (ROS tetap bisa disimpan sebagai Draft).</small>
                        </div>
                    </div>
                    <div id="coilw"></div>
                </div>
            </div>

            <!-- ============ Dokumen pengiriman -->
            <div class="ros-step">
                <div class="ros-step-h">
                    <a data-toggle="collapse" href="#docShip" style="color:inherit"><i class="fa fa-caret-down"></i> Dokumen Pengiriman (AWB / BL, ETA)</a>
                    <small>opsional</small>
                </div>
                <div id="docShip" class="collapse <?= (!$isNew && ($ros['awb_bl_number'] || $ros['keterangan'])) ? 'in' : '' ?>">
                    <div class="ros-step-b">
                        <div class="row">
                            <div class="col-md-3 form-group"><label>AWB / BL Date</label><input type="date" name="awb_bl_date" class="form-control" value="<?= $tgl('awb_bl_date') ?>"></div>
                            <div class="col-md-3 form-group"><label>AWB / BL Number</label><input name="awb_bl_number" class="form-control" value="<?= $v('awb_bl_number') ?>"></div>
                            <div class="col-md-3 form-group"><label>ETA Warehouse</label><input type="date" name="eta_warehouse" class="form-control" value="<?= $tgl('eta_warehouse') ?>"></div>
                            <div class="col-md-3 form-group"><label>ATA POD</label><input type="date" name="ata_pod" class="form-control" value="<?= $tgl('ata_pod') ?>"></div>
                        </div>
                        <div class="form-group"><label>Keterangan</label><textarea name="keterangan" class="form-control" rows="2"><?= $v('keterangan') ?></textarea></div>
                    </div>
                </div>
            </div>

            <div class="ros-bar">
                <a class="btn btn-default" href="<?= base_url('ros') ?>"><i class="fa fa-arrow-left"></i> Back</a>
                <button type="button" class="btn btn-success" id="btnSave" <?= $db_siap ? '' : 'disabled' ?>><i class="fa fa-save"></i> Save Draft</button>
            </div>
        </form>
    </div>
</div>

<!-- Modal jumlah coil untuk template -->
<div class="modal fade" id="mdlTpl" tabindex="-1">
    <div class="modal-dialog modal-lg">
        <div class="modal-content">
            <div class="modal-header"><button type="button" class="close" data-dismiss="modal">&times;</button><h4 class="modal-title">Coil/Pallet Count per Material</h4></div>
            <div class="modal-body">
                <p class="text-muted">Tentukan jumlah baris coil/pallet per material yang disiapkan di template Excel.</p>
                <table class="table table-bordered table-condensed">
                    <thead><tr><th>Original Name</th><th width="150" class="text-center">Coil/Pallet Count</th></tr></thead>
                    <tbody id="tplBody"></tbody>
                </table>
            </div>
            <div class="modal-footer">
                <button type="button" class="btn btn-success" id="btnTplGo"><i class="fa fa-download"></i> Download</button>
                <button type="button" class="btn btn-default" data-dismiss="modal">Cancel</button>
            </div>
        </div>
    </div>
</div>

<!-- Modal review packing list -->
<div class="modal fade" id="mdlRev" tabindex="-1">
    <div class="modal-dialog modal-lg" style="width:95%;max-width:1200px">
        <div class="modal-content">
            <div class="modal-header"><button type="button" class="close" data-dismiss="modal">&times;</button><h4 class="modal-title">Review Packing List Data</h4></div>
            <div class="modal-body" id="revBody"></div>
            <div class="modal-footer">
                <button type="button" class="btn btn-success" id="btnRevOk"><i class="fa fa-check"></i> Confirm &amp; Pakai</button>
                <button type="button" class="btn btn-default" data-dismiss="modal">Cancel</button>
            </div>
        </div>
    </div>
</div>

<script>
    $(function () {
        var INIT = <?= json_encode($init) ?>;
        var S = { mats: [], coils: INIT.coils || [], others: INIT.others || [], fwd: 0, cur: 'USD', dp: null, poLoaded: '', sj: (INIT.sj || []).slice() };
        var parsed = [];
        S.lokal = INIT.tipe_po === 'Lokal';

        /* Import: semua langkah; Lokal: hanya Supplier/PO, Material, Hasil, dan Upload Packing List (mockup new_ros, 11 Des 2026). */
        function mode() {
            var L = !!S.lokal;
            $('.imp-only').toggle(!L);
            $('#ttl').text(L ? 'PO Material Lokal (Packing List)' : 'Import Material Cost Calculation');
            $('#plno').text(L ? '1' : '5');
            $('#lokNote').toggle(L);
        }

        /* ---------- angka: koma = ribuan, titik = desimal */
        function num(v) { return parseFloat(String(v == null ? '' : v).replace(/,/g, '')) || 0; }
        function fmt(v, d) {
            d = d == null ? 0 : d;
            return (Number(v) || 0).toLocaleString('en-US', { minimumFractionDigits: d, maximumFractionDigits: d });
        }
        function esc(s) { return $('<div>').text(s == null ? '' : String(s)).html(); }
        function msg(title, text, type) { swal({ title: title, text: text, type: type || 'warning' }); }

        $(document).on('focus', '.money', function () { var x = num(this.value); this.value = x ? String(x) : ''; });
        $(document).on('blur', '.money', function () { var x = num(this.value); this.value = this.value === '' ? '' : fmt(x, $(this).data('d') || 0); });
        $(document).on('input', '.money, .fcc', function () { draw(); });

        $('.select2').select2();

        /* ---------- Supplier -> PO */
        function loadPO(selectNo) {
            var sup = $('#sup').val();
            $('#po').html('<option value="">-- Pilih PO --</option>');
            if (!sup) { $('#po').trigger('change.select2'); return; }
            $.post(siteurl + 'ros/get_po_by_supplier', { id_supplier: sup, keep_no_po: INIT.no_po, no_ros: INIT.no_ros }, function (res) {
                $.each(res.list || [], function (i, p) {
                    $('#po').append($('<option>').val(p.no_surat).text(p.text));
                });
                if (!(res.list || []).length) { $('#po').append('<option value="" disabled>(tidak ada PO Import Approved dengan sisa Kg)</option>'); }
                if (selectNo) { $('#po').val(selectNo); }
                $('#po').trigger('change.select2');
                if (selectNo) { loadMats(true); }
            }, 'json');
        }

        function loadMats(fromInit) {
            var no = $('#po').val();
            if (!fromInit && S.coils.length) {
                S.coils = []; drawCoils();
            }
            S.mats = []; S.dp = null; S.poLoaded = '';
            $('#dpw').html('');
            if (!no) { draw(); return; }
            $.post(siteurl + 'ros/get_po_materials', { no_po: no, no_ros: INIT.no_ros }, function (res) {
                if (res.status != 1) { msg('Gagal', res.msg, 'error'); return; }
                S.cur = res.currency || 'USD'; $('.cur').text(S.cur);
                S.lokal = res.loi === 'Lokal'; mode();
                S.fwd = Number(res.fwd_rate) || 0; $('#fwdrate').text(fmt(S.fwd, 2));
                S.dp = res.dp;
                if (res.dp.ada_dp && !res.dp.dibayar) {
                    $('#dpw').html('<div class="ros-warn"><b>PO ' + esc(no) + ' memiliki term DP yang belum lunas: ' + esc((res.dp.belum || []).join(', ')) + '.</b> DP harus lunas sebelum ROS. ' +
                        'Proses pembayaran DP terlebih dahulu (Receive Invoice DP &rarr; Request Payment &rarr; Payment). Material PO belum dimuat.</div>');
                    draw(); return;
                }
                $('#dpw').html('<div class="ros-ok"><b>' + esc(no) + '</b>: ' + (S.lokal
                    ? '<b>PO Lokal</b>: cukup upload Packing List. Kg per material = sisa PO yang belum diterima; nilai = Kg × harga PO (Rp). Tanpa jurnal ROS; jurnal JV003 dibuat saat Submit Incoming. '
                    : '') + (res.dp.ada_dp
                    ? 'DP ' + fmt(res.dp.persen, 2) + '% sudah lunas.'
                    : 'tanpa termin DP.') + '</div>');
                var lama = {};
                $.each(INIT.details, function (i, d) { lama[d.id_po_detail] = d; });
                S.mats = $.map(res.materials, function (m) {
                    var d = fromInit ? lama[m.id_po_detail] : null;
                    m.kg = fromInit && INIT.no_ros ? (d ? Number(d.kg) : 0) : Number(m.sisa_kg);
                    m.ls_yn = d ? d.ls_yn : 'N';
                    return m;
                });
                S.poLoaded = no;
                syncKgFromCoils();
                drawMats(); draw(); drawCoils();
            }, 'json');
        }

        $('#sup').on('change', function () {
            if (S.coils.length) { S.coils = []; drawCoils(); }
            INIT.no_po = ''; loadPO('');
            S.mats = []; $('#dpw').html(''); draw();
        });
        $('#po').on('change', function () { loadMats(false); });

        /* ---------- tabel material */
        function hasCoil(id) { return S.coils.some(function (c) { return c.id_po_detail === id; }); }
        function syncKgFromCoils() {
            $.each(S.mats, function (i, m) {
                if (!hasCoil(m.id_po_detail)) { return; }
                var t = 0;
                $.each(S.coils, function (j, c) { if (c.id_po_detail === m.id_po_detail) { t += Number(c.net_weight) || 0; } });
                m.kg = Math.round(t * 10000) / 10000;
            });
        }

        function drawMats() {
            if (!S.mats.length) {
                $('#matw').html('<div class="ros-note" style="margin:0">' + ($('#po').val() ? 'Material PO belum bisa dimuat.' : 'Pilih supplier dan PO untuk memuat material.') + '</div>');
                $('#bmw').html('');
                return;
            }
            var h = '<div class="table-responsive"><table class="table table-bordered table-condensed ros-mat"><thead><tr>' +
                '<th>No</th><th>Material (PO)</th><th>HS Code</th><th>Qty PO (Kg)</th><th>Sudah ROS lain (Kg)</th><th>Sisa (Kg)</th>' +
                '<th width="150">Kg Unit ROS</th><th>Unit Price (' + esc(S.cur) + ')</th><th>BM %</th></tr></thead><tbody>';
            $.each(S.mats, function (i, m) {
                var lock = hasCoil(m.id_po_detail);
                h += '<tr><td>' + (i + 1) + '</td><td><b>' + esc(m.nm_barang) + '</b></td>' +
                    '<td class="nw">' + (m.hs ? esc(m.hs) : '<span class="text-red">Belum ada</span>') + '</td>' +
                    '<td class="num">' + fmt(m.po_kg, 2) + '</td><td class="num">' + fmt(m.used_kg, 2) + '</td><td class="num">' + fmt(m.sisa_kg, 2) + '</td>' +
                    '<td><input class="form-control r kgin" data-id="' + esc(m.id_po_detail) + '" value="' + fmt(m.kg, 2) + '"' + (lock ? ' readonly title="Mengikuti total N.W. coil packing list"' : '') + '></td>' +
                    '<td class="num">' + fmt(m.price_unit, 4) + '</td><td class="num">' + fmt(m.bm_persen, 2) + '%</td></tr>';
            });
            h += '</tbody></table></div><small class="text-muted">Kg Unit ROS = Kg yang datang di pengiriman ini (isi 0 bila material tidak ikut). ' +
                'Setelah packing list di-upload, Kg mengikuti total N.W. coil dan tidak bisa diubah manual.</small>';
            $('#matw').html(h);

            var b = '<h4 style="margin:14px 0 6px">Bea Masuk (BM) per Material</h4><table class="table table-bordered table-condensed" style="max-width:760px"><thead><tr>' +
                '<th width="40">No</th><th>Material (PO)</th><th>HS Code</th><th>Sumber BM</th><th width="100" class="num">BM %</th></tr></thead><tbody>';
            $.each(S.mats, function (i, m) {
                b += '<tr><td>' + (i + 1) + '</td><td>' + esc(m.nm_barang) + '</td><td>' +
                    (m.hs ? esc(m.hs) + '<br><small>' + esc(m.hs_desc) + '</small>' : '<span class="text-red">Belum ada HS Code</span><br><small>pilih di Master Material</small>') +
                    '</td><td><small>' + esc(m.bm_sumber) + '</small></td><td class="num"><b>' + fmt(m.bm_persen, 2) + '%</b></td></tr>';
            });
            b += '</tbody></table><div class="ros-note" style="max-width:760px">BM % diambil otomatis dari HS Code material di ' +
                '<a href="' + siteurl + 'inventory_4" target="_blank">Master Material</a> (BM pertama pada Origin pertama di ' +
                '<a href="' + siteurl + 'hscode" target="_blank">Master HS Code</a>) dan tidak bisa diubah di ROS.</div>';
            $('#bmw').html(b);
        }

        $(document).on('input', '.kgin', function () {
            var id = String($(this).data('id'));
            $.each(S.mats, function (i, m) { if (m.id_po_detail === id) { m.kg = num($('.kgin[data-id="' + id + '"]').val()); } });
            draw();
        });
        $(document).on('blur', '.kgin', function () { this.value = fmt(num(this.value), 2); });
        $(document).on('focus', '.kgin:not([readonly])', function () { var x = num(this.value); this.value = x ? String(x) : ''; });

        /* ---------- Other costs */
        function drawOth() {
            var h = '';
            $.each(S.others, function (i, o) {
                h += '<tr><td>' + (i + 1) + '</td>' +
                    '<td><input class="form-control oth" data-i="' + i + '" data-k="no_ref" value="' + esc(o.no_ref) + '"></td>' +
                    '<td><input class="form-control oth" data-i="' + i + '" data-k="ket" value="' + esc(o.ket) + '"></td>' +
                    '<td><input class="form-control r oth money" data-d="0" data-i="' + i + '" data-k="nilai" value="' + fmt(o.nilai, 0) + '"></td>' +
                    '<td><button type="button" class="btn btn-xs btn-danger delOth" data-i="' + i + '"><i class="fa fa-trash"></i></button></td></tr>';
            });
            $('#otb').html(h || '<tr><td colspan="5" class="text-muted text-center">Tidak ada biaya lain.</td></tr>');
        }
        $('#addOth').on('click', function () { S.others.push({ no_ref: '', ket: '', nilai: 0 }); drawOth(); draw(); });
        $(document).on('click', '.delOth', function () { S.others.splice(+$(this).data('i'), 1); drawOth(); draw(); });
        $(document).on('input', '.oth', function () {
            var k = $(this).data('k');
            S.others[+$(this).data('i')][k] = k === 'nilai' ? num(this.value) : this.value;
            draw();
        });

        /* ---------- hitung (sama dengan Ros_model::hitung) */
        function calc() {
            var L = !!S.lokal, kurs = L ? 1 : num($('#kurs').val()), kgTot = 0, kgLs = 0;
            $.each(S.mats, function (i, m) { kgTot += m.kg; if (m.ls_yn === 'Y') { kgLs += m.kg; } });
            var lsTot = L ? 0 : num($('#ls').val()) + num($('#ppn_ls').val()) - num($('#pph_ls').val());
            var ins = L ? 0 : num($('#ins').val()), oth = 0;
            if (!L) { $.each(S.others, function (i, o) { oth += num(o.nilai); }); }
            var T = { kg: 0, usd: 0, rp: 0, bm: 0, ls: 0, fwd: 0, ins: 0, oth: 0, inv: 0 };
            $.each(S.mats, function (i, m) {
                var kg = m.kg, usd = kg * m.price_unit, rp = usd * kurs, bm = L ? 0 : rp * m.bm_persen / 100;
                var pls = (!L && kgLs > 0 && m.ls_yn === 'Y') ? lsTot * kg / kgLs : 0;
                var fwd = (L ? 0 : S.fwd) * kg, pin = kgTot > 0 ? ins * kg / kgTot : 0, pot = kgTot > 0 ? oth * kg / kgTot : 0;
                var inv = rp + bm + pls + fwd + pin + pot;
                m.c = { usd: usd, rp: rp, bm: bm, pls: pls, fwd: fwd, pin: pin, pot: pot, inv: inv, cb: kg > 0 ? inv / kg : 0 };
                T.kg += kg; T.usd += usd; T.rp += rp; T.bm += bm; T.ls += pls; T.fwd += fwd; T.ins += pin; T.oth += pot; T.inv += inv;
            });
            var fc = 0;
            $('.fcc').each(function () { fc += num(this.value); });
            return { T: T, lsTot: lsTot, oth: oth, fc: fc };
        }

        function draw() {
            var r = calc(), T = r.T;
            $('#fctot').text(fmt(r.fc));
            $('#lstot').val(fmt(r.lsTot));
            $('#ottot').text(fmt(r.oth));
            $('#pousd').val(fmt(T.usd, 2));
            $('#pibrp').val(fmt(T.rp));
            $('#fsum').html([
                ['PIB Value (Rp)', fmt(T.rp), ''], ['F&C Estimation (Rp)', fmt(r.fc), ''], ['Total Biaya LS (Rp)', fmt(r.lsTot), 'y'],
                ['Total Inventory Value (Rp)', fmt(T.inv), 'g'], ['Net Kg Material', fmt(T.kg, 2), 'p']
            ].map(function (x) { return '<div class="' + x[2] + '"><small>' + x[0] + '</small><b>' + x[1] + '</b></div>'; }).join(''));

            var ada = S.mats.filter(function (m) { return m.kg > 0; });
            if (!S.mats.length) {
                $('#lsw').html('');
                $('#resw').html('<div class="ros-note" style="margin:0">Pilih supplier dan PO untuk memuat material.</div>');
                return;
            }
            var l = '<h4 style="margin:12px 0 6px">LS Prorate Calculation</h4><table class="table table-bordered table-condensed" style="max-width:760px"><thead><tr>' +
                '<th>Material (PO)</th><th class="num">Net Weight (Kg)</th><th width="120">LS (Yes/No)</th><th class="num">Prorate LS (Rp)</th></tr></thead><tbody>';
            $.each(ada, function (i, m) {
                l += '<tr><td>' + esc(m.nm_barang) + '</td><td class="num">' + fmt(m.kg, 2) + '</td><td><select class="form-control lsy" data-id="' + esc(m.id_po_detail) + '">' +
                    '<option value="Y"' + (m.ls_yn === 'Y' ? ' selected' : '') + '>Yes</option><option value="N"' + (m.ls_yn !== 'Y' ? ' selected' : '') + '>No</option></select></td>' +
                    '<td class="num">' + fmt(m.c.pls) + '</td></tr>';
            });
            $('#lsw').html(l + '</tbody></table>');

            var h = '<div class="table-responsive"><table class="table table-bordered table-condensed ros-mat"><thead>' +
                '<tr><th rowspan="2">No</th><th rowspan="2">Material (PO)</th><th colspan="4" class="ros-g1">Nilai Barang</th><th colspan="5" class="ros-g2">Biaya Dibebankan (Rp)</th><th colspan="2" class="ros-g3">Hasil</th></tr>' +
                '<tr><th class="ros-g1">Kg Unit</th><th class="ros-g1">Unit Price (' + esc(S.cur) + ')</th><th class="ros-g1">Total (' + esc(S.cur) + ')</th><th class="ros-g1">Total (Rp)</th>' +
                '<th class="ros-g2">BM</th><th class="ros-g2">Prorate LS</th><th class="ros-g2">Forwarding</th><th class="ros-g2">Prorate Insurance</th><th class="ros-g2">Prorate Other</th>' +
                '<th class="ros-g3">Total Inventory (Rp)</th><th class="ros-g3">Cost Book (Rp/Kg)</th></tr></thead><tbody>';
            $.each(ada, function (i, m) {
                var c = m.c;
                h += '<tr><td>' + (i + 1) + '</td><td><b>' + esc(m.nm_barang) + '</b></td><td class="num">' + fmt(m.kg, 2) + '</td>' +
                    '<td class="num">' + fmt(m.price_unit, 4) + '</td><td class="num">' + fmt(c.usd, 2) + '</td><td class="num">' + fmt(c.rp) + '</td>' +
                    '<td class="num">' + fmt(c.bm) + '<br><small>' + fmt(m.bm_persen, 2) + '%</small></td><td class="num">' + fmt(c.pls) + '</td><td class="num">' + fmt(c.fwd) + '</td>' +
                    '<td class="num">' + fmt(c.pin) + '</td><td class="num">' + fmt(c.pot) + '</td><td class="num"><b>' + fmt(c.inv) + '</b></td><td class="num">' + fmt(c.cb, 2) + '</td></tr>';
            });
            if (!ada.length) { h += '<tr><td colspan="13" class="text-center text-muted">Isi Kg Unit ROS minimal untuk satu material.</td></tr>'; }
            h += '</tbody><tfoot><tr><td colspan="2">Total</td><td class="num">' + fmt(T.kg, 2) + '</td><td></td><td class="num">' + fmt(T.usd, 2) + '</td><td class="num">' + fmt(T.rp) + '</td>' +
                '<td class="num">' + fmt(T.bm) + '</td><td class="num">' + fmt(T.ls) + '</td><td class="num">' + fmt(T.fwd) + '</td><td class="num">' + fmt(T.ins) + '</td><td class="num">' + fmt(T.oth) + '</td>' +
                '<td class="num">' + fmt(T.inv) + '</td><td class="num">' + fmt(T.kg ? T.inv / T.kg : 0, 2) + '</td></tr></tfoot></table></div>';
            $('#resw').html(h);
        }
        $(document).on('change', '.lsy', function () {
            var id = String($(this).data('id')), val = this.value;
            $.each(S.mats, function (i, m) { if (m.id_po_detail === id) { m.ls_yn = val; } });
            draw();
        });
        $('#btnRecalc').on('click', function () { draw(); });

        /* ---------- template packing list */
        $('.btnTpl').on('click', function () {
            if (!S.mats.length) { msg('Notice', 'Pilih PO terlebih dahulu untuk memuat material.'); return; }
            var h = '';
            $.each(S.mats, function (i, m) {
                if (m.kg <= 0) { return; }
                h += '<tr><td>' + esc(m.nm_barang) + '</td>' +
                    '<td><input type="number" class="form-control text-center ccin" data-id="' + esc(m.id_po_detail) + '" value="1" min="1" max="500"></td></tr>';
            });
            $('#tplBody').html(h || '<tr><td colspan="3" class="text-muted">Isi Kg Unit ROS dahulu.</td></tr>');
            $('#mdlTpl').modal('show');
        });
        $('#btnTplGo').on('click', function () {
            var q = 'no_po=' + encodeURIComponent($('#po').val()) + '&no_ros=' + encodeURIComponent(INIT.no_ros);
            $('.ccin').each(function () { q += '&cc[' + encodeURIComponent($(this).data('id')) + ']=' + (parseInt(this.value, 10) || 1); });
            window.location.href = siteurl + 'ros/download_template?' + q;
            $('#mdlTpl').modal('hide');
        });

        /* ---------- upload & review packing list */
        $('#btnUpload').on('click', function () {
            var f = $('#plf')[0].files;
            if (!S.mats.length) { msg('Notice', 'Pilih PO terlebih dahulu sebelum upload packing list.'); return; }
            if (!f || !f.length) { msg('Notice', 'Pilih file Excel packing list.'); return; }
            var fd = new FormData();
            fd.append('packing_list', f[0]);
            fd.append('no_po', $('#po').val());
            fd.append('no_ros', INIT.no_ros);
            fd.append('existing_coil_count', 0);
            var btn = $(this).prop('disabled', true);
            $.ajax({ url: siteurl + 'ros/parse_packing_list', type: 'POST', data: fd, processData: false, contentType: false, dataType: 'json' })
                .done(function (res) {
                    if (res.status != 1) { msg('Gagal', res.msg, 'error'); return; }
                    review(res.coils, res.file);
                })
                .fail(function () { msg('Error', 'Gagal membaca file.', 'error'); })
                .always(function () { btn.prop('disabled', false); });
        });

        function review(coils, fname) {
            parsed = coils;
            var kgRos = 0, nw = 0, n = 0, ok = 0, rows = '';
            $.each(S.mats, function (i, m) { kgRos += m.kg; });
            $.each(coils, function (i, c) {
                if (c.is_mother) { return; }
                n++; nw += Number(c.net_weight) || 0;
                if (c.id_po_detail) { ok++; }
                rows += '<tr><td class="nw">' + esc(c.coil_no) + '</td><td>' + esc(c.original_name || c.nm_alias || '-') + '</td>' +
                    '<td class="num">' + fmt(c.net_weight, 2) + '</td><td class="num">' + fmt(c.gross_weight, 2) + '</td><td class="num">' + fmt(c.length_m, 2) + '</td>' +
                    '<td>' + esc(c.pack_no || '-') + '</td>' + (S.lokal ? '' : '<td class="num">' + (c.qty_sheet_do ? fmt(c.qty_sheet_do, 0) : '-') + '</td>') + '<td>' + (c.is_baby ? '<span class="label label-warning">baby</span>' : '-') + '</td>' +
                    '<td>' + (c.id_po_detail ? '<span class="label label-success">Matched</span>' : '<span class="label label-danger">Not Match</span>') + '</td></tr>';
            });
            var cocokKg = Math.abs(nw - kgRos) < 0.01, semua = ok === n;
            var h = '<div class="' + (cocokKg ? 'ros-ok' : 'ros-warn') + '"><b>Total Net Weight Excel:</b> ' + fmt(nw, 2) + ' Kg &nbsp; <b>Total Kg Unit ROS:</b> ' + fmt(kgRos, 2) + ' Kg &nbsp; ' +
                (cocokKg ? '<span class="label label-success">Match</span>' : '<span class="label label-danger">Not Match</span>') + '</div>';
            if (!cocokKg) { h += '<div class="ros-note">Total Net Weight Excel harus sama dengan total Kg Unit ROS. Perbaiki file (atau Kg Unit ROS) lalu upload ulang.</div>'; }
            if (!semua) { h += '<div class="ros-note">Ada coil yang Original Name-nya tidak cocok dengan material PO. Samakan dengan nama di template lalu upload ulang.</div>'; }
            h += '<small>File ' + esc(fname) + ': ' + n + ' coil terbaca, ' + ok + ' cocok dengan material PO, ' + (n - ok) + ' tidak cocok.</small>' +
                '<div class="table-responsive" style="max-height:420px;overflow:auto"><table class="table table-bordered table-condensed"><thead><tr><th>Coil No.</th><th>Original Name</th>' +
                '<th class="num">N.W.</th><th class="num">G.W.</th><th class="num">Length</th><th>Pack/Pallet</th>' + (S.lokal ? '' : '<th class="num">Qty Sheet (DO)</th>') + '<th>Baby</th><th>Status</th></tr></thead><tbody>' + rows + '</tbody></table></div>';
            $('#revBody').html(h);
            $('#btnRevOk').prop('disabled', !(cocokKg && semua));
            $('#mdlRev').modal('show');
        }

        $('#btnRevOk').on('click', function () {
            S.coils = parsed.filter(function (c) { return !c.is_mother && c.id_po_detail; });
            syncKgFromCoils();
            $('#mdlRev').modal('hide');
            $('#plf').val('');
            drawMats(); draw(); drawCoils();
            swal({ title: 'Berhasil', text: S.coils.length + ' coil dipakai. Klik Save Draft untuk menyimpan.', type: 'success', timer: 2500 });
        });

        function drawCoils() {
            if (!S.coils.length) {
                $('#coilw').html('<div class="ros-note">Belum ada coil. Unduh template, isi, lalu upload packing list (Excel).</div>');
                return;
            }
            var nama = {};
            $.each(S.mats, function (i, m) { nama[m.id_po_detail] = m.nm_barang; });
            var nw = 0, gw = 0, h = '';
            $.each(S.coils, function (i, c) {
                nw += Number(c.net_weight) || 0; gw += Number(c.gross_weight) || 0;
                h += '<tr><td>' + (i + 1) + '</td><td>' + esc(nama[c.id_po_detail] || c.nm_alias) + '</td><td class="nw">' + esc(c.coil_no) + '</td>' +
                    '<td class="num">' + fmt(c.net_weight, 2) + '</td><td class="num">' + fmt(c.gross_weight, 2) + '</td><td class="num">' + fmt(c.length_m, 2) + '</td>' +
                    '<td>' + esc(c.bpm) + '</td><td>' + esc(c.pack_no || '-') + '</td>' + (S.lokal ? '' : '<td class="num">' + (c.qty_sheet_do ? fmt(c.qty_sheet_do, 0) : '-') + '</td>') + '<td>' + (c.is_baby ? 'Y (' + esc(c.parent_coil_no) + ')' : 'N') + '</td></tr>';
            });
            $('#coilw').html('<h4 style="margin:6px 0">Coil Detail per Material &mdash; ' + S.coils.length + ' coil ' +
                '<button type="button" class="btn btn-xs btn-danger" id="btnClearCoil"><i class="fa fa-trash"></i> Hapus semua coil</button></h4>' +
                '<div class="table-responsive" style="max-height:420px;overflow:auto"><table class="table table-bordered table-condensed"><thead><tr><th>No</th><th>Material</th><th>Coil No.</th>' +
                '<th class="num">N.W. (Kg)</th><th class="num">G.W. (Kg)</th><th class="num">Length (M)</th><th>BPM</th><th>Pack/Pallet</th>' + (S.lokal ? '' : '<th class="num">Qty Sheet (DO)</th>') + '<th>Baby</th></tr></thead><tbody>' + h +
                '</tbody><tfoot><tr><td colspan="4"><b>Total</b></td><td class="num"><b>' + fmt(nw, 2) + '</b></td><td class="num"><b>' + fmt(gw, 2) + '</b></td><td colspan="' + (S.lokal ? 4 : 5) + '"></td></tr></tfoot></table></div>' +
                (S.lokal ? '<div id="sjw" style="margin-top:14px"></div>' : ''));
            drawSJ();
        }

        /* ---------- Surat Jalan Supplier (PO Lokal): teks bebas, boleh lebih dari satu, wajib minimal satu */
        function drawSJ() {
            var w = $('#sjw'); if (!w.length) { return; }
            if (!S.sj.length) { S.sj = ['']; }
            var h = '<h4 style="margin:6px 0">Surat Jalan Supplier <span class="text-red">*</span></h4>';
            $.each(S.sj, function (i, v) {
                h += '<div class="input-group" style="max-width:380px;margin-bottom:6px"><input type="text" class="form-control sji" data-i="' + i + '" value="' + esc(v) + '" placeholder="No. Surat Jalan Supplier">' +
                    '<span class="input-group-btn"><button type="button" class="btn btn-danger sjd" data-i="' + i + '"' + (S.sj.length < 2 ? ' disabled' : '') + '><i class="fa fa-times"></i></button></span></div>';
            });
            h += '<button type="button" class="btn btn-sm btn-default" id="sja"><i class="fa fa-plus"></i> Tambah Surat Jalan</button>' +
                '<small class="text-muted" style="display:block;margin-top:4px"><b>Wajib diisi minimal satu.</b> Ketik nomor surat jalan dari supplier (teks bebas). Satu pengiriman bisa memiliki lebih dari satu surat jalan.</small>';
            w.html(h);
        }
        $(document).on('input', '.sji', function () { S.sj[$(this).data('i')] = this.value; });
        $(document).on('click', '.sjd', function () { S.sj.splice($(this).data('i'), 1); drawSJ(); });
        $(document).on('click', '#sja', function () { S.sj.push(''); drawSJ(); });
        $(document).on('click', '#btnClearCoil', function () {
            swal({ title: 'Hapus semua coil?', text: 'Data coil dari packing list akan dikosongkan (Kg Unit ROS bisa diisi manual lagi).', type: 'warning', showCancelButton: true, confirmButtonText: 'Ya', cancelButtonText: 'Batal' }, function () {
                S.coils = []; drawMats(); draw(); drawCoils();
            });
        });

        /* ---------- simpan */
        $('#btnSave').on('click', function () {
            if (!$('#sup').val()) { msg('Notice', 'Supplier wajib dipilih.'); return; }
            if (!S.poLoaded) { msg('PO belum dipilih', 'Pilih PO sesuai packing list (PO ber-DP harus sudah dibayar DP-nya).'); return; }
            if (!S.lokal && num($('#kurs').val()) <= 0) { msg('Notice', 'PIB Exchange Rate wajib diisi.'); return; }
            if (!S.lokal && num($('#nw').val()) <= 0) { msg('Notice', 'Total Net KG PIB wajib diisi.'); return; }
            if (!S.mats.some(function (m) { return m.kg > 0; })) { msg('Notice', 'Isi Kg Unit ROS minimal untuk satu material.'); return; }
            var lebih = S.mats.filter(function (m) { return m.kg > m.sisa_kg + 0.01; })[0];
            if (lebih) { msg('Notice', 'Kg ' + (lebih.nm_barang) + ' melebihi sisa PO (' + fmt(lebih.sisa_kg, 2) + ' Kg).'); return; }
            var sjOk = S.sj.map(function (x) { return $.trim(x); }).filter(function (x) { return x !== ''; });
            if (S.lokal && S.coils.length && !sjOk.length) { msg('Surat Jalan Supplier wajib diisi', 'PO Lokal: isi minimal satu Surat Jalan Supplier setelah packing list diupload.'); return; }

            swal({
                title: 'Simpan ROS?', text: 'Data ROS akan disimpan sebagai Draft.', type: 'warning',
                showCancelButton: true, confirmButtonText: 'Ya, simpan', cancelButtonText: 'Batal', closeOnConfirm: false, showLoaderOnConfirm: true
            }, function () {
                var fd = new FormData($('#frmRos')[0]);
                $.each(S.mats, function (i, m) {
                    fd.append('mats[' + m.id_po_detail + '][kg]', m.kg);
                    fd.append('mats[' + m.id_po_detail + '][ls_yn]', m.ls_yn);
                });
                $.each(S.others, function (i, o) {
                    fd.append('others[' + i + '][no_ref]', o.no_ref);
                    fd.append('others[' + i + '][ket]', o.ket);
                    fd.append('others[' + i + '][nilai]', num(o.nilai));
                });
                $.each(S.sj, function (i, x) { if ($.trim(x) !== '') { fd.append('sj[]', $.trim(x)); } });
                fd.append('coils_json', JSON.stringify(S.coils));
                $.ajax({ url: siteurl + 'ros/save_ros', type: 'POST', data: fd, processData: false, contentType: false, dataType: 'json' })
                    .done(function (res) {
                        if (res.status == 1) {
                            swal({ title: 'Berhasil', text: res.msg, type: 'success' }, function () { window.location.href = siteurl + 'ros/view/' + encodeURIComponent(res.id); });
                        } else {
                            swal({ title: 'Gagal', text: res.msg, type: 'error' });
                        }
                    })
                    .fail(function () { swal({ title: 'Error', text: 'Terjadi kesalahan saat menyimpan.', type: 'error' }); });
            });
        });

        /* ---------- mulai */
        mode(); drawOth(); drawCoils(); draw();
        if (INIT.id_supplier) { loadPO(INIT.no_po); }
    });
</script>
