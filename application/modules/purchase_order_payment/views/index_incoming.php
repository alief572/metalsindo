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
            Request Payment otomatis terbentuk saat invoice disimpan dan langsung masuk ke antrian
            <a href="<?= base_url('request_payment/list_approve_checker') ?>">Checker</a>.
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
        text: 'Invoice ' + id + ' dan Request Payment-nya akan dihapus.',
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
    var required = ['invoice_date', 'invoice_date_real', 'nomor_invoice', 'nomor_faktur_pajak', 'bank', 'no_bank', 'nm_acc_bank'];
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
        text: 'Request Payment akan otomatis dibuat dan dikirim ke Checker.',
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

function initPanelTable(val) {
    // DataTable di-init oleh view masing-masing (list_dp, list_pro, list_inc, list_invoice)
}

function initFormNumeric() {
    $('.auto_num').autoNumeric('init', { mDec: '2', aPad: false });
}

function renderEditForm(inv) {
    var rejected = inv.status === 'rejected';
    var warn = rejected
        ? '<div class="alert alert-warning"><b>Request Payment sebelumnya ditolak.</b> Perbaiki lalu simpan — Request baru akan dikirim ulang ke Checker.</div>'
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
        + fg('Tanggal Pembayaran *', '<input type="date" name="tgl_bayar" class="form-control input-sm" required value="' + esc(inv.tanggal || '') + '">')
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
