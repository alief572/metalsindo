<!-- Form Add Receive Invoice Incoming (banyak Incoming) — dirender di dalam modal -->
<input type="hidden" name="tipe_req" value="inc">
<input type="hidden" name="src" id="mi_src" value="mat">
<input type="hidden" name="currency" id="mi_cur" value="IDR">
<input type="hidden" name="imp_flag" id="mi_imp" value="0">
<style>
    #mi_tbl th, #mi_tbl td { font-size:12px; vertical-align:middle !important; }
    .mi-blk { background:#fdecea; color:#a94442; }
</style>

<div class="row">
    <div class="col-sm-6">
        <div class="form-group">
            <label>Tgl Receive Invoice *</label>
            <input type="date" name="invoice_date" class="form-control input-sm" required value="<?= date('Y-m-d') ?>">
        </div>
        <div class="form-group">
            <label>Supplier *</label>
            <select name="id_supplier" id="mi_supp" class="form-control input-sm" required>
                <option value="">- Pilih Supplier -</option>
                <?php foreach ($list_supplier as $s): ?>
                    <option value="<?= htmlspecialchars($s->id_suplier) ?>"><?= htmlspecialchars($s->name_suplier) ?></option>
                <?php endforeach; ?>
            </select>
            <input type="hidden" name="nm_supplier" id="mi_nmsupp">
        </div>
        <div class="form-group">
            <label>Jenis Incoming *</label><br>
            <label class="radio-inline"><input type="radio" name="jenis_inc" value="mat" checked> Material</label>
            <label class="radio-inline"><input type="radio" name="jenis_inc" value="nm"> Non Material (Departemen / Asset)</label>
            <small class="text-muted" style="display:block">Satu invoice hanya satu jenis.</small>
        </div>
        <div class="form-group">
            <label>Nomor Invoice *</label>
            <input type="text" name="nomor_invoice" class="form-control input-sm" required>
        </div>
        <div class="form-group">
            <label>Invoice Date (di invoice supplier) *</label>
            <input type="date" name="invoice_date_real" class="form-control input-sm" required value="<?= date('Y-m-d') ?>">
        </div>
        <div class="form-group">
            <label>Keterangan Pembayaran</label>
            <textarea name="notes" class="form-control input-sm" rows="2"></textarea>
        </div>
    </div>
    <div class="col-sm-6">
        <div class="form-group">
            <label>Nomor Faktur Pajak <span id="mi_fp_req">*</span></label>
            <input type="text" name="nomor_faktur_pajak" class="form-control input-sm">
        </div>
        <div class="form-group">
            <label>Tanggal Faktur Pajak</label>
            <input type="date" name="tanggal_faktur_pajak" class="form-control input-sm">
        </div>
        <div class="form-group">
            <label>Jatuh Tempo *</label>
            <input type="date" name="jatuh_tempo" id="mi_jt" class="form-control input-sm" required value="<?= htmlspecialchars($due_default) ?>">
            <small class="text-muted" id="mi_jt_info">Default: hari ini + TOP PO (terisi saat Incoming dipilih)</small>
        </div>
        <div class="form-group">
            <label>Upload Invoice</label>
            <input type="file" name="upload_invoice" class="form-control input-sm">
        </div>
        <div class="row">
            <div class="col-xs-4"><label>Bank *</label><input type="text" name="bank" class="form-control input-sm" required></div>
            <div class="col-xs-4"><label>No. Rekening *</label><input type="text" name="no_bank" class="form-control input-sm" required></div>
            <div class="col-xs-4"><label>Nama Acc *</label><input type="text" name="nm_acc_bank" id="mi_acc" class="form-control input-sm" required></div>
        </div>
        <div class="form-group" id="mi_kurs_wrap" style="margin-top:8px">
            <label>Kurs Invoice <span id="mi_cur_lbl"></span></label>
            <input type="number" name="kurs" id="mi_kurs" class="form-control input-sm text-right" min="0" step="0.01" placeholder="Contoh: 16000 (kosongkan jika IDR)">
            <small class="text-muted">Isi jika tagihan dalam mata uang asing. Selisih dengan kurs PO masuk Gain/Loss Foreign Exchange (JV008).</small>
        </div>
    </div>
</div>

<hr>
<div style="margin-bottom:6px">
    <b>Daftar Incoming dalam Invoice</b>
    <button type="button" class="btn btn-xs btn-primary pull-right" id="mi_add_btn"><i class="fa fa-plus"></i> Add Incoming</button>
    <div class="clearfix"></div>
</div>
<div id="mi_pick" style="display:none; border:1px solid #ddd; padding:8px; margin-bottom:8px; background:#fafafa">
    <div id="mi_pick_msg" class="text-muted">Memuat…</div>
    <div id="mi_search_wrap" style="display:none; margin-bottom:6px">
        <input type="text" id="mi_search" class="form-control input-sm" placeholder="Search: (Input no. Incoming atau no. PO)" style="max-width:340px">
    </div>
    <div style="max-height:220px; overflow:auto">
        <table class="table table-condensed table-bordered" id="mi_pick_tbl" style="margin-bottom:6px; display:none">
            <thead><tr><th width="30"></th><th>No. Incoming</th><th>No. PO</th><th>No. SJ</th><th>Tanggal</th><th class="text-right">Nilai Invoice</th><th>Status</th></tr></thead>
            <tbody></tbody>
        </table>
    </div>
    <button type="button" class="btn btn-xs btn-success" id="mi_pick_ok"><i class="fa fa-check"></i> Tambahkan yang dipilih</button>
    <button type="button" class="btn btn-xs btn-default" id="mi_pick_x">Tutup</button>
</div>

<table class="table table-bordered" id="mi_tbl">
    <thead class="bg-light-blue">
        <tr><th>No. Incoming</th><th>No. PO</th><th>No. SJ</th><th class="text-right">Nilai</th><th class="text-right">Pot. DP</th><th class="text-right">Nilai Bersih</th><th class="text-right">PPn</th><th class="text-right">Total</th><th width="30"></th></tr>
    </thead>
    <tbody><tr class="mi-empty"><td colspan="9" class="text-center text-muted">Belum ada Incoming. Pilih supplier lalu klik Add Incoming.</td></tr></tbody>
    <tfoot>
        <tr><th colspan="3" class="text-right">Jumlah</th><th class="text-right" id="mi_t_nilai">0,00</th><th class="text-right" id="mi_t_dp">0,00</th><th class="text-right" id="mi_t_net">0,00</th><th class="text-right" id="mi_t_ppn">0,00</th><th class="text-right" id="mi_t_tot">0,00</th><th></th></tr>
    </tfoot>
</table>

<div class="alert alert-info">
    <i class="fa fa-info-circle"></i>
    Incoming dari PO berbeda boleh digabung <b>hanya jika tidak ada DP</b>. PO ber-DP: DP harus lunas dulu dan hanya satu PO yang sama per invoice.
    Saat disimpan, hutang diakui; pembayaran diajukan lewat tombol Ajukan.
</div>

<script>
(function () {
    var picked = {};       // id -> data
    var cand   = {};       // kandidat terakhir
    function n(v) { return (Number(v) || 0).toLocaleString('id-ID', { minimumFractionDigits: 2, maximumFractionDigits: 2 }); }
    function e(v) { return String(v == null ? '' : v).replace(/&/g,'&amp;').replace(/</g,'&lt;').replace(/>/g,'&gt;').replace(/"/g,'&quot;'); }
    function jenis() { return $('input[name="jenis_inc"]:checked').val(); }

    function render() {
        var ids = Object.keys(picked), tb = $('#mi_tbl tbody').empty();
        var t = { nilai: 0, dp: 0, net: 0, ppn: 0, tot: 0 };
        if (!ids.length) {
            tb.append('<tr class="mi-empty"><td colspan="9" class="text-center text-muted">Belum ada Incoming. Pilih supplier lalu klik Add Incoming.</td></tr>');
        }
        ids.forEach(function (id) {
            var h = picked[id];
            t.nilai += h.nilai; t.dp += h.pot_dp; t.net += h.net; t.ppn += h.ppn; t.tot += h.inv;
            tb.append('<tr><td>' + e(id) + '<input type="hidden" name="ids[]" value="' + e(id) + '"></td><td>' + e(h.po) + '</td><td>' + e(h.sj) + '</td>' +
                '<td class="text-right">' + n(h.nilai) + '</td><td class="text-right">' + (h.pot_dp ? '-' + n(h.pot_dp) : '0,00') + '</td>' +
                '<td class="text-right">' + n(h.net) + '</td><td class="text-right">' + n(h.ppn) + '</td><td class="text-right">' + n(h.inv) + '</td>' +
                '<td><a href="#" class="mi-del text-danger" data-id="' + e(id) + '"><i class="fa fa-trash"></i></a></td></tr>');
        });
        $('#mi_t_nilai').text(n(t.nilai)); $('#mi_t_dp').text(t.dp ? '-' + n(t.dp) : '0,00'); $('#mi_t_net').text(n(t.net));
        $('#mi_t_ppn').text(n(t.ppn)); $('#mi_t_tot').text(n(t.tot));
        var f = ids.length ? picked[ids[0]] : null;
        $('#mi_cur').val(f ? f.cur : 'IDR');
        $('#mi_imp').val(f && f.imp ? '1' : '0');
        $('#mi_fp_req').toggle(!(f && f.imp));
        if (f) {
            var asing = f.cur !== 'IDR';
            $('#mi_cur_lbl').text('(' + f.cur + (f.kurs_po ? ', kurs PO ' + n(f.kurs_po) : '') + ')');
            if (asing && !$('#mi_kurs').val()) $('#mi_kurs').val(f.kurs_po || '');
        }
        if (f) {
            var d = new Date(); d.setDate(d.getDate() + (f.top_hari || 0));
            $('#mi_jt').val(d.toISOString().slice(0, 10));
            $('#mi_jt_info').text('Default: hari ini + TOP (' + (f.top_hari || 0) + ' hari)');
        }
    }

    function aturan(h) {
        // alasan Incoming tidak boleh ditambahkan (null = boleh)
        if (h.ada_dp && !h.dp_lunas) return 'DP belum lunas: ' + h.dp_belum;
        var ids = Object.keys(picked);
        if (!ids.length) return null;
        var f = picked[ids[0]];
        if (h.cur !== f.cur) return 'Mata uang beda (' + h.cur + ' vs ' + f.cur + ')';
        if (h.imp !== f.imp) return 'Import dan Lokal tidak boleh digabung';
        var adaDp = h.ada_dp || ids.some(function (i) { return picked[i].ada_dp; });
        if (adaDp && h.po !== f.po) return 'PO ber-DP hanya boleh satu PO yang sama';
        return null;
    }

    /* Dropdown supplier dengan kotak pencarian (Select2) */
    $('#mi_supp').select2({ width: '100%', dropdownParent: $('#dialog-popup'), placeholder: '- Pilih Supplier -' });
    $('#mi_supp').on('change', function () {
        $('#mi_nmsupp').val($(this).find('option:selected').text());
        $('#mi_acc').val($(this).val() ? $(this).find('option:selected').text() : '');
        picked = {}; render(); $('#mi_pick').hide(); $('#mi_search_wrap').hide(); $('#mi_search').val('');
    });
    $('input[name="jenis_inc"]').on('change', function () {
        $('#mi_src').val(jenis()); picked = {}; render(); $('#mi_pick').hide(); $('#mi_search_wrap').hide(); $('#mi_search').val('');
    });
    $('#mi_add_btn').on('click', function () {
        if (!$('#mi_supp').val()) { Swal.fire('Peringatan', 'Pilih supplier dulu.', 'warning'); return; }
        $('#mi_pick').show(); $('#mi_pick_tbl').hide(); $('#mi_pick_msg').text('Memuat…').show();
        $.post(siteurl + active_controller + 'inc_candidates', { src: jenis(), id_supplier: $('#mi_supp').val() }, function (r) {
            if (r.status !== 1) { $('#mi_pick_msg').text(r.pesan || 'Gagal memuat.'); return; }
            cand = {}; var tb = $('#mi_pick_tbl tbody').empty();
            r.data.forEach(function (h) {
                if (picked[h.id]) return;
                cand[h.id] = h;
                var why = aturan(h);
                tb.append('<tr class="' + (why ? 'mi-blk' : '') + '"><td><input type="checkbox" class="mi-chk" value="' + e(h.id) + '"' + (why ? ' disabled' : '') + '></td>' +
                    '<td>' + e(h.id) + (h.imp ? ' <span class="label label-info">Import</span>' : '') + '</td><td>' + e(h.po) + '</td><td>' + e(h.sj) + '</td><td>' + e(h.tgl) + '</td>' +
                    '<td class="text-right">' + n(h.inv) + ' ' + e(h.cur) + '</td><td>' + (why ? e(why) : (h.ada_dp ? 'DP lunas' : 'Siap')) + '</td></tr>');
            });
            if (!Object.keys(cand).length) { $('#mi_pick_msg').text('Tidak ada Incoming yang belum di-invoice untuk supplier ini.'); return; }
            $('#mi_pick_msg').hide(); $('#mi_search').val(''); $('#mi_search_wrap').show(); $('#mi_pick_tbl').show();
        }, 'json').fail(function () { $('#mi_pick_msg').text('Gagal memuat data.'); });
    });
    $('#mi_pick_x').on('click', function () { $('#mi_pick').hide(); $('#mi_search_wrap').hide(); $('#mi_search').val(''); });
    $('#mi_pick_ok').on('click', function () {
        var gagal = [];
        $('.mi-chk:checked').each(function () {
            var h = cand[$(this).val()], why = aturan(h);
            if (why) gagal.push(h.id + ': ' + why); else picked[h.id] = h;
        });
        if (gagal.length) Swal.fire('Tidak bisa digabung', gagal.join('\n'), 'warning');
        render(); $('#mi_pick').hide();
    });
    $(document).off('click.mi').on('click.mi', '.mi-del', function (ev) {
        ev.preventDefault(); delete picked[$(this).data('id')]; render();
    });
    $(document).off('input.mi').on('input.mi', '#mi_search', function () {
        var q = $(this).val().toLowerCase().trim();
        $('#mi_pick_tbl tbody tr').each(function () {
            var noInc = $(this).find('td:eq(1)').text().toLowerCase();
            var noPo  = $(this).find('td:eq(2)').text().toLowerCase();
            $(this).toggle(!q || noInc.indexOf(q) >= 0 || noPo.indexOf(q) >= 0);
        });
    });
})();
</script>
