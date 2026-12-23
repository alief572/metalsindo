<?php
/* Price Reference Purchase - mengikuti mockup specs/ui-mockup/price_reference_purchase.html (Product Costing A2, 15 Des 2026) */
$e = function ($x) {
    return htmlspecialchars((string) $x);
};
?>
<link rel="stylesheet" href="<?= base_url('assets/plugins/datatables/dataTables.bootstrap.css') ?>">
<style>
    .prp .num { text-align: right; white-space: nowrap; }
    .prp .mb { float: right; font-weight: normal; }
    .prp .mb select { margin-left: 6px; }
</style>
<div class="callout callout-info prp">
    Kurs terbaru: <b><?= number_format($kurs, 0) ?></b>. Daftar <b>dikelompokkan berdasarkan Level 2</b> (Ferrous dan Non Ferrous) dan memuat <b>seluruh material Master Material (Level 4)</b>;
    nama, bentuk, maker, dan tipe mengikuti master; harga diperbarui <b>per material</b> lewat tombol <b>Update</b>. Roll dicatat <b>per Maker</b>, Sheet <b>tanpa Maker</b>. Harga selalu Rp/Kg (USD x kurs).
    <b>Last Purchase</b> diambil otomatis dari <b>PO terakhir yang sudah incoming</b> dan disimpan sebagai snapshot; <b>Costing Price</b> diinput dan <b>harus lebih besar dari Last Purchase</b>.
    <b>Masa berlaku global per tipe</b> (satu untuk Ferrous, satu untuk Non Ferrous): Berlaku s/d = tanggal update harga terbaru + masa berlaku tipenya.
    Setiap simpan harga menambah baris riwayat dan <b>otomatis menurunkan Price Reference Costing</b>.
</div>
<div class="nav-tabs-custom prp">
    <ul class="nav nav-tabs">
        <?php $i = 0; foreach ($tipe as $k => $lbl) : ?>
            <li class="<?= $i++ === 0 ? 'active' : '' ?>"><a href="#tab_<?= $k ?>" data-toggle="tab"><?= $e($lbl) ?></a></li>
        <?php endforeach; ?>
    </ul>
    <div class="tab-content">
        <?php $i = 0; foreach ($tipe as $k => $lbl) : ?>
            <div class="tab-pane <?= $i++ === 0 ? 'active' : '' ?>" id="tab_<?= $k ?>">
                <div style="margin-bottom:10px"><b><?= $e($lbl) ?></b>
                    <span class="mb">Masa Berlaku <?= $e($lbl) ?> (global)
                        <?php if ($can_manage) : ?>
                            <select class="selMb input-sm" data-tipe="<?= $k ?>">
                                <?php foreach ($opsi as $ok => $ov) : ?><option value="<?= $ok ?>"<?= ($mb[$k] ?? '') === $ok ? ' selected' : '' ?>><?= $e($ov[0]) ?></option><?php endforeach; ?>
                            </select>
                        <?php else : ?><b><?= $e($opsi[$mb[$k]][0] ?? '') ?></b><?php endif; ?>
                    </span>
                </div>
                <table class="table table-bordered table-striped tblPrp" data-tipe="<?= $k ?>" width="100%">
                    <thead><tr><th>ID Material</th><th>Material</th><th>Bentuk</th><th>Maker</th><th class="num">Last Purchase (USD)</th><th class="num">Costing Price (USD)</th><th class="num">Costing Price (Rp/Kg)</th><th>Berlaku s/d</th><th>Action</th></tr></thead>
                    <tbody></tbody>
                </table>
            </div>
        <?php endforeach; ?>
    </div>
</div>

<div class="modal fade" id="mdlPrp" tabindex="-1"><div class="modal-dialog modal-lg"><div class="modal-content">
    <div class="modal-header"><button type="button" class="close" data-dismiss="modal">&times;</button><h4 class="modal-title" id="mdlTtl"></h4></div>
    <div class="modal-body" id="mdlBody"></div>
</div></div></div>

<script src="<?= base_url('assets/plugins/datatables/jquery.dataTables.min.js') ?>"></script>
<script src="<?= base_url('assets/plugins/datatables/dataTables.bootstrap.min.js') ?>"></script>
<script>
    $(function () {
        var CAN = <?= $can_manage ? 'true' : 'false' ?>;
        var T = {};
        function esc(s) { return $('<div>').text(s == null ? '' : s).html(); }
        function fmt(n, d) { return n == null ? '-' : Number(n).toLocaleString('en-US', { minimumFractionDigits: d || 0, maximumFractionDigits: d || 0 }); }
        function dmy(s) { return s ? s.split('-').reverse().join('-') : '-'; }
        function pill(ked) { return ked ? '<span class="label label-danger">Kedaluwarsa</span>' : '<span class="label label-success">Berlaku</span>'; }
        $('.tblPrp').each(function () {
            var tipe = $(this).data('tipe');
            T[tipe] = $(this).DataTable({ pageLength: 25, order: [[1, 'asc']], columnDefs: [{ targets: [4, 5, 6], className: 'text-right' }, { targets: 8, orderable: false }] });
        });
        function load(tipe) {
            $.get(siteurl + 'price_reference_purchase/data/' + tipe, function (res) {
                var t = T[tipe]; t.clear();
                $.each(res.rows, function (i, r) {
                    var ber = r.sd ? dmy(r.sd) + ' ' + pill(r.ked) : '<span class="label label-default">Belum ada harga</span>';
                    var act = '<button type="button" class="btn btn-xs btn-primary btnRw" data-id="' + esc(r.id) + '"><i class="fa fa-list"></i> Riwayat</button>' +
                        (CAN ? ' <button type="button" class="btn btn-xs btn-success btnUp" data-id="' + esc(r.id) + '"><i class="fa fa-pencil"></i> Update</button>' : '');
                    t.row.add([esc(r.id), esc(r.nama), esc(r.bentuk), esc(r.maker), r.lp == null ? 'kosong' : fmt(r.lp, 2), fmt(r.cp, 2), fmt(r.cp_rp, 0), ber, act]);
                });
                t.draw();
            }, 'json');
        }
        $.each(T, function (tipe) { load(tipe); });
        function reloadAll() { $.each(T, function (tipe) { load(tipe); }); }
        $('.selMb').on('change', function () {
            var tipe = $(this).data('tipe');
            $.post(siteurl + 'price_reference_purchase/set_masa', { tipe: tipe, opsi: this.value }, function (r) { swal(r.status === 1 ? 'Berhasil' : 'Gagal', r.pesan, r.status === 1 ? 'success' : 'warning'); reloadAll(); }, 'json');
        });
        $(document).on('click', '.btnRw', function () {
            $.post(siteurl + 'price_reference_purchase/riwayat', { id: $(this).data('id') }, function (r) {
                if (r.status !== 1) { swal('Gagal', r.pesan, 'warning'); return; }
                $('#mdlTtl').text('Riwayat Price Reference Purchase - ' + r.m.nama);
                var h = '<p>Tipe: <b>' + esc(r.m.tipe) + '</b> &middot; Bentuk: <b>' + esc(r.m.bentuk) + '</b> &middot; Maker: <b>' + esc(r.m.maker) + '</b></p><div class="table-responsive"><table class="table table-bordered table-condensed"><thead><tr><th>Tanggal</th><th>Last Purchase USD</th><th>PO sumber</th><th>Costing Price USD</th><th>Kurs</th><th>Last Purchase Rp/Kg</th><th>Costing Price Rp/Kg</th><th>Masa Berlaku</th><th>Berlaku s/d</th><th>Evidence</th><th>Note</th></tr></thead><tbody>';
                $.each(r.rows, function (i, d) {
                    h += '<tr><td>' + dmy(d.tgl) + '</td><td class="text-right">' + (d.lp_usd == null ? '-' : fmt(d.lp_usd, 2)) + '</td><td>' + esc(d.no_po || '-') + '</td><td class="text-right">' + fmt(d.cp_usd, 2) + '</td><td class="text-right">' + fmt(d.kurs, 0) + '</td><td class="text-right">' + (d.lp_rp == null ? '-' : fmt(d.lp_rp, 0)) + '</td><td class="text-right">' + fmt(d.cp_rp, 0) + '</td><td>' + esc(r.opsi[d.opsi] || d.opsi) + '</td><td>' + dmy(d.sd) + '</td><td>' + (d.evidence ? '<a target="_blank" href="' + siteurl.replace(/index\.php\/?$/, '') + esc(d.evidence) + '">Unduh</a>' : '-') + '</td><td>' + esc(d.note || '-') + '</td></tr>';
                });
                $('#mdlBody').html(h + '</tbody></table></div>'); $('#mdlPrp').modal('show');
            }, 'json');
        });
        $(document).on('click', '.btnUp', function () {
            $.post(siteurl + 'price_reference_purchase/form', { id: $(this).data('id') }, function (r) {
                if (r.status !== 1) { swal('Gagal', r.pesan, 'warning'); return; }
                var m = r.m, cur = r.cur, lp = r.lp, K = r.kurs, ks = r.kurs_semua || { spot: K, '10': K, '30': K };
                $('#mdlTtl').text('Update Price Reference Purchase - ' + m.nama);

                // Bangun tabel PRICELIST (Book Price + LME dengan 3 variasi kurs + baris Dolar)
                var book = r.book;
                var lme  = r.lme || null; // { lme10, lme30, lmespot } atau null

                // Apakah ada data yang bisa ditampilkan?
                var hasData = (book != null) || (lme != null);

                var plTable = '';
                if (!hasData) {
                    plTable = '<div class="well well-sm"><b>Referensi harga:</b> Book Price <i>belum ada di Bookprice Material</i> (lihat juga Master LME untuk Non Ferrous).</div>';
                } else {
                    // Kolom header: Book Price selalu ada; LME hanya bila ada data LME
                    var hasLme = lme != null;
                    var thead = '<tr><th>Keterangan</th><th class="text-right">Kurs</th>'
                        + '<th class="text-right">Book Price</th>'
                        + (hasLme ? '<th class="text-right">LME 10 Hari</th><th class="text-right">LME 30 Hari</th><th class="text-right">LME SPOT</th>' : '')
                        + '</tr>';

                    // Helper: nilai Rp = nilai_usd * kurs, tampil "-" bila tidak ada
                    function rpCell(valUsd, kurs) {
                        if (valUsd == null) return '<td class="text-right">-</td>';
                        return '<td class="text-right">Rp ' + fmt(valUsd * kurs, 2) + ' ,-</td>';
                    }
                    function usdCell(valUsd) {
                        if (valUsd == null) return '<td class="text-right">-</td>';
                        return '<td class="text-right">$ ' + fmt(valUsd, 2) + ' ,-</td>';
                    }
                    function bookCell(val) {
                        return val != null ? '<td class="text-right">Rp ' + fmt(val, 2) + ' ,-</td>' : '<td class="text-right">-</td>';
                    }

                    var kursRows = [
                        { label: 'Kurs Terbaru', k: ks.spot },
                        { label: 'Kurs 10 Hari', k: ks['10'] },
                        { label: 'Kurs 30 Hari', k: ks['30'] },
                    ];
                    var tbody = '';
                    $.each(kursRows, function (i, row) {
                        tbody += '<tr>'
                            + '<td>' + esc(row.label) + '</td>'
                            + '<td class="text-right">Rp ' + fmt(row.k, 0) + ' ,-</td>'
                            + bookCell(book)
                            + (hasLme ? rpCell(lme.lme10, row.k) + rpCell(lme.lme30, row.k) + rpCell(lme.lmespot, row.k) : '')
                            + '</tr>';
                    });
                    // Baris Dolar
                    var bookDolar = (book != null && ks.spot > 0) ? book / ks.spot : null;
                    tbody += '<tr>'
                        + '<td>Dolar</td>'
                        + '<td class="text-right">-</td>'
                        + (bookDolar != null ? '<td class="text-right">$ ' + fmt(bookDolar, 2) + ' ,-</td>' : '<td class="text-right">-</td>')
                        + (hasLme ? usdCell(lme.lme10) + usdCell(lme.lme30) + usdCell(lme.lmespot) : '')
                        + '</tr>';

                    plTable = '<div class="table-responsive" style="margin-bottom:10px"><table class="table table-bordered table-condensed" style="margin-bottom:0">'
                        + '<thead>' + thead + '</thead><tbody>' + tbody + '</tbody></table></div>';
                }

                var h = '<form id="frmPrp" enctype="multipart/form-data">' +
                    (cur ? '<p>Costing Price saat ini: <b>' + fmt(cur.cp_usd, 2) + ' USD</b> &middot; Berlaku s/d <b>' + dmy(cur.sd) + '</b> &middot; Masa berlaku ' + esc(m.tipe) + ' (global): <b>' + esc(r.opsi) + '</b></p>' : '<div class="alert alert-info">Material ini belum memiliki Price Reference Purchase.</div>') +
                    plTable +
                    '<div class="row"><div class="col-sm-6 form-group"><label>Material</label><input class="form-control input-sm" readonly value="' + esc(m.nama + ' (' + m.bentuk + ', ' + m.tipe + ')') + '"></div>' +
                    '<div class="col-sm-6 form-group"><label>Maker</label><input class="form-control input-sm" readonly value="' + esc(m.maker) + '"></div>' +
                    '<div class="col-sm-6 form-group"><label>Last Purchase (USD)</label><input class="form-control input-sm" readonly placeholder="Kosong" value="' + (lp ? fmt(lp.usd, 2) : '') + '"><small class="text-muted">' + (lp ? 'PO ' + esc(lp.no_po) + ', incoming ' + dmy(lp.tgl_in) + ' (otomatis)' : 'Belum ada riwayat PO incoming; Last Purchase dikosongkan') + '</small></div>' +
                    '<div class="col-sm-6 form-group"><label>Costing Price (USD) *</label><input type="number" step="any" min="0" name="cp" id="inCp" class="form-control input-sm" required value="' + (cur ? cur.cp_usd : '') + '"><small class="text-muted">' + (lp ? 'Harus lebih besar dari Last Purchase (' + fmt(lp.usd, 2) + ')' : 'Input bebas') + '</small></div>' +
                    '<div class="col-sm-4 form-group"><label>Kurs</label><input class="form-control input-sm" readonly value="' + fmt(K, 0) + '"><small class="text-muted">Kurs terbaru Master Kurs</small></div>' +
                    '<div class="col-sm-4 form-group"><label>Last Purchase (Rp/Kg)</label><input class="form-control input-sm" readonly value="' + (lp ? fmt(lp.rp, 0) : '') + '"></div>' +
                    '<div class="col-sm-4 form-group"><label>Costing Price (Rp/Kg)</label><input class="form-control input-sm" readonly id="inRp"></div>' +
                    '<div class="col-sm-6 form-group"><label>File Evidence</label><input type="file" name="evidence" class="form-control input-sm"><small class="text-muted">Opsional</small></div>' +
                    '<div class="col-sm-6 form-group"><label>Note</label><textarea name="note" class="form-control input-sm" rows="2"></textarea><small class="text-muted">Opsional</small></div></div>' +
                    '<input type="hidden" name="id" value="' + esc(m.id) + '"><button class="btn btn-primary" type="submit"><i class="fa fa-save"></i> Save</button></form>';
                $('#mdlBody').html(h);
                var calc = function () { var v = parseFloat($('#inCp').val()); $('#inRp').val(v ? fmt(Math.round(v * K), 0) : ''); };
                $('#inCp').on('input', calc); calc();
                $('#frmPrp').on('submit', function (ev) {
                    ev.preventDefault();
                    var v = parseFloat($('#inCp').val());
                    if (!(v > 0)) { swal('Gagal', 'Costing Price wajib diisi.', 'warning'); return; }
                    if (lp && !(v > lp.usd)) { swal('Gagal', 'Costing Price harus lebih besar dari Last Purchase (' + fmt(lp.usd, 2) + ' USD).', 'warning'); return; }
                    var fd = new FormData(this);
                    $.ajax({ url: siteurl + 'price_reference_purchase/simpan', type: 'POST', data: fd, processData: false, contentType: false, dataType: 'json' }).done(function (res) {
                        swal(res.status === 1 ? 'Berhasil' : 'Gagal', res.pesan, res.status === 1 ? 'success' : 'warning');
                        if (res.status === 1) { $('#mdlPrp').modal('hide'); reloadAll(); }
                    }).fail(function () { swal('Error', 'Terjadi kesalahan, coba lagi.', 'error'); });
                });
                $('#mdlPrp').modal('show');
            }, 'json');
        });
    });
</script>
