<link rel="stylesheet" href="https://cdn.datatables.net/2.0.7/css/dataTables.dataTables.min.css">

<div style="margin-top:10px">
    <b>Daftar Invoice</b>
    <div class="row" style="margin-top:10px; margin-bottom:10px">
        <div class="col-md-3">
            <label>Tipe</label>
            <select id="filter_tipe" class="form-control">
                <option value="">Semua</option>
                <option value="DP">DP</option>
                <option value="Incoming">Incoming</option>
                <option value="Progress">Progress</option>
            </select>
        </div>
        <div class="col-md-3">
            <label>Status</label>
            <select id="filter_status" class="form-control">
                <option value="">Semua</option>
                <option value="draft">Draft</option>
                <option value="waiting_checker">Waiting Checker</option>
                <option value="waiting_management">Waiting Management</option>
                <option value="paid">Paid</option>
                <option value="rejected">Rejected</option>
            </select>
        </div>
        <div class="col-md-2" style="margin-top:24px">
            <button type="button" class="btn btn-sm btn-primary btn_filter_inv">
                <i class="fa fa-search"></i> Filter
            </button>
        </div>
    </div>

    <table class="table table-bordered table-hover table_all_invoice" width="100%">
        <thead class="bg-light-blue">
            <tr>
                <th>No</th>
                <th>No. PO</th>
                <th>No. Purchase Invoice</th>
                <th>No. Invoice</th>
                <th>No. Payment</th>
                <th>No. Jurnal</th>
                <th>Supplier</th>
                <th>Tipe</th>
                <th>Tgl Invoice</th>
                <th class="text-right">Nilai Invoice</th>
                <th>Status</th>
                <th width="160">Action</th>
            </tr>
        </thead>
        <tbody></tbody>
    </table>
</div>

<script src="https://cdn.datatables.net/2.0.7/js/dataTables.min.js"></script>
<script>
var tbl_all;
$(document).ready(function () {
    tbl_all = $('.table_all_invoice').DataTable({
        serverSide: true,
        processing: true,
        ajax: {
            url: siteurl + active_controller + 'get_invoice_list',
            type: 'POST',
            data: function (d) {
                d.filter_tipe   = $('#filter_tipe').val();
                d.filter_status = $('#filter_status').val();
            }
        },
        columns: [
            { data: 'no',                  width: '40px' },
            { data: 'no_po' },
            { data: 'no_purchase_invoice' },
            { data: 'no_invoice' },
            { data: 'no_payment' },
            { data: 'no_jurnal' },
            { data: 'nm_supplier' },
            { data: 'tipe' },
            { data: 'tgl_invoice',         width: '90px' },
            { data: 'nilai_invoice',       className: 'text-right' },
            { data: 'status' },
            { data: 'action',              orderable: false }
        ],
        order: [[8, 'desc']],
        destroy: true
    });

    $('.btn_filter_inv').on('click', function () {
        tbl_all.ajax.reload();
    });
});
</script>
