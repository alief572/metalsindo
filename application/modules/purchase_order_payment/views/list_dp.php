<link rel="stylesheet" href="https://cdn.datatables.net/2.0.7/css/dataTables.dataTables.min.css">
<link rel="stylesheet" href="<?= base_url('assets/chosen_v1.8.7/chosen.min.css') ?>">

<div class="req_payment_dp" style="margin-top:10px">
    <b>Receive Invoice DP</b>
    <div class="row" style="margin-top:10px">
        <div class="col-md-4">
            <label>Supplier</label>
            <select name="supplier" id="select_supplier_dp" class="form-control">
                <option value="">- Semua Supplier -</option>
                <?php foreach ($list_supplier as $s): ?>
                    <option value="<?= $s->id_suplier ?>"><?= $s->name_suplier ?></option>
                <?php endforeach; ?>
            </select>
        </div>
        <div class="col-md-2" style="margin-top:24px">
            <button type="button" class="btn btn-sm btn-primary search_dp_btn">
                <i class="fa fa-search"></i> Cari
            </button>
        </div>
    </div>

    <div style="margin-top:12px">
        <table class="table table-bordered table-hover table_dp" width="100%">
            <thead class="bg-light-blue">
                <tr>
                    <th>No</th>
                    <th>No. PO</th>
                    <th>No. Purchase Invoice</th>
                    <th>No. Invoice</th>
                    <th>No. Payment</th>
                    <th>Nama Supplier</th>
                    <th>Tanggal PO</th>
                    <th>Keterangan</th>
                    <th>Status</th>
                    <th width="230">Action</th>
                </tr>
            </thead>
            <tbody></tbody>
        </table>
    </div>
</div>

<script src="https://cdn.datatables.net/2.0.7/js/dataTables.min.js"></script>
<script src="<?= base_url('assets/chosen_v1.8.7/chosen.jquery.min.js') ?>"></script>
<script>
var tbl_dp;
$(document).ready(function () {
    $('#select_supplier_dp').chosen({ width: '100%' });

    tbl_dp = $('.table_dp').DataTable({
        serverSide: true,
        processing: true,
        ajax: {
            url: siteurl + active_controller + 'search_dp',
            type: 'POST',
            data: function (d) {
                d.kode_supplier = $('#select_supplier_dp').val();
            }
        },
        columns: [
            { data: 'no', width: '40px' },
            { data: 'no_po' },
            { data: 'no_purchase_invoice' },
            { data: 'no_invoice' },
            { data: 'no_payment' },
            { data: 'nm_supplier' },
            { data: 'tanggal', width: '90px' },
            { data: 'keterangan' },
            { data: 'status' },
            { data: 'action', orderable: false }
        ],
        order: [[0, 'asc']],
        destroy: true
    });

    $('.search_dp_btn').on('click', function () {
        tbl_dp.ajax.reload();
    });
});
</script>
