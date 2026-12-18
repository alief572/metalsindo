<link href="https://cdn.jsdelivr.net/npm/select2@4.1.0-rc.0/dist/css/select2.min.css" rel="stylesheet" />
<style>
    .panel-form {
        border-radius: 6px;
        box-shadow: 0 1px 3px rgba(0,0,0,0.08);
        border: 1px solid #e3e6f0;
        margin-bottom: 20px;
    }
    .panel-form .panel-heading {
        background-color: #f8f9fc;
        border-bottom: 1px solid #e3e6f0;
        font-weight: bold;
        color: #4e73df;
        padding: 10px 15px;
    }
    .panel-form .panel-body {
        padding: 15px;
    }
    .form-group label {
        font-weight: 600;
        color: #333;
        font-size: 13px;
    }
    .table-detail-retur thead th {
        background-color: #f4f6f9;
        color: #333333;
        font-weight: 600;
        vertical-align: middle !important;
        border-bottom: 2px solid #d2d6de !important;
    }
    .table-detail-retur tbody td {
        vertical-align: middle !important;
    }
    /* Drag & Drop Upload Zone */
    .dropzone-wrapper {
        border: 2px dashed #3c8dbc;
        border-radius: 8px;
        background-color: #f8fbfe;
        padding: 20px 15px;
        text-align: center;
        cursor: pointer;
        transition: all 0.25s ease-in-out;
        position: relative;
    }
    .dropzone-wrapper:hover, .dropzone-wrapper.dragover {
        background-color: #e8f4fc;
        border-color: #20638f;
        transform: scale(1.005);
    }
    .dropzone-wrapper .dropzone-icon {
        font-size: 38px;
        color: #3c8dbc;
        margin-bottom: 8px;
    }
    .dropzone-wrapper .dropzone-text {
        font-size: 13px;
        color: #444;
        font-weight: 500;
        margin-bottom: 4px;
    }
    .dropzone-wrapper .dropzone-text .browse-link {
        color: #3c8dbc;
        font-weight: bold;
        text-decoration: underline;
    }
    .dropzone-wrapper .dropzone-desc {
        font-size: 11px;
        color: #888;
    }
    .file-preview-container {
        margin-top: 10px;
        display: flex;
        flex-direction: column;
        gap: 6px;
    }
    .file-preview-item {
        display: flex;
        align-items: center;
        justify-content: space-between;
        background: #ffffff;
        border: 1px solid #e2e8f0;
        border-left: 4px solid #3c8dbc;
        border-radius: 4px;
        padding: 6px 10px;
        box-shadow: 0 1px 2px rgba(0,0,0,0.05);
    }
    .file-preview-info {
        display: flex;
        align-items: center;
        overflow: hidden;
        margin-right: 8px;
    }
    .file-preview-icon {
        font-size: 18px;
        margin-right: 8px;
        flex-shrink: 0;
    }
    .file-preview-name {
        font-size: 12px;
        font-weight: 600;
        color: #333;
        white-space: nowrap;
        overflow: hidden;
        text-overflow: ellipsis;
        max-width: 240px;
    }
    .file-preview-size {
        font-size: 11px;
        color: #888;
        margin-left: 6px;
        flex-shrink: 0;
    }
    .btn-remove-file {
        padding: 2px 6px;
        font-size: 11px;
        border-radius: 3px;
        flex-shrink: 0;
    }
</style>

<div class="box box-primary">
    <div class="box-header with-border">
        <h3 class="box-title"><i class="fa fa-plus-circle text-primary"></i> Form Tambah Retur Pembelian</h3>
        <div class="box-tools pull-right">
            <a href="<?= base_url('retur_pembelian') ?>" class="btn btn-sm btn-default"><i class="fa fa-arrow-left"></i> Kembali</a>
        </div>
    </div>
    <form action="" id="frm-data" method="post" enctype="multipart/form-data">
        <div class="box-body">
            <div class="row">
                <!-- Panel Kiri: Informasi Supplier & Invoice Referensi -->
                <div class="col-md-6">
                    <div class="panel panel-default panel-form">
                        <div class="panel-heading">
                            <i class="fa fa-building-o"></i> Informasi Supplier & Referensi
                        </div>
                        <div class="panel-body">
                            <div class="form-group">
                                <label>Nama Supplier <span class="text-danger">*</span></label>
                                <select name="supplier" id="supplier" class="form-control select2 supplier" required>
                                    <option value="">-- Pilih Supplier --</option>
                                    <?php
                                    if (!empty($list_supplier)) {
                                        foreach ($list_supplier as $item_supplier) {
                                            echo '<option value="' . $item_supplier->id_suplier . '">' . $item_supplier->name_suplier . '</option>';
                                        }
                                    }
                                    ?>
                                </select>
                            </div>
                            <div class="form-group">
                                <label>No. Receive Invoice AP <span class="text-danger">*</span></label>
                                <select name="rec_inv_ap" class="form-control rec_inv_ap select2" required>
                                    <option value="">-- Pilih Receive Invoice AP --</option>
                                </select>
                                <input type="hidden" name="id_rec_inv_ap" id="id_rec_inv_ap_val">
                            </div>
                            <div class="form-group">
                                <label>No. Ref Invoice</label>
                                <div class="input-group">
                                    <span class="input-group-addon"><i class="fa fa-hashtag"></i></span>
                                    <input type="text" class="form-control" name="no_ref_invoice" placeholder="Otomatis terisi dari Receive Invoice AP" readonly>
                                </div>
                            </div>
                            <div class="row">
                                <div class="col-md-6">
                                    <div class="form-group">
                                        <label>Tanggal Invoice <span class="text-danger">*</span></label>
                                        <input type="date" class="form-control" name="tanggal_invoice" value="<?= date('Y-m-d') ?>" required>
                                    </div>
                                </div>
                                <div class="col-md-6">
                                    <div class="form-group">
                                        <label>Tanggal Retur <span class="text-danger">*</span></label>
                                        <input type="date" class="form-control" name="tanggal_retur" value="<?= date('Y-m-d') ?>" required>
                                    </div>
                                </div>
                            </div>
                        </div>
                    </div>
                </div>

                <!-- Panel Kanan: Informasi NG & Dokumen NCR -->
                <div class="col-md-6">
                    <div class="panel panel-default panel-form">
                        <div class="panel-heading">
                            <i class="fa fa-file-text-o"></i> Informasi Retur & Dokumen NCR
                        </div>
                        <div class="panel-body">
                            <div class="form-group">
                                <label>No. NG Report <span class="text-danger">*</span></label>
                                <input type="text" class="form-control" name="no_ng_report" placeholder="Masukkan nomor NG report..." required>
                            </div>
                            <div class="form-group">
                                <label>Alasan Retur <span class="text-danger">*</span></label>
                                <textarea name="alasan_retur" rows="3" class="form-control" placeholder="Jelaskan alasan pengembalian barang..." required></textarea>
                            </div>
                            <div class="form-group">
                                <label>Upload File NCR / Berita Acara <span class="text-danger">*</span></label>
                                <input type="file" id="file_ba_input" name="file_ba[]" multiple accept=".pdf,.jpg,.jpeg,.png,.doc,.docx" style="display: none;">
                                <div class="dropzone-wrapper" id="dropzone_box">
                                    <i class="fa fa-cloud-upload dropzone-icon"></i>
                                    <div class="dropzone-text">
                                        <b>Tarik & lepaskan file di sini</b>, atau <span class="browse-link">Pilih File</span>
                                    </div>
                                    <div class="dropzone-desc">
                                        <i class="fa fa-info-circle"></i> Mendukung multi-file. Format: PDF, JPG, PNG, DOC, DOCX (Maks. 5MB per file)
                                    </div>
                                </div>
                                <div class="file-preview-container" id="file_preview_list"></div>
                            </div>
                        </div>
                    </div>
                </div>
            </div>

            <!-- Bagian Rincian Item PO / Receive Invoice AP -->
            <div class="panel panel-default panel-form">
                <div class="panel-heading">
                    <i class="fa fa-list"></i> Rincian Material yang Diretur
                </div>
                <div class="panel-body">
                    <div class="list_detail_po">
                        <div class="alert alert-info" style="margin-bottom: 0;">
                            <i class="fa fa-info-circle"></i> Silakan pilih <b>Supplier</b> dan <b>No. Receive Invoice AP</b> terlebih dahulu untuk memuat daftar material.
                        </div>
                    </div>
                </div>
            </div>
        </div>

        <div class="box-footer">
            <a href="<?= base_url('retur_pembelian') ?>" class="btn btn-default"><i class="fa fa-arrow-left"></i> Kembali</a>
            <button type="submit" class="btn btn-primary pull-right save_btn"><i class="fa fa-save"></i> Simpan Retur Pembelian</button>
        </div>
    </form>
</div>
<script src="https://cdn.jsdelivr.net/npm/select2@4.1.0-rc.0/dist/js/select2.min.js"></script>
<script src="https://cdn.jsdelivr.net/npm/sweetalert2@11"></script>
<script src="<?= base_url('assets/js/autoNumeric.js') ?>"></script>

<script>
    $(document).ready(function() {
        $('.select2').select2({
            width: '100%'
        });

        auto_num();
    });

    $(document).on('change', '.supplier', function() {
        var supplier = $(this).val();
        var $elRecInvAp = $('.rec_inv_ap'); // Simpan selector ke variabel agar lebih ringan

        // Reset dropdown Receive Invoice AP setiap kali supplier berubah
        $elRecInvAp.html('<option value="">-- Pilih Receive Invoice AP --</option>').trigger('change');
        $('#id_rec_inv_ap_val').val('');
        $('input[name="no_ref_invoice"]').val('');
        $('.list_detail_po').html('');

        if (!supplier) return; // Jangan tembak AJAX kalau supplier kosong

        $.ajax({
            type: 'get',
            url: siteurl + active_controller + 'getReceiveInvoiceAP',
            data: {
                'supplier': supplier
            },
            dataType: 'json',
            cache: false,
            success: function(response) {
                let html = '<option value="">-- Pilih Receive Invoice AP --</option>';

                // Pastikan response adalah array dan tidak kosong
                if (Array.isArray(response) && response.length > 0) {
                    response.forEach(item => {
                        html += `<option value="${item.id_rec_inv_ap}">${item.no_invoice} - ${item.tgl_bayar} (Total: ${item.total_nilai})</option>`;
                    });
                } else {
                    html = '<option value="">-- Tidak ada Receive Invoice AP --</option>';
                }

                $elRecInvAp.html(html);
                $elRecInvAp.trigger('change');
            },
            error: function(xhr, status, error) {
                // Ambil pesan error dari server jika ada
                let errorMsg = xhr.responseJSON ? xhr.responseJSON.message : error;

                Swal.fire({
                    icon: 'error',
                    title: 'Error !',
                    text: 'Gagal mengambil data Receive Invoice AP: ' + errorMsg,
                    showCancelButton: false,
                });
            }
        });
    });

    $(document).on('change', '.rec_inv_ap', function() {
        var id_rec_inv_ap = $(this).val();

        // Set hidden input value & auto populate No Ref Invoice
        $('#id_rec_inv_ap_val').val(id_rec_inv_ap);
        $('input[name="no_ref_invoice"]').val(id_rec_inv_ap);

        if (id_rec_inv_ap !== '' && id_rec_inv_ap !== null) {
            $.ajax({
                type: 'get',
                url: siteurl + active_controller + 'getDetailReceiveInvoiceAP',
                data: {
                    'id_rec_inv_ap': id_rec_inv_ap
                },
                cache: false,
                dataType: 'json',
                success: function(result) {
                    $('.list_detail_po').html(result.hasil);
                    auto_num();
                    hitungFooter();
                },
                error: function(xhr, status, error) {
                    Swal.fire({
                        icon: 'error',
                        title: 'Error !',
                        text: 'Oops! ' + error,
                        showCancelButton: false,
                        allowEscapeKey: false,
                        allowOutsideClick: false
                    });
                }
            });
        } else {
            $('.list_detail_po').html('');
        }
    });

    $(document).on('change', '#check_all_detail', function() {
        var isChecked = $(this).is(':checked');
        $('.check_item:not(:disabled)').prop('checked', isChecked);
        $('.list_detail_po tbody tr').each(function() {
            var $chk = $(this).find('.check_item');
            if ($chk.length > 0 && !$chk.is(':disabled')) {
                var isSheetInput = $(this).find('input[data-is_sheet]');
                var isSheet = (isSheetInput.length > 0 && isSheetInput.data('is_sheet') == '1');
                var returInput = isSheet ? $(this).find('input[name$="[retur_sheet]"]') : $(this).find('input[name$="[retur]"]');
                if (!isChecked) {
                    returInput.autoNumeric('set', 0);
                }
            }
        });
        hitungFooter();
    });

    $(document).on('change', '.check_item', function() {
        var isChecked = $(this).is(':checked');
        var $row = $(this).closest('tr');
        var isSheetInput = $row.find('input[data-is_sheet]');
        var isSheet = (isSheetInput.length > 0 && isSheetInput.data('is_sheet') == '1');
        var returInput = isSheet ? $row.find('input[name$="[retur_sheet]"]') : $row.find('input[name$="[retur]"]');
        var maxQty = parseFloat(returInput.data('max-qty')) || 0;

        if (isChecked) {
            var curVal = parseFloat(returInput.val().split(',').join('')) || 0;
            if (curVal <= 0 && maxQty > 0) {
                returInput.focus();
            }
        } else {
            returInput.autoNumeric('set', 0);
        }

        var totalCheckboxes = $('.check_item:not(:disabled)').length;
        var totalChecked = $('.check_item:not(:disabled):checked').length;
        $('#check_all_detail').prop('checked', totalCheckboxes > 0 && totalCheckboxes === totalChecked);

        hitungFooter();
    });

    $(document).on('input change keyup', '.hitung_detail_total', function() {
        var $row = $(this).closest('tr');
        var $chk = $row.find('.check_item');
        var val = parseFloat($(this).val().split(',').join('')) || 0;
        var maxQty = parseFloat($(this).data('max-qty')) || 0;

        if ($chk.length > 0 && !$chk.is(':disabled')) {
            if (val > 0) {
                $chk.prop('checked', true);
            } else {
                $chk.prop('checked', false);
            }
        }

        if (maxQty > 0 && val > maxQty) {
            Swal.fire({
                icon: 'warning',
                title: 'Kuantitas Melebihi Batas!',
                text: 'Maksimal kuantitas yang bisa diretur untuk item ini adalah ' + maxQty,
                timer: 2000,
                showConfirmButton: false
            });
            $(this).autoNumeric('set', maxQty);
        }

        var totalCheckboxes = $('.check_item:not(:disabled)').length;
        var totalChecked = $('.check_item:not(:disabled):checked').length;
        $('#check_all_detail').prop('checked', totalCheckboxes > 0 && totalCheckboxes === totalChecked);

        hitungFooter();
    });

    $(document).on('input change keyup', '#footer_ppn_persen', function() {
        hitungFooter();
    });

    // Drag & Drop and Multi-File Management
    var selectedFiles = [];
    var $dropzone = $('#dropzone_box');
    var $fileInput = $('#file_ba_input');
    var $previewList = $('#file_preview_list');

    $fileInput.on('click', function(e) {
        e.stopPropagation();
    });

    $dropzone.on('click', function(e) {
        if ($(e.target).closest('.btn-remove-file').length > 0) {
            return;
        }
        $fileInput.trigger('click');
    });

    $fileInput.on('change', function(e) {
        handleFiles(this.files);
        $fileInput.val(''); // reset so same file can be re-selected if re-added
    });

    $dropzone.on('dragover dragenter', function(e) {
        e.preventDefault();
        e.stopPropagation();
        $dropzone.addClass('dragover');
    });

    $dropzone.on('dragleave drop', function(e) {
        e.preventDefault();
        e.stopPropagation();
        $dropzone.removeClass('dragover');
    });

    $dropzone.on('drop', function(e) {
        var droppedFiles = e.originalEvent.dataTransfer.files;
        handleFiles(droppedFiles);
    });

    function handleFiles(files) {
        var allowedExtensions = ['pdf', 'jpg', 'jpeg', 'png', 'doc', 'docx'];
        var maxSizeBytes = 5 * 1024 * 1024; // 5MB

        for (var i = 0; i < files.length; i++) {
            var file = files[i];
            var ext = file.name.split('.').pop().toLowerCase();

            if ($.inArray(ext, allowedExtensions) === -1) {
                Swal.fire({
                    icon: 'warning',
                    title: 'Format File Tidak Didukung',
                    text: 'File "' + file.name + '" dilewati. Format yang diperbolehkan: ' + allowedExtensions.join(', ')
                });
                continue;
            }

            if (file.size > maxSizeBytes) {
                Swal.fire({
                    icon: 'warning',
                    title: 'Ukuran File Terlalu Besar',
                    text: 'File "' + file.name + '" melebihi 5MB dan tidak dapat ditambahkan.'
                });
                continue;
            }

            // Hindari duplikasi file berdasarkan nama dan ukuran
            var isDuplicate = false;
            for (var j = 0; j < selectedFiles.length; j++) {
                if (selectedFiles[j].name === file.name && selectedFiles[j].size === file.size) {
                    isDuplicate = true;
                    break;
                }
            }

            if (!isDuplicate) {
                selectedFiles.push(file);
            }
        }
        renderFilePreview();
    }

    function renderFilePreview() {
        $previewList.empty();
        if (selectedFiles.length === 0) {
            return;
        }

        $.each(selectedFiles, function(index, file) {
            var ext = file.name.split('.').pop().toLowerCase();
            var iconClass = 'fa-file-o text-muted';
            if ($.inArray(ext, ['jpg', 'jpeg', 'png', 'gif']) !== -1) {
                iconClass = 'fa-file-image-o text-primary';
            } else if (ext === 'pdf') {
                iconClass = 'fa-file-pdf-o text-danger';
            } else if ($.inArray(ext, ['doc', 'docx']) !== -1) {
                iconClass = 'fa-file-word-o text-info';
            }

            var sizeStr = (file.size >= 1048576) 
                ? (file.size / 1048576).toFixed(2) + ' MB' 
                : (file.size / 1024).toFixed(1) + ' KB';

            var itemHtml = '<div class="file-preview-item">' +
                '<div class="file-preview-info">' +
                    '<i class="fa ' + iconClass + ' file-preview-icon"></i>' +
                    '<span class="file-preview-name" title="' + file.name + '">' + file.name + '</span>' +
                    '<span class="file-preview-size">(' + sizeStr + ')</span>' +
                '</div>' +
                '<button type="button" class="btn btn-xs btn-danger btn-remove-file" data-index="' + index + '" title="Hapus berkas">' +
                    '<i class="fa fa-times"></i>' +
                '</button>' +
            '</div>';

            $previewList.append(itemHtml);
        });
    }

    $(document).on('click', '.btn-remove-file', function(e) {
        e.stopPropagation();
        var index = $(this).data('index');
        selectedFiles.splice(index, 1);
        renderFilePreview();
    });

    $(document).on('submit', '#frm-data', function(e) {
        e.preventDefault();

        // Validasi minimal 1 file diunggah
        if (selectedFiles.length === 0) {
            Swal.fire({
                icon: 'warning',
                title: 'Perhatian !',
                text: 'File NCR / Berita Acara wajib diunggah minimal 1 file!'
            });
            return false;
        }

        // Validasi minimal 1 item dipilih dan qty retur > 0
        var hasValidItem = false;
        $('.list_detail_po tbody tr').each(function() {
            var $chk = $(this).find('.check_item');
            if ($chk.is(':checked')) {
                var isSheetInput = $(this).find('input[data-is_sheet]');
                var isSheet = (isSheetInput.length > 0 && isSheetInput.data('is_sheet') == '1');
                var returInput = isSheet ? $(this).find('input[name$="[retur_sheet]"]') : $(this).find('input[name$="[retur]"]');
                var val = parseFloat(returInput.val().split(',').join('')) || 0;
                if (val > 0) {
                    hasValidItem = true;
                    return false;
                }
            }
        });

        if (!hasValidItem) {
            Swal.fire({
                icon: 'warning',
                title: 'Perhatian !',
                text: 'Silakan pilih dan centang minimal 1 item material untuk diretur dengan kuantitas lebih dari 0!'
            });
            return false;
        }

        Swal.fire({
            icon: 'warning',
            title: 'Anda yakin ?',
            text: 'Pastikan data yang anda input sudah sesuai sebelum menyimpan !',
            showConfirmButton: true,
            showCancelButton: true,
            allowEscapeKey: false,
            allowOutsideClick: false
        }).then((next) => {
            if (next.isConfirmed) {
                var formdata = new FormData($('#frm-data')[0]);

                // Bersihkan input file_ba bawaan form dan append dari selectedFiles
                formdata.delete('file_ba[]');
                formdata.delete('file_ba');

                // Ringkas input detail (dt_*) jadi 1 field JSON agar tidak kena batas max_input_vars PHP.
                // Hanya baris yang dicentang yang dikirim.
                var dtRows = {};
                Array.from(formdata.keys()).forEach(function(k) {
                    var m = k.match(/^(dt_.+)\[([^\]]+)\]\[([^\]]+)\]$/);
                    if (m) {
                        dtRows[m[1]] = dtRows[m[1]] || {};
                        dtRows[m[1]][m[2]] = dtRows[m[1]][m[2]] || {};
                        dtRows[m[1]][m[2]][m[3]] = formdata.get(k);
                    }
                });
                Array.from(formdata.keys()).filter(function(k) {
                    return /^dt_/.test(k);
                }).forEach(function(k) {
                    formdata.delete(k);
                });
                Object.keys(dtRows).forEach(function(po) {
                    Object.keys(dtRows[po]).forEach(function(idx) {
                        if (!dtRows[po][idx].check) {
                            delete dtRows[po][idx];
                        }
                    });
                });
                formdata.append('dt_json', JSON.stringify(dtRows));
                for (var i = 0; i < selectedFiles.length; i++) {
                    formdata.append('file_ba[]', selectedFiles[i]);
                }

                $.ajax({
                    type: 'post',
                    url: siteurl + active_controller + 'save_retur_pembelian',
                    data: formdata,
                    cache: false,
                    dataType: 'json',
                    contentType: false,
                    processData: false,
                    beforeSend: function(result) {
                        $('.save_btn').attr('disabled', true);
                    },
                    success: function(result) {
                        Swal.fire({
                            icon: 'success',
                            title: 'Success !',
                            text: 'Data Retur telah tersimpan !',
                            showConfirmButton: false,
                            showCancelButton: false,
                            allowEscapeKey: false,
                            allowOutsideClick: false,
                            timer: 3000
                        }).then(() => {
                            window.location.href = siteurl + active_controller;
                        });
                    },
                    error: function(xhr, status, error) {
                        $('.save_btn').attr('disabled', false);
                        var errMsg = (xhr.responseJSON && xhr.responseJSON.pesan) ? xhr.responseJSON.pesan : (xhr.responseJSON && xhr.responseJSON.message) ? xhr.responseJSON.message : error;
                        Swal.fire({
                            icon: 'error',
                            title: 'Error !',
                            text: errMsg
                        });
                    }
                });
            }
        });
    });

    function auto_num() {
        $('.auto_num').autoNumeric('init');
    }

    function hitungFooter() {
        var totalQtyReceive = 0;
        var totalRetur = 0;
        var subtotal = 0;

        $('.list_detail_po tbody tr').each(function() {
            var $chk = $(this).find('.check_item');
            var isChecked = ($chk.length === 0 || $chk.is(':checked'));

            var isSheetInput = $(this).find('input[data-is_sheet]');
            var isSheet = (isSheetInput.length > 0 && isSheetInput.data('is_sheet') == '1');

            var qtyReceiveInput = isSheet ? $(this).find('input[name$="[qty_sheet]"]') : $(this).find('input[name$="[qty_receive]"]');
            var returInput = isSheet ? $(this).find('input[name$="[retur_sheet]"]') : $(this).find('input[name$="[retur]"]');
            var hargaInput = $(this).find('input[name$="[harga]"]');
            var rowTotalInput = $(this).find('input.row_total_harga');

            var qtyRecVal = 0;
            if (qtyReceiveInput.length > 0 && qtyReceiveInput.val()) {
                qtyRecVal = parseFloat(qtyReceiveInput.val().split(',').join('')) || 0;
            }
            totalQtyReceive += qtyRecVal;

            var returVal = 0;
            if (isChecked && returInput.length > 0 && returInput.val()) {
                returVal = parseFloat(returInput.val().split(',').join('')) || 0;
            }

            totalRetur += returVal;

            var hargaVal = 0;
            if (hargaInput.length > 0 && hargaInput.val()) {
                hargaVal = parseFloat(hargaInput.val().split(',').join('')) || 0;
            }

            var rowTotal = isChecked ? (returVal * hargaVal) : 0;
            if (rowTotalInput.length > 0) {
                rowTotalInput.autoNumeric('set', rowTotal);
            }
            subtotal += rowTotal;
        });

        if ($('#footer_total_qty_receive').length > 0) {
            $('#footer_total_qty_receive').autoNumeric('set', totalQtyReceive);
        }
        if ($('#footer_total_retur').length > 0) {
            $('#footer_total_retur').autoNumeric('set', totalRetur);
        }
        if ($('#footer_subtotal').length > 0) {
            $('#footer_subtotal').autoNumeric('set', subtotal);
        }

        var ppnPersen = 0;
        if ($('#footer_ppn_persen').length > 0 && $('#footer_ppn_persen').val()) {
            ppnPersen = parseFloat($('#footer_ppn_persen').val()) || 0;
        }

        var nilaiPpn = (subtotal * ppnPersen) / 100;
        if ($('#footer_nilai_ppn').length > 0) {
            $('#footer_nilai_ppn').autoNumeric('set', nilaiPpn);
        }

        var grandTotal = subtotal + nilaiPpn;
        if ($('#footer_grand_total').length > 0) {
            $('#footer_grand_total').autoNumeric('set', grandTotal);
        }
    }
</script>