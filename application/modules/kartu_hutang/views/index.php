<?php
/* Kartu Hutang Supplier - mengikuti mockup specs/ui-mockup/kartu_hutang.html (Tahap 6, 15 Des 2026) */
$e = function ($x) {
    return htmlspecialchars((string) $x);
};
?>
<link rel="stylesheet" href="<?= base_url('assets/plugins/datatables/dataTables.bootstrap.css') ?>">
<link rel="stylesheet" href="<?= base_url('assets/adminlte/plugins/select2/select2.min.css') ?>">
<style>
    .kh-sum { display: flex; flex-wrap: wrap; gap: 10px; margin: 12px 0; }
    .kh-sum > div { flex: 1 1 170px; background: #fff; border: 1px solid #e3eaf0; border-top: 3px solid #3c8dbc; border-radius: 3px; padding: 8px 12px; }
    .kh-sum small { display: block; color: #777; font-size: 12px; }
    .kh-sum b { font-size: 17px; }
    .kh-sum .g { border-top-color: #00a65a; } .kh-sum .y { border-top-color: #f39c12; } .kh-sum .r { border-top-color: #dd4b39; }
    .num { text-align: right; white-space: nowrap; }
</style>

<div class="box box-primary">
    <div class="box-header with-border">
        <h3 class="box-title">Kartu Hutang Supplier</h3>
        <div class="pull-right"><button type="button" class="btn btn-sm btn-success" id="btnXl"><i class="fa fa-file-excel-o"></i> Export Excel</button></div>
    </div>
    <div class="box-body">
        <div class="form-inline">
            <label>Supplier:
                <select id="fSup" class="form-control input-sm" style="min-width:260px">
                    <option value=""></option>
                    <?php foreach ($supplier as $s) : ?>
                        <option value="<?= $e($s['id_supplier']) ?>"><?= $e($s['nm_supplier']) ?></option>
                    <?php endforeach; ?>
                </select>
            </label>
            <label style="margin-left:10px">Status:
                <select id="fSt" class="form-control input-sm">
                    <option value="open"<?= $st_awal === 'open' ? ' selected' : '' ?>>Belum lunas</option>
                    <option value="due"<?= $st_awal === 'due' ? ' selected' : '' ?>>Lewat jatuh tempo</option>
                    <option value="lunas">Lunas</option>
                    <option value="all">Semua</option>
                </select>
            </label>
        </div>
        <div class="kh-sum" id="cards"></div>
        <table id="tbl" class="table table-bordered table-striped" width="100%">
            <thead><tr>
                <th>Supplier</th><th>Invoice</th><th>Tipe / No. PO</th><th>Jatuh Tempo</th><th>Cur</th>
                <th class="num">Hutang</th><th class="num">Sudah Dibayar</th><th class="num">Sedang Diajukan</th><th class="num">Sisa</th><th>Status</th><th>Action</th>
            </tr></thead>
            <tbody></tbody>
        </table>
        <p class="text-muted" style="margin-top:8px">Hutang diakui saat Receive Invoice disimpan. Pembayaran boleh sebagian lewat tombol <b>Ajukan</b> (maksimal sisa hutang, satu pengajuan berjalan per invoice).
            Nilai Rupiah di ringkasan memakai kurs invoice.</p>
    </div>
</div>

<div class="modal fade" id="mdlRw" tabindex="-1"><div class="modal-dialog modal-lg"><div class="modal-content">
    <div class="modal-header"><button type="button" class="close" data-dismiss="modal">&times;</button><h4 class="modal-title" id="rwTtl">Riwayat</h4></div>
    <div class="modal-body" id="rwBody"></div>
    <div class="modal-footer"><button type="button" class="btn btn-default" data-dismiss="modal">Tutup</button></div>
</div></div></div>

<div class="modal fade" id="mdlAj" tabindex="-1"><div class="modal-dialog modal-lg"><div class="modal-content">
    <div class="modal-header"><button type="button" class="close" data-dismiss="modal">&times;</button><h4 class="modal-title" id="ajTtl">Ajukan Pembayaran</h4></div>
    <div class="modal-body" id="ajBody"></div>
    <div class="modal-footer"><button type="button" class="btn btn-default" data-dismiss="modal">Batal</button> <button type="button" class="btn btn-primary" id="ajGo"><i class="fa fa-money"></i> Ajukan Request Payment</button></div>
</div></div></div>

<script src="<?= base_url('assets/plugins/datatables/jquery.dataTables.min.js') ?>"></script>
<script src="<?= base_url('assets/plugins/datatables/dataTables.bootstrap.min.js') ?>"></script>
<script src="<?= base_url('assets/adminlte/plugins/select2/select2.full.min.js') ?>"></script>
<script>
    $(function () {
        function f2(v) { return (Number(v) || 0).toLocaleString('en-US', { minimumFractionDigits: 2, maximumFractionDigits: 2 }); }
        function f0(v) { return (Number(v) || 0).toLocaleString('en-US', { maximumFractionDigits: 0 }); }
        function esc(s) { return $('<div>').text(s == null ? '' : String(s)).html(); }
        function dmy(d) { return d ? d.slice(8, 10) + '-' + d.slice(5, 7) + '-' + d.slice(0, 4) : '-'; }
        var tbl = $('#tbl').DataTable({ ordering: false, pageLength: 25, data: [], columns: [{}, {}, {}, {}, {}, { className: 'num' }, { className: 'num' }, { className: 'num' }, { className: 'num' }, {}, {}] });
        $('#fSup').select2({ placeholder: 'Input nama supplier', allowClear: true, width: '300px' });
        var ST = { open: ['Belum diajukan', 'warning'], partial: ['Dibayar Sebagian', 'info'], waiting_checker: ['Waiting Checker', 'info'], waiting_management: ['Waiting Management', 'primary'],
            waiting_payment: ['Menunggu Pembayaran', 'warning'], rejected: ['Request Ditolak', 'danger'], paid: ['Lunas', 'success'] };
        var cur = null;
        function load() {
            $.post(siteurl + 'kartu_hutang/data', { sup: $('#fSup').val() || '', st: $('#fSt').val() }, function (res) {
                var s = res.sum;
                $('#cards').html([['Invoice', f0(s.n), ''], ['Hutang (Rp)', f0(s.hutang), ''], ['Sudah dibayar (Rp)', f0(s.paid), 'g'], ['Sedang diajukan (Rp)', f0(s.pend), 'y'],
                    ['Sisa hutang (Rp)', f0(s.sisa), ''], ['Lewat jatuh tempo (Rp)', f0(s.lewat), s.lewat ? 'r' : 'g']]
                    .map(function (x) { return '<div class="' + x[2] + '"><small>' + x[0] + '</small><b>' + x[1] + '</b></div>'; }).join(''));
                tbl.clear();
                $.each(res.rows, function (i, r) {
                    var st = ST[r.status] || [r.status, 'default'];
                    var lbl = '<span class="label label-' + st[1] + '">' + st[0] + '</span>';
                    if (r.status === 'rejected' && r.reject_reason) { lbl += '<br><small class="text-red">' + esc(r.reject_reason) + (r.reject_by ? ' (' + esc(r.reject_by) + ')' : '') + '</small>'; }
                    var act = '<button type="button" class="btn btn-xs btn-warning btnRw" data-id="' + esc(r.id) + '" title="Riwayat cicilan"><i class="fa fa-eye"></i></button>';
                    if (res.can_ajukan && r.avail > 0 && r.pend <= 0) { act += ' <button type="button" class="btn btn-xs btn-success btnAj" data-id="' + esc(r.id) + '"><i class="fa fa-money"></i> Ajukan</button>'; }
                    tbl.row.add([esc(r.nm_supplier), '<b>' + esc(r.id) + '</b><br><small>' + esc(r.invoice_no) + '</small>', esc(r.tipe) + '<br><small>' + esc(r.no_po) + '</small>',
                        dmy(r.due) + (r.over ? '<br><small class="text-red">lewat tempo</small>' : ''), esc(r.curr),
                        f2(r.total_invoice), f2(r.paid), f2(r.pend), '<b>' + f2(r.sisa) + '</b>', lbl, '<span style="white-space:nowrap">' + act + '</span>']);
                });
                tbl.draw();
            }, 'json');
        }
        $('#fSup').on('select2:select select2:clear', load);
        $('#fSt').on('change', load);
        $('#btnXl').on('click', function () { window.location.href = siteurl + 'kartu_hutang/export?sup=' + encodeURIComponent($('#fSup').val() || '') + '&st=' + $('#fSt').val(); });
        $(document).on('click', '.btnRw', function () {
            var id = $(this).data('id');
            $('#rwTtl').text('Riwayat Cicilan - ' + id);
            $('#rwBody').html('<i class="fa fa-spinner fa-spin"></i>');
            $('#mdlRw').modal('show');
            $.post(siteurl + 'kartu_hutang/riwayat', { id: id }, function (h) { $('#rwBody').html(h); });
        });
        $(document).on('click', '.btnAj', function () {
            $.post(siteurl + 'kartu_hutang/form_ajukan', { id: $(this).data('id') }, function (r) {
                if (r.status !== 1) { alert(r.pesan); return; }
                cur = r;
                var v = r.inv, b = r.bal;
                var ro = function (l, x) { return '<div class="col-sm-6 form-group"><label>' + l + '</label><input class="form-control input-sm" readonly value="' + esc(x) + '"></div>'; };
                $('#ajTtl').text('Ajukan Pembayaran - ' + v.id);
                $('#ajBody').html('<div class="row">' + ro('Supplier', v.supplier) + ro('No. Invoice', v.no_invoice) + ro('Hutang (' + v.cur + ')', f2(b.hutang)) + ro('Sudah dibayar', f2(b.paid)) +
                    ro('Sisa hutang', f2(b.sisa)) + ro('Jatuh tempo', dmy(v.jatuh_tempo)) +
                    '<div class="col-sm-6 form-group"><label>Nilai yang akan dibayar (' + esc(v.cur) + ') *</label><input id="ajN" class="form-control input-sm" value="' + f2(b.avail) + '"><small class="text-muted">Boleh sebagian, maksimal sisa hutang</small></div>' +
                    '<div class="col-sm-6 form-group"><label>Sisa setelah pembayaran ini</label><input id="ajS" class="form-control input-sm" readonly></div>' +
                    '<div class="col-sm-6 form-group"><label>Tanggal Rencana Bayar *</label><input type="date" id="ajT" class="form-control input-sm" value="' + new Date().toISOString().slice(0, 10) + '"></div>' +
                    '<div class="col-sm-6 form-group"><label>Keperluan *</label><textarea id="ajK" class="form-control input-sm" rows="2">Pembayaran ' + esc(v.tipe + ' ' + v.no_po) + '</textarea></div></div>');
                var hit = function () { var n = Number(String($('#ajN').val()).replace(/,/g, '')) || 0; $('#ajS').val(n > b.avail + 0.001 ? 'Melebihi sisa hutang' : f2(b.sisa - n)); };
                var sepFmt = function () {
                    var el = this, pos = el.selectionStart, old = el.value;
                    var raw = old.replace(/[^0-9.]/g, ''), dot = raw.indexOf('.');
                    if (dot >= 0) { raw = raw.slice(0, dot + 1) + raw.slice(dot + 1).replace(/\./g, '').slice(0, 2); }
                    var ip = (dot >= 0 ? raw.slice(0, dot) : raw).replace(/^0+(?=\d)/, ''), dp = dot >= 0 ? raw.slice(dot) : '';
                    var nv = ip.replace(/\B(?=(\d{3})+(?!\d))/g, ',') + dp;
                    el.value = nv; var np = Math.max(0, pos + nv.length - old.length); try { el.setSelectionRange(np, np); } catch (e) {}
                };
                $('#ajN').on('input', sepFmt);
                $('#ajN').on('input', hit); hit();
                $('#mdlAj').modal('show');
            }, 'json');
        });
        $('#ajGo').on('click', function () {
            var b = cur.bal, n = Number(String($('#ajN').val()).replace(/,/g, '')) || 0;
            if (!(n > 0)) { alert('Nilai yang akan dibayar wajib lebih dari 0.'); return; }
            if (n > b.avail + 0.001) { alert('Nilai tidak boleh melebihi sisa hutang ' + f2(b.avail) + '.'); return; }
            if (!$('#ajT').val() || !$.trim($('#ajK').val())) { alert('Tanggal Rencana Bayar dan Keperluan wajib diisi.'); return; }
            var btn = $(this).prop('disabled', true);
            $.post(siteurl + 'kartu_hutang/save_ajukan', { id: cur.inv.id, nilai: n, tgl_bayar: $('#ajT').val(), keperluan: $('#ajK').val() }, function (r) {
                alert(r.pesan);
                if (r.status === 1) { $('#mdlAj').modal('hide'); load(); }
            }, 'json').always(function () { btn.prop('disabled', false); });
        });
        load();
    });
</script>
