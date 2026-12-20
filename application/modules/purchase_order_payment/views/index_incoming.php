<?php
$ENABLE_ADD    = has_permission('Receive_Invoice_Non_Material.Add');
$ENABLE_MANAGE = has_permission('Receive_Invoice_Non_Material.Manage');
?>
<link rel="stylesheet" href="https://cdn.datatables.net/2.0.7/css/dataTables.dataTables.min.css">
<style>
    .checkbx-label { display: block; font-weight: normal; cursor: pointer; margin-bottom: 6px; }
    .checkbx-label input[type="radio"] { width: auto; margin-right: 6px; }
    .badge-cnt { background: #f39c12; color: #fff; padding: 2px 7px; border-radius: 10px; font-size: 11px; margin-left: 4px; }
    .badge-cnt.red { background: #dd4b39; }
    #dic { margin-top: 15px; }
</style>

<div id="alert_msg" class="alert alert-dismissable" style="display:none; padding:10px;"></div>

<div class="box">
    <div class="box-header with-border">
        <h3 class="box-title"><i class="fa fa-file-text-o"></i> Receive Invoice</h3>
    </div>
    <div class="box-body">
        <p class="text-muted" style="margin-bottom:12px">
            Satu halaman untuk semua invoice PO: <b>DP</b> dan <b>Incoming</b> (Material &amp; Non Material).
            Saat invoice disimpan, <b>hutang diakui</b>. Pembayaran diajukan Finance lewat tombol <b>Ajukan</b> (boleh sebagian, maksimal sisa hutang),
            lalu masuk ke antrian <a href="<?= base_url('request_payment/list_approve_checker') ?>">Checker</a>. Satu pengajuan berjalan per invoice.
            Posisi hutang per supplier ada di <a href="<?= base_url('kartu_hutang') ?>">Kartu Hutang</a>.
        </p>

        <div id="radio_panel">
            <label class="checkbx-label">
                <input type="radio" name="checkbx" class="checkbx" value="dp" checked>
                Receive Invoice DP
                <span class="badge-cnt" id="cnt_dp"></span>
            </label>
            <label class="checkbx-label">
                <input type="radio" name="checkbx" class="checkbx" value="inc">
                Receive Invoice Incoming
                <span class="badge-cnt" id="cnt_inc"></span>
            </label>
            <label class="checkbx-label">
                <input type="radio" name="checkbx" class="checkbx" value="all">
                Daftar Invoice
                <span class="badge-cnt red" id="cnt_all"></span>
            </label>
        </div>

        <div id="dic"></div>
    </div>
</div>

<!-- Modal -->
<div class="modal modal-default fade" id="dialog-popup" tabindex="-1" role="dialog" aria-hidden="true">
    <div class="modal-dialog modal-lg">
        <div class="modal-content">
            <div class="modal-header">
                <button type="button" class="close" data-dismiss="modal">&times;</button>
                <h4 class="modal-title" id="modal_title">Receive Invoice</h4>
            </div>
            <form id="frm-data" enctype="multipart/form-data">
                <div class="modal-body" id="ModalView" style="max-height:75vh; overflow-y:auto;"></div>
                <div class="modal-footer">
                    <button type="submit" class="btn btn-primary save_btn_modal"><i class="fa fa-save"></i> Save</button>
                    <button type="button" class="btn btn-default" data-dismiss="modal">Tutup</button>
                </div>
            </form>
        </div>
    </div>
</div>

<!-- Scripts -->
<script src="<?= base_url('assets/plugins/datatables/jquery.dataTables.min.js') ?>"></script>
<script src="<?= base_url('assets/plugins/datatables/dataTables.bootstrap.min.js') ?>"></script>
<script src="https://cdn.datatables.net/2.0.7/js/dataTables.min.js"></script>
<script src="<?= base_url('assets/js/autoNumeric.js') ?>"></script>
<script src="https://cdn.jsdelivr.net/npm/sweetalert2@11"></script>

<script>
$(document).ready(function () {
    loadPanel('dp');

    $(document).on('change', '.checkbx', function () {
        loadPanel($(this).val());
    });
});

function loadPanel(val) {
    $('#dic').html('<div style="padding:20px"><i class="fa fa-spinner fa-spin"></i> Memuat...</div>');
    $.ajax({
        type: 'POST',
        url: siteurl + active_controller + 'checkbx',
        data: { checkbx: val },
        success: function (html) {
            $('#dic').html(html);
            if (val !== 'all') initPanelTable(val);
        },
        error: function () {
            $('#dic').html('<div class="alert alert-danger">Gagal memuat panel.</div>');
        }
    });
}

/* ── Buka form Receive Invoice DP/Progress ── */
$(document).on('click', '.req_app', function () {
    var btn = $(this);
    var tipe = btn.data('tipe') === 'dp' ? 'Down Payment (DP)' : 'Progress';
    $('#modal_title').text('Receive Invoice ' + tipe + ' — ' + btn.data('no_po'));
    $('#ModalView').html('<div style="padding:20px"><i class="fa fa-spinner fa-spin"></i></div>');
    $('#dialog-popup').modal('show');
    $('#frm-data').data('mode', 'new').data('tipe_req', btn.data('tipe'));

    $.ajax({
        type: 'POST',
        url: siteurl + active_controller + 'req_app',
        data: {
            no_po:   btn.data('no_po'),
            id_top:  btn.data('id_top'),
            tipe:    btn.data('tipe'),
            src:     btn.data('src') || 'nm'
        },
        success: function (html) {
            $('#ModalView').html(html);
            initFormNumeric();
        }
    });
});

/* ── Buka form Receive Invoice Incoming ── */
$(document).on('click', '.req_inc_app', function () {
    var btn = $(this);
    var src_label = btn.data('src') === 'mat' ? 'Material' : 'Non Material';
    $('#modal_title').text('Receive Invoice Incoming (' + src_label + ') — ' + btn.data('id_incoming'));
    $('#ModalView').html('<div style="padding:20px"><i class="fa fa-spinner fa-spin"></i></div>');
    $('#dialog-popup').modal('show');
    $('#frm-data').data('mode', 'new').data('tipe_req', 'inc');

    $.ajax({
        type: 'POST',
        url: siteurl + active_controller + 'req_inc_app',
        data: {
            id_incoming: btn.data('id_incoming'),
            src:         btn.data('src')
        },
        success: function (html) {
            $('#ModalView').html(html);
            initFormNumeric();
        }
    });
});

/* ── Add Receive Invoice Incoming (banyak Incoming) ── */
$(document).on('click', '.add_inc_multi', function () {
    $('#modal_title').text('Add Receive Invoice Incoming');
    $('#ModalView').html('<div style="padding:20px"><i class="fa fa-spinner fa-spin"></i></div>');
    $('#dialog-popup').modal('show');
    $('#frm-data').data('mode', 'new').data('tipe_req', 'inc');
    $('.save_btn_modal').show();
    $.post(siteurl + active_controller + 'add_inc_multi', {}, function (html) {
        $('#ModalView').html(html);
    });
});

/* ── View invoice ── */
$(document).on('click', '.view_invoice', function () {
    var id = $(this).data('id');
    $('#modal_title').text('Detail Invoice — ' + id);
    $('#ModalView').html('<div style="padding:20px"><i class="fa fa-spinner fa-spin"></i></div>');
    $('.save_btn_modal').hide();
    $('#dialog-popup').modal('show');

    $.ajax({
        type: 'POST',
        url: siteurl + active_controller + 'view_invoice_detail',
        data: { id: id },
        success: function (html) { $('#ModalView').html(html); }
    });
});

/* ── Edit invoice ── */
$(document).on('click', '.edit_invoice', function () {
    var id = $(this).data('id');
    $('#modal_title').text('Edit Invoice — ' + id);
    $('#ModalView').html('<div style="padding:20px"><i class="fa fa-spinner fa-spin"></i></div>');
    $('.save_btn_modal').show();
    $('#dialog-popup').modal('show');
    $('#frm-data').data('mode', 'edit').data('edit_id', id);

    $.ajax({
        type: 'POST',
        url: siteurl + active_controller + 'get_invoice_for_edit',
        data: { id: id },
        dataType: 'json',
        success: function (res) {
            if (res.status === 1) {
                renderEditForm(res.data);
                initFormNumeric();
            } else {
                $('#ModalView').html('<div class="alert alert-danger">' + res.pesan + '</div>');
                $('.save_btn_modal').hide();
            }
        }
    });
});

/* ── Hapus invoice ── */
$(document).on('click', '.del_invoice', function () {
    var id = $(this).data('id');
    Swal.fire({
        title: 'Hapus Invoice?',
        text: 'Invoice ' + id + ' akan dihapus dan pengajuan pembayaran yang masih Waiting Checker ditarik.',
        icon: 'warning',
        showCancelButton: true,
        confirmButtonText: 'Ya, Hapus',
        cancelButtonText: 'Batal'
    }).then(function (res) {
        if (res.isConfirmed) {
            $.ajax({
                type: 'POST',
                url: siteurl + active_controller + 'delete_invoice',
                data: { id: id },
                dataType: 'json',
                success: function (r) {
                    showAlert(r.status === 1 ? 'success' : 'danger', r.pesan);
                    if (r.status === 1) {
                        var mode = $('input[name="checkbx"]:checked').val();
                        loadPanel(mode);
                    }
                }
            });
        }
    });
});

/* ── Submit form (save / update) ── */
$(document).on('submit', '#frm-data', function (e) {
    e.preventDefault();

    var mode = $(this).data('mode');
    if (mode === 'edit') {
        doUpdate($(this).data('edit_id'));
        return;
    }

    // Validasi wajib
    var required = ['invoice_date', 'invoice_date_real', 'nomor_invoice', 'nomor_faktur_pajak', 'bank', 'no_bank', 'nm_acc_bank', 'jatuh_tempo'];
    if ($('[name="imp_flag"]').val() === '1') {   // Import: faktur pajak tidak wajib
        required = required.filter(function (x) { return x !== 'nomor_faktur_pajak'; });
    }
    if ($('#mi_tbl').length && !$('input[name="ids[]"]').length) {
        Swal.fire('Peringatan', 'Add minimal satu Incoming.', 'warning');
        return;
    }
    var missing = [];
    required.forEach(function (n) {
        var v = $('[name="' + n + '"]').val();
        if (!v || v.trim() === '') missing.push(n);
    });
    if (missing.length) {
        Swal.fire('Peringatan', 'Lengkapi semua field yang wajib diisi:\n' + missing.join(', '), 'warning');
        return;
    }

    Swal.fire({
        title: 'Simpan Invoice?',
        text: 'Hutang diakui saat disimpan. Pembayaran diajukan lewat tombol Ajukan.',
        icon: 'question',
        showCancelButton: true,
        confirmButtonText: 'Ya, Simpan',
        cancelButtonText: 'Batal'
    }).then(function (res) {
        if (!res.isConfirmed) return;
        var fd = new FormData($('#frm-data')[0]);
        $.ajax({
            type: 'POST',
            url: siteurl + active_controller + 'save_invoice',
            data: fd,
            processData: false,
            contentType: false,
            dataType: 'json',
            success: function (r) {
                if (r.status === 1) {
                    $('#dialog-popup').modal('hide');
                    Swal.fire('Berhasil!', r.pesan, 'success').then(function () {
                        var mode = $('input[name="checkbx"]:checked').val();
                        loadPanel(mode);
                    });
                } else {
                    Swal.fire('Gagal', r.pesan, 'error');
                }
            },
            error: function () {
                Swal.fire('Error', 'Terjadi kesalahan, coba lagi nanti.', 'error');
            }
        });
    });
});

function doUpdate(id) {
    Swal.fire({
        title: 'Simpan Perubahan?',
        icon: 'question',
        showCancelButton: true,
        confirmButtonText: 'Ya',
        cancelButtonText: 'Batal'
    }).then(function (res) {
        if (!res.isConfirmed) return;
        var fd = new FormData($('#frm-data')[0]);
        fd.append('id', id);
        $.ajax({
            type: 'POST',
            url: siteurl + active_controller + 'update_invoice',
            data: fd,
            processData: false,
            contentType: false,
            dataType: 'json',
            success: function (r) {
                if (r.status === 1) {
                    $('#dialog-popup').modal('hide');
                    Swal.fire('Berhasil!', r.pesan, 'success').then(function () {
                        var mode = $('input[name="checkbx"]:checked').val();
                        loadPanel(mode);
                    });
                } else {
                    Swal.fire('Gagal', r.pesan, 'error');
                }
            }
        });
    });
}

/* ── Ajukan Pembayaran (boleh sebagian) - update mockup 15 Des 2026 ── */
function fmtN(v) { return (Number(v) || 0).toLocaleString('en-US', { minimumFractionDigits: 2, maximumFractionDigits: 2 }); }
$(document).on('click', '.ajukan_invoice', function () {
    var id = $(this).data('id');
    $.post(siteurl + active_controller + 'form_ajukan', { id: id }, function (r) {
        if (r.status !== 1) { Swal.fire('Tidak dapat diajukan', r.pesan, 'warning'); return; }
        var v = r.inv, b = r.bal, cur = v.cur;
        var ro = function (l, x) { return fg(l, '<input type="text" class="form-control input-sm" readonly value="' + esc(x) + '">'); };
        var h = '<form id="frm-ajukan" onsubmit="return false"><div class="row">'
            + ro('Supplier', v.supplier) + ro('No. Invoice', v.no_invoice)
            + ro('Hutang (' + cur + ')', fmtN(b.hutang)) + ro('Sudah dibayar', fmtN(b.paid))
            + ro('Sisa hutang', fmtN(b.sisa)) + ro('Jatuh tempo', v.jatuh_tempo)
            + fg('Nilai yang akan dibayar (' + cur + ') *', '<input type="text" id="aj_nilai" class="form-control input-sm" value="' + fmtN(b.avail) + '"><small class="text-muted">Boleh sebagian, maksimal sebesar sisa hutang</small>')
            + fg('Sisa setelah pembayaran ini', '<input type="text" id="aj_sisa" class="form-control input-sm" readonly>')
            + fg('Tanggal Rencana Bayar *', '<input type="date" id="aj_tgl" class="form-control input-sm" value="' + new Date().toISOString().slice(0, 10) + '">')
            + fg('Keperluan *', '<textarea id="aj_kep" class="form-control input-sm" rows="2">Pembayaran ' + esc(v.tipe + ' ' + v.no_po) + '</textarea>')
            + '</div>' + (cur !== 'IDR' ? '<div class="text-muted">Nilai Rupiah dihitung dengan kurs invoice ' + fmtN(v.kurs) + '; selisih kurs dicatat saat Payment.</div>' : '') + '</form>';
        Swal.fire({
            title: 'Ajukan Pembayaran - ' + v.id, html: h, width: 820, showCancelButton: true,
            confirmButtonText: 'Ajukan Request Payment', cancelButtonText: 'Batal',
            didOpen: function () {
                var hit = function () {
                    var n = Number(String($('#aj_nilai').val()).replace(/,/g, '')) || 0;
                    $('#aj_sisa').val(n > b.avail + 0.001 ? 'Melebihi sisa hutang' : fmtN(b.sisa - n));
                };
                var sepFmt = function () {
                    var el = this, pos = el.selectionStart, old = el.value;
                    var raw = old.replace(/[^0-9.]/g, ''), dot = raw.indexOf('.');
                    if (dot >= 0) { raw = raw.slice(0, dot + 1) + raw.slice(dot + 1).replace(/\./g, '').slice(0, 2); }
                    var ip = (dot >= 0 ? raw.slice(0, dot) : raw).replace(/^0+(?=\d)/, ''), dp = dot >= 0 ? raw.slice(dot) : '';
                    var nv = ip.replace(/\B(?=(\d{3})+(?!\d))/g, ',') + dp;
                    el.value = nv; var np = Math.max(0, pos + nv.length - old.length); try { el.setSelectionRange(np, np); } catch (e) {}
                };
                $('#aj_nilai').on('input', sepFmt);
                $('#aj_nilai').on('input', hit); hit();
            },
            preConfirm: function () {
                var n = Number(String($('#aj_nilai').val()).replace(/,/g, '')) || 0;
                if (!(n > 0)) { Swal.showValidationMessage('Nilai yang akan dibayar wajib lebih dari 0.'); return false; }
                if (n > b.avail + 0.001) { Swal.showValidationMessage('Nilai tidak boleh melebihi sisa hutang ' + fmtN(b.avail) + '.'); return false; }
                if (!$('#aj_tgl').val()) { Swal.showValidationMessage('Tanggal Rencana Bayar wajib diisi.'); return false; }
                if (!$.trim($('#aj_kep').val())) { Swal.showValidationMessage('Keperluan wajib diisi.'); return false; }
                return $.post(siteurl + active_controller + 'save_ajukan', { id: v.id, nilai: n, tgl_bayar: $('#aj_tgl').val(), keperluan: $('#aj_kep').val() }, null, 'json');
            }
        }).then(function (res) {
            if (!res.isConfirmed) { return; }
            var x = res.value || {};
            Swal.fire(x.status === 1 ? 'Berhasil' : 'Gagal', x.pesan, x.status === 1 ? 'success' : 'error');
            if (x.status === 1) { loadPanel($('input[name="checkbx"]:checked').val()); }
        });
    }, 'json');
});

function initPanelTable(val) {
    // DataTable di-init oleh view masing-masing (list_dp, list_pro, list_inc, list_invoice)
}

function initFormNumeric() {
    $('.auto_num').autoNumeric('init', { mDec: '2', aPad: false });
}

function renderEditForm(inv) {
    var rejected = inv.status === 'rejected';
    var warn = rejected
        ? '<div class="alert alert-warning"><b>Request Payment ditolak' + (inv.reject_by ? ' oleh ' + esc(inv.reject_by) : '') + ':</b> ' + esc(inv.reject_reason) + '<br>Perbaiki bila perlu, simpan, lalu <b>ajukan ulang</b> lewat tombol Ajukan.</div>'
        : '<div class="alert alert-info">Hanya tanggal, nomor invoice, faktur pajak, bank, dan dokumen yang dapat diubah. Nilai tidak dapat diubah.</div>';

    var html = warn + '<div class="row">'
        + fg('Receive Invoice Date *', '<input type="date" name="invoice_date" class="form-control input-sm" required value="' + esc(inv.invoice_date) + '">')
        + fg('Invoice Date (di invoice supplier) *', '<input type="date" name="invoice_date_real" class="form-control input-sm" required value="' + esc(inv.invoice_date_real || inv.invoice_date) + '">')
        + fg('Nomor Invoice *', '<input type="text" name="nomor_invoice" class="form-control input-sm" required value="' + esc(inv.invoice_no) + '">')
        + fg('Nomor Faktur Pajak', '<input type="text" name="nomor_faktur_pajak" class="form-control input-sm" value="' + esc(inv.no_faktur_pajak) + '">')
        + fg('Tanggal Faktur Pajak', '<input type="date" name="tanggal_faktur_pajak" class="form-control input-sm" value="' + esc(inv.tanggal_faktur_pajak) + '">')
        + fg('Bank', '<input type="text" name="bank" class="form-control input-sm" value="' + esc(inv.bank) + '">')
        + fg('No. Rekening', '<input type="text" name="no_bank" class="form-control input-sm" value="' + esc(inv.no_bank) + '">')
        + fg('Nama Pemilik Rekening', '<input type="text" name="nm_acc_bank" class="form-control input-sm" value="' + esc(inv.nm_acc_bank) + '">')
        + fg('Jatuh Tempo *', '<input type="date" name="jatuh_tempo" class="form-control input-sm" required value="' + esc(inv.jatuh_tempo || inv.invoice_date || '') + '">')
        + fg('Upload Invoice', '<input type="file" name="upload_invoice" class="form-control input-sm">' + (inv.link_doc ? '<small>File saat ini: ' + esc(inv.link_doc) + '</small>' : ''))
        + fg('Catatan', '<textarea name="notes" class="form-control input-sm" rows="2">' + esc(inv.notes) + '</textarea>')
        + '</div>';
    $('#ModalView').html(html);
}

function fg(label, input) {
    return '<div class="col-sm-6"><div class="form-group"><label class="control-label">' + label + '</label>' + input + '</div></div>';
}

function esc(v) { return String(v || '').replace(/&/g,'&amp;').replace(/</g,'&lt;').replace(/>/g,'&gt;').replace(/"/g,'&quot;'); }

function showAlert(type, msg) {
    $('#alert_msg').removeClass('alert-success alert-danger alert-warning')
        .addClass('alert-' + type).text(msg).show();
    setTimeout(function () { $('#alert_msg').hide(); }, 4000);
}

/* ── show save button when new form loads ── */
$(document).on('shown.bs.modal', '#dialog-popup', function () {
    var mode = $('#frm-data').data('mode');
    if (mode === 'edit' || mode === 'new') {
        $('.save_btn_modal').show();
    }
});
</script>
