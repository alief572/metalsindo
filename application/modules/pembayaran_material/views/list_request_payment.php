<link rel="stylesheet" href="https://cdn.datatables.net/2.3.2/css/dataTables.dataTables.min.css">
<div id='alert_edit' class="alert alert-success alert-dismissable" style="padding: 15px; display: none;"></div>
<div class="box">
    <div class="box-header">
        <a href="<?= base_url('pembayaran_material/payment_list') ?>" class="btn btn-sm btn-danger"><i class="fa fa-arrow-left"></i> Back</a>
        <button type="button" class="btn btn-sm btn-warning clear_choosed_payment"><i class="fa fa-refresh"></i> Clear Checked Payment</button>
        <button type="button" class="btn btn-sm btn-success proses_payment"><i class="fa fa-check"></i> Proses</button>
    </div>
    <div class="box-body">
        <table class="table table-bordered" id="table_list_req_payment">
            <thead>
                <tr>
                    <th class="text-center">No</th>
                    <th class="text-center">No. Dokumen</th>
                    <th class="text-center">Tgl</th>
                    <th class="text-center">Keperluan</th>
                    <th class="text-center">Currency</th>
                    <th class="text-center">Total Invoice</th>
                    <th class="text-center">Supplier</th>
                    <th class="text-center">Option</th>
                </tr>
            </thead>
            <tbody>
                <?php
                $no = 1;
                foreach ($results as $item) {
                    $no_incoming = [];
                    $no_po = [];
                    $nm_supplier = [];

                    $get_rec_invoice = $this->db->get_where('tr_invoice_po', ['id' => $item->no_doc])->row();
                    if (!empty($get_rec_invoice)) {
                        if ($get_rec_invoice->src === 'mat') {
                            // Invoice PO Material: supplier tersimpan di tr_invoice_po (tidak ada di tabel PO Non Material)
                            if (!empty($get_rec_invoice->nm_supplier)) {
                                $nm_supplier[] = $get_rec_invoice->nm_supplier;
                            }
                        } elseif (strpos($get_rec_invoice->no_po, 'TRS') === 0) {
                            $arr_no_incoming = str_replace(', ', ',', $get_rec_invoice->no_po);
                            $get_no_po = $this->db
                                ->select('a.no_ipp')
                                ->from('warehouse_adjustment a')
                                ->where_in('a.kode_trans', explode(',', $arr_no_incoming))
                                ->get()
                                ->result();

                            $arr_no_po = [];
                            foreach ($get_no_po as $item_no_po) {
                                $arr_no_po[] = $item_no_po->no_ipp;
                            }

                            $arr_no_po = implode(',', $arr_no_po);
                            $arr_no_po = str_replace(', ', ',', $arr_no_po);

                            $get_no_surat = $this->db->query("SELECT a.no_surat FROM tr_purchase_order_non_material a WHERE a.no_po IN ('" . str_replace(",", "','", $arr_no_po) . "') OR a.no_surat IN ('" . str_replace(",", "','", $arr_no_po) . "')")->result();
                            foreach ($get_no_surat as $item_no_surat) {
                                $no_po[] = $item_no_surat->no_surat;
                            }
                        } else {
                            $no_po[] = $get_rec_invoice->no_po;
                        }
                    }

                    if (!empty($no_po)) {
                        $get_nm_supplier = $this->db
                            ->select('b.name_suplier as nm_supplier')
                            ->from('tr_purchase_order_non_material a')
                            ->join('master_supplier b', 'b.id_suplier = a.id_suplier', 'left')
                            ->where_in('a.no_surat', $no_po)
                            ->group_by('b.name_suplier')
                            ->get()
                            ->result();
                        foreach ($get_nm_supplier as $item_supplier) {
                            $nm_supplier[] = $item_supplier->nm_supplier;
                        }
                    }

                    if ($item->tipe == 'po_material') {
                        $this->db->select('a.nm_suplier');
                        $this->db->from('tr_receive_invoice_ap_header a');
                        $this->db->where('a.id_rec_inv_ap', $item->no_doc);
                        $get_suplier = $this->db->get()->row();

                        if (!empty($get_suplier)) {
                            $nm_supplier[] = $get_suplier->nm_suplier;
                        }
                    }

                    $nm_supplier = implode(', ', $nm_supplier);

                    $get_choosed_payment = $this->db->get_where('tr_choosed_payment', ['id_user' => $this->auth->user_id(), 'id_payment' => $item->id])->result();
                    $checked = (count($get_choosed_payment) > 0) ? 'checked' : null;

                    echo '<tr>';
                    echo '<td class="text-center">' . $no . '</td>';
                    echo '<td class="text-center">' . $item->no_doc . '</td>';
                    echo '<td class="text-center">' . date('d F Y', strtotime($item->created_on)) . '</td>';
                    echo '<td class="text-left">' . $item->keperluan . '</td>';
                    echo '<td class="text-center">' . $item->currency . '</td>';
                    echo '<td class="text-right">' . number_format($item->jumlah, 2) . '</td>';
                    echo '<td class="text-center">' . $nm_supplier . '</td>';
                    echo '<td class="text-center">';
                    echo '<input type="checkbox" class="check_payment" value="' . $item->id . '" data-supp="' . htmlspecialchars(trim($nm_supplier), ENT_QUOTES) . '" ' . $checked . '>';
                    echo '</td>';
                    echo '</tr>';
                    $no++;
                }
                ?>
            </tbody>
        </table>
    </div>
</div>

<script src="<?= base_url('assets/plugins/datatables/dataTables-2.3.2.min.js') ?>"></script>

<!-- page script -->
<script>
    // Data dirender di PHP (kolom Supplier + validasi supplier sama), DataTables dipakai untuk tampilan/paging/search.
    var table_list_req_payment = $('#table_list_req_payment').DataTable({
        paging: true,
        stateSave: true,
        order: [],
        columnDefs: [{
            orderable: false,
            targets: -1
        }]
    });

    // Semua checkbox yang tercentang di seluruh halaman DataTables (bukan hanya halaman yang tampil)
    function checked_payment_rows() {
        return table_list_req_payment.$('.check_payment:checked');
    }

    function check_choosed_payment() {
        return $.ajax({
            type: "POST",
            url: siteurl + active_controller + 'proses_payment',
            cache: false,
            dataType: 'json'
        });
    }

    $(document).on('click', '.check_payment', function() {
        var val = $(this).val();

        var checked = 0;
        if ($(this).is(':checked')) {
            checked = 1;
            // Payment hanya boleh untuk Supplier yang sama
            var me = $(this),
                supp = String(me.data('supp') || '');
            var beda = checked_payment_rows().not(me).filter(function() {
                return String($(this).data('supp') || '') !== supp;
            });
            if (beda.length > 0) {
                me.prop('checked', false);
                swal({
                    title: 'Supplier berbeda',
                    text: 'Payment hanya bisa dilakukan untuk Supplier yang sama. Supplier yang sudah dicentang: ' + String(beda.first().data('supp') || '-'),
                    type: 'warning'
                });
                return;
            }
        }

        $.ajax({
            type: 'POST',
            url: siteurl + active_controller + 'check_payment',
            data: {
                'id': val,
                'checked': checked
            },
            cache: false,
            success: function(result) {

            },
            error: function(result) {
                swal({
                    title: 'Error !',
                    text: 'Please try again later !',
                    type: 'error'
                });
            }
        });
    });

    $(document).on('click', '.clear_choosed_payment', function() {
        swal({
                title: "Are you sure?",
                text: "Your choosed payment data will be clearef!",
                type: "warning",
                showCancelButton: true,
                confirmButtonClass: "btn-danger",
                confirmButtonText: "Yes, Clear it!",
                cancelButtonText: "No, cancel process!",
                closeOnConfirm: true,
                closeOnCancel: false
            },
            function(isConfirm) {
                if (isConfirm) {
                    $.ajax({
                        url: siteurl + active_controller + 'clear_choosed_payment',
                        type: "POST",
                        cache: false,
                        dataType: 'json',
                        success: function(data) {
                            if (data.status == 1) {
                                swal({
                                    title: "Clear Success!",
                                    text: "Clear choosed payment success !",
                                    type: "success"
                                }, function(isSuccess) {
                                    location.reload(true);
                                });
                            } else {
                                swal({
                                    title: 'Clear Failed !',
                                    text: 'Clear choosed Payment Failed !',
                                    type: 'warning'
                                });
                            }
                        },
                        error: function() {
                            swal({
                                title: 'Error !',
                                text: 'Please try again later !',
                                type: 'error'
                            });
                        }
                    });
                } else {
                    swal("Cancelled", "Data can be process again :)", "error");
                    return false;
                }
            });
    });

    $(document).on('click', '.proses_payment', function() {

        var supps = {};
        checked_payment_rows().each(function() {
            supps[String($(this).data('supp') || '')] = 1;
        });
        if (Object.keys(supps).length > 1) {
            swal({
                title: 'Supplier berbeda',
                text: 'Payment hanya bisa dilakukan untuk Supplier yang sama. Hapus centang supplier lain atau klik Clear Checked Payment.',
                type: 'warning'
            });
            return;
        }
        check_choosed_payment().done(function(data) {
            var choosed_payment = data.count_choosed_payment;

            if (choosed_payment > 0) {
                window.location.href = siteurl + active_controller + 'form_payment_new/?id_payment=' + data.arr_choosed_payment;
            } else {
                swal({
                    title: 'Warning !',
                    text: 'Please check at least 1 payment data !',
                    type: 'warning'
                });
            }
        }).fail(function(data) {});
    });
</script>
