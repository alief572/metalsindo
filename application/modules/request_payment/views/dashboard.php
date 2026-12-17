<link rel="stylesheet" href="https://cdn.datatables.net/2.0.7/css/dataTables.dataTables.min.css">
<style>
    .dp-cards { display:flex; flex-wrap:wrap; gap:10px; margin-bottom:15px; }
    .dp-card { flex:1 1 150px; border:1px solid #ddd; border-left:4px solid #999; background:#fff; padding:10px 12px; cursor:pointer; border-radius:3px; }
    .dp-card:hover { background:#f7f9fb; }
    .dp-card.active { box-shadow:0 0 0 2px #3c8dbc inset; }
    .dp-card .lbl { font-size:12px; color:#666; }
    .dp-card .cnt { font-size:22px; font-weight:bold; }
    .dp-card .rp  { font-size:12px; color:#555; }
    .dp-wc { border-left-color:#f39c12; } .dp-wm { border-left-color:#3c8dbc; } .dp-mp { border-left-color:#8e44ad; }
    .dp-sd { border-left-color:#00a65a; } .dp-rj { border-left-color:#dd4b39; } .dp-od { border-left-color:#c0392b; } .dp-sn { border-left-color:#e67e22; }
    .dp-badge { display:inline-block; padding:2px 8px; border-radius:3px; color:#fff; font-size:11px; }
    .dp-b-wc { background:#f39c12; } .dp-b-wm { background:#3c8dbc; } .dp-b-mp { background:#8e44ad; } .dp-b-sd { background:#00a65a; } .dp-b-rj { background:#dd4b39; }
    .dp-late { color:#c0392b; font-weight:bold; }
    .dp-num { text-align:right; white-space:nowrap; }
    table.dp-matrix td, table.dp-matrix th { text-align:right; } table.dp-matrix td:first-child, table.dp-matrix th:first-child { text-align:left; }
</style>

<div class="box box-primary">
    <div class="box-header with-border">
        <h3 class="box-title">Dashboard Pembayaran</h3>
        <div class="box-tools pull-right">
            <button type="button" class="btn btn-sm btn-success" id="dp_export"><i class="fa fa-file-excel-o"></i> Export Excel</button>
            <button type="button" class="btn btn-sm btn-default" id="dp_reset"><i class="fa fa-refresh"></i> Reset</button>
        </div>
    </div>
    <div class="box-body">
        <div class="row" style="margin-bottom:12px">
            <div class="col-md-2"><label>Dari Tanggal</label><input type="date" id="dp_from" class="form-control" value="<?= date('Y-01-01') ?>"></div>
            <div class="col-md-2"><label>Sampai Tanggal</label><input type="date" id="dp_to" class="form-control" value="<?= date('Y-m-d') ?>"></div>
            <div class="col-md-3"><label>Kategori</label>
                <select id="dp_kat" class="form-control">
                    <option value="">- Semua -</option>
                    <?php foreach ($list_kategori as $k): ?><option value="<?= htmlspecialchars($k) ?>"><?= htmlspecialchars($k) ?></option><?php endforeach; ?>
                </select>
            </div>
            <div class="col-md-2" style="margin-top:24px"><button type="button" class="btn btn-primary" id="dp_filter"><i class="fa fa-search"></i> Filter</button></div>
        </div>
        <p class="text-muted" id="dp_info"></p>

        <div class="dp-cards" id="dp_cards"></div>
        <!-- Pembayaran parsial (15 Des 2026): posisi hutang dari Kartu Hutang, tidak terpengaruh filter periode -->
        <div class="dp-cards" id="dp_hutang"></div>

        <h4>Kategori x Status</h4>
        <div class="table-responsive">
            <table class="table table-bordered table-condensed dp-matrix" id="dp_matrix"><thead></thead><tbody></tbody></table>
        </div>

        <h4>Daftar Pembayaran <small id="dp_filter_txt" class="text-muted"></small></h4>
        <table class="table table-bordered table-hover" id="dp_table" width="100%">
            <thead class="bg-light-blue">
                <tr>
                    <th>No. Dokumen</th><th>Kategori</th><th>Request By</th><th>Tgl Pengajuan</th><th>Keperluan</th>
                    <th>Nilai</th><th>Tgl Pembayaran</th><th>Status</th><th>Posisi</th>
                </tr>
            </thead>
            <tbody></tbody>
        </table>
    </div>
</div>

<script src="https://cdn.datatables.net/2.0.7/js/dataTables.min.js"></script>
<script>
$(function () {
    var BASE = '<?= site_url() ?>';
    var KAT  = <?= json_encode(array_values($list_kategori)) ?>;
    var ST   = [
        {k:'wc', n:'Waiting Checker'}, {k:'wm', n:'Waiting Management'}, {k:'mp', n:'Menunggu Pembayaran'},
        {k:'sd', n:'Sudah Dibayar'}, {k:'rj', n:'Ditolak'}
    ];
    var STN = {}; ST.forEach(function (s) { STN[s.k] = s.n; });
    var rows = [], fStatus = '', fDue = '', tbl = null;

    function esc(s) { return $('<div>').text(s == null ? '' : s).html(); }
    function rp(n) { return 'Rp ' + Math.round(n || 0).toLocaleString('id-ID'); }
    function today() { var d = new Date(); d.setHours(0, 0, 0, 0); return d; }
    function parseD(s) { if (!s) return null; var p = String(s).substr(0, 10).split('-'); return p.length === 3 ? new Date(+p[0], +p[1] - 1, +p[2]) : null; }
    function fmtD(s) { var p = String(s || '').substr(0, 10).split('-'); return p.length === 3 ? p[2] + '-' + p[1] + '-' + p[0] : '-'; }
    function isOpen(r) { return r.st === 'wc' || r.st === 'wm' || r.st === 'mp'; }
    function isOverdue(r) { var d = parseD(r.tb); return isOpen(r) && d && d < today(); }
    function isSoon(r) { var d = parseD(r.tb); if (!isOpen(r) || !d) return false; var t = today(), lim = new Date(t.getTime() + 7 * 86400000); return d >= t && d <= lim; }

    function posisi(r) {
        var u = '';
        if (r.st === 'wc' || r.st === 'rj') u = 'request_payment/list_approve_checker';
        else if (r.st === 'wm') u = 'request_payment/list_approve_management';
        else if (r.st === 'mp') u = (r.tipe === 'po' || r.tipe === 'po_material') ? 'pembayaran_material/list_request_payment/1' : 'pembayaran_material/list_request_payment/2';
        else if (r.st === 'sd') u = 'pembayaran_material/payment_list';
        return u ? '<a href="' + BASE + u + '" target="_blank">Lihat</a>' : '-';
    }

    function visible() {
        return rows.filter(function (r) {
            if (fStatus && r.st !== fStatus) return false;
            if (fDue === 'od' && !isOverdue(r)) return false;
            if (fDue === 'sn' && !isSoon(r)) return false;
            return true;
        });
    }

    function renderCards() {
        var h = '', all = rows;
        ST.forEach(function (s) {
            var l = all.filter(function (r) { return r.st === s.k; });
            var sum = l.reduce(function (a, r) { return a + (+r.nilai || 0); }, 0);
            h += card('dp-' + s.k, s.n, l.length, sum, 'st', s.k);
        });
        var od = all.filter(isOverdue), sn = all.filter(isSoon);
        h += card('dp-od', 'Lewat Tempo', od.length, od.reduce(function (a, r) { return a + (+r.nilai || 0); }, 0), 'due', 'od');
        h += card('dp-sn', 'Jatuh Tempo ≤ 7 hari', sn.length, sn.reduce(function (a, r) { return a + (+r.nilai || 0); }, 0), 'due', 'sn');
        $('#dp_cards').html(h);
    }
    function card(cls, lbl, cnt, sum, type, key) {
        var act = (type === 'st' && fStatus === key) || (type === 'due' && fDue === key) ? ' active' : '';
        return '<div class="dp-card ' + cls + act + '" data-type="' + type + '" data-key="' + key + '"><div class="lbl">' + esc(lbl) +
            '</div><div class="cnt">' + cnt + '</div><div class="rp">' + rp(sum) + '</div></div>';
    }

    function renderMatrix() {
        var cats = KAT.slice();
        rows.forEach(function (r) { if (cats.indexOf(r.kategori) < 0) cats.push(r.kategori); });
        var head = '<tr><th>Kategori</th>' + ST.map(function (s) { return '<th>' + esc(s.n) + '</th>'; }).join('') + '<th>Total</th></tr>';
        var tot = {}, body = '', gt = 0;
        cats.forEach(function (c) {
            var line = '<tr><td>' + esc(c) + '</td>', sum = 0;
            ST.forEach(function (s) {
                var l = rows.filter(function (r) { return r.kategori === c && r.st === s.k; });
                var v = l.reduce(function (a, r) { return a + (+r.nilai || 0); }, 0);
                line += '<td>' + (l.length ? l.length + ' &middot; ' + rp(v) : '-') + '</td>';
                sum += v; tot[s.k] = (tot[s.k] || 0) + v;
            });
            gt += sum;
            body += line + '<td><b>' + rp(sum) + '</b></td></tr>';
        });
        body += '<tr><th>Total</th>' + ST.map(function (s) { return '<th>' + rp(tot[s.k]) + '</th>'; }).join('') + '<th>' + rp(gt) + '</th></tr>';
        $('#dp_matrix thead').html(head); $('#dp_matrix tbody').html(body);
    }

    function renderTable() {
        var data = visible().map(function (r) {
            var late = isOverdue(r);
            return [
                esc(r.no_doc), esc(r.kategori), esc(r.nama),
                '<span data-order="' + esc(r.tgl) + '">' + fmtD(r.tgl) + '</span>',
                esc(r.keperluan),
                '<span data-order="' + (+r.nilai || 0) + '">' + rp(r.nilai) + '</span>',
                '<span data-order="' + esc(r.tb) + '"' + (late ? ' class="dp-late"' : '') + '>' + fmtD(r.tb) + (late ? ' (lewat tempo)' : '') + '</span>',
                '<span class="dp-badge dp-b-' + r.st + '">' + esc(STN[r.st] || r.st) + '</span>',
                posisi(r)
            ];
        });
        if (tbl) { tbl.destroy(); $('#dp_table tbody').empty(); }
        tbl = $('#dp_table').DataTable({
            data: data, order: [[3, 'desc']], pageLength: 25,
            columnDefs: [{ targets: 5, className: 'dp-num' }],
            language: { emptyTable: 'Tidak ada data pada periode/filter ini.' }
        });
        var t = [];
        if (fStatus) t.push('Status: ' + STN[fStatus]);
        if (fDue === 'od') t.push('Lewat Tempo');
        if (fDue === 'sn') t.push('Jatuh Tempo ≤ 7 hari');
        $('#dp_filter_txt').text(t.length ? '(' + t.join(', ') + ')' : '');
    }

    function renderAll() { renderCards(); renderMatrix(); renderTable(); }

    function load() {
        $('#dp_info').text('Memuat data...');
        $.post(BASE + 'request_payment/dashboard_data', {
            date_from: $('#dp_from').val(), date_to: $('#dp_to').val(), kategori: $('#dp_kat').val()
        }, function (res) {
            rows = (res && res.rows) || [];
            $('#dp_info').text('Periode ' + fmtD($('#dp_from').val()) + ' s/d ' + fmtD($('#dp_to').val()) +
                ($('#dp_kat').val() ? ' | Kategori: ' + $('#dp_kat').val() : '') + ' | ' + rows.length + ' dokumen');
            renderAll();
        }, 'json').fail(function () { $('#dp_info').text('Gagal memuat data.'); });
    }

    $('#dp_cards').on('click', '.dp-card', function () {
        var t = $(this).data('type'), k = $(this).data('key');
        if (t === 'st') { fStatus = (fStatus === k) ? '' : k; fDue = ''; }
        else { fDue = (fDue === k) ? '' : k; fStatus = ''; }
        renderAll();
    });
    $('#dp_filter').on('click', function () { fStatus = ''; fDue = ''; load(); });
    $('#dp_reset').on('click', function () {
        $('#dp_from').val('<?= date('Y-01-01') ?>'); $('#dp_to').val('<?= date('Y-m-d') ?>'); $('#dp_kat').val('');
        fStatus = ''; fDue = ''; load();
    });
    $('#dp_export').on('click', function () {
        var p = $.param({
            date_from: $('#dp_from').val(),
            date_to:   $('#dp_to').val(),
            kategori:  $('#dp_kat').val(),
            status:    fStatus,
            due:       fDue
        });
        window.location.href = BASE + 'request_payment/dashboard_export?' + p;
    });

    load();
});

$(function () {
    $.getJSON(siteurl + 'kartu_hutang/ringkasan', function (r) {
        var f = function (v) { return (Number(v) || 0).toLocaleString('en-US', { maximumFractionDigits: 0 }); };
        var c = function (cls, lbl, x, url) {
            return '<a class="dp-card ' + cls + '" href="' + url + '" style="display:block;color:inherit;text-decoration:none"><div class="lbl">' + lbl + '</div><div class="cnt">' + x.n +
                ' <small style="font-size:12px;font-weight:normal">invoice</small></div><div class="rp">Rp ' + f(x.idr) + '</div></a>';
        };
        $('#dp_hutang').html(c('', 'TOTAL SISA HUTANG', r.total, siteurl + 'kartu_hutang') + c('dp-od', 'HUTANG LEWAT JATUH TEMPO', r.lewat, siteurl + 'kartu_hutang?st=due'));
    });
});
</script>
