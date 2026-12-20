<?php
/* Form Incoming Based on ROS (satu langkah) - mengikuti form() incoming di mockup specs/ui-mockup/assets/ros.js (update 15 Des 2026) */
$e = function ($x) {
    return htmlspecialchars((string) $x);
};
$draft = in_array($ros['status_incoming'], ['saved', 'submitted'], true);
$lokal = ($ros['tipe_po'] ?? 'Import') === 'Lokal';
$init = array_map(function ($c) {
    $s = $c['sheet'];
    return [
        'id' => (string) $c['id'], 'coil_no' => $c['coil_no'], 'pack' => ($c['pack_no'] !== '' && $c['pack_no'] !== null) ? $c['pack_no'] : '(tanpa pack)',
        'mat' => $c['nm_material'], 'nw' => (float) $c['net_weight'], 'gw' => (float) $c['gross_weight'], 'len' => (float) $c['length_m'],
        'baby' => (int) $c['is_baby'], 'id_gudang' => (int) $c['id_gudang'], 'status_qc' => $c['status_qc'] ?: 'OK',
        'lot_no' => (string) $c['lot_no'], 'id_customer' => (string) $c['id_customer'],
        'sheet' => $s ? ['kg' => $s['kg'], 'hitung' => $s['hitung'], 'th' => (float) $c['thickness'], 'w' => (float) $c['po_width'], 'l' => (float) $c['po_panjang'], 'dens' => (float) $c['density'] ?: 7.85] : null,
        'qty_sheet_do' => $c['qty_sheet_do'] !== null ? (int) $c['qty_sheet_do'] : null,
        'qty_sheet' => $c['qty_sheet'] !== null ? (int) $c['qty_sheet'] : null,
        'sheet_note' => (string) $c['sheet_note'],
    ];
}, $coils);
?>
<style>
    .ros-sum { display: flex; flex-wrap: wrap; gap: 10px; margin-bottom: 14px; }
    .ros-sum > div { flex: 1 1 170px; background: #fff; border: 1px solid #e3eaf0; border-top: 3px solid #3c8dbc; border-radius: 3px; padding: 8px 12px; }
    .ros-sum small { display: block; color: #777; font-size: 12px; }
    .ros-sum b { font-size: 17px; }
    .ros-sum .g { border-top-color: #00a65a; } .ros-sum .y { border-top-color: #f39c12; } .ros-sum .p { border-top-color: #605ca8; }
    .ros-step { border: 1px solid #e3eaf0; border-radius: 3px; margin: 14px 0; background: #fff; }
    .ros-step-h { padding: 9px 14px; background: #f4f8fb; border-bottom: 1px solid #e3eaf0; font-weight: 700; color: #2a6496; font-size: 15px; }
    .ros-step-h small { font-weight: 400; color: #888; float: right; margin-top: 3px; }
    .ros-step-b { padding: 12px 14px; }
    .ros-bar { position: sticky; bottom: 0; background: #fff; border-top: 1px solid #ddd; padding: 10px 14px; margin: 14px -10px -10px; z-index: 5; }
    .num { text-align: right; white-space: nowrap; }
    .ros-g3 { background: #e6f6ec !important; color: #000 !important; }
</style>

<div class="box box-primary">
    <div class="box-header with-border">
        <h3 class="box-title"><?= $draft ? 'Edit Draft Incoming' : 'Incoming Based on ROS' ?> - <?= $e($ros['id']) ?> <small>(<?= $lokal ? 'PO Lokal' : 'PO Import' ?>)</small></h3>
    </div>
    <div class="box-body">
        <?php if ($ros['note_rev'] ?? '') : ?>
            <div class="alert alert-warning"><b>Catatan revisi:</b> <?= nl2br($e($ros['note_rev'])) ?></div>
        <?php endif; ?>

        <div class="ros-sum" id="isum"></div>

        <form id="frmInc" onsubmit="return false;" autocomplete="off">
            <input type="hidden" name="no_ros" value="<?= $e($ros['id']) ?>">
            <div class="ros-step">
                <div class="ros-step-h">Informasi ROS <small>packing list otomatis tertarik dari ROS</small></div>
                <div class="ros-step-b">
                    <div class="row">
                        <div class="col-md-4 form-group"><label>Supplier</label><input class="form-control" readonly value="<?= $e($ros['nm_supplier']) ?>"></div>
                        <div class="col-md-4 form-group"><label>No. PO</label><input class="form-control" readonly value="<?= $e($ros['no_po']) ?>"></div>
                        <div class="col-md-4 form-group"><label>No. ROS</label><input class="form-control" readonly value="<?= $e($ros['id']) ?>">
                            <small class="text-muted">ROS Closed <?= $ros['closed_date'] ? date('d M Y', strtotime($ros['closed_date'])) : '-' ?></small></div>
                    </div>
                    <?php if ($lokal) : ?>
                    <div class="row">
                        <div class="col-md-12 form-group"><label>Surat Jalan Supplier</label><input class="form-control" readonly value="<?= $e(trim((string) ($ros['no_sj_supplier'] ?? '')) !== '' ? $ros['no_sj_supplier'] : '-') ?>">
                            <small class="text-muted">diisi di ROS</small></div>
                    </div>
                    <?php endif; ?>
                    <div class="row">
                        <div class="col-md-4 form-group"><label>Receipt Date <span class="text-danger">*</span></label>
                            <input type="date" name="tgl_incoming" id="tgl" class="form-control" max="<?= date('Y-m-d') ?>" value="<?= $e(($ros['tgl_incoming'] ?? '') ?: date('Y-m-d')) ?>">
                            <small class="text-muted">Tanggal stok masuk dan jurnal.</small></div>
                        <div class="col-md-8 form-group"><label>Upload Document</label>
                            <input type="file" name="file_incoming" class="form-control" accept=".pdf,.jpg,.jpeg,.png,.xls,.xlsx,.doc,.docx">
                            <small class="text-muted"><?= ($ros['file_incoming'] ?? '') ? 'Tersimpan: <a href="' . base_url($ros['file_incoming']) . '" target="_blank">lihat dokumen</a>' : 'Opsional: surat jalan / foto penerimaan' ?></small></div>
                    </div>
                </div>
            </div>

            <div class="ros-step">
                <div class="ros-step-h"><span class="label label-primary">1</span> Gudang Tujuan dan Nomor Lot per Pack <small>keduanya wajib diisi sebelum Submit</small></div>
                <div class="ros-step-b">
                    <div style="margin-bottom:10px"><b>Assign All to Warehouse:</b>
                        <?php foreach ($gudang as $g) : ?>
                            <label style="margin-left:14px;font-weight:400"><input type="radio" name="all" class="gAll" value="<?= (int) $g['id_gudang'] ?>"> <?= $e($g['nama_gudang']) ?></label>
                        <?php endforeach; ?>
                    </div>
                    <div class="table-responsive" id="packw"></div>
                    <div class="text-muted" style="margin-top:6px">Klik <b>Detail</b> untuk melihat isi pack/pallet dan mengubah <b>Status QC</b> (OK / NG).
                        Isi pack NG tetap dicatat di stok (Gudang NCR) tetapi tidak dihitung sebagai qty PO diterima. <b>Customer</b> boleh dikosongkan (stok umum).</div>
                </div>
            </div>

            <div class="ros-step" id="stepSheet" style="display:none">
                <div class="ros-step-h"><span class="label label-primary">2</span> <?= $lokal ? 'Input Qty Sheet per Palet <small>diisi saat Incoming (tidak ada di template packing list)</small>' : 'Konversi Qty Sheet per Palet <small>lembar tertumpuk dalam palet, tidak dihitung fisik</small>' ?></div>
                <div class="ros-step-b table-responsive">
                    <div id="sht"></div>
                    <div class="text-muted" style="margin-top:6px"><b>Kg per lembar</b> = tebal x lebar x panjang x density / 1.000.000. Hasil hitung dibulatkan ke bilangan <b>terdekat</b>.
                        <?= $lokal ? '<b>Qty Sheet diisi manual</b> per palet (lihat Surat Jalan Supplier / hitung fisik); kolom Hitungan hanya pembanding.' : 'Qty diterima mengikuti <b>Qty DO</b> supplier bila ada.' ?> Toleransi terhadap hitungan: 1 lembar atau 1% (mana yang lebih besar); di luar toleransi wajib isi alasan.
                        Nilai persediaan, jurnal, dan qty PO tetap memakai <b>Kg</b>.</div>
                </div>
            </div>

            <div class="ros-bar">
                <a class="btn btn-default" href="<?= base_url('incoming_from_ros') ?>"><i class="fa fa-arrow-left"></i> Back</a>
                <button type="button" class="btn btn-primary" id="btnDraft"><i class="fa fa-save"></i> Save Draft</button>
                <button type="button" class="btn btn-success" id="btnSubmit"><i class="fa fa-check"></i> Submit</button>
            </div>
        </form>
    </div>
</div>

<div class="modal fade" id="mdlPack" tabindex="-1">
    <div class="modal-dialog modal-lg">
        <div class="modal-content">
            <div class="modal-header"><button type="button" class="close" data-dismiss="modal">&times;</button><h4 class="modal-title" id="packTitle">Pack Detail</h4></div>
            <div class="modal-body table-responsive" id="packBody"></div>
            <div class="modal-footer"><button type="button" class="btn btn-default" data-dismiss="modal">Tutup</button></div>
        </div>
    </div>
</div>

<div class="modal fade" id="mdlKonf" tabindex="-1">
    <div class="modal-dialog modal-lg">
        <div class="modal-content">
            <div class="modal-header"><button type="button" class="close" data-dismiss="modal">&times;</button><h4 class="modal-title">Konfirmasi Submit Incoming - <?= $e($ros['id']) ?></h4></div>
            <div class="modal-body" id="konfBody"></div>
            <div class="modal-footer">
                <button type="button" class="btn btn-default" data-dismiss="modal"><i class="fa fa-arrow-left"></i> Periksa lagi</button>
                <button type="button" class="btn btn-success" id="btnYa"><i class="fa fa-check"></i> Ya, Submit</button>
            </div>
        </div>
    </div>
</div>

<script>
    $(function () {
        var C = <?= json_encode($init) ?>;
        var G = <?= json_encode(array_map(function ($g) { return ['id' => (int) $g['id_gudang'], 'nm' => $g['nama_gudang']]; }, $gudang)) ?>;
        var CU = <?= json_encode(array_map(function ($c) { return ['id' => $c['id_customer'], 'nm' => trim($c['name_customer'])]; }, $customer)) ?>;
        var ROS = { id: <?= json_encode($ros['id']) ?>, po: <?= json_encode($ros['no_po']) ?>, sup: <?= json_encode($ros['nm_supplier']) ?> };
        function fmt(v, d) { return (Number(v) || 0).toLocaleString('en-US', { minimumFractionDigits: d || 0, maximumFractionDigits: d || 0 }); }
        function esc(s) { return $('<div>').text(s == null ? '' : String(s)).html(); }
        function custNm(id) { var x = CU.filter(function (c) { return c.id === id; })[0]; return x ? x.nm : ''; }
        function gudNm(id) { var x = G.filter(function (g) { return g.id === id; })[0]; return x ? x.nm : ''; }
        var adaSheet = C.some(function (c) { return c.sheet; });
        var LOK = <?= $lokal ? 'true' : 'false' ?>; /* PO Lokal: Qty Sheet diinput manual di Incoming, tanpa Qty DO */

        /* Sheet: mockup sheetIsi / sheetTol / sheetLuar */
        function bulat(c) { return Math.round(c.sheet.hitung); }
        function tol(c) { return Math.max(1, bulat(c) * 0.01); }
        function luar(c) { return c.sheet && c.qty_sheet > 0 && Math.abs(c.qty_sheet - bulat(c)) > tol(c); }
        $.each(C, function (i, c) { if (!LOK && c.sheet && c.qty_sheet == null) { c.qty_sheet = c.qty_sheet_do || bulat(c); } });
        function totSheet(list) { var t = 0; $.each(list, function (i, c) { t += c.sheet ? (+c.qty_sheet || 0) : 0; }); return t; }

        function packs() {
            var p = {}, keys = [];
            $.each(C, function (i, c) {
                if (!p[c.pack]) { p[c.pack] = { code: c.pack, coils: [], nw: 0, gw: 0, mats: {}, sheet: 0 }; keys.push(c.pack); }
                p[c.pack].coils.push(c); p[c.pack].nw += c.nw; p[c.pack].gw += c.gw; p[c.pack].mats[c.mat] = 1; p[c.pack].sheet += c.sheet ? (+c.qty_sheet || 0) : 0;
            });
            keys.sort();
            return $.map(keys, function (k) {
                var x = p[k];
                x.lot = x.coils.every(function (c) { return c.lot_no; }) ? x.coils[0].lot_no : '';
                x.cust = x.coils[0].id_customer || '';
                return x;
            });
        }
        // Label "Pack / Coil No.": bila Coil No. kosong tampil Pack saja
        function pc(c) { return c.coil_no ? c.pack + ' / ' + c.coil_no : c.pack; }
        function nPack(list) { var x = {}; $.each(list, function (i, c) { x[c.pack] = 1; }); return Object.keys(x).length; }
        function isum() {
            var ps = packs(), g = ps.filter(function (p) { return p.coils.every(function (c) { return c.id_gudang > 0; }); }).length,
                l = ps.filter(function (p) { return p.lot; }).length, ng = C.filter(function (c) { return c.status_qc === 'NG'; }).length, nw = 0;
            $.each(C, function (i, c) { nw += c.nw; });
            var k = [['Pack', ps.length, ''], ['Total N.W. (Kg)', fmt(nw, 2), 'p'], ['Gudang terisi', g + ' / ' + ps.length + ' pack', g === ps.length ? 'g' : 'y'],
                ['Nomor Lot terisi', l + ' / ' + ps.length + ' pack', l === ps.length ? 'g' : 'y'], ['Pack/Pallet QC NG', ng, ng ? 'y' : '']];
            if (adaSheet) { k.push(['Total Lembar (Sheet)', fmt(totSheet(C)), 'g']); }
            $('#isum').html(k.map(function (x) { return '<div class="' + x[2] + '"><small>' + x[0] + '</small><b>' + x[1] + '</b></div>'; }).join(''));
        }
        function draw() {
            var h = '<table class="table table-bordered table-condensed"><thead><tr><th>No</th><th>Pack/Pallet</th><th>Materials</th>' +
                '<th class="num">Total N.W. (Kg)</th><th class="num">Total G.W. (Kg)</th><th>Status QC</th><th>Detail</th><th style="min-width:170px">Nomor Lot *</th>' +
                '<th style="min-width:200px">Customer</th><th class="ros-g3" style="min-width:190px">Dest. Warehouse *</th></tr></thead><tbody>';
            $.each(packs(), function (i, p) {
                var gs = {}, ng = 0;
                $.each(p.coils, function (j, c) { gs[c.id_gudang] = 1; if (c.status_qc === 'NG') { ng++; } });
                var one = Object.keys(gs).length === 1 ? +Object.keys(gs)[0] : -1;
                var sel = '<select class="form-control input-sm gsel" data-pack="' + esc(p.code) + '"><option value="">-- Pilih Gudang --</option>' +
                    $.map(G, function (g) { return '<option value="' + g.id + '"' + (one === g.id ? ' selected' : '') + '>' + esc(g.nm) + '</option>'; }).join('') + '</select>' +
                    (one === -1 ? '<small class="text-orange">isi pack/pallet ini beda gudang</small>' : '');
                var cs = '<select class="form-control input-sm csel" data-pack="' + esc(p.code) + '"><option value="">-- Tanpa Customer --</option>' +
                    $.map(CU, function (c) { return '<option value="' + esc(c.id) + '"' + (c.id === p.cust ? ' selected' : '') + '>' + esc(c.nm) + '</option>'; }).join('') + '</select>';
                h += '<tr><td>' + (i + 1) + '</td><td><b>' + esc(p.code) + '</b></td><td>' + $.map(Object.keys(p.mats), esc).join('<br>') + '</td>' +
                    '<td class="num">' + fmt(p.nw, 2) + '</td><td class="num">' + fmt(p.gw, 2) + '</td>' +
                    '<td><span class="label label-success">OK ' + (p.coils.length - ng) + '</span>' + (ng ? ' <span class="label label-danger">NG ' + ng + '</span>' : '') + '</td>' +
                    '<td><button type="button" class="btn btn-xs btn-info btnPk" data-pack="' + esc(p.code) + '">Detail</button></td>' +
                    '<td><input type="text" class="form-control input-sm lotin" maxlength="50" placeholder="Ketik Nomor Lot" data-pack="' + esc(p.code) + '" value="' + esc(p.lot) + '"></td>' +
                    '<td>' + cs + '</td><td>' + sel + '</td></tr>';
            });
            $('#packw').html(h + '</tbody></table>');
            if ($.fn.select2) { $('#packw .csel').select2({ width: '100%', placeholder: '-- Tanpa Customer --' }); } // kotak pencarian nama customer
            isum();
        }
        function tanda(c) {
            if (luar(c)) { var d = c.qty_sheet - bulat(c); return '<span class="label label-danger">Selisih ' + (d > 0 ? '+' : '') + fmt(d) + '</span>'; }
            return c.qty_sheet > 0 ? '<span class="label label-success">Sesuai</span>' : '<span class="label label-warning">Belum diisi</span>';
        }
        function sheetTable() {
            if (!adaSheet) { return; }
            $('#stepSheet').show();
            var h = '<table class="table table-bordered table-condensed"><thead><tr><th>Pack/Pallet</th><th>Material</th><th class="num">N.W. (Kg)</th><th class="num">Kg / lembar</th>' +
                '<th class="num">Hitungan</th>' + (LOK ? '' : '<th>Qty DO</th>') + '<th>Qty Sheet diterima *</th><th>Cek</th></tr></thead><tbody>';
            $.each(C, function (i, c) {
                if (!c.sheet) { return; }
                h += '<tr><td style="white-space:nowrap">' + esc(pc(c)) + '</td><td>' + esc(c.mat) + '<br><small>' + c.sheet.th + ' x ' + c.sheet.w + ' x ' + c.sheet.l + ' mm, density ' + c.sheet.dens + '</small></td>' +
                    '<td class="num">' + fmt(c.nw, 2) + '</td><td class="num">' + fmt(c.sheet.kg, 4) + '</td><td class="num"><b>' + fmt(bulat(c)) + '</b><br><small>' + fmt(c.sheet.hitung, 2) + '</small></td>' +
                    (LOK ? '' : '<td><input type="number" min="0" step="1" class="form-control input-sm shdo" data-i="' + i + '" value="' + (c.qty_sheet_do || '') + '" style="width:90px;text-align:right"></td>') +
                    '<td><input type="number" min="0" step="1" class="form-control input-sm shqt" data-i="' + i + '" value="' + (c.qty_sheet || '') + '" style="width:100px;text-align:right"></td>' +
                    '<td><span class="shck" data-i="' + i + '">' + tanda(c) + '</span><input type="text" class="form-control input-sm shnt" data-i="' + i + '" maxlength="255" value="' + esc(c.sheet_note) + '" placeholder="Alasan selisih (wajib)" style="margin-top:4px;min-width:190px' + (luar(c) ? '' : ';display:none') + '"></td></tr>';
            });
            $('#sht').html(h + '</tbody></table>');
        }
        function segar(i) {
            var c = C[i];
            $('.shck[data-i="' + i + '"]').html(tanda(c));
            $('.shnt[data-i="' + i + '"]').toggle(luar(c));
            isum();
        }
        function bul(v) { var n = Math.round(+v); return n > 0 ? n : 0; }

        $(document).on('change', '.gAll', function () { var v = +this.value; $.each(C, function (i, c) { c.id_gudang = v; }); draw(); });
        $(document).on('change', '.gsel', function () {
            var pk = String($(this).data('pack')), v = +this.value || 0;
            $.each(C, function (i, c) { if (c.pack === pk) { c.id_gudang = v; } });
            $('.gAll').prop('checked', false); draw();
        });
        $(document).on('input', '.lotin', function () { var pk = String($(this).data('pack')), v = $.trim(this.value); $.each(C, function (i, c) { if (c.pack === pk) { c.lot_no = v; } }); isum(); });
        $(document).on('change', '.csel', function () { var pk = String($(this).data('pack')), v = this.value; $.each(C, function (i, c) { if (c.pack === pk) { c.id_customer = v; } }); });
        $(document).on('input', '.shdo', function () {
            var i = +$(this).data('i'), c = C[i];
            c.qty_sheet_do = bul(this.value) || null;
            c.qty_sheet = c.qty_sheet_do || bulat(c);
            $('.shqt[data-i="' + i + '"]').val(c.qty_sheet); segar(i);
        });
        $(document).on('input', '.shqt', function () { var i = +$(this).data('i'); C[i].qty_sheet = bul(this.value); segar(i); });
        $(document).on('input', '.shnt', function () { C[+$(this).data('i')].sheet_note = this.value; });
        $(document).on('click', '.btnPk', function () {
            var pk = String($(this).data('pack')), h = '<table class="table table-bordered table-condensed"><thead><tr><th>No</th><th>Material</th>' +
                '<th class="num">N.W. (Kg)</th><th class="num">G.W. (Kg)</th><th class="num">Length (M)</th><th width="110">Status QC</th></tr></thead><tbody>', n = 0;
            $.each(C, function (i, c) {
                if (c.pack !== pk) { return; }
                n++;
                h += '<tr><td>' + n + '</td><td>' + esc(c.mat) + '</td>' +
                    '<td class="num">' + fmt(c.nw, 2) + '</td><td class="num">' + fmt(c.gw, 2) + '</td><td class="num">' + fmt(c.len, 2) + '</td>' +
                    '<td><select class="form-control input-sm qcsel" data-id="' + esc(c.id) + '"><option' + (c.status_qc === 'OK' ? ' selected' : '') + '>OK</option>' +
                    '<option' + (c.status_qc === 'NG' ? ' selected' : '') + '>NG</option></select></td></tr>';
            });
            $('#packTitle').text('Pack Detail - ' + pk);
            $('#packBody').html(h + '</tbody></table>');
            $('#mdlPack').modal('show');
        });
        $(document).on('change', '.qcsel', function () { var id = String($(this).data('id')), v = this.value; $.each(C, function (i, c) { if (c.id === id) { c.status_qc = v; } }); });
        $('#mdlPack').on('hidden.bs.modal', draw);

        /* Pemeriksaan wajib sebelum Submit (mockup belumLengkap) */
        function belumLengkap() {
            if (!$('#tgl').val()) { return 'Receipt Date wajib diisi.'; }
            if (C.some(function (c) { return !(c.id_gudang > 0); })) { return 'Semua pack harus dipilih gudang tujuannya.'; }
            if (C.some(function (c) { return c.sheet && !(c.qty_sheet > 0); })) { return 'Qty Sheet diterima wajib diisi untuk semua palet.'; }
            var tanpa = C.filter(function (c) { return luar(c) && !$.trim(c.sheet_note); });
            if (tanpa.length) { return 'Qty Sheet di luar toleransi, isi alasan untuk: ' + tanpa.map(function (c) { return pc(c); }).join(', ') + '.'; }
            var kosong = packs().filter(function (p) { return !p.lot; });
            if (kosong.length) { return 'Nomor Lot belum diisi untuk: ' + kosong.map(function (p) { return p.code; }).join(', ') + '.'; }
            return '';
        }
        function kirim(submit) {
            var fd = new FormData($('#frmInc')[0]);
            fd.append('submit', submit ? '1' : '0');
            fd.append('coils_json', JSON.stringify($.map(C, function (c) {
                return { id: c.id, id_gudang: c.id_gudang, status_qc: c.status_qc, lot_no: c.lot_no, id_customer: c.id_customer,
                    qty_sheet: c.sheet ? c.qty_sheet : null, qty_sheet_do: c.sheet ? c.qty_sheet_do : null, sheet_note: c.sheet_note };
            })));
            return $.ajax({ url: siteurl + 'incoming_from_ros/save', type: 'POST', data: fd, processData: false, contentType: false, dataType: 'json' });
        }
        $('#btnDraft').on('click', function () {
            if (!$('#tgl').val()) { swal({ title: 'Notice', text: 'Receipt Date wajib diisi.', type: 'warning' }); return; }
            if (C.some(function (c) { return !(c.id_gudang > 0); })) { swal({ title: 'Gagal', text: 'Semua pack harus dipilih gudang tujuannya!', type: 'error' }); return; }
            var b = $(this).prop('disabled', true);
            kirim(false).done(function (res) {
                swal({ title: res.status == 1 ? 'Draft Saved!' : 'Gagal', text: res.msg, type: res.status == 1 ? 'success' : 'error' },
                    function () { if (res.status == 1) { window.location.href = siteurl + 'incoming_from_ros/view/' + encodeURIComponent(res.id); } });
            }).fail(function () { swal({ title: 'Error', text: 'Terjadi kesalahan saat menyimpan.', type: 'error' }); })
                .always(function () { b.prop('disabled', false); });
        });

        /* Pop-up konfirmasi: rincian jumlah yang akan masuk ke stok (mockup submit) */
        function konfirmasi() {
            var err = belumLengkap();
            if (err) { swal({ title: 'Belum lengkap', text: err, type: 'error' }); return; }
            var nw = 0, gw = 0, ng = C.filter(function (c) { return c.status_qc === 'NG'; }).length, per = {}, ord = [];
            $.each(C, function (i, c) {
                nw += c.nw; gw += c.gw;
                var g = gudNm(c.id_gudang) || '-';
                if (!per[g]) { per[g] = { packs: {}, nw: 0, sheet: 0 }; ord.push(g); }
                per[g].packs[c.pack] = 1; per[g].nw += c.nw; per[g].sheet += c.sheet ? (+c.qty_sheet || 0) : 0;
            });
            var k = [['Total Pack', nPack(C), ''], ['Total N.W. masuk (Kg)', fmt(nw, 2), 'g'], ['Total G.W. (Kg)', fmt(gw, 2), 'p'], ['Pack/Pallet QC NG', ng, ng ? 'y' : '']];
            if (adaSheet) { k.push(['Total Lembar (Sheet)', fmt(totSheet(C)), 'g']); }
            var h = '<div class="alert alert-warning"><b>Periksa jumlah di bawah ini.</b> Setelah Submit, stok langsung masuk, jurnal incoming terbentuk, dan data <b>tidak dapat diubah atau dibatalkan</b>. ' +
                'Bila ternyata salah, buat <b>Berita Acara</b> untuk perbaikan data.</div>' +
                '<div class="ros-sum">' + k.map(function (x) { return '<div class="' + x[2] + '"><small>' + x[0] + '</small><b>' + x[1] + '</b></div>'; }).join('') + '</div>';
            var lu = C.filter(luar);
            if (lu.length) {
                h += '<div class="alert alert-danger"><b>Qty Sheet di luar toleransi:</b><br>' + lu.map(function (c) {
                    return esc(pc(c)) + ': diterima ' + fmt(c.qty_sheet) + ', hitungan ' + fmt(bulat(c)) + ' (alasan: ' + esc(c.sheet_note) + ')';
                }).join('<br>') + '</div>';
            }
            h += '<p><b>ROS / PO:</b> ' + esc(ROS.id) + ' / ' + esc(ROS.po) + '<br><b>Supplier:</b> ' + esc(ROS.sup) + '<br><b>Receipt Date:</b> ' + esc($('#tgl').val()) + ' (tanggal stok masuk dan jurnal)</p>';
            h += '<h5><b>Per Pack dan Nomor Lot</b></h5><table class="table table-bordered table-condensed"><thead><tr><th>Pack/Pallet</th><th>Material</th><th>Nomor Lot</th><th>Customer</th><th class="num">N.W. (Kg)</th><th class="num">G.W. (Kg)</th>' +
                (adaSheet ? '<th class="num">Qty Sheet</th>' : '') + '</tr></thead><tbody>' + $.map(packs(), function (p) {
                    return '<tr><td><b>' + esc(p.code) + '</b></td><td>' + $.map(Object.keys(p.mats), esc).join(', ') + '</td><td><b>' + esc(p.lot) + '</b></td><td>' + esc(custNm(p.cust) || '-') + '</td>' +
                        '<td class="num">' + fmt(p.nw, 2) + '</td><td class="num">' + fmt(p.gw, 2) + '</td>' + (adaSheet ? '<td class="num">' + (p.sheet ? fmt(p.sheet) : '-') + '</td>' : '') + '</tr>';
                }).join('') + '</tbody></table>';
            h += '<h5><b>Per Gudang Tujuan</b></h5><table class="table table-bordered table-condensed"><thead><tr><th>Gudang</th><th class="num">Pack</th><th class="num">Qty Masuk (Kg)</th>' + (adaSheet ? '<th class="num">Lembar</th>' : '') + '</tr></thead><tbody>' +
                $.map(ord, function (g) { var x = per[g]; return '<tr><td>' + esc(g) + '</td><td class="num">' + Object.keys(x.packs).length + '</td><td class="num">' + fmt(x.nw, 2) + '</td>' + (adaSheet ? '<td class="num">' + (x.sheet ? fmt(x.sheet) : '-') + '</td>' : '') + '</tr>'; }).join('') + '</tbody></table>';
            if (ng) { h += '<div class="text-muted">' + ng + ' pack/pallet berstatus <b>NG</b>: tetap dicatat di stok (Gudang NCR), tetapi tidak dihitung sebagai qty PO yang diterima.</div>'; }
            $('#konfBody').html(h);
            $('#btnYa').html('<i class="fa fa-check"></i> Ya, Submit ' + nPack(C) + ' pack (' + fmt(nw, 2) + ' Kg' + (adaSheet ? ', ' + fmt(totSheet(C)) + ' lembar' : '') + ')');
            $('#mdlKonf').modal('show');
        }
        $('#btnSubmit').on('click', konfirmasi);
        $('#btnYa').on('click', function () {
            var b = $(this).prop('disabled', true);
            kirim(true).done(function (res) {
                $('#mdlKonf').modal('hide');
                swal({ title: res.status == 1 ? 'Incoming Berhasil' : 'Gagal', text: res.msg, type: res.status == 1 ? 'success' : 'error' },
                    function () { if (res.status == 1 || /Draft tersimpan/.test(res.msg || '')) { window.location.href = siteurl + 'incoming_from_ros/view/' + encodeURIComponent(res.id); } });
            }).fail(function () { swal({ title: 'Error', text: 'Terjadi kesalahan saat Submit.', type: 'error' }); })
                .always(function () { b.prop('disabled', false); });
        });

        draw();
        sheetTable();
        isum();
        <?php if (!empty($auto_submit)) : ?>setTimeout(konfirmasi, 300);<?php endif; ?>
    });
</script>
