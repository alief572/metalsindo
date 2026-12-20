<link rel="stylesheet" href="https://cdn.datatables.net/2.0.7/css/dataTables.dataTables.min.css">
<link rel="stylesheet" href="<?= base_url('assets/chosen_v1.8.7/chosen.min.css') ?>">

<style>
    .src-badge { display:inline-block; padding:2px 7px; border-radius:3px; font-size:11px; color:#fff; }
    .src-mat  { background:#3c8dbc; }
    .src-nm   { background:#1bb885; }
    .src-asset { background:#8e44ad; }
</style>

<div style="margin-top:10px">
    <b>Receive Invoice Incoming</b>
    <p class="text-muted" style="margin-bottom:8px">
        Incoming yang belum di-invoice. Pilih satu incoming lalu klik <b>Receive Invoice</b>.
        Incoming Material (<span class="src-badge src-mat">MATERIAL</span>) dari penerimaan bahan baku;
        Incoming Non Material (<span class="src-badge src-nm">NON MATERIAL</span>) dari penerimaan barang/jasa departemen;
        Incoming Asset (<span class="src-badge src-asset">ASSET</span>) dari penerimaan asset.
    </p>

    <div style="margin-bottom:10px">
        <button type="button" class="btn btn-sm btn-primary add_inc_multi"><i class="fa fa-plus"></i> Add Receive Invoice (banyak Incoming)</button>
    </div>

    <div class="row" style="margin-bottom:12px">
        <div class="col-md-4">
            <label>Supplier</label>
            <select id="filter_supp_inc" class="form-control">
                <option value="">- Semua -</option>
                <?php foreach ($list_supplier as $s): ?>
                    <option value="<?= $s->id_suplier ?>"><?= $s->name_suplier ?></option>
                <?php endforeach; ?>
            </select>
        </div>
        <div class="col-md-3">
            <label>Sumber</label>
            <select id="filter_src_inc" class="form-control">
                <option value="">Semua</option>
                <option value="mat">Material</option>
                <option value="nm">Non Material</option>
                <option value="asset">Asset</option>
            </select>
        </div>
        <div class="col-md-2" style="margin-top:24px">
            <button type="button" class="btn btn-sm btn-primary filter_inc_btn">
                <i class="fa fa-search"></i> Cari
            </button>
        </div>
    </div>

    <table class="table table-bordered table-hover table_inc" width="100%">
        <thead class="bg-light-blue">
            <tr>
                <th width="40">No</th>
                <th>No. Incoming</th>
                <th>Sumber</th>
                <th>No. PO / No. SJ</th>
                <th>Tanggal</th>
                <th>Nama Supplier</th>
                <th width="130">Action</th>
            </tr>
        </thead>
        <tbody id="tbody_inc">
        <?php
        $no = 1;
        // Gabungkan Material + Non Material, tampilkan semua
        foreach ($list_inc_mat as $item): ?>
        <tr class="row-inc" data-src="mat" data-supp="<?= $item['id_suplier'] ?>">
            <td><?= $no++ ?></td>
            <td><?= htmlspecialchars($item['id_incoming']) ?></td>
            <td><span class="src-badge src-mat">MATERIAL</span><?= !empty($item['no_ros']) ? '<br><small>Import, ROS ' . htmlspecialchars($item['no_ros']) . '</small>' : '' ?></td>
            <td><?= !empty($item['no_po_surat']) ? '<b>' . htmlspecialchars($item['no_po_surat']) . '</b><br><small>SJ: ' . htmlspecialchars($item['sj_supplier'] ?: '-') . '</small>' : htmlspecialchars($item['sj_supplier'] ?: '-') ?></td>
            <td data-order="<?= date('Y-m-d', strtotime($item['tanggal'])) ?>"><?= date('d-m-Y', strtotime($item['tanggal'])) ?></td>
            <td><?= htmlspecialchars($item['nm_supplier']) ?></td>
            <td>
                <button type="button" class="btn btn-sm btn-success req_inc_app"
                    data-id_incoming="<?= htmlspecialchars($item['id_incoming']) ?>"
                    data-src="mat">
                    <i class="fa fa-file-text"></i> Receive Invoice
                </button>
            </td>
        </tr>
        <?php endforeach; ?>
        <?php foreach ($list_inc_nm as $item):
            $is_asset = (($item['category'] ?? '') === 'incoming asset'); ?>
        <tr class="row-inc" data-src="<?= $is_asset ? 'asset' : 'nm' ?>" data-supp="<?= $item['id_suplier'] ?>">
            <td><?= $no++ ?></td>
            <td><?= htmlspecialchars($item['id_incoming']) ?></td>
            <td><?php if ($is_asset): ?><span class="src-badge src-asset">ASSET</span><?php else: ?><span class="src-badge src-nm">NON MATERIAL</span><?php endif; ?></td>
            <td><?= htmlspecialchars($item['sj_supplier'] ?: '-') ?></td>
            <td data-order="<?= date('Y-m-d', strtotime($item['tanggal'])) ?>"><?= date('d-m-Y', strtotime($item['tanggal'])) ?></td>
            <td><?= htmlspecialchars($item['nm_supplier']) ?></td>
            <td>
                <button type="button" class="btn btn-sm btn-success req_inc_app"
                    data-id_incoming="<?= htmlspecialchars($item['id_incoming']) ?>"
                    data-src="nm">
                    <i class="fa fa-file-text"></i> Receive Invoice
                </button>
            </td>
        </tr>
        <?php endforeach; ?>
        </tbody>
    </table>
</div>

<?php /* DataTables 2.0.7 sudah dimuat di index_incoming.php; jangan dimuat ulang di sini. */ ?>
<script src="<?= base_url('assets/chosen_v1.8.7/chosen.jquery.min.js') ?>"></script>
<script>
$(document).ready(function () {
    $('#filter_supp_inc').chosen({ width: '100%' });

    // Filter Supplier & Sumber berlaku ke semua halaman (bukan hanya baris yang tampil)
    if (!window._incFilterRegistered) {
        window._incFilterRegistered = true;
        DataTable.ext.search.push(function (settings, data, dataIndex, rowData, counter) {
            if (!settings.nTable.classList.contains('table_inc')) return true;
            var tr   = settings.aoData[dataIndex].nTr;
            var supp = window._incFilterSupp || '';
            var src  = window._incFilterSrc  || '';
            var okSrc  = !src  || tr.getAttribute('data-src')  === src;
            var okSupp = !supp || tr.getAttribute('data-supp') === supp;
            return okSrc && okSupp;
        });
    }
    window._incFilterSupp = '';
    window._incFilterSrc  = '';

    if (DataTable.isDataTable('.table_inc')) {
        $('.table_inc').DataTable().destroy();
    }
    var tblInc = $('.table_inc').DataTable({ order: [[4, 'desc']], language: { emptyTable: 'Tidak ada incoming yang belum di-invoice.' } });

    $('.filter_inc_btn').on('click', function () {
        window._incFilterSupp = $('#filter_supp_inc').val() || '';
        window._incFilterSrc  = $('#filter_src_inc').val()  || '';
        tblInc.draw();
    });
});
</script>
