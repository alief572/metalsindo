<style>
    .sv-bar { display: flex; gap: 8px; align-items: flex-end; justify-content: space-between; flex-wrap: wrap; margin-bottom: 10px; }
    .sv-bar label { display: block; font-size: 12px; font-weight: 600; margin-bottom: 3px; }
    .sv-gt { text-align: right; margin-bottom: 6px; font-size: 13px; }
    .sv-gt b { font-size: 15px; margin-left: 6px; }
    #rsv .tbl tfoot td { font-weight: 700; background: #f4f8fb; }
    #rsv .num { text-align: right; white-space: nowrap; }
    .hist-in { color: #2e8b57; font-weight: 700; }
    .linkbtn { background: none; border: 0; color: #2a7ab0; cursor: pointer; text-decoration: underline; padding: 0; }
    .rsv-ng { color: #fff; background: #dd4b39; font-size: 10px; padding: 1px 5px; border-radius: 3px; }
</style>

<div id="rsv">
    <div class="alert alert-info" style="margin-bottom:10px">
        Nilai = berat (Kg) &times; Cost Book per Kg (cost book dari ROS untuk stok hasil Incoming). Purchase Price (Avg) = Total Value &divide; Qty Stock.
        Stok tanpa Cost Book bernilai 0. Saat ini yang tercatat sebagai mutasi hanya transaksi <b>masuk</b>; kolom Keluar disiapkan (0) sampai ada pencatatan keluar.
    </div>
    <div class="box box-primary">
        <div class="box-body">
            <ul class="nav nav-tabs" id="rsvTabs">
                <li class="active"><a href="#" data-tab="RAW">Gudang Raw Material</a></li>
                <li><a href="#" data-tab="FG">Gudang Finish Good</a></li>
                <li><a href="#" data-tab="ASOF">History Per Days</a></li>
                <li><a href="#" data-tab="RANGE">History Periode (Range)</a></li>
            </ul>
            <div style="padding-top:12px">
                <div id="paneLive">
                    <div class="sv-bar">
                        <div><input type="text" id="fm" class="form-control input-sm" placeholder="Search code / material name..." style="width:320px"></div>
                        <div>
                            <button type="button" class="btn btn-sm btn-primary" id="bf"><i class="fa fa-search"></i> Filter</button>
                            <button type="button" class="btn btn-sm btn-default" id="br"><i class="fa fa-refresh"></i> Reset</button>
                            <button type="button" class="btn btn-sm btn-success" id="bx"><i class="fa fa-download"></i> Download Excel</button>
                        </div>
                    </div>
                    <div id="liveTbl"></div>
                </div>
                <div id="paneAsof" style="display:none">
                    <div class="sv-bar">
                        <div style="display:flex;gap:8px;align-items:flex-end;flex-wrap:wrap">
                            <div><label>Search Material</label><input type="text" id="hq" class="form-control input-sm" placeholder="Code / material name..." style="width:240px"></div>
                            <div><label>As of Date</label><input type="date" id="hd" class="form-control input-sm" max="<?= date('Y-m-d') ?>"></div>
                            <div><label>Gudang</label><select id="hg" class="form-control input-sm"><option value="">-- All --</option><option value="RAW">Gudang Raw Material</option><option value="FG">Gudang Finish Good</option></select></div>
                        </div>
                        <div>
                            <button type="button" class="btn btn-primary btn-sm" id="hs"><i class="fa fa-search"></i> Show</button>
                            <button type="button" class="btn btn-default btn-sm" id="hr"><i class="fa fa-refresh"></i> Reset</button>
                            <button type="button" class="btn btn-success btn-sm" id="hx" style="display:none"><i class="fa fa-download"></i> Download Excel</button>
                        </div>
                    </div>
                    <div class="sv-gt">Grand Total:<b id="hgt">&mdash;</b></div>
                    <div id="asofTbl"></div>
                </div>
                <div id="paneRange" style="display:none">
                    <div class="sv-bar">
                        <div style="display:flex;gap:8px;align-items:flex-end;flex-wrap:wrap">
                            <div><label>Search Material</label><input type="text" id="rq" class="form-control input-sm" placeholder="Code / material name..." style="width:220px"></div>
                            <div><label>Dari Tanggal</label><input type="date" id="rf" class="form-control input-sm" value="<?= date('Y-m-01') ?>" max="<?= date('Y-m-d') ?>"></div>
                            <div><label>Sampai Tanggal</label><input type="date" id="rt" class="form-control input-sm" value="<?= date('Y-m-d') ?>" max="<?= date('Y-m-d') ?>"></div>
                            <div><label>Gudang</label><select id="rg" class="form-control input-sm"><option value="">-- All --</option><option value="RAW">Gudang Raw Material</option><option value="FG">Gudang Finish Good</option></select></div>
                        </div>
                        <div>
                            <button type="button" class="btn btn-primary btn-sm" id="rs"><i class="fa fa-search"></i> Show</button>
                            <button type="button" class="btn btn-default btn-sm" id="rr"><i class="fa fa-refresh"></i> Reset</button>
                            <button type="button" class="btn btn-success btn-sm" id="rx" style="display:none"><i class="fa fa-download"></i> Download Excel</button>
                        </div>
                    </div>
                    <div class="sv-gt" id="rgt">Pilih periode lalu klik <b>Show</b></div>
                    <div id="rangeTbl"></div>
                </div>
            </div>
        </div>
    </div>
</div>

<div class="modal fade" id="rsvModal" tabindex="-1" role="dialog">
    <div class="modal-dialog modal-lg" style="width:92%">
        <div class="modal-content">
            <div class="modal-header"><button type="button" class="close" data-dismiss="modal">&times;</button><h4 class="modal-title" id="rsvModalTitle"></h4></div>
            <div class="modal-body" id="rsvModalBody" style="max-height:75vh;overflow:auto"></div>
        </div>
    </div>
</div>

<script>
(function () {
    var NAMA = { RAW: 'Gudang Raw Material', FG: 'Gudang Finish Good' };
    var URL = siteurl + 'report_stock_value/';
    var tab = 'RAW', liveRows = [], asofRows = [], rangeRows = [], asofDate = null, per = null;

    function esc(v) { return String(v == null ? '' : v).replace(/&/g, '&amp;').replace(/</g, '&lt;').replace(/>/g, '&gt;').replace(/"/g, '&quot;'); }
    function n(v, d) { return Number(v || 0).toLocaleString('id-ID', { minimumFractionDigits: d || 0, maximumFractionDigits: d || 0 }); }
    function kg(v) { return n(v, 2); }
    function rp(v) { return n(Math.round(v || 0)); }
    function dmy(s) { var p = String(s || '').split('-'); return p.length === 3 ? p[2] + '/' + p[1] + '/' + p[0] : '-'; }
    function post(act, data, ok) {
        $.ajax({ type: 'POST', url: URL + act, data: data, dataType: 'json', success: function (r) {
            if (r.status !== 1) { alert(r.pesan || 'Gagal memuat data.'); return; }
            ok(r.data);
        }, error: function () { alert('Terjadi kesalahan, coba lagi nanti.'); } });
    }
    function modal(title, html) { $('#rsvModalTitle').text(title); $('#rsvModalBody').html(html); $('#rsvModal').modal('show'); }
    function satuan(g) { return 'pack/pallet'; }

    /* ---------- tab Raw Material / Finish Good ---------- */
    function liveTable(gd, rows) {
        var gt = rows.reduce(function (s, g) { return s + g.nilai; }, 0), fg = gd === 'FG';
        var h = '<div class="table-responsive"><table class="table table-bordered table-striped tbl"><thead><tr class="bg-light-blue"><th width="4%">No</th><th>Material Code</th><th>Material Name</th>' + (fg ? '<th>Bentuk</th>' : '') +
            '<th>Pack/Pallet</th><th class="num">Qty Stock (Kg)</th><th class="num">Purchase Price (Avg)</th><th class="num">Total Value</th><th width="8%">Action</th></tr></thead><tbody>';
        if (!rows.length) { h += '<tr><td colspan="' + (fg ? 9 : 8) + '" class="text-center text-muted">Belum ada stok di ' + esc(NAMA[gd]) + '.</td></tr>'; }
        $.each(rows, function (i, g) {
            h += '<tr><td align="center">' + (i + 1) + '</td><td>' + esc(g.idm) + '</td><td>' + esc(g.nm) + '</td>' + (fg ? '<td align="center">' + esc(g.bentuk) + '</td>' : '') +
                '<td align="center"><button type="button" class="btn btn-sm btn-warning" data-roll="' + i + '">' + g.roll + ' ' + satuan(g) + '</button>' + (g.lembar ? '<br><small>' + n(g.lembar) + ' lembar</small>' : '') + '</td>' +
                '<td class="num">' + kg(g.qty) + '</td><td class="num">' + rp(g.avg) + '</td><td class="num"><b>' + rp(g.nilai) + '</b></td>' +
                '<td align="center"><button type="button" class="btn btn-sm btn-info" data-hist="' + i + '"><i class="fa fa-history"></i> History</button></td></tr>';
        });
        return h + '</tbody><tfoot><tr><td colspan="' + (fg ? 7 : 6) + '" style="text-align:right">GRAND TOTAL ' + esc(NAMA[gd].toUpperCase()) + '</td><td class="num">' + rp(gt) + '</td><td></td></tr></tfoot></table></div>';
    }
    function loadLive() {
        $('#liveTbl').html('<div class="text-muted"><i class="fa fa-spinner fa-spin"></i> Memuat…</div>');
        post('data_live', { gudang: tab, q: $('#fm').val() }, function (rows) {
            liveRows = rows; $('#liveTbl').html(liveTable(tab, rows));
        });
    }

    /* ---------- modal Detail Roll / History ---------- */
    function coilTable(items, withTgl) {
        var h = '<div class="table-responsive"><table class="table table-bordered table-condensed tbl"><thead><tr class="bg-light-blue"><th width="5%">No</th>' + (withTgl ? '<th>Tanggal Masuk</th><th>No. Transaksi</th>' : '') + '<th>No. Coil / Lot</th><th class="num">Net Weight (Kg)</th><th class="num">Length (M)</th><th class="num">Value</th></tr></thead><tbody>';
        $.each(items, function (i, x) {
            h += '<tr><td align="center">' + (i + 1) + '</td>' + (withTgl ? '<td>' + dmy(x.tgl) + '</td><td>' + esc(x.ref) + '</td>' : '') +
                '<td>' + esc(x.lot || '-') + (x.coil ? '<br><small>Coil: ' + esc(x.coil) + (x.sheet ? ', ' + n(x.sheet) + ' lembar' : '') + '</small>' : (x.sheet ? '<br><small>' + n(x.sheet) + ' lembar</small>' : '')) + (x.ng ? ' <span class="rsv-ng">NG</span>' : '') + '</td>' +
                '<td class="num">' + kg(x.qty) + '</td><td class="num">' + (x.len ? kg(x.len) : '-') + '</td><td class="num">' + rp(x.nilai) + '</td></tr>';
        });
        if (!items.length) { h += '<tr><td colspan="' + (withTgl ? 7 : 5) + '" class="text-center text-muted">Tidak ada data.</td></tr>'; }
        return h + '</tbody></table></div>';
    }
    function detailRoll(g, tgl) {
        post('detail_roll', { idm: g.idm, gudang: g.gudang, tgl: tgl || '' }, function (items) {
            modal('Detail Pack/Pallet — ' + g.nm + ' (' + NAMA[g.gudang] + ')', coilTable(items, true) + (items.length >= 2000 ? '<p class="text-muted">Ditampilkan 2000 baris pertama.</p>' : ''));
        });
    }
    function history(g) {
        post('history', { idm: g.idm, gudang: g.gudang }, function (rows) {
            var h = '<div class="table-responsive"><table class="table table-bordered table-condensed tbl"><thead><tr class="bg-light-blue"><th>No</th><th>Date</th><th>No. Transaksi</th><th>Status</th><th>Lot</th><th class="num">Qty Awal (Kg)</th><th class="num">Qty Transaksi (Kg)</th><th class="num">Qty Akhir (Kg)</th><th class="num">Total Harga</th><th class="num">Saldo Awal</th><th class="num">Saldo Akhir</th><th class="num">Harga Lama</th><th class="num">Harga Baru (Avg)</th></tr></thead><tbody>';
            $.each(rows, function (i, r) {
                h += '<tr><td align="center">' + (i + 1) + '</td><td>' + dmy(r.tgl) + '</td><td><button type="button" class="linkbtn" data-tx="' + i + '">' + esc(r.ref) + '</button></td><td align="center"><span class="hist-in">IN</span></td><td align="center">' + r.n + '</td>' +
                    '<td class="num">' + kg(r.qa) + '</td><td class="num">' + kg(r.qty) + '</td><td class="num">' + kg(r.qk) + '</td><td class="num">' + rp(r.nilai) + '</td><td class="num">' + rp(r.sa) + '</td><td class="num">' + rp(r.sk) + '</td><td class="num">' + rp(r.hl) + '</td><td class="num"><b>' + rp(r.hb) + '</b></td></tr>';
            });
            if (!rows.length) { h += '<tr><td colspan="13" class="text-center text-muted">Belum ada transaksi.</td></tr>'; }
            modal('History Stok — ' + g.nm + ' (' + NAMA[g.gudang] + ')', h + '</tbody></table></div><p class="text-muted">Memuat transaksi masuk (Incoming / hasil produksi). Transaksi keluar belum tercatat sebagai mutasi.</p>');
            $('#rsvModalBody').off('click.tx').on('click.tx', '[data-tx]', function () {
                var r = rows[+$(this).data('tx')];
                post('detail_transaksi', { idm: g.idm, gudang: g.gudang, tgl: r.tgl, ref: r.ref }, function (items) {
                    modal('Detail Pack/Pallet Transaksi — ' + r.ref, coilTable(items, false) + '<p><button type="button" class="btn btn-default btn-sm" id="bk"><i class="fa fa-arrow-left"></i> Kembali ke History</button></p>');
                    $('#bk').on('click', function () { history(g); });
                });
            });
        });
    }
    $(document).on('click', '#liveTbl [data-roll]', function () { detailRoll(liveRows[+$(this).data('roll')]); });
    $(document).on('click', '#liveTbl [data-hist]', function () { history(liveRows[+$(this).data('hist')]); });

    /* ---------- Download Excel (tabel yang tampil, .xls) ---------- */
    function xls(name, host) {
        var t = host.find('table').first();
        if (!t.length) { alert('Tidak ada data untuk diunduh.'); return; }
        var c = t.clone();
        c.find('button').each(function () { $(this).replaceWith(document.createTextNode($(this).text().trim())); });
        var html = '<html><head><meta charset="utf-8"></head><body><h3>' + esc(name) + '</h3>' + c[0].outerHTML + '</body></html>';
        var a = document.createElement('a');
        a.href = URL_.createObjectURL(new Blob(['\ufeff' + html], { type: 'application/vnd.ms-excel' }));
        a.download = name.replace(/[^\w\-]+/g, '_') + '.xls';
        document.body.appendChild(a); a.click(); a.remove();
    }
    var URL_ = window.URL;
    /* Download Excel 2 sheet (ringkasan + detail pack/pallet) dibuat di server */
    function xlsServer(f, act) {
        var fm = $('<form method="post" style="display:none"></form>').attr('action', URL + (act || 'export_excel'));
        $.each(f, function (k, val) { fm.append($('<input type="hidden">').attr('name', k).val(val)); });
        $('body').append(fm); fm.submit(); setTimeout(function () { fm.remove(); }, 3000);
    }
    function hari() { return new Date().toISOString().slice(0, 10); }

    /* ---------- tab History Per Days ---------- */
    function drawAsof() {
        if (!asofDate) {
            $('#asofTbl').html('<div class="alert alert-default text-muted">Select a date then click <b>Show</b></div>'); $('#hgt').text('—'); $('#hx').hide(); return;
        }
        var gt = asofRows.reduce(function (s, g) { return s + g.nilai; }, 0);
        $('#hgt').text('Rp ' + rp(gt)); $('#hx').show();
        var h = '<div class="table-responsive"><table class="table table-bordered table-striped tbl"><thead><tr class="bg-light-blue"><th width="4%">No</th><th>Material Code</th><th>Material Name</th><th>Warehouse</th><th>Date</th><th>Lot</th><th class="num">Qty Stock (Kg)</th><th class="num">Purchase Price (Avg)</th><th class="num">Total Value</th><th width="8%">Action</th></tr></thead><tbody>';
        $.each(asofRows, function (i, g) {
            h += '<tr><td align="center">' + (i + 1) + '</td><td>' + esc(g.idm) + '</td><td>' + esc(g.nm) + (g.gudang === 'FG' ? ' <small>(' + esc(g.bentuk) + ')</small>' : '') + '</td><td align="center">' + esc(NAMA[g.gudang]) + '</td><td align="center">' + dmy(asofDate) + '</td>' +
                '<td align="center"><button type="button" class="btn btn-sm btn-warning" data-hroll="' + i + '">' + g.roll + '</button></td><td class="num">' + kg(g.qty) + '</td><td class="num">' + rp(g.avg) + '</td><td class="num"><b>' + rp(g.nilai) + '</b></td>' +
                '<td align="center"><button type="button" class="btn btn-sm btn-info" data-hh="' + i + '"><i class="fa fa-history"></i> History</button></td></tr>';
        });
        if (!asofRows.length) { h += '<tr><td colspan="10" class="text-center text-muted">Tidak ada stok pada ' + dmy(asofDate) + '.</td></tr>'; }
        $('#asofTbl').html(h + '</tbody></table></div>');
    }
    $('#hs').on('click', function () {
        var d = $('#hd').val();
        if (!d) { alert('Pilih tanggal terlebih dahulu.'); return; }
        post('data_asof', { tgl: d, gudang: $('#hg').val(), q: $('#hq').val() }, function (rows) { asofRows = rows; asofDate = d; drawAsof(); });
    });
    $('#hr').on('click', function () { asofDate = null; $('#hd').val(''); $('#hq').val(''); $('#hg').val(''); drawAsof(); });
    $('#hx').on('click', function () { xlsServer({ tab: 'ASOF', tgl: asofDate, gudang: $('#hg').val(), q: $.trim($('#hq').val()) }); });
    $(document).on('click', '#asofTbl [data-hroll]', function () { detailRoll(asofRows[+$(this).data('hroll')], asofDate); });
    $(document).on('click', '#asofTbl [data-hh]', function () { history(asofRows[+$(this).data('hh')]); });

    /* ---------- tab History Periode ---------- */
    function drawRange() {
        if (!per) {
            $('#rangeTbl').html('<div class="alert alert-default text-muted">Pilih Dari Tanggal dan Sampai Tanggal lalu klik <b>Show</b></div>'); $('#rgt').html('Pilih periode lalu klik <b>Show</b>'); $('#rx').hide(); return;
        }
        function sum(k) { return rangeRows.reduce(function (s, r) { return s + r[k]; }, 0); }
        $('#rgt').html('Periode ' + dmy(per.dari) + ' s/d ' + dmy(per.sampai) + ' &nbsp; | &nbsp; Saldo Akhir:<b>Rp ' + rp(sum('zv')) + '</b>'); $('#rx').show();
        var h = '<div class="table-responsive"><table class="table table-bordered tbl"><thead><tr class="bg-light-blue"><th rowspan="2">No</th><th rowspan="2">Material Code</th><th rowspan="2">Material Name</th><th rowspan="2">Warehouse</th>' +
            '<th colspan="2" style="text-align:center">Saldo Awal (' + dmy(per.dari) + ')</th><th colspan="2" style="text-align:center">Masuk</th><th colspan="2" style="text-align:center">Keluar</th><th colspan="2" style="text-align:center">Saldo Akhir (' + dmy(per.sampai) + ')</th><th rowspan="2" class="num">Price (Avg)</th><th rowspan="2">Action</th></tr><tr class="bg-light-blue">' +
            '<th class="num">Qty (Kg)</th><th class="num">Value</th><th class="num">Qty (Kg)</th><th class="num">Value</th><th class="num">Qty (Kg)</th><th class="num">Value</th><th class="num">Qty (Kg)</th><th class="num">Value</th></tr></thead><tbody>';
        $.each(rangeRows, function (i, r) {
            h += '<tr><td align="center">' + (i + 1) + '</td><td>' + esc(r.idm) + '</td><td>' + esc(r.nm) + (r.gudang === 'FG' ? ' <small>(' + esc(r.bentuk) + ')</small>' : '') + '</td><td>' + esc(NAMA[r.gudang]) + '</td>' +
                '<td class="num">' + kg(r.aq) + '</td><td class="num">' + rp(r.av) + '</td><td class="num">' + kg(r.mq) + '</td><td class="num">' + rp(r.mv) + '</td><td class="num">' + kg(r.kq) + '</td><td class="num">' + rp(r.kv) + '</td>' +
                '<td class="num"><b>' + kg(r.zq) + '</b></td><td class="num"><b>' + rp(r.zv) + '</b></td><td class="num">' + rp(r.avg) + '</td><td align="center"><button type="button" class="btn btn-sm btn-info" data-rd="' + i + '"><i class="fa fa-file-text-o"></i> Detail</button></td></tr>';
        });
        if (!rangeRows.length) { h += '<tr><td colspan="14" class="text-center text-muted">Tidak ada stok pada periode ini.</td></tr>'; }
        h += '</tbody><tfoot><tr><td colspan="4" style="text-align:right">GRAND TOTAL</td><td class="num">' + kg(sum('aq')) + '</td><td class="num">' + rp(sum('av')) + '</td><td class="num">' + kg(sum('mq')) + '</td><td class="num">' + rp(sum('mv')) + '</td><td class="num">' + kg(sum('kq')) + '</td><td class="num">' + rp(sum('kv')) + '</td><td class="num">' + kg(sum('zq')) + '</td><td class="num">' + rp(sum('zv')) + '</td><td colspan="2"></td></tr></tfoot></table></div>';
        $('#rangeTbl').html(h);
    }
    $('#rs').on('click', function () {
        var f = $('#rf').val(), t = $('#rt').val();
        if (!f || !t) { alert('Dari Tanggal dan Sampai Tanggal wajib diisi.'); return; }
        if (f > t) { alert('Dari Tanggal tidak boleh melebihi Sampai Tanggal.'); return; }
        post('data_periode', { dari: f, sampai: t, gudang: $('#rg').val(), q: $('#rq').val() }, function (rows) { rangeRows = rows; per = { dari: f, sampai: t }; drawRange(); });
    });
    $('#rr').on('click', function () { per = null; $('#rf').val('<?= date('Y-m-01') ?>'); $('#rt').val('<?= date('Y-m-d') ?>'); $('#rq').val(''); $('#rg').val(''); drawRange(); });
    $('#rx').on('click', function () { xlsServer({ tab: 'RANGE', dari: per.dari, sampai: per.sampai, gudang: $('#rg').val(), q: $.trim($('#rq').val()) }, 'export_periode'); });
    $(document).on('click', '#rangeTbl [data-rd]', function () {
        var r = rangeRows[+$(this).data('rd')];
        post('periode_detail', { idm: r.idm, gudang: r.gudang, dari: per.dari, sampai: per.sampai }, function (d) {
            var q = d.awal.qty, v = d.awal.nilai;
            var h = '<div class="table-responsive"><table class="table table-bordered table-condensed tbl"><thead><tr class="bg-light-blue"><th>No</th><th>Date</th><th>No. Transaksi</th><th>Status</th><th>Pack/Pallet</th><th class="num">Qty Masuk (Kg)</th><th class="num">Qty Keluar (Kg)</th><th class="num">Saldo Qty (Kg)</th><th class="num">Value Transaksi</th><th class="num">Saldo Value</th></tr></thead><tbody>' +
                '<tr><td></td><td>' + dmy(per.dari) + '</td><td colspan="5"><b>Saldo Awal</b></td><td class="num">' + kg(q) + '</td><td></td><td class="num">' + rp(v) + '</td></tr>';
            $.each(d.trx, function (i, t) {
                q += t.qty; v += t.nilai;
                h += '<tr><td align="center">' + (i + 1) + '</td><td>' + dmy(t.tgl) + '</td><td>' + esc(t.ref) + '</td><td align="center"><span class="hist-in">IN</span></td><td align="center">' + t.n + '</td><td class="num">' + kg(t.qty) + '</td><td class="num">0,00</td><td class="num">' + kg(q) + '</td><td class="num">' + rp(t.nilai) + '</td><td class="num">' + rp(v) + '</td></tr>';
            });
            h += '<tr><td></td><td>' + dmy(per.sampai) + '</td><td colspan="5"><b>Saldo Akhir</b></td><td class="num"><b>' + kg(q) + '</b></td><td></td><td class="num"><b>' + rp(v) + '</b></td></tr></tbody></table></div>' +
                '<p><button type="button" class="btn btn-success btn-sm" id="dx"><i class="fa fa-download"></i> Download Excel</button></p>';
            modal('Mutasi ' + r.nm + ' (' + NAMA[r.gudang] + ') ' + dmy(per.dari) + ' s/d ' + dmy(per.sampai), h);
            $('#dx').on('click', function () { xls('Mutasi Stock Value ' + r.idm + ' ' + per.dari + ' sd ' + per.sampai, $('#rsvModalBody')); });
        });
    });

    /* ---------- tab ---------- */
    $('#rsvTabs a').on('click', function (e) {
        e.preventDefault();
        $('#rsvTabs li').removeClass('active'); $(this).parent().addClass('active');
        tab = $(this).data('tab');
        $('#paneLive').toggle(tab === 'RAW' || tab === 'FG'); $('#paneAsof').toggle(tab === 'ASOF'); $('#paneRange').toggle(tab === 'RANGE');
        if (tab === 'RAW' || tab === 'FG') { loadLive(); } else if (tab === 'ASOF') { drawAsof(); } else { drawRange(); }
    });
    $('#bf').on('click', loadLive);
    $('#fm').on('keydown', function (e) { if (e.which === 13) { loadLive(); } });
    $('#br').on('click', function () { $('#fm').val(''); loadLive(); });
    $('#bx').on('click', function () { xlsServer({ tab: tab, gudang: tab, q: $.trim($('#fm').val()) }); });
    loadLive();
})();
</script>
